<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_versionsvr_version', function (Blueprint $table) {
            $table->string('program_package_path', 500)->nullable()->comment('程序包存储路径')->after('checksum');
            $table->unsignedBigInteger('program_package_size')->nullable()->comment('程序包大小（字节）')->after('program_package_path');
        });

        // 删除 download_url 列
        Schema::table('app_versionsvr_version', function (Blueprint $table) {
            $table->dropColumn('download_url');
        });
    }

    public function down(): void
    {
        Schema::table('app_versionsvr_version', function (Blueprint $table) {
            $table->string('download_url', 500)->nullable()->comment('升级包下载地址')->after('checksum');
        });

        Schema::table('app_versionsvr_version', function (Blueprint $table) {
            $table->dropColumn(['program_package_path', 'program_package_size']);
        });
    }
};
