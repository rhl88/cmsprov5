<?php

namespace App\Apps\CmsproAiproxy\Services;

use App\Apps\CmsproAiproxy\Models\ModelMapping;
use App\Http\Responses\ApiResponse;

class MappingService
{
    public function getList(array $params): array
    {
        $query = ModelMapping::with(['category', 'channel']);

        if (isset($params['category_id']) && $params['category_id'] !== '') {
            $query->where('category_id', $params['category_id']);
        }
        if (isset($params['channel_id']) && $params['channel_id'] !== '') {
            $query->where('channel_id', $params['channel_id']);
        }
        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }
        if (isset($params['channel_status']) && $params['channel_status'] !== '') {
            $query->whereHas('channel', function ($q) use ($params) {
                $q->where('status', $params['channel_status']);
            });
        }

        $perPage = $params['per_page'] ?? 20;
        $items = $query->orderBy('priority')->orderBy('id', 'desc')->paginate($perPage);

        $items->through(fn ($item) => $this->formatItem($item));

        return ApiResponse::paginate($items);
    }

    public function find(int $id): array
    {
        $item = ModelMapping::with(['category', 'channel'])->find($id);
        if (!$item) {
            return ApiResponse::error(50002, '映射不存在');
        }
        return ApiResponse::success($this->formatItem($item));
    }

    public function create(array $data): array
    {
        $item = ModelMapping::create($data);
        $item->load(['category', 'channel']);
        return ApiResponse::success($this->formatItem($item));
    }

    public function update(int $id, array $data): array
    {
        $item = ModelMapping::find($id);
        if (!$item) {
            return ApiResponse::error(50002, '映射不存在');
        }

        $item->update($data);
        $item->load(['category', 'channel']);
        return ApiResponse::success($this->formatItem($item));
    }

    public function delete(int $id): array
    {
        $item = ModelMapping::find($id);
        if (!$item) {
            return ApiResponse::error(50002, '映射不存在');
        }

        $item->delete();
        return ApiResponse::success();
    }

    public function updateStatus(int $id, int $status): array
    {
        $item = ModelMapping::find($id);
        if (!$item) {
            return ApiResponse::error(50002, '映射不存在');
        }

        $item->update(['status' => $status]);
        return ApiResponse::success();
    }

    /** 获取某渠道在映射表中实际使用的模型名列表（含分类信息） */
    public function getUsedModelsByChannel(int $channelId): array
    {
        $items = ModelMapping::where('channel_id', $channelId)
            ->with('category')
            ->select('id', 'actual_model', 'category_id')
            ->orderBy('actual_model')
            ->get()
            ->groupBy('actual_model')
            ->map(fn($group) => [
                'name' => $group->first()->actual_model,
                'category' => $group->first()->category?->name ?: '',
                'mapping_ids' => $group->pluck('id')->toArray(),
            ])
            ->values()
            ->toArray();

        return ApiResponse::success(['models' => $items]);
    }

    protected function formatItem(ModelMapping $item): array
    {
        return [
            'id' => $item->id,
            'category_id' => $item->category_id,
            'category_name' => $item->category?->name,
            'category_alias' => $item->category?->alias,
            'channel_id' => $item->channel_id,
            'channel_name' => $item->channel?->name,
            'actual_model' => $item->actual_model,
            'client_model' => $item->client_model,
            'capabilities' => $item->capabilities,
            'parameter_rules' => $item->parameter_rules ? json_encode($item->parameter_rules, JSON_UNESCAPED_UNICODE) : null,
            'model_aliases' => $item->model_aliases ? json_encode($item->model_aliases, JSON_UNESCAPED_UNICODE) : null,
            'priority' => $item->priority,
            'status' => $item->status,
            'create_time' => $item->create_time,
            'update_time' => $item->update_time,
        ];
    }
}
