<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_boxcode_versions')) {
            return;
        }

        Schema::create('app_boxcode_versions', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('software_id')->comment('软件ID，关联app_boxcode_software表');
            $table->string('version', 20)->comment('版本号');
            $table->text('changelog')->nullable()->comment('更新日志（支持Markdown）');
            $table->string('download_url', 500)->nullable()->comment('下载地址');
            $table->string('source_url', 500)->nullable()->comment('源码下载地址');
            $table->bigInteger('file_size')->default(0)->comment('安装包大小（字节）');
            $table->bigInteger('source_size')->nullable()->comment('源码包大小（字节）');
            $table->json('platform_specific')->nullable()->comment('平台特定信息（JSON）');
            $table->json('mirror_urls')->nullable()->comment('镜像下载地址（JSON数组）');
            $table->string('file_hash', 64)->nullable()->comment('安装包哈希值（SHA256）');
            $table->string('source_file_hash', 64)->nullable()->comment('源码包哈希值（SHA256）');
            $table->string('status', 20)->default('pending')->comment('状态：pending/published/delisted');
            $table->text('delist_reason')->nullable()->comment('下架原因');
            $table->timestamp('published_at')->nullable()->comment('发布时间');
            $table->timestamp('create_time')->nullable()->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');
            $table->index('software_id', 'idx_version_software');
        });
        DB::statement("ALTER TABLE `app_boxcode_versions` COMMENT '软件仓库-版本表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_boxcode_versions');
    }
};
