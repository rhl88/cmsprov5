<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_boxcode_tags')) {
            return;
        }

        Schema::create('app_boxcode_tags', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('name', 50)->unique()->comment('标签名称（唯一）');
            $table->string('slug', 50)->unique()->comment('URL友好标识（唯一）');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');
        });
        DB::statement("ALTER TABLE `app_boxcode_tags` COMMENT '软件仓库-标签表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_boxcode_tags');
    }
};
