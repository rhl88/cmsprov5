<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 添加 user_id 字段，支持前台用户购买
        if (!Schema::hasColumn('app_appstore_purchases', 'user_id')) {
            Schema::table('app_appstore_purchases', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->nullable()->comment('前台用户ID')->after('admin_id');
            });

            // 添加索引
            Schema::table('app_appstore_purchases', function (Blueprint $table) {
                $table->index('user_id', 'idx_user_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('app_appstore_purchases', 'user_id')) {
            Schema::table('app_appstore_purchases', function (Blueprint $table) {
                $table->dropIndex('idx_user_id');
                $table->dropColumn('user_id');
            });
        }
    }
};
