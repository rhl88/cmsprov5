<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 代理管理表
 */
return new class extends Migration
{
    protected $table = 'app_cmspro_aistock_proxies';

    public function up()
    {
        Schema::create($this->table, function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->default('')->comment('代理名称');
            $table->tinyInteger('type')->default(1)->comment('代理类型：1=HTTP 2=HTTPS 3=SOCKS5 4=SOCKS4');
            $table->string('host', 255)->comment('代理地址');
            $table->integer('port')->comment('代理端口');
            $table->string('username', 100)->default('')->comment('认证用户名');
            $table->string('password', 255)->default('')->comment('认证密码');
            $table->tinyInteger('status')->default(1)->comment('状态：0=禁用 1=启用');
            $table->tinyInteger('is_alive')->default(1)->comment('是否存活：0=不可用 1=可用');
            $table->integer('fail_count')->default(0)->comment('连续失败次数');
            $table->integer('success_count')->default(0)->comment('成功次数');
            $table->integer('total_count')->default(0)->comment('总使用次数');
            $table->timestamp('last_used_at')->nullable()->comment('最后使用时间');
            $table->timestamp('last_checked_at')->nullable()->comment('最后检测时间');
            $table->integer('avg_response_ms')->default(0)->comment('平均响应时间(毫秒)');
            $table->unsignedTinyInteger('sort')->default(0)->comment('排序');
            $table->string('remark', 500)->default('')->comment('备注');
            $table->datetime('create_time')->nullable()->comment('创建时间');
            $table->datetime('update_time')->nullable()->comment('更新时间');

            $table->index('type');
            $table->index('status');
            $table->index('is_alive');
        });
    }

    public function down()
    {
        Schema::dropIfExists($this->table);
    }
};
