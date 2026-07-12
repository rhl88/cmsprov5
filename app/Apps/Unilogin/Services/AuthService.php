<?php

namespace App\Apps\Unilogin\Services;

use App\Apps\Unilogin\Models\LoginLog;
use App\Apps\Unilogin\Models\UserSession;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthService
{
    public function __construct(
        protected SessionService $sessionService,
        protected LoginLogService $loginLogService,
        protected IpGuardService $ipGuardService,
        protected RiskAssessmentService $riskAssessmentService,
    ) {}

    public function login(array $credentials): array
    {
        $ip = request()->ip();

        if ($this->ipGuardService->isBlocked($ip)) {
            $this->loginLogService->logFailure($credentials['username'] ?? '', 'password', 'IP已被封禁');
            throw new \RuntimeException('IP已被封禁');
        }

        $riskLevel = $this->riskAssessmentService->assessLogin(null, $ip, 'password');
        if ($riskLevel >= 2) {
            throw new \RuntimeException('登录风险过高，请稍后再试');
        }

        $user = $this->findUserByCredentials($credentials);
        if (!$user) {
            $this->loginLogService->logFailure($credentials['username'] ?? '', 'password', '用户名或密码错误');
            $this->ipGuardService->autoBlockIfNeeded($ip, $this->getRecentFailCount($ip));
            throw new \RuntimeException('用户名或密码错误');
        }

        if ($user->status != 1) {
            $this->loginLogService->logFailure($user->username ?? $user->email, 'password', '账号已被禁用', null, $user->id);
            throw new \RuntimeException('账号已被禁用');
        }

        $sessionId = $this->sessionService->create($user->id, 'password');
        $this->loginLogService->logSuccess($user->id, 'password');

        return [
            'user' => $user,
            'session_id' => $sessionId,
        ];
    }

    public function loginByEmailCode(string $email, string $code): array
    {
        app(VerifyCodeService::class)->verify($email, 2, $code);

        $user = User::where('email', $email)->first();
        if (!$user) {
            throw new \RuntimeException('用户不存在');
        }

        $sessionId = $this->sessionService->create($user->id, 'email_code');
        $this->loginLogService->logSuccess($user->id, 'email_code');

        return [
            'user' => $user,
            'session_id' => $sessionId,
        ];
    }

    public function loginByPhoneCode(string $phone, string $code): array
    {
        app(VerifyCodeService::class)->verify($phone, 2, $code);

        $user = User::where('phone', $phone)->first();
        if (!$user) {
            throw new \RuntimeException('用户不存在');
        }

        $sessionId = $this->sessionService->create($user->id, 'phone_code');
        $this->loginLogService->logSuccess($user->id, 'phone_code');

        return [
            'user' => $user,
            'session_id' => $sessionId,
        ];
    }

    public function resetPassword(string $target, string $code, string $newPassword): void
    {
        app(VerifyCodeService::class)->verify($target, 4, $code);

        $user = User::where('email', $target)->orWhere('phone', $target)->first();
        if (!$user) {
            throw new \RuntimeException('用户不存在');
        }

        $user->password = Hash::make($newPassword);
        $user->save();
    }

    protected function findUserByCredentials(array $credentials): ?User
    {
        $username = $credentials['username'] ?? '';
        $password = $credentials['password'] ?? '';

        $user = User::where('username', $username)
            ->orWhere('email', $username)
            ->orWhere('phone', $username)
            ->first();

        if (!$user || !Hash::check($password, $user->password)) {
            return null;
        }

        return $user;
    }

    protected function getRecentFailCount(string $ip): int
    {
        return LoginLog::where('ip_address', $ip)
            ->where('login_result', 0)
            ->where('create_time', '>=', now()->subMinutes(30))
            ->count();
    }
}
