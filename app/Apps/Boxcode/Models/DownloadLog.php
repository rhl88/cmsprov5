<?php

namespace App\Apps\Boxcode\Models;

use App\Models\BaseModel;

class DownloadLog extends BaseModel
{
    protected $table = 'app_boxcode_download_logs';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = null;

    protected $fillable = [
        'software_id', 'version_id', 'type', 'platform', 'ip', 'user_id',
    ];

    public function software()
    {
        return $this->belongsTo(Software::class, 'software_id');
    }
}
