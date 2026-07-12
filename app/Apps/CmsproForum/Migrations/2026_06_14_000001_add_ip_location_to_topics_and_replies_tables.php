<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_cmspro_forum_topics', function (Blueprint $table) {
            $table->string('ip_address', 45)->default('')->comment('发帖IP地址')->after('status');
            $table->string('ip_province', 50)->default('')->comment('归属地-省份')->after('ip_address');
            $table->string('ip_city', 50)->default('')->comment('归属地-城市')->after('ip_province');
            $table->string('ip_isp', 50)->default('')->comment('运营商')->after('ip_city');

            $table->index('ip_province', 'idx_ip_province');
        });

        Schema::table('app_cmspro_forum_replies', function (Blueprint $table) {
            $table->string('ip_address', 45)->default('')->comment('回复IP地址')->after('status');
            $table->string('ip_province', 50)->default('')->comment('归属地-省份')->after('ip_address');
            $table->string('ip_city', 50)->default('')->comment('归属地-城市')->after('ip_province');
            $table->string('ip_isp', 50)->default('')->comment('运营商')->after('ip_city');

            $table->index('ip_province', 'idx_ip_province');
        });
    }

    public function down(): void
    {
        Schema::table('app_cmspro_forum_topics', function (Blueprint $table) {
            $table->dropIndex('idx_ip_province');
            $table->dropColumn(['ip_address', 'ip_province', 'ip_city', 'ip_isp']);
        });

        Schema::table('app_cmspro_forum_replies', function (Blueprint $table) {
            $table->dropIndex('idx_ip_province');
            $table->dropColumn(['ip_address', 'ip_province', 'ip_city', 'ip_isp']);
        });
    }
};
