<?php

namespace App\Http\Controllers\User;

use App\Enums\AppStatus;
use App\Http\Controllers\Controller;
use App\Models\AppModel;
use App\Models\User;
use App\Services\LoginSecurityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ViewController extends Controller
{
    public function login(Request $request, LoginSecurityService $loginSecurity)
    {
        if (Auth::guard('web')->check()) {
            return redirect('/user/');
        }

        return view('user.login', $loginSecurity->issueCaptcha($request, 'user'));
    }

    public function register()
    {
        if (Auth::guard('web')->check()) {
            return redirect('/user/');
        }

        return view('user.register', ['mailConfigured' => mail_configured()]);
    }

    public function forgotPassword()
    {
        if (Auth::guard('web')->check()) {
            return redirect('/user/');
        }

        return view('user.forgot-password');
    }

    public function loginSubmit(Request $request, LoginSecurityService $loginSecurity)
    {
        $validated = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
            'captcha' => 'nullable|string|max:10',
        ]);

        if (! $loginSecurity->validateCaptcha($request, 'user')) {
            return back()->withErrors(['captcha' => '验证码错误或已过期'])->onlyInput('username');
        }

        $loginField = $this->resolveLoginField($validated['username']);
        $attemptData = [
            $loginField => $validated['username'],
            'password' => $validated['password'],
            'status' => 1,
        ];
        $identity = $this->userLockIdentity($loginField, $validated['username']);

        if ($loginSecurity->isLocked('user', $identity)) {
            return $this->userLockedResponse($loginSecurity, $identity);
        }

        $remember = (bool) $request->input('remember');

        if (Auth::guard('web')->attempt($attemptData, $remember)) {
            $loginSecurity->clearFailures('user', $identity);
            $request->session()->regenerate();
            $user = Auth::guard('web')->user();
            $user->incrementLoginCount($request->ip());

            // 支持登录后回跳 redirect 参数：仅允许站内相对路径（防开放重定向），否则回退默认首页
            $redirect = $request->input('redirect');
            if (is_string($redirect) && $redirect !== '' && $redirect[0] === '/'
                && !str_starts_with($redirect, '//') && !str_starts_with($redirect, '/\\')) {
                return redirect($redirect);
            }

            return redirect()->intended('/user/');
        }

        if ($loginSecurity->recordFailure('user', $identity)) {
            return $this->userLockedResponse($loginSecurity, $identity);
        }

        return back()->withErrors(['username' => '账号或密码错误'])->onlyInput('username');
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        // 仅刷新 CSRF Token，不销毁整个 Session，避免影响后台 admin 端的登录状态
        $request->session()->regenerateToken();

        return redirect('/user/login');
    }

    public function index()
    {
        return view('layouts.user');
    }

    public function dashboard()
    {
        return view('user.dashboard');
    }

    public function accountIndex()
    {
        return view('user.account.index');
    }

    public function accountPassword()
    {
        return view('user.account.password');
    }

    public function disabledApp(string $appId)
    {
        $app = AppModel::where('app_id', $appId)->first();

        if (! $app || $app->status === AppStatus::ENABLED) {
            abort(404);
        }

        return view('errors.user-app-disabled', ['appName' => $app->name]);
    }

    private function resolveLoginField(string $input): string
    {
        if (filter_var($input, FILTER_VALIDATE_EMAIL)) {
            return 'email';
        }

        if (preg_match('/^1[3-9]\d{9}$/', $input)) {
            return 'phone';
        }

        return 'username';
    }

    private function userLockIdentity(string $field, string $value): string
    {
        $userId = User::where($field, $value)->value('id');

        return $userId ? 'id:'.$userId : $value;
    }

    private function userLockedResponse(LoginSecurityService $loginSecurity, string $identity)
    {
        $seconds = max(1, $loginSecurity->availableIn('user', $identity));

        return back()->withErrors([
            'username' => "登录失败次数过多，请 {$seconds} 秒后再试",
        ])->onlyInput('username');
    }
}
