<?php

namespace App\Apps\CmsproPetgarden\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShopCategory extends BaseModel
{
    protected $table = 'app_cmspro_petgarden_shop_categories';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'name',
        'creator_id',
    ];

    protected $casts = [
        'creator_id' => 'integer',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(ShopItem::class, 'category_id');
    }
}
