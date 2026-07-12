<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_forum_follows')) {
            return;
        }

        Schema::create('app_cmspro_forum_follows', function (Blueprint $table) {
            $table->unsignedBigInteger('id', true)->comment('主键ID');
            $table->unsignedBigInteger('user_id')->comment('关注者ID');
            $table->unsignedBigInteger('followable_id')->comment('被关注目标ID');
            $table->string('followable_type', 30)->comment('目标类型：user/category/tag');
            $table->timestamp('create_time')->nullable()->comment('创建时间');

            $table->index('user_id', 'idx_user_id');
            $table->index(['followable_id', 'followable_type'], 'idx_followable');
            $table->unique(['user_id', 'followable_id', 'followable_type'], 'uk_user_followable');
        });

        DB::statement("ALTER TABLE `app_cmspro_forum_follows` COMMENT '关注表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_forum_follows');
    }
};
