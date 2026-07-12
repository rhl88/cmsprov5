<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 扩大积分流水 source 列长度
 *
 * 事件代码采用 {应用ID}.{操作} 格式后，source 值为 points_rule.{event}，
 * 如 points_rule.cmspro.forum.topic.create（35字符），原 varchar(30) 不够用。
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_points_transactions', function (Blueprint $table) {
            $table->string('source', 60)->change();
        });
    }

    public function down(): void
    {
        Schema::table('app_points_transactions', function (Blueprint $table) {
            $table->string('source', 30)->change();
        });
    }
};
