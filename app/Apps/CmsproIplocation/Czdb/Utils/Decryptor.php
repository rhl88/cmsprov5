<?php

namespace App\Apps\CmsproIplocation\Czdb\Utils;

class Decryptor
{
    private string $keyBytes;
    private int $keyBytesLen;

    public function __construct(string $key)
    {
        $this->keyBytes = base64_decode($key);
        $this->keyBytesLen = strlen($this->keyBytes);
    }

    public function decrypt(string $data): string
    {
        $result = '';

        for ($i = 0, $dataLen = strlen($data); $i < $dataLen; $i++) {
            $result .= $data[$i] ^ $this->keyBytes[$i % $this->keyBytesLen];
        }

        return $result;
    }
}
