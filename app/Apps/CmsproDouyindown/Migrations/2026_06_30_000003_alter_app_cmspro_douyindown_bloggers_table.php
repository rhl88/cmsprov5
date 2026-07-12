<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 修改 douyin_id 列长度，支持完整抖音URL作为输入
        DB::statement("ALTER TABLE `app_cmspro_douyindown_bloggers` MODIFY `douyin_id` VARCHAR(500) NOT NULL DEFAULT '' COMMENT '抖音号（用户输入）'");
    }

    public function down(): void
    {
        // 回滚：恢复为原始长度
        DB::statement("ALTER TABLE `app_cmspro_douyindown_bloggers` MODIFY `douyin_id` VARCHAR(100) NOT NULL DEFAULT '' COMMENT '抖音号（用户输入）'");
    }
};