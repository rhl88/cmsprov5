<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_boxcode_download_logs')) {
            return;
        }

        Schema::create('app_boxcode_download_logs', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('software_id')->comment('软件ID');
            $table->unsignedBigInteger('version_id')->nullable()->comment('版本ID');
            $table->string('type', 10)->comment('下载类型：package-安装包 source-源码');
            $table->string('platform', 20)->nullable()->comment('下载平台');
            $table->string('ip', 45)->nullable()->comment('下载者IP地址');
            $table->unsignedBigInteger('user_id')->nullable()->comment('下载者用户ID');
            $table->timestamp('create_time')->nullable()->useCurrent()->comment('创建时间');
            $table->index('software_id', 'idx_download_software');
            $table->index('create_time', 'idx_download_create_time');
        });
        DB::statement("ALTER TABLE `app_boxcode_download_logs` COMMENT '软件仓库-下载日志表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_boxcode_download_logs');
    }
};
