<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_videoanalysis_bloggers')) {
            return;
        }

        Schema::create('app_cmspro_videoanalysis_bloggers', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('platform', 20)->default('douyin')->comment('平台标识：douyin/kuaishou/bilibili');
            $table->string('blogger_url', 500)->default('')->comment('博主主页链接');
            $table->string('blogger_id', 100)->default('')->comment('平台博主ID');
            $table->string('nickname', 100)->default('')->comment('博主昵称');
            $table->string('avatar', 500)->default('')->comment('头像URL');
            $table->unsignedInteger('follower_count')->default(0)->comment('粉丝数');
            $table->text('description')->nullable()->comment('博主简介');
            $table->unsignedInteger('total_videos')->default(0)->comment('视频总数');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('last_crawled_at')->nullable()->comment('最后采集时间');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('platform');
            $table->unique('blogger_id');
            $table->index('status');
        });

        DB::statement("ALTER TABLE `app_cmspro_videoanalysis_bloggers` COMMENT '视频博主表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_videoanalysis_bloggers');
    }
};
