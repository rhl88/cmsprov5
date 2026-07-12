<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_signin_treasures')) {
            return;
        }

        Schema::create('app_cmspro_signin_treasures', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('name', 100)->comment('宝箱名称，如 铜宝箱、金宝箱');
            $table->unsignedInteger('min_points')->default(0)->comment('最小积分');
            $table->unsignedInteger('max_points')->default(0)->comment('最大积分');
            $table->decimal('probability', 5, 2)->default(0)->comment('触发概率百分比（0.00-100.00）');
            $table->unsignedBigInteger('points_type_id')->default(0)->comment('积分类型ID（0=使用默认类型）');
            $table->unsignedInteger('sort')->default(0)->comment('排序');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');
        });

        DB::statement("ALTER TABLE `app_cmspro_signin_treasures` COMMENT '签到宝箱奖励配置表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_signin_treasures');
    }
};
