<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_freebuffproxy_accounts')) {
            return;
        }

        Schema::create('app_cmspro_freebuffproxy_accounts', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('name', 100)->comment('账号备注名');
            $table->text('token')->comment('Freebuff 云端 token');
            $table->string('user_id', 100)->nullable()->comment('Freebuff 用户ID（x-freebuff-acting-user-id）');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：1=启用 0=禁用 3=登录失效');
            $table->unsignedTinyInteger('priority')->default(0)->comment('优先级：值越大越优先');
            $table->unsignedInteger('call_count')->default(0)->comment('累计调用次数（轮询依据）');
            $table->string('slot_instance_id', 100)->nullable()->comment('当前槽位会话实例ID');
            $table->dateTime('slot_created_at')->nullable()->comment('槽位创建时间');
            $table->dateTime('slot_expires_at')->nullable()->comment('槽位到期时间');
            $table->unsignedInteger('streak')->nullable()->comment('连续使用天数（云端 streak）');
            $table->dateTime('streak_checked_at')->nullable()->comment('streak 最近查询时间');
            $table->dateTime('last_used_at')->nullable()->comment('最后使用时间');
            $table->dateTime('auth_time')->nullable()->comment('token 授权时间');
            $table->timestamp('create_time')->nullable()->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');

            $table->index('status', 'idx_status');
            $table->index('priority', 'idx_priority');
            $table->index('slot_expires_at', 'idx_slot_expires_at');
        });

        $driver = Schema::getConnection()->getDriverName();
        if ($driver !== 'sqlite') {
            DB::statement("ALTER TABLE app_cmspro_freebuffproxy_accounts COMMENT 'Freebuff 账号表'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_freebuffproxy_accounts');
    }
};
