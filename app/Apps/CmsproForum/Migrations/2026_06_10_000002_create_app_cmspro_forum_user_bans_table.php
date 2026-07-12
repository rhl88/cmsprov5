<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_cmspro_forum_user_bans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index()->comment('被禁言用户ID');
            $table->unsignedBigInteger('admin_id')->default(0)->comment('操作管理员ID');
            $table->string('reason', 500)->default('')->comment('禁言原因');
            $table->timestamp('expired_at')->nullable()->comment('禁言到期时间，null表示永久');
            $table->timestamps();

            $table->index('expired_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_forum_user_bans');
    }
};
