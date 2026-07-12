<?php

namespace App\Apps\Unilogin\Services;

use App\Apps\Unilogin\Models\VerifyCode;

class VerifyCodeService
{
    public function generate(string $target, int $type, ?string $ip = null): string
    {
        $recentCount = VerifyCode::where('target', $target)
            ->where('code_type', $type)
            ->where('create_time', '>=', now()->subMinute())
            ->count();

        if ($recentCount >= 1) {
            throw new \RuntimeException('发送过于频繁，请稍后再试');
        }

        $dailyCount = VerifyCode::where('target', $target)
            ->where('code_type', $type)
            ->where('create_time', '>=', now()->subDay())
            ->count();

        if ($dailyCount >= 5) {
            throw new \RuntimeException('今日发送次数已达上限');
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        VerifyCode::create([
            'target' => $target,
            'code_type' => $type,
            'code' => $code,
            'expires_at' => now()->addSeconds(config('unilogin.verify_code_ttl', 300)),
            'ip_address' => $ip ?? request()->ip(),
        ]);

        return $code;
    }

    public function verify(string $target, int $type, string $code): bool
    {
        $verifyCode = VerifyCode::where('target', $target)
            ->where('code_type', $type)
            ->where('code', $code)
            ->where('used', 0)
            ->where('expires_at', '>', now())
            ->first();

        if (!$verifyCode) {
            throw new \RuntimeException('验证码无效或已过期');
        }

        $verifyCode->markUsed();
        return true;
    }

    public function sendEmailCode(string $email, int $type): bool
    {
        $code = $this->generate($email, $type);
        return app(NotificationService::class)->sendEmail($email, $this->getTemplateCode($type), ['code' => $code]);
    }

    public function sendPhoneCode(string $phone, int $type): bool
    {
        $code = $this->generate($phone, $type);
        return app(NotificationService::class)->sendSms($phone, $this->getTemplateCode($type), ['code' => $code]);
    }

    protected function getTemplateCode(int $type): string
    {
        return match ($type) {
            1 => 'REGISTER_VERIFY',
            2 => 'LOGIN_VERIFY',
            3 => 'BIND_ACCOUNT',
            4 => 'PASSWORD_RESET',
            5 => 'TWO_FA_CODE',
            default => 'LOGIN_VERIFY',
        };
    }
}
