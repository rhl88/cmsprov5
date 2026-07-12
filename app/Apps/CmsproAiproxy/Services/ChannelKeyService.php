<?php

namespace App\Apps\CmsproAiproxy\Services;

use App\Apps\CmsproAiproxy\Models\Channel;
use App\Apps\CmsproAiproxy\Models\ChannelKey;

class ChannelKeyService
{
    /**
     * 同步渠道的 Keys 到 channel_keys 表
     * 当 channel.is_multi_key=1 时，按换行分割多个 Key
     */
    public function syncChannelKeys(Channel $channel): void
    {
        // 先删除旧记录
        ChannelKey::where('channel_id', $channel->id)->delete();

        if (!$channel->is_multi_key) {
            // 单 Key 模式：把 api_key 作为 key_index=0 写入
            $apiKeyRaw = $channel->getRawOriginal('api_key');
            if (!empty($apiKeyRaw)) {
                ChannelKey::create([
                    'channel_id' => $channel->id,
                    'key_index' => 0,
                    'key_value' => $channel->api_key,
                    'status' => $channel->status,
                ]);
            }
            return;
        }

        // 多 Key 模式：按换行分割
        $keys = explode("\n", str_replace("\r\n", "\n", $channel->api_key ?? ''));
        $keys = array_filter($keys, fn($k) => trim($k) !== '');
        $keys = array_values($keys); // 重置索引

        foreach ($keys as $index => $key) {
            ChannelKey::create([
                'channel_id' => $channel->id,
                'key_index' => $index,
                'key_value' => trim($key),
                'status' => 1,
            ]);
        }
    }

    /**
     * 获取下一个可用的 Key
     * @return array [keyValue, keyIndex, error|null]
     */
    public function getNextEnabledKey(Channel $channel): array
    {
        if (!$channel->is_multi_key) {
            // 单 Key 模式：直接从 Channel 对象获取
            $key = $channel->api_key;
            if (empty($key)) {
                return ['', 0, new \RuntimeException('渠道未配置API密钥')];
            }
            return [$key, 0, null];
        }

        // 多 Key 模式
        $keys = ChannelKey::where('channel_id', $channel->id)
            ->where('status', 1)
            ->orderBy('key_index')
            ->get();

        if ($keys->isEmpty()) {
            return ['', 0, new \RuntimeException('渠道没有可用的API密钥')];
        }

        if ($channel->multi_key_mode === 'random') {
            // 随机模式
            $selected = $keys->random();
            return [$selected->key_value, $selected->key_index, null];
        }

        // 轮询模式（默认）
        $pollingIndex = $channel->multi_key_polling_index ?? 0;
        $keyCount = $keys->count();

        // 从 pollingIndex 开始找下一个可用 key
        $selectedKey = null;
        for ($i = 0; $i < $keyCount; $i++) {
            $idx = ($pollingIndex + $i) % $keyCount;
            $candidate = $keys->firstWhere('key_index', $idx);
            if ($candidate && $candidate->status == 1) {
                $selectedKey = $candidate;
                // 更新 polling index 到下一个位置
                $channel->multi_key_polling_index = ($idx + 1) % $keyCount;
                $channel->save();
                break;
            }
        }

        if (!$selectedKey) {
            return ['', 0, new \RuntimeException('渠道没有可用的API密钥')];
        }

        return [$selectedKey->key_value, $selectedKey->key_index, null];
    }

    /**
     * 禁用指定 Key
     */
    public function disableKey(ChannelKey $key, string $reason): void
    {
        $key->update([
            'status' => 0,
            'disabled_reason' => $reason,
            'disabled_time' => now(),
        ]);
    }

    /**
     * 恢复指定 Key
     */
    public function enableKey(ChannelKey $key): void
    {
        $key->update([
            'status' => 1,
            'disabled_reason' => null,
            'disabled_time' => null,
        ]);
    }

    /**
     * 检查渠道是否还有可用 Key
     */
    public function hasEnabledKeys(Channel $channel): bool
    {
        if (!$channel->is_multi_key) {
            return !empty($channel->api_key);
        }

        return ChannelKey::where('channel_id', $channel->id)
            ->where('status', 1)
            ->exists();
    }

    /**
     * 获取渠道的 Key 列表
     */
    public function getChannelKeys(Channel $channel)
    {
        return ChannelKey::where('channel_id', $channel->id)
            ->orderBy('key_index')
            ->get();
    }
}
