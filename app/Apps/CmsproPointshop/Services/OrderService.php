<?php

namespace App\Apps\CmsproPointshop\Services;

use App\Apps\CmsproPointshop\Models\Goods;
use App\Apps\CmsproPointshop\Models\Order;
use App\Apps\CmsproPointshop\Models\OrderItem;
use App\Apps\CmsproPointshop\Models\VirtualItem;
use App\Apps\Finance\Services\AccountService as FinanceAccountService;
use App\Apps\Points\Services\AccountService as PointsAccountService;
use App\Http\Responses\ApiResponse;
use App\Models\ConfigItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderService
{
    protected $pointsAccountService;
    protected $financeAccountService;

    public function __construct(PointsAccountService $pointsAccountService, FinanceAccountService $financeAccountService)
    {
        $this->pointsAccountService = $pointsAccountService;
        $this->financeAccountService = $financeAccountService;
    }

    /**
     * 获取订单列表（后台）
     */
    public function getList(array $params): array
    {
        $query = Order::with(['user', 'goods']);

        if (isset($params['keyword']) && $params['keyword'] !== '') {
            $query->where(function ($q) use ($params) {
                $q->where('order_no', 'like', "%{$params['keyword']}%")
                  ->orWhere('goods_name', 'like', "%{$params['keyword']}%")
                  ->orWhereHas('user', function ($uq) use ($params) {
                      $uq->where('username', 'like', "%{$params['keyword']}%")
                         ->orWhere('nickname', 'like', "%{$params['keyword']}%");
                  });
            });
        }

        if (isset($params['order_status']) && $params['order_status'] !== '') {
            $query->where('order_status', $params['order_status']);
        }

        if (isset($params['goods_type']) && $params['goods_type'] !== '') {
            $query->where('goods_type', $params['goods_type']);
        }

        if (isset($params['start_time']) && $params['start_time'] !== '') {
            $query->where('create_time', '>=', $params['start_time']);
        }

        if (isset($params['end_time']) && $params['end_time'] !== '') {
            $query->where('create_time', '<=', $params['end_time'] . ' 23:59:59');
        }

        $perPage = $params['per_page'] ?? 20;
        $items = $query->orderBy('id', 'desc')->paginate($perPage);

        $items->through(function ($item) {
            return $this->formatOrder($item);
        });

        return ApiResponse::paginate($items);
    }

    /**
     * 获取用户订单列表
     */
    public function getUserOrders(int $userId, array $params): array
    {
        $params['user_id'] = $userId;
        $query = Order::with('goods')->where('user_id', $userId);

        if (isset($params['order_status']) && $params['order_status'] !== '') {
            $query->where('order_status', $params['order_status']);
        }

        $perPage = $params['per_page'] ?? 15;
        $items = $query->orderBy('id', 'desc')->paginate($perPage);

        $items->through(function ($item) {
            return $this->formatOrderForUser($item);
        });

        return ApiResponse::paginate($items);
    }

    /**
     * 获取订单详情
     */
    public function show(int $id): array
    {
        $order = Order::with(['user', 'goods', 'items'])->find($id);
        if (!$order) {
            return ApiResponse::error(40401, '订单不存在');
        }
        return ApiResponse::success($this->formatOrderDetail($order));
    }

    /**
     * 获取用户订单详情
     */
    public function showForUser(int $id, int $userId): array
    {
        $order = Order::with(['goods', 'items'])->where('user_id', $userId)->find($id);
        if (!$order) {
            return ApiResponse::error(40401, '订单不存在');
        }
        return ApiResponse::success($this->formatOrderDetailForUser($order));
    }

    /**
     * 兑换商品（创建订单）
     */
    public function exchange(int $userId, int $goodsId, array $data = []): array
    {
        $goods = Goods::where('status', 1)->find($goodsId);
        if (!$goods) {
            return ApiResponse::error(40003, '商品不存在或已下架');
        }

        // 检查库存
        if ($goods->goods_type === Goods::TYPE_VIRTUAL) {
            // 纯虚拟检查stock字段
            if ($goods->stock > 0) {
                $available = $goods->stock - $goods->total_sales;
                if ($available <= 0) {
                    return ApiResponse::error(40003, '商品已售罄');
                }
            }
        } elseif ($goods->isVirtual()) {
            // 卡密/文本/链接检查虚拟内容库存
            $virtualStock = VirtualItem::where('goods_id', $goodsId)->where('status', VirtualItem::STATUS_UNSOLD)->count();
            if ($virtualStock <= 0) {
                return ApiResponse::error(40003, '商品已售罄');
            }
        } else {
            // 实物检查stock字段
            if ($goods->stock > 0) {
                $available = $goods->stock - $goods->total_sales;
                if ($available <= 0) {
                    return ApiResponse::error(40003, '商品已售罄');
                }
            }
        }

        // 实物商品需要收货地址
        if ($goods->needAddress()) {
            if (empty($data['receiver_name']) || empty($data['receiver_phone']) || empty($data['receiver_address'])) {
                return ApiResponse::error(40003, '请填写收货信息');
            }
        }

        // 获取积分类型ID
        $pointsTypeId = $this->getConfigValue('points_type_id', '1');

        // 检查积分余额
        if ($goods->needPoints() && $goods->points_price > 0) {
            $balance = $this->pointsAccountService->getBalance($userId, (int) $pointsTypeId);
            if ($balance < $goods->points_price) {
                return ApiResponse::error(40003, '积分不足');
            }
        }

        // 获取资金类型ID
        $currencyTypeId = $this->getConfigValue('currency_type_id', '1');

        // 检查现金余额
        if ($goods->needCash() && $goods->cash_price > 0) {
            $cashBalance = $this->financeAccountService->getBalance($userId, (int) $currencyTypeId);
            if ($cashBalance < $goods->cash_price) {
                return ApiResponse::error(40003, '现金余额不足');
            }
        }

        // 生成订单号
        $orderNo = $this->generateOrderNo();

        return DB::transaction(function () use ($userId, $goods, $data, $pointsTypeId, $currencyTypeId, $orderNo) {
            // 扣减积分
            $pointsDeducted = 0;
            if ($goods->needPoints() && $goods->points_price > 0) {
                try {
                    $this->pointsAccountService->deduct(
                        $userId,
                        (int) $pointsTypeId,
                        $goods->points_price,
                        'cmspro.pointshop.exchange',
                        $orderNo,
                        "积分商城兑换：{$goods->name}"
                    );
                    $pointsDeducted = 1;
                } catch (\RuntimeException $e) {
                    return ApiResponse::error(40003, $e->getMessage());
                }
            }

            // 扣减现金
            $cashPaid = 0;
            if ($goods->needCash() && $goods->cash_price > 0) {
                try {
                    $this->financeAccountService->deduct(
                        $userId,
                        (int) $currencyTypeId,
                        (float) $goods->cash_price,
                        'cmspro.pointshop.purchase',
                        $orderNo,
                        "积分商城购买：{$goods->name}"
                    );
                    $cashPaid = 1;
                } catch (\RuntimeException $e) {
                    return ApiResponse::error(40003, $e->getMessage());
                }
            }

            // 创建订单
            $order = Order::create([
                'order_no' => $orderNo,
                'user_id' => $userId,
                'goods_id' => $goods->id,
                'goods_name' => $goods->name,
                'goods_type' => $goods->goods_type,
                'price_type' => $goods->price_type,
                'points_price' => $goods->points_price,
                'cash_price' => $goods->cash_price,
                'quantity' => 1,
                'receiver_name' => $data['receiver_name'] ?? null,
                'receiver_phone' => $data['receiver_phone'] ?? null,
                'receiver_address' => $data['receiver_address'] ?? null,
                'order_status' => Order::STATUS_PENDING,
                'points_deducted' => $pointsDeducted,
                'cash_paid' => $cashPaid,
                'remark' => $data['remark'] ?? null,
            ]);

            // 更新销量
            Goods::where('id', $goods->id)->increment('total_sales');

            // 虚拟商品自动处理
            if ($goods->isVirtual() && $goods->goods_type !== Goods::TYPE_VIRTUAL) {
                // 卡密/文本/链接：分配虚拟内容
                $this->allocateVirtualContent($order);
            } elseif ($goods->goods_type === Goods::TYPE_VIRTUAL) {
                // 纯虚拟：仅创建订单记录，等待后台核验
            } elseif (!$goods->needCash()) {
                // 实物+纯积分：直接标记完成（等待发货）
                // 实物订单保持待处理状态，后台发货后标记完成
            }

            return ApiResponse::success($this->formatOrderDetailForUser($order->fresh()), '兑换成功');
        });
    }

    /**
     * 分配虚拟内容给订单
     */
    protected function allocateVirtualContent(Order $order): void
    {
        $virtualItem = VirtualItem::where('goods_id', $order->goods_id)
            ->where('status', VirtualItem::STATUS_UNSOLD)
            ->first();

        if (!$virtualItem) {
            return;
        }

        // 标记虚拟内容为已售
        $virtualItem->update([
            'status' => VirtualItem::STATUS_SOLD,
            'order_id' => $order->id,
        ]);

        // 创建订单内容快照
        OrderItem::create([
            'order_id' => $order->id,
            'virtual_item_id' => $virtualItem->id,
            'content' => $virtualItem->content,
        ]);

        // 更新订单状态为已完成
        $order->update(['order_status' => Order::STATUS_COMPLETED]);
    }

    /**
     * 完成订单（后台发货/处理）
     */
    public function complete(int $id): array
    {
        $order = Order::find($id);
        if (!$order) {
            return ApiResponse::error(40401, '订单不存在');
        }

        if ($order->order_status !== Order::STATUS_PENDING) {
            return ApiResponse::error(40003, '当前订单状态不允许此操作');
        }

        $order->update(['order_status' => Order::STATUS_COMPLETED]);
        return ApiResponse::success(null, '操作成功');
    }

    /**
     * 发货（实物商品，填写快递信息）
     */
    public function ship(int $id, array $data): array
    {
        $order = Order::find($id);
        if (!$order) {
            return ApiResponse::error(40401, '订单不存在');
        }

        if ($order->goods_type !== Goods::TYPE_PHYSICAL) {
            return ApiResponse::error(40003, '仅实物商品支持发货操作');
        }

        if ($order->order_status !== Order::STATUS_PENDING) {
            return ApiResponse::error(40003, '当前订单状态不允许发货');
        }

        if (empty($data['shipping_company']) || empty($data['shipping_no'])) {
            return ApiResponse::error(40003, '请填写快递公司和快递单号');
        }

        $order->update([
            'shipping_company' => $data['shipping_company'],
            'shipping_no' => $data['shipping_no'],
            'shipping_time' => now()->format('Y-m-d H:i:s'),
            'order_status' => Order::STATUS_SHIPPED,
        ]);

        return ApiResponse::success(null, '发货成功');
    }

    /**
     * 核验订单（纯虚拟商品）
     */
    public function verify(int $id, string $remark = ''): array
    {
        $order = Order::find($id);
        if (!$order) {
            return ApiResponse::error(40401, '订单不存在');
        }

        if ($order->goods_type !== Goods::TYPE_VIRTUAL) {
            return ApiResponse::error(40003, '仅纯虚拟商品订单支持核验');
        }

        if ($order->order_status !== Order::STATUS_PENDING) {
            return ApiResponse::error(40003, '当前订单状态不允许核验');
        }

        $order->update([
            'order_status' => Order::STATUS_VERIFIED,
            'remark' => $remark ?: $order->remark,
        ]);

        return ApiResponse::success(null, '核验成功');
    }

    /**
     * 取消订单
     */
    public function cancel(int $id): array
    {
        $order = Order::find($id);
        if (!$order) {
            return ApiResponse::error(40401, '订单不存在');
        }

        if ($order->order_status === Order::STATUS_CANCELLED) {
            return ApiResponse::error(40003, '订单已取消');
        }

        if ($order->order_status === Order::STATUS_VERIFIED) {
            return ApiResponse::error(40003, '已核验的订单无法取消');
        }

        return DB::transaction(function () use ($order) {
            // 退还积分
            if ($order->points_deducted && $order->points_price > 0) {
                $pointsTypeId = $this->getConfigValue('points_type_id', '1');
                try {
                    $this->pointsAccountService->earn(
                        $order->user_id,
                        (int) $pointsTypeId,
                        $order->points_price,
                        'cmspro.pointshop.refund',
                        $order->order_no,
                        "积分商城订单取消退回：{$order->goods_name}"
                    );
                } catch (\Throwable $e) {
                    Log::error('积分退还失败', [
                        'order_id' => $order->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            // 退还现金
            if ($order->cash_paid && $order->cash_price > 0) {
                $currencyTypeId = $this->getConfigValue('currency_type_id', '1');
                try {
                    $this->financeAccountService->recharge(
                        $order->user_id,
                        (int) $currencyTypeId,
                        (float) $order->cash_price,
                        'cmspro.pointshop.refund',
                        $order->order_no,
                        "积分商城订单取消退回：{$order->goods_name}"
                    );
                } catch (\Throwable $e) {
                    Log::error('现金退还失败', [
                        'order_id' => $order->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            // 释放虚拟内容
            if ($order->goods_type !== Goods::TYPE_PHYSICAL && $order->goods_type !== Goods::TYPE_VIRTUAL) {
                VirtualItem::where('order_id', $order->id)->update([
                    'status' => VirtualItem::STATUS_UNSOLD,
                    'order_id' => null,
                ]);
                OrderItem::where('order_id', $order->id)->delete();
            }

            // 恢复销量
            Goods::where('id', $order->goods_id)->decrement('total_sales');

            $order->update(['order_status' => Order::STATUS_CANCELLED]);

            return ApiResponse::success(null, '订单已取消');
        });
    }

    /**
     * 生成订单号
     */
    protected function generateOrderNo(): string
    {
        $prefix = $this->getConfigValue('order_prefix', 'PS');
        return $prefix . date('YmdHis') . mt_rand(1000, 9999);
    }

    /**
     * 从数据库读取配置值
     */
    protected function getConfigValue(string $name, string $default = ''): string
    {
        try {
            $value = ConfigItem::where('code', 'app_cmspro_pointshop_' . $name)->value('value');
            return $value ?? $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    /**
     * 格式化订单数据（后台）
     */
    protected function formatOrder(Order $order): array
    {
        $user = $order->user;
        $goods = $order->goods;

        return [
            'id' => $order->id,
            'order_no' => $order->order_no,
            'user_id' => $order->user_id,
            'username' => $user ? $user->username : '',
            'nickname' => $user ? ($user->nickname ?? '') : '',
            'goods_id' => $order->goods_id,
            'goods_name' => $order->goods_name,
            'goods_type' => $order->goods_type,
            'goods_type_name' => Goods::goodsTypeMap()[$order->goods_type] ?? '未知',
            'price_type' => $order->price_type,
            'price_type_name' => Goods::priceTypeMap()[$order->price_type] ?? '未知',
            'points_price' => $order->points_price,
            'cash_price' => (float) $order->cash_price,
            'quantity' => $order->quantity,
            'receiver_name' => $order->receiver_name,
            'receiver_phone' => $order->receiver_phone,
            'receiver_address' => $order->receiver_address,
            'shipping_company' => $order->shipping_company,
            'shipping_no' => $order->shipping_no,
            'shipping_time' => $order->shipping_time ? $order->shipping_time->format('Y-m-d H:i:s') : null,
            'order_status' => $order->order_status,
            'order_status_name' => $order->status_name,
            'points_deducted' => $order->points_deducted,
            'cash_paid' => $order->cash_paid,
            'remark' => $order->remark,
            'create_time' => $order->create_time ? $order->create_time->format('Y-m-d H:i:s') : null,
            'update_time' => $order->update_time ? $order->update_time->format('Y-m-d H:i:s') : null,
        ];
    }

    /**
     * 格式化订单数据（用户端）
     */
    protected function formatOrderForUser(Order $order): array
    {
        return [
            'id' => $order->id,
            'order_no' => $order->order_no,
            'goods_name' => $order->goods_name,
            'goods_type' => $order->goods_type,
            'goods_type_name' => Goods::goodsTypeMap()[$order->goods_type] ?? '未知',
            'price_type' => $order->price_type,
            'points_price' => $order->points_price,
            'cash_price' => (float) $order->cash_price,
            'order_status' => $order->order_status,
            'order_status_name' => $order->status_name,
            'points_deducted' => $order->points_deducted,
            'cash_paid' => $order->cash_paid,
            'create_time' => $order->create_time ? $order->create_time->format('Y-m-d H:i:s') : null,
        ];
    }

    /**
     * 格式化订单详情（后台）
     */
    protected function formatOrderDetail(Order $order): array
    {
        $data = $this->formatOrder($order);

        // 附加虚拟内容
        $items = $order->items;
        if ($items->count() > 0) {
            $data['virtual_items'] = $items->map(function ($item) {
                return [
                    'id' => $item->id,
                    'content' => $item->content,
                ];
            })->toArray();
        }

        return $data;
    }

    /**
     * 格式化订单详情（用户端）
     */
    protected function formatOrderDetailForUser(Order $order): array
    {
        $data = $this->formatOrderForUser($order);

        // 附加虚拟内容（用户可查看）
        $items = $order->items;
        if ($items->count() > 0) {
            $data['virtual_items'] = $items->map(function ($item) {
                return [
                    'id' => $item->id,
                    'content' => $item->content,
                ];
            })->toArray();
        }

        // 收货信息
        $data['receiver_name'] = $order->receiver_name;
        $data['receiver_phone'] = $order->receiver_phone;
        $data['receiver_address'] = $order->receiver_address;
        $data['remark'] = $order->remark;

        // 快递信息
        $data['shipping_company'] = $order->shipping_company;
        $data['shipping_no'] = $order->shipping_no;
        $data['shipping_time'] = $order->shipping_time ? $order->shipping_time->format('Y-m-d H:i:s') : null;

        return $data;
    }
}
