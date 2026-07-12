<?php

namespace App\Apps\CmsproIplocation\Czdb\Entity;

use App\Apps\CmsproIplocation\Czdb\Utils\ByteUtil;

class DecryptedBlock
{
    private int $clientId;
    private int $expirationDate;
    private int $randomSize;

    public function getClientId(): int
    {
        return $this->clientId;
    }

    public function setClientId(int $clientId): void
    {
        $this->clientId = $clientId;
    }

    public function getExpirationDate(): int
    {
        return $this->expirationDate;
    }

    public function setExpirationDate(int $expirationDate): void
    {
        $this->expirationDate = $expirationDate;
    }

    public function getRandomSize(): int
    {
        return $this->randomSize;
    }

    public function setRandomSize(int $randomSize): void
    {
        $this->randomSize = $randomSize;
    }

    /**
     * 使用AES解密加密字节数组
     *
     * @param string $key           Base64编码的AES密钥
     * @param string $encryptedBytes 加密的字节数组
     * @return self
     * @throws Exception
     */
    public static function decrypt(string $key, string $encryptedBytes): self
    {
        $keyBytes = base64_decode($key);
        $decryptedBytes = openssl_decrypt($encryptedBytes, 'AES-128-ECB', $keyBytes, OPENSSL_RAW_DATA);
        $decryptedBytes = array_values(unpack('C*', $decryptedBytes));

        $block = new self();
        $block->setClientId(ByteUtil::getIntLong($decryptedBytes, 0) >> 20);
        $block->setExpirationDate(ByteUtil::getIntLong($decryptedBytes, 0) & 0xFFFFF);
        $block->setRandomSize(ByteUtil::getIntLong($decryptedBytes, 4));

        return $block;
    }
}
