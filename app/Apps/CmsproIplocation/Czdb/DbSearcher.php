<?php

namespace App\Apps\CmsproIplocation\Czdb;

use App\Apps\CmsproIplocation\Czdb\Entity\DataBlock;
use App\Apps\CmsproIplocation\Czdb\Entity\IndexBlock;
use App\Apps\CmsproIplocation\Czdb\Utils\Decryptor;
use App\Apps\CmsproIplocation\Czdb\Utils\HyperHeaderDecoder;
use Exception;

/**
 * CZDB数据库查询器
 *
 * 支持MEMORY和BTREE两种查询模式，支持IPv4和IPv6。
 */
class DbSearcher
{
    public const SUPER_PART_LENGTH = 17;
    public const FIRST_INDEX_PTR = 5;
    public const END_INDEX_PTR = 13;
    public const HEADER_BLOCK_PTR = 9;
    public const FILE_SIZE_PTR = 1;

    public const QUERY_TYPE_MEMORY = "MEMORY";
    public const QUERY_TYPE_BTREE = "BTREE";

    private int $dbType;
    private int $ipBytesLength;
    private string $queryType;
    private int $totalHeaderBlockSize;
    /** @var resource|null */
    private $raf;
    private string $fileName;
    private array $HeaderSip = [];
    private array $HeaderPtr = [];
    private int $headerLength;
    private int $firstIndexPtr = 0;
    private int $totalIndexBlocks = 0;
    private ?string $dbBinStr = null;
    private int $columnSelection = 0;
    private ?string $geoMapData = null;
    private int $headerSize = 0;

    /**
     * 构造函数
     *
     * @param string $dbFile    数据库文件路径
     * @param string $queryType 查询类型：MEMORY 或 BTREE
     * @param string $key       解密密钥
     * @throws Exception
     */
    public function __construct(string $dbFile, string $queryType, string $key)
    {
        $this->queryType = $queryType;
        $this->fileName = $dbFile;
        $this->raf = fopen($dbFile, "rb");

        if ($this->raf === false) {
            throw new Exception("无法打开数据库文件: {$dbFile}");
        }

        $headerBlock = HyperHeaderDecoder::decrypt($this->raf, $key);

        $offset = $headerBlock->getHeaderSize();
        $this->headerSize = $offset;

        fseek($this->raf, $offset);

        $superBytes = fread($this->raf, self::SUPER_PART_LENGTH);
        $superBytes = array_values(unpack("C*", $superBytes));

        $this->dbType = ($superBytes[0] & 1) == 0 ? 4 : 6;
        $this->ipBytesLength = $this->dbType == 4 ? 4 : 16;

        $this->loadGeoSetting($key);

        if ($queryType === self::QUERY_TYPE_MEMORY) {
            $this->initializeForMemorySearch();
        } elseif ($queryType === self::QUERY_TYPE_BTREE) {
            $this->initBtreeModeParam();
        }
    }

    /**
     * 查询IP归属地
     *
     * @param string $ip IP地址
     * @return string|null 归属地信息
     * @throws Exception
     */
    public function search(string $ip): ?string
    {
        $ipBytes = $this->getIpBytes($ip);

        $dataBlock = null;

        if ($this->queryType === self::QUERY_TYPE_MEMORY) {
            $dataBlock = $this->memorySearch($ipBytes);
        } elseif ($this->queryType === self::QUERY_TYPE_BTREE) {
            $dataBlock = $this->bTreeSearch($ipBytes);
        }

        if ($dataBlock === null) {
            return null;
        }

        return $dataBlock->getRegion($this->geoMapData, $this->columnSelection);
    }

    /**
     * 关闭数据库并释放资源
     */
    public function close(): void
    {
        if (is_resource($this->raf)) {
            fclose($this->raf);
            $this->raf = null;
        }

        $this->dbBinStr = null;
        $this->HeaderSip = [];
        $this->HeaderPtr = [];
        $this->geoMapData = null;
    }

    /**
     * 比较字节序列
     */
    private function compareBytes(array $bytes1, array $bytes2, int $length): int
    {
        for ($i = 1; $i <= $length; $i++) {
            $byte1 = $bytes1[$i];
            $byte2 = $bytes2[$i];

            if ($byte1 != $byte2) {
                return $byte1 < $byte2 ? -1 : 1;
            }
        }

        return 0;
    }

