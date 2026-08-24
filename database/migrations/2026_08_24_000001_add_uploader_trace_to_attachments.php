<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * 新增附件上传追溯字段：记录"谁、从哪个IP、通过什么渠道上传"。
     * 所有字段可空以兼容历史数据；旧记录 uploader_type 为空在业务层默认按 admin 处理。
     */
    public function up(): void
    {
        if (! Schema::hasTable('attachments')) {
            return;
        }

        if (! Schema::hasColumn('attachments', 'uploader_type')) {
            Schema::table('attachments', function (Blueprint $table) {
                $table->string('uploader_type', 20)->nullable()->after('user_id')
                    ->comment('上传者账号体系：admin/后台管理员, user/前台用户, developer/开发者, system/系统级或公共上传');
            });
        }

        if (! Schema::hasColumn('attachments', 'ip')) {
            Schema::table('attachments', function (Blueprint $table) {
                $table->string('ip', 45)->nullable()->after('uploader_type')
                    ->comment('上传者来源IP（IPv4/IPv6）');
            });
        }

        if (! Schema::hasColumn('attachments', 'channel')) {
            Schema::table('attachments', function (Blueprint $table) {
                $table->string('channel', 50)->nullable()->after('ip')
                    ->comment('上传渠道标识（后台/用户端/公共入口等）');
            });
        }

        if (! Schema::hasColumn('attachments', 'user_agent')) {
            Schema::table('attachments', function (Blueprint $table) {
                $table->string('user_agent', 400)->nullable()->after('channel')
                    ->comment('上传客户端 UA');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('attachments')) {
            return;
        }

        if (Schema::hasColumn('attachments', 'user_agent')) {
            Schema::table('attachments', function (Blueprint $table) {
                $table->dropColumn('user_agent');
            });
        }

        if (Schema::hasColumn('attachments', 'channel')) {
            Schema::table('attachments', function (Blueprint $table) {
                $table->dropColumn('channel');
            });
        }

        if (Schema::hasColumn('attachments', 'ip')) {
            Schema::table('attachments', function (Blueprint $table) {
                $table->dropColumn('ip');
            });
        }

        if (Schema::hasColumn('attachments', 'uploader_type')) {
            Schema::table('attachments', function (Blueprint $table) {
                $table->dropColumn('uploader_type');
            });
        }
    }
};