<?php

namespace App\Enums;

/**
 * 内容标签类型：渠道与推荐位共用 content_tags 表，以 type 区分。
 */
enum ContentTagType: string
{
    case CHANNEL = 'channel';
    case RECOMMEND = 'recommend';

    public function label(): string
    {
        return match ($this) {
            self::CHANNEL => '渠道',
            self::RECOMMEND => '推荐位',
        };
    }

    /**
     * 标签对应的 contents 表存储列名
     */
    public function contentColumn(): string
    {
        return match ($this) {
            self::CHANNEL => 'channel',
            self::RECOMMEND => 'recommend',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
