<?php

namespace App\Apps\CmsproPointshop\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends BaseModel
{
    protected $table = 'app_cmspro_pointshop_orders';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    /** 订单状态 */
    public const STATUS_PENDING = 0;     // 待处理
    public const STATUS_COMPLETED = 1;   // 已完成
    public const STATUS_VERIFIED = 2;    // 已核验
    public const STATUS_CANCELLED = 3;   // 已取消
    public const STATUS_SHIPPED = 4;     // 已发货

    protected $fillable = [
        'order_no',
        'user_id',
        'goods_id',
        'goods_name',
        'goods_type',
        'price_type',
        'points_price',
        'cash_price',
        'quantity',
        'receiver_name',
        'receiver_phone',
        'receiver_address',
        'shipping_company',
        'shipping_no',
        'shipping_time',
        'order_status',
        'points_deducted',
        'cash_paid',
        'remark',
    ];

    protected $casts = [
        'goods_type' => 'integer',
        'price_type' => 'integer',
        'points_price' => 'integer',
        'cash_price' => 'decimal:2',
        'quantity' => 'integer',
        'shipping_time' => 'datetime:Y-m-d H:i:s',
        'order_status' => 'integer',
        'points_deducted' => 'integer',
        'cash_paid' => 'integer',
    ];

    /**
     * 订单状态映射
     */
    public static function statusMap(): array
    {
        return [
            self::STATUS_PENDING => '待处理',
            self::STATUS_COMPLETED => '已完成',
            self::STATUS_VERIFIED => '已核验',
            self::STATUS_CANCELLED => '已取消',
            self::STATUS_SHIPPED => '已发货',
        ];
    }

    /**
     * 获取订单状态名称
     */
    public function getStatusNameAttribute(): string
    {
        return self::statusMap()[$this->order_status] ?? '未知';
    }

    /**
     * 关联用户
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }

    /**
     * 关联商品
     */
    public function goods(): BelongsTo
    {
        return $this->belongsTo(Goods::class, 'goods_id');
    }

    /**
     * 关联订单虚拟内容
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }
}
