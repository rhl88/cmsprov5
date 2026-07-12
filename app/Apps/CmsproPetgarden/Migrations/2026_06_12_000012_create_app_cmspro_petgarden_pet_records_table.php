<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_petgarden_pet_records')) {
            return;
        }

        Schema::create('app_cmspro_petgarden_pet_records', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->bigInteger('pet_id')->comment('宠物ID');
            $table->string('type', 30)->comment('记录类型');
            $table->text('content')->comment('记录内容');
            $table->timestamp('create_time')->nullable()->comment('创建时间');

            $table->index('pet_id', 'idx_pet_id');
        });

        DB::statement("ALTER TABLE `app_cmspro_petgarden_pet_records` COMMENT '宠物成长记录表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_petgarden_pet_records');
    }
};
