<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

/**
 * 修改代理表时间字段类型：unsignedInteger → datetime
 */
return new class extends Migration
{
    protected $table = 'app_cmspro_aistock_proxies';

    public function up()
    {
        // 先将旧数据中的 0 值更新为 NULL，避免类型转换失败
        DB::table($this->table)->where('create_time', 0)->update(['create_time' => null]);
        DB::table($this->table)->where('update_time', 0)->update(['update_time' => null]);

        Schema::table($this->table, function (Blueprint $table) {
            $table->datetime('create_time')->nullable()->comment('创建时间')->change();
            $table->datetime('update_time')->nullable()->comment('更新时间')->change();
        });
    }

    public function down()
    {
        Schema::table($this->table, function (Blueprint $table) {
            $table->unsignedInteger('create_time')->default(0)->change();
            $table->unsignedInteger('update_time')->default(0)->change();
        });
    }
};
