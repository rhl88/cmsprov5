<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 后台菜单 open_type 字段结构迁移
 *
 * 为 admin_menus 表新增 open_type 字段，表示菜单的打开方式。
 * 参考 Pear Admin 菜单模式：
 * - _iframe：嵌套网页（默认，iframe 嵌入完整页面，即原有行为）
 * - _component：路由模式（AJAX 拉取 HTML 片段直接注入选项卡容器，与主框架共享上下文）
 * - _blank：新建窗口（浏览器新标签页打开）
 * - _layer：弹窗网页（layer 弹窗打开）
 *
 * 设计决策：
 * - VARCHAR(20)，足够容纳取值集合中最长的 _iframe/_component/_blank/_layer
 * - NOT NULL DEFAULT '_iframe'，历史数据默认保持现有嵌套网页行为
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('admin_menus', 'open_type')) {
            Schema::table('admin_menus', function (Blueprint $table) {
                // after('component') 仅 MySQL 生效，SQLite 自动忽略
                $table->string('open_type', 20)->notNull()->default('_iframe')->after('component')
                    ->comment('打开方式：_iframe-嵌套网页 _component-路由模式 _blank-新建窗口 _layer-弹窗网页');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('admin_menus', 'open_type')) {
            Schema::table('admin_menus', function (Blueprint $table) {
                $table->dropColumn('open_type');
            });
        }
    }
};
