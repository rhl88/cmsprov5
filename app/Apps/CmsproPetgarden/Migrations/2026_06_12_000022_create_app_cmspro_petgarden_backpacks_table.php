<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_petgarden_backpacks')) {
            return;
        }

        Schema::create('app_cmspro_petgarden_backpacks', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->bigInteger('student_id')->comment('学生ID');
            $table->bigInteger('item_id')->comment('商品ID');
            $table->integer('quantity')->default(1)->comment('数量');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique(['student_id', 'item_id'], 'uk_student_item');
        });

        DB::statement("ALTER TABLE `app_cmspro_petgarden_backpacks` COMMENT '背包表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_petgarden_backpacks');
    }
};
