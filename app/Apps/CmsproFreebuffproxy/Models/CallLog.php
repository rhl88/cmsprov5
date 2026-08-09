<?php

namespace App\Apps\CmsproFreebuffproxy\Models;

use Illuminate\Database\Eloquent\Model;

class CallLog extends Model
{
    protected $table = 'app_cmspro_freebuffproxy_logs';

    const CREATED_AT = 'create_time';
    const UPDATED_AT = null;

    protected $fillable = [
        'account_id', 'model', 'stream', 'prompt_tokens', 'completion_tokens',
        'total_tokens', 'duration_ms', 'status', 'error_message', 'client_ip',
    ];

    protected $casts = [
        'account_id'        => 'integer',
        'stream'            => 'integer',
        'prompt_tokens'     => 'integer',
        'completion_tokens' => 'integer',
        'total_tokens'      => 'integer',
        'duration_ms'       => 'integer',
        'create_time'       => 'datetime:Y-m-d H:i:s',
    ];

    protected function serializeDate(\DateTimeInterface $date): string
    {
        return $date->setTimezone(new \DateTimeZone('Asia/Shanghai'))->format('Y-m-d H:i:s');
    }
}
