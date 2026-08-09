<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_freebuffproxy_model_quota')) {
            return;
        }

        Schema::create('app_cmspro_freebuffproxy_model_quota', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('account_id')->comment('账号ID');
            $table->string('model_id', 100)->comment('模型ID');
            $table->string('quota_date', 10)->comment('配额日期（太平洋时区 YYYY-MM-DD）');
            $table->unsignedInteger('used_count')->default(0)->comment('当日已用次数');
            $table->timestamp('create_time')->nullable()->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');

            $table->unique(['account_id', 'model_id', 'quota_date'], 'uk_account_model_date');
            $table->index('quota_date', 'idx_quota_date');
        });

        $driver = Schema::getConnection()->getDriverName();
        if ($driver !== 'sqlite') {
            DB::statement("ALTER TABLE app_cmspro_freebuffproxy_model_quota COMMENT '账号-模型每日配额记录'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_freebuffproxy_model_quota');
    }
};
