<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('app_cmspro_flow_flows')) {
            return;
        }

        if (!Schema::hasColumn('app_cmspro_flow_flows', 'sort')) {
            Schema::table('app_cmspro_flow_flows', function (Blueprint $table) {
                $table->unsignedTinyInteger('sort')->default(0)->after('name')->comment('排序权重');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('app_cmspro_flow_flows') && Schema::hasColumn('app_cmspro_flow_flows', 'sort')) {
            Schema::table('app_cmspro_flow_flows', function (Blueprint $table) {
                $table->dropColumn('sort');
            });
        }
    }
};
