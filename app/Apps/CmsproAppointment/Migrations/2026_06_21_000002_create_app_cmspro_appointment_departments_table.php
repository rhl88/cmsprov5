<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_appointment_departments')) {
            return;
        }

        Schema::create('app_cmspro_appointment_departments', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('institution_id')->comment('所属机构ID');
            $table->string('name', 50)->comment('科室名称');
            $table->unsignedBigInteger('parent_id')->default(0)->comment('上级科室ID');
            $table->string('icon', 255)->nullable()->comment('科室图标');
            $table->text('introduction')->nullable()->comment('科室简介');
            $table->unsignedTinyInteger('consultation_fee_enabled')->default(0)->comment('是否启用科室诊金：0-否 1-是');
            $table->decimal('consultation_fee_default', 10, 2)->default(0)->comment('默认诊金');
            $table->json('consultation_fee_config')->nullable()->comment('时段诊金配置');
            $table->integer('sort')->default(0)->comment('排序值');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('institution_id', 'idx_institution_id');
            $table->index('parent_id', 'idx_parent_id');
            $table->index('status', 'idx_status');
        });

        DB::statement("ALTER TABLE `app_cmspro_appointment_departments` COMMENT '预约挂号-科室表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_appointment_departments');
    }
};
