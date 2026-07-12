<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_petgarden_pet_levels')) {
            return;
        }

        Schema::create('app_cmspro_petgarden_pet_levels', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->integer('level')->unique()->comment('等级');
            $table->integer('min_exp')->comment('最低经验值');
            $table->integer('max_exp')->comment('最高经验值');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');
        });

        DB::statement("ALTER TABLE `app_cmspro_petgarden_pet_levels` COMMENT '宠物等级配置表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_petgarden_pet_levels');
    }
};
