<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_petgarden_task_assignments')) {
            return;
        }

        Schema::create('app_cmspro_petgarden_task_assignments', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('task_id')->comment('任务ID');
            $table->unsignedBigInteger('student_id')->comment('学生ID');
            $table->string('status', 20)->default('assigned')->comment('状态：assigned/in_progress/completed');
            $table->string('time_slot', 50)->nullable()->comment('时段');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('task_id', 'idx_task_id');
            $table->index('student_id', 'idx_student_id');
        });

        DB::statement("ALTER TABLE `app_cmspro_petgarden_task_assignments` COMMENT '任务分配表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_petgarden_task_assignments');
    }
};
