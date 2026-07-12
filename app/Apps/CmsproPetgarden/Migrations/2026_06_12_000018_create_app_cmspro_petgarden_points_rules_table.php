<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_petgarden_points_rules')) {
            return;
        }

        Schema::create('app_cmspro_petgarden_points_rules', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('name', 50)->comment('规则名称');
            $table->string('type', 20)->comment('类型：add-增加 reduce-扣除');
            $table->integer('points')->comment('积分值');
            $table->integer('experience')->default(0)->comment('同步经验值');
            $table->integer('happiness')->default(0)->comment('同步心情值');
            $table->string('description', 200)->nullable()->comment('规则描述');
            $table->string('scope', 20)->comment('适用范围：school-学校 family-家庭');
            $table->bigInteger('creator_id')->nullable()->comment('创建人ID');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('scope', 'idx_scope');
        });

        DB::statement("ALTER TABLE `app_cmspro_petgarden_points_rules` COMMENT '积分规则表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_petgarden_points_rules');
    }
};
