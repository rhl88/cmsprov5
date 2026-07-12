<?php

namespace App\Apps\CmsproUsercenter\Controllers\Slave;

use App\Apps\CmsproUsercenter\Services\SyncService;
use App\Models\ConfigItem;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CallbackController extends Controller
{
    protected SyncService $syncService;

    public function __construct(SyncService $syncService)
    {
        $this->syncService = $syncService;
    }

    /**
     * 处理主站OAuth回调
     */
    public function callback(Request $request)
    {
        $error = $request->query('error');
        if ($error) {
            return redirect('/user/login')->with('error', '主站授权失败：' . ($request->query('error_description') ?? $error));
        }

        $code = $request->query('code');
        $state = $request->query('state');

        if (!$code) {
            return redirect('/user/login')->with('error', '授权码缺失');
        }

        // 验证 state（从 cache 读取，避免跨域 session 丢失）
        $cachedAppId = Cache::get('usercenter:oauth_state:' . $state);
        Cache::forget('usercenter:oauth_state:' . $state);
        if (!$cachedAppId) {
            return redirect('/user/login')->with('error', '状态验证失败，请重新登录');
        }

        $masterUrl = $this->getConfigValue('master_url', '');
        $appId = $this->getConfigValue('master_app_id', '');
        $appSecret = $this->getConfigValue('master_app_secret', '');
        $callbackUrl = url('/usercenter/callback');

        if (empty($masterUrl) || empty($appId) || empty($appSecret)) {
            return redirect('/user/login')->with('error', '用户中心配置不完整');
        }

        // 用授权码换取令牌
        try {
            $tokenResponse = Http::asForm()->post(rtrim($masterUrl, '/') . '/usercenter/oauth/token', [
                'grant_type' => 'authorization_code',
                'code' => $code,
                'client_id' => $appId,
                'client_secret' => $appSecret,
                'redirect_uri' => $callbackUrl,
            ]);

            if (!$tokenResponse->successful()) {
                Log::error('用户中心换取令牌失败', ['response' => $tokenResponse->body()]);
                return redirect('/user/login')->with('error', '令牌获取失败，请重试');
            }

            $tokenData = $tokenResponse->json();
            $accessToken = $tokenData['access_token'];
        } catch (\Throwable $e) {
            Log::error('用户中心换取令牌异常', ['error' => $e->getMessage()]);
            return redirect('/user/login')->with('error', '主站连接失败，请稍后重试');
        }

        // 获取用户信息
        try {
            $userResponse = Http::withToken($accessToken)
                ->get(rtrim($masterUrl, '/') . '/usercenter/oauth/userinfo');

            if (!$userResponse->successful()) {
                return redirect('/user/login')->with('error', '获取用户信息失败');
            }

            $masterUser = $userResponse->json();
        } catch (\Throwable $e) {
            return redirect('/user/login')->with('error', '主站连接失败');
        }

        // 创建或更新本地用户
        $localUser = User::where('usercenter_master_id', $masterUser['id'])->first();

        if (!$localUser) {
            // 检查用户名是否冲突
            $existingUser = User::where('username', $masterUser['username'])->first();
            if ($existingUser) {
                $masterUser['username'] = 'uc_' . $masterUser['id'] . '_' . $masterUser['username'];
            }

            $localUser = User::create([
                'usercenter_master_id' => $masterUser['id'],
                'username' => $masterUser['username'],
                'email' => $masterUser['email'] ?? '',
                'phone' => $masterUser['phone'] ?? '',
                'password' => bcrypt(bin2hex(random_bytes(16))),
                'nickname' => $masterUser['nickname'] ?? $masterUser['username'],
                'avatar' => $masterUser['avatar'] ?? '',
                'status' => $masterUser['status'] ?? 1,
            ]);
        } else {
            $localUser->update([
                'email' => $masterUser['email'] ?? $localUser->email,
                'phone' => $masterUser['phone'] ?? $localUser->phone,
                'nickname' => $masterUser['nickname'] ?? $localUser->nickname,
                'avatar' => $masterUser['avatar'] ?? $localUser->avatar,
            ]);
        }

        // 登录本地用户
        Auth::guard('web')->login($localUser);
        $localUser->incrementLoginCount($request->ip());

        // 触发数据同步
        $syncEnabled = $this->getConfigValue('sync_enabled', '1');
        if ($syncEnabled === '1') {
            try {
                $this->syncService->pullAndSyncUserData($accessToken, $masterUser['id']);
            } catch (\Throwable $e) {
                Log::error('用户中心登录后数据同步失败', [
                    'user_id' => $localUser->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return redirect('/user');
    }

    protected function getConfigValue(string $name, string $default = ''): string
    {
        try {
            $value = ConfigItem::where('code', 'app_cmspro_usercenter_' . $name)->value('value');
            return $value ?? $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }
}
