<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 后台菜单 open_type 字段列注释更新
 *
 * open_type 取值集合新增 _component（路由模式），同步更新列注释。
 * 仅更新注释，不改变列类型/默认值，MODIFY 语句天然幂等（重复执行结果一致）。
 *
 * 说明：2026_09_28_000001 建列时注释为三值版本（_iframe/_blank/_layer），
 * 本迁移将已存在环境的列注释升级为四值版本；全新环境由
 * 2026_09_28_000001（或 install.sql）直接以新注释建列，本迁移执行后结果一致。
 */
return new class extends Migration
{
    public function up(): void
    {
        // 列注释为 MySQL 特性，SQLite（测试环境）无此概念，跳过
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        if (Schema::hasColumn('admin_menus', 'open_type')) {
            DB::statement("ALTER TABLE `admin_menus` MODIFY COLUMN `open_type` VARCHAR(20) NOT NULL DEFAULT '_iframe' "
                ."COMMENT '打开方式：_iframe-嵌套网页 _component-路由模式 _blank-新建窗口 _layer-弹窗网页'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        if (Schema::hasColumn('admin_menus', 'open_type')) {
            DB::statement("ALTER TABLE `admin_menus` MODIFY COLUMN `open_type` VARCHAR(20) NOT NULL DEFAULT '_iframe' "
                ."COMMENT '打开方式：_iframe-嵌套网页 _blank-新建窗口 _layer-弹窗网页'");
        }
    }
};
