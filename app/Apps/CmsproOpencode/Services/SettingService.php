<?php

namespace App\Apps\CmsproOpencode\Services;

use App\Apps\CmsproOpencode\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;

class SettingService
{
    /**
     * 需要加密存储的配置键
     */
    protected const ENCRYPTED_KEYS = ['proxy_api_key'];

    /**
     * 获取配置值（自动解密）
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $setting = Setting::where('key', $key)->first();
        if (!$setting) {
            return $default;
        }

        $value = $setting->value;
        if ($setting->encrypted && $value !== null) {
            try {
                $value = Crypt::decryptString($value);
            } catch (\Throwable $e) {
                Log::error('[Opencode] 配置解密失败', ['key' => $key, 'error' => $e->getMessage()]);
                return $default;
            }
        }

        return $value;
    }

    /**
     * 设置配置值（敏感字段自动加密）
     */
    public function set(string $key, mixed $value, ?string $description = null): void
    {
        $isEncrypted = in_array($key, self::ENCRYPTED_KEYS, true);
        $storeValue = $value;

        if ($isEncrypted && $value !== null && $value !== '') {
            try {
                $storeValue = Crypt::encryptString((string) $value);
            } catch (\Throwable $e) {
                Log::error('[Opencode] 配置加密失败', ['key' => $key, 'error' => $e->getMessage()]);
                return;
            }
        }

        Setting::updateOrCreate(
            ['key' => $key],
            [
                'value' => $storeValue,
                'encrypted' => $isEncrypted,
                'description' => $description,
            ]
        );
    }

    /**
     * 批量获取所有配置（自动解密）
     */
    public function getAll(): array
    {
        $settings = Setting::all();
        $result = [];

        foreach ($settings as $setting) {
            $value = $setting->value;
            if ($setting->encrypted && $value !== null) {
                try {
                    $value = Crypt::decryptString($value);
                } catch (\Throwable $e) {
                    Log::error('[Opencode] 配置解密失败', ['key' => $setting->key, 'error' => $e->getMessage()]);
                    continue;
                }
            }
            $result[$setting->key] = $value;
        }

        return $result;
    }

    /**
     * 从 .env 迁移配置到数据库（首次安装时调用）
     */
    public function migrateFromEnv(): void
    {
        $mappings = [
            'proxy_prefix' => config('apps.cmspro.opencode.proxy_prefix'),
            'proxy_api_key' => config('apps.cmspro.opencode.proxy_api_key'),
            'log_enabled' => config('apps.cmspro.opencode.log_enabled'),
            'debug_enabled' => config('apps.cmspro.opencode.debug_enabled'),
        ];

        foreach ($mappings as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            // 仅在数据库中不存在该配置时才迁移
            if (!Setting::where('key', $key)->exists()) {
                $this->set($key, $value);
            }
        }
    }
}
