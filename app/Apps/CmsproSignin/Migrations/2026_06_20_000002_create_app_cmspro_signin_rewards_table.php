<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_signin_rewards')) {
            return;
        }

        Schema::create('app_cmspro_signin_rewards', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedInteger('day')->comment('连续天数（1=第1天，7=第7天）');
            $table->unsignedInteger('points')->default(0)->comment('奖励积分');
            $table->unsignedBigInteger('points_type_id')->default(0)->comment('积分类型ID（0=使用默认类型）');
            $table->unsignedInteger('sort')->default(0)->comment('排序');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique('day', 'uk_day');
        });

        DB::statement("ALTER TABLE `app_cmspro_signin_rewards` COMMENT '签到奖励配置表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_signin_rewards');
    }
};
