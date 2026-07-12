<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_petgarden_teachers')) {
            return;
        }

        Schema::create('app_cmspro_petgarden_teachers', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('user_id')->unique()->comment('用户ID，关联users表');
            $table->string('name', 50)->comment('老师姓名');
            $table->string('phone', 20)->nullable()->comment('联系电话');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');
        });

        DB::statement("ALTER TABLE `app_cmspro_petgarden_teachers` COMMENT '老师表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_petgarden_teachers');
    }
};
