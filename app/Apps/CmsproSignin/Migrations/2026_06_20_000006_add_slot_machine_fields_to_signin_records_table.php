<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('app_cmspro_signin_records')) {
            return;
        }

        if (!Schema::hasColumn('app_cmspro_signin_records', 'slot_machine_triggered')) {
            Schema::table('app_cmspro_signin_records', function ($table) {
                $table->unsignedTinyInteger('slot_machine_triggered')->default(0)->comment('是否触发老虎机：0-否 1-是')->after('treasure_points');
            });
        }

        if (!Schema::hasColumn('app_cmspro_signin_records', 'slot_machine_points')) {
            Schema::table('app_cmspro_signin_records', function ($table) {
                $table->unsignedInteger('slot_machine_points')->default(0)->comment('老虎机积分（0=未触发）')->after('slot_machine_triggered');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('app_cmspro_signin_records')) {
            $columns = ['slot_machine_triggered', 'slot_machine_points'];
            foreach ($columns as $col) {
                if (Schema::hasColumn('app_cmspro_signin_records', $col)) {
                    Schema::table('app_cmspro_signin_records', function ($table) use ($col) {
                        $table->dropColumn($col);
                    });
                }
            }
        }
    }
};
