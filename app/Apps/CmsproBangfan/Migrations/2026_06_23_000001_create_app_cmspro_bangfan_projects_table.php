<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_bangfan_projects')) {
            return;
        }

        Schema::create('app_cmspro_bangfan_projects', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('name')->comment('项目名称');
            $table->string('pinyin')->default('')->comment('拼音/英文标注');
            $table->string('domain')->comment('域名');
            $table->string('tagline')->comment('标语');
            $table->text('description')->comment('描述');
            $table->string('href')->default('')->comment('访问链接');
            $table->string('icon', 50)->default('Package')->comment('图标名称');
            $table->string('platforms')->default('')->comment('覆盖平台，逗号分隔，如PC,移动,Web');
            $table->unsignedTinyInteger('status')->default(1)->comment('状态：0-敬请期待 1-已上线');
            $table->unsignedTinyInteger('featured')->default(0)->comment('是否精选：0-否 1-是');
            $table->integer('sort')->default(0)->comment('排序值，越小越靠前');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->index('status');
            $table->index('sort');
        });

        DB::statement("ALTER TABLE `app_cmspro_bangfan_projects` COMMENT '邦.藩项目表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_bangfan_projects');
    }
};
