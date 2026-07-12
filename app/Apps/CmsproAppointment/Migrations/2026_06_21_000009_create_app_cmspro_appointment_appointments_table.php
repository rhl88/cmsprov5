<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_appointment_appointments')) {
            return;
        }

        Schema::create('app_cmspro_appointment_appointments', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('order_no', 32)->comment('预约单号');
            $table->unsignedBigInteger('patient_id')->comment('患者ID');
            $table->unsignedBigInteger('user_id')->comment('下单用户ID');
            $table->unsignedBigInteger('institution_id')->comment('机构ID');
            $table->unsignedBigInteger('doctor_id')->comment('医生ID');
            $table->unsignedBigInteger('department_id')->comment('科室ID');
            $table->date('appointment_date')->comment('预约日期');
            $table->string('time_slot_start', 5)->comment('时段开始');
            $table->string('time_slot_end', 5)->comment('时段结束');
            $table->decimal('consultation_fee', 10, 2)->default(0)->comment('诊金');
            $table->string('fee_source', 20)->comment('诊金来源');
            $table->string('channel', 30)->default('h5')->comment('预约渠道');
            $table->unsignedTinyInteger('source')->default(1)->comment('来源：1-平台预约 2-后台录入');
            $table->string('consult_content', 500)->nullable()->comment('咨询内容');
            $table->string('remark', 500)->nullable()->comment('备注');
            $table->unsignedTinyInteger('status')->default(0)->comment('状态：0-待确认 1-已确认 2-已到诊 3-就诊中 4-已完成 5-已过期 6-爽约 7-已取消');
            $table->unsignedTinyInteger('pay_status')->default(0)->comment('支付状态：0-无需支付 1-待支付 2-已支付 3-已退款');
            $table->string('pay_order_no', 64)->nullable()->comment('支付订单号');
            $table->timestamp('paid_at')->nullable()->comment('支付时间');
            $table->timestamp('confirmed_at')->nullable()->comment('确认时间');
            $table->timestamp('cancelled_at')->nullable()->comment('取消时间');
            $table->string('cancel_reason', 255)->nullable()->comment('取消原因');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('order_no', 'idx_order_no');
            $table->index('patient_id', 'idx_patient_id');
            $table->index('user_id', 'idx_user_id');
            $table->index('institution_id', 'idx_institution_id');
            $table->index('doctor_id', 'idx_doctor_id');
            $table->index('department_id', 'idx_department_id');
            $table->index('appointment_date', 'idx_appointment_date');
            $table->index('status', 'idx_status');
            $table->index('pay_status', 'idx_pay_status');
        });

        DB::statement("ALTER TABLE `app_cmspro_appointment_appointments` COMMENT '预约挂号-预约订单表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_appointment_appointments');
    }
};
