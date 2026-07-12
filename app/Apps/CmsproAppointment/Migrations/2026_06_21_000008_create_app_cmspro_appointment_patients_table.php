<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_appointment_patients')) {
            return;
        }

        Schema::create('app_cmspro_appointment_patients', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('user_id')->comment('关联系统用户ID');
            $table->string('name', 50)->comment('患者姓名');
            $table->unsignedTinyInteger('gender')->default(0)->comment('性别：0-未知 1-男 2-女');
            $table->integer('age')->nullable()->comment('年龄');
            $table->date('birthday')->nullable()->comment('出生日期');
            $table->string('phone', 20)->nullable()->comment('手机号');
            $table->string('id_card', 18)->nullable()->comment('身份证号');
            $table->string('address', 255)->nullable()->comment('住址');
            $table->string('medical_card_no', 50)->nullable()->comment('就诊卡号');
            $table->unsignedTinyInteger('is_default')->default(0)->comment('是否默认就诊人：0-否 1-是');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('user_id', 'idx_user_id');
            $table->unique('phone', 'unique_phone');
            $table->unique('id_card', 'unique_id_card');
        });

        DB::statement("ALTER TABLE `app_cmspro_appointment_patients` COMMENT '预约挂号-患者表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_appointment_patients');
    }
};
