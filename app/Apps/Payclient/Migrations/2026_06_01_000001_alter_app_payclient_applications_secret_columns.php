<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('app_payclient_applications')) {
            return;
        }

        Schema::table('app_payclient_applications', function (Blueprint $table) {
            $table->text('apply_secret')->nullable()->change()->comment('申请密钥');
            $table->text('server_app_secret')->nullable()->change()->comment('服务端API Secret');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('app_payclient_applications')) {
            return;
        }

        DB::statement("ALTER TABLE `app_payclient_applications` MODIFY COLUMN `apply_secret` VARCHAR(255) NULL DEFAULT NULL COMMENT '申请密钥'");
        DB::statement("ALTER TABLE `app_payclient_applications` MODIFY COLUMN `server_app_secret` VARCHAR(255) NULL DEFAULT NULL COMMENT '服务端API Secret'");
    }
};
