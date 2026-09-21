<?php

namespace App\Models;

/**
 * 后台待办已读记录模型（user_id + todo_key 唯一）。
 *
 * seen_count 记录管理员点击待办条目时已见的数量，
 * 徽标仅对「当前数量 - 已见数量」的增量提醒。
 */
class AdminTodoRead extends BaseModel
{
    protected $table = 'admin_todo_reads';

    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $fillable = [
        'user_id',
        'todo_key',
        'seen_count',
        'create_time',
        'update_time',
    ];

    protected $casts = [
        'seen_count' => 'integer',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
