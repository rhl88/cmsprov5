<?php

namespace App\Apps\Onlinepay\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ConfigItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

class SettingController extends Controller
{
    /**
     * 允许保存的配置键白名单（与 manifest.json 一致）
     */
    private const ALLOWED_KEYS = [
        // 微信支付
        'wechat_mch_id', 'wechat_app_id', 'wechat_api_v3_key',
        'wechat_merchant_cert_serial_no', 'wechat_merchant_private_key_path',
        'wechat_mp_app_id', 'wechat_mp_app_secret',
        'wechat_miniapp_app_id', 'wechat_miniapp_app_secret',
        'wechat_public_key_id', 'wechat_public_key_path',
        'wechat_notify_url', 'wechat_enabled',
        // 支付宝
        'alipay_app_id', 'alipay_merchant_private_key', 'alipay_public_key',
        'alipay_notify_url', 'alipay_return_url', 'alipay_sandbox', 'alipay_enabled',
        // QQ钱包
        'qqpay_app_id', 'qqpay_mch_id', 'qqpay_api_key', 'qqpay_op_user_passwd',
        'qqpay_notify_url', 'qqpay_enabled',
        // 银联
        'unionpay_mer_id', 'unionpay_cert_id', 'unionpay_private_key_path',
        'unionpay_public_key_path', 'unionpay_notify_url', 'unionpay_front_url',
        'unionpay_sandbox', 'unionpay_enabled',
        // 支付设置
        'order_prefix', 'order_timeout', 'notify_max_retry',
        'user_refund_enabled', 'refund_review_enabled', 'api_secret',
        'ssl_verify', 'ssl_ca_path',
    ];

    /**
     * switch 类型配置键（未勾选时兜底为 '0'）
     */
    private const SWITCH_KEYS = [
        'wechat_enabled', 'alipay_enabled', 'qqpay_enabled', 'unionpay_enabled',
        'alipay_sandbox', 'unionpay_sandbox',
        'user_refund_enabled', 'refund_review_enabled',
        'ssl_verify',
    ];

    public function index()
    {
        return view('onlinepay::Admin.settings.index');
    }

    public function getSettings()
    {
        $settings = [];
        $tipsMap = $this->getManifestTips();

        foreach (self::ALLOWED_KEYS as $key) {
            $code = 'app_onlinepay_'.$key;
            $item = ConfigItem::where('code', $code)->first();
            $settings[$key] = $item ? (string) $item->value : '';
        }

        return response()->json([
            'code' => 0,
            'data' => $settings,
            'tips' => $tipsMap,
        ]);
    }

    /**
     * 从 manifest.json 读取各配置项的 tips 提示
     *
     * @return array<string,string> 配置键名 → tips
     */
    private function getManifestTips(): array
    {
        $manifestPath = base_path('app/Apps/Onlinepay/manifest.json');
        if (! file_exists($manifestPath)) {
            return [];
        }

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        if (! is_array($manifest)) {
            return [];
        }

        $tips = [];
        foreach ($manifest['config_groups'] ?? [] as $group) {
            foreach ($group['items'] ?? [] as $item) {
                if (isset($item['name'], $item['tips'])) {
                    $tips[$item['name']] = $item['tips'];
                }
            }
        }

        return $tips;
    }

    public function update(Request $request)
    {
        $input = $request->all();

        foreach (self::SWITCH_KEYS as $key) {
            $input[$key] = $this->normalizeSwitch($input[$key] ?? null);
        }

        foreach (self::ALLOWED_KEYS as $key) {
            if (! array_key_exists($key, $input)) {
                continue;
            }

            $code = 'app_onlinepay_'.$key;
            $item = ConfigItem::where('code', $code)->first();
            if ($item) {
                $item->update(['value' => (string) $input[$key]]);
            }
        }

        $this->clearCache();

        return response()->json(['code' => 0, 'message' => '设置保存成功']);
    }

