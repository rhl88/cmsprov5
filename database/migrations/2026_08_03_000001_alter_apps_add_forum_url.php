<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('apps')) {
            return;
        }

        if (!Schema::hasColumn('apps', 'forum_url')) {
            Schema::table('apps', function (Blueprint $table) {
                // 应用文档/论坛帖子URL，安装时从 manifest.json 同步，应用管理页据此显示帮助链接
                $table->string('forum_url', 255)->nullable()->after('author')->comment('应用文档链接（论坛帖子URL）');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('apps')) {
            return;
        }

        if (Schema::hasColumn('apps', 'forum_url')) {
            Schema::table('apps', function (Blueprint $table) {
                $table->dropColumn('forum_url');
            });
        }
    }
};
