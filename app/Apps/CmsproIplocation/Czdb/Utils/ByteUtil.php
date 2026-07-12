<?php

namespace App\Apps\CmsproIplocation\Czdb\Utils;

class ByteUtil
{
    /**
     * 从字节数组指定偏移位置读取4字节整数
     */
    public static function getIntLong(array $b, int $offset): int
    {
        return (
            ($b[$offset++] & 0xFF) |
            (($b[$offset++] & 0xFF) << 8) |
            (($b[$offset++] & 0xFF) << 16) |
            (($b[$offset] & 0xFF) << 24)
        ) & 0xFFFFFFFF;
    }
}
