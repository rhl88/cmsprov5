<?php

namespace App\Apps\CmsproPointshop\Models;

use App\Enums\Status;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends BaseModel
{
    protected $table = 'app_cmspro_pointshop_categories';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'name',
        'icon',
        'sort',
        'status',
    ];

    protected $casts = [
        'sort' => 'integer',
        'status' => Status::class,
    ];

    /**
     * 关联商品
     */
    public function goods(): HasMany
    {
        return $this->hasMany(Goods::class, 'category_id');
    }
}
