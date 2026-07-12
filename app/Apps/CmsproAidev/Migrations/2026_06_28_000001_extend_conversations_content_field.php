<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 变更说明：将 conversations 表 content 字段从 text(64KB) 升级为 mediumText(16MB)
 *
 * 背景：用户通过 @文件名 引用大文件时，message 内容会拼接文件内容，
 * 导致超过 text 字段 64KB 限制。AI 回复生成多个代码文件时也容易超限。
 * mediumText(16MB) 可覆盖所有场景。
 *
 * 风险等级：低（conversations 表当前无数据，纯结构变更）
 * 关联 SQL 脚本：Sql/V2026062801__extend_conversations_content_field.sql
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('app_cmspro_aidev_conversations')) {
            return;
        }

        // text → mediumText：扩大存储容量至 16MB，覆盖大文件引用和长 AI 回复场景
        Schema::table('app_cmspro_aidev_conversations', function (Blueprint $table) {
            $table->mediumText('content')->change();
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('app_cmspro_aidev_conversations')) {
            return;
        }

        // 回滚：mediumText → text（注意：超过 64KB 的数据会被截断）
        Schema::table('app_cmspro_aidev_conversations', function (Blueprint $table) {
            $table->text('content')->change();
        });
    }
};
