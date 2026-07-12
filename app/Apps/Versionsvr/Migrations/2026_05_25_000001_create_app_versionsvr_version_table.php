<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_versionsvr_version')) {
            return;
        }

        Schema::create('app_versionsvr_version', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('from_version', 20)->comment('源版本号');
            $table->string('to_version', 20)->comment('目标版本号');
            $table->string('build', 20)->comment('构建号');
            $table->text('changelog')->nullable()->comment('更新日志');
            $table->string('require_php', 20)->nullable()->comment('PHP版本要求');
            $table->string('require_cmspro', 20)->nullable()->comment('CmsPro版本要求');
            $table->string('package_path', 500)->nullable()->comment('升级包存储路径');
            $table->unsignedBigInteger('package_size')->nullable()->comment('升级包大小（字节）');
            $table->string('checksum', 100)->nullable()->comment('升级包校验值（SHA256）');
            $table->string('download_url', 500)->nullable()->comment('升级包下载地址');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-未发布 1-已发布 2-已下架');
            $table->unsignedBigInteger('operator_id')->nullable()->comment('操作人ID');
            $table->timestamp('create_time')->nullable()->default(null)->comment('创建时间');
            $table->timestamp('update_time')->nullable()->default(null)->comment('更新时间');

            $table->index(['from_version', 'to_version']);
            $table->index('status');
        });
        DB::statement("ALTER TABLE `app_versionsvr_version` COMMENT '版本服务-版本表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_versionsvr_version');
    }
};
