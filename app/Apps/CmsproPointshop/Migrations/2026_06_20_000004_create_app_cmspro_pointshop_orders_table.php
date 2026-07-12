<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_pointshop_orders')) {
            return;
        }

        Schema::create('app_cmspro_pointshop_orders', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('order_no', 32)->unique()->comment('订单号');
            $table->unsignedBigInteger('user_id')->comment('用户ID，关联users表');
            $table->unsignedBigInteger('goods_id')->comment('商品ID，关联app_cmspro_pointshop_goods表');
            $table->string('goods_name', 100)->comment('商品名称（快照）');
            $table->unsignedTinyInteger('goods_type')->comment('商品类型（快照）：1-实物 2-卡密 3-文本 4-链接 5-纯虚拟');
            $table->unsignedTinyInteger('price_type')->comment('价格类型（快照）：1-纯积分 2-积分+现金 3-纯现金');
            $table->unsignedBigInteger('points_price')->default(0)->comment('积分价格（快照）');
            $table->decimal('cash_price', 10, 2)->default(0)->comment('现金价格（快照）');
            $table->unsignedTinyInteger('quantity')->default(1)->comment('购买数量');
            $table->string('receiver_name', 50)->nullable()->comment('收货人姓名（实物）');
            $table->string('receiver_phone', 20)->nullable()->comment('收货人电话（实物）');
            $table->string('receiver_address', 255)->nullable()->comment('收货地址（实物）');
            $table->unsignedTinyInteger('order_status')->default(0)->comment('订单状态：0-待处理 1-已完成 2-已核验 3-已取消');
            $table->unsignedTinyInteger('points_deducted')->default(0)->comment('积分是否已扣：0-否 1-是');
            $table->unsignedTinyInteger('cash_paid')->default(0)->comment('现金是否已付：0-否 1-是');
            $table->string('remark', 500)->nullable()->comment('备注');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('user_id', 'idx_user_id');
            $table->index('goods_id', 'idx_goods_id');
            $table->index('order_status', 'idx_order_status');
            $table->index('create_time', 'idx_create_time');
        });

        DB::statement("ALTER TABLE `app_cmspro_pointshop_orders` COMMENT '积分商城-订单表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_pointshop_orders');
    }
};
