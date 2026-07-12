<?php

namespace App\Apps\CmsproPointshop\Models;

use App\Enums\Status;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Goods extends BaseModel
{
    protected $table = 'app_cmspro_pointshop_goods';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    /** 商品类型 */
    public const TYPE_PHYSICAL = 1;   // 实物
    public const TYPE_CARD_KEY = 2;   // 卡密
    public const TYPE_TEXT = 3;       // 文本
    public const TYPE_LINK = 4;       // 链接
    public const TYPE_VIRTUAL = 5;    // 纯虚拟

    /** 价格类型 */
    public const PRICE_POINTS_ONLY = 1;    // 纯积分
    public const PRICE_POINTS_CASH = 2;    // 积分+现金
    public const PRICE_CASH_ONLY = 3;      // 纯现金

    protected $fillable = [
        'category_id',
        'name',
        'cover',
        'images',
        'description',
        'goods_type',
        'price_type',
        'points_price',
        'cash_price',
        'stock',
        'total_sales',
        'sort',
        'status',
    ];

    protected $casts = [
        'images' => 'array',
        'goods_type' => 'integer',
        'price_type' => 'integer',
        'points_price' => 'integer',
        'cash_price' => 'decimal:2',
        'stock' => 'integer',
        'total_sales' => 'integer',
        'sort' => 'integer',
        'status' => Status::class,
    ];

    /**
     * 商品类型映射
     */
    public static function goodsTypeMap(): array
    {
        return [
            self::TYPE_PHYSICAL => '实物',
            self::TYPE_CARD_KEY => '卡密',
            self::TYPE_TEXT => '文本',
            self::TYPE_LINK => '链接',
            self::TYPE_VIRTUAL => '纯虚拟',
        ];
    }

    /**
     * 价格类型映射
     */
    public static function priceTypeMap(): array
    {
        return [
            self::PRICE_POINTS_ONLY => '纯积分',
            self::PRICE_POINTS_CASH => '积分+现金',
            self::PRICE_CASH_ONLY => '纯现金',
        ];
    }

    /**
     * 获取商品类型名称
     */
    public function getGoodsTypeNameAttribute(): string
    {
        return self::goodsTypeMap()[$this->goods_type] ?? '未知';
    }

    /**
     * 获取价格类型名称
     */
    public function getPriceTypeNameAttribute(): string
    {
        return self::priceTypeMap()[$this->price_type] ?? '未知';
    }

    /**
     * 是否为虚拟商品
     */
    public function isVirtual(): bool
    {
        return in_array($this->goods_type, [self::TYPE_CARD_KEY, self::TYPE_TEXT, self::TYPE_LINK, self::TYPE_VIRTUAL]);
    }

    /**
     * 是否需要收货地址
     */
    public function needAddress(): bool
    {
        return $this->goods_type === self::TYPE_PHYSICAL;
    }

    /**
     * 是否需要积分
     */
    public function needPoints(): bool
    {
        return in_array($this->price_type, [self::PRICE_POINTS_ONLY, self::PRICE_POINTS_CASH]);
    }

    /**
     * 是否需要现金
     */
    public function needCash(): bool
    {
        return in_array($this->price_type, [self::PRICE_POINTS_CASH, self::PRICE_CASH_ONLY]);
    }

    /**
     * 关联分类
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    /**
     * 关联虚拟内容
     */
    public function virtualItems(): HasMany
    {
        return $this->hasMany(VirtualItem::class, 'goods_id');
    }

    /**
     * 可用的虚拟内容
     */
    public function availableVirtualItems(): HasMany
    {
        return $this->virtualItems()->where('status', 0);
    }
}
