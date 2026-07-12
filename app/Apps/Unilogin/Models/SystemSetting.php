<?php

namespace App\Apps\Unilogin\Models;

use App\Models\BaseModel;

class SystemSetting extends BaseModel
{
    protected $table = 'app_unilogin_system_settings';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'key',
        'value',
        'category',
    ];

    public function scopeByCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    public function scopeByKey($query, string $key)
    {
        return $query->where('key', $key);
    }
}
