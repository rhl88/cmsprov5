<?php

namespace App\Apps\CmsproDiandian\Services;

use App\Apps\CmsproDiandian\Models\GameConfig;
use App\Apps\CmsproDiandian\Models\GameUser;

class GameConfigService
{
    /**
     * 获取所有启用配置，返回 key => decoded_value 关联数组
     */
    public function getAllConfigs(): array
    {
        $configs = GameConfig::where('status', 1)->get();
        $result = [];

        foreach ($configs as $config) {
            $result[$config->config_key] = $config->getDecodedValue();
        }

        return $result;
    }

    /**
     * 按 key 获取配置值
     */
    public function getConfig(string $key, $default = null)
    {
        return GameConfig::getValue($key, $default);
    }

    /**
     * 按 key 保存配置值
     */
    public function saveConfig(string $key, array $value): GameConfig
    {
        return GameConfig::setValue($key, $value);
    }

    /**
     * 获取系统状态信息
     */
    public function getSystemStatus(): array
    {
        $totalUsers = GameUser::count();
        $onlineUsers = GameUser::where('last_login_time', '>=', now()->subHours(2)->format('Y-m-d H:i:s'))
            ->count();

        return [
            'total_users' => $totalUsers,
            'online_users' => $onlineUsers,
            'server_status' => 'running',
        ];
    }
}
