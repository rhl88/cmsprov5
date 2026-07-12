<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_petgarden_settings')) {
            return;
        }

        Schema::create('app_cmspro_petgarden_settings', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('setting_key', 50)->unique()->comment('设置键');
            $table->text('setting_value')->nullable()->comment('设置值');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');
        });

        DB::statement("ALTER TABLE `app_cmspro_petgarden_settings` COMMENT '应用设置表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_petgarden_settings');
    }
};
