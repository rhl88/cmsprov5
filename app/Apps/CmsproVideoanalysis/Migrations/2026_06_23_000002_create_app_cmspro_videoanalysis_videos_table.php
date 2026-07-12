<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_videoanalysis_videos')) {
            return;
        }

        Schema::create('app_cmspro_videoanalysis_videos', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('blogger_id')->default(0)->comment('关联博主ID');
            $table->string('video_url', 500)->default('')->comment('视频链接');
            $table->string('video_id', 100)->default('')->comment('平台视频ID');
            $table->string('title', 500)->default('')->comment('视频标题');
            $table->string('cover_url', 500)->default('')->comment('封面图URL');
            $table->unsignedInteger('duration')->default(0)->comment('视频时长(秒)');
            $table->timestamp('published_at')->nullable()->comment('发布时间');
            $table->unsignedInteger('view_count')->default(0)->comment('播放量');
            $table->unsignedInteger('like_count')->default(0)->comment('点赞数');
            $table->unsignedInteger('comment_count')->default(0)->comment('评论数');
            $table->unsignedInteger('share_count')->default(0)->comment('转发数');
            $table->text('transcript')->nullable()->comment('语音转文字内容');
            $table->text('ai_summary')->nullable()->comment('AI内容摘要');
            $table->text('ai_blogger_profile')->nullable()->comment('AI博主画像分析');
            $table->text('ai_concepts')->nullable()->comment('AI财经概念提取(JSON)');
            $table->string('ai_sentiment', 20)->default('')->comment('情感倾向：bullish/bearish/neutral');
            $table->text('ai_sentiment_detail')->nullable()->comment('情感分析详情');
            $table->unsignedTinyInteger('analysis_status')->default(0)->comment('分析状态：0-待分析 1-分析中 2-已完成 3-失败');
            $table->text('analysis_error')->nullable()->comment('分析失败原因');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('blogger_id');
            $table->unique('video_id');
            $table->index('analysis_status');
            $table->index('published_at');
        });

        DB::statement("ALTER TABLE `app_cmspro_videoanalysis_videos` COMMENT '视频分析表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_videoanalysis_videos');
    }
};
