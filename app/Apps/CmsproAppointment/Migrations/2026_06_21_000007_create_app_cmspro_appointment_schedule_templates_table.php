<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_appointment_schedule_templates')) {
            return;
        }

        Schema::create('app_cmspro_appointment_schedule_templates', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('institution_id')->comment('所属机构ID');
            $table->string('name', 50)->comment('模板名称');
            $table->json('config')->comment('模板配置');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('institution_id', 'idx_institution_id');
        });

        DB::statement("ALTER TABLE `app_cmspro_appointment_schedule_templates` COMMENT '预约挂号-排班模板表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_appointment_schedule_templates');
    }
};
