<?php

namespace App\Apps\CmsproFreebuffproxy\Services;

use App\Apps\CmsproFreebuffproxy\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;

class SettingService
{
    protected const ENCRYPTED_CODES = ['proxy_api_key'];

    public function get(string $code, mixed $default = null): mixed
    {
        $setting = Setting::where('code', $code)->first();
        if (!$setting) {
            return $default;
        }

        $value = $setting->value;
        if (in_array($code, self::ENCRYPTED_CODES, true) && $value !== null && $value !== '') {
            try {
                $value = Crypt::decryptString($value);
            } catch (\Throwable $e) {
                Log::error('[Freebuffproxy] 配置解密失败', ['code' => $code, 'error' => $e->getMessage()]);
                return $default;
            }
        }

        return $value;
    }

    public function set(string $code, mixed $value, ?string $description = null): void
    {
        $isEncrypted = in_array($code, self::ENCRYPTED_CODES, true);
        $storeValue = $value;

        if ($isEncrypted && $value !== null && $value !== '') {
            try {
                $storeValue = Crypt::encryptString((string) $value);
            } catch (\Throwable $e) {
                Log::error('[Freebuffproxy] 配置加密失败', ['code' => $code, 'error' => $e->getMessage()]);
                return;
            }
        }

        $data = ['value' => $storeValue];
        if ($description !== null) {
            $data['description'] = $description;
        }

        Setting::updateOrCreate(['code' => $code], $data);
    }

    public function getAll(): array
    {
        $settings = Setting::all();
        $result = [];

        foreach ($settings as $setting) {
            $value = $setting->value;
            if (in_array($setting->code, self::ENCRYPTED_CODES, true) && $value !== null && $value !== '') {
                try {
                    $value = Crypt::decryptString($value);
                } catch (\Throwable $e) {
                    Log::error('[Freebuffproxy] 配置解密失败', ['code' => $setting->code, 'error' => $e->getMessage()]);
                    continue;
                }
            }
            $result[$setting->code] = $value;
        }

        return $result;
    }

    public function getAllWithMeta(): array
    {
        return Setting::orderBy('id')->get()->map(function (Setting $setting) {
            $value = $setting->value;
            if (in_array($setting->code, self::ENCRYPTED_CODES, true) && $value !== null && $value !== '') {
                try {
                    $value = Crypt::decryptString($value);
                } catch (\Throwable $e) {
                    $value = '***解密失败***';
                }
            }
            return [
                'id'          => $setting->id,
                'code'        => $setting->code,
                'value'       => $value,
                'description' => $setting->description,
                'encrypted'   => in_array($setting->code, self::ENCRYPTED_CODES, true),
            ];
        })->toArray();
    }
}
