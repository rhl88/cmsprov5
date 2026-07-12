<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 节点应用表新增 icon 字段
 *
 * 存储节点图标完整 class（如 "fa fa-globe"），用于列表展示与设计器渲染。
 * 为现有内置节点按 alias 预设默认图标，保持与设计器 getAppIcon 映射一致。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('app_cmspro_flow_node_apps')) {
            return;
        }

        Schema::table('app_cmspro_flow_node_apps', function (Blueprint $table) {
            if (!Schema::hasColumn('app_cmspro_flow_node_apps', 'icon')) {
                $table->string('icon', 100)->default('fa fa-cube')->after('alias')->comment('节点图标完整class，如 fa fa-globe');
            }
        });

        // 为现有内置节点按 alias 预设默认图标
        $defaultIcons = [
            'flow_start' => 'fa fa-play',
            'flow_end' => 'fa fa-stop',
            'flow_relay' => 'fa fa-exchange',
            'http' => 'fa fa-globe',
            'database' => 'fa fa-database',
            'api_interface' => 'fa fa-plug',
            'app_call' => 'fa fa-cubes',
            'code' => 'fa fa-code',
            'timer' => 'fa fa-clock-o',
            'file' => 'fa fa-file',
            'variable' => 'fa fa-superscript',
            'flow_condition' => 'fa fa-random',
            'ai_model' => 'fa fa-magic',
        ];

        foreach ($defaultIcons as $alias => $icon) {
            DB::table('app_cmspro_flow_node_apps')
                ->where('alias', $alias)
                ->update(['icon' => $icon]);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('app_cmspro_flow_node_apps')) {
            return;
        }

        Schema::table('app_cmspro_flow_node_apps', function (Blueprint $table) {
            if (Schema::hasColumn('app_cmspro_flow_node_apps', 'icon')) {
                $table->dropColumn('icon');
            }
        });
    }
};
