<?php

namespace App\Apps\CmsproFreebuffproxy\Models;

use Illuminate\Database\Eloquent\Model;

class ModelQuota extends Model
{
    protected $table = 'app_cmspro_freebuffproxy_model_quota';

    const CREATED_AT = 'create_time';
    const UPDATED_AT = 'update_time';

    protected $fillable = ['account_id', 'model_id', 'quota_date', 'used_count'];

    protected $casts = [
        'account_id'  => 'integer',
        'used_count'  => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    protected function serializeDate(\DateTimeInterface $date): string
    {
        return $date->setTimezone(new \DateTimeZone('Asia/Shanghai'))->format('Y-m-d H:i:s');
    }
}
