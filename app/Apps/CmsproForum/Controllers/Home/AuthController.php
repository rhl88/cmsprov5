<?php

namespace App\Apps\CmsproForum\Controllers\Home;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Models\User;

class AuthController extends Controller
{
    /**
     * 登录页面
     */
    public function loginForm(Request $request)
    {
        // 处理前端传递的 redirect 参数，存入 intended URL
        if ($request->filled('redirect')) {
            $request->session()->put('url.intended', $request->input('redirect'));
        }

        return view('cmspro.forum::Home.login');
    }

    /**
     * 登录逻辑：使用 Auth::guard('web')，验证 username/email + password
     */
    public function login(Request $request)
    {
        $validated = $request->validate([
            'account' => 'required|string',
            'password' => 'required|string|min:6',
        ], [
            'account.required' => '请输入账号',
            'password.required' => '请输入密码',
            'password.min' => '密码至少6个字符',
        ]);

        // 支持用户名或邮箱登录
        $credentials = filter_var($validated['account'], FILTER_VALIDATE_EMAIL)
            ? ['email' => $validated['account'], 'password' => $validated['password']]
            : ['username' => $validated['account'], 'password' => $validated['password']];

        if (Auth::guard('web')->attempt($credentials, $request->filled('remember'))) {
            $request->session()->regenerate();

            // 更新最后登录信息
            Auth::guard('web')->user()->update([
                'last_login_at' => now()->format('Y-m-d H:i:s'),
                'last_login_ip' => $request->ip(),
            ]);

            return redirect()->intended(route('forum.index'))
                ->with('success', '登录成功');
        }

        return back()->withInput($request->only('account'))
            ->withErrors(['account' => '账号或密码错误']);
    }

    /**
     * 注册页面
     */
    public function registerForm(Request $request)
    {
        // 处理前端传递的 redirect 参数，存入 intended URL
        if ($request->filled('redirect')) {
            $request->session()->put('url.intended', $request->input('redirect'));
        }

        return view('cmspro.forum::Home.register');
    }

    /**
     * 注册逻辑：创建 User 并登录
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'username' => 'required|string|min:3|max:30|unique:users,username',
            'email' => 'required|email|max:100|unique:users,email',
            'password' => 'required|string|min:6|confirmed',
            'nickname' => 'nullable|string|max:50',
        ], [
            'username.required' => '用户名不能为空',
            'username.min' => '用户名至少3个字符',
            'username.max' => '用户名不能超过30个字符',
            'username.unique' => '该用户名已被注册',
            'email.required' => '邮箱不能为空',
            'email.email' => '邮箱格式不正确',
            'email.max' => '邮箱不能超过100个字符',
            'email.unique' => '该邮箱已被注册',
            'password.required' => '密码不能为空',
            'password.min' => '密码至少6个字符',
            'password.confirmed' => '两次输入的密码不一致',
            'nickname.max' => '昵称不能超过50个字符',
        ]);

        $user = User::create([
            'username' => $validated['username'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'nickname' => $validated['nickname'] ?? $validated['username'],
            'status' => 1,
        ]);

        Auth::guard('web')->login($user);

        return redirect()->intended(route('forum.index'))
            ->with('success', '注册成功，欢迎加入！');
    }

    /**
     * 退出登录
     */
    public function logout(Request $request)
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('forum.index')
            ->with('success', '已退出登录');
    }
}
