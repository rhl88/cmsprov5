<?php

namespace App\Apps\CmsproUsercenter\Services;

use Illuminate\Support\Facades\Crypt;

class CryptoService
{
    /**
     * 生成 HMAC-SHA256 签名
     */
    public function sign(string $payload, string $timestamp, string $secret): string
    {
        $data = $payload . $timestamp;
        return 'sha256=' . hash_hmac('sha256', $data, $secret);
    }

    /**
     * 验证签名
     */
    public function verifySignature(string $payload, string $timestamp, string $signature, string $secret): bool
    {
        $expected = $this->sign($payload, $timestamp, $secret);
        return hash_equals($expected, $signature);
    }

    /**
     * 验证时间戳是否在容差范围内
     */
    public function verifyTimestamp(string $timestamp, int $tolerance = 300): bool
    {
        $ts = strtotime($timestamp);
        if ($ts === false) {
            return false;
        }
        return abs(time() - $ts) <= $tolerance;
    }

    /**
     * 加密密钥存储
     */
    public function encryptSecret(string $plainSecret): string
    {
        return Crypt::encrypt($plainSecret);
    }

    /**
     * 解密密钥
     */
    public function decryptSecret(string $encryptedSecret): string
    {
        return Crypt::decrypt($encryptedSecret);
    }

    /**
     * 生成随机 state 参数
     */
    public function generateState(): string
    {
        return bin2hex(random_bytes(16));
    }

    /**
     * 生成授权码
     */
    public function generateAuthCode(): string
    {
        return bin2hex(random_bytes(32));
    }

    /**
     * 生成 access_token
     */
    public function generateAccessToken(): string
    {
        return 'uc_at_' . bin2hex(random_bytes(32));
    }

    /**
     * 生成 refresh_token
     */
    public function generateRefreshToken(): string
    {
        return 'uc_rt_' . bin2hex(random_bytes(32));
    }
}
