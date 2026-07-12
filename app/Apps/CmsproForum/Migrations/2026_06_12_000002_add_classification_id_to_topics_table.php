<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('app_cmspro_forum_topics', function (Blueprint $table) {
            $table->unsignedBigInteger('classification_id')->nullable()->after('category_id')->comment('版块分类ID');
            $table->index('classification_id', 'idx_classification_id');
        });
    }

    public function down(): void
    {
        Schema::table('app_cmspro_forum_topics', function (Blueprint $table) {
            $table->dropIndex('idx_classification_id');
            $table->dropColumn('classification_id');
        });
    }
};
