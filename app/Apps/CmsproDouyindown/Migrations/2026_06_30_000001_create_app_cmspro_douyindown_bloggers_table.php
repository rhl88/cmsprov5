<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_douyindown_bloggers')) {
            return;
        }

        Schema::create('app_cmspro_douyindown_bloggers', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('platform', 20)->default('douyin')->comment('平台标识：douyin/kuaishou/bilibili');
            $table->string('douyin_id', 100)->default('')->comment('抖音号（用户输入）');
            $table->string('sec_uid', 200)->default('')->comment('解析后的安全ID（用于抓取）');
            $table->string('blogger_url', 500)->default('')->comment('博主主页URL');
            $table->string('nickname', 100)->default('')->comment('博主昵称');
            $table->string('avatar', 500)->default('')->comment('头像URL');
            $table->unsignedInteger('follower_count')->default(0)->comment('粉丝数');
            $table->text('description')->nullable()->comment('博主简介');
            $table->unsignedInteger('total_videos')->default(0)->comment('视频总数');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('last_crawled_at')->nullable()->comment('最后抓取时间');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique('douyin_id');
            $table->index('platform');
            $table->index('status');
        });

        DB::statement("ALTER TABLE `app_cmspro_douyindown_bloggers` COMMENT '抖音下载博主表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_douyindown_bloggers');
    }
};
