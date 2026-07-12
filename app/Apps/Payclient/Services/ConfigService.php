<?php

namespace App\Apps\Payclient\Services;

use App\Apps\Payclient\Models\PayClientConfig;
use App\Models\AppModel;
use Illuminate\Support\Facades\Crypt;

class ConfigService
{
    public function get(string $key, $default = null): ?string
    {
        $config = PayClientConfig::where('config_key', $key)->first();

        if (!$config) {
            return $default;
        }

        return $config->config_value;
    }

    public function set(string $key, string $value): void
    {
        PayClientConfig::updateOrCreate(
            ['config_key' => $key],
            ['config_value' => $value, 'status' => 1]
        );
    }

    public function isConfigured(): bool
    {
        $appId = $this->get('app_id');
        $appSecret = $this->get('app_secret');

        return !empty($appId) && !empty($appSecret);
    }

    public function getAll(): array
    {
        return PayClientConfig::where('status', 1)
            ->pluck('config_value', 'config_key')
            ->toArray();
    }

    public function getServerUrl(): string
    {
        return config('apps.payclient.server_url', 'https://v5.cmspro.cn');
    }

    public function getCredentials(): array
    {
        $appId = $this->get('app_id', '');
        $encryptedSecret = $this->get('app_secret', '');

        $appSecret = '';
        if (!empty($encryptedSecret)) {
            try {
                $appSecret = Crypt::decryptString($encryptedSecret);
            } catch (\Throwable $e) {
                $appSecret = '';
            }
        }

        return [
            'app_id' => $appId,
            'app_secret' => $appSecret,
        ];
    }

    public function getAllChannels(): array
    {
        $json = $this->get('channels');
        if ($json) {
            return json_decode($json, true) ?: [];
        }
        return [];
    }

    public function getEnabledChannelIds(): array
    {
        $json = $this->get('enabled_channels');
        if ($json) {
            return json_decode($json, true) ?: [];
        }
        return [];
    }

    public function setEnabledChannelIds(array $ids): void
    {
        $this->set('enabled_channels', json_encode($ids));
    }

    public function getChannelsWithStatus(): array
    {
        $allChannels = $this->getAllChannels();
        $enabledIds = $this->getEnabledChannelIds();

        if (empty($enabledIds) && !empty($allChannels)) {
            $enabledIds = array_map(function ($ch) {
                return $ch['id'] ?? $ch['channel_id'] ?? null;
            }, $allChannels);
            $enabledIds = array_filter($enabledIds);
        }

        return array_map(function ($channel) use ($enabledIds) {
            $channelId = $channel['id'] ?? $channel['channel_id'] ?? null;
            $channel['enabled'] = $channelId !== null && in_array($channelId, $enabledIds);
            return $channel;
        }, $allChannels);
    }

    public function checkDependencies(): bool
    {
        $requiredAppIds = $this->getDependencyAppIds();

        if (empty($requiredAppIds)) {
            return true;
        }

        $enabledAppIds = AppModel::whereIn('app_id', $requiredAppIds)
            ->where('status', 1)
            ->pluck('app_id')
            ->toArray();

        return count($enabledAppIds) === count($requiredAppIds);
    }

    public function getMissingDependencies(): array
    {
        $requiredAppIds = $this->getDependencyAppIds();

        if (empty($requiredAppIds)) {
            return [];
        }

        $enabledAppIds = AppModel::whereIn('app_id', $requiredAppIds)
            ->where('status', 1)
            ->pluck('app_id')
            ->toArray();

        return array_values(array_diff($requiredAppIds, $enabledAppIds));
    }

    protected function getDependencyAppIds(): array
    {
        $manifestPath = base_path('app/Apps/Payclient/manifest.json');

        if (!file_exists($manifestPath)) {
            return [];
        }

        $manifest = json_decode(file_get_contents($manifestPath), true);

        return $manifest['dependencies']['app_ids'] ?? [];
    }
}