    /**
     * 内存搜索
     */
    private function memorySearch(array $ip): ?DataBlock
    {
        $l = 0;
        $h = $this->totalIndexBlocks;

        $dataPtr = 0;
        $dataLen = 0;

        $blockLen = IndexBlock::getIndexBlockLength($this->dbType);

        while ($l <= $h) {
            $m = intval(($l + $h) / 2);
            $p = $this->firstIndexPtr + intval($m * $blockLen);
            $sip = unpack('C*', substr($this->dbBinStr, $p, $this->ipBytesLength));
            $eip = unpack('C*', substr($this->dbBinStr, $p + $this->ipBytesLength, $this->ipBytesLength));

            $cmpStart = $this->compareBytes($ip, $sip, $this->ipBytesLength);
            $cmpEnd = $this->compareBytes($ip, $eip, $this->ipBytesLength);

            if ($cmpStart >= 0 && $cmpEnd <= 0) {
                $dataPtr = unpack("V", substr($this->dbBinStr, $p + $this->ipBytesLength * 2, 4))[1];
                $dataLen = ord($this->dbBinStr[$p + $this->ipBytesLength * 2 + 4]);
                break;
            } elseif ($cmpStart < 0) {
                $h = $m - 1;
            } else {
                $l = $m + 1;
            }
        }

        if ($dataPtr == 0) {
            return null;
        }

        $region = substr($this->dbBinStr, $dataPtr, $dataLen);

        return new DataBlock($region, $dataPtr);
    }

    /**
     * B树搜索
     */
    private function bTreeSearch(array $ip): ?DataBlock
    {
        $sptrNeptr = $this->searchInHeader($ip);

        $sptr = $sptrNeptr[0];
        $eptr = $sptrNeptr[1];

        if ($sptr == 0) {
            return null;
        }

        $blockLen = $eptr - $sptr;
        $blen = IndexBlock::getIndexBlockLength($this->dbType);

        $this->fseek($this->raf, $sptr);
        $iBuffer = fread($this->raf, $blockLen + $blen);

        $l = 0;
        $h = $blockLen / $blen;

        $dataPtr = 0;
        $dataLen = 0;

        while ($l <= $h) {
            $m = intval(($l + $h) / 2);
            $p = $m * $blen;
            $sip = unpack('C*', substr($iBuffer, $p, $this->ipBytesLength));
            $eip = unpack('C*', substr($iBuffer, $p + $this->ipBytesLength, $this->ipBytesLength));

            $cmpStart = $this->compareBytes($ip, $sip, $this->ipBytesLength);
            $cmpEnd = $this->compareBytes($ip, $eip, $this->ipBytesLength);

            if ($cmpStart >= 0 && $cmpEnd <= 0) {
                $dataPtr = unpack("V", substr($iBuffer, $p + $this->ipBytesLength * 2, 4))[1];
                $dataLen = ord($iBuffer[$p + $this->ipBytesLength * 2 + 4]);
                break;
            } elseif ($cmpStart < 0) {
                $h = $m - 1;
            } else {
                $l = $m + 1;
            }
        }

        if ($dataPtr == 0) {
            return null;
        }

        $this->fseek($this->raf, $dataPtr);
        $region = fread($this->raf, $dataLen);

        return new DataBlock($region, $dataPtr);
    }

