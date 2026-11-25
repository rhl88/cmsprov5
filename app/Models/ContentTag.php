<?php

namespace App\Models;

use App\Enums\ContentTagType;
use App\Enums\Status;
use Illuminate\Database\Eloquent\Builder;

/**
 * 内容标签：内容公共字段「渠道」「推荐位」的可选值字典。
 *
 * 标签名称以逗号分隔写入 contents.channel / contents.recommend，
 * 本表不做外键关联，仅供后台维护可选值与内容表单读取启用项。
 */
class ContentTag extends BaseModel
{
    protected $table = 'content_tags';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'type',
        'name',
        'description',
        'sort',
        'status',
    ];

    protected $casts = [
        'type' => ContentTagType::class,
        'status' => Status::class,
    ];

    public function scopeEnabled(Builder $query): Builder
    {
        return $query->where('status', Status::ENABLED);
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }
}
