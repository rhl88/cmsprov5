<?php

namespace App\Apps\Payment\Services;

use Illuminate\Support\Facades\Crypt;

class EncryptionService
{
    public function encrypt(array $data): string
    {
        return Crypt::encryptString(json_encode($data));
    }

    public function decrypt(string $encrypted): array
    {
        return json_decode(Crypt::decryptString($encrypted), true);
    }

    public function encryptString(string $value): string
    {
        return Crypt::encryptString($value);
    }

    public function decryptString(string $encrypted): string
    {
        return Crypt::decryptString($encrypted);
    }
}
