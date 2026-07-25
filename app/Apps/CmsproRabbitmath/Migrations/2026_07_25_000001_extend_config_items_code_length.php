<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * v2.2.1 系统表变更：扩展 config_items.code 字段长度到 VARCHAR(150)
 *
 * 背景：app_cmspro_rabbitmath_target_bonus_fragment_multiplier（53字符）超出 varchar(50) 限制
 * 原因：install.sql 标准定义为 varchar(100)，但历史生产环境为 varchar(50)
 * 审批：用户已确认（2026-07-25），最终选择 VARCHAR(150) 留更大余量
 *
 * 注意：此迁移修改系统核心表 config_items，属于全局框架保护范围的例外。
 * 因 manifest.json 配置项命名规范 app_{app_id}_{key} 会导致 code 超长，
 * 必须在 seedDefaultConfigs() 同步配置项之前扩展字段，否则应用升级会失败。
 *
 * 回滚策略：不提供 down()，避免影响其他应用的配置项。
 * 如需回滚：ALTER TABLE config_items MODIFY COLUMN code VARCHAR(50) NOT NULL;
 */
return new class extends Migration
{
    public function up(): void
    {
        // 检查当前字段长度，仅在长度不足 150 时扩展
        $column = DB::selectOne("SHOW COLUMNS FROM `config_items` WHERE Field = 'code'");
        if (!$column) {
            return;
        }

        // 解析 varchar(N) 中的 N
        $currentLength = 50;
        if (preg_match('/varchar\((\d+)\)/', $column->Type, $matches)) {
            $currentLength = (int) $matches[1];
        }

        if ($currentLength < 150) {
            DB::statement("ALTER TABLE `config_items` MODIFY COLUMN `code` VARCHAR(150) NOT NULL");
        }
    }

    public function down(): void
    {
        // 不回滚系统表变更，避免影响其他应用
        // 如需回滚请手动执行：ALTER TABLE config_items MODIFY COLUMN code VARCHAR(50) NOT NULL;
    }
};
