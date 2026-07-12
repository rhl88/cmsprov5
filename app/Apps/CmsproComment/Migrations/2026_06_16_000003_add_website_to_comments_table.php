<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('app_cmspro_comment_comments')) {
            return;
        }

        if (!Schema::hasColumn('app_cmspro_comment_comments', 'website')) {
            Schema::table('app_cmspro_comment_comments', function (Blueprint $table) {
                $table->string('website', 200)->nullable()->comment('网址，匿名评论时使用')->after('email');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('app_cmspro_comment_comments')) {
            return;
        }

        if (Schema::hasColumn('app_cmspro_comment_comments', 'website')) {
            Schema::table('app_cmspro_comment_comments', function (Blueprint $table) {
                $table->dropColumn('website');
            });
        }
    }
};
