<?php

namespace App\Apps\CmsproIplocation\Czdb\Entity;

class IndexBlock
{
    public static function getIndexBlockLength(int $dbType): int
    {
        return $dbType == 4 ? 13 : 37;
    }
}
