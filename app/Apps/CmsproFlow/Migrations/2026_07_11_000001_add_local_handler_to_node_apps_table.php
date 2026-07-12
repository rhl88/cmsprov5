<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 给 app_cmspro_flow_node_apps 增加 local_handler 字段
 *
 * local_handler 存储该节点在桌面端执行时对应的 Go 任务类型（如 browser.screenshot、file.read）。
 * 仅当 handler 包含 windows/linux 时有意义；online-only 节点该字段为空。
 * 直接对应 CmsproLocalservice Go 服务已注册的任务类型，PHP 端不再二次封装。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_cmspro_flow_node_apps', function (Blueprint $table) {
            $table->string('local_handler', 100)->default('')->after('handler')
                ->comment('桌面端 Go 任务类型（如 browser.screenshot），对应 CmsproLocalservice 已注册任务');
        });
    }

    public function down(): void
    {
        Schema::table('app_cmspro_flow_node_apps', function (Blueprint $table) {
            $table->dropColumn('local_handler');
        });
    }
};
