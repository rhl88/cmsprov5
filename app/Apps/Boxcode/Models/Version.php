<?php

namespace App\Apps\Boxcode\Models;

use App\Models\BaseModel;

class Version extends BaseModel
{
    protected $table = 'app_boxcode_versions';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'software_id', 'version', 'changelog', 'download_url', 'source_url',
        'file_size', 'source_size', 'platform_specific', 'mirror_urls',
        'file_hash', 'source_file_hash', 'status', 'delist_reason', 'published_at',
    ];

    protected $casts = [
        'platform_specific' => 'array',
        'mirror_urls' => 'array',
        'file_size' => 'integer',
        'source_size' => 'integer',
        'published_at' => 'datetime:Y-m-d H:i:s',
    ];

    public function software()
    {
        return $this->belongsTo(Software::class, 'software_id');
    }
}
