<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_diandian_share_records')) {
            return;
        }

        Schema::create('app_cmspro_diandian_share_records', function (Blueprint $table) {
            $table->unsignedBigInteger('id', true)->comment('主键ID');
            $table->string('share_id', 50)->unique('share_id')->comment('分享唯一ID');
            $table->unsignedBigInteger('sharer_id')->comment('分享者用户ID');
            $table->unsignedBigInteger('invitee_id')->nullable()->comment('被邀请者用户ID');
            $table->timestamp('share_time')->nullable()->comment('分享时间');
            $table->timestamp('invite_time')->nullable()->comment('被邀请时间');
            $table->string('status', 20)->default('pending')->comment('状态：pending-待完成 completed-已完成');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('sharer_id', 'idx_sharer_id');
            $table->index('invitee_id', 'idx_invitee_id');

            $table->foreign('sharer_id')->references('id')->on('app_cmspro_diandian_users')->onDelete('cascade');
            $table->foreign('invitee_id')->references('id')->on('app_cmspro_diandian_users')->onDelete('set null');
        });

        DB::statement("ALTER TABLE `app_cmspro_diandian_share_records` COMMENT '点点星球-分享记录表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_diandian_share_records');
    }
};
