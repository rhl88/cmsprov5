<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_appointment_doctor_departments')) {
            return;
        }

        Schema::create('app_cmspro_appointment_doctor_departments', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('doctor_id')->comment('医生ID');
            $table->unsignedBigInteger('department_id')->comment('科室ID');
            $table->unsignedTinyInteger('is_primary')->default(0)->comment('是否主科室：0-否 1-是');
            $table->decimal('consultation_fee', 10, 2)->default(0)->comment('医生在该科室的诊金');
            $table->json('consultation_days')->nullable()->comment('出诊日配置');
            $table->json('consultation_hours')->nullable()->comment('出诊时段配置');
            $table->integer('sort')->default(0)->comment('排序值');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('doctor_id', 'idx_doctor_id');
            $table->index('department_id', 'idx_department_id');
            $table->unique(['doctor_id', 'department_id'], 'unique_doctor_department');
        });

        DB::statement("ALTER TABLE `app_cmspro_appointment_doctor_departments` COMMENT '预约挂号-医生科室关联表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_appointment_doctor_departments');
    }
};
