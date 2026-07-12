<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_pointshop_order_items')) {
            return;
        }

        Schema::create('app_cmspro_pointshop_order_items', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('order_id')->comment('关联订单ID，关联app_cmspro_pointshop_orders表');
            $table->unsignedBigInteger('virtual_item_id')->nullable()->comment('关联虚拟内容ID，关联app_cmspro_pointshop_virtual_items表');
            $table->text('content')->comment('内容快照（购买时的内容副本）');
            $table->timestamp('create_time')->nullable()->comment('创建时间');

            $table->index('order_id', 'idx_order_id');
        });

        DB::statement("ALTER TABLE `app_cmspro_pointshop_order_items` COMMENT '积分商城-订单虚拟内容关联表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_pointshop_order_items');
    }
};
