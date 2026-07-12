<?php

namespace App\Apps\CmsproAistock\Models;

use App\Models\BaseModel;

/**
 * 异动消息模型
 */
class Alert extends BaseModel
{
    protected $table = 'app_cmspro_aistock_alerts';

    public const CREATED_AT = 'create_time';
    public const UPDATED_AT = 'update_time';

    // 异动类型
    public const TYPE_RISE = 1;       // 大涨
    public const TYPE_FALL = 2;       // 大跌
    public const TYPE_VOLUME = 3;     // 放量
    public const TYPE_GOOD_NEWS = 4;  // 利好消息
    public const TYPE_BAD_NEWS = 5;   // 利空消息
    public const TYPE_CONCEPT = 6;    // 概念异动

    // 提示级别
    public const LEVEL_NORMAL = 1;    // 普通
    public const LEVEL_IMPORTANT = 2; // 重要
    public const LEVEL_URGENT = 3;    // 紧急

    // 消息来源
    public const SOURCE_SYSTEM = 'system'; // 系统监控
    public const SOURCE_ADMIN = 'admin';   // 后台手动
    public const SOURCE_USER = 'user';     // 用户手动

    protected $fillable = [
        'user_id',
        'source',
        'stock_code',
        'stock_name',
        'alert_type',
        'title',
        'content',
        'alert_level',
        'is_read',
        'alert_time',
    ];

    protected $casts = [
        'alert_type' => 'integer',
        'alert_level' => 'integer',
        'is_read' => 'integer',
        'alert_time' => 'datetime:Y-m-d H:i:s',
    ];

    /**
     * 获取异动类型文本
     */
    public function getAlertTypeTextAttribute(): string
    {
        $types = [
            self::TYPE_RISE => '大涨',
            self::TYPE_FALL => '大跌',
            self::TYPE_VOLUME => '放量',
            self::TYPE_GOOD_NEWS => '利好消息',
            self::TYPE_BAD_NEWS => '利空消息',
            self::TYPE_CONCEPT => '概念异动',
        ];
        return $types[$this->alert_type] ?? '未知';
    }

    /**
     * 获取提示级别文本
     */
    public function getAlertLevelTextAttribute(): string
    {
        $levels = [
            self::LEVEL_NORMAL => '普通',
            self::LEVEL_IMPORTANT => '重要',
            self::LEVEL_URGENT => '紧急',
        ];
        return $levels[$this->alert_level] ?? '普通';
    }

    /**
     * 获取消息来源文本
     */
    public function getSourceTextAttribute(): string
    {
        $sources = [
            self::SOURCE_SYSTEM => '系统监控',
            self::SOURCE_ADMIN => '后台添加',
            self::SOURCE_USER => '用户添加',
        ];
        return $sources[$this->source] ?? '未知';
    }

    /**
     * 作用域：未读消息
     */
    public function scopeUnread($query)
    {
        return $query->where('is_read', 0);
    }

    /**
     * 作用域：全局消息（后台添加，所有用户可见）
     */
    public function scopeGlobal($query)
    {
        return $query->where('user_id', 0);
    }

    /**
     * 作用域：指定用户的私有消息
     */
    public function scopeForUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * 作用域：用户可见的消息（全局 + 自己的私有）
     */
    public function scopeVisibleToUser($query, int $userId)
    {
        return $query->where(function ($q) use ($userId) {
            $q->where('user_id', 0)->orWhere('user_id', $userId);
        });
    }
}
