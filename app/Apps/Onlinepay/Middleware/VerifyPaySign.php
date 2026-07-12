<?php

namespace App\Apps\Onlinepay\Middleware;

use App\Models\ConfigItem;
use Closure;
use Illuminate\Http\Request;

class VerifyPaySign
{
    public function handle(Request $request, Closure $next)
    {
        $sign = $request->header('X-Pay-Sign');
        $timestamp = $request->header('X-Pay-Timestamp');
        $apiKey = $request->header('X-Pay-Key');

        if (! $sign || ! $timestamp || ! $apiKey) {
            return response()->json(['code' => 401, 'message' => '缺少签名参数'], 401);
        }

        if (abs(time() - (int) $timestamp) > 300) {
            return response()->json(['code' => 401, 'message' => '请求已过期'], 401);
        }

        $secretItem = ConfigItem::where('code', 'app_onlinepay_api_secret')->first();

        if (! $secretItem) {
            return response()->json(['code' => 500, 'message' => 'API密钥未配置'], 500);
        }

        $secret = $secretItem->value;
        $body = $request->getContent();
        $expectedSign = hash_hmac('sha256', $timestamp.$body, $secret);

        if (! hash_equals($expectedSign, $sign)) {
            return response()->json(['code' => 401, 'message' => '签名验证失败'], 401);
        }

        return $next($request);
    }
}
