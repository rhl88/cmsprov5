<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_videoanalysis_asr_configs')) {
            return;
        }

        Schema::create('app_cmspro_videoanalysis_asr_configs', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('api_url', 500)->default('http://127.0.0.1:8000')->comment('ASR服务地址（不含/transcribe后缀）');
            $table->string('model_name', 50)->default('medium')->comment('转写模型：tiny/base/small/medium/large-v3');
            $table->boolean('vad_filter')->default(true)->comment('VAD静音过滤');
            $table->unsignedTinyInteger('beam_size')->default(5)->comment('推理精度1-10');
            $table->string('language', 10)->default('zh')->comment('语言代码');
            $table->unsignedInteger('timeout')->default(300)->comment('请求超时秒数');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-禁用 1-启用');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');
        });

        DB::statement("ALTER TABLE `app_cmspro_videoanalysis_asr_configs` COMMENT 'ASR语音识别配置表'");

        // 初始化默认配置行（单行配置，固定 id=1）
        DB::table('app_cmspro_videoanalysis_asr_configs')->insert([
            'id'         => 1,
            'api_url'    => 'http://127.0.0.1:8000',
            'model_name' => 'medium',
            'vad_filter' => 1,
            'beam_size'  => 5,
            'language'   => 'zh',
            'timeout'    => 300,
            'status'     => 1,
            'create_time' => now(),
            'update_time' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_videoanalysis_asr_configs');
    }
};
