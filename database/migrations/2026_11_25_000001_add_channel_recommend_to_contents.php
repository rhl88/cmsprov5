<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 内容公共字段新增「渠道」「推荐位」：所有内容模型共用，多选值以逗号分隔存储。
 *
 * 两列位于 sort 之后、status 之前，与模型设计器/内容表单的公共字段顺序保持一致。
 * 幂等：列已存在时跳过，可重复执行。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('contents')) {
            return;
        }

        Schema::table('contents', function (Blueprint $table) {
            if (! Schema::hasColumn('contents', 'channel')) {
                $table->string('channel', 255)->nullable()->after('sort')->comment('渠道（多个以逗号分隔）');
            }

            if (! Schema::hasColumn('contents', 'recommend')) {
                $table->string('recommend', 255)->nullable()->after('channel')->comment('推荐位（多个以逗号分隔）');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('contents')) {
            return;
        }

        Schema::table('contents', function (Blueprint $table) {
            if (Schema::hasColumn('contents', 'recommend')) {
                $table->dropColumn('recommend');
            }

            if (Schema::hasColumn('contents', 'channel')) {
                $table->dropColumn('channel');
            }
        });
    }
};
