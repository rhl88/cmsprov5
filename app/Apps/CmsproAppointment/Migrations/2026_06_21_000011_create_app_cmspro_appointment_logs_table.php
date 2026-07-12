<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_appointment_logs')) {
            return;
        }

        Schema::create('app_cmspro_appointment_logs', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('appointment_id')->comment('预约ID');
            $table->string('action', 30)->comment('操作类型');
            $table->unsignedTinyInteger('old_status')->nullable()->comment('变更前状态');
            $table->unsignedTinyInteger('new_status')->nullable()->comment('变更后状态');
            $table->unsignedBigInteger('operator_id')->nullable()->comment('操作人ID');
            $table->string('operator_type', 20)->nullable()->comment('操作人类型');
            $table->string('remark', 500)->nullable()->comment('操作备注');
            $table->timestamp('create_time')->nullable()->comment('创建时间');

            $table->index('appointment_id', 'idx_appointment_id');
            $table->index('action', 'idx_action');
        });

        DB::statement("ALTER TABLE `app_cmspro_appointment_logs` COMMENT '预约挂号-操作日志表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_appointment_logs');
    }
};
