<?php

namespace Tests\Apps\CmsproShudong\Feature;

use Illuminate\Support\Facades\Schema;
use Tests\Apps\CmsproShudong\TestCase;

/**
 * 初爱树洞迁移测试
 * 验证 13 张表结构创建正确，且默认分类种子数据写入成功
 */
class MigrationTest extends TestCase
{
    /**
     * 验证 13 张树洞表全部存在
     */
    public function test_all_13_tables_exist(): void
    {
        $tables = [
            'app_cmspro_shudong_categories',
            'app_cmspro_shudong_secrets',
            'app_cmspro_shudong_replies',
            'app_cmspro_shudong_hugs',
            'app_cmspro_shudong_tags',
            'app_cmspro_shudong_secret_tags',
            'app_cmspro_shudong_favorites',
            'app_cmspro_shudong_reports',
            'app_cmspro_shudong_conversations',
            'app_cmspro_shudong_messages',
            'app_cmspro_shudong_visitors',
            'app_cmspro_shudong_bans',
            'app_cmspro_shudong_tokens',
        ];

        foreach ($tables as $table) {
            $this->assertTrue(
                Schema::hasTable($table),
                "表 {$table} 应存在"
            );
        }
    }

    /**
     * 验证树洞主体表包含规格文档 4.2.2 定义的全部字段
     */
    public function test_secrets_table_has_all_required_columns(): void
    {
        $required = [
            'id', 'category_id', 'user_id', 'visitor_id', 'author_name',
            'is_anonymous', 'title', 'content', 'images',
            'location_lat', 'location_lng', 'location_city',
            'hug_count', 'reply_count', 'favorite_count', 'view_count',
            'reveal_at', 'is_revealed', 'is_featured',
            'audit_status', 'audit_reason', 'audited_at', 'audited_by',
            'ip', 'ip_location', 'status', 'create_time', 'update_time',
        ];

        foreach ($required as $col) {
            $this->assertTrue(
                Schema::hasColumn('app_cmspro_shudong_secrets', $col),
                "secrets 表应包含字段 {$col}"
            );
        }
    }

    /**
     * 验证默认分类种子数据写入成功
     */
    public function test_default_categories_seeded(): void
    {
        $this->assertDatabaseCount('app_cmspro_shudong_categories', 3);
        $this->assertDatabaseHas('app_cmspro_shudong_categories', ['slug' => 'secret-love']);
    }
}
