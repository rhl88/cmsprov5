<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_diandian_game_state')) {
            return;
        }

        Schema::create('app_cmspro_diandian_game_state', function (Blueprint $table) {
            $table->unsignedBigInteger('id', true)->comment('主键ID');
            $table->unsignedBigInteger('user_id')->unique('user_id')->comment('关联用户ID');
            $table->integer('score')->default(0)->comment('游戏得分');
            $table->integer('star')->default(0)->comment('星尘数量');
            $table->integer('max_level')->default(1)->comment('最高星球等级');
            $table->integer('auto_speed')->default(1)->comment('自动产星速度');
            $table->unsignedTinyInteger('luck_time')->default(0)->comment('幸运时段标志');
            $table->unsignedTinyInteger('audio')->default(1)->comment('音效开关');
            $table->unsignedTinyInteger('vibrate')->default(1)->comment('震动开关');
            $table->timestamp('last_sync_time')->nullable()->comment('最后同步时间');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->foreign('user_id')->references('id')->on('app_cmspro_diandian_users')->onDelete('cascade');
        });

        DB::statement("ALTER TABLE `app_cmspro_diandian_game_state` COMMENT '点点星球-游戏状态表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_diandian_game_state');
    }
};
