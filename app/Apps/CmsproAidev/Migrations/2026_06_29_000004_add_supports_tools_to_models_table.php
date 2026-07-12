<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 幂等性检查：仅当表存在且字段不存在时才添加
        if (!Schema::hasTable('app_cmspro_aidev_models')) {
            return;
        }
        if (Schema::hasColumn('app_cmspro_aidev_models', 'supports_tools')) {
            return;
        }

        Schema::table('app_cmspro_aidev_models', function (Blueprint $table) {
            $table->unsignedTinyInteger('supports_tools')->default(1)->comment('是否支持function calling：0-否 1-是')->after('supports_vision');
        });
    }

    public function down(): void
    {
        Schema::table('app_cmspro_aidev_models', function (Blueprint $table) {
            $table->dropColumn('supports_tools');
        });
    }
};
