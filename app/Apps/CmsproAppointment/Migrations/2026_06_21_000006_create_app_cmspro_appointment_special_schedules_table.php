<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_appointment_special_schedules')) {
            return;
        }

        Schema::create('app_cmspro_appointment_special_schedules', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('doctor_id')->comment('医生ID');
            $table->unsignedBigInteger('department_id')->comment('科室ID');
            $table->date('schedule_date')->comment('排班日期');
            $table->json('time_slots')->nullable()->comment('时段配置');
            $table->unsignedTinyInteger('type')->comment('类型：1-加班 2-替班 3-临时调整');
            $table->string('remark', 255)->nullable()->comment('备注');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index(['doctor_id', 'schedule_date'], 'idx_doctor_date');
            $table->index('schedule_date', 'idx_schedule_date');
        });

        DB::statement("ALTER TABLE `app_cmspro_appointment_special_schedules` COMMENT '预约挂号-特殊排班表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_appointment_special_schedules');
    }
};
