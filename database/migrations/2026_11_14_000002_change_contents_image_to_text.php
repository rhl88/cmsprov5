<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 内容封面图支持多张图片：多图以逗号分隔 URL 存储，VARCHAR(255) 容量不足
 * （约 3-4 张图片地址即超长），将 contents.image 升级为 TEXT。
 *
 * 幂等：按 INFORMATION_SCHEMA 实际字段类型判断，已是 TEXT 时跳过。
 */
return new class extends Migration
{
    public function up(): void
    {
        // INFORMATION_SCHEMA 为 MySQL 专有系统视图，sqlite（测试库）等驱动直接跳过
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        if (!Schema::hasTable('contents') || !Schema::hasColumn('contents', 'image')) {
            return;
        }

        if ($this->columnDataType('contents', 'image') !== 'varchar') {
            return;
        }

        Schema::table('contents', function (Blueprint $table) {
            $table->text('image')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }

        if (!Schema::hasTable('contents') || !Schema::hasColumn('contents', 'image')) {
            return;
        }

        if ($this->columnDataType('contents', 'image') !== 'text') {
            return;
        }

        // 多图数据（逗号分隔）超出 VARCHAR(255) 无法降级保留，回滚前清空超长数据
        DB::table('contents')
            ->whereNotNull('image')
            ->whereRaw('CHAR_LENGTH(image) > 255')
            ->update(['image' => null]);

        Schema::table('contents', function (Blueprint $table) {
            $table->string('image', 255)->nullable()->change();
        });
    }

    /**
     * 查询字段当前的数据类型（如 varchar / text），字段不存在时返回 null。
     */
    private function columnDataType(string $table, string $column): ?string
    {
        $row = DB::selectOne(
            'SELECT DATA_TYPE FROM INFORMATION_SCHEMA.COLUMNS '
            . 'WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$table, $column]
        );

        return $row?->DATA_TYPE;
    }
};
