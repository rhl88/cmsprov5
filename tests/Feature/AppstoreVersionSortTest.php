<?php

namespace Tests\Feature;

use App\Apps\Appstore\Controllers\MarketApiController;
use App\Apps\Appstore\Models\MarketApp;
use App\Apps\Appstore\Models\MarketAppVersion;
use App\Apps\Cmsprohome\Controllers\AppController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Tests\TestCase;

/**
 * 应用市场时间排序测试：更新时间以关联 app_appstore_versions 版本表最新版本 update_time 为准
 */
class AppstoreVersionSortTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->createTables();
    }

    protected function createTables(): void
    {
        if (!Schema::hasTable('app_appstore_categories')) {
            Schema::create('app_appstore_categories', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->string('name', 50);
                $table->string('code', 50)->unique();
                $table->string('icon', 255)->nullable();
                $table->unsignedInteger('sort')->default(0);
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        if (!Schema::hasTable('app_appstore_apps')) {
            Schema::create('app_appstore_apps', function ($table) {
                $table->bigIncrements('id');
                $table->string('app_id', 64)->unique();
                $table->string('name', 100);
                $table->text('description')->nullable();
                $table->string('author', 100)->nullable();
                $table->string('author_url', 255)->nullable();
                $table->string('icon', 255)->nullable();
                $table->unsignedBigInteger('category_id')->nullable();
                $table->string('latest_version', 32)->nullable();
                $table->string('cmspro_require', 32)->nullable();
                $table->string('price', 20)->default('free');
                $table->unsignedInteger('downloads')->default(0);
                $table->decimal('rating', 3, 1)->default(0);
                $table->unsignedTinyInteger('status')->default(0);
                $table->unsignedTinyInteger('is_featured')->default(0);
                $table->unsignedTinyInteger('review_status')->default(0);
                $table->json('screenshots')->nullable();
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        if (!Schema::hasTable('app_appstore_versions')) {
            Schema::create('app_appstore_versions', function ($table) {
                $table->bigIncrements('id');
                $table->string('app_id', 64)->index();
                $table->string('version', 32);
                $table->text('changelog')->nullable();
                $table->string('package_path', 255)->nullable();
                $table->unsignedBigInteger('package_size')->nullable();
                $table->string('php_require', 32)->nullable();
                $table->string('cmspro_require', 32)->nullable();
                $table->json('screenshots')->nullable();
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }
    }

    protected function makeApp(string $appId, string $createdAt, string $updatedAt): MarketApp
    {
        return MarketApp::forceCreate([
            'app_id'      => $appId,
            'name'        => '应用-' . $appId,
            'status'      => 1,
            'is_featured' => 0,
            'review_status' => 'approved',
            'create_time' => $createdAt,
            'update_time' => $updatedAt,
        ]);
    }

    protected function makeVersion(string $appId, string $version, string $updatedAt): void
    {
        MarketAppVersion::forceCreate([
            'app_id'      => $appId,
            'version'     => $version,
            'status'      => 1,
            'create_time' => $updatedAt,
            'update_time' => $updatedAt,
        ]);
    }

    /**
     * 直接调用控制器，返回 items 的 app_id 数组
     */
    protected function listApps(array $params): array
    {
        $request = Request::create('/api/market/apps', 'GET', $params);
        $response = app(MarketApiController::class)->apps($request);
        $data = json_decode($response->getContent(), true);
        $this->assertSame(0, $data['code'] ?? -1, '接口应返回成功');

        return array_column($data['data']['items'], 'app_id');
    }

    public function test_默认按版本表最新更新时间降序(): void
    {
        // 应用A：apps.update_time 较新，但版本表更新时间较旧
        $this->makeApp('test.a', '2026-01-01 00:00:00', '2026-06-01 00:00:00');
        $this->makeVersion('test.a', '1.0.0', '2026-01-05 00:00:00');

        // 应用B：apps.update_time 较旧，但版本表更新时间较新
        $this->makeApp('test.b', '2026-02-01 00:00:00', '2026-01-01 00:00:00');
        $this->makeVersion('test.b', '1.0.0', '2026-03-01 00:00:00');

        // 应依据版本表：B(03-01) > A(01-05)，B 在前
        $this->assertSame(['test.b', 'test.a'], $this->listApps([]));
        $this->assertSame(['test.b', 'test.a'], $this->listApps(['sort' => 'updated', 'order' => 'desc']));
    }

    public function test_多版本取最新版本更新时间(): void
    {
        $this->makeApp('test.a', '2026-01-01 00:00:00', '2026-01-01 00:00:00');
        $this->makeVersion('test.a', '1.0.0', '2026-01-05 00:00:00');
        $this->makeVersion('test.a', '1.1.0', '2026-04-10 00:00:00'); // 最新版本

        $this->makeApp('test.b', '2026-01-01 00:00:00', '2026-01-01 00:00:00');
        $this->makeVersion('test.b', '1.0.0', '2026-03-01 00:00:00');

        // A 最新版本 04-10 > B 03-01
        $this->assertSame(['test.a', 'test.b'], $this->listApps(['sort' => 'updated', 'order' => 'desc']));
    }

    public function test_无版本应用排最后(): void
    {
        $this->makeApp('test.a', '2026-01-01 00:00:00', '2026-01-01 00:00:00');
        $this->makeVersion('test.a', '1.0.0', '2026-03-01 00:00:00');

        $this->makeApp('test.c', '2026-02-01 00:00:00', '2026-02-01 00:00:00'); // 无版本

        $this->assertSame(['test.a', 'test.c'], $this->listApps([]));
    }

    public function test_发布时间降序(): void
    {
        $this->makeApp('test.a', '2026-01-01 00:00:00', '2026-06-01 00:00:00');
        $this->makeVersion('test.a', '1.0.0', '2026-01-05 00:00:00');
        $this->makeApp('test.b', '2026-02-01 00:00:00', '2026-01-01 00:00:00');
        $this->makeVersion('test.b', '1.0.0', '2026-03-01 00:00:00');

        // 发布时间按 apps.create_time：B(02-01) > A(01-01)
        $this->assertSame(['test.b', 'test.a'], $this->listApps(['sort' => 'created', 'order' => 'desc']));
    }

    public function test_发布时间升序(): void
    {
        $this->makeApp('test.a', '2026-01-01 00:00:00', '2026-06-01 00:00:00');
        $this->makeVersion('test.a', '1.0.0', '2026-01-05 00:00:00');
        $this->makeApp('test.b', '2026-02-01 00:00:00', '2026-01-01 00:00:00');
        $this->makeVersion('test.b', '1.0.0', '2026-03-01 00:00:00');

        $this->assertSame(['test.a', 'test.b'], $this->listApps(['sort' => 'created', 'order' => 'asc']));
    }

    /**
     * 前台展示页同样以版本表最新 update_time 排序（与后台接口保持一致）
     */
    protected function homeListApps(array $params): array
    {
        // 测试环境未注册应用 ServiceProvider，手动补充视图命名空间以便解析 View 对象（不渲染）
        // 注：此处必须使用门面完全限定名，避免与顶部 use 的 Illuminate\View\View 冲突
        $finder = \Illuminate\Support\Facades\View::getFinder();
        if (!isset($finder->getHints()['cmsprohome'])) {
            \Illuminate\Support\Facades\View::addNamespace('cmsprohome', base_path('app/Apps/Cmsprohome/Views'));
        }

        request()->merge($params);
        $response = app(AppController::class)->index();
        $this->assertInstanceOf(View::class, $response);

        return $response->getData()['apps']->pluck('app_id')->all();
    }

    public function test_前台默认按版本表最新更新时间降序(): void
    {
        $this->makeApp('test.a', '2026-01-01 00:00:00', '2026-06-01 00:00:00');
        $this->makeVersion('test.a', '1.0.0', '2026-01-05 00:00:00');

        $this->makeApp('test.b', '2026-02-01 00:00:00', '2026-01-01 00:00:00');
        $this->makeVersion('test.b', '1.0.0', '2026-03-01 00:00:00');

        // 应依据版本表：B(03-01) > A(01-05)，B 在前
        $this->assertSame(['test.b', 'test.a'], $this->homeListApps(['sort' => 'updated', 'order' => 'desc']));
    }

    public function test_前台发布时间降序(): void
    {
        $this->makeApp('test.a', '2026-01-01 00:00:00', '2026-06-01 00:00:00');
        $this->makeVersion('test.a', '1.0.0', '2026-01-05 00:00:00');

        $this->makeApp('test.b', '2026-02-01 00:00:00', '2026-01-01 00:00:00');
        $this->makeVersion('test.b', '1.0.0', '2026-03-01 00:00:00');

        // 发布时间按 apps.create_time：B(02-01) > A(01-01)
        $this->assertSame(['test.b', 'test.a'], $this->homeListApps(['sort' => 'created', 'order' => 'desc']));
    }
}
