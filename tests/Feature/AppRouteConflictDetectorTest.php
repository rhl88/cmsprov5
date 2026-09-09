<?php

namespace Tests\Feature;

use App\Enums\AppStatus;
use App\Models\AppModel;
use App\Models\ConfigItem;
use App\Services\AppRouteConflictDetector;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * 应用前台路由冲突检测器测试
 *
 * 验证冲突检测按应用实际访问模式（access_mode：path/root/domain）解析路由占用，
 * 而非直接比对 manifest 中静态的 home_routes——否则路径前缀模式/子域名模式的
 * 应用会被误判与根路径应用冲突（如论坛默认 /forum 前缀被误判占用官网 /）。
 */
class AppRouteConflictDetectorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->createSystemTables();
    }

    protected function createSystemTables(): void
    {
        if (! Schema::hasTable('apps')) {
            Schema::create('apps', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->string('app_id', 100)->unique();
                $table->string('name', 100)->nullable();
                $table->string('description', 500)->nullable();
                $table->string('version', 50)->nullable();
                $table->string('author', 100)->nullable();
                $table->string('forum_url', 255)->nullable();
                $table->string('icon', 100)->nullable();
                $table->string('path', 255)->nullable();
                $table->unsignedTinyInteger('status')->default(0);
                $table->boolean('is_system')->default(false);
                $table->text('manifest')->nullable();
                $table->timestamp('install_time')->nullable();
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        if (! Schema::hasTable('config_items')) {
            Schema::create('config_items', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->unsignedBigInteger('group_id')->default(0);
                $table->string('name', 100)->nullable();
                $table->string('code', 100)->unique();
                $table->text('value')->nullable();
                $table->string('type', 50)->default('text');
                $table->text('options')->nullable();
                $table->string('tips', 500)->nullable();
                $table->unsignedInteger('sort')->default(0);
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }

        if (! Schema::hasTable('admin_menu_terminals')) {
            Schema::create('admin_menu_terminals', function ($table) {
                $table->unsignedBigInteger('id', true);
                $table->string('type', 20)->unique();
                $table->string('name', 50);
                $table->string('description', 255)->nullable();
                $table->unsignedInteger('sort')->default(0);
                $table->unsignedTinyInteger('status')->default(1);
                $table->timestamp('create_time')->nullable();
                $table->timestamp('update_time')->nullable();
            });
        }
    }

    /**
     * 在 apps 表中登记一个应用
     *
     * @param  array  $extra  额外 manifest 字段（home_routes、config_groups 等）
     */
    protected function registerApp(string $appId, string $name, AppStatus $status, array $extra = []): AppModel
    {
        return AppModel::create([
            'app_id' => $appId,
            'name' => $name,
            'version' => '1.0.0',
            'status' => $status,
            'manifest' => array_merge(['id' => $appId, 'name' => $name], $extra),
        ]);
    }

    /**
     * 写入应用访问配置（模拟后台保存的 access_mode 等）
     */
    protected function setAccessConfig(string $appId, string $key, string $value): void
    {
        ConfigItem::create([
            'group_id' => 0,
            'name' => $key,
            'code' => 'app_' . str_replace('.', '_', $appId) . '_' . $key,
            'value' => $value,
            'type' => 'text',
            'status' => 1,
        ]);
    }

    protected function detect(string $appId, array $manifest): ?array
    {
        return (new AppRouteConflictDetector)->detect($appId, $manifest, '请先禁用冲突应用后再启用本应用。');
    }

    public function test_path_mode_app_does_not_conflict_with_root_app(): void
    {
        // 官网：root 模式占用站点根路径 /
        $this->registerApp('cmspro.website', 'CMSPRO官网', AppStatus::ENABLED, [
            'home_routes' => ['/' => '首页', '/about' => '系统介绍', '/news' => '新闻动态'],
        ]);

        // 论坛：默认路径前缀模式（manifest 配置组默认 access_mode=path、access_path=forum），
        // home_routes 中的 / 会注册到 /forum 下，与官网的 / 不构成冲突
        $forumManifest = [
            'id' => 'cmspro.forum',
            'name' => '论坛',
            'home_routes' => ['/' => '论坛首页', '/discover' => '发现页', '/rank' => '排行榜'],
            'config_groups' => [
                [
                    'name' => 'access_settings',
                    'items' => [
                        ['name' => 'access_mode', 'value' => 'path'],
                        ['name' => 'access_path', 'value' => 'forum'],
                    ],
                ],
            ],
        ];
        $this->registerApp('cmspro.forum', '论坛', AppStatus::INSTALLED);

        $result = $this->detect('cmspro.forum', $forumManifest);

        $this->assertNull($result);
    }

    public function test_root_apps_conflict_on_same_uri(): void
    {
        $this->registerApp('cmspro.website', 'CMSPRO官网', AppStatus::ENABLED, [
            'home_routes' => ['/' => '首页', '/about' => '系统介绍'],
        ]);

        $manifest = [
            'id' => 'cmspro.blog',
            'name' => '博客',
            'home_routes' => ['/' => '博客首页', '/about' => '关于'],
        ];
        $this->registerApp('cmspro.blog', '博客', AppStatus::INSTALLED);

        $result = $this->detect('cmspro.blog', $manifest);

        $this->assertNotNull($result);
        $this->assertSame(50019, $result['code']);
        $paths = array_column($result['data']['conflicts'], 'path');
        $this->assertSame(['/', '/about'], $paths);
    }

    public function test_path_apps_conflict_on_same_prefix(): void
    {
        $this->registerApp('cmspro.forum', '论坛', AppStatus::ENABLED, [
            'home_routes' => ['/' => '论坛首页'],
            'config_groups' => [
                [
                    'name' => 'access_settings',
                    'items' => [['name' => 'access_mode', 'value' => 'path'], ['name' => 'access_path', 'value' => 'forum']],
                ],
            ],
        ]);

        $manifest = [
            'id' => 'cmspro.groupbuy',
            'name' => '团购',
            'home_routes' => ['/' => '团购首页'],
            'config_groups' => [
                [
                    'name' => 'access_settings',
                    'items' => [['name' => 'access_mode', 'value' => 'path'], ['name' => 'access_path', 'value' => 'forum']],
                ],
            ],
        ];
        $this->registerApp('cmspro.groupbuy', '团购', AppStatus::INSTALLED);

        $result = $this->detect('cmspro.groupbuy', $manifest);

        $this->assertNotNull($result);
        $this->assertSame('/forum', $result['data']['conflicts'][0]['path']);
    }

    public function test_path_prefix_conflicts_with_root_app_declared_route(): void
    {
        // 官网 root 模式且声明了 /forum 路由，路径前缀应用的绝对 URI /forum 与之重叠
        $this->registerApp('cmspro.website', 'CMSPRO官网', AppStatus::ENABLED, [
            'home_routes' => ['/' => '首页', '/forum' => '官方论坛入口'],
        ]);

        $manifest = [
            'id' => 'cmspro.blog',
            'name' => '博客',
            'home_routes' => ['/' => '博客首页'],
            'config_groups' => [
                [
                    'name' => 'access_settings',
                    'items' => [['name' => 'access_mode', 'value' => 'path'], ['name' => 'access_path', 'value' => 'forum']],
                ],
            ],
        ];
        $this->registerApp('cmspro.blog', '博客', AppStatus::INSTALLED);

        $result = $this->detect('cmspro.blog', $manifest);

        $this->assertNotNull($result);
        $this->assertSame('/forum', $result['data']['conflicts'][0]['path']);
    }

    public function test_domain_apps_conflict_on_same_domain(): void
    {
        $this->setAccessConfig('cmspro.forum', 'access_mode', 'domain');
        $this->setAccessConfig('cmspro.forum', 'access_domain', 'bbs.example.com');
        $this->registerApp('cmspro.forum', '论坛', AppStatus::ENABLED, [
            'home_routes' => ['/' => '论坛首页'],
        ]);

        $manifest = [
            'id' => 'cmspro.shudong',
            'name' => '树洞',
            'home_routes' => ['/' => '树洞首页'],
        ];
        $this->registerApp('cmspro.shudong', '树洞', AppStatus::INSTALLED);
        $this->setAccessConfig('cmspro.shudong', 'access_mode', 'domain');
        $this->setAccessConfig('cmspro.shudong', 'access_domain', 'bbs.example.com,sd.example.com');

        $result = $this->detect('cmspro.shudong', $manifest);

        $this->assertNotNull($result);
        $this->assertSame('bbs.example.com', $result['data']['conflicts'][0]['path']);
    }

    public function test_domain_app_does_not_conflict_with_root_app(): void
    {
        $this->registerApp('cmspro.website', 'CMSPRO官网', AppStatus::ENABLED, [
            'home_routes' => ['/' => '首页'],
        ]);

        // 论坛绑定子域名，其 home_routes 中的 / 注册在子域名空间，与官网根路径不冲突
        $manifest = [
            'id' => 'cmspro.forum',
            'name' => '论坛',
            'home_routes' => ['/' => '论坛首页', '/discover' => '发现页'],
        ];
        $this->registerApp('cmspro.forum', '论坛', AppStatus::INSTALLED);
        $this->setAccessConfig('cmspro.forum', 'access_mode', 'domain');
        $this->setAccessConfig('cmspro.forum', 'access_domain', 'bbs.example.com');

        $result = $this->detect('cmspro.forum', $manifest);

        $this->assertNull($result);
    }

    public function test_db_access_mode_overrides_manifest_default(): void
    {
        $this->registerApp('cmspro.website', 'CMSPRO官网', AppStatus::ENABLED, [
            'home_routes' => ['/' => '首页'],
        ]);

        // manifest 默认 path 模式，但数据库已保存为 root（后台改过配置），切 root 后与官网冲突
        $manifest = [
            'id' => 'cmspro.forum',
            'name' => '论坛',
            'home_routes' => ['/' => '论坛首页'],
            'config_groups' => [
                [
                    'name' => 'access_settings',
                    'items' => [['name' => 'access_mode', 'value' => 'path']],
                ],
            ],
        ];
        $this->registerApp('cmspro.forum', '论坛', AppStatus::INSTALLED);
        $this->setAccessConfig('cmspro.forum', 'access_mode', 'root');

        $result = $this->detect('cmspro.forum', $manifest);

        $this->assertNotNull($result);
        $this->assertSame('/', $result['data']['conflicts'][0]['path']);
        $this->assertSame('CMSPRO官网', $result['data']['conflicts'][0]['current_app']);
    }

    public function test_disabled_app_does_not_trigger_conflict(): void
    {
        $this->registerApp('cmspro.website', 'CMSPRO官网', AppStatus::DISABLED, [
            'home_routes' => ['/' => '首页'],
        ]);

        $manifest = [
            'id' => 'cmspro.forum',
            'name' => '论坛',
            'home_routes' => ['/' => '论坛首页'],
        ];
        $this->registerApp('cmspro.forum', '论坛', AppStatus::INSTALLED);
        $this->setAccessConfig('cmspro.forum', 'access_mode', 'root');

        $result = $this->detect('cmspro.forum', $manifest);

        $this->assertNull($result);
    }
}
