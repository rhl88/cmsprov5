<?php

namespace App\Apps\CmsproFreebuffproxy\Models;

use Illuminate\Database\Eloquent\Model;

class FreebuffModel extends Model
{
    protected $table = 'app_cmspro_freebuffproxy_models';

    const CREATED_AT = 'create_time';
    const UPDATED_AT = 'update_time';

    protected $fillable = ['model_id', 'model_name', 'provider', 'is_active', 'sort'];

    protected $casts = [
        'is_active'   => 'integer',
        'sort'        => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    protected function serializeDate(\DateTimeInterface $date): string
    {
        return $date->setTimezone(new \DateTimeZone('Asia/Shanghai'))->format('Y-m-d H:i:s');
    }

    public function toOpenAiObject(): array
    {
        return [
            'id'       => $this->model_name ?: $this->model_id,
            'object'   => 'model',
            'created'  => $this->create_time ? strtotime($this->create_time) : time(),
            'owned_by' => $this->provider ?? 'freebuff',
        ];
    }
}
