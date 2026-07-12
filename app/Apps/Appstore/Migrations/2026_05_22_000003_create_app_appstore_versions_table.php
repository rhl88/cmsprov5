<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_appstore_versions')) {
            return;
        }

        Schema::create('app_appstore_versions', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('app_id', 64)->comment('应用ID');
            $table->string('version', 32)->comment('版本号');
            $table->text('changelog')->nullable()->comment('更新日志');
            $table->string('package_path', 255)->nullable()->comment('安装包存储路径');
            $table->unsignedBigInteger('package_size')->default(0)->comment('安装包大小（字节）');
            $table->string('package_sig', 255)->nullable()->comment('安装包签名（SHA256）');
            $table->string('php_require', 32)->nullable()->comment('PHP版本要求');
            $table->string('cmspro_require', 32)->nullable()->comment('CmsPro版本要求');
            $table->unsignedTinyInteger('status')->default(0)->comment('状态：0-待审核 1-已发布 2-已下架');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('app_id');
            $table->unique(['app_id', 'version']);
        });

        DB::statement("ALTER TABLE `app_appstore_versions` COMMENT '应用市场-版本表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_appstore_versions');
    }
};
