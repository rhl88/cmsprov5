<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_appointment_holds')) {
            return;
        }

        Schema::create('app_cmspro_appointment_holds', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('doctor_id')->comment('医生ID');
            $table->unsignedBigInteger('department_id')->comment('科室ID');
            $table->date('appointment_date')->comment('预约日期');
            $table->string('time_slot_start', 5)->comment('时段开始');
            $table->string('time_slot_end', 5)->comment('时段结束');
            $table->string('hold_token', 36)->comment('预占令牌');
            $table->unsignedBigInteger('user_id')->comment('预占用户ID');
            $table->timestamp('expire_time')->comment('过期时间');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-已释放 1-预占中 2-已使用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('hold_token', 'idx_hold_token');
            $table->index(['doctor_id', 'appointment_date'], 'idx_doctor_date');
            $table->index('expire_time', 'idx_expire_time');
        });

        DB::statement("ALTER TABLE `app_cmspro_appointment_holds` COMMENT '预约挂号-号源预占表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_appointment_holds');
    }
};
