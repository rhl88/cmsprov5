<?php

namespace Tests\Feature;

use App\Models\AdminRole;
use App\Models\AdminUser;
use App\Services\DatabaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * SQL执行器功能测试
 *
 * 覆盖 POST /api/admin/database/execute-sql 接口与 DatabaseService::executeSql：
 * 查询类语句返回结果集、写语句返回影响行数、多语句与空语句拦截、LIMIT 与字面量边界。
 */
class DatabaseExecuteSqlTest extends TestCase
{
    use RefreshDatabase;

    private AdminUser $super;

    protected function setUp(): void
    {
        parent::setUp();

        $this->super = AdminUser::create([
            'username' => 'superadmin',
            'password' => Hash::make('123456'),
            'name' => '超级管理员',
        ]);
        $role = AdminRole::create([
            'name' => '超级管理员',
            'code' => 'super_admin',
            'status' => 1,
        ]);
        $this->super->roles()->attach($role->id);
    }

    /**
     * 执行SELECT查询：返回结果集（type=query），无 LIMIT 时自动包裹子查询限行
     */
    public function test_select_query_returns_result_set(): void
    {
        AdminUser::create([
            'username' => 'user_a',
            'password' => Hash::make('123456'),
            'name' => '用户A',
        ]);

        $response = $this->actingAs($this->super, 'admin')
            ->postJson('/api/admin/database/execute-sql', [
                'sql' => 'SELECT COUNT(*) AS total FROM admin_users',
            ]);

        $response->assertOk();
        $response->assertJsonPath('code', 0);
        $this->assertSame('query', $response->json('data.type'));
        $this->assertSame(2, (int) $response->json('data.rows.0.total'));
        $this->assertContains('total', $response->json('data.columns'));
    }

    /**
     * 执行写语句：返回影响行数（type=execute）并落库生效
     */
    public function test_write_statement_returns_affected_rows(): void
    {
        $response = $this->actingAs($this->super, 'admin')
            ->postJson('/api/admin/database/execute-sql', [
                'sql' => "UPDATE admin_users SET name = '已改名' WHERE username = 'superadmin'",
            ]);

        $response->assertOk();
        $response->assertJsonPath('code', 0);
        $this->assertSame('execute', $response->json('data.type'));
        $this->assertSame(1, (int) $response->json('data.affected'));
        $this->assertSame('已改名', $this->super->refresh()->name);
    }

    /**
     * 多条语句被拒绝：一次只能执行一条SQL语句
     */
    public function test_multiple_statements_are_rejected(): void
    {
        $response = $this->actingAs($this->super, 'admin')
            ->postJson('/api/admin/database/execute-sql', [
                'sql' => 'SELECT 1; SELECT 2',
            ]);

        $response->assertOk();
        $response->assertJsonPath('code', 50001);
        $this->assertStringContainsString('一次只能执行一条SQL语句', (string) $response->json('message'));
    }

    /**
     * 空SQL被拦截：required 校验失败由控制器统一返回 50001
     */
    public function test_empty_sql_is_rejected(): void
    {
        $response = $this->actingAs($this->super, 'admin')
            ->postJson('/api/admin/database/execute-sql', [
                'sql' => '',
            ]);

        $response->assertOk();
        $response->assertJsonPath('code', 50001);
    }

    /**
     * 服务层：SELECT 显式带 LIMIT 时按用户语句执行，不包裹子查询
     */
    public function test_service_respects_explicit_limit(): void
    {
        DB::statement('CREATE TABLE sql_exec_demo (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT)');
        DB::insert('INSERT INTO sql_exec_demo (name) VALUES (?), (?), (?)', ['a', 'b', 'c']);

        $result = app(DatabaseService::class)->executeSql(
            'SELECT * FROM sql_exec_demo ORDER BY id LIMIT 2'
        );

        $this->assertSame('query', $result['type']);
        $this->assertSame(2, $result['row_count']);
        $this->assertFalse($result['truncated']);
        $this->assertSame(['a', 'b'], array_column($result['rows'], 'name'));
    }

    /**
     * 服务层：字符串字面量中的分号不触发多语句拦截
     */
    public function test_service_ignores_semicolon_in_string_literal(): void
    {
        $result = app(DatabaseService::class)->executeSql(
            "SELECT 'a;b' AS v"
        );

        $this->assertSame('query', $result['type']);
        $this->assertSame('a;b', $result['rows'][0]['v']);
    }
}
