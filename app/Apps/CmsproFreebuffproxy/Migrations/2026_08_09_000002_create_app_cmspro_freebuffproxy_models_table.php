<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_freebuffproxy_models')) {
            return;
        }

        Schema::create('app_cmspro_freebuffproxy_models', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('model_id', 100)->comment('模型标识（如 deepseek/deepseek-v4-flash）');
            $table->string('model_name', 100)->comment('模型显示名（对外别名）');
            $table->string('provider', 50)->nullable()->comment('模型提供方');
            $table->unsignedTinyInteger('is_active')->default(1)->comment('是否启用：1=是 0=否');
            $table->unsignedInteger('sort')->default(0)->comment('排序权重');
            $table->timestamp('create_time')->nullable()->useCurrent()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->useCurrentOnUpdate()->comment('更新时间');

            $table->unique('model_id', 'uk_model_id');
            $table->index('is_active', 'idx_is_active');
        });

        $driver = Schema::getConnection()->getDriverName();
        if ($driver !== 'sqlite') {
            DB::statement("ALTER TABLE app_cmspro_freebuffproxy_models COMMENT 'Freebuff 模型缓存表'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_freebuffproxy_models');
    }
};
