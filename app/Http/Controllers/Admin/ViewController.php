<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppModel;
use App\Enums\AppStatus;
use App\Enums\Status;
use App\Models\AdminUser;
use App\Services\DatabaseService;
use App\Services\LoginSecurityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ViewController extends Controller
{
    public function login(Request $request, LoginSecurityService $loginSecurity)
    {
        if (Auth::guard('admin')->check()) {
            return redirect('/admin');
        }

        return view('auth.login', $loginSecurity->issueCaptcha($request, 'admin'));
    }

    public function loginSubmit(Request $request, LoginSecurityService $loginSecurity)
    {
        $validated = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
            'captcha' => 'nullable|string|max:10',
        ]);
        $credentials = [
            'username' => $validated['username'],
            'password' => $validated['password'],
        ];

        if (! $loginSecurity->validateCaptcha($request, 'admin')) {
            return back()->withErrors(['captcha' => '验证码错误或已过期'])->onlyInput('username');
        }

        $identity = $this->adminLockIdentity($credentials['username']);
        if ($loginSecurity->isLocked('admin', $identity)) {
            return $this->adminLockedResponse($loginSecurity, $identity);
        }

        $remember = (bool) $request->input('remember');

        if (Auth::guard('admin')->attempt($credentials, $remember)) {
            return $this->completeAdminLogin($request, $loginSecurity, $identity);
        }

        if ($loginSecurity->recordFailure('admin', $identity)) {
            return $this->adminLockedResponse($loginSecurity, $identity);
        }

        return back()->withErrors(['username' => '用户名或密码错误'])->onlyInput('username');
    }

    private function completeAdminLogin(
        Request $request,
        LoginSecurityService $loginSecurity,
        string $identity
    ) {
        $loginSecurity->clearFailures('admin', $identity);
        $user = Auth::guard('admin')->user();

        if ($user && $user->status === Status::DISABLED) {
            Auth::guard('admin')->logout();

            return back()->withErrors(['username' => '账号已被禁用'])->onlyInput('username');
        }

        $request->session()->regenerate();
        if ($user) {
            $user->update([
                'last_login_at' => now(),
                'last_login_ip' => $request->ip(),
                'login_count' => $user->login_count + 1,
            ]);
            $this->hookManager()->doAction('admin.after_login', $user);
        }

        $redirect = $request->input('redirect');

        return $redirect && str_starts_with($redirect, '/')
            ? redirect($redirect)
            : redirect()->intended('/admin');
    }

    private function adminLockIdentity(string $username): string
    {
        $userId = AdminUser::where('username', $username)->value('id');

        return $userId ? 'id:'.$userId : $username;
    }

    private function adminLockedResponse(LoginSecurityService $loginSecurity, string $identity)
    {
        $seconds = max(1, $loginSecurity->availableIn('admin', $identity));

        return back()->withErrors([
            'username' => "登录失败次数过多，请 {$seconds} 秒后再试",
        ])->onlyInput('username');
    }

    public function logout(Request $request)
    {
        Auth::guard('admin')->logout();
        // 仅刷新 CSRF Token，不销毁整个 Session，避免影响前台 web 端的登录状态
        $request->session()->regenerateToken();

        return redirect('/admin/login');
    }

    /**
     * 获取 HookManager 实例（通过容器获取，与 Service 层保持一致）
     */
    protected function hookManager(): \App\Services\HookManager
    {
        return app(\App\Services\HookManager::class);
    }

    public function index()
    {
        // 内联注入后台界面主题设置（按管理员隔离：个人设置 > 系统级值 > 内置默认），
        // 返回全量有效值，避免每次加载异步拉取造成闪变
        $themeSettings = \App\Http\Controllers\Admin\ThemeSettingController::mergedSettings(auth('admin')->user());

        return view('layouts.admin', ['themeSettings' => $themeSettings]);
    }

    public function dashboard()
    {
        return view('admin.dashboard');
    }

    public function userIndex()
    {
        return view('admin.user.index');
    }

    public function userForm()
    {
        return view('admin.user.form');
    }

    public function roleIndex()
    {
        return view('admin.role.index');
    }

    public function roleForm()
    {
        return view('admin.role.form');
    }

    public function rolePermissions()
    {
        return view('admin.role.permissions');
    }

    public function roleMenus()
    {
        return view('admin.role.menus');
    }

    public function menuIndex()
    {
        return view('admin.menu.index');
    }

    public function menuForm()
    {
        return view('admin.menu.form');
    }

    public function menuTerminal()
    {
        return view('admin.menu.terminal');
    }

    public function menuTerminalForm()
    {
        return view('admin.menu.terminal-form');
    }

    public function accountIndex()
    {
        return view('admin.account.index');
    }

    public function accountPassword()
    {
        return view('admin.account.password');
    }

    public function configIndex()
    {
        return view('admin.config.index');
    }

    public function settingIndex()
    {
        return view('admin.setting.index');
    }

    public function attachmentIndex()
    {
        return view('admin.attachment.index');
    }

    public function logIndex()
    {
        return view('admin.log.index');
    }

    public function environmentIndex()
    {
        return view('admin.environment.index');
    }

    public function environmentPhpinfo()
    {
        ob_start();
        phpinfo();
        $phpinfo = ob_get_clean();

        $phpinfo = preg_replace(
            '#(<body.*?>)(.*?)(</body>)#is',
            '$2',
            $phpinfo
        );

        return response('<!DOCTYPE html><html><head><meta charset="utf-8"><style>body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;font-size:14px;padding:20px;background:#fff;} table{border-collapse:collapse;width:100%;margin-bottom:16px;} td,th{border:1px solid #ddd;padding:8px 12px;text-align:left;} th{background:#f5f5f5;font-weight:600;} h1{font-size:20px;border-bottom:2px solid #5FB878;padding-bottom:8px;} h2{font-size:16px;margin-top:24px;border-bottom:1px solid #eee;padding-bottom:6px;}</style></head><body>' . $phpinfo . '</body></html>');
    }

    public function operationLogIndex()
    {
        return view('admin.operation-log.index');
    }

    public function databaseWelcome()
    {
        return view('admin.database.welcome');
    }

    public function databaseAdvanced()
    {
        return view('admin.database.index');
    }

    public function databaseCheck(string $table)
    {
        $dbService = new DatabaseService;
        $columns = $dbService->getTableColumns($table);

        return view('admin.database.check', compact('table', 'columns'));
    }

    public function databaseRecover(string $table)
    {
        return view('admin.database.recover', compact('table'));
    }

    public function databaseAddFields(string $table)
    {
        $dbService = new DatabaseService;
        $columns = $dbService->getTableColumns($table);

        return view('admin.database.add-fields', compact('table', 'columns'));
    }

    public function databaseEditField(string $table)
    {
        $dbService = new DatabaseService;
        $columns = $dbService->getTableColumns($table);

        return view('admin.database.edit-field', compact('table', 'columns'));
    }

    public function databaseTableAdd(string $table)
    {
        $dbService = new DatabaseService;
        $columns = $dbService->getTableColumns($table);

        return view('admin.database.table-add', compact('table', 'columns'));
    }

    public function databaseTableEdit(string $table)
    {
        $dbService = new DatabaseService;
        $columns = $dbService->getTableColumns($table);

        return view('admin.database.table-edit', compact('table', 'columns'));
    }

    public function databaseTableCopy(string $table)
    {
        $dbService = new DatabaseService;
        $columns = $dbService->getTableColumns($table);

        return view('admin.database.table-copy', compact('table', 'columns'));
    }

    public function categoryIndex()
    {
        return view('admin.content.category.index');
    }

    public function categoryForm()
    {
        return view('admin.content.category.form');
    }

    public function contentTagIndex()
    {
        return view('admin.content.tag.index');
    }

    public function contentTagForm()
    {
        return view('admin.content.tag.form');
    }

    public function modelIndex()
    {
        return view('admin.content.model.index');
    }

    public function modelForm()
    {
        return view('admin.content.model.form');
    }

    public function modelDesign($id)
    {
        return view('admin.content.model.design', ['id' => $id]);
    }

    public function contentIndex()
    {
        return view('admin.content.index');
    }

    public function contentForm()
    {
        return view('admin.content.form');
    }

    public function appIndex()
    {
        return view('admin.app.index');
    }

    public function appMarket()
    {
        return view('admin.app.market');
    }

    public function appLog()
    {
        return view('admin.app.log');
    }

    public function frontUserIndex()
    {
        return view('admin.front-user.index');
    }

    public function frontUserForm()
    {
        return view('admin.front-user.form');
    }

    public function userGroupIndex()
    {
        return view('admin.user-group.index');
    }

    public function disabledApp(string $appId)
    {
        $app = AppModel::where('app_id', $appId)->first();

        if (! $app) {
            abort(404);
        }

        if ($app->status === AppStatus::ENABLED) {
            abort(404);
        }

        return view('errors.app-disabled', ['appName' => $app->name]);
    }
}
