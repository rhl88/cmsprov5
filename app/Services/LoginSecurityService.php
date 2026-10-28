<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

class LoginSecurityService
{
    private const CAPTCHA_LIFETIME_SECONDS = 300;

    private const DEFAULT_LOCK_ATTEMPTS = 5;

    private const DEFAULT_LOCK_DURATION_MINUTES = 30;

    private ?array $securityConfig = null;

    public function isCaptchaEnabled(): bool
    {
        return $this->configValue('login_captcha', '0') === '1';
    }

    /**
     * 生成一次性登录验证码，并保存到当前会话。
     */
    public function issueCaptcha(Request $request, string $scene): array
    {
        if (! $this->isCaptchaEnabled()) {
            return ['captcha_enabled' => false, 'captcha_image' => null];
        }

        $code = $this->randomCaptchaCode();
        $request->session()->put($this->captchaCodeKey($scene), $code);
        $request->session()->put($this->captchaTimeKey($scene), time());

        return [
            'captcha_enabled' => true,
            'captcha_image' => $this->renderCaptchaImage($code),
        ];
    }

    /**
     * 校验并立即销毁验证码，防止同一验证码被重复使用。
     */
    public function validateCaptcha(Request $request, string $scene): bool
    {
        if (! $this->isCaptchaEnabled()) {
            return true;
        }

        $codeKey = $this->captchaCodeKey($scene);
        $timeKey = $this->captchaTimeKey($scene);
        $expected = (string) $request->session()->pull($codeKey, '');
        $issuedAt = (int) $request->session()->pull($timeKey, 0);
        $submitted = strtoupper(trim((string) $request->input('captcha', '')));

        if ($expected === '' || $submitted === '' || time() - $issuedAt > self::CAPTCHA_LIFETIME_SECONDS) {
            return false;
        }

        return hash_equals($expected, $submitted);
    }

    public function isLocked(string $scene, string $identity): bool
    {
        return RateLimiter::tooManyAttempts($this->throttleKey($scene, $identity), $this->lockAttempts());
    }

    public function availableIn(string $scene, string $identity): int
    {
        return RateLimiter::availableIn($this->throttleKey($scene, $identity));
    }

    /**
     * 记录一次失败；返回是否已达到锁定阈值。
     */
    public function recordFailure(string $scene, string $identity): bool
    {
        $key = $this->throttleKey($scene, $identity);
        RateLimiter::hit($key, $this->lockDurationSeconds());

        return RateLimiter::attempts($key) >= $this->lockAttempts();
    }

    public function clearFailures(string $scene, string $identity): void
    {
        RateLimiter::clear($this->throttleKey($scene, $identity));
    }

    public function lockDurationMinutes(): int
    {
        $minutes = (int) $this->configValue(
            'login_lock_duration',
            (string) self::DEFAULT_LOCK_DURATION_MINUTES
        );

        return min(1440, max(1, $minutes));
    }

    private function lockAttempts(): int
    {
        $attempts = (int) $this->configValue('login_lock_attempts', (string) self::DEFAULT_LOCK_ATTEMPTS);

        return min(100, max(1, $attempts));
    }

    private function lockDurationSeconds(): int
    {
        return $this->lockDurationMinutes() * 60;
    }

    private function configValue(string $code, string $default): string
    {
        if ($this->securityConfig === null) {
            try {
                $this->securityConfig = DB::table('config_items')
                    ->whereIn('code', ['login_captcha', 'login_lock_attempts', 'login_lock_duration'])
                    ->where('status', 1)
                    ->pluck('value', 'code')
                    ->map(fn ($value) => (string) $value)
                    ->all();
            } catch (\Throwable) {
                $this->securityConfig = [];
            }
        }

        return $this->securityConfig[$code] ?? $default;
    }

    private function throttleKey(string $scene, string $identity): string
    {
        $normalizedIdentity = mb_strtolower(trim($identity));

        return 'login_security:'.$scene.':'.hash('sha256', $normalizedIdentity);
    }

    private function captchaCodeKey(string $scene): string
    {
        return "login_security.captcha.{$scene}.code";
    }

    private function captchaTimeKey(string $scene): string
    {
        return "login_security.captcha.{$scene}.issued_at";
    }

    private function randomCaptchaCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $code = '';

        for ($index = 0; $index < 5; $index++) {
            $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $code;
    }

    private function renderCaptchaImage(string $code): string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return $this->renderSvgCaptcha($code);
        }

        $image = imagecreatetruecolor(150, 44);
        if ($image === false) {
            return $this->renderSvgCaptcha($code);
        }

        $background = imagecolorallocate($image, 247, 249, 252);
        $foreground = imagecolorallocate($image, 45, 55, 72);
        imagefill($image, 0, 0, $background);

        for ($index = 0; $index < 8; $index++) {
            $noise = imagecolorallocate($image, random_int(150, 220), random_int(150, 220), random_int(150, 220));
            imageline($image, random_int(0, 149), random_int(0, 43), random_int(0, 149), random_int(0, 43), $noise);
        }

        imagestring($image, 5, 30, 14, $code, $foreground);
        ob_start();
        imagepng($image);
        $contents = (string) ob_get_clean();
        imagedestroy($image);

        return 'data:image/png;base64,'.base64_encode($contents);
    }

    private function renderSvgCaptcha(string $code): string
    {
        $safeCode = htmlspecialchars($code, ENT_QUOTES | ENT_XML1, 'UTF-8');
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="150" height="44">'
            .'<rect width="150" height="44" fill="#f7f9fc"/>'
            .'<text x="30" y="29" font-size="22" font-family="monospace" fill="#2d3748">'
            .$safeCode.'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
