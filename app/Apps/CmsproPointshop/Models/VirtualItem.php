<?php

namespace App\Apps\CmsproPointshop\Models;

use App\Enums\Status;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VirtualItem extends BaseModel
{
    protected $table = 'app_cmspro_pointshop_virtual_items';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    /** 状态 */
    public const STATUS_UNSOLD = 0;
    public const STATUS_SOLD = 1;

    protected $fillable = [
        'goods_id',
        'item_type',
        'content',
        'status',
        'order_id',
    ];

    protected $casts = [
        'item_type' => 'integer',
        'status' => 'integer',
    ];

    /**
     * 关联商品
     */
    public function goods(): BelongsTo
    {
        return $this->belongsTo(Goods::class, 'goods_id');
    }

    /**
     * 关联订单
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
}
