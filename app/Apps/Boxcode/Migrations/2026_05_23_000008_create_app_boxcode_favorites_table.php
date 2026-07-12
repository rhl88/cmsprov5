<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_boxcode_favorites')) {
            return;
        }

        Schema::create('app_boxcode_favorites', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->unsignedBigInteger('software_id')->comment('软件ID，关联app_boxcode_software表');
            $table->unsignedBigInteger('user_id')->comment('用户ID');
            $table->timestamp('create_time')->nullable()->useCurrent()->comment('创建时间');
            $table->unique(['software_id', 'user_id']);
        });
        DB::statement("ALTER TABLE `app_boxcode_favorites` COMMENT '软件仓库-收藏表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_boxcode_favorites');
    }
};
