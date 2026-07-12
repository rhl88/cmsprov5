<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_petgarden_pets')) {
            return;
        }

        Schema::create('app_cmspro_petgarden_pets', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->bigInteger('student_id')->comment('学生ID');
            $table->string('name', 50)->comment('宠物名称');
            $table->bigInteger('type_id')->comment('宠物类型ID');
            $table->string('image', 500)->nullable()->comment('宠物图片');
            $table->integer('level')->default(1)->comment('等级');
            $table->integer('experience')->default(0)->comment('经验值');
            $table->integer('hunger')->default(100)->comment('饥饿度');
            $table->integer('happiness')->default(100)->comment('心情值');
            $table->string('pet_source', 20)->comment('宠物来源');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('student_id', 'idx_student_id');
            $table->index('type_id', 'idx_type_id');
            $table->index('pet_source', 'idx_pet_source');
        });

        DB::statement("ALTER TABLE `app_cmspro_petgarden_pets` COMMENT '宠物表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_petgarden_pets');
    }
};
