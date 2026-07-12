<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('app_cmspro_deepseek2api_sessions')) {
            return;
        }

        if (!Schema::hasColumn('app_cmspro_deepseek2api_sessions', 'title')) {
            Schema::table('app_cmspro_deepseek2api_sessions', function (Blueprint $table) {
                $table->string('title', 255)->nullable()->after('chat_session_id')->comment('会话标题');
            });
        }

        if (!collect(DB::select("SHOW INDEX FROM `app_cmspro_deepseek2api_sessions`"))->contains(fn ($i) => $i->Key_name === 'idx_app_cmspro_deepseek2api_sessions_title')) {
            DB::statement('ALTER TABLE `app_cmspro_deepseek2api_sessions` ADD INDEX `idx_app_cmspro_deepseek2api_sessions_title` (`title`)');
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('app_cmspro_deepseek2api_sessions')) {
            return;
        }

        if (Schema::hasColumn('app_cmspro_deepseek2api_sessions', 'title')) {
            Schema::table('app_cmspro_deepseek2api_sessions', function (Blueprint $table) {
                $table->dropIndex('idx_app_cmspro_deepseek2api_sessions_title');
                $table->dropColumn('title');
            });
        }
    }
};
