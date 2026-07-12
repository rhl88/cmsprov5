<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_forum_topic_tags')) {
            return;
        }

        Schema::create('app_cmspro_forum_topic_tags', function (Blueprint $table) {
            $table->unsignedBigInteger('id', true)->comment('主键ID');
            $table->unsignedBigInteger('topic_id')->comment('帖子ID');
            $table->unsignedBigInteger('tag_id')->comment('标签ID');

            $table->index('topic_id', 'idx_topic_id');
            $table->index('tag_id', 'idx_tag_id');
            $table->unique(['topic_id', 'tag_id'], 'uk_topic_tag');
        });

        DB::statement("ALTER TABLE `app_cmspro_forum_topic_tags` COMMENT '帖子标签关联表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_forum_topic_tags');
    }
};
