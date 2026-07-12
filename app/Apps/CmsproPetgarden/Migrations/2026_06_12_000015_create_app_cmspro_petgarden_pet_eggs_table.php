<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_petgarden_pet_eggs')) {
            return;
        }

        Schema::create('app_cmspro_petgarden_pet_eggs', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->bigInteger('student_id')->comment('学生ID');
            $table->bigInteger('pet_type_id')->comment('宠物类型ID');
            $table->string('status', 20)->default('unhatched')->comment('状态：unhatched-未孵化 hatched-已孵化');
            $table->integer('tap_count')->default(0)->comment('点击次数');
            $table->unsignedTinyInteger('selected')->default(0)->comment('是否选中：0-否 1-是');
            $table->bigInteger('hatched_pet_id')->nullable()->comment('孵化后的宠物ID');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('student_id', 'idx_student_id');
        });

        DB::statement("ALTER TABLE `app_cmspro_petgarden_pet_eggs` COMMENT '宠物蛋表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_petgarden_pet_eggs');
    }
};
