<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_points_accounts')) {
            return;
        }

        Schema::create('app_points_accounts', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('user_id')->unique()->comment('用户ID，关联users表');
            $table->bigInteger('score_default')->default(0)->comment('默认积分余额');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('user_id', 'idx_user_id');
        });

        DB::statement("ALTER TABLE `app_points_accounts` COMMENT '用户积分账户表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_points_accounts');
    }
};
