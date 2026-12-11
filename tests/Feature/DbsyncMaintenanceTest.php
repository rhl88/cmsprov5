<?php

namespace Tests\Feature;

use App\Apps\CmsproDevtool\Services\DbsyncState;
use App\Enums\Status;
use App\Http\Middleware\DbsyncMaintenance;
use App\Models\AdminRole;
use App\Models\AdminUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

/**
 * 正式库同步维护中间件测试
 *
 * 覆盖放行矩阵：前台 503、后台仅超管、登录页/静态资源放行、JSON 503。
 */
class DbsyncMaintenanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        DbsyncState::finish();
    }

    protected function tearDown(): void
    {
        DbsyncState::finish();
        Auth::forgetGuards();

        parent::tearDown();
    }

    private function makeAdmin(bool $super): AdminUser
    {
        $admin = AdminUser::create([
            'username' => 'admin_' . uniqid(),
            'password' => bcrypt('password'),
            'name' => $super ? '超管' : '普通管理员',
            'status' => 1,
        ]);

        if ($super) {
            $role = AdminRole::firstOrCreate(
                ['code' => 'super_admin'],
                [
                    'name' => '超级管理员',
                    'description' => '系统内置超级管理员',
                    'parent_id' => 0,
                    'sort' => 0,
                    'status' => Status::ENABLED,
                ]
            );
            $admin->roles()->attach($role->id);
        }

        return $admin;
    }

    private function request(string $uri, ?AdminUser $user = null, bool $json = false): Request
    {
        $server = $json ? ['HTTP_ACCEPT' => 'application/json'] : [];
        $request = Request::create($uri, 'GET', [], [], [], $server);
        $request->setLaravelSession(app('session')->driver());

        if ($user !== null) {
            Auth::guard('admin')->setUser($user);
        }

        return $request;
    }

    private function handle(Request $request)
    {
        return (new DbsyncMaintenance())->handle($request, fn () => response('ok'));
    }

    public function test_中间件已注册到web与api中间件组(): void
    {
        $groups = app('router')->getMiddlewareGroups();

        $this->assertContains(DbsyncMaintenance::class, $groups['web'] ?? []);
        $this->assertContains(DbsyncMaintenance::class, $groups['api'] ?? []);
    }

    public function test_无锁时所有请求放行(): void
    {
        $this->assertSame('ok', $this->handle($this->request('/user/index'))->getContent());
        $this->assertSame('ok', $this->handle($this->request('/admin/dashboard'))->getContent());
    }

    public function test_锁存在时前台返回503(): void
    {
        DbsyncState::start(['task_id' => 9]);

        $response = $this->handle($this->request('/user/index'));

        $this->assertSame(503, $response->getStatusCode());
        $this->assertStringContainsString('测试环境数据同步中', $response->getContent());
    }

    public function test_锁存在时后台未登录返回503(): void
    {
        DbsyncState::start(['task_id' => 9]);

        $this->assertSame(503, $this->handle($this->request('/admin/dashboard'))->getStatusCode());
    }

    public function test_锁存在时后台普通管理员返回503(): void
    {
        DbsyncState::start(['task_id' => 9]);

        $response = $this->handle($this->request('/admin/dashboard', $this->makeAdmin(false)));

        $this->assertSame(503, $response->getStatusCode());
    }

    public function test_锁存在时后台超管放行(): void
    {
        DbsyncState::start(['task_id' => 9]);

        $response = $this->handle($this->request('/admin/dashboard', $this->makeAdmin(true)));

        $this->assertSame('ok', $response->getContent());
    }

    public function test_锁存在时后台登录页放行(): void
    {
        DbsyncState::start(['task_id' => 9]);

        $this->assertSame('ok', $this->handle($this->request('/admin/login'))->getContent());
    }

    public function test_锁存在时静态资源放行(): void
    {
        DbsyncState::start(['task_id' => 9]);

        $this->assertSame('ok', $this->handle($this->request('/Admin/css/admin.css'))->getContent());
        $this->assertSame('ok', $this->handle($this->request('/CmsProUi/component/layui/layui.js'))->getContent());
        $this->assertSame('ok', $this->handle($this->request('/favicon.ico'))->getContent());
    }

    public function test_锁存在时前台接口返回json五零三(): void
    {
        DbsyncState::start(['task_id' => 9]);

        $response = $this->handle($this->request('/api/user/profile', null, true));

        $this->assertSame(503, $response->getStatusCode());
        $this->assertStringContainsString('"code":50301', $response->getContent());
    }

    public function test_删除锁后恢复正常(): void
    {
        DbsyncState::start(['task_id' => 9]);
        DbsyncState::finish();

        $this->assertSame('ok', $this->handle($this->request('/user/index'))->getContent());
    }
}
