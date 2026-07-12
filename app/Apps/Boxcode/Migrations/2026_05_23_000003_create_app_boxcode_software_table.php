<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_boxcode_software')) {
            return;
        }

        Schema::create('app_boxcode_software', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('name', 100)->comment('软件名称');
            $table->string('slug', 100)->unique()->comment('URL友好标识（唯一）');
            $table->string('icon', 255)->nullable()->comment('软件图标URL');
            $table->string('summary', 500)->comment('软件摘要');
            $table->text('description')->comment('详细描述（支持Markdown）');
            $table->string('platform', 20)->comment('适用平台：windows/linux/mac/cross-platform');
            $table->unsignedBigInteger('category_id')->comment('分类ID，关联app_boxcode_categories表');
            $table->unsignedBigInteger('developer_id')->nullable()->comment('开发者ID，关联app_boxcode_developers表');
            $table->unsignedTinyInteger('has_source_code')->default(0)->comment('是否提供源码：0-否 1-是');
            $table->string('open_source_license', 50)->nullable()->comment('开源协议（如MIT/Apache/GPL）');
            $table->string('homepage', 255)->nullable()->comment('官方主页URL');
            $table->string('demo_url', 255)->nullable()->comment('演示地址');
            $table->string('video_url', 255)->nullable()->comment('视频介绍地址');
            $table->string('status', 20)->default('pending')->comment('状态：pending/approved/rejected/delisted');
            $table->json('screenshots')->nullable()->comment('软件截图（JSON数组）');
            $table->integer('download_count')->default(0)->comment('累计下载量');
            $table->integer('source_download_count')->default(0)->comment('源码下载量');
            $table->decimal('rating', 3, 2)->default(0)->comment('评分（0.00-5.00）');
            $table->integer('rating_count')->default(0)->comment('评分人数');
            $table->integer('favorite_count')->default(0)->comment('收藏数');
            $table->unsignedTinyInteger('featured')->default(0)->comment('是否推荐：0-否 1-是');
            $table->unsignedBigInteger('submitter_id')->nullable()->comment('提交者ID');
            $table->text('review_note')->nullable()->comment('审核备注');
            $table->timestamp('reviewed_at')->nullable()->comment('审核时间');
            $table->timestamp('create_time')->nullable()->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');
            $table->index('category_id', 'idx_software_category');
            $table->index('developer_id', 'idx_software_developer');
            $table->index('status', 'idx_software_status');
            $table->index('platform', 'idx_software_platform');
            $table->index('submitter_id', 'idx_software_submitter');
            $table->index('featured', 'idx_software_featured');
        });
        DB::statement("ALTER TABLE `app_boxcode_software` COMMENT '软件仓库-软件表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_boxcode_software');
    }
};
