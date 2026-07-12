<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('app_appstore_apps')) {
            return;
        }

        if (!Schema::hasColumn('app_appstore_apps', 'php_require')) {
            Schema::table('app_appstore_apps', function (Blueprint $table) {
                $table->string('php_require', 32)->nullable()->after('cmspro_require')->comment('PHP版本要求');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('app_appstore_apps')) {
            return;
        }

        if (Schema::hasColumn('app_appstore_apps', 'php_require')) {
            Schema::table('app_appstore_apps', function (Blueprint $table) {
                $table->dropColumn('php_require');
            });
        }
    }
};
