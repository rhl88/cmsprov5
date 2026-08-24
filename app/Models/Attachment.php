<?php

namespace App\Models;

use App\Enums\Status;
use App\Models\BaseModel;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attachment extends BaseModel
{
    protected $table = 'attachments';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'user_id',
        'uploader_type',
        'ip',
        'channel',
        'user_agent',
        'name',
        'path',
        'url',
        'mime_type',
        'extension',
        'size',
        'hash',
        'disk',
        'category',
        'group_id',
        'app_id',
        'status',
    ];

    protected $casts = [
        'status' => Status::class,
    ];

    /**
     * 序列化时附带上传者信息，供附件管理直接展示。
     */
    protected $appends = [
        'uploader_name',
        'uploader_type_label',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'user_id');
    }

    /**
     * 前台用户关联：uploader_type=user 时 user_id 指向 users 表。
     */
    public function frontUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * 上传者姓名：按 uploader_type 映射对应账号体系。
     */
    protected function uploaderName(): Attribute
    {
        return Attribute::make(
            get: function () {
                if ($this->uploader_type === 'user') {
                    return $this->frontUser ? ($this->frontUser->nickname ?: $this->frontUser->username) : null;
                }

                if ($this->uploader_type === 'system') {
                    return '系统';
                }

                return $this->user ? $this->user->name : null;
            }
        );
    }

    /**
     * 上传者类型的中文标签，用于区分前后台。
     */
    protected function uploaderTypeLabel(): Attribute
    {
        return Attribute::make(
            get: fn () => match ($this->uploader_type) {
                'user' => '前台',
                'developer' => '开发者',
                'system' => '系统',
                default => '后台',
            }
        );
    }

    public function attachmentGroup(): BelongsTo
    {
        return $this->belongsTo(AttachmentGroup::class, 'group_id');
    }
}
