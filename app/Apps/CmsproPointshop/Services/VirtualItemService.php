<?php

namespace App\Apps\CmsproPointshop\Services;

use App\Apps\CmsproPointshop\Models\VirtualItem;
use App\Apps\CmsproPointshop\Models\Goods;
use App\Http\Responses\ApiResponse;

class VirtualItemService
{
    /**
     * 获取虚拟内容列表
     */
    public function getList(array $params): array
    {
        $query = VirtualItem::with('goods');

        if (isset($params['goods_id']) && $params['goods_id'] !== '') {
            $query->where('goods_id', $params['goods_id']);
        }

        // 按商品名称搜索
        if (isset($params['goods_name']) && $params['goods_name'] !== '') {
            $query->whereHas('goods', function ($q) use ($params) {
                $q->where('name', 'like', "%{$params['goods_name']}%");
            });
        }

        if (isset($params['item_type']) && $params['item_type'] !== '') {
            $query->where('item_type', $params['item_type']);
        }

        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }

        $perPage = $params['per_page'] ?? 20;
        $items = $query->orderBy('id', 'desc')->paginate($perPage);

        $items->through(function ($item) {
            return $this->formatVirtualItem($item);
        });

        return ApiResponse::paginate($items);
    }

    /**
     * 添加单条虚拟内容
     */
    public function store(array $data): array
    {
        $goods = Goods::find($data['goods_id']);
        if (!$goods) {
            return ApiResponse::error(40401, '商品不存在');
        }

        // 校验商品类型与虚拟内容类型匹配
        if (!in_array($data['item_type'], [Goods::TYPE_CARD_KEY, Goods::TYPE_TEXT, Goods::TYPE_LINK])) {
            return ApiResponse::error(40003, '虚拟内容类型无效，仅支持卡密/文本/链接');
        }

        if ($goods->goods_type !== $data['item_type']) {
            return ApiResponse::error(40003, '虚拟内容类型与商品类型不匹配');
        }

        $item = VirtualItem::create($data);
        return ApiResponse::success($this->formatVirtualItem($item->fresh()), '添加成功');
    }

    /**
     * 批量导入虚拟内容（卡密）
     */
    public function batchImport(int $goodsId, int $itemType, array $contents): array
    {
        $goods = Goods::find($goodsId);
        if (!$goods) {
            return ApiResponse::error(40401, '商品不存在');
        }

        if ($goods->goods_type !== $itemType) {
            return ApiResponse::error(40003, '虚拟内容类型与商品类型不匹配');
        }

        $count = 0;
        foreach ($contents as $content) {
            $content = trim($content);
            if ($content === '') {
                continue;
            }
            VirtualItem::create([
                'goods_id' => $goodsId,
                'item_type' => $itemType,
                'content' => $content,
                'status' => VirtualItem::STATUS_UNSOLD,
            ]);
            $count++;
        }

        return ApiResponse::success(['count' => $count], "成功导入{$count}条虚拟内容");
    }

    /**
     * 删除虚拟内容
     */
    public function destroy(int $id): array
    {
        $item = VirtualItem::find($id);
        if (!$item) {
            return ApiResponse::error(40401, '虚拟内容不存在');
        }

        if ($item->status === VirtualItem::STATUS_SOLD) {
            return ApiResponse::error(40003, '已售出的虚拟内容无法删除');
        }

        $item->delete();
        return ApiResponse::success(null, '删除成功');
    }

    /**
     * 批量删除虚拟内容
     */
    public function batchDelete(array $ids): array
    {
        $hasSold = VirtualItem::whereIn('id', $ids)->where('status', VirtualItem::STATUS_SOLD)->exists();
        if ($hasSold) {
            return ApiResponse::error(40003, '选中内容中包含已售出项，无法删除');
        }

        VirtualItem::whereIn('id', $ids)->delete();
        return ApiResponse::success(null, '批量删除成功');
    }

    /**
     * 获取商品可用虚拟内容数量
     */
    public function getAvailableCount(int $goodsId): int
    {
        return VirtualItem::where('goods_id', $goodsId)->where('status', VirtualItem::STATUS_UNSOLD)->count();
    }

    /**
     * 分配一条虚拟内容给订单
     */
    public function allocateForOrder(int $goodsId, int $orderId): ?VirtualItem
    {
        return VirtualItem::where('goods_id', $goodsId)
            ->where('status', VirtualItem::STATUS_UNSOLD)
            ->first();
    }

    /**
     * 格式化虚拟内容数据
     */
    protected function formatVirtualItem(VirtualItem $item): array
    {
        $goods = $item->goods;
        return [
            'id' => $item->id,
            'goods_id' => $item->goods_id,
            'goods_name' => $goods ? $goods->name : '',
            'item_type' => $item->item_type,
            'content' => $item->status === VirtualItem::STATUS_SOLD ? '***' : $item->content,
            'content_raw' => $item->content,
            'status' => $item->status,
            'status_name' => $item->status === VirtualItem::STATUS_SOLD ? '已售' : '未售',
            'order_id' => $item->order_id,
            'create_time' => $item->create_time ? $item->create_time->format('Y-m-d H:i:s') : null,
            'update_time' => $item->update_time ? $item->update_time->format('Y-m-d H:i:s') : null,
        ];
    }
}
