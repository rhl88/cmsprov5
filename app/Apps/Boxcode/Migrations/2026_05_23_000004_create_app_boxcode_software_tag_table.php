<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('app_boxcode_software_tag')) {
            return;
        }

        Schema::create('app_boxcode_software_tag', function (Blueprint $table) {
            $table->unsignedBigInteger('software_id')->comment('软件ID，关联app_boxcode_software表');
            $table->unsignedBigInteger('tag_id')->comment('标签ID，关联app_boxcode_tags表');
            $table->primary(['software_id', 'tag_id']);
        });
        DB::statement("ALTER TABLE `app_boxcode_software_tag` COMMENT '软件仓库-软件标签关联表'");
    }

    public function down(): void
    {
        Schema::dropIfExists('app_boxcode_software_tag');
    }
};
