<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('app_cmspro_douyindown_videos')) {
            return;
        }

        Schema::table('app_cmspro_douyindown_videos', function (Blueprint $table) {
            if (!Schema::hasColumn('app_cmspro_douyindown_videos', 'download_status')) {
                $table->unsignedTinyInteger('download_status')->default(0)->comment('下载状态：0-未下载 1-已下载');
            }
            if (!Schema::hasColumn('app_cmspro_douyindown_videos', 'download_path')) {
                $table->string('download_path', 500)->default('')->comment('本地下载文件路径');
            }
            if (!Schema::hasColumn('app_cmspro_douyindown_videos', 'downloaded_at')) {
                $table->timestamp('downloaded_at')->nullable()->comment('下载完成时间');
            }
        });
    }

    public function down(): void
    {
        Schema::table('app_cmspro_douyindown_videos', function (Blueprint $table) {
            if (Schema::hasColumn('app_cmspro_douyindown_videos', 'download_status')) {
                $table->dropColumn('download_status');
            }
            if (Schema::hasColumn('app_cmspro_douyindown_videos', 'download_path')) {
                $table->dropColumn('download_path');
            }
            if (Schema::hasColumn('app_cmspro_douyindown_videos', 'downloaded_at')) {
                $table->dropColumn('downloaded_at');
            }
        });
    }
};
