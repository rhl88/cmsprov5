<?php

namespace App\Apps\CmsproPetgarden\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShopItem extends BaseModel
{
    protected $table = 'app_cmspro_petgarden_shop_items';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'creator_id',
        'category_id',
        'name',
        'type',
        'price',
        'stock',
        'status',
        'is_pet_supplies',
        'mood_increase',
        'hunger_increase',
        'description',
        'image',
        'source',
    ];

    protected $casts = [
        'creator_id' => 'integer',
        'category_id' => 'integer',
        'price' => 'integer',
        'stock' => 'integer',
        'is_pet_supplies' => 'integer',
        'mood_increase' => 'integer',
        'hunger_increase' => 'integer',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ShopCategory::class, 'category_id');
    }

    public function records(): HasMany
    {
        return $this->hasMany(ShopRecord::class, 'item_id');
    }
}
