<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_petgarden_activation_codes')) {
            return;
        }

        Schema::create('app_cmspro_petgarden_activation_codes', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('code', 30)->unique()->comment('激活码');
            $table->string('type', 20)->comment('类型：student/parent/teacher');
            $table->string('status', 20)->default('unused')->comment('状态：unused/used/expired');
            $table->unsignedBigInteger('user_id')->nullable()->comment('使用者ID');
            $table->timestamp('expire_time')->nullable()->comment('过期时间');
            $table->unsignedBigInteger('generated_by')->nullable()->comment('生成者ID');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');
        });

        DB::statement("ALTER TABLE `app_cmspro_petgarden_activation_codes` COMMENT '激活码表'");

        Schema::table('app_cmspro_petgarden_activation_codes', function (Blueprint $table) {
            $table->index(['type', 'status'], 'idx_type_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_petgarden_activation_codes');
    }
};
