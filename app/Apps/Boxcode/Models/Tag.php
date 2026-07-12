<?php

namespace App\Apps\Boxcode\Models;

use App\Models\BaseModel;

class Tag extends BaseModel
{
    protected $table = 'app_boxcode_tags';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'name', 'slug', 'status',
    ];

    protected $casts = [
        'status' => 'integer',
    ];

    public function software()
    {
        return $this->belongsToMany(Software::class, 'app_boxcode_software_tag', 'tag_id', 'software_id');
    }
}
