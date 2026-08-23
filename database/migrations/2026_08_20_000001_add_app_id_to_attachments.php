<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('attachments')) {
            return;
        }

        if (!Schema::hasColumn('attachments', 'app_id')) {
            Schema::table('attachments', function (Blueprint $table) {
                // 附件所属应用ID（如 cmspro.blog），用于按应用隔离附件目录与查询；系统级上传不传时为空
                $table->string('app_id', 64)->nullable()->after('group_id')->comment('所属应用ID');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('attachments')) {
            return;
        }

        if (Schema::hasColumn('attachments', 'app_id')) {
            Schema::table('attachments', function (Blueprint $table) {
                $table->dropColumn('app_id');
            });
        }
    }
};