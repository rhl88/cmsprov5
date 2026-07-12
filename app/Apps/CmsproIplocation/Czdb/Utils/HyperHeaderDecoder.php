<?php

namespace App\Apps\CmsproIplocation\Czdb\Utils;

use App\Apps\CmsproIplocation\Czdb\Entity\DecryptedBlock;
use App\Apps\CmsproIplocation\Czdb\Entity\HyperHeaderBlock;
use Exception;

class HyperHeaderDecoder
{
    /**
     * 解密超头部信息
     *
     * @param resource $is 文件句柄
     * @param string   $key 解密密钥
     * @return HyperHeaderBlock
     * @throws Exception
     */
    public static function decrypt($is, string $key): HyperHeaderBlock
    {
        $headerBytes = fread($is, HyperHeaderBlock::HEADER_SIZE);

        $version = unpack('V', $headerBytes, 0)[1];
        $clientId = unpack('V', $headerBytes, 4)[1];
        $encryptedBlockSize = unpack('V', $headerBytes, 8)[1];

        $encryptedBytes = fread($is, $encryptedBlockSize);

        $decryptedBlock = DecryptedBlock::decrypt($key, $encryptedBytes);

        if ($decryptedBlock->getClientId() != $clientId) {
            throw new Exception("Wrong clientId");
        }

        $currentDate = intval(date("ymd"));
        if ($decryptedBlock->getExpirationDate() < $currentDate) {
            throw new Exception("DB is expired");
        }

        $hyperHeaderBlock = new HyperHeaderBlock();
        $hyperHeaderBlock->setVersion($version);
        $hyperHeaderBlock->setClientId($clientId);
        $hyperHeaderBlock->setEncryptedBlockSize($encryptedBlockSize);
        $hyperHeaderBlock->setDecryptedBlock($decryptedBlock);

        return $hyperHeaderBlock;
    }
}
