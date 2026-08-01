<?php

namespace App\Apps\CmsproNav\Models;

use App\Models\BaseModel;

/**
 * 导航自定义风格模型
 *
 * 对应表：app_cmspro_nav_themes
 * variables 字段为 JSON 数组（CSS 变量 key => 值），经 $casts 自动转换。
 */
class NavTheme extends BaseModel
{
    protected $table = 'app_cmspro_nav_themes';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'name',
        'theme_key',
        'base_theme',
        'variables',
        'status',
    ];

    protected $casts = [
        'variables' => 'array',
        'status' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 仅查询启用（未删除）的风格作用域
     *
     * @param  \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeEnabled($query)
    {
        return $query->where('status', 1);
    }
}
