<?php

namespace App\Apps\Boxcode\Models;

use App\Models\BaseModel;

class FilterOption extends BaseModel
{
    protected $table = 'app_boxcode_filter_options';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'name', 'slug', 'group', 'parent', 'platform',
        'icon', 'sort_order', 'status',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'status' => 'integer',
    ];

    public function software()
    {
        return $this->belongsToMany(Software::class, 'app_boxcode_software_filter_option', 'filter_option_id', 'software_id');
    }
}
