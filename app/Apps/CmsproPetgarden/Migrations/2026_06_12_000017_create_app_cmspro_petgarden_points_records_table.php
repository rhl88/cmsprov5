<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_petgarden_points_records')) {
            return;
        }

        Schema::create('app_cmspro_petgarden_points_records', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->bigInteger('student_id')->comment('学生ID');
            $table->string('type', 20)->comment('类型：add-增加 reduce-扣除');
            $table->integer('points')->comment('积分变动值（正数）');
            $table->string('reason', 200)->comment('变动原因');
            $table->bigInteger('operator_id')->nullable()->comment('操作人ID');
            $table->string('source', 20)->comment('来源：school-学校 family-家庭');
            $table->timestamp('create_time')->nullable()->comment('创建时间');

            $table->index('student_id', 'idx_student_id');
            $table->index('source', 'idx_source');
        });

        DB::statement("ALTER TABLE `app_cmspro_petgarden_points_records` COMMENT '积分记录表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_petgarden_points_records');
    }
};
