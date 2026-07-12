<?php

namespace App\Apps\CmsproIplocation\Czdb\Entity;

use App\Apps\CmsproIplocation\Czdb\Utils\ByteUtil;

class HyperHeaderBlock
{
    public const HEADER_SIZE = 12;

    protected int $version;
    protected int $clientId;
    protected int $encryptedBlockSize;
    protected string $encryptedData = '';
    protected DecryptedBlock $decryptedBlock;

    public function getVersion(): int
    {
        return $this->version;
    }

    public function setVersion(int $version): void
    {
        $this->version = $version;
    }

    public function getClientId(): int
    {
        return $this->clientId;
    }

    public function setClientId(int $clientId): void
    {
        $this->clientId = $clientId;
    }

    public function getEncryptedBlockSize(): int
    {
        return $this->encryptedBlockSize;
    }

    public function setEncryptedBlockSize(int $encryptedBlockSize): void
    {
        $this->encryptedBlockSize = $encryptedBlockSize;
    }

    public function getDecryptedBlock(): DecryptedBlock
    {
        return $this->decryptedBlock;
    }

    public function setDecryptedBlock(DecryptedBlock $decryptedBlock): void
    {
        $this->decryptedBlock = $decryptedBlock;
    }

    public function getHeaderSize(): int
    {
        return self::HEADER_SIZE + $this->encryptedBlockSize + $this->decryptedBlock->getRandomSize();
    }
}
