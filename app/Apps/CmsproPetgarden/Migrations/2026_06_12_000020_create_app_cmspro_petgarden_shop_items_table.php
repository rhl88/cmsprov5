<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_petgarden_shop_items')) {
            return;
        }

        Schema::create('app_cmspro_petgarden_shop_items', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->bigInteger('creator_id')->nullable()->comment('创建人ID');
            $table->bigInteger('category_id')->nullable()->comment('分类ID');
            $table->string('name', 100)->comment('商品名称');
            $table->string('type', 30)->nullable()->comment('商品类型');
            $table->integer('price')->default(0)->comment('价格（积分）');
            $table->integer('stock')->default(0)->comment('库存数量，-1表示无限');
            $table->string('status', 20)->default('available')->comment('状态：available-上架 unavailable-下架');
            $table->tinyInteger('is_pet_supplies')->default(0)->comment('是否宠物用品：0-否 1-是');
            $table->integer('mood_increase')->default(0)->comment('心情增加值');
            $table->integer('hunger_increase')->default(0)->comment('饱食度增加值');
            $table->text('description')->nullable()->comment('商品描述');
            $table->string('image', 500)->nullable()->comment('商品图片');
            $table->string('source', 20)->comment('来源：school-学校 family-家庭');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('category_id', 'idx_category_id');
            $table->index('source', 'idx_source');
        });

        DB::statement("ALTER TABLE `app_cmspro_petgarden_shop_items` COMMENT '商品表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_petgarden_shop_items');
    }
};
