<?php

namespace App\Apps\CmsproIplocation\Czdb\Entity;

class DataBlock
{
    private string $region;
    private int $dataPtr;

    public function __construct(string $region, int $dataPtr)
    {
        $this->region = $region;
        $this->dataPtr = $dataPtr;
    }

    /**
     * 获取归属地信息
     *
     * @param string|null $geoMapData      地理映射数据
     * @param int         $columnSelection  列选择掩码
     * @return string|null
     */
    public function getRegion(?string $geoMapData, int $columnSelection): ?string
    {
        try {
            return $this->unpack($geoMapData, $columnSelection);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * 解包归属地数据（纯PHP实现，不依赖msgpack扩展）
     */
    private function unpack(?string $geoMapData, int $columnSelection): ?string
    {
        $offset = 0;
        $geoPosMixSize = $this->readInt($this->region, $offset);
        $geoPosMixSize = $geoPosMixSize & 0xFFFFFFFF;
        $otherData = $this->readStr($this->region, $offset);

        if ($geoPosMixSize == 0) {
            return $otherData;
        }

        $dataLen = ($geoPosMixSize >> 24) & 0xFF;
        $dataPtr = $geoPosMixSize & 0x00FFFFFF;

        $regionData = substr($geoMapData, $dataPtr, $dataLen);

        $offset = 0;
        $columnNumber = $this->readArrayHeader($regionData, $offset);

        $parts = [];
        for ($i = 0; $i < $columnNumber; $i++) {
            $columnSelected = (($columnSelection >> ($i + 1)) & 1) == 1;
            $value = $this->readStr($regionData, $offset);

            if ($columnSelected) {
                $parts[] = $value;
            }
        }

        $result = implode('|', $parts);
        if (!empty($otherData)) {
            $result .= '|' . $otherData;
        }

        return $result;
    }

    /**
     * 读取msgpack整数
     */
    private function readInt(string $data, int &$offset): int
    {
        $byte = ord($data[$offset]);

        // positive fixint: 0x00-0x7f
        if ($byte <= 0x7f) {
            $offset++;
            return $byte;
        }

        // negative fixint: 0xe0-0xff
        if ($byte >= 0xe0) {
            $offset++;
            return $byte - 0x100;
        }

        // uint8
        if ($byte === 0xcc) {
            $offset++;
            $val = ord($data[$offset]);
            $offset++;
            return $val;
        }

        // uint16
        if ($byte === 0xcd) {
            $offset++;
            $val = unpack('n', $data, $offset)[1];
            $offset += 2;
            return $val;
        }

        // uint32
        if ($byte === 0xce) {
            $offset++;
            $val = unpack('N', $data, $offset)[1];
            $offset += 4;
            return $val;
        }

        // int8
        if ($byte === 0xd0) {
            $offset++;
            $val = unpack('c', $data, $offset)[1];
            $offset++;
            return $val;
        }

        // int16
        if ($byte === 0xd1) {
            $offset++;
            $val = unpack('n', $data, $offset)[1];
            if ($val >= 0x8000) {
                $val -= 0x10000;
            }
            $offset += 2;
            return $val;
        }

        // int32
        if ($byte === 0xd2) {
            $offset++;
            $val = unpack('N', $data, $offset)[1];
            if ($val >= 0x80000000) {
                $val -= 0x100000000;
            }
            $offset += 4;
            return $val;
        }

        throw new \RuntimeException("不支持的msgpack整数类型: 0x" . dechex($byte));
    }

    /**
     * 读取msgpack字符串
     */
    private function readStr(string $data, int &$offset): string
    {
        $byte = ord($data[$offset]);

        // fixstr: 0xa0-0xbf
        if ($byte >= 0xa0 && $byte <= 0xbf) {
            $len = $byte & 0x1f;
            $offset++;
            $str = substr($data, $offset, $len);
            $offset += $len;
            return $str;
        }

        // str8: 0xd9
        if ($byte === 0xd9) {
            $offset++;
            $len = ord($data[$offset]);
            $offset++;
            $str = substr($data, $offset, $len);
            $offset += $len;
            return $str;
        }

        // str16: 0xda
        if ($byte === 0xda) {
            $offset++;
            $len = unpack('n', $data, $offset)[1];
            $offset += 2;
            $str = substr($data, $offset, $len);
            $offset += $len;
            return $str;
        }

        // str32: 0xdb
        if ($byte === 0xdb) {
            $offset++;
            $len = unpack('N', $data, $offset)[1];
            $offset += 4;
            $str = substr($data, $offset, $len);
            $offset += $len;
            return $str;
        }

        // nil: 0xc0
        if ($byte === 0xc0) {
            $offset++;
            return '';
        }

        throw new \RuntimeException("不支持的msgpack字符串类型: 0x" . dechex($byte));
    }

    /**
     * 读取msgpack数组头
     */
    private function readArrayHeader(string $data, int &$offset): int
    {
        $byte = ord($data[$offset]);

        // fixarray: 0x90-0x9f
        if ($byte >= 0x90 && $byte <= 0x9f) {
            $offset++;
            return $byte & 0x0f;
        }

        // array16: 0xdc
        if ($byte === 0xdc) {
            $offset++;
            $len = unpack('n', $data, $offset)[1];
            $offset += 2;
            return $len;
        }

        // array32: 0xdd
        if ($byte === 0xdd) {
            $offset++;
            $len = unpack('N', $data, $offset)[1];
            $offset += 4;
            return $len;
        }

        throw new \RuntimeException("不支持的msgpack数组类型: 0x" . dechex($byte));
    }
}
