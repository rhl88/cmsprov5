<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 幂等性检查
        if (!Schema::hasTable('app_cmspro_aidev_models')) {
            return;
        }
        if (!Schema::hasColumn('app_cmspro_aidev_models', 'temperature')) {
            return;
        }

        // 修改精度：decimal(2,1) → decimal(3,2)，支持 0.00~9.99
        Schema::table('app_cmspro_aidev_models', function (Blueprint $table) {
            $table->decimal('temperature', 3, 2)->default(0.70)->comment('创造性参数（0.00~9.99）')->change();
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('app_cmspro_aidev_models')) {
            return;
        }
        if (!Schema::hasColumn('app_cmspro_aidev_models', 'temperature')) {
            return;
        }

        Schema::table('app_cmspro_aidev_models', function (Blueprint $table) {
            $table->decimal('temperature', 2, 1)->default(0.7)->comment('创造性参数')->change();
        });
    }
};
