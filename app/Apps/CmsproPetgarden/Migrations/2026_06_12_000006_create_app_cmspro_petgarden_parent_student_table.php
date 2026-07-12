<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_petgarden_parent_student')) {
            return;
        }

        Schema::create('app_cmspro_petgarden_parent_student', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('parent_id')->comment('家长ID，关联app_cmspro_petgarden_parents表');
            $table->unsignedBigInteger('student_id')->comment('学生ID，关联app_cmspro_petgarden_students表');
            $table->timestamp('create_time')->nullable()->comment('创建时间');

            $table->unique(['parent_id', 'student_id'], 'uk_parent_student');
        });

        DB::statement("ALTER TABLE `app_cmspro_petgarden_parent_student` COMMENT '家长学生关系表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_petgarden_parent_student');
    }
};
