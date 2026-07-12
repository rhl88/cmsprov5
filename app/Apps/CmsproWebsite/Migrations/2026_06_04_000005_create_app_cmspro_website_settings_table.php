<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_cmspro_website_settings')) {
            return;
        }

        Schema::create('app_cmspro_website_settings', function (Blueprint $table) {
            $table->bigIncrements('id')->comment('主键ID');
            $table->string('group', 50)->comment('配置组：company-公司信息 contact-联系方式 home-首页配置 seo-SEO设置');
            $table->string('key', 50)->comment('配置键');
            $table->text('value')->nullable()->comment('配置值');
            $table->string('type', 20)->default('text')->comment('值类型：text/textarea/image/switch');
            $table->timestamp('create_time')->nullable()->comment('创建时间');
            $table->timestamp('update_time')->nullable()->comment('更新时间');

            $table->unique(['group', 'key'], 'uniq_group_key');
        });

        DB::statement("ALTER TABLE `app_cmspro_website_settings` COMMENT '企业官网设置表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_website_settings');
    }
};
