<?php

namespace App\Apps\Unilogin\Services;

use App\Apps\Unilogin\Models\User2FA;
use Illuminate\Support\Str;

class TwoFactorService
{
    public function setup(int $userId): array
    {
        $twoFa = User2FA::firstOrCreate(
            ['user_id' => $userId],
            ['secret' => '', 'enabled' => 0]
        );

        $secret = $this->generateSecret();
        $twoFa->secret = $secret;
        $twoFa->save();

        $qrCodeUri = $this->getQrCodeUri($userId, $secret);

        return [
            'secret' => $secret,
            'qr_code_uri' => $qrCodeUri,
        ];
    }

    public function enable(int $userId, string $code): bool
    {
        $twoFa = User2FA::where('user_id', $userId)->first();
        if (!$twoFa) {
            throw new \RuntimeException('请先设置2FA');
        }

        if (!$this->verifyTotp($twoFa->secret, $code)) {
            throw new \RuntimeException('验证码错误');
        }

        $twoFa->enabled = 1;
        $twoFa->backup_codes = json_encode($this->generateBackupCodes($userId));
        $twoFa->save();

        return true;
    }

    public function disable(int $userId, string $code): bool
    {
        $twoFa = User2FA::where('user_id', $userId)->first();
        if (!$twoFa) {
            throw new \RuntimeException('2FA未设置');
        }

        if (!$this->verifyTotp($twoFa->secret, $code) && !$this->verifyBackupCode($userId, $code)) {
            throw new \RuntimeException('验证码错误');
        }

        $twoFa->enabled = 0;
        $twoFa->save();

        return true;
    }

    public function verify(int $userId, string $code): bool
    {
        $twoFa = User2FA::where('user_id', $userId)->where('enabled', 1)->first();
        if (!$twoFa) {
            return false;
        }

        if ($this->verifyTotp($twoFa->secret, $code)) {
            return true;
        }

        return $this->verifyBackupCode($userId, $code);
    }

    public function generateBackupCodes(int $userId): array
    {
        $codes = [];
        for ($i = 0; $i < 10; $i++) {
            $codes[] = strtoupper(Str::random(8));
        }

        $twoFa = User2FA::where('user_id', $userId)->first();
        if ($twoFa) {
            $twoFa->backup_codes = json_encode($codes);
            $twoFa->save();
        }

        return $codes;
    }

    protected function verifyBackupCode(int $userId, string $code): bool
    {
        $twoFa = User2FA::where('user_id', $userId)->where('enabled', 1)->first();
        if (!$twoFa || !$twoFa->backup_codes) {
            return false;
        }

        $codes = json_decode($twoFa->backup_codes, true) ?? [];
        $index = array_search($code, $codes);
        if ($index === false) {
            return false;
        }

        unset($codes[$index]);
        $twoFa->backup_codes = json_encode(array_values($codes));
        $twoFa->save();

        return true;
    }

    protected function generateSecret(): string
    {
        return strtoupper(Str::random(32));
    }

    protected function getQrCodeUri(int $userId, string $secret): string
    {
        $systemName = config('unilogin.system_name', 'UniLogin');
        $user = \App\Models\User::find($userId);
        $label = urlencode($systemName . ':' . ($user->email ?? $user->username ?? ''));
        return "otpauth://totp/{$label}?secret={$secret}&issuer=" . urlencode($systemName);
    }

    protected function verifyTotp(string $secret, string $code): bool
    {
        if (strlen($code) !== 6 || !ctype_digit($code)) {
            return false;
        }

        $timeSlice = floor(time() / 30);

        for ($i = -1; $i <= 1; $i++) {
            $calculatedCode = $this->calculateTotp($secret, $timeSlice + $i);
            if (hash_equals($calculatedCode, $code)) {
                return true;
            }
        }

        return false;
    }

    protected function calculateTotp(string $secret, float $timeSlice): string
    {
        $key = Base32::decode($secret);
        $time = pack('N', (int) $timeSlice);
        $time = str_pad($time, 8, chr(0), STR_PAD_LEFT);
        $hash = hash_hmac('sha1', $time, $key, true);
        $offset = ord($hash[19]) & 0xf;
        $code = (
            ((ord($hash[$offset + 0]) & 0x7f) << 24) |
            ((ord($hash[$offset + 1]) & 0xff) << 16) |
            ((ord($hash[$offset + 2]) & 0xff) << 8) |
            (ord($hash[$offset + 3]) & 0xff)
        ) % 1000000;

        return str_pad((string) $code, 6, '0', STR_PAD_LEFT);
    }
}
