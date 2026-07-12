<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_petgarden_shop_records')) {
            return;
        }

        Schema::create('app_cmspro_petgarden_shop_records', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->bigInteger('student_id')->comment('学生ID');
            $table->bigInteger('item_id')->comment('商品ID');
            $table->integer('quantity')->comment('购买数量');
            $table->integer('total_price')->comment('总花费积分');
            $table->timestamp('create_time')->nullable()->comment('创建时间');

            $table->index('student_id', 'idx_student_id');
            $table->index('item_id', 'idx_item_id');
        });

        DB::statement("ALTER TABLE `app_cmspro_petgarden_shop_records` COMMENT '购买记录表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_petgarden_shop_records');
    }
};
