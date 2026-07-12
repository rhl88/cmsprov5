<?php

namespace App\Apps\CmsproOpencode\Models;

use Illuminate\Database\Eloquent\Model;

class OpencodeLog extends Model
{
    protected $table = 'app_cmspro_opencode_logs';

    const CREATED_AT = 'create_time';
    const UPDATED_AT = null;

    protected $fillable = [
        'model',
        'tokens_input',
        'tokens_output',
        'elapsed_ms',
        'status',
        'error_message',
        'ip',
    ];

    protected $casts = [
        'tokens_input' => 'integer',
        'tokens_output' => 'integer',
        'elapsed_ms' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 序列化日期时强制输出北京时间
     */
    protected function serializeDate(\DateTimeInterface $date): string
    {
        return $date->setTimezone(new \DateTimeZone('Asia/Shanghai'))->format('Y-m-d H:i:s');
    }
}
