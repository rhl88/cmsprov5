<?php

namespace App\Apps\Appstore\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MarketApp extends BaseModel
{
    protected $table = 'app_appstore_apps';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'app_id',
        'name',
        'description',
        'author',
        'author_url',
        'icon',
        'category_id',
        'latest_version',
        'cmspro_require',
        'php_require',
        'price',
        'downloads',
        'rating',
        'status',
        'is_featured',
        'screenshots',
        'review_status',
        'review_note',
        'reviewer_id',
        'review_time',
        'developer_id',
        'platform_rate',
    ];

    protected $casts = [
        'status' => 'integer',
        'screenshots' => 'array',
        'price' => 'string',
        'review_time' => 'datetime:Y-m-d H:i:s',
        'is_featured' => 'integer',
        'downloads' => 'integer',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(MarketCategory::class, 'category_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(MarketAppVersion::class, 'app_id', 'app_id');
    }

    public function developer(): BelongsTo
    {
        return $this->belongsTo(MarketDeveloper::class, 'developer_id');
    }
}
