<?php

namespace Tests\Unit\CmsproAistock;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * AI选股测试基类
 * 手动创建应用表结构，兼容 SQLite 内存数据库
 */
abstract class AistockTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->createAllTables();
    }

    protected function tearDown(): void
    {
        $this->cleanAistockData();
        parent::tearDown();
    }

    /**
     * 创建所有表（系统核心表 + AI选股应用表）
     */
    protected function createAllTables(): void
    {
        $this->createSystemTables();
        $this->createAistockTables();
    }

    /**
     * 清理AI选股相关表数据
     */
    protected function cleanAistockData(): void
    {
        $tables = [
            'app_cmspro_aistock_daily_summaries',
            'app_cmspro_aistock_alerts',
            'app_cmspro_aistock_stock_pool',
            'app_cmspro_aistock_hot_topics',
            'app_cmspro_aistock_raw_data',
            'app_cmspro_aistock_crawl_tasks',
            'app_cmspro_aistock_keywords',
            'app_cmspro_aistock_platforms',
            'config_items',
            'config_groups',
        ];

        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->truncate();
            }
        }
    }

    /**
     * 创建系统核心表（兼容 SQLite 内存数据库）
     */
    protected function createSystemTables(): void
    {
        // 配置分组表
        if (!Schema::hasTable('config_groups')) {
            Schema::create('config_groups', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->string('name', 50);
                $table->string('code', 50)->unique();
                $table->string('app_id', 50)->nullable();
                $table->unsignedInteger('sort')->default(0);
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        // 配置项表
        if (!Schema::hasTable('config_items')) {
            Schema::create('config_items', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('group_id');
                $table->string('name', 100);
                $table->string('code', 100);
                $table->text('value')->nullable();
                $table->string('type', 20)->default('text');
                $table->text('options')->nullable();
                $table->string('tips', 255)->nullable();
                $table->unsignedInteger('sort')->default(0);
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
                $table->unique(['group_id', 'code']);
            });
        }
    }

    /**
     * 创建AI选股应用表（兼容 SQLite 内存数据库）
     */
    protected function createAistockTables(): void
    {
        // 采集平台表
        if (!Schema::hasTable('app_cmspro_aistock_platforms')) {
            Schema::create('app_cmspro_aistock_platforms', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->string('name', 50);
                $table->string('code', 50);
                $table->unsignedTinyInteger('type')->default(1);
                $table->string('api_url', 500)->nullable();
                $table->string('api_method', 10)->default('GET');
                $table->text('api_headers')->nullable();
                $table->text('api_params')->nullable();
                $table->text('parse_rule')->nullable();
                $table->integer('crawl_interval')->default(30);
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('last_crawled_at')->nullable();
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        // 采集关键词表
        if (!Schema::hasTable('app_cmspro_aistock_keywords')) {
            Schema::create('app_cmspro_aistock_keywords', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->string('keyword', 100);
                $table->string('category', 50)->default('');
                $table->string('platform_ids', 255)->default('');
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        // 采集任务日志表
        if (!Schema::hasTable('app_cmspro_aistock_crawl_tasks')) {
            Schema::create('app_cmspro_aistock_crawl_tasks', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('platform_id')->default(0);
                $table->string('platform_name', 50)->default('');
                $table->string('keyword', 100)->default('');
                $table->unsignedTinyInteger('status')->default(0);
                $table->string('request_url', 500)->default('');
                $table->integer('response_code')->default(0);
                $table->integer('data_count')->default(0);
                $table->text('error_message')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('finished_at')->nullable();
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        // 原始采集数据表
        if (!Schema::hasTable('app_cmspro_aistock_raw_data')) {
            Schema::create('app_cmspro_aistock_raw_data', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('platform_id')->default(0);
                $table->string('platform_name', 50)->default('');
                $table->string('keyword', 100)->default('');
                $table->string('title', 500)->default('');
                $table->text('content')->nullable();
                $table->string('source_url', 500)->default('');
                $table->timestamp('published_at')->nullable();
                $table->longText('raw_response')->nullable();
                $table->unsignedTinyInteger('is_analyzed')->default(0);
                $table->unsignedBigInteger('crawl_task_id')->default(0);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        // 热点排名表
        if (!Schema::hasTable('app_cmspro_aistock_hot_topics')) {
            Schema::create('app_cmspro_aistock_hot_topics', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->string('title', 200);
                $table->string('concept', 100)->default('');
                $table->integer('heat_score')->default(0);
                $table->string('stock_codes', 1000)->default('');
                $table->integer('source_count')->default(0);
                $table->text('analysis_result')->nullable();
                $table->date('analysis_date');
                $table->integer('rank')->default(0);
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        // 个股池表
        if (!Schema::hasTable('app_cmspro_aistock_stock_pool')) {
            Schema::create('app_cmspro_aistock_stock_pool', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->string('stock_code', 10);
                $table->string('stock_name', 50)->default('');
                $table->string('concept', 100)->default('');
                $table->integer('heat_score')->default(0);
                $table->string('source', 50)->default('ai');
                $table->text('ai_reason')->nullable();
                $table->unsignedTinyInteger('is_monitoring')->default(1);
                $table->unsignedTinyInteger('status')->default(1);
                $table->date('in_pool_date');
                $table->date('out_pool_date')->nullable();
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        // 异动消息表
        if (!Schema::hasTable('app_cmspro_aistock_alerts')) {
            Schema::create('app_cmspro_aistock_alerts', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->string('stock_code', 10);
                $table->string('stock_name', 50)->default('');
                $table->unsignedTinyInteger('alert_type')->default(1);
                $table->string('title', 200)->default('');
                $table->text('content')->nullable();
                $table->unsignedTinyInteger('alert_level')->default(1);
                $table->unsignedTinyInteger('is_read')->default(0);
                $table->timestamp('alert_time')->nullable();
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        // 午盘总结表
        if (!Schema::hasTable('app_cmspro_aistock_daily_summaries')) {
            Schema::create('app_cmspro_aistock_daily_summaries', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->date('summary_date');
                $table->string('market_direction', 50)->default('');
                $table->text('ai_analysis')->nullable();
                $table->text('human_comment')->nullable();
                $table->string('hot_concepts', 500)->default('');
                $table->text('risk_warning')->nullable();
                $table->unsignedTinyInteger('status')->default(0);
                $table->unsignedBigInteger('author_id')->default(0);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }
    }

    // ========== 辅助方法：创建测试数据 ==========

    protected function createPlatform(array $overrides = []): \App\Apps\CmsproAistock\Models\Platform
    {
        return \App\Apps\CmsproAistock\Models\Platform::create(array_merge([
            'name' => '测试平台' . uniqid(),
            'code' => 'test_' . uniqid(),
            'type' => 1,
            'api_url' => 'https://example.com/api',
            'api_method' => 'GET',
            'crawl_interval' => 30,
            'status' => 1,
        ], $overrides));
    }

    protected function createKeyword(array $overrides = []): \App\Apps\CmsproAistock\Models\Keyword
    {
        return \App\Apps\CmsproAistock\Models\Keyword::create(array_merge([
            'keyword' => '测试关键词' . uniqid(),
            'category' => '行业',
            'platform_ids' => '',
            'status' => 1,
        ], $overrides));
    }

    protected function createRawData(array $overrides = []): \App\Apps\CmsproAistock\Models\RawData
    {
        return \App\Apps\CmsproAistock\Models\RawData::create(array_merge([
            'platform_id' => 0,
            'platform_name' => '测试平台',
            'keyword' => '新能源汽车',
            'title' => '测试标题' . uniqid(),
            'content' => '测试内容',
            'source_url' => 'https://example.com/1',
            'is_analyzed' => 0,
            'crawl_task_id' => 0,
        ], $overrides));
    }

    protected function createHotTopic(array $overrides = []): \App\Apps\CmsproAistock\Models\HotTopic
    {
        return \App\Apps\CmsproAistock\Models\HotTopic::create(array_merge([
            'title' => '测试热点' . uniqid(),
            'concept' => '新能源',
            'heat_score' => 80,
            'stock_codes' => '300750,002594',
            'source_count' => 10,
            'analysis_result' => '测试分析结果',
            'analysis_date' => now()->format('Y-m-d'),
            'rank' => 1,
            'status' => 1,
        ], $overrides));
    }

    protected function createStockPool(array $overrides = []): \App\Apps\CmsproAistock\Models\StockPool
    {
        return \App\Apps\CmsproAistock\Models\StockPool::create(array_merge([
            'stock_code' => str_pad((string) rand(1, 999999), 6, '0', STR_PAD_LEFT),
            'stock_name' => '测试股票' . uniqid(),
            'concept' => '新能源',
            'heat_score' => 75,
            'source' => 'ai',
            'ai_reason' => '测试理由',
            'is_monitoring' => 1,
            'status' => 1,
            'in_pool_date' => now()->format('Y-m-d'),
        ], $overrides));
    }

    protected function createAlert(array $overrides = []): \App\Apps\CmsproAistock\Models\Alert
    {
        return \App\Apps\CmsproAistock\Models\Alert::create(array_merge([
            'stock_code' => '300750',
            'stock_name' => '宁德时代',
            'alert_type' => 1,
            'title' => '测试异动' . uniqid(),
            'content' => '测试异动内容',
            'alert_level' => 1,
            'is_read' => 0,
            'alert_time' => now(),
        ], $overrides));
    }

    protected function createDailySummary(array $overrides = []): \App\Apps\CmsproAistock\Models\DailySummary
    {
        return \App\Apps\CmsproAistock\Models\DailySummary::create(array_merge([
            'summary_date' => now()->format('Y-m-d'),
            'market_direction' => '震荡上行',
            'ai_analysis' => '测试AI分析内容',
            'human_comment' => '测试人工点评',
            'hot_concepts' => '新能源,人工智能',
            'risk_warning' => '测试风险提示',
            'status' => 0,
            'author_id' => 0,
        ], $overrides));
    }

    protected function createConfigItem(string $name, string $value, int $groupId = 0): \App\Models\ConfigItem
    {
        return \App\Models\ConfigItem::create([
            'group_id' => $groupId,
            'name' => $name,
            'code' => 'app_cmspro_aistock_' . $name,
            'value' => $value,
            'type' => 'text',
            'sort' => 0,
            'status' => 1,
        ]);
    }
}
