<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_forum_topics')) {
            return;
        }

        Schema::create('app_cmspro_forum_topics', function (Blueprint $table) {
            $table->unsignedBigInteger('id', true)->comment('主键ID');
            $table->unsignedBigInteger('category_id')->comment('版块ID，关联app_cmspro_forum_categories表');
            $table->unsignedBigInteger('user_id')->comment('发帖用户ID');
            $table->string('title', 200)->comment('帖子标题');
            $table->longText('content')->comment('帖子内容');
            $table->integer('view_count')->default(0)->comment('浏览数');
            $table->integer('reply_count')->default(0)->comment('回复数');
            $table->integer('like_count')->default(0)->comment('点赞数');
            $table->integer('favorite_count')->default(0)->comment('收藏数');
            $table->unsignedTinyInteger('is_top')->default(0)->comment('置顶：0-否 1-版块置顶 2-全局置顶');
            $table->unsignedTinyInteger('is_essence')->default(0)->comment('精华：0-否 1-是');
            $table->unsignedTinyInteger('is_closed')->default(0)->comment('是否关闭：0-否 1-是');
            $table->integer('reward_points')->default(0)->comment('悬赏积分');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-待审核 1-已发布 2-已隐藏');
            $table->timestamp('last_reply_time')->nullable()->comment('最后回复时间');
            $table->unsignedBigInteger('last_reply_user_id')->nullable()->comment('最后回复用户ID');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('category_id', 'idx_category_id');
            $table->index('user_id', 'idx_user_id');
            $table->index('status', 'idx_status');
            $table->index('is_top', 'idx_is_top');
            $table->index('is_essence', 'idx_is_essence');
            $table->index('last_reply_time', 'idx_last_reply_time');
            $table->index('create_time', 'idx_create_time');
        });

        DB::statement("ALTER TABLE `app_cmspro_forum_topics` COMMENT '帖子表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_forum_topics');
    }
};
