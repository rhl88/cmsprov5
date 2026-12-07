<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // 根路由渲染 home-disabled 视图时查询 admin_menus 等系统核心表，
        // SQLite 内存测试库默认无表，此处执行框架核心迁移建表（幂等）。
        $migration = require base_path('database/migrations/2026_05_28_000000_create_system_core_tables.php');
        if (is_object($migration) && method_exists($migration, 'up')) {
            $migration->up();
        }
    }

    /**
     * 冒烟测试：框架可正常启动并处理 HTTP 请求。
     *
     * 测试库为空库，无启用的前端应用注册首页路由，
     * 根路径命中 routes/web.php 的官网兜底路由（home.disabled），设计行为返回 200（正常兜底页，非故障态）。
     * 本用例验证的是完整请求链路（路由 → 视图渲染）不抛异常。
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('暂无前端服务', false);
    }
}
