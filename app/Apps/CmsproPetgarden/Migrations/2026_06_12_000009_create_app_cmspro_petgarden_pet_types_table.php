<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_petgarden_pet_types')) {
            return;
        }

        Schema::create('app_cmspro_petgarden_pet_types', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('name', 50)->comment('宠物类型名称');
            $table->string('default_image', 500)->nullable()->comment('默认图片');
            $table->integer('default_level')->default(1)->comment('默认等级');
            $table->integer('default_experience')->default(0)->comment('默认经验值');
            $table->integer('default_hunger')->default(100)->comment('默认饥饿度');
            $table->integer('default_happiness')->default(100)->comment('默认心情值');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');
        });

        DB::statement("ALTER TABLE `app_cmspro_petgarden_pet_types` COMMENT '宠物类型表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_petgarden_pet_types');
    }
};
