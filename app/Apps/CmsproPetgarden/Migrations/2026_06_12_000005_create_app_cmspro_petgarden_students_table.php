<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_petgarden_students')) {
            return;
        }

        Schema::create('app_cmspro_petgarden_students', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('user_id')->unique()->comment('用户ID，关联users表');
            $table->unsignedBigInteger('class_id')->comment('班级ID，关联app_cmspro_petgarden_classes表');
            $table->string('name', 50)->comment('学生姓名');
            $table->string('student_no', 30)->nullable()->comment('学号');
            $table->unsignedTinyInteger('gender')->nullable()->comment('性别：0-未知 1-男 2-女');
            $table->date('birthday')->nullable()->comment('出生日期');
            $table->integer('medals')->default(0)->comment('勋章数量');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('class_id', 'idx_class_id');
        });

        DB::statement("ALTER TABLE `app_cmspro_petgarden_students` COMMENT '学生表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_petgarden_students');
    }
};
