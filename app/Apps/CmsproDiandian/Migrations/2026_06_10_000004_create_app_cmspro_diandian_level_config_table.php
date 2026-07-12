<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_diandian_level_config')) {
            return;
        }

        Schema::create('app_cmspro_diandian_level_config', function (Blueprint $table) {
            $table->unsignedBigInteger('id', true)->comment('主键ID');
            $table->integer('level_id')->unique('level_id')->comment('等级ID');
            $table->string('name', 50)->comment('等级名称');
            $table->string('icon', 50)->nullable()->comment('图标标识');
            $table->float('scale')->comment('缩放比例');
            $table->integer('score')->comment('所需分数');
            $table->integer('output')->comment('产出值');
            $table->float('jump_prob')->default(0)->comment('跳级概率');
            $table->string('color', 20)->nullable()->comment('等级颜色');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('level_id', 'idx_level_id');
        });

        DB::statement("ALTER TABLE `app_cmspro_diandian_level_config` COMMENT '点点星球-等级配置表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_diandian_level_config');
    }
};
