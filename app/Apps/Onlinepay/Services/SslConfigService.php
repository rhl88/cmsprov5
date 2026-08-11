<?php

namespace App\Apps\Onlinepay\Services;

use App\Models\ConfigItem;

/**
 * SSL 证书配置服务
 *
 * 提供统一的 SSL 证书验证配置读取能力，供各支付网关/服务复用，
 * 确保所有外呼 HTTPS 请求都遵循后台「全局设置」中的 SSL 配置：
 * - ssl_verify：是否验证证书（'1'=验证，'0'=关闭）
 * - ssl_ca_path：CA 证书路径（相对于 storage）
 */
class SslConfigService
{
    /**
     * 根据全局 SSL 配置解析证书验证方式
     *
     * @return bool|string true=默认验证，false=关闭验证，string=CA 证书路径
     */
    public static function resolveVerify()
    {
        $sslVerify = self::getConfig('ssl_verify', '1');
        $sslCaPath = self::getConfig('ssl_ca_path', '');

        if ($sslVerify === '0') {
            return false;  // 关闭证书验证
        }

        if ($sslCaPath !== '') {
            $caPath = storage_path($sslCaPath);
            if (file_exists($caPath)) {
                return $caPath;  // 使用 CA 证书包
            }
        }

        return true;
    }

    /**
     * 读取 SSL 全局配置项
     *
     * @param string $key 配置键名（不含前缀）
     * @param string $default 默认值
     * @return string
     */
    public static function getConfig(string $key, string $default = ''): string
    {
        $item = ConfigItem::where('code', 'app_onlinepay_' . $key)->first();
        return $item ? (string) $item->value : $default;
    }
}
