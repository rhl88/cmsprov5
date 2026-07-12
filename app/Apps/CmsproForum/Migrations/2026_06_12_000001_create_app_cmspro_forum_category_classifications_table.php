<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_forum_category_classifications')) {
            return;
        }

        Schema::create('app_cmspro_forum_category_classifications', function (Blueprint $table) {
            $table->unsignedBigInteger('id', true)->comment('主键ID');
            $table->unsignedBigInteger('category_id')->comment('所属版块ID');
            $table->string('name', 50)->comment('分类名称');
            $table->integer('sort')->default(0)->comment('排序');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('category_id', 'idx_category_id');
            $table->index('status', 'idx_status');
        });

        DB::statement("ALTER TABLE `app_cmspro_forum_category_classifications` COMMENT '版块分类表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_forum_category_classifications');
    }
};
