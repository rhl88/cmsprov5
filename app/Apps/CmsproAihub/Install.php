<?php

namespace App\Apps\CmsproAihub;

class Install
{
    public function install(): void
    {
        // 无需数据库表，无需初始化操作
    }

    public function uninstall(): void
    {
        // 无需清理操作
    }

    public function upgrade(string $fromVersion, string $toVersion): void
    {
        // 暂无需升级操作
    }
}
