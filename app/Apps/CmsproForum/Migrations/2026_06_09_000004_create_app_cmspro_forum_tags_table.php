<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_forum_tags')) {
            return;
        }

        Schema::create('app_cmspro_forum_tags', function (Blueprint $table) {
            $table->unsignedBigInteger('id', true)->comment('主键ID');
            $table->string('name', 30)->unique('name')->comment('标签名称');
            $table->string('slug', 30)->unique('slug')->comment('URL标识');
            $table->integer('topic_count')->default(0)->comment('关联帖子数');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');
        });

        DB::statement("ALTER TABLE `app_cmspro_forum_tags` COMMENT '标签表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_forum_tags');
    }
};
