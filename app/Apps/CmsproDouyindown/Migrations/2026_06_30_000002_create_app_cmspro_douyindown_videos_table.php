<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_douyindown_videos')) {
            return;
        }

        Schema::create('app_cmspro_douyindown_videos', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('blogger_id')->default(0)->comment('关联博主ID');
            $table->string('video_id', 100)->default('')->comment('抖音视频ID');
            $table->string('video_url', 500)->default('')->comment('视频页URL');
            $table->string('title', 500)->default('')->comment('视频标题');
            $table->string('cover_url', 500)->default('')->comment('封面图URL');
            $table->unsignedInteger('duration')->default(0)->comment('视频时长(秒)');
            $table->timestamp('published_at')->nullable()->comment('发布时间');
            $table->unsignedInteger('view_count')->default(0)->comment('播放量');
            $table->unsignedInteger('like_count')->default(0)->comment('点赞数');
            $table->unsignedInteger('comment_count')->default(0)->comment('评论数');
            $table->unsignedInteger('share_count')->default(0)->comment('转发数');
            $table->text('direct_url')->nullable()->comment('无水印直链');
            $table->timestamp('direct_url_expires_at')->nullable()->comment('直链过期时间');
            $table->unsignedTinyInteger('resolve_status')->default(0)->comment('解析状态：0-待解析 1-解析中 2-成功 3-失败');
            $table->text('resolve_error')->nullable()->comment('解析失败原因');
            $table->timestamp('resolved_at')->nullable()->comment('最后解析时间');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique('video_id');
            $table->index('blogger_id');
            $table->index('resolve_status');
            $table->index('published_at');
        });

        DB::statement("ALTER TABLE `app_cmspro_douyindown_videos` COMMENT '抖音下载视频表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_douyindown_videos');
    }
};
