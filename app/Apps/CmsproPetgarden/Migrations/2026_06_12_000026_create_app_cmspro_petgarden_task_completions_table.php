<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_petgarden_task_completions')) {
            return;
        }

        Schema::create('app_cmspro_petgarden_task_completions', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('task_id')->comment('任务ID');
            $table->unsignedBigInteger('student_id')->comment('学生ID');
            $table->string('status', 20)->default('pending')->comment('状态：pending/approved/rejected');
            $table->timestamp('submission_time')->nullable()->comment('提交时间');
            $table->timestamp('review_time')->nullable()->comment('审核时间');
            $table->unsignedBigInteger('reviewer_id')->nullable()->comment('审核人ID');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('task_id', 'idx_task_id');
            $table->index('student_id', 'idx_student_id');
        });

        DB::statement("ALTER TABLE `app_cmspro_petgarden_task_completions` COMMENT '任务完成表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_petgarden_task_completions');
    }
};
