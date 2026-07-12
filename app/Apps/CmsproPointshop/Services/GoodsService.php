<?php

namespace App\Apps\CmsproPointshop\Services;

use App\Apps\CmsproPointshop\Models\Goods;
use App\Apps\CmsproPointshop\Models\VirtualItem;
use App\Http\Responses\ApiResponse;

class GoodsService
{
    /**
     * 获取商品列表（分页）
     */
    public function getList(array $params): array
    {
        $query = Goods::with('category');

        if (isset($params['keyword']) && $params['keyword'] !== '') {
            $query->where('name', 'like', "%{$params['keyword']}%");
        }

        if (isset($params['category_id']) && $params['category_id'] !== '') {
            $query->where('category_id', $params['category_id']);
        }

        if (isset($params['goods_type']) && $params['goods_type'] !== '') {
            $types = is_array($params['goods_type']) ? $params['goods_type'] : explode(',', $params['goods_type']);
            $query->whereIn('goods_type', $types);
        }

        if (isset($params['price_type']) && $params['price_type'] !== '') {
            $query->where('price_type', $params['price_type']);
        }

        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }

        $perPage = $params['per_page'] ?? 20;
        $items = $query->orderBy('sort', 'asc')->orderBy('id', 'desc')->paginate($perPage);

        $items->through(function ($item) {
            return $this->formatGoods($item);
        });

        return ApiResponse::paginate($items);
    }

    /**
     * 获取用户端商品列表（仅上架商品）
     */
    public function getUserList(array $params): array
    {
        $query = Goods::with('category')->where('status', 1);

        if (isset($params['category_id']) && $params['category_id'] !== '') {
            $query->where('category_id', $params['category_id']);
        }

        if (isset($params['keyword']) && $params['keyword'] !== '') {
            $query->where('name', 'like', "%{$params['keyword']}%");
        }

        $perPage = $params['per_page'] ?? 12;
        $items = $query->orderBy('sort', 'asc')->orderBy('id', 'desc')->paginate($perPage);

        $items->through(function ($item) {
            return $this->formatGoodsForUser($item);
        });

        return ApiResponse::paginate($items);
    }

    /**
     * 获取商品详情
     */
    public function show(int $id): array
    {
        $item = Goods::with('category')->find($id);
        if (!$item) {
            return ApiResponse::error(40401, '商品不存在');
        }
        return ApiResponse::success($this->formatGoods($item));
    }

    /**
     * 获取用户端商品详情
     */
    public function showForUser(int $id): array
    {
        $item = Goods::with('category')->where('status', 1)->find($id);
        if (!$item) {
            return ApiResponse::error(40401, '商品不存在或已下架');
        }
        return ApiResponse::success($this->formatGoodsForUser($item));
    }

    /**
     * 创建商品
     */
    public function store(array $data): array
    {
        $item = Goods::create($data);
        return ApiResponse::success($this->formatGoods($item->fresh()), '创建成功');
    }

    /**
     * 更新商品
     */
    public function update(int $id, array $data): array
    {
        $item = Goods::find($id);
        if (!$item) {
            return ApiResponse::error(40401, '商品不存在');
        }

        $item->update($data);
        return ApiResponse::success($this->formatGoods($item->fresh()), '更新成功');
    }

    /**
     * 删除商品
     */
    public function destroy(int $id): array
    {
        $item = Goods::find($id);
        if (!$item) {
            return ApiResponse::error(40401, '商品不存在');
        }

        // 检查是否有未完成的订单
        $pendingOrders = \App\Apps\CmsproPointshop\Models\Order::where('goods_id', $id)
            ->where('order_status', \App\Apps\CmsproPointshop\Models\Order::STATUS_PENDING)
            ->exists();
        if ($pendingOrders) {
            return ApiResponse::error(40003, '该商品存在待处理订单，无法删除');
        }

        $item->delete();
        return ApiResponse::success(null, '删除成功');
    }

    /**
     * 切换商品状态（上架/下架）
     */
    public function updateStatus(int $id, int $status): array
    {
        $item = Goods::find($id);
        if (!$item) {
            return ApiResponse::error(40401, '商品不存在');
        }

        $item->update(['status' => $status]);
        return ApiResponse::success(null, '状态更新成功');
    }

    /**
     * 批量删除商品
     */
    public function batchDelete(array $ids): array
    {
        $pendingOrders = \App\Apps\CmsproPointshop\Models\Order::whereIn('goods_id', $ids)
            ->where('order_status', \App\Apps\CmsproPointshop\Models\Order::STATUS_PENDING)
            ->exists();
        if ($pendingOrders) {
            return ApiResponse::error(40003, '选中商品中存在待处理订单，无法删除');
        }

        Goods::whereIn('id', $ids)->delete();
        return ApiResponse::success(null, '批量删除成功');
    }

    /**
     * 格式化商品数据（后台）
     */
    protected function formatGoods(Goods $item): array
    {
        $category = $item->category;
        $virtualStock = 0;
        if ($item->isVirtual() && $item->goods_type !== Goods::TYPE_VIRTUAL) {
            $virtualStock = VirtualItem::where('goods_id', $item->id)->where('status', 0)->count();
        }

        return [
            'id' => $item->id,
            'category_id' => $item->category_id,
            'category_name' => $category ? $category->name : '',
            'name' => $item->name,
            'cover' => $item->cover,
            'images' => $item->images,
            'description' => $item->description,
            'goods_type' => $item->goods_type,
            'goods_type_name' => $item->goods_type_name,
            'price_type' => $item->price_type,
            'price_type_name' => $item->price_type_name,
            'points_price' => $item->points_price,
            'cash_price' => (float) $item->cash_price,
            'stock' => $item->stock,
            'virtual_stock' => $virtualStock,
            'total_sales' => $item->total_sales,
            'sort' => $item->sort,
            'status' => $item->status->value,
            'create_time' => $item->create_time ? $item->create_time->format('Y-m-d H:i:s') : null,
            'update_time' => $item->update_time ? $item->update_time->format('Y-m-d H:i:s') : null,
        ];
    }

    /**
     * 格式化商品数据（用户端）
     */
    protected function formatGoodsForUser(Goods $item): array
    {
        $category = $item->category;
        $availableStock = $item->stock;

        // 虚拟商品（非纯虚拟）库存为可用虚拟内容数量
        if ($item->isVirtual() && $item->goods_type !== Goods::TYPE_VIRTUAL) {
            $availableStock = VirtualItem::where('goods_id', $item->id)->where('status', 0)->count();
        } elseif ($item->goods_type === Goods::TYPE_VIRTUAL) {
            $availableStock = $item->stock > 0 ? $item->stock : 999; // 纯虚拟显示库存或不限
        }

        return [
            'id' => $item->id,
            'category_id' => $item->category_id,
            'category_name' => $category ? $category->name : '',
            'name' => $item->name,
            'cover' => $item->cover,
            'images' => $item->images,
            'description' => $item->description,
            'goods_type' => $item->goods_type,
            'goods_type_name' => $item->goods_type_name,
            'price_type' => $item->price_type,
            'price_type_name' => $item->price_type_name,
            'points_price' => $item->points_price,
            'cash_price' => (float) $item->cash_price,
            'stock' => $availableStock,
            'total_sales' => $item->total_sales,
        ];
    }
}
