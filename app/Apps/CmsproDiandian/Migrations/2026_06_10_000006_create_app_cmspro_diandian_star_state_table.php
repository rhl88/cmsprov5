<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_diandian_star_state')) {
            return;
        }

        Schema::create('app_cmspro_diandian_star_state', function (Blueprint $table) {
            $table->unsignedBigInteger('id', true)->comment('主键ID');
            $table->unsignedBigInteger('user_id')->unique('user_id')->comment('关联用户ID');
            $table->text('star_data')->nullable()->comment('星星位置数据（JSON）');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->foreign('user_id')->references('id')->on('app_cmspro_diandian_users')->onDelete('cascade');
        });

        DB::statement("ALTER TABLE `app_cmspro_diandian_star_state` COMMENT '点点星球-星星状态表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_diandian_star_state');
    }
};
