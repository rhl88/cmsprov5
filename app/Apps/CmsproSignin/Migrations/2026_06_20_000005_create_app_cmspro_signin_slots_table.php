<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_signin_slots')) {
            return;
        }

        Schema::create('app_cmspro_signin_slots', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('symbol', 50)->comment('图案标识，如 cherry、lemon');
            $table->string('name', 100)->comment('图案名称，如 樱桃、柠檬');
            $table->string('icon', 50)->default('')->comment('图标标识，前端渲染用');
            $table->unsignedInteger('three_match_min')->default(0)->comment('三连最小积分');
            $table->unsignedInteger('three_match_max')->default(0)->comment('三连最大积分');
            $table->unsignedInteger('two_match_points')->default(0)->comment('两连固定积分');
            $table->unsignedInteger('weight')->default(0)->comment('出现权重');
            $table->unsignedBigInteger('points_type_id')->default(0)->comment('积分类型ID（0=使用默认类型）');
            $table->unsignedInteger('sort')->default(0)->comment('排序');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique('symbol', 'uk_symbol');
        });

        DB::statement("ALTER TABLE `app_cmspro_signin_slots` COMMENT '签到老虎机图案配置表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_signin_slots');
    }
};
