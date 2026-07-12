<?php

namespace App\Apps\CmsproUsercenter\Controllers\Slave;

use App\Apps\CmsproUsercenter\Services\CryptoService;
use App\Models\ConfigItem;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;

class LoginController extends Controller
{
    protected CryptoService $crypto;

    public function __construct(CryptoService $crypto)
    {
        $this->crypto = $crypto;
    }

    /**
     * 跳转到主站授权页面
     */
    public function login(Request $request)
    {
        $masterUrl = $this->getConfigValue('master_url', '');
        $appId = $this->getConfigValue('master_app_id', '');

        if (empty($masterUrl) || empty($appId)) {
            return response()->view('cmspro.usercenter::Admin.error', [
                'message' => '用户中心未配置，请联系管理员完成主站对接配置',
            ], 503);
        }

        $state = $this->crypto->generateState();
        $callbackUrl = url('/usercenter/callback');

        // 将 state 存入 cache（而非 session），避免跨域重定向时 session 丢失
        Cache::put('usercenter:oauth_state:' . $state, $appId, now()->addMinutes(10));

        $queryParams = http_build_query([
            'response_type' => 'code',
            'client_id' => $appId,
            'redirect_uri' => $callbackUrl,
            'scope' => 'user,points,finance',
            'state' => $state,
        ]);

        return redirect(rtrim($masterUrl, '/') . '/usercenter/oauth/authorize?' . $queryParams);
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
