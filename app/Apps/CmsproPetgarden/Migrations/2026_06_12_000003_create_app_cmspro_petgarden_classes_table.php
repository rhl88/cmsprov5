<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_petgarden_classes')) {
            return;
        }

        Schema::create('app_cmspro_petgarden_classes', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('name', 50)->comment('班级名称');
            $table->unsignedBigInteger('grade_id')->comment('年级ID，关联app_cmspro_petgarden_grades表');
            $table->unsignedBigInteger('teacher_id')->comment('老师ID，关联app_cmspro_petgarden_teachers表');
            $table->string('slogan', 200)->nullable()->comment('班级口号');
            $table->text('description')->nullable()->comment('班级描述');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('grade_id', 'idx_grade_id');
            $table->index('teacher_id', 'idx_teacher_id');
        });

        DB::statement("ALTER TABLE `app_cmspro_petgarden_classes` COMMENT '班级表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_petgarden_classes');
    }
};
