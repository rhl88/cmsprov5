<?php

namespace App\Apps\CmsproAiproxy\Services;

use App\Apps\CmsproAiproxy\Adapters\AnthropicAdapter;
use App\Apps\CmsproAiproxy\Adapters\BaseAdapter;
use App\Apps\CmsproAiproxy\Adapters\GeminiAdapter;
use App\Apps\CmsproAiproxy\Adapters\OpenAICompatibleAdapter;
use App\Apps\CmsproAiproxy\Models\Channel;
use App\Apps\CmsproAiproxy\Services\AbilityService;
use App\Apps\CmsproAiproxy\Services\ProtocolResolverService;
use App\Http\Responses\ApiResponse;

class ChannelService
{
    public function getList(array $params): array
    {
        $query = Channel::query();

        if (isset($params['provider']) && $params['provider'] !== '') {
            $query->where('provider', $params['provider']);
        }
        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }

        $perPage = $params['per_page'] ?? 20;
        $items = $query->orderBy('priority')->orderBy('id', 'desc')->paginate($perPage);

        $items->through(fn ($item) => $this->formatItem($item));

        return ApiResponse::paginate($items);
    }

    public function find(int $id): array
    {
        $item = Channel::find($id);
        if (!$item) {
            return ApiResponse::error(50002, '渠道不存在');
        }
        return ApiResponse::success($this->formatItem($item));
    }

    public function create(array $data): array
    {
        $item = Channel::create($data);

        // 同步能力表
        app(AbilityService::class)->syncChannelAbilities($item);

        // 同步渠道 Key
        app(\App\Apps\CmsproAiproxy\Services\ChannelKeyService::class)->syncChannelKeys($item);

        return ApiResponse::success($this->formatItem($item));
    }

    public function update(int $id, array $data): array
    {
        $item = Channel::find($id);
        if (!$item) {
            return ApiResponse::error(50002, '渠道不存在');
        }

        // api_key 为空字符串时不更新（前端传空表示不修改）
        if (isset($data['api_key']) && $data['api_key'] === '') {
            unset($data['api_key']);
        }

        $item->update($data);

        // 同步能力表
        app(AbilityService::class)->syncChannelAbilities($item);

        // 同步渠道 Key
        app(\App\Apps\CmsproAiproxy\Services\ChannelKeyService::class)->syncChannelKeys($item);

        return ApiResponse::success($this->formatItem($item));
    }

    public function delete(int $id): array
    {
        $item = Channel::find($id);
        if (!$item) {
            return ApiResponse::error(50002, '渠道不存在');
        }

        app(AbilityService::class)->deleteChannelAbilities($item);
        \App\Apps\CmsproAiproxy\Models\ChannelKey::where('channel_id', $id)->delete();
        $item->mappings()->delete();
        $item->quotas()->delete();
        $item->delete();
        return ApiResponse::success();
    }

    public function updateStatus(int $id, int $status): array
    {
        $item = Channel::find($id);
        if (!$item) {
            return ApiResponse::error(50002, '渠道不存在');
        }

        $item->update(['status' => $status]);

        // 同步能力表状态
        app(AbilityService::class)->updateAbilityStatus($id, $status == 1);

        return ApiResponse::success();
    }

    public function testConnection(int $id): array
    {
        $item = Channel::find($id);
        if (!$item) {
            return ApiResponse::error(50002, '渠道不存在');
        }

        $resolver = new ProtocolResolverService();
        $protocolCode = $resolver->resolveUpstreamProtocolCode($item);

        $adapter = match ($protocolCode) {
            'gemini' => new GeminiAdapter($item),
            'anthropic' => new AnthropicAdapter($item),
            default => new OpenAICompatibleAdapter($item),
        };

        return ApiResponse::success($adapter->testConnection());
    }

    public function getModels(int $id): array
    {
        $item = Channel::find($id);
        if (!$item) {
            return ApiResponse::error(50002, '渠道不存在');
        }

        $models = [];
        foreach ($item->models as $m) {
            $models[] = ['name' => $m['name'], 'type' => $m['type'] ?? ''];
        }

        return ApiResponse::success(['models' => $models]);
    }

    protected function formatItem(Channel $item): array
    {
        return [
            'id' => $item->id,
            'name' => $item->name,
            'group_name' => $item->group_name,
            'tag' => $item->tag,
            'provider' => $item->provider,
            'upstream_protocol' => $item->upstream_protocol,
            'api_base' => $item->api_base,
            'api_key' => $item->api_key,
            'auth_type' => $item->auth_type,
            'auth_config' => $item->auth_config ? json_encode($item->auth_config, JSON_UNESCAPED_UNICODE) : null,
            'headers_config' => $item->headers_config ? json_encode($item->headers_config, JSON_UNESCAPED_UNICODE) : null,
            'endpoint_config' => $item->endpoint_config ? json_encode($item->endpoint_config, JSON_UNESCAPED_UNICODE) : null,
            'protocol_config' => $item->protocol_config ? json_encode($item->protocol_config, JSON_UNESCAPED_UNICODE) : null,
            'discover_models_config' => $item->discover_models_config ? json_encode($item->discover_models_config, JSON_UNESCAPED_UNICODE) : null,
            'remark' => $item->remark,
            'mappings_count' => $item->mappings()->count(),
            'models' => $item->models,
            'priority' => $item->priority,
            'weight' => $item->weight,
            'status' => $item->status,
            'auto_ban' => $item->auto_ban,
            'response_time' => $item->response_time,
            'is_multi_key' => $item->is_multi_key,
            'circuit_state' => $item->circuit_state,
            'consecutive_failures' => $item->consecutive_failures,
            'last_failure_time' => $item->last_failure_time,
            'last_success_time' => $item->last_success_time,
            'max_retries' => $item->max_retries,
            'key_count' => \App\Apps\CmsproAiproxy\Models\ChannelKey::where('channel_id', $item->id)->count(),
            'timeout' => $item->timeout,
            'create_time' => $item->create_time,
            'update_time' => $item->update_time,
        ];
    }
}