    /**
     * 检查 SSL 证书配置状态
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function checkSsl()
    {
        $curlCainfo = ini_get('curl.cainfo');
        $opensslCafile = ini_get('openssl.cafile');

        $caPath = storage_path('app/onlinepay/certs/cacert.pem');
        $caExists = file_exists($caPath);

        $sslVerify = $this->getConfigValue('ssl_verify', '1');
        $sslCaPath = $this->getConfigValue('ssl_ca_path', '');

        $status = 'ok';
        $message = 'SSL 证书配置正常';

        if ($sslVerify === '0') {
            $status = 'disabled';
            $message = '当前已关闭 SSL 证书验证（不推荐，存在安全风险）';
        } elseif ($sslCaPath !== '' && file_exists(storage_path($sslCaPath))) {
            $status = 'ok';
            $message = '已配置 CA 证书：' . $sslCaPath;
        } elseif ($curlCainfo && file_exists($curlCainfo)) {
            $status = 'ok';
            $message = '使用 php.ini 配置的 CA 证书：' . $curlCainfo;
        } elseif ($caExists) {
            $status = 'ok';
            $message = '已下载 CA 证书到 storage/app/onlinepay/certs/cacert.pem，但未配置 ssl_ca_path';
        } else {
            $status = 'error';
            $message = '未找到可用的 CA 证书。请点击「下载证书」或手动配置 php.ini 的 curl.cainfo';
        }

        return response()->json([
            'code' => 0,
            'data' => [
                'status' => $status,
                'message' => $message,
                'curl_cainfo' => $curlCainfo,
                'openssl_cafile' => $opensslCafile,
                'ca_file_exists' => $caExists,
                'ssl_verify' => $sslVerify,
                'ssl_ca_path' => $sslCaPath,
            ],
        ]);
    }

    /**
     * 下载 CA 证书到 storage/app/onlinepay/certs/cacert.pem
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function downloadCaCert()
    {
        $dir = storage_path('app/onlinepay/certs');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $target = $dir . '/cacert.pem';

        try {
            $content = file_get_contents('https://curl.se/ca/cacert.pem');

            if ($content === false || strlen($content) < 1000) {
                return response()->json(['code' => 1, 'message' => 'CA 证书下载失败，请检查服务器外网访问']);
            }

            file_put_contents($target, $content);

            // 自动填入 ssl_ca_path
            $this->saveConfigValue('ssl_ca_path', 'app/onlinepay/certs/cacert.pem');

            return response()->json([
                'code' => 0,
                'message' => 'CA 证书下载成功',
                'data' => [
                    'path' => 'app/onlinepay/certs/cacert.pem',
                    'size' => strlen($content),
                ],
            ]);
        } catch (\Throwable $e) {
            Log::error('CA 证书下载失败：' . $e->getMessage());
            return response()->json(['code' => 1, 'message' => 'CA 证书下载失败：' . $e->getMessage()]);
        }
    }

    private function normalizeSwitch(mixed $value): string
    {
        return in_array($value, ['on', 'true', true, 1, '1'], true) ? '1' : '0';
    }

    private function clearCache(): void
    {
        try {
            Artisan::call('config:clear');
        } catch (\Throwable $e) {
            Log::warning('清理配置缓存失败：'.$e->getMessage());
        }
    }

    /**
     * 读取配置项值
     *
     * @param string $key 配置键名（不含前缀）
     * @param string $default 默认值
     * @return string
     */
    private function getConfigValue(string $key, string $default = ''): string
    {
        $item = ConfigItem::where('code', 'app_onlinepay_' . $key)->first();
        return $item ? (string) $item->value : $default;
    }

    /**
     * 保存配置项值
     *
     * @param string $key 配置键名（不含前缀）
     * @param string $value 配置值
     * @return void
     */
    private function saveConfigValue(string $key, string $value): void
    {
        $item = ConfigItem::where('code', 'app_onlinepay_' . $key)->first();
        if ($item) {
            $item->update(['value' => $value]);
        }
    }
}
