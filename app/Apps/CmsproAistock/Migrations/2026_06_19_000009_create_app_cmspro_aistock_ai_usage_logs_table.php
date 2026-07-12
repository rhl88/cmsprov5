<?php

namespace App\Apps\CmsproAistock\Migrations;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    protected string $tableName = 'app_cmspro_aistock_ai_usage_logs';

    public function up(): void
    {
        DB::statement("
            CREATE TABLE IF NOT EXISTS `{$this->tableName}` (
                `id` bigint unsigned NOT NULL AUTO_INCREMENT,
                `model` varchar(100) NOT NULL DEFAULT '' COMMENT 'AI模型名称',
                `success` tinyint unsigned NOT NULL DEFAULT 0 COMMENT '是否成功：0否1是',
                `status_code` int unsigned NOT NULL DEFAULT 0 COMMENT 'HTTP状态码',
                `prompt_tokens` int unsigned NOT NULL DEFAULT 0 COMMENT '输入Token数',
                `completion_tokens` int unsigned NOT NULL DEFAULT 0 COMMENT '输出Token数',
                `total_tokens` int unsigned NOT NULL DEFAULT 0 COMMENT '总Token数',
                `error` varchar(500) DEFAULT NULL COMMENT '错误信息',
                `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
                PRIMARY KEY (`id`),
                KEY `idx_create_time` (`create_time`),
                KEY `idx_model` (`model`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='AI使用日志表'
        ");
    }

    public function down(): void
    {
        DB::statement("DROP TABLE IF EXISTS `{$this->tableName}`");
    }
};
