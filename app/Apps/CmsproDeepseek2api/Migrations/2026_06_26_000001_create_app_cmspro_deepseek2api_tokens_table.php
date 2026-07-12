<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_deepseek2api_tokens')) {
            return;
        }

        Schema::create('app_cmspro_deepseek2api_tokens', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('account', 100)->comment('关联账号');
            $table->text('token')->comment('userToken JWT');
            $table->dateTime('expires_at')->nullable()->comment('过期时间');
            $table->unsignedTinyInteger('is_valid')->default(1)->comment('是否有效：0-无效 1-有效');
            $table->dateTime('last_used_at')->nullable()->comment('最后使用时间');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('account');
            $table->index('is_valid');
        });

        DB::statement("ALTER TABLE `app_cmspro_deepseek2api_tokens` COMMENT 'DeepSeek2API Token 表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_deepseek2api_tokens');
    }
};
