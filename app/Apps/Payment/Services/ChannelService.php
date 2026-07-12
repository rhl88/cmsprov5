<?php

namespace App\Apps\Payment\Services;

use App\Apps\Payment\Models\PayChannel;
use App\Apps\Payment\Models\PayChannelConfig;
use App\Apps\Payment\Services\EncryptionService;

class ChannelService
{
    public function listChannels(array $params): array
    {
        $query = PayChannel::query();

        if (!empty($params['name'])) {
            $query->where('name', 'like', "%{$params['name']}%");
        }

        if (!empty($params['code'])) {
            $query->where('code', $params['code']);
        }

        if (isset($params['status'])) {
            $query->where('status', $params['status']);
        }

        $page = $params['page'] ?? 1;
        $pageSize = $params['page_size'] ?? 15;

        $paginator = $query->orderBy('id', 'desc')
            ->paginate($pageSize, ['*'], 'page', $page);

        return [
            'list' => $paginator->items(),
            'total' => $paginator->total(),
            'page' => $paginator->currentPage(),
            'page_size' => $paginator->perPage(),
        ];
    }

    public function createChannel(array $data): PayChannel
    {
        return PayChannel::create([
            'code' => $data['code'],
            'name' => $data['name'],
            'icon' => $data['icon'] ?? null,
            'config_schema' => $data['config_schema'] ?? [],
            'status' => $data['status'] ?? 1,
        ]);
    }

    public function updateChannel(int $id, array $data): PayChannel
    {
        $channel = PayChannel::findOrFail($id);

        $updateData = array_filter([
            'name' => $data['name'] ?? null,
            'icon' => $data['icon'] ?? null,
            'config_schema' => $data['config_schema'] ?? null,
            'status' => $data['status'] ?? null,
        ], fn($value) => $value !== null);

        $channel->update($updateData);

        return $channel->fresh();
    }

    public function deleteChannel(int $id): bool
    {
        $channel = PayChannel::findOrFail($id);

        return $channel->delete();
    }

    public function getConfig(int $channelId): ?array
    {
        $config = PayChannelConfig::where('channel_id', $channelId)
            ->first();

        if (!$config) {
            return null;
        }

        return [
            'id' => $config->id,
            'channel_id' => $config->channel_id,
            'env' => $config->env,
            'config' => app(EncryptionService::class)->decrypt($config->config),
            'status' => $config->status,
        ];
    }

    public function saveConfig(int $channelId, array $config): PayChannelConfig
    {
        $encrypted = app(EncryptionService::class)->encrypt($config);

        return PayChannelConfig::updateOrCreate(
            ['channel_id' => $channelId],
            ['env' => 'default', 'config' => $encrypted]
        );
    }
}
