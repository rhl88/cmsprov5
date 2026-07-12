<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 原始采集数据表 - 增加互动指标字段
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_cmspro_aistock_raw_data', function (Blueprint $table) {
            // 核心互动指标
            $table->unsignedBigInteger('view_count')->default(0)->comment('阅读量/播放量')->after('source_url');
            $table->unsignedInteger('like_count')->default(0)->comment('点赞数')->after('view_count');
            $table->unsignedInteger('comment_count')->default(0)->comment('评论数')->after('like_count');
            $table->unsignedInteger('share_count')->default(0)->comment('转发/分享数')->after('comment_count');
            $table->unsignedInteger('favorite_count')->default(0)->comment('收藏数')->after('share_count');

            // 来源权威指标
            $table->string('author', 100)->default('')->comment('作者/发布者')->after('favorite_count');
            $table->unsignedBigInteger('author_followers')->default(0)->comment('作者粉丝数')->after('author');
            $table->unsignedTinyInteger('is_verified')->default(0)->comment('是否认证账号 0-否 1-是')->after('author_followers');

            // 时效指标
            $table->decimal('engagement_rate', 6, 4)->default(0)->comment('互动率 (点赞+评论+转发)/阅读量')->after('is_verified');
            $table->unsignedBigInteger('heat_score')->default(0)->comment('采集时热度分（平台提供）')->after('engagement_rate');
        });
    }

    public function down(): void
    {
        Schema::table('app_cmspro_aistock_raw_data', function (Blueprint $table) {
            $table->dropColumn([
                'view_count', 'like_count', 'comment_count', 'share_count', 'favorite_count',
                'author', 'author_followers', 'is_verified',
                'engagement_rate', 'heat_score',
            ]);
        });
    }
};
