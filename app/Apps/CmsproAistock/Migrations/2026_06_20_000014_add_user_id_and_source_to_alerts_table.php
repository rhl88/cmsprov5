<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 异动消息表 - 新增 user_id 和 source 字段
 * user_id=0 表示后台添加的全局消息（所有用户可见）
 * user_id>0 表示用户自行添加的私有消息（仅自己可见）
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_cmspro_aistock_alerts', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->default(0)->after('id')->comment('用户ID：0-后台全局消息，>0-用户私有消息');
            $table->string('source', 20)->default('system')->after('user_id')->comment('来源：system-系统监控 admin-后台手动 user-用户手动');
        });

        // 为已有数据设置默认值
        DB::table('app_cmspro_aistock_alerts')->where('user_id', 0)->update(['source' => 'system']);

        // 添加索引
        Schema::table('app_cmspro_aistock_alerts', function (Blueprint $table) {
            $table->index('user_id', 'idx_user_id');
        });
    }

    public function down(): void
    {
        Schema::table('app_cmspro_aistock_alerts', function (Blueprint $table) {
            $table->dropIndex('idx_user_id');
            $table->dropColumn(['user_id', 'source']);
        });
    }
};
