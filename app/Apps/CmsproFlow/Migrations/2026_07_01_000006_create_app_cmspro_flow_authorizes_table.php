<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_flow_authorizes')) {
            return;
        }

        Schema::create('app_cmspro_flow_authorizes', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('user_id')->default(0)->comment('用户ID');
            $table->unsignedTinyInteger('level')->default(1)->comment('授权等级');
            $table->string('secret_key', 100)->default('')->comment('WS鉴权密钥');
            $table->timestamp('end_time')->nullable()->comment('到期时间');
            $table->string('win_machine', 255)->default('')->comment('Win客户端物理机绑定标识');
            $table->string('linux_machine', 255)->default('')->comment('Linux客户端物理机绑定标识');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('user_id');
            $table->index('secret_key');
        });

        DB::statement("ALTER TABLE `app_cmspro_flow_authorizes` COMMENT '工作流-用户授权表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_flow_authorizes');
    }
};
