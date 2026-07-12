<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_pointshop_virtual_items')) {
            return;
        }

        Schema::create('app_cmspro_pointshop_virtual_items', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('goods_id')->comment('关联商品ID，关联app_cmspro_pointshop_goods表');
            $table->unsignedTinyInteger('item_type')->comment('内容类型：2-卡密 3-文本 4-链接');
            $table->text('content')->comment('内容值');
            $table->unsignedTinyInteger('status')->default(0)->comment('状态：0-未售 1-已售');
            $table->unsignedBigInteger('order_id')->nullable()->comment('关联订单ID，售出后填充');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('goods_id', 'idx_goods_id');
            $table->index('status', 'idx_status');
            $table->index('order_id', 'idx_order_id');
        });

        DB::statement("ALTER TABLE `app_cmspro_pointshop_virtual_items` COMMENT '积分商城-虚拟商品内容表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_pointshop_virtual_items');
    }
};
