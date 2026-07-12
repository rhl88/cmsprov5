<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_appstore_apps')) {
            return;
        }

        Schema::create('app_appstore_apps', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('app_id', 64)->unique()->comment('应用唯一标识');
            $table->string('name', 100)->comment('应用名称');
            $table->text('description')->nullable()->comment('应用描述');
            $table->string('author', 100)->nullable()->comment('应用作者');
            $table->string('author_url', 255)->nullable()->comment('作者主页URL');
            $table->string('icon', 255)->nullable()->comment('应用图标URL');
            $table->unsignedBigInteger('category_id')->nullable()->comment('分类ID，关联app_appstore_categories表');
            $table->string('latest_version', 32)->nullable()->comment('最新版本号');
            $table->string('cmspro_require', 32)->nullable()->comment('CmsPro版本要求');
            $table->string('price', 20)->default('free')->comment('价格');
            $table->unsignedInteger('downloads')->default(0)->comment('累计下载量');
            $table->decimal('rating', 3, 1)->default(0)->comment('评分（0.0-5.0）');
            $table->unsignedTinyInteger('status')->default(0)->comment('状态：0-下架 1-上架');
            $table->unsignedTinyInteger('is_featured')->default(0)->comment('是否推荐：0-否 1-是');
            $table->json('screenshots')->nullable()->comment('应用截图（JSON数组）');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('category_id');
            $table->index('status');
            $table->index('is_featured');
        });

        DB::statement("ALTER TABLE `app_appstore_apps` COMMENT '应用市场-应用表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_appstore_apps');
    }
};
