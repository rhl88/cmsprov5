<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_signin_records')) {
            return;
        }

        Schema::create('app_cmspro_signin_records', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('user_id')->comment('用户ID');
            $table->date('sign_date')->comment('签到日期');
            $table->unsignedInteger('continuous_days')->default(1)->comment('当次签到时的连续天数');
            $table->unsignedInteger('reward_points')->default(0)->comment('签到获得积分');
            $table->unsignedTinyInteger('treasure_triggered')->default(0)->comment('是否触发宝箱：0-否 1-是');
            $table->unsignedInteger('treasure_points')->default(0)->comment('宝箱积分（0=未触发）');
            $table->string('source', 50)->default('cmspro.signin')->comment('来源标识');
            $table->string('ip', 45)->nullable()->comment('签到IP');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-无效 1-有效');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique(['user_id', 'sign_date'], 'uk_user_date');
            $table->index('sign_date', 'idx_sign_date');
        });

        DB::statement("ALTER TABLE `app_cmspro_signin_records` COMMENT '签到记录表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_signin_records');
    }
};
