<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 内容标签表：维护内容公共字段「渠道」「推荐位」的可选值。
 *
 * 两类标签共用一张表，以 type 区分（channel / recommend）。
 * contents.channel、contents.recommend 以逗号分隔存储本表的 name。
 *
 * 幂等：表已存在时跳过，可重复执行。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('content_tags')) {
            return;
        }

        Schema::create('content_tags', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('type', 20)->comment('标签类型：channel-渠道 recommend-推荐位');
            $table->string('name', 50)->comment('标签名称（写入 contents 的值）');
            $table->string('description', 255)->nullable()->comment('说明');
            $table->unsignedInteger('sort')->default(0)->comment('排序，越小越靠前');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable();
            $table->timestamp('update_time')->nullable();

            // 同一类型下标签名称唯一，避免内容写入歧义值
            $table->unique(['type', 'name'], 'content_tags_type_name_unique');
            $table->index(['type', 'status'], 'content_tags_type_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_tags');
    }
};
