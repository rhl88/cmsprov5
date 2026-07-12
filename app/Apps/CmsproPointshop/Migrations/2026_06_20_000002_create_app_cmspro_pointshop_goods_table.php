<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_pointshop_goods')) {
            return;
        }

        Schema::create('app_cmspro_pointshop_goods', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('category_id')->nullable()->comment('分类ID，关联app_cmspro_pointshop_categories表');
            $table->string('name', 100)->comment('商品名称');
            $table->string('cover', 255)->nullable()->comment('封面图路径');
            $table->json('images')->nullable()->comment('轮播图，JSON数组');
            $table->text('description')->nullable()->comment('商品详情');
            $table->unsignedTinyInteger('goods_type')->default(1)->comment('商品类型：1-实物 2-卡密 3-文本 4-链接 5-纯虚拟');
            $table->unsignedTinyInteger('price_type')->default(1)->comment('价格类型：1-纯积分 2-积分+现金 3-纯现金');
            $table->unsignedBigInteger('points_price')->default(0)->comment('积分价格');
            $table->decimal('cash_price', 10, 2)->default(0)->comment('现金价格');
            $table->integer('stock')->default(0)->comment('库存数量，0=不限');
            $table->integer('total_sales')->default(0)->comment('已售数量');
            $table->integer('sort')->default(0)->comment('排序值，越小越靠前');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-下架 1-上架');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('category_id', 'idx_category_id');
            $table->index('goods_type', 'idx_goods_type');
            $table->index('status', 'idx_status');
            $table->index('sort', 'idx_sort');
        });

        DB::statement("ALTER TABLE `app_cmspro_pointshop_goods` COMMENT '积分商城-商品表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_pointshop_goods');
    }
};
