<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('app_appstore_apps')) {
            return;
        }

        // price 字段从 varchar 改为 decimal
        if (Schema::hasColumn('app_appstore_apps', 'price')) {
            $col = DB::selectOne("SHOW COLUMNS FROM `app_appstore_apps` WHERE Field = 'price'");
            if ($col && !str_contains($col->Type, 'decimal')) {
                DB::statement("ALTER TABLE `app_appstore_apps` MODIFY COLUMN `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT '价格（0表示免费）'");
            }
        }

        // 新增 platform_rate 字段
        if (!Schema::hasColumn('app_appstore_apps', 'platform_rate')) {
            Schema::table('app_appstore_apps', function (Blueprint $table) {
                $table->decimal('platform_rate', 5, 2)->nullable()->after('price')->comment('平台分成比例（%），NULL使用全局默认');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('app_appstore_apps')) {
            return;
        }

        if (Schema::hasColumn('app_appstore_apps', 'platform_rate')) {
            Schema::table('app_appstore_apps', function (Blueprint $table) {
                $table->dropColumn('platform_rate');
            });
        }

        if (Schema::hasColumn('app_appstore_apps', 'price')) {
            $col = DB::selectOne("SHOW COLUMNS FROM `app_appstore_apps` WHERE Field = 'price'");
            if ($col && str_contains($col->Type, 'decimal')) {
                DB::statement("ALTER TABLE `app_appstore_apps` MODIFY COLUMN `price` VARCHAR(50) NOT NULL DEFAULT 'free' COMMENT '价格'");
            }
        }
    }
};
