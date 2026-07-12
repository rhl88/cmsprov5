<?php

namespace App\Apps\CmsproPointshop\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends BaseModel
{
    protected $table = 'app_cmspro_pointshop_order_items';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = null;

    protected $fillable = [
        'order_id',
        'virtual_item_id',
        'content',
    ];

    protected $casts = [
        'content' => 'string',
    ];

    /**
     * 关联订单
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    /**
     * 关联虚拟内容
     */
    public function virtualItem(): BelongsTo
    {
        return $this->belongsTo(VirtualItem::class, 'virtual_item_id');
    }
}
