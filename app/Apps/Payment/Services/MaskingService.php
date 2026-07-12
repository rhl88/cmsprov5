<?php

namespace App\Apps\Payment\Services;

class MaskingService
{
    public function maskPhone(?string $phone): string
    {
        if (!$phone || strlen($phone) < 7) {
            return $phone ?? '';
        }
        return substr($phone, 0, 3) . '****' . substr($phone, -4);
    }

    public function maskEmail(?string $email): string
    {
        if (!$email || !str_contains($email, '@')) {
            return $email ?? '';
        }
        $parts = explode('@', $email);
        $name = $parts[0];
        $domain = $parts[1];
        $maskedName = strlen($name) > 2
            ? substr($name, 0, 1) . '***' . substr($name, -1)
            : $name[0] . '***';
        return $maskedName . '@' . $domain;
    }

    public function maskApiKey(?string $key): string
    {
        if (!$key || strlen($key) < 8) {
            return $key ?? '';
        }
        return substr($key, 0, 4) . '****' . substr($key, -4);
    }

    public function maskSecret(?string $secret): string
    {
        if (!$secret || strlen($secret) < 8) {
            return '****';
        }
        return '****' . substr($secret, -4);
    }

    public function maskIp(?string $ip): string
    {
        if (!$ip) {
            return '';
        }
        $parts = explode('.', $ip);
        if (count($parts) === 4) {
            return $parts[0] . '.' . $parts[1] . '.****';
        }
        return $ip;
    }

    public function maskBankCard(?string $cardNo): string
    {
        if (!$cardNo || strlen($cardNo) < 8) {
            return $cardNo ?? '';
        }
        return substr($cardNo, 0, 4) . ' **** **** ' . substr($cardNo, -4);
    }
}
