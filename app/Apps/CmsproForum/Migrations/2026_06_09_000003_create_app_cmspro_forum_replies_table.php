<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_forum_replies')) {
            return;
        }

        Schema::create('app_cmspro_forum_replies', function (Blueprint $table) {
            $table->unsignedBigInteger('id', true)->comment('主键ID');
            $table->unsignedBigInteger('topic_id')->comment('帖子ID，关联app_cmspro_forum_topics表');
            $table->unsignedBigInteger('user_id')->comment('回复用户ID');
            $table->unsignedBigInteger('parent_id')->default(0)->comment('父回复ID，0为直接回复帖子');
            $table->text('content')->comment('回复内容');
            $table->integer('like_count')->default(0)->comment('点赞数');
            $table->unsignedTinyInteger('is_best')->default(0)->comment('最佳回复：0-否 1-是');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-待审核 1-已发布 2-已隐藏');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('topic_id', 'idx_topic_id');
            $table->index('user_id', 'idx_user_id');
            $table->index('parent_id', 'idx_parent_id');
            $table->index('status', 'idx_status');
            $table->index('create_time', 'idx_create_time');
        });

        DB::statement("ALTER TABLE `app_cmspro_forum_replies` COMMENT '回复表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_forum_replies');
    }
};
