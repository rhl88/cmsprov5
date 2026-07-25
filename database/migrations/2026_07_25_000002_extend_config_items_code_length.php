<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 系统级修复：扩展 config_items.code 字段长度到 VARCHAR(100)
 *
 * 背景：install.sql 标准定义为 VARCHAR(100)，但历史生产环境（从旧版升级）为 VARCHAR(50)。
 *       随着应用配置项命名规范 app_{app_id}_{key} 的使用，code 容易超过 50 字符。
 *       例如 app_cmspro_rabbitmath_target_bonus_fragment_multiplier（53字符）会触发
 *       SQLSTATE[22001]: Data too long for column 'code' 错误。
 *
 * 作用：确保所有环境（无论从哪个旧版本升级）的 config_items.code 都是 VARCHAR(100)。
 *       install.sql 已是 VARCHAR(100)，此迁移仅修复历史升级环境。
 *
 * 幂等性：检查当前字段长度，仅在 < 100 时执行 ALTER。
 * 回滚策略：不提供 down()，避免影响已存储的长 code 配置项。
 *           如需回滚：ALTER TABLE config_items MODIFY COLUMN code VARCHAR(50) NOT NULL;
 */
return new class extends Migration
{
    public function up(): void
    {
        $column = DB::selectOne("SHOW COLUMNS FROM `config_items` WHERE Field = 'code'");
        if (!$column) {
            return;
        }

        // 解析 varchar(N) 中的 N
        $currentLength = 50;
        if (preg_match('/varchar\((\d+)\)/', $column->Type, $matches)) {
            $currentLength = (int) $matches[1];
        }

        if ($currentLength < 100) {
            DB::statement("ALTER TABLE `config_items` MODIFY COLUMN `code` VARCHAR(100) NOT NULL");
        }
    }

    public function down(): void
    {
        // 不回滚系统表变更，避免影响已存储的长 code 配置项
        // 如需回滚请手动执行：ALTER TABLE config_items MODIFY COLUMN code VARCHAR(50) NOT NULL;
    }
};
