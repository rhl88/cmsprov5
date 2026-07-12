<?php

namespace App\Apps\CmsproAiproxy\Models;

use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ModelMapping extends BaseModel
{
    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $table = 'app_cmspro_aiproxy_model_mappings';

    protected $fillable = [
        'category_id', 'channel_id', 'actual_model', 'client_model',
        'capabilities', 'parameter_rules', 'model_aliases',
        'priority', 'status',
    ];

    protected $casts = [
        'capabilities' => 'array',
        'parameter_rules' => 'array',
        'model_aliases' => 'array',
        'priority' => 'integer',
        'status' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function channel(): BelongsTo
    {
        return $this->belongsTo(Channel::class, 'channel_id');
    }
}
