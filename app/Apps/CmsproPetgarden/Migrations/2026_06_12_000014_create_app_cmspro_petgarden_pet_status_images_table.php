<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_petgarden_pet_status_images')) {
            return;
        }

        Schema::create('app_cmspro_petgarden_pet_status_images', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->bigInteger('pet_type_id')->comment('宠物类型ID');
            $table->string('status', 30)->comment('状态标识');
            $table->integer('level')->comment('等级');
            $table->string('image_url', 500)->comment('图片地址');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('pet_type_id', 'idx_pet_type_id');
        });

        DB::statement("ALTER TABLE `app_cmspro_petgarden_pet_status_images` COMMENT '宠物状态图片表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_petgarden_pet_status_images');
    }
};
