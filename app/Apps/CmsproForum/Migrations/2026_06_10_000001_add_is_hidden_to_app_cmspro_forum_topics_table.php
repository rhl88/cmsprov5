<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_cmspro_forum_topics', function (Blueprint $table) {
            $table->boolean('is_hidden')->default(0)->after('is_closed')->comment('是否隐藏：0-否 1-是');
        });
    }

    public function down(): void
    {
        Schema::table('app_cmspro_forum_topics', function (Blueprint $table) {
            $table->dropColumn('is_hidden');
        });
    }
};
