<?php

/**
 * Flow 应用升级脚本（v1.2.0 → v1.3.0）
 *
 * 新增：
 * - app_cmspro_flow_feedbacks 表（执行反馈评分）
 * - 3 个行业版 Agent 模板（论坛运营 / 电商监控 / 智能客服）
 *
 * 在 CmsPro 后台应用管理 → 版本管理 → 升级中执行。
 * 或在代码目录执行：php -r "require 'upgrade_v1.3.0.php';"
 */

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$now = now()->format('Y-m-d H:i:s');

echo "=== Flow v1.3.0 升级脚本 ===\n\n";

// 1. app_cmspro_flow_feedbacks（执行反馈评分）
if (!Schema::hasTable('app_cmspro_flow_feedbacks')) {
    Schema::create('app_cmspro_flow_feedbacks', function (\Illuminate\Database\Schema\Blueprint $table) {
        $table->bigIncrements('id');
        $table->unsignedBigInteger('user_id')->default(0);
        $table->unsignedBigInteger('flow_id')->default(0);
        $table->unsignedBigInteger('template_id')->default(0);
        $table->tinyInteger('rating')->default(0);
        $table->string('comment', 500)->nullable();
        $table->timestamp('create_time')->nullable();
        $table->timestamp('update_time')->nullable();
        $table->unique(['flow_id', 'user_id'], 'uk_flow_user');
        $table->index('template_id');
        $table->index('rating');
    });
    DB::statement("ALTER TABLE `app_cmspro_flow_feedbacks` COMMENT '工作流-执行反馈评分'");
    echo "[OK] 创建 app_cmspro_flow_feedbacks 表\n";
} else {
    echo "[SKIP] app_cmspro_flow_feedbacks 表已存在\n";
}

// 2. 预置行业版 Agent 模板（按 alias 幂等）
$templateTable = 'app_cmspro_flow_templates';
if (Schema::hasTable($templateTable)) {
    $industryFactory = require __DIR__ . '/Config/industry_templates.php';
    $industryTemplates = is_callable($industryFactory) ? $industryFactory($now) : [];

    $inserted = 0;
    foreach ($industryTemplates as $tpl) {
        $exists = DB::table($templateTable)->where('alias', $tpl['alias'])->exists();
        if (!$exists) {
            DB::table($templateTable)->insert($tpl);
            $inserted++;
            echo "[OK] 预置行业模板：{$tpl['name']}（{$tpl['alias']}）\n";
        } else {
            echo "[SKIP] 行业模板已存在：{$tpl['alias']}\n";
        }
    }
    echo "[INFO] 本次新增行业模板 {$inserted} 个\n";
}

echo "\n=== 升级完成 ===\n";
