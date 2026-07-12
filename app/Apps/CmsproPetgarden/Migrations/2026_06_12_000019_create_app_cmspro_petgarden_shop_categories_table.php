<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_petgarden_shop_categories')) {
            return;
        }

        Schema::create('app_cmspro_petgarden_shop_categories', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('name', 50)->comment('分类名称');
            $table->bigInteger('creator_id')->nullable()->comment('创建人ID');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');
        });

        DB::statement("ALTER TABLE `app_cmspro_petgarden_shop_categories` COMMENT '商品分类表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_petgarden_shop_categories');
    }
};
