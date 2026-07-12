<?php

namespace App\Apps\CmsproWebsite\Services;

use App\Apps\CmsproWebsite\Models\Setting;

class SettingService
{
    /**
     * 获取指定配置组的所有配置
     */
    public function getGroup(string $group): array
    {
        $settings = Setting::where('group', $group)->get();
        $result = [];
        foreach ($settings as $setting) {
            $result[$setting->key] = $setting->value;
        }
        return $result;
    }

    /**
     * 获取所有配置（按组分类）
     */
    public function getAllGrouped(): array
    {
        $settings = Setting::all();
        $result = [];
        foreach ($settings as $setting) {
            $result[$setting->group][$setting->key] = $setting->value;
        }
        return $result;
    }

    /**
     * 获取单个配置值
     */
    public function get(string $group, string $key, $default = null)
    {
        return Setting::getSetting($group, $key, $default);
    }

    /**
     * 保存配置组数据
     */
    public function saveGroup(string $group, array $data): array
    {
        // 分组白名单校验
        $allowedGroups = ['company', 'contact', 'home', 'seo', 'product', 'news'];
        if (!in_array($group, $allowedGroups)) {
            return ['code' => 40001, 'message' => '无效的配置组', 'data' => null];
        }

        foreach ($data as $key => $value) {
            Setting::updateOrCreate(
                ['group' => $group, 'key' => $key],
                ['value' => is_array($value) ? json_encode($value) : $value, 'update_time' => now()]
            );
        }
        return ['code' => 0, 'message' => '保存成功', 'data' => null];
    }

    /**
     * 获取公司信息
     */
    public function getCompanyInfo(): array
    {
        return $this->getGroup('company');
    }

    /**
     * 获取联系信息
     */
    public function getContactInfo(): array
    {
        return $this->getGroup('contact');
    }

    /**
     * 获取首页配置
     */
    public function getHomeConfig(): array
    {
        return $this->getGroup('home');
    }

    /**
     * 获取SEO配置
     */
    public function getSeoConfig(): array
    {
        return $this->getGroup('seo');
    }
}
