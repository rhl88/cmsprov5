<?php

namespace App\Apps\CmsproBangfan\Models;

use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    protected $table = 'app_cmspro_bangfan_projects';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'name',
        'pinyin',
        'domain',
        'tagline',
        'description',
        'href',
        'icon',
        'platforms',
        'status',
        'featured',
        'sort',
    ];

    protected $casts = [
        'status' => 'integer',
        'featured' => 'integer',
        'sort' => 'integer',
    ];

    /**
     * 状态：已上线
     */
    public const STATUS_LIVE = 1;

    /**
     * 状态：敬请期待
     */
    public const STATUS_SOON = 0;

    /**
     * 解析平台字符串为数组
     */
    public function getPlatformsArray(): array
    {
        if (empty($this->platforms)) {
            return [];
        }
        return array_filter(
            array_map('trim', preg_split('/[,，]/', $this->platforms))
        );
    }

    /**
     * 是否为外部链接
     */
    public function isExternalLink(): bool
    {
        return !empty($this->href) && $this->href !== '#';
    }
}
