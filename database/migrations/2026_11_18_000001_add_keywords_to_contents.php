<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 内容公共字段新增「关键词」：所有内容模型共用，多个关键词以逗号分隔存储。
 *
 * 幂等：字段已存在时跳过，可重复执行。
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('contents') || Schema::hasColumn('contents', 'keywords')) {
            return;
        }

        Schema::table('contents', function (Blueprint $table) {
            $table->string('keywords', 255)->nullable()->after('summary')->comment('关键词（多个以逗号分隔）');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('contents') || !Schema::hasColumn('contents', 'keywords')) {
            return;
        }

        Schema::table('contents', function (Blueprint $table) {
            $table->dropColumn('keywords');
        });
    }
};