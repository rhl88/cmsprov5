<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_iplocation_logs')) {
            return;
        }

        Schema::create('app_cmspro_iplocation_logs', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('ip', 45)->notNull()->comment('查询的IP地址');
            $table->string('country', 50)->default('')->comment('国家');
            $table->string('region', 50)->default('')->comment('区域');
            $table->string('province', 50)->default('')->comment('省份');
            $table->string('city', 50)->default('')->comment('城市');
            $table->string('isp', 50)->default('')->comment('运营商');
            $table->string('version', 10)->default('')->comment('IP版本：IPv4/IPv6');
            $table->string('source', 50)->default('')->comment('查询来源，如应用ID');
            $table->unsignedBigInteger('user_id')->nullable()->comment('操作用户ID');
            $table->timestamp('create_time')->nullable()->comment('创建时间');

            $table->index('ip');
            $table->index('create_time');
            $table->index('source');
        });

        DB::statement("ALTER TABLE `app_cmspro_iplocation_logs` COMMENT 'IP归属地查询日志表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_iplocation_logs');
    }
};
