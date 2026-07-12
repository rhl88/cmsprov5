<?php

namespace App\Apps\CmsproSignin\Services;

use App\Apps\CmsproSignin\Models\SignInSlot;
use App\Http\Responses\ApiResponse;

class SlotMachineService
{
    /**
     * 执行老虎机抽奖（三轴独立随机）
     * 返回结果包含三轴图案、匹配类型、奖励积分
     */
    public function spin(): ?array
    {
        $slots = SignInSlot::where('status', 1)->orderBy('sort')->get();

        if ($slots->isEmpty()) {
            return null;
        }

        // 三轴独立随机
        $reel1 = SignInSlot::drawWeightedRandom();
        $reel2 = SignInSlot::drawWeightedRandom();
        $reel3 = SignInSlot::drawWeightedRandom();

        if (!$reel1 || !$reel2 || !$reel3) {
            return null;
        }

        $symbols = [$reel1->symbol, $reel2->symbol, $reel3->symbol];
        $icons = [$reel1->icon, $reel2->icon, $reel3->icon];
        $names = [$reel1->name, $reel2->name, $reel3->name];

        // 判定匹配结果
        $matchType = 'none';
        $matchSymbol = '';
        $matchSymbolName = '';
        $points = 0;

        if ($reel1->symbol === $reel2->symbol && $reel2->symbol === $reel3->symbol) {
            // 三连
            $matchType = 'three';
            $matchSymbol = $reel1->symbol;
            $matchSymbolName = $reel1->name;
            $points = $reel1->getThreeMatchPoints();
        } elseif ($reel1->symbol === $reel2->symbol) {
            $matchType = 'two';
            $matchSymbol = $reel1->symbol;
            $matchSymbolName = $reel1->name;
            $points = $reel1->two_match_points;
        } elseif ($reel2->symbol === $reel3->symbol) {
            $matchType = 'two';
            $matchSymbol = $reel2->symbol;
            $matchSymbolName = $reel2->name;
            $points = $reel2->two_match_points;
        } elseif ($reel1->symbol === $reel3->symbol) {
            $matchType = 'two';
            $matchSymbol = $reel1->symbol;
            $matchSymbolName = $reel1->name;
            $points = $reel1->two_match_points;
        }

        return [
            'symbols' => $symbols,
            'icons' => $icons,
            'names' => $names,
            'match_type' => $matchType,
            'match_symbol' => $matchSymbol,
            'match_symbol_name' => $matchSymbolName,
            'points' => $points,
        ];
    }

    /**
     * 获取老虎机图案配置列表（后台分页）
     */
    public function getList(array $params): array
    {
        $query = SignInSlot::query();

        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }

        $query->orderBy('sort')->orderBy('id');

        $perPage = $params['per_page'] ?? 20;
        $items = $query->paginate($perPage);

        $items->through(function ($slot) {
            return $this->formatSlot($slot);
        });

        return ApiResponse::paginate($items);
    }

    /**
     * 获取所有启用的图案配置
     */
    public function getAll(): array
    {
        return SignInSlot::where('status', 1)
            ->orderBy('sort')
            ->get()
            ->map(function ($slot) {
                return $this->formatSlotPublic($slot);
            })
            ->toArray();
    }

    /**
     * 创建图案配置
     */
    public function store(array $data): array
    {
        $slot = SignInSlot::create($data);

        return ApiResponse::success($this->formatSlot($slot), '创建成功');
    }

    /**
     * 获取图案详情
     */
    public function show(int $id): array
    {
        $slot = SignInSlot::find($id);
        if (!$slot) {
            return ApiResponse::error(40401, '图案配置不存在');
        }

        return ApiResponse::success($this->formatSlot($slot));
    }

    /**
     * 更新图案配置
     */
    public function update(int $id, array $data): array
    {
        $slot = SignInSlot::find($id);
        if (!$slot) {
            return ApiResponse::error(40401, '图案配置不存在');
        }

        $slot->update($data);

        return ApiResponse::success($this->formatSlot($slot), '更新成功');
    }

    /**
     * 删除图案配置
     */
    public function destroy(int $id): array
    {
        $slot = SignInSlot::find($id);
        if (!$slot) {
            return ApiResponse::error(40401, '图案配置不存在');
        }

        $slot->delete();

        return ApiResponse::success(null, '删除成功');
    }

    /**
     * 更新图案状态
     */
    public function updateStatus(int $id, int $status): array
    {
        $slot = SignInSlot::find($id);
        if (!$slot) {
            return ApiResponse::error(40401, '图案配置不存在');
        }

        $slot->update(['status' => $status]);

        return ApiResponse::success($slot, '状态更新成功');
    }

    /**
     * 格式化图案数据（后台）
     */
    protected function formatSlot(SignInSlot $slot): array
    {
        return [
            'id' => $slot->id,
            'symbol' => $slot->symbol,
            'name' => $slot->name,
            'icon' => $slot->icon,
            'three_match_min' => $slot->three_match_min,
            'three_match_max' => $slot->three_match_max,
            'two_match_points' => $slot->two_match_points,
            'weight' => $slot->weight,
            'points_type_id' => $slot->points_type_id,
            'sort' => $slot->sort,
            'status' => $slot->status->value,
            'create_time' => $slot->create_time ? $slot->create_time->format('Y-m-d H:i:s') : null,
            'update_time' => $slot->update_time ? $slot->update_time->format('Y-m-d H:i:s') : null,
        ];
    }

    /**
     * 格式化图案数据（用户端）
     */
    protected function formatSlotPublic(SignInSlot $slot): array
    {
        return [
            'symbol' => $slot->symbol,
            'name' => $slot->name,
            'icon' => $slot->icon,
            'three_match_min' => $slot->three_match_min,
            'three_match_max' => $slot->three_match_max,
            'two_match_points' => $slot->two_match_points,
        ];
    }
}
