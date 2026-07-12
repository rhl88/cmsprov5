<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_appointment_doctors')) {
            return;
        }

        Schema::create('app_cmspro_appointment_doctors', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('institution_id')->comment('所属机构ID');
            $table->string('name', 50)->comment('医生姓名');
            $table->string('code', 50)->nullable()->comment('医生编号');
            $table->string('avatar', 255)->nullable()->comment('头像');
            $table->unsignedTinyInteger('gender')->default(0)->comment('性别：0-未知 1-男 2-女');
            $table->string('title', 50)->nullable()->comment('职称');
            $table->unsignedTinyInteger('is_expert')->default(0)->comment('是否名医/专家：0-否 1-是');
            $table->string('specialty', 500)->nullable()->comment('擅长领域');
            $table->text('introduction')->nullable()->comment('个人简介');
            $table->unsignedTinyInteger('is_suspended')->default(0)->comment('是否停诊：0-否 1-是');
            $table->string('suspend_reason', 255)->nullable()->comment('停诊原因');
            $table->date('suspend_start_date')->nullable()->comment('停诊开始日期');
            $table->date('suspend_end_date')->nullable()->comment('停诊结束日期');
            $table->unsignedTinyInteger('is_featured')->default(0)->comment('是否推荐：0-否 1-是');
            $table->integer('sort')->default(0)->comment('排序值');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('institution_id', 'idx_institution_id');
            $table->index('is_expert', 'idx_is_expert');
            $table->index('is_featured', 'idx_is_featured');
            $table->index('status', 'idx_status');
        });

        DB::statement("ALTER TABLE `app_cmspro_appointment_doctors` COMMENT '预约挂号-医生表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_appointment_doctors');
    }
};
