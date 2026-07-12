<?php

namespace App\Apps\Unilogin\Services;

use App\Apps\Unilogin\Models\SystemSetting;
use Illuminate\Support\Facades\Cache;

class SystemSettingService
{
    protected string $cacheKey = 'unilogin_settings';

    public function get(string $key, $default = null): mixed
    {
        $settings = $this->getAll();
        return $settings[$key] ?? $default;
    }

    public function set(string $key, $value): void
    {
        SystemSetting::updateOrCreate(
            ['key' => $key],
            ['value' => is_bool($value) ? ($value ? 'true' : 'false') : (string) $value]
        );
        Cache::forget($this->cacheKey);
    }

    public function getByCategory(string $category): array
    {
        return SystemSetting::where('category', $category)
            ->pluck('value', 'key')
            ->toArray();
    }

    public function backup(): array
    {
        return SystemSetting::all()->mapWithKeys(function ($item) {
            return [$item->key => $item->value];
        })->toArray();
    }

    public function reset(string $category = 'all'): void
    {
        if ($category === 'all') {
            SystemSetting::query()->delete();
        } else {
            SystemSetting::where('category', $category)->delete();
        }
        Cache::forget($this->cacheKey);
    }

    protected function getAll(): array
    {
        return Cache::remember($this->cacheKey, 3600, function () {
            return SystemSetting::pluck('value', 'key')->toArray();
        });
    }
}
