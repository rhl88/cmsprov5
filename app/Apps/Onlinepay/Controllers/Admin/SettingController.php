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
    ];

    /**
     * switch 类型配置键（未勾选时兜底为 '0'）
     */
    private const SWITCH_KEYS = [
        'wechat_enabled', 'alipay_enabled', 'qqpay_enabled', 'unionpay_enabled',
        'alipay_sandbox', 'unionpay_sandbox',
        'user_refund_enabled', 'refund_review_enabled',
    ];

    public function index()
    {
        return view('onlinepay::Admin.settings.index');
    }

    public function getSettings()
    {
        $settings = [];
        foreach (self::ALLOWED_KEYS as $key) {
            $code = 'app_onlinepay_'.$key;
            $item = ConfigItem::where('code', $code)->first();
            $settings[$key] = $item ? (string) $item->value : '';
        }

        return response()->json(['code' => 0, 'data' => $settings]);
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
}