    /**
     * 将IP地址转换为字节序列
     *
     * @throws Exception
     */
    private function getIpBytes(string $ip): array
    {
        if ($this->dbType == 4) {
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                throw new Exception("IP [{$ip}] 格式错误，当前为IPv4数据库");
            }
            $ipBytes = inet_pton($ip);
        } else {
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
                throw new Exception("IP [{$ip}] 格式错误，当前为IPv6数据库");
            }
            $ipBytes = inet_pton($ip);
        }

        return unpack('C*', $ipBytes);
    }

    /**
     * 在头部信息中搜索
     */
    private function searchInHeader(array $ip): array
    {
        $l = 0;
        $h = $this->headerLength - 1;
        $sptr = 0;
        $eptr = 0;

        while ($l <= $h) {
            $m = intval(($l + $h) / 2);
            $cmp = $this->compareBytes($ip, $this->HeaderSip[$m], $this->ipBytesLength);

            if ($cmp < 0) {
                $h = $m - 1;
            } elseif ($cmp > 0) {
                $l = $m + 1;
            } else {
                $sptr = $this->HeaderPtr[$m > 0 ? $m - 1 : $m];
                $eptr = $this->HeaderPtr[$m];
                break;
            }
        }

        if ($l == 0 && $h <= 0) {
            return [0, 0];
        }

        if ($l > $h) {
            if ($l < $this->headerLength) {
                $sptr = $this->HeaderPtr[$l - 1];
                $eptr = $this->HeaderPtr[$l];
            } elseif ($h >= 0 && $h + 1 < $this->headerLength) {
                $sptr = $this->HeaderPtr[$h];
                $eptr = $this->HeaderPtr[$h + 1];
            } else {
                $sptr = $this->HeaderPtr[$this->headerLength - 1];
                $blen = IndexBlock::getIndexBlockLength($this->dbType);
                $eptr = $sptr + $blen;
            }
        }

        return [$sptr, $eptr];
    }

    /**
     * 加载地理映射数据
     */
    private function loadGeoSetting(string $key): void
    {
        $this->fseek($this->raf, self::END_INDEX_PTR);
        $data = fread($this->raf, 4);
        $endIndexPtr = unpack('V', $data, 0)[1];

        $columnSelectionPtr = $endIndexPtr + IndexBlock::getIndexBlockLength($this->dbType);
        $this->fseek($this->raf, $columnSelectionPtr);
        $data = fread($this->raf, 4);
        $this->columnSelection = unpack('V', $data, 0)[1];

        if ($this->columnSelection == 0) {
            return;
        }

        $geoMapPtr = $columnSelectionPtr + 4;
        $this->fseek($this->raf, $geoMapPtr);
        $data = fread($this->raf, 4);
        $geoMapSize = unpack('V', $data, 0)[1];

        $this->fseek($this->raf, $geoMapPtr + 4);
        $this->geoMapData = fread($this->raf, $geoMapSize);

        $decryptor = new Decryptor($key);
        $this->geoMapData = $decryptor->decrypt($this->geoMapData);
    }

    /**
     * 内存搜索模式初始化
     */
    private function initializeForMemorySearch(): void
    {
        $this->fseek($this->raf, 0);
        $fileSize = filesize($this->fileName) - $this->headerSize;
        $this->dbBinStr = fread($this->raf, $fileSize);

        $this->totalHeaderBlockSize = unpack('V', $this->dbBinStr, self::HEADER_BLOCK_PTR)[1];
        $fileSizeInFile = unpack('V', $this->dbBinStr, self::FILE_SIZE_PTR)[1];

        if ($fileSize != $fileSizeInFile) {
            throw new Exception("FileSize not match with the file");
        }

        $this->firstIndexPtr = unpack('V', $this->dbBinStr, self::FIRST_INDEX_PTR)[1];
        $lastIndexPtr = unpack('V', $this->dbBinStr, self::END_INDEX_PTR)[1];
        $this->totalIndexBlocks = (int)(($lastIndexPtr - $this->firstIndexPtr) / IndexBlock::getIndexBlockLength($this->dbType)) + 1;

        $headerBlockBytes = substr($this->dbBinStr, self::SUPER_PART_LENGTH, $this->totalHeaderBlockSize);
        $this->initHeaderBlock($headerBlockBytes, $this->totalHeaderBlockSize);
    }

    /**
     * B树模式初始化
     */
    private function initBtreeModeParam(): void
    {
        $this->fseek($this->raf, 0);
        $data = fread($this->raf, self::SUPER_PART_LENGTH);
        $this->totalHeaderBlockSize = unpack('V', $data, self::HEADER_BLOCK_PTR)[1];

        $data = fread($this->raf, $this->totalHeaderBlockSize);
        $this->initHeaderBlock($data, $this->totalHeaderBlockSize);
    }

    /**
     * 初始化头部块
     */
    private function initHeaderBlock(string $headerBytes, int $size): void
    {
        $indexLength = 20;
        $idx = 0;

        for ($i = 0; $i < $size; $i += $indexLength) {
            $dataPtrSegment = substr($headerBytes, $i + 16, 4);
            $dataPtr = unpack('V', $dataPtrSegment, 0)[1];

            if ($dataPtr === 0) {
                break;
            }

            $this->HeaderSip[$idx] = unpack('C*', substr($headerBytes, $i, 16));
            $this->HeaderPtr[$idx] = $dataPtr;
            $idx++;
        }

        $this->headerLength = $idx;
    }

    /**
     * 移动文件指针（考虑头部偏移）
     */
    private function fseek($handler, int $offset): void
    {
        fseek($handler, $this->headerSize + $offset);
    }
}
