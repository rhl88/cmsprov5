# 一键迁移应用（CmsproMigrator）实现计划

> **面向 AI 代理的工作者：** 必需子技能：使用 superpowers:subagent-driven-development（推荐）或 superpowers:executing-plans 逐任务实现此计划。步骤使用复选框（`- [ ]`）语法来跟踪进度。

**目标：** 在旧系统生成加密迁移包（全库 SQL + uploads + app/Apps + public/apps），在新系统通过「上传包」或「直连拉取」一键覆盖式导入，实现系统完整迁移。

**架构：** 方案 A「统一包格式 + 双通道」——两种传输方式共用同一迁移包格式与导入流程；导出前强制空间/环境预检（硬性门槛，预检通过有效期 5 分钟）；加密字段（Laravel Crypt `eyJpdiI6` 前缀）导出时解密为明文并记录 encrypt_map，导入后用新系统 APP_KEY 重加密；导入前自动备份当前系统、失败可回滚。

**技术栈：** PHP 8.3 / Laravel 11 / Layui+PearAdmin 后台视图 / ZipArchive AES-256 加密 / sqlite `:memory:` 测试（`--testsuite=Apps`）

**设计文档：** `docs/superpowers/specs/2026-08-19-app-migrator-design.md`

**执行前必读（动手前，强制）：**
1. `docs/CmsPro-v5-应用开发文档.md`（manifest/路由/迁移/Install/注意事项 24 条）
2. `docs/应用视图规范.md`（后台页面完整 HTML 结构、@verbatim、公共资源引用）
3. 依赖的框架设施：`app/Helpers/DatabaseBackupHelper.php`（buildInsertSql/checkSplit/writeVolumeManifest/streamRestore/resolveSqlFiles）、`app/Services/KeyMigrationService.php`（isEncryptedValue/tryDecrypt/getStringColumns）、`app/Http/Responses/ApiResponse.php`

**全局约束：**
- 应用根目录：`app/Apps/CmsproMigrator/`，命名空间 `App\Apps\CmsproMigrator`，表前缀 `app_cmspro_migrator_`，配置 code 前缀 `app_cmspro_migrator_`
- 应用独立 Git 仓库：任务 1 在应用目录内 `git init -b master`，此后每个任务的 commit 都在**应用目录内**执行（框架仓库已忽略 `app/Apps/*`）
- 所有命令在 `e:\wwwroot\cmspro\code` 下执行；测试命令统一 `php artisan test --testsuite=Apps --filter=XXX`
- 日期时间一律 `Y-m-d H:i:s`（模型 `$casts` 配置）
- 提交信息：`type(migrator): 中文描述`（chinese-commit-conventions）

---

## 文件结构（全局清单）

```
app/Apps/CmsproMigrator/
├── manifest.json                          # 任务1：应用声明（菜单/配置组/权限）
├── ServiceProvider.php                    # 任务1：admin + home-api 路由注册
├── Install.php                            # 任务1：迁移兜底/配置三向同步/卸载回滚
├── .gitignore                             # 任务1
├── Config/app.php                         # 任务1：默认配置兜底
├── Migrations/
│   └── 2026_08_19_000001_create_app_cmspro_migrator_tables.php   # 任务2：packages + imports
├── Models/
│   ├── ExportPackage.php                  # 任务2
│   └── ImportLog.php                      # 任务2
├── Support/
│   └── MigratorConfig.php                 # 任务4：配置读取（Cache 60s）
├── Services/
│   ├── SizeEstimator.php                  # 任务3：抽象估算器 + make() 工厂
│   ├── PrecheckService.php                # 任务4：空间/环境/设置预检
│   ├── PackageExportService.php           # 任务6：导出全流程
│   ├── PullTokenService.php               # 任务7/8：令牌 + 分块清单
│   └── PackageImportService.php           # 任务9：导入全流程 + 回滚
├── Jobs/
│   ├── ExportPackageJob.php               # 任务7
│   ├── ImportUploadJob.php                # 任务10
│   └── ImportPullJob.php                  # 任务10
├── Controllers/
│   ├── Admin/
│   │   ├── ExportController.php           # 任务4起逐步补全
│   │   ├── ImportController.php           # 任务10
│   │   └── SettingController.php          # 任务5
│   └── HomeApi/
│       └── PullApiController.php          # 任务8
├── Routes/
│   ├── admin.php                          # 任务1（任务4/5/7/10 逐步补全路由）
│   └── home-api.php                       # 任务8
├── Views/Admin/
│   ├── export.blade.php                   # 任务7
│   └── import.blade.php                   # 任务10
├── Tests/
│   ├── RunsAppMigrations.php              # 任务2：应用迁移执行 trait
│   ├── Unit/
│   │   ├── MigrationTablesTest.php        # 任务2
│   │   ├── SizeEstimatorTest.php          # 任务3
│   │   ├── PackageExportServiceTest.php   # 任务6
│   │   └── PackageImportServiceTest.php   # 任务9
│   └── Feature/
│       ├── PrecheckApiTest.php            # 任务4
│       ├── SettingApiTest.php             # 任务5
│       ├── PullApiTest.php                # 任务8
│       └── ImportFlowTest.php             # 任务10
├── doc/                                   # 任务12：三类文档
└── README.md                              # 任务12
```

---

### 任务 1：应用骨架与独立仓库

**文件：**
- 创建：`app/Apps/CmsproMigrator/manifest.json`、`ServiceProvider.php`、`Install.php`、`Config/app.php`、`Routes/admin.php`、`.gitignore`

- [ ] **步骤 1.1：验证目录名映射**

运行：`php -r "echo app_id_to_class_name('cmspro.migrator') . PHP_EOL;"`
预期输出：`CmsproMigrator`。目录名、命名空间、ServiceProvider 引用三者必须与此完全一致。

- [ ] **步骤 1.2：创建目录与基础文件**

`manifest.json`：

```json
{
    "id": "cmspro.migrator",
    "name": "一键迁移",
    "description": "系统一键完整迁移应用：旧系统导出加密迁移包（全库数据+上传文件+应用代码+应用资源），新系统通过上传包或直连拉取一键覆盖式导入，支持加密字段重加密、导入前自动备份与失败回滚。",
    "version": "1.0.0",
    "author": "CmsPro",
    "author_url": "https://www.cmspro.cn",
    "icon": "fa fa-exchange",
    "require": {
        "php": ">=8.3",
        "cmspro": ">=5.0.0"
    },
    "providers": [
        "ServiceProvider"
    ],
    "install": "Install",
    "menus": [
        {
            "title": "一键迁移",
            "icon": "fa fa-exchange",
            "code": "admin_cmspro_migrator",
            "order": 210,
            "children": [
                {
                    "title": "数据导出",
                    "icon": "fa fa-upload",
                    "path": "/admin/cmspro/migrator/export",
                    "code": "admin_cmspro_migrator_export",
                    "order": 1
                },
                {
                    "title": "数据导入",
                    "icon": "fa fa-download",
                    "path": "/admin/cmspro/migrator/import",
                    "code": "admin_cmspro_migrator_import",
                    "order": 2
                }
            ]
        }
    ],
    "config_groups": [
        {
            "name": "settings",
            "title": "迁移设置",
            "items": [
                {
                    "name": "auto_delete_after_sync",
                    "title": "同步完成后自动删除备份包",
                    "type": "switch",
                    "value": "1",
                    "tips": "开启后：导出端迁移包被新系统完整拉取校验通过后自动删除；导入端导入成功后自动删除已导入的迁移包"
                },
                {
                    "name": "package_retention_hours",
                    "title": "备份包保留时长（小时）",
                    "type": "number",
                    "value": "72",
                    "tips": "兜底清理：超过该时长的下载型迁移包会在访问导出页时被自动清理"
                },
                {
                    "name": "volume_size_mb",
                    "title": "SQL 分卷大小（MB）",
                    "type": "number",
                    "value": "50",
                    "tips": "导出 SQL 文件的分卷阈值，建议 20-100"
                },
                {
                    "name": "space_safety_percent",
                    "title": "磁盘空间安全阈值（%）",
                    "type": "number",
                    "value": "85",
                    "tips": "预检要求：预估峰值占用不得超过磁盘剩余空间乘以该百分比，建议 70-90"
                },
                {
                    "name": "import_auto_backup",
                    "title": "导入前自动备份当前系统",
                    "type": "switch",
                    "value": "1",
                    "tips": "开启后导入前自动全量备份当前系统数据库与文件目录，导入失败时可回滚"
                },
                {
                    "name": "direct_token_ttl_minutes",
                    "title": "直连拉取令牌有效期（分钟）",
                    "type": "number",
                    "value": "60",
                    "tips": "导出完成后生成的拉取令牌有效期，过期后需重新生成"
                }
            ]
        }
    ],
    "permissions": [
        { "code": "cmspro.migrator.export", "name": "迁移-数据导出" },
        { "code": "cmspro.migrator.import", "name": "迁移-数据导入" },
        { "code": "cmspro.migrator.setting", "name": "迁移-设置管理" }
    ]
}
```

`ServiceProvider.php`：

```php
<?php

namespace App\Apps\CmsproMigrator;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;

/**
 * 一键迁移应用 · 服务提供者
 *
 * 注册两类路由：
 * - admin 后台：/admin/cmspro/migrator（导出/导入/设置页面与 API）
 * - home-api 拉取接口：/api/apps/migrator/pull/*（新系统凭令牌拉取迁移包）
 *
 * 拉取接口不挂 web 中间件组：调用方是新系统的服务端 HTTP 客户端，
 * 无 Session 与 CSRF Token，挂 web 会被 VerifyCsrfToken 拦截 419；
 * 安全性由 pull_token（64 位随机 hex，一次性+时效）保障。
 */
class ServiceProvider extends BaseServiceProvider
{
    private const APP_PATH = 'app/Apps/CmsproMigrator';

    public function register(): void
    {
        $this->mergeConfigFrom(
            base_path(self::APP_PATH . '/Config/app.php'),
            'apps.cmspro.migrator'
        );
    }

    public function boot(): void
    {
        $this->registerRoutes();
        $this->loadViews();
    }

    protected function registerRoutes(): void
    {
        if (file_exists(base_path(self::APP_PATH . '/Routes/admin.php'))) {
            Route::prefix('admin/cmspro/migrator')
                ->middleware(['web', 'auth:admin', 'permission:admin'])
                ->name('cmspro.migrator.admin.')
                ->group(base_path(self::APP_PATH . '/Routes/admin.php'));
        }

        if (file_exists(base_path(self::APP_PATH . '/Routes/home-api.php'))) {
            Route::prefix('api/apps/migrator')
                ->middleware(['throttle:240,1'])
                ->name('cmspro.migrator.pull.')
                ->group(base_path(self::APP_PATH . '/Routes/home-api.php'));
        }
    }

    protected function loadViews(): void
    {
        $viewsPath = base_path(self::APP_PATH . '/Views');
        if (is_dir($viewsPath)) {
            $this->loadViewsFrom($viewsPath, 'cmspro.migrator');
        }
    }
}
```

`Config/app.php`：

```php
<?php

// 一键迁移应用默认配置（config_items 无记录时的兜底值，与 manifest.json 保持一致）
return [
    'auto_delete_after_sync' => '1',
    'package_retention_hours' => '72',
    'volume_size_mb' => '50',
    'space_safety_percent' => '85',
    'import_auto_backup' => '1',
    'direct_token_ttl_minutes' => '60',
];
```

`Routes/admin.php`（先放视图占位路由，任务 4/5/7/10 逐步补全）：

```php
<?php

use App\Apps\CmsproMigrator\Controllers\Admin\ExportController;
use App\Apps\CmsproMigrator\Controllers\Admin\ImportController;
use Illuminate\Support\Facades\Route;

Route::get('/export', [ExportController::class, 'index']);
Route::get('/import', [ImportController::class, 'index']);
```

> 此时 Controller 尚未创建，路由惰性加载不报错，访问页面 404——任务 4/10 补齐。

`Install.php`：

```php
<?php

namespace App\Apps\CmsproMigrator;

use App\Models\ConfigGroup;
use App\Models\ConfigItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * 一键迁移应用 · 安装/卸载/升级脚本
 *
 * - install：迁移兜底（建表）→ 配置三向同步
 * - upgrade：迁移兜底 → 配置三向同步
 * - uninstall：清理配置 → 回滚迁移（删表）→ 清理运行目录
 * 全部动作幂等，卸载完全可逆。
 */
class Install
{
    private const APP_ID = 'cmspro.migrator';

    private const LOG_TAG = '[cmspro.migrator][install] ';

    public function install(): void
    {
        $this->runMigrations();
        $this->seedDefaultConfigs();
        Log::info(self::LOG_TAG . '安装完成');
    }

    public function upgrade(string $fromVersion, string $toVersion): void
    {
        $this->runMigrations();
        $this->seedDefaultConfigs();
        Log::info(self::LOG_TAG . "升级完成：{$fromVersion} → {$toVersion}");
    }

    public function uninstall(): void
    {
        $this->removeConfigs();
        $this->rollbackMigrations();
        $this->clearRuntimeDir();
        Log::info(self::LOG_TAG . '卸载完成');
    }

    protected function runMigrations(): void
    {
        $files = glob(__DIR__ . '/Migrations/*.php') ?: [];
        sort($files);

        foreach ($files as $file) {
            $migrationName = pathinfo($file, PATHINFO_FILENAME);

            if (DB::table('migrations')->where('migration', $migrationName)->exists()) {
                continue;
            }

            $migration = require $file;
            if (! is_object($migration) || ! method_exists($migration, 'up')) {
                continue;
            }

            try {
                $migration->up();
                DB::table('migrations')->insert([
                    'migration' => $migrationName,
                    'batch' => (int) DB::table('migrations')->max('batch') + 1,
                ]);
            } catch (\Throwable $e) {
                Log::error(self::LOG_TAG . '迁移执行失败', [
                    'file' => basename($file),
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    protected function rollbackMigrations(): void
    {
        $files = glob(__DIR__ . '/Migrations/*.php') ?: [];
        sort($files);

        foreach (array_reverse($files) as $file) {
            $migrationName = pathinfo($file, PATHINFO_FILENAME);

            if (! DB::table('migrations')->where('migration', $migrationName)->exists()) {
                continue;
            }

            $migration = require $file;
            if (! is_object($migration) || ! method_exists($migration, 'down')) {
                continue;
            }

            try {
                $migration->down();
                DB::table('migrations')->where('migration', $migrationName)->delete();
            } catch (\Throwable $e) {
                Log::error(self::LOG_TAG . '迁移回滚失败', [
                    'file' => basename($file),
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * 配置三向同步（以 manifest.json 为唯一基准）：
     * manifest 有 + DB 无 → 新增；manifest 有 + DB 有 → 更新结构保留 value；
     * manifest 无 + DB 有 → 清理残留
     */
    protected function seedDefaultConfigs(): void
    {
        $manifestPath = __DIR__ . '/manifest.json';
        if (! file_exists($manifestPath)) {
            return;
        }

        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        if (! is_array($manifest)) {
            Log::error(self::LOG_TAG . 'manifest.json 解析失败');
            return;
        }

        $manifestCodes = [];

        foreach (($manifest['config_groups'] ?? []) as $groupIndex => $groupDef) {
            $group = ConfigGroup::updateOrCreate(
                ['code' => 'app_cmspro_migrator_' . $groupDef['name']],
                [
                    'name' => (string) $groupDef['title'],
                    'app_id' => self::APP_ID,
                    'sort' => (int) $groupIndex,
                    'status' => 1,
                ]
            );

            foreach (($groupDef['items'] ?? []) as $index => $item) {
                $code = 'app_cmspro_migrator_' . $item['name'];
                $manifestCodes[] = $code;

                $existing = ConfigItem::where('code', $code)->first();
                if ($existing !== null) {
                    $existing->update([
                        'group_id' => $group->id,
                        'name' => (string) $item['title'],
                        'type' => (string) ($item['type'] ?? 'text'),
                        'tips' => (string) ($item['tips'] ?? ''),
                        'sort' => (int) $index,
                        'status' => 1,
                    ]);
                } else {
                    ConfigItem::create([
                        'code' => $code,
                        'group_id' => $group->id,
                        'name' => (string) $item['title'],
                        'type' => (string) ($item['type'] ?? 'text'),
                        'value' => (string) ($item['value'] ?? ''),
                        'tips' => (string) ($item['tips'] ?? ''),
                        'sort' => (int) $index,
                        'status' => 1,
                    ]);
                }
            }
        }

        ConfigItem::where('code', 'like', 'app_cmspro_migrator_%')
            ->whereNotIn('code', $manifestCodes)
            ->delete();

        ConfigGroup::where('app_id', self::APP_ID)->whereDoesntHave('items')->delete();
    }

    protected function removeConfigs(): void
    {
        $groupIds = ConfigGroup::where('app_id', self::APP_ID)->pluck('id')->all();

        if (! empty($groupIds)) {
            ConfigItem::whereIn('group_id', $groupIds)->delete();
        }

        ConfigItem::where('code', 'like', 'app_cmspro_migrator_%')->delete();
        ConfigGroup::where('app_id', self::APP_ID)->delete();
    }

    /**
     * 卸载时清理迁移包运行目录（storage/app_migrator）
     */
    protected function clearRuntimeDir(): void
    {
        $dir = storage_path('app_migrator');
        if (is_dir($dir)) {
            try {
                $it = new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS);
                $files = new \RecursiveIteratorIterator($it, \RecursiveIteratorIterator::CHILD_FIRST);
                foreach ($files as $file) {
                    $file->isDir() ? rmdir($file->getRealPath()) : unlink($file->getRealPath());
                }
                rmdir($dir);
            } catch (\Throwable $e) {
                Log::warning(self::LOG_TAG . '清理运行目录失败', ['error' => $e->getMessage()]);
            }
        }
    }
}
```

`.gitignore`：

```
/.git
*.exe
*.bak
*.tmp
.env
```

- [ ] **步骤 1.3：语法检查**

运行：`php -l app/Apps/CmsproMigrator/ServiceProvider.php && php -l app/Apps/CmsproMigrator/Install.php`
预期：`No syntax errors`

- [ ] **步骤 1.4：建立应用独立仓库并提交**

```powershell
cd e:\wwwroot\cmspro\code\app\Apps\CmsproMigrator
git init -b master
git add manifest.json ServiceProvider.php Install.php Config/app.php Routes/admin.php .gitignore
git commit -m "chore(migrator): 初始化一键迁移应用骨架"
```

---

### 任务 2：数据层（迁移 + 模型 + 测试 trait）

**文件：**
- 创建：`Migrations/2026_08_19_000001_create_app_cmspro_migrator_tables.php`、`Models/ExportPackage.php`、`Models/ImportLog.php`、`Tests/RunsAppMigrations.php`
- 测试：`Tests/Unit/MigrationTablesTest.php`

- [ ] **步骤 2.1：编写失败的测试**

`Tests/Unit/MigrationTablesTest.php`：

```php
<?php

namespace App\Apps\CmsproMigrator\Tests\Unit;

use App\Apps\CmsproMigrator\Models\ExportPackage;
use App\Apps\CmsproMigrator\Models\ImportLog;
use App\Apps\CmsproMigrator\Tests\RunsAppMigrations;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MigrationTablesTest extends TestCase
{
    use RunsAppMigrations;

    public function test_迁移执行后两张表存在(): void
    {
        $this->assertTrue(Schema::hasTable('app_cmspro_migrator_packages'));
        $this->assertTrue(Schema::hasTable('app_cmspro_migrator_imports'));
    }

    public function test_导出包模型可创建并读取(): void
    {
        $pkg = ExportPackage::create([
            'status' => 'pending',
            'file_path' => '',
            'file_size' => 0,
            'stats' => [],
            'progress' => [],
        ]);

        $this->assertDatabaseHas('app_cmspro_migrator_packages', ['id' => $pkg->id]);
        $this->assertSame('pending', $pkg->status);
        // 日期必须是 Y-m-d H:i:s 格式（CMSPRO 规范）
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', (string) $pkg->create_time);
    }

    public function test_导入日志模型可创建(): void
    {
        $log = ImportLog::create([
            'source' => 'test.zip',
            'mode' => 'upload',
            'status' => 'pending',
        ]);

        $this->assertDatabaseHas('app_cmspro_migrator_imports', ['id' => $log->id]);
    }
}
```

- [ ] **步骤 2.2：运行测试验证失败**

运行：`php artisan test --testsuite=Apps --filter=MigrationTablesTest`
预期：FAIL（类不存在 / 表不存在）

- [ ] **步骤 2.3：编写迁移与模型**

`Tests/RunsAppMigrations.php`：

```php
<?php

namespace App\Apps\CmsproMigrator\Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * 应用级测试迁移 trait
 *
 * RefreshDatabase 只执行 database/migrations（系统核心表），
 * 本 trait 追加执行应用目录下的迁移文件（与 Install::runMigrations 同逻辑），
 * 保证测试库结构 = 生产安装后的结构。
 */
trait RunsAppMigrations
{
    use RefreshDatabase;

    protected function afterRefreshingDatabase(): void
    {
        $files = glob(__DIR__ . '/../Migrations/*.php') ?: [];
        sort($files);

        foreach ($files as $file) {
            $migration = require $file;
            if (is_object($migration) && method_exists($migration, 'up')) {
                $migration->up();
            }
        }
    }
}
```

`Migrations/2026_08_19_000001_create_app_cmspro_migrator_tables.php`：

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 一键迁移应用建表迁移
 *
 * - 表前缀 app_cmspro_migrator_，幂等（hasTable 检查）
 * - 时间字段 create_time / update_time，全部字段带备注
 * - 表备注仅 MySQL，sqlite 测试环境跳过
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('app_cmspro_migrator_packages')) {
            Schema::create('app_cmspro_migrator_packages', function (Blueprint $table) {
                $table->bigIncrements('id')->comment('主键ID');
                $table->string('status', 20)->default('pending')->comment('状态：pending-待处理 checking-预检中 packaging-打包中 done-完成 failed-失败');
                $table->string('file_path', 500)->default('')->comment('迁移包绝对路径');
                $table->unsignedBigInteger('file_size')->default(0)->comment('迁移包字节数');
                $table->string('password_hint_hash', 64)->default('')->comment('包密码sha256，导入端预校验避免解压中途失败');
                $table->string('pull_token', 64)->default('')->comment('直连拉取令牌，64位hex，一次性');
                $table->timestamp('pull_token_expires_at')->nullable()->comment('令牌过期时间');
                $table->timestamp('pulled_at')->nullable()->comment('被完整拉取时间');
                $table->json('stats')->nullable()->comment('统计快照：表数/行数/文件数/字节数');
                $table->json('progress')->nullable()->comment('进度：phase/table/table_index/table_total/rows_done/message');
                $table->unsignedTinyInteger('auto_delete')->default(1)->comment('导出时自动删除开关快照：0-否 1-是');
                $table->text('error_message')->nullable()->comment('失败原因');
                $table->timestamp('create_time')->nullable()->comment('创建时间');
                $table->timestamp('update_time')->nullable()->comment('更新时间');

                $table->index('status', 'idx_migrator_pkg_status');
                $table->index('pull_token', 'idx_migrator_pkg_token');
            });

            if (Schema::getConnection()->getDriverName() !== 'sqlite') {
                DB::statement("ALTER TABLE `app_cmspro_migrator_packages` COMMENT '迁移应用-导出包表'");
            }
        }

        if (! Schema::hasTable('app_cmspro_migrator_imports')) {
            Schema::create('app_cmspro_migrator_imports', function (Blueprint $table) {
                $table->bigIncrements('id')->comment('主键ID');
                $table->string('source', 500)->default('')->comment('来源：上传文件名或旧系统地址');
                $table->string('mode', 20)->default('upload')->comment('模式：upload-上传包 pull-直连拉取');
                $table->string('status', 20)->default('pending')->comment('状态：pending-待处理 backup-备份中 database-恢复数据库中 reencrypt-重加密中 files-覆盖文件中 verify-校验中 done-完成 failed-失败');
                $table->json('precheck')->nullable()->comment('导入预检结果');
                $table->json('report')->nullable()->comment('迁移校验报告：表行数对比/文件数对比/警告');
                $table->string('backup_path', 500)->default('')->comment('导入前自动备份目录路径，用于失败回滚');
                $table->text('error_message')->nullable()->comment('失败原因');
                $table->timestamp('create_time')->nullable()->comment('创建时间');
                $table->timestamp('update_time')->nullable()->comment('更新时间');

                $table->index('status', 'idx_migrator_imp_status');
            });

            if (Schema::getConnection()->getDriverName() !== 'sqlite') {
                DB::statement("ALTER TABLE `app_cmspro_migrator_imports` COMMENT '迁移应用-导入任务表'");
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('app_cmspro_migrator_imports');
        Schema::dropIfExists('app_cmspro_migrator_packages');
    }
};
```

`Models/ExportPackage.php`：

```php
<?php

namespace App\Apps\CmsproMigrator\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * 迁移包（导出任务）模型
 */
class ExportPackage extends Model
{
    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $table = 'app_cmspro_migrator_packages';

    protected $fillable = [
        'status', 'file_path', 'file_size', 'password_hint_hash',
        'pull_token', 'pull_token_expires_at', 'pulled_at',
        'stats', 'progress', 'auto_delete', 'error_message',
    ];

    protected $casts = [
        'stats' => 'array',
        'progress' => 'array',
        'pull_token_expires_at' => 'datetime:Y-m-d H:i:s',
        'pulled_at' => 'datetime:Y-m-d H:i:s',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
```

`Models/ImportLog.php`：

```php
<?php

namespace App\Apps\CmsproMigrator\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * 导入任务模型
 */
class ImportLog extends Model
{
    public const CREATED_AT = 'create_time';

    public const UPDATED_AT = 'update_time';

    protected $table = 'app_cmspro_migrator_imports';

    protected $fillable = [
        'source', 'mode', 'status', 'precheck', 'report',
        'backup_path', 'error_message',
    ];

    protected $casts = [
        'precheck' => 'array',
        'report' => 'array',
        'create_time' => 'datetime:Y-m-d H:i:s',
        'update_time' => 'datetime:Y-m-d H:i:s',
    ];
}
```

- [ ] **步骤 2.4：运行测试验证通过**

运行：`php artisan test --testsuite=Apps --filter=MigrationTablesTest`
预期：PASS（3 个用例）

- [ ] **步骤 2.5：Commit**

```powershell
git add Migrations/ Models/ Tests/
git commit -m "feat(migrator): 新增导出包与导入任务数据表、模型及应用测试trait"
```

---

### 任务 3：SizeEstimator 空间估算器

**文件：**
- 创建：`Services/SizeEstimator.php`
- 测试：`Tests/Unit/SizeEstimatorTest.php`

- [ ] **步骤 3.1：编写失败的测试**

`Tests/Unit/SizeEstimatorTest.php`：

```php
<?php

namespace App\Apps\CmsproMigrator\Tests\Unit;

use App\Apps\CmsproMigrator\Services\SizeEstimator;
use App\Apps\CmsproMigrator\Tests\RunsAppMigrations;
use Tests\TestCase;

class SizeEstimatorTest extends TestCase
{
    use RunsAppMigrations;

    public function test_make按驱动返回估算器(): void
    {
        $estimator = SizeEstimator::make();
        // sqlite 测试环境 → 回退估算器；生产 MySQL → MysqlSizeEstimator
        $this->assertInstanceOf(SizeEstimator::class, $estimator);
    }

    public function test_目录字节数递归统计(): void
    {
        $dir = sys_get_temp_dir() . '/migrator_est_' . uniqid();
        mkdir($dir . '/sub', 0755, true);
        file_put_contents($dir . '/a.txt', str_repeat('x', 100));
        file_put_contents($dir . '/sub/b.txt', str_repeat('y', 50));

        $bytes = SizeEstimator::make()->directoryBytes($dir);

        $this->assertSame(150, $bytes);

        unlink($dir . '/a.txt');
        unlink($dir . '/sub/b.txt');
        rmdir($dir . '/sub');
        rmdir($dir);
    }

    public function test_目录不存在返回0(): void
    {
        $this->assertSame(0, SizeEstimator::make()->directoryBytes('/nonexistent/path'));
    }

    public function test_估算结构包含四项与峰值(): void
    {
        $result = SizeEstimator::make()->estimate();

        $this->assertArrayHasKey('items', $result);
        $this->assertArrayHasKey('required_peak_bytes', $result);
        $names = array_column($result['items'], 'name');
        $this->assertSame(['database', 'uploads', 'apps_code', 'public_apps'], $names);

        foreach ($result['items'] as $item) {
            $this->assertArrayHasKey('source_bytes', $item);
            $this->assertArrayHasKey('est_stage_bytes', $item);
            $this->assertArrayHasKey('est_zip_bytes', $item);
        }
    }

    public function test_峰值等于暂存加包体加余量(): void
    {
        $result = SizeEstimator::make()->estimate();

        $stage = array_sum(array_column($result['items'], 'est_stage_bytes'));
        $zip = array_sum(array_column($result['items'], 'est_zip_bytes'));
        $this->assertSame($stage + $zip + 100 * 1048576, $result['required_peak_bytes']);
    }

    public function test_运行时表在跳过清单中(): void
    {
        $skipped = SizeEstimator::skipTables();
        foreach (['sessions', 'cache', 'jobs', 'failed_jobs', 'personal_access_tokens'] as $t) {
            $this->assertContains($t, $skipped);
        }
    }
}
```

- [ ] **步骤 3.2：运行测试验证失败**

运行：`php artisan test --testsuite=Apps --filter=SizeEstimatorTest`
预期：FAIL（类不存在）

- [ ] **步骤 3.3：实现 SizeEstimator**

`Services/SizeEstimator.php`：

```php
<?php

namespace App\Apps\CmsproMigrator\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 迁移空间估算器
 *
 * 保守估算导出过程峰值磁盘占用：
 *   峰值需求 = SQL 暂存区(db×1.2) + 最终包体积(db×0.4 + files×0.95) + 100MB 余量
 *
 * 双驱动抽象：
 * - MySQL：information_schema 精确取 data_length + index_length
 * - 其他（sqlite 测试环境等）：逐表 COUNT × 512B 近似
 */
abstract class SizeEstimator
{
    protected const SQL_STAGE_RATIO = 1.2;

    protected const SQL_ZIP_RATIO = 0.4;

    protected const FILE_ZIP_RATIO = 0.95;

    protected const SAFETY_MARGIN_BYTES = 104857600; // 100MB

    /**
     * 迁移时跳过的运行时表（会话/缓存/队列，迁移无意义）
     */
    public static function skipTables(): array
    {
        return [
            'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches',
            'failed_jobs', 'password_reset_tokens', 'personal_access_tokens',
        ];
    }

    /**
     * 按当前数据库驱动选择估算器
     */
    public static function make(): static
    {
        return Schema::getConnection()->getDriverName() === 'mysql'
            ? new MysqlSizeEstimator()
            : new FallbackSizeEstimator();
    }

    /**
     * 数据库（排除运行时表）字节数
     */
    abstract public function databaseBytes(): int;

    /**
     * 递归统计目录字节数（目录不存在返回 0）
     */
    public function directoryBytes(string $absPath): int
    {
        if (! is_dir($absPath)) {
            return 0;
        }

        $total = 0;
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($absPath, \FilesystemIterator::SKIP_DOTS)
        );
        foreach ($it as $file) {
            if ($file->isFile()) {
                $total += $file->getSize();
            }
        }

        return $total;
    }

    /**
     * 导出涉及的目录清单（项目名 => 绝对路径）
     */
    protected function targetDirectories(): array
    {
        return [
            'uploads' => public_path('uploads'),
            'apps_code' => base_path('app/Apps'),
            'public_apps' => public_path('apps'),
        ];
    }

    /**
     * 完整估算结果
     *
     * @return array{
     *   items: array<int, array{name: string, source_bytes: int, est_stage_bytes: int, est_zip_bytes: int}>,
     *   required_peak_bytes: int
     * }
     */
    public function estimate(): array
    {
        $items = [];

        $dbBytes = $this->databaseBytes();
        $items[] = [
            'name' => 'database',
            'source_bytes' => $dbBytes,
            'est_stage_bytes' => (int) ceil($dbBytes * self::SQL_STAGE_RATIO),
            'est_zip_bytes' => (int) ceil($dbBytes * self::SQL_ZIP_RATIO),
        ];

        foreach ($this->targetDirectories() as $name => $path) {
            $bytes = $this->directoryBytes($path);
            $items[] = [
                'name' => $name,
                'source_bytes' => $bytes,
                'est_stage_bytes' => 0,
                'est_zip_bytes' => (int) ceil($bytes * self::FILE_ZIP_RATIO),
            ];
        }

        $stage = array_sum(array_column($items, 'est_stage_bytes'));
        $zip = array_sum(array_column($items, 'est_zip_bytes'));

        return [
            'items' => $items,
            'required_peak_bytes' => $stage + $zip + self::SAFETY_MARGIN_BYTES,
        ];
    }
}

/**
 * MySQL 估算器：information_schema 精确统计
 */
class MysqlSizeEstimator extends SizeEstimator
{
    public function databaseBytes(): int
    {
        $rows = DB::table('information_schema.TABLES')
            ->where('TABLE_SCHEMA', DB::connection()->getDatabaseName())
            ->whereNotIn('TABLE_NAME', self::skipTables())
            ->selectRaw('SUM(DATA_LENGTH + INDEX_LENGTH) AS total')
            ->value('total');

        return (int) ($rows ?? 0);
    }
}

/**
 * 回退估算器（sqlite 测试环境）：COUNT × 512B 近似
 */
class FallbackSizeEstimator extends SizeEstimator
{
    public function databaseBytes(): int
    {
        $skipped = self::skipTables();
        $total = 0;

        $tables = array_column(Schema::getConnection()->getSchemaBuilder()->getTables(), 'name');
        foreach ($tables as $table) {
            if (in_array($table, $skipped, true)) {
                continue;
            }
            try {
                $total += DB::table($table)->count() * 512;
            } catch (\Throwable) {
                continue;
            }
        }

        return $total;
    }
}
```

- [ ] **步骤 3.4：运行测试验证通过**

运行：`php artisan test --testsuite=Apps --filter=SizeEstimatorTest`
预期：PASS（6 个用例）

- [ ] **步骤 3.5：Commit**

```powershell
git add Services/SizeEstimator.php Tests/Unit/SizeEstimatorTest.php
git commit -m "feat(migrator): 实现磁盘空间保守估算器（MySQL精确/测试环境回退双驱动）"
```

---

### 任务 4：PrecheckService 预检服务 + MigratorConfig + 预检 API

**文件：**
- 创建：`Support/MigratorConfig.php`、`Services/PrecheckService.php`、`Controllers/Admin/ExportController.php`（最小版）
- 修改：`Routes/admin.php`（api 组：precheck）
- 测试：`Tests/Feature/PrecheckApiTest.php`

- [ ] **步骤 4.1：编写失败的测试**

`Tests/Feature/PrecheckApiTest.php`：

```php
<?php

namespace App\Apps\CmsproMigrator\Tests\Feature;

use App\Apps\CmsproMigrator\Tests\RunsAppMigrations;
use App\Models\AdminUser;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PrecheckApiTest extends TestCase
{
    use RunsAppMigrations;

    public static function adminLogin(): void
    {
        $user = AdminUser::query()->firstOrCreate(
            ['username' => 'admin'],
            ['password' => bcrypt('admin123'), 'status' => 1]
        );
        // 挂 Administrator 超管角色（id=1）通过权限中间件
        if (! $user->roles()->where('role_id', 1)->exists()) {
            $user->roles()->attach(1);
        }
        auth('admin')->login($user);
    }

    public function test_预检接口返回完整结构(): void
    {
        self::adminLogin();

        $resp = $this->getJson('/admin/cmspro/migrator/api/precheck');

        $resp->assertOk();
        $json = $resp->json('data');
        $this->assertArrayHasKey('pass', $json);
        $this->assertArrayHasKey('blockers', $json);
        $this->assertArrayHasKey('disk', $json);
        $this->assertArrayHasKey('items', $json);
        $this->assertArrayHasKey('env', $json);
        $this->assertArrayHasKey('settings', $json);
        $this->assertArrayHasKey('free_bytes', $json['disk']);
        $this->assertArrayHasKey('required_peak_bytes', $json['disk']);
        $this->assertArrayHasKey('zip_extension', $json['env']);
        $this->assertArrayHasKey('zip_aes_support', $json['env']);
        $this->assertArrayHasKey('storage_writable', $json['env']);
    }

    public function test_预检通过写5分钟缓存_未通过不写且给阻断项(): void
    {
        self::adminLogin();
        Cache::flush();

        $resp = $this->getJson('/admin/cmspro/migrator/api/precheck');
        $json = $resp->json('data');

        if ($json['pass'] === true) {
            $this->assertTrue(Cache::has('migrator_precheck_export_pass'));
        } else {
            $this->assertFalse(Cache::has('migrator_precheck_export_pass'));
            $this->assertNotEmpty($json['blockers']);
        }
    }

    public function test_未登录访问预检被拒绝(): void
    {
        $resp = $this->get('/admin/cmspro/migrator/api/precheck');
        $this->assertNotSame(200, $resp->getStatusCode());
    }
}
```

- [ ] **步骤 4.2：运行测试验证失败**

运行：`php artisan test --testsuite=Apps --filter=PrecheckApiTest`
预期：FAIL（路由不存在，404）

- [ ] **步骤 4.3：实现 MigratorConfig**

`Support/MigratorConfig.php`：

```php
<?php

namespace App\Apps\CmsproMigrator\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * 迁移应用配置读取器
 *
 * 读取 config_items 中 code 为 app_cmspro_migrator_{name} 的值，
 * 无记录时回落 Config/app.php 默认值，Cache 60 秒。
 */
class MigratorConfig
{
    private const PREFIX = 'app_cmspro_migrator_';

    private const CACHE_TTL = 60;

    private const NAMES = [
        'auto_delete_after_sync', 'package_retention_hours', 'volume_size_mb',
        'space_safety_percent', 'import_auto_backup', 'direct_token_ttl_minutes',
    ];

    public static function get(string $name, ?string $default = null): string
    {
        $value = Cache::remember('migrator_config_' . $name, self::CACHE_TTL, function () use ($name) {
            try {
                $row = DB::table('config_items')->where('code', self::PREFIX . $name)->value('value');
            } catch (\Throwable) {
                $row = null;
            }

            return ($row !== null && $row !== '') ? (string) $row : (string) config('apps.cmspro.migrator.' . $name, '');
        });

        if ($value === '' && $default !== null) {
            return $default;
        }

        return $value;
    }

    public static function enabled(string $name): bool
    {
        return self::get($name, '1') === '1';
    }

    public static function int(string $name, int $default): int
    {
        $value = self::get($name, (string) $default);

        return is_numeric($value) ? (int) $value : $default;
    }

    /**
     * 保存后清空全部配置缓存
     */
    public static function flushCache(): void
    {
        foreach (self::NAMES as $name) {
            Cache::forget('migrator_config_' . $name);
        }
    }
}
```

- [ ] **步骤 4.4：实现 PrecheckService**

`Services/PrecheckService.php`：

```php
<?php

namespace App\Apps\CmsproMigrator\Services;

use App\Apps\CmsproMigrator\Support\MigratorConfig;
use Illuminate\Support\Facades\Cache;
use ZipArchive;

/**
 * 导出/导入前置预检服务（任务启动硬性门槛）
 *
 * 导出预检：磁盘空间（保守估算峰值）+ zip 扩展 + AES 支持 + 存储可写 + 设置有效
 * 通过后写 5 分钟缓存标记，超期需重新预检（防止检查后磁盘被占满）。
 */
class PrecheckService
{
    private const PRECHECK_TTL_SECONDS = 300;

    /**
     * 导出预检
     */
    public function checkExport(): array
    {
        $estimate = SizeEstimator::make()->estimate();
        $freeBytes = (int) disk_free_space(storage_path());

        $blockers = [];

        // 1. 空间检查：峰值需求 ≤ 剩余空间 × 安全阈值
        $safetyPercent = min(100, max(10, MigratorConfig::int('space_safety_percent', 85)));
        $allowedBytes = (int) floor($freeBytes * $safetyPercent / 100);
        if ($estimate['required_peak_bytes'] > $allowedBytes) {
            $blockers[] = [
                'key' => 'disk_space',
                'message' => sprintf(
                    '磁盘空间不足：预估峰值占用 %s，安全阈值内可用 %s（阈值 %d%%），缺口 %s',
                    $this->humanSize($estimate['required_peak_bytes']),
                    $this->humanSize($allowedBytes),
                    $safetyPercent,
                    $this->humanSize($estimate['required_peak_bytes'] - $allowedBytes)
                ),
            ];
        }

        // 2. 环境检查
        $env = $this->checkEnvironment();
        if (! $env['zip_extension']) {
            $blockers[] = ['key' => 'zip_extension', 'message' => 'PHP zip 扩展未安装，无法打包迁移包'];
        }
        if (! $env['zip_aes_support']) {
            $blockers[] = ['key' => 'zip_aes_support', 'message' => 'ZipArchive 不支持 AES-256 加密（需 libzip >= 1.2），无法安全加密迁移包'];
        }
        if (! $env['storage_writable']) {
            $blockers[] = ['key' => 'storage_writable', 'message' => 'storage 目录不可写，无法写入迁移包'];
        }

        // 3. 设置有效性
        $settings = [
            'auto_delete_after_sync' => MigratorConfig::enabled('auto_delete_after_sync'),
            'package_retention_hours' => MigratorConfig::int('package_retention_hours', 72),
            'space_safety_percent' => $safetyPercent,
        ];
        if ($settings['package_retention_hours'] < 1) {
            $blockers[] = ['key' => 'retention_hours', 'message' => '备份包保留时长必须大于 0 小时，请先在设置中修正'];
        }

        $result = [
            'pass' => empty($blockers),
            'blockers' => $blockers,
            'disk' => [
                'free_bytes' => $freeBytes,
                'required_peak_bytes' => $estimate['required_peak_bytes'],
            ],
            'items' => $estimate['items'],
            'env' => $env,
            'settings' => $settings,
        ];

        if ($result['pass']) {
            Cache::put('migrator_precheck_export_pass', true, self::PRECHECK_TTL_SECONDS);
        } else {
            Cache::forget('migrator_precheck_export_pass');
        }

        return $result;
    }

    /**
     * 导入预检：磁盘空间（解压暂存 + 自动备份）
     */
    public function checkImport(int $zipBytes): array
    {
        $freeBytes = (int) disk_free_space(storage_path());
        $safetyPercent = min(100, max(10, MigratorConfig::int('space_safety_percent', 85)));
        $allowedBytes = (int) floor($freeBytes * $safetyPercent / 100);

        // 解压暂存（约包体积 1.6 倍）+ 源包保留 + 自动备份（约一份包体积）+ 100MB 余量
        $required = (int) ceil($zipBytes * 1.6) + $zipBytes * 2 + 104857600;

        $blockers = [];
        if ($required > $allowedBytes) {
            $blockers[] = [
                'key' => 'disk_space',
                'message' => sprintf(
                    '磁盘空间不足：导入预估需要 %s（解压暂存+自动备份），安全阈值内可用 %s',
                    $this->humanSize($required),
                    $this->humanSize($allowedBytes)
                ),
            ];
        }

        $env = $this->checkEnvironment();
        if (! $env['zip_extension'] || ! $env['zip_aes_support']) {
            $blockers[] = ['key' => 'zip_aes_support', 'message' => 'PHP zip 扩展或 AES-256 支持不可用，无法解密迁移包'];
        }

        $result = [
            'pass' => empty($blockers),
            'blockers' => $blockers,
            'disk' => ['free_bytes' => $freeBytes, 'required_peak_bytes' => $required],
        ];

        if ($result['pass']) {
            Cache::put('migrator_precheck_import_pass', true, self::PRECHECK_TTL_SECONDS);
        }

        return $result;
    }

    public function recentlyPassed(string $scene): bool
    {
        return Cache::has('migrator_precheck_' . $scene . '_pass');
    }

    protected function checkEnvironment(): array
    {
        $storageDir = storage_path('app_migrator');
        if (! is_dir($storageDir)) {
            @mkdir($storageDir, 0755, true);
        }

        return [
            'zip_extension' => class_exists(ZipArchive::class),
            'zip_aes_support' => $this->zipAesSupported(),
            'storage_writable' => is_dir($storageDir) && is_writable($storageDir),
        ];
    }

    /**
     * 探测 ZipArchive AES-256 支持：实际创建临时 zip 尝试加密条目
     */
    protected function zipAesSupported(): bool
    {
        if (! class_exists(ZipArchive::class)) {
            return false;
        }

        $tmp = tempnam(sys_get_temp_dir(), 'migrator_aes_probe');
        try {
            $zip = new ZipArchive();
            if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
                return false;
            }
            $ok = $zip->addFromString('probe.txt', 'probe');
            if ($ok) {
                $ok = $zip->setEncryptionName('probe.txt', ZipArchive::EM_AES_256, 'probe-password');
            }
            $zip->close();

            return (bool) $ok;
        } catch (\Throwable) {
            return false;
        } finally {
            @unlink($tmp);
        }
    }

    protected function humanSize(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        $size = (float) $bytes;
        while ($size >= 1024 && $i < count($units) - 1) {
            $size /= 1024;
            $i++;
        }

        return round($size, 2) . ' ' . $units[$i];
    }
}
```

- [ ] **步骤 4.5：最小版 ExportController 与路由**

`Controllers/Admin/ExportController.php`（本任务先建最小版，任务 7 补全）：

```php
<?php

namespace App\Apps\CmsproMigrator\Controllers\Admin;

use App\Apps\CmsproMigrator\Services\PrecheckService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class ExportController extends Controller
{
    /**
     * 导出预检：空间/环境/设置检查（任务启动硬性门槛）
     */
    public function precheck(): JsonResponse
    {
        $result = app(PrecheckService::class)->checkExport();

        return response()->json(['code' => 0, 'message' => 'success', 'data' => $result, 'timestamp' => time()]);
    }
}
```

`Routes/admin.php` 重写为：

```php
<?php

use App\Apps\CmsproMigrator\Controllers\Admin\ExportController;
use App\Apps\CmsproMigrator\Controllers\Admin\ImportController;
use Illuminate\Support\Facades\Route;

// 页面
Route::get('/export', [ExportController::class, 'index']);
Route::get('/import', [ImportController::class, 'index']);

// API
Route::prefix('api')->group(function () {
    Route::get('/precheck', [ExportController::class, 'precheck']);
});
```

> `ExportController::index` 与 `ImportController` 在任务 7/10 实现，此时先创建文件避免路由类加载报错：`ImportController` 先放空类。同时给 `ExportController` 临时加 `public function index() { abort(503, '任务 7 实现'); }`，任务 7 替换为正式实现。

`Controllers/Admin/ImportController.php`（占位）：

```php
<?php

namespace App\Apps\CmsproMigrator\Controllers\Admin;

use App\Http\Controllers\Controller;

class ImportController extends Controller
{
    // 任务 10 补全
}
```

- [ ] **步骤 4.6：运行测试验证通过**

运行：`php artisan test --testsuite=Apps --filter=PrecheckApiTest`
预期：PASS（3 个用例）

- [ ] **步骤 4.7：Commit**

```powershell
git add Support/ Services/PrecheckService.php Controllers/ Routes/admin.php Tests/Feature/PrecheckApiTest.php
git commit -m "feat(migrator): 实现导出前置预检（空间保守估算+AES探测+5分钟时效门槛）"
```

---

### 任务 5：SettingController 设置接口

**文件：**
- 创建：`Controllers/Admin/SettingController.php`
- 修改：`Routes/admin.php`（api 组追加 2 条）
- 测试：`Tests/Feature/SettingApiTest.php`

- [ ] **步骤 5.1：编写失败的测试**

`Tests/Feature/SettingApiTest.php`：

```php
<?php

namespace App\Apps\CmsproMigrator\Tests\Feature;

use App\Apps\CmsproMigrator\Tests\RunsAppMigrations;
use App\Models\AdminUser;
use Tests\TestCase;

class SettingApiTest extends TestCase
{
    use RunsAppMigrations;

    public static function adminLogin(): void
    {
        $user = AdminUser::query()->firstOrCreate(
            ['username' => 'admin'],
            ['password' => bcrypt('admin123'), 'status' => 1]
        );
        if (! $user->roles()->where('role_id', 1)->exists()) {
            $user->roles()->attach(1);
        }
        auth('admin')->login($user);
    }

    public function test_读取设置返回六项(): void
    {
        self::adminLogin();

        $resp = $this->getJson('/admin/cmspro/migrator/api/settings');

        $resp->assertOk();
        $data = $resp->json('data');
        foreach (['auto_delete_after_sync', 'package_retention_hours', 'volume_size_mb',
                     'space_safety_percent', 'import_auto_backup', 'direct_token_ttl_minutes'] as $key) {
            $this->assertArrayHasKey($key, $data);
        }
    }

    public function test_白名单内字段可保存(): void
    {
        self::adminLogin();

        $resp = $this->postJson('/admin/cmspro/migrator/api/settings', [
            'auto_delete_after_sync' => '0',
            'package_retention_hours' => '48',
        ]);

        $resp->assertOk();
        $this->assertDatabaseHas('config_items', [
            'code' => 'app_cmspro_migrator_auto_delete_after_sync',
            'value' => '0',
        ]);
        $this->assertDatabaseHas('config_items', [
            'code' => 'app_cmspro_migrator_package_retention_hours',
            'value' => '48',
        ]);
    }

    public function test_白名单外字段被拒绝(): void
    {
        self::adminLogin();

        $resp = $this->postJson('/admin/cmspro/migrator/api/settings', [
            'hack_field' => 'evil',
        ]);

        $this->assertSame(42200, $resp->json('code'));
    }

    public function test_数值字段非法值被拒绝(): void
    {
        self::adminLogin();

        $resp = $this->postJson('/admin/cmspro/migrator/api/settings', [
            'package_retention_hours' => 'abc',
        ]);

        $this->assertSame(42200, $resp->json('code'));
    }
}
```

- [ ] **步骤 5.2：运行测试验证失败**

运行：`php artisan test --testsuite=Apps --filter=SettingApiTest`
预期：FAIL（路由不存在）

- [ ] **步骤 5.3：实现 SettingController 与路由**

`Controllers/Admin/SettingController.php`：

```php
<?php

namespace App\Apps\CmsproMigrator\Controllers\Admin;

use App\Apps\CmsproMigrator\Support\MigratorConfig;
use App\Http\Controllers\Controller;
use App\Models\ConfigItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 迁移设置接口（导出向导内嵌设置确认步骤使用）
 *
 * 保存采用 ALLOWED_RULES 白名单 + 类型校验，防止越权写其他配置项。
 */
class SettingController extends Controller
{
    /**
     * 可保存字段白名单：字段 => 校验规则
     */
    private const ALLOWED_RULES = [
        'auto_delete_after_sync' => ['in:0,1'],
        'package_retention_hours' => ['integer', 'min:1', 'max:8760'],
        'volume_size_mb' => ['integer', 'min:5', 'max:1024'],
        'space_safety_percent' => ['integer', 'min:10', 'max:100'],
        'import_auto_backup' => ['in:0,1'],
        'direct_token_ttl_minutes' => ['integer', 'min:5', 'max:1440'],
    ];

    public function show(): JsonResponse
    {
        $data = [];
        foreach (array_keys(self::ALLOWED_RULES) as $key) {
            $data[$key] = MigratorConfig::get($key);
        }

        return response()->json(['code' => 0, 'message' => 'success', 'data' => $data, 'timestamp' => time()]);
    }

    public function save(Request $request): JsonResponse
    {
        // 白名单外的字段一律拒绝
        $extra = array_diff(array_keys($request->all()), array_keys(self::ALLOWED_RULES), ['_token']);
        if (! empty($extra)) {
            return response()->json(['code' => 42200, 'message' => '存在不允许保存的字段：' . implode(',', $extra), 'data' => null, 'timestamp' => time()]);
        }

        $input = $request->all(array_keys(self::ALLOWED_RULES));

        // 类型校验（仅校验请求中出现的字段）
        $rules = [];
        foreach (self::ALLOWED_RULES as $key => $keyRules) {
            if (array_key_exists($key, $input)) {
                $rules[$key] = $keyRules;
            }
        }
        $validator = \Validator::make($input, $rules);
        if ($validator->fails()) {
            return response()->json(['code' => 42200, 'message' => implode('；', $validator->errors()->all()), 'data' => null, 'timestamp' => time()]);
        }

        foreach (array_keys($rules) as $key) {
            ConfigItem::where('code', 'app_cmspro_migrator_' . $key)->update(['value' => (string) $input[$key]]);
        }

        MigratorConfig::flushCache();

        return response()->json(['code' => 0, 'message' => '设置已保存', 'data' => null, 'timestamp' => time()]);
    }
}
```

`Routes/admin.php` api 组追加（同时顶部 use SettingController）：

```php
    Route::get('/settings', [SettingController::class, 'show']);
    Route::post('/settings', [SettingController::class, 'save']);
```

- [ ] **步骤 5.4：运行测试验证通过**

运行：`php artisan test --testsuite=Apps --filter=SettingApiTest`
预期：PASS（4 个用例）

- [ ] **步骤 5.5：Commit**

```powershell
git add Controllers/Admin/SettingController.php Routes/admin.php Tests/Feature/SettingApiTest.php
git commit -m "feat(migrator): 设置读取与白名单保存接口（向导内嵌设置确认步骤）"
```

### 任务 6：PackageExportService 导出核心服务

**文件：**
- 创建：`Services/PackageExportService.php`
- 测试：`Tests/Unit/PackageExportServiceTest.php`

**复用的框架设施（动手前先读这两个文件）：**
- `app/Helpers/DatabaseBackupHelper.php`：`buildInsertSql()` / `checkSplit()` / `writeVolumeManifest()`（注意：**不要用** `streamTableDataPage()` / `streamRestore()`——前者用 MySQL 专用的 `SHOW CREATE TABLE` 且不做加密解密，后者用 sqlite 不支持的 `SET FOREIGN_KEY_CHECKS`）
- `app/Services/KeyMigrationService.php`：`isEncryptedValue()` / `tryDecrypt()`（加密串识别与解密）

- [ ] **步骤 6.1：编写失败的测试**

`Tests/Unit/PackageExportServiceTest.php`：

```php
<?php

namespace App\Apps\CmsproMigrator\Tests\Unit;

use App\Apps\CmsproMigrator\Models\ExportPackage;
use App\Apps\CmsproMigrator\Services\PackageExportService;
use App\Apps\CmsproMigrator\Tests\RunsAppMigrations;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;
use ZipArchive;

class PackageExportServiceTest extends TestCase
{
    use RunsAppMigrations;

    private PackageExportService $service;

    private string $plainSecret = '敏感明文-data-123';

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new PackageExportService();

        // 准备数据：系统表 + 应用表（带加密字段）
        \DB::table('admin_users')->insert([
            'username' => 'tester',
            'password' => bcrypt('pass'),
            'status' => 1,
            'create_time' => now()->format('Y-m-d H:i:s'),
            'update_time' => now()->format('Y-m-d H:i:s'),
        ]);
        \DB::table('app_cmspro_migrator_packages')->insert([
            'status' => 'done',
            'file_path' => '',
            'file_size' => 0,
            'error_message' => Crypt::encryptString($this->plainSecret),
            'create_time' => now()->format('Y-m-d H:i:s'),
            'update_time' => now()->format('Y-m-d H:i:s'),
        ]);
    }

    protected function tearDown(): void
    {
        // 清理运行目录，避免测试残留
        $dir = storage_path('app_migrator');
        if (is_dir($dir)) {
            foreach (glob($dir . '/packages/*') ?: [] as $f) {
                @unlink($f);
            }
            foreach (glob($dir . '/staging/*') ?: [] as $d) {
                foreach (glob($d . '/*') ?: [] as $f) {
                    is_dir($f) ? @rmdir($f) : @unlink($f);
                }
                @rmdir($d);
            }
        }
        parent::tearDown();
    }

    public function test_生成密码为32位hex(): void
    {
        $pwd = $this->service->generatePassword();

        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $pwd);
    }

    public function test_导出生成加密包且条目齐全(): void
    {
        $pkg = ExportPackage::create(['status' => 'packaging', 'file_path' => '', 'file_size' => 0, 'stats' => [], 'progress' => []]);
        $password = $this->service->generatePassword();

        $stats = $this->service->export($pkg, $password);

        $this->assertFileExists($pkg->file_path);
        $this->assertGreaterThan(0, $pkg->file_size);
        $this->assertSame('done', $pkg->status);
        $this->assertArrayHasKey('tables', $stats);
        $this->assertArrayHasKey('table_rows', $stats);
        $this->assertArrayHasKey('file_counts', $stats);

        // 用密码可打开，且条目齐全
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($pkg->file_path));
        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $names[] = $zip->getNameIndex($i);
        }
        foreach (['manifest.json', 'database/db_backup.sql', 'database/volume_manifest.json', 'uploads.zip', 'apps_code.zip', 'public_apps.zip'] as $entry) {
            $this->assertContains($entry, $names, "缺少条目 {$entry}");
        }

        // manifest 结构与签名
        $manifest = json_decode($zip->getFromName('manifest.json'), true);
        $this->assertSame(1, $manifest['format_version']);
        $this->assertArrayHasKey('signature', $manifest);
        $this->assertSame(
            PackageExportService::manifestSignature(PackageExportService::stripSignature($manifest)),
            $manifest['signature']
        );
        $zip->close();
    }

    public function test_加密字段被解密并记录清单(): void
    {
        $pkg = ExportPackage::create(['status' => 'packaging', 'file_path' => '', 'file_size' => 0, 'stats' => [], 'progress' => []]);
        $password = $this->service->generatePassword();
        $this->service->export($pkg, $password);

        // 从暂存产物验证：直接重新导出到指定目录（不加密壳）检查 encrypt_map
        $dbDir = storage_path('app_migrator/staging/test_encmap_' . uniqid());
        mkdir($dbDir, 0755, true);
        $this->service->exportDatabaseTo($dbDir, null);

        $mapFile = $dbDir . '/encrypt_map/app_cmspro_migrator_packages.json';
        $this->assertFileExists($mapFile);
        $map = json_decode((string) file_get_contents($mapFile), true);
        $this->assertNotEmpty($map);
        $this->assertContains('error_message', $map[0]['columns']);

        // SQL 中是明文（不含密文前缀 eyJpdiI6）
        $sql = (string) file_get_contents($dbDir . '/db_backup.sql');
        $this->assertStringContainsString('敏感明文-data-123', $sql);
        $this->assertStringNotContainsString('eyJpdiI6', $sql);

        // encrypt_map 目录打包时移动走了？——export() 会清理暂存，这里独立目录手动清理
        foreach (glob($dbDir . '/*') ?: [] as $f) {
            is_dir($f) ? @rmdir($f) : @unlink($f);
        }
        @unlink($dbDir . '/.count_' . md5('app_cmspro_migrator_packages') . '.json');
        @rmdir($dbDir);
    }

    public function test_运行时表被排除(): void
    {
        $tables = $this->service->exportableTables();

        $this->assertNotContains('sessions', $tables);
        $this->assertNotContains('cache', $tables);
        $this->assertContains('admin_users', $tables);
        $this->assertContains('migrations', $tables); // migrations 表要迁移，保证应用迁移记录一致
    }

    public function test_密码校验(): void
    {
        $password = $this->service->generatePassword();
        $hint = hash('sha256', $password);

        $this->assertTrue(PackageExportService::verifyPassword($password, $hint));
        $this->assertFalse(PackageExportService::verifyPassword('wrong-password', $hint));
    }
}
```

- [ ] **步骤 6.2：运行测试验证失败**

运行：`php artisan test --testsuite=Apps --filter=PackageExportServiceTest`
预期：FAIL（Class "App\Apps\CmsproMigrator\Services\PackageExportService" not found）

- [ ] **步骤 6.3：实现 PackageExportService**

`Services/PackageExportService.php`：

```php
<?php

namespace App\Apps\CmsproMigrator\Services;

use App\Apps\CmsproMigrator\Models\ExportPackage;
use App\Apps\CmsproMigrator\Support\MigratorConfig;
use App\Helpers\DatabaseBackupHelper;
use App\Services\KeyMigrationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use ZipArchive;

/**
 * 迁移包导出核心服务
 *
 * 导出流程（三阶段）：
 * 1. 数据库 → 分卷 SQL（加密字段解密为明文 + encrypt_map 清单）
 * 2. 文件目录 → 三个内嵌普通 zip（uploads / apps_code / public_apps）
 * 3. 外层 AES-256 加密 zip（manifest.json 签名 + 全部条目加密）
 *
 * 说明：
 * - 不复用 DatabaseBackupHelper::streamTableDataPage()：它用 MySQL 专用
 *   SHOW CREATE TABLE 且不支持加密字段解密，本服务自行实现逐表导出
 * - 建表语句跨驱动：mysql 用 SHOW CREATE TABLE，sqlite 用 sqlite_master
 * - buildInsertSql 用反引号包裹标识符，MySQL 与 sqlite 均兼容
 */
class PackageExportService
{
    private const FORMAT_VERSION = 1;

    public static function runtimeDir(): string
    {
        return storage_path('app_migrator');
    }

    public static function packagesDir(): string
    {
        return storage_path('app_migrator/packages');
    }

    /**
     * 生成 32 位随机 hex 包密码（界面展示一次，仅存 sha256 到 password_hint_hash）
     */
    public function generatePassword(): string
    {
        return bin2hex(random_bytes(16));
    }

    public static function verifyPassword(string $password, string $hintHash): bool
    {
        return hash('sha256', $password) === $hintHash;
    }

    /**
     * 可导出表清单：全量表，排除运行时表（会话/缓存/队列，迁移无意义）
     *
     * @return array<int, string>
     */
    public function exportableTables(): array
    {
        $skip = SizeEstimator::skipTables();

        $tables = array_column(
            Schema::getConnection()->getSchemaBuilder()->getTables(),
            'name'
        );

        return array_values(array_filter($tables, fn (string $t) => ! in_array($t, $skip, true)));
    }

    /**
     * 导出全流程：生成加密迁移包并更新模型
     *
     * @param callable(array): void|null $progress 进度回调
     * @return array 统计快照（写入 packages.stats）
     */
    public function export(ExportPackage $package, string $password, ?callable $progress = null): array
    {
        $stageDir = self::runtimeDir() . '/staging/pkg_' . $package->id . '_' . date('YmdHis');
        $this->ensureDir($stageDir);

        try {
            // 阶段 1：数据库 SQL + encrypt_map
            $dbDir = $stageDir . '/database';
            $this->ensureDir($dbDir);
            $dbStats = $this->exportDatabaseTo($dbDir, $progress);

            // 阶段 2：文件目录 → 内嵌 zip
            $fileCounts = $this->packFileDirectories($stageDir, $progress);

            // 阶段 3：manifest + 外层加密 zip
            $stats = array_merge($dbStats, ['file_counts' => $fileCounts]);
            $manifest = $this->buildManifest($stats);
            $zipName = 'migrate_' . date('YmdHis') . '_' . $package->id . '.zip';
            $zipPath = self::packagesDir() . '/' . $zipName;

            $this->ensureDir(self::packagesDir());
            $this->finalizeZip($stageDir, $zipPath, $password, $manifest);

            // 更新模型
            $package->status = 'done';
            $package->file_path = $zipPath;
            $package->file_size = (int) filesize($zipPath);
            $package->password_hint_hash = hash('sha256', $password);
            $package->stats = $stats;
            $package->progress = ['phase' => 'done', 'message' => '导出完成'];
            $package->auto_delete = MigratorConfig::enabled('auto_delete_after_sync') ? 1 : 0;
            $package->save();

            return $stats;
        } finally {
            $this->removeDir($stageDir);
        }
    }

    /**
     * 数据库导出到指定目录（public：导入端「导入前自动备份」复用此方法）
     *
     * 产物：
     * - db_backup.sql[.partN.sql] 分卷 SQL（含 DROP+CREATE+INSERT）
     * - volume_manifest.json 分卷清单
     * - encrypt_map/{table}.json 加密字段清单（行 id + 列名）
     *
     * @return array{tables: array<int,string>, table_rows: array<string,int>, encrypted_values: int}
     */
    public function exportDatabaseTo(string $dbDir, ?callable $progress = null): array
    {
        $keyMigration = app(KeyMigrationService::class);
        $tables = $this->exportableTables();
        $volumeSizeMB = max(5, MigratorConfig::int('volume_size_mb', 50));

        $tableRows = [];
        $encryptedTotal = 0;
        $tableIndex = 0;
        $tableTotal = count($tables);

        foreach ($tables as $table) {
            $tableIndex++;
            $this->notify($progress, [
                'phase' => 'database',
                'table' => $table,
                'table_index' => $tableIndex,
                'table_total' => $tableTotal,
                'rows_done' => 0,
                'message' => "导出表 {$table}",
            ]);

            $result = $this->exportSingleTable($table, $dbDir, $volumeSizeMB, $keyMigration);
            $tableRows[$table] = $result['rows'];
            $encryptedTotal += $result['encrypted'];

            if ($result['map'] !== []) {
                file_put_contents(
                    $dbDir . '/encrypt_map/' . $table . '.json',
                    json_encode($result['map'], JSON_UNESCAPED_UNICODE)
                );
            }
        }

        $sqlFiles = array_map('basename', glob($dbDir . '/*.sql') ?: []);
        sort($sqlFiles);
        DatabaseBackupHelper::writeVolumeManifest($dbDir, $volumeSizeMB, $tables, $sqlFiles);

        return [
            'tables' => $tables,
            'table_rows' => $tableRows,
            'encrypted_values' => $encryptedTotal,
        ];
    }

    /**
     * 导出单表：DDL + 逐行 INSERT（加密列解密为明文并记录清单）
     *
     * @return array{rows: int, encrypted: int, map: array<int, array{id: mixed, columns: array<int,string>}>}
     */
    protected function exportSingleTable(string $table, string $dbDir, int $volumeSizeMB, KeyMigrationService $keyMigration): array
    {
        $fh = $this->openAppendVolume($dbDir);
        $partCounter = $this->latestPartCounter($dbDir);

        fwrite($fh, "DROP TABLE IF EXISTS `{$table}`;\n");
        fwrite($fh, $this->getCreateTableSql($table) . ";\n\n");

        $rows = 0;
        $encrypted = 0;
        $map = [];
        $columns = null;

        $handleRow = function (object $row) use (&$fh, &$partCounter, &$rows, &$encrypted, &$map, &$columns, $table, $dbDir, $volumeSizeMB, $keyMigration): void {
            $data = (array) $row;
            if ($columns === null) {
                $columns = array_keys($data);
            }

            $encCols = [];
            foreach ($data as $col => $value) {
                if ($keyMigration->isEncryptedValue($value)) {
                    $plain = $keyMigration->tryDecrypt($value);
                    if ($plain !== null) {
                        $data[$col] = $plain;
                        $encCols[] = (string) $col;
                    }
                }
            }

            if ($encCols !== []) {
                $map[] = ['id' => $row->id ?? null, 'columns' => $encCols];
                $encrypted += count($encCols);
            }

            fwrite($fh, DatabaseBackupHelper::buildInsertSql($table, $columns, array_values($data)));
            DatabaseBackupHelper::checkSplit($fh, $partCounter, $dbDir, $volumeSizeMB);
            $rows++;
        };

        if (in_array('id', Schema::getColumnListing($table), true)) {
            DB::table($table)->orderBy('id')->chunkById(500, function ($chunk) use ($handleRow): void {
                foreach ($chunk as $row) {
                    $handleRow($row);
                }
            });
        } else {
            // 无 id 列的表（如 migrations）用 offset 分页（此类表通常很小）
            DB::table($table)->orderBy('migration')->chunk(500, function ($chunk) use ($handleRow): void {
                foreach ($chunk as $row) {
                    $handleRow($row);
                }
            });
        }

        fclose($fh);

        return ['rows' => $rows, 'encrypted' => $encrypted, 'map' => $map];
    }

    /**
     * 跨驱动获取建表语句（不含结尾分号）
     */
    protected function getCreateTableSql(string $table): string
    {
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            $row = DB::selectOne("SHOW CREATE TABLE `{$table}`");

            return (string) $row->{'Create Table'};
        }

        // sqlite（测试环境）：DDL 存于 sqlite_master
        $row = DB::selectOne('SELECT sql FROM sqlite_master WHERE type = ? AND name = ?', ['table', $table]);

        if ($row === null || $row->sql === null) {
            throw new \RuntimeException("无法获取表 {$table} 的建表语句");
        }

        return (string) $row->sql;
    }

    /**
     * 三个文件目录打包为内嵌普通 zip（外层统一 AES 加密，内层不重复加密）
     *
     * @return array<string, int> 目录名 => 文件数
     */
    protected function packFileDirectories(string $stageDir, ?callable $progress = null): array
    {
        $targets = [
            'uploads' => ['source' => public_path('uploads'), 'excludeDirs' => [], 'excludeFiles' => []],
            'apps_code' => ['source' => base_path('app/Apps'), 'excludeDirs' => ['.git'], 'excludeFiles' => ['.env']],
            'public_apps' => ['source' => public_path('apps'), 'excludeDirs' => [], 'excludeFiles' => []],
        ];

        $counts = [];
        foreach ($targets as $name => $config) {
            $this->notify($progress, ['phase' => 'files', 'message' => "打包目录 {$name}"]);
            $zipPath = $stageDir . '/' . $name . '.zip';
            $counts[$name] = $this->packFileDirectory($config['source'], $zipPath, $config['excludeDirs'], $config['excludeFiles']);
        }

        return $counts;
    }

    /**
     * 单目录打包（目录不存在生成空 zip，保证包结构统一）
     */
    protected function packFileDirectory(string $sourceDir, string $zipPath, array $excludeDirs, array $excludeFiles): int
    {
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException("无法创建 {$zipPath}");
        }

        $count = 0;
        if (is_dir($sourceDir)) {
            $it = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($sourceDir, \FilesystemIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::LEAVES_ONLY
            );
            foreach ($it as $file) {
                $relative = ltrim(str_replace('\\', '/', substr($file->getPathname(), strlen($sourceDir))), '/');

                // 排除目录：相对路径首段命中即跳过
                $segments = explode('/', $relative);
                if ($excludeDirs !== [] && in_array($segments[0], $excludeDirs, true)) {
                    continue;
                }
                if (in_array(basename($relative), $excludeFiles, true)) {
                    continue;
                }

                $zip->addFile($file->getPathname(), $relative);
                $count++;
            }
        }
        $zip->close();

        return $count;
    }

    /**
     * 组装 manifest（含签名）
     */
    protected function buildManifest(array $stats): array
    {
        $manifest = [
            'format_version' => self::FORMAT_VERSION,
            'exported_at' => date('Y-m-d H:i:s'),
            'cmspro_version' => (string) config('cmspro.version', ''),
            'tables' => $stats['tables'],
            'table_rows' => $stats['table_rows'],
            'file_counts' => $stats['file_counts'],
            'encrypted_values' => $stats['encrypted_values'],
        ];
        $manifest['signature'] = self::manifestSignature($manifest);

        return $manifest;
    }

    /**
     * manifest 签名：对除 signature 外全字段的 sha256
     */
    public static function manifestSignature(array $manifest): string
    {
        return hash('sha256', json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    public static function stripSignature(array $manifest): array
    {
        unset($manifest['signature']);

        return $manifest;
    }

    /**
     * 外层加密 zip：manifest.json + database/ + 三个内嵌 zip，全部条目 AES-256
     */
    protected function finalizeZip(string $stageDir, string $zipPath, string $password, array $manifest): void
    {
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException("无法创建迁移包 {$zipPath}");
        }

        $entries = [];
        foreach (glob($stageDir . '/database/*') ?: [] as $file) {
            if (is_file($file)) {
                $entries[] = ['path' => $file, 'name' => 'database/' . basename($file)];
            }
        }
        foreach (['uploads.zip', 'apps_code.zip', 'public_apps.zip'] as $name) {
            $entries[] = ['path' => $stageDir . '/' . $name, 'name' => $name];
        }

        foreach ($entries as $entry) {
            $zip->addFile($entry['path'], $entry['name']);
            $zip->setEncryptionName($entry['name'], ZipArchive::EM_AES_256, $password);
        }

        $zip->addFromString('manifest.json', json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $zip->setEncryptionName('manifest.json', ZipArchive::EM_AES_256, $password);

        if (! $zip->close()) {
            throw new \RuntimeException('迁移包加密写入失败（close 失败，请检查磁盘空间）');
        }
    }

    /**
     * 打开最新分卷追加写入（无分卷则创建 db_backup.sql）
     *
     * @return resource
     */
    protected function openAppendVolume(string $dbDir)
    {
        $files = glob($dbDir . '/*.sql') ?: [];
        if ($files === []) {
            $fh = fopen($dbDir . '/db_backup.sql', 'w');
        } else {
            usort($files, fn ($a, $b) => filemtime($b) <=> filemtime($a));
            $fh = fopen($files[0], 'a');
            fwrite($fh, "\n");
        }
        if ($fh === false) {
            throw new \RuntimeException("无法打开 SQL 分卷文件");
        }

        return $fh;
    }

    protected function latestPartCounter(string $dbDir): int
    {
        $files = glob($dbDir . '/*.sql') ?: [];
        usort($files, fn ($a, $b) => filemtime($b) <=> filemtime($a));
        if ($files !== [] && preg_match('/\.part(\d+)\.sql$/', $files[0], $m)) {
            return (int) $m[1];
        }

        return 1;
    }

    protected function notify(?callable $progress, array $payload): void
    {
        if ($progress !== null) {
            $progress($payload);
        }
    }

    protected function ensureDir(string $dir): void
    {
        if (! is_dir($dir) && ! mkdir($dir, 0755, true) && ! is_dir($dir)) {
            throw new \RuntimeException("无法创建目录 {$dir}");
        }
    }

    protected function removeDir(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        try {
            $it = new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS);
            $files = new \RecursiveIteratorIterator($it, \RecursiveIteratorIterator::CHILD_FIRST);
            foreach ($files as $file) {
                $file->isDir() ? @rmdir($file->getRealPath()) : @unlink($file->getRealPath());
            }
            @rmdir($dir);
        } catch (\Throwable) {
            // 清理失败不阻断主流程
        }
    }
}
```

> **实现注意：**
> 1. `exportDatabaseTo` 里写 encrypt_map 前需确保 `$dbDir . '/encrypt_map'` 目录存在——在 exportDatabaseTo 开头加 `$this->ensureDir($dbDir . '/encrypt_map');`
> 2. `chunkById` 回调内 `$handleRow` 闭包绑定 `$fh` / `$partCounter` 为**引用**（`use (&$fh, &$partCounter, ...)`）——checkSplit 切卷时会替换文件句柄，必须引用传递
> 3. `orderBy('migration')` 仅对 migrations 表假设成立；若未来出现其他无 id 且无 migration 列的表，catch 异常后改为全量 `get()`（小表兜底）

- [ ] **步骤 6.4：运行测试验证通过**

运行：`php artisan test --testsuite=Apps --filter=PackageExportServiceTest`
预期：PASS（5 个用例）

- [ ] **步骤 6.5：Commit**

```powershell
git add Services/PackageExportService.php Tests/Unit/PackageExportServiceTest.php
git commit -m "feat(migrator): 实现迁移包导出核心服务（分卷SQL+加密字段解密清单+AES-256打包）"
```

---

### 任务 7：ExportPackageJob + 导出 API + 导出视图

**文件：**
- 创建：`Jobs/ExportPackageJob.php`、`Views/Admin/export.blade.php`
- 修改：`Controllers/Admin/ExportController.php`（补全 index/start/status/download + 兜底清理）、`Routes/admin.php`
- 测试：`Tests/Feature/ExportApiTest.php`

- [ ] **步骤 7.1：编写失败的测试**

`Tests/Feature/ExportApiTest.php`：

```php
<?php

namespace App\Apps\CmsproMigrator\Tests\Feature;

use App\Apps\CmsproMigrator\Models\ExportPackage;
use App\Apps\CmsproMigrator\Tests\RunsAppMigrations;
use App\Models\AdminUser;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ExportApiTest extends TestCase
{
    use RunsAppMigrations;

    protected function loginAdmin(): void
    {
        $user = AdminUser::query()->firstOrCreate(
            ['username' => 'admin'],
            ['password' => bcrypt('admin123'), 'status' => 1]
        );
        if (! $user->roles()->where('role_id', 1)->exists()) {
            $user->roles()->attach(1);
        }
        auth('admin')->login($user);
    }

    protected function passPrecheck(): void
    {
        Cache::flush();
        $this->loginAdmin();
        $resp = $this->getJson('/admin/cmspro/migrator/api/precheck');
        if (! $resp->json('data.pass')) {
            $this->markTestSkipped('测试环境预检未通过（zip/AES 不可用）：' . json_encode($resp->json('data.blockers'), JSON_UNESCAPED_UNICODE));
        }
    }

    public function test_未预检直接启动被拒(): void
    {
        Cache::flush();
        $this->loginAdmin();

        $resp = $this->postJson('/admin/cmspro/migrator/api/export/start');

        $this->assertNotSame(0, $resp->json('code'));
        $this->assertStringContainsString('预检', (string) $resp->json('message'));
    }

    public function test_预检后启动导出并完成(): void
    {
        $this->passPrecheck();

        \DB::table('admin_users')->firstOrCreate(
            ['username' => 'export_tester'],
            ['password' => bcrypt('x'), 'status' => 1, 'create_time' => now()->format('Y-m-d H:i:s'), 'update_time' => now()->format('Y-m-d H:i:s')]
        );

        $resp = $this->postJson('/admin/cmspro/migrator/api/export/start');
        $resp->assertOk();
        $this->assertSame(0, $resp->json('code'));
        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', (string) $resp->json('data.password'));
        $packageId = $resp->json('data.id');

        // sync 队列：dispatch 后已同步执行完毕
        $pkg = ExportPackage::find($packageId);
        $this->assertNotNull($pkg);
        $this->assertSame('done', $pkg->status);
        $this->assertFileExists($pkg->file_path);

        // status 接口
        $statusResp = $this->getJson('/admin/cmspro/migrator/api/export/status?id=' . $packageId);
        $statusResp->assertOk();
        $this->assertSame('done', $statusResp->json('data.status'));

        @unlink($pkg->file_path);
    }

    public function test_存在进行中任务时重复启动被拒(): void
    {
        $this->passPrecheck();

        ExportPackage::create(['status' => 'packaging', 'file_path' => '', 'file_size' => 0, 'stats' => [], 'progress' => []]);

        $resp = $this->postJson('/admin/cmspro/migrator/api/export/start');

        $this->assertNotSame(0, $resp->json('code'));
    }

    public function test_下载接口返回zip流(): void
    {
        $this->passPrecheck();

        $resp = $this->postJson('/admin/cmspro/migrator/api/export/start');
        $packageId = $resp->json('data.id');
        $pkg = ExportPackage::find($packageId);

        $dl = $this->get('/admin/cmspro/migrator/api/export/download?id=' . $packageId);
        $dl->assertOk();
        $this->assertSame('application/zip', $dl->headers->get('Content-Type'));

        @unlink($pkg->file_path);
    }
}
```

- [ ] **步骤 7.2：运行测试验证失败**

运行：`php artisan test --testsuite=Apps --filter=ExportApiTest`
预期：FAIL（路由 api/export/start 不存在，404）

- [ ] **步骤 7.3：实现 ExportPackageJob**

`Jobs/ExportPackageJob.php`：

```php
<?php

namespace App\Apps\CmsproMigrator\Jobs;

use App\Apps\CmsproMigrator\Models\ExportPackage;
use App\Apps\CmsproMigrator\Services\PackageExportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * 迁移包导出 Job（队列异步执行，前端轮询 packages.progress）
 *
 * 注意：包密码经构造函数进入队列负载；database 驱动下 jobs 表短暂存在明文，
 * 任务完成即删（权衡：避免密码二次加密引入的密钥循环依赖，可接受）。
 */
class ExportPackageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 3600;

    public function __construct(
        public int $packageId,
        public string $password,
    ) {}

    public function handle(PackageExportService $service): void
    {
        $package = ExportPackage::find($this->packageId);
        if ($package === null) {
            Log::warning('[cmspro.migrator] 导出任务不存在', ['package_id' => $this->packageId]);

            return;
        }

        $package->update([
            'status' => 'packaging',
            'progress' => ['phase' => 'database', 'message' => '开始导出'],
        ]);

        // 表级粒度进度写库（phase/table 变化时落一次，避免高频写库）
        $lastKey = '';
        $service->export($package, $this->password, function (array $p) use ($package, &$lastKey): void {
            $key = ($p['phase'] ?? '') . '|' . ($p['table'] ?? '') . '|' . ($p['message'] ?? '');
            if ($key !== $lastKey) {
                $lastKey = $key;
                $package->progress = $p;
                $package->save();
            }
        });

        Log::info('[cmspro.migrator] 导出完成', ['package_id' => $this->packageId]);
    }

    public function failed(\Throwable $exception): void
    {
        ExportPackage::where('id', $this->packageId)->update([
            'status' => 'failed',
            'error_message' => $exception->getMessage(),
        ]);
        Log::error('[cmspro.migrator] 导出任务失败', [
            'package_id' => $this->packageId,
            'error' => $exception->getMessage(),
        ]);
    }
}
```

- [ ] **步骤 7.4：补全 ExportController 与路由**

`Controllers/Admin/ExportController.php` 重写为：

```php
<?php

namespace App\Apps\CmsproMigrator\Controllers\Admin;

use App\Apps\CmsproMigrator\Jobs\ExportPackageJob;
use App\Apps\CmsproMigrator\Models\ExportPackage;
use App\Apps\CmsproMigrator\Services\PackageExportService;
use App\Apps\CmsproMigrator\Services\PrecheckService;
use App\Apps\CmsproMigrator\Support\MigratorConfig;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * 导出控制器：向导页 + 预检/启动/进度/下载 API
 */
class ExportController extends Controller
{
    public function index()
    {
        // 兜底清理：超期下载型迁移包（设计文档 5.1 保留时长兜底）
        $this->cleanupExpiredPackages();

        return view('cmspro.migrator::Admin.export');
    }

    /**
     * 导出预检：空间/环境/设置检查（任务启动硬性门槛）
     */
    public function precheck(): JsonResponse
    {
        $result = app(PrecheckService::class)->checkExport();

        return response()->json(['code' => 0, 'message' => 'success', 'data' => $result, 'timestamp' => time()]);
    }

    /**
     * 启动导出：预检缓存有效才能启动；密码仅本次响应返回一次
     */
    public function start(Request $request): JsonResponse
    {
        if (! app(PrecheckService::class)->recentlyPassed('export')) {
            return response()->json(['code' => 40900, 'message' => '预检未通过或已超时（有效期 5 分钟），请重新执行预检', 'data' => null, 'timestamp' => time()]);
        }

        if (ExportPackage::whereIn('status', ['pending', 'packaging'])->exists()) {
            return response()->json(['code' => 40901, 'message' => '已有进行中的导出任务，请等待完成后再启动', 'data' => null, 'timestamp' => time()]);
        }

        $password = app(PackageExportService::class)->generatePassword();

        $package = ExportPackage::create([
            'status' => 'pending',
            'file_path' => '',
            'file_size' => 0,
            'stats' => [],
            'progress' => ['phase' => 'pending', 'message' => '排队中'],
        ]);

        ExportPackageJob::dispatch($package->id, $password);

        Log::info('[cmspro.migrator] 导出任务已启动', ['package_id' => $package->id]);

        // 密码仅此一次返回（库中只存 sha256），前端必须立即展示并让用户保存
        return response()->json(['code' => 0, 'message' => '导出任务已启动', 'data' => ['id' => $package->id, 'password' => $password], 'timestamp' => time()]);
    }

    /**
     * 导出进度轮询
     */
    public function status(Request $request): JsonResponse
    {
        $package = ExportPackage::findOrFail((int) $request->query('id', 0));

        return response()->json(['code' => 0, 'message' => 'success', 'data' => [
            'id' => $package->id,
            'status' => $package->status,
            'progress' => $package->progress,
            'stats' => $package->stats,
            'file_size' => $package->file_size,
            'error_message' => $package->error_message,
        ], 'timestamp' => time()]);
    }

    /**
     * 迁移包下载（流式输出）
     */
    public function download(Request $request): StreamedResponse
    {
        $package = ExportPackage::findOrFail((int) $request->query('id', 0));

        if ($package->status !== 'done' || ! is_file($package->file_path)) {
            abort(404, '迁移包不存在或尚未生成完成');
        }

        return response()->streamDownload(function () use ($package) {
            $out = fopen('php://output', 'wb');
            $in = fopen($package->file_path, 'rb');
            while (! feof($in)) {
                fwrite($out, (string) fread($in, 1048576));
            }
            fclose($in);
            fclose($out);
        }, basename($package->file_path), ['Content-Type' => 'application/zip']);
    }

    /**
     * 超期包兜底清理：创建时间超过保留时长的包删除记录与文件
     */
    protected function cleanupExpiredPackages(): void
    {
        try {
            $hours = max(1, MigratorConfig::int('package_retention_hours', 72));
            $expired = ExportPackage::where('create_time', '<', now()->subHours($hours)->format('Y-m-d H:i:s'))->get();

            foreach ($expired as $package) {
                if ($package->file_path !== '' && is_file($package->file_path)) {
                    @unlink($package->file_path);
                }
                $package->delete();
            }
        } catch (\Throwable $e) {
            Log::warning('[cmspro.migrator] 超期包清理失败', ['error' => $e->getMessage()]);
        }
    }
}
```

`Routes/admin.php` api 组补全为：

```php
Route::prefix('api')->group(function () {
    Route::get('/precheck', [ExportController::class, 'precheck']);
    Route::get('/settings', [SettingController::class, 'show']);
    Route::post('/settings', [SettingController::class, 'save']);
    Route::post('/export/start', [ExportController::class, 'start']);
    Route::get('/export/status', [ExportController::class, 'status']);
    Route::get('/export/download', [ExportController::class, 'download']);
});
```

- [ ] **步骤 7.5：实现导出向导视图**

`Views/Admin/export.blade.php`（三步向导：预检 → 设置确认 → 导出执行；遵循应用视图规范，完整 HTML 结构 + pear/layui 公共资源 + CSRF + 401 处理）：

```blade
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>一键迁移 · 数据导出</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    @include('admin.partials.permission-script')
    <style>
        .step-bar { display: flex; gap: 8px; margin-bottom: 16px; }
        .step-item { flex: 1; text-align: center; padding: 10px 0; background: #f5f5f5; border-radius: 4px; color: #999; font-size: 14px; }
        .step-item.active { background: #1e9fff; color: #fff; }
        .step-item.passed { background: #16baaa; color: #fff; }
        .blocker-list li { color: #c62828; line-height: 1.8; }
        .kv-row { display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px dashed #eee; font-size: 13px; }
        .pwd-box { background: #fff3cd; border: 1px solid #ffe69c; padding: 10px 14px; border-radius: 4px; font-family: monospace; font-size: 16px; word-break: break-all; margin: 8px 0; }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">一键迁移 · 数据导出（旧系统）</div>
        <div class="layui-card-body">
            {{-- 步骤条 --}}
            <div class="step-bar">
                <div class="step-item active" id="stepTab1">① 环境预检</div>
                <div class="step-item" id="stepTab2">② 设置确认</div>
                <div class="step-item" id="stepTab3">③ 导出执行</div>
            </div>

            {{-- ========== 步骤 1：预检 ========== --}}
            <div id="stepPane1">
                <div id="precheckBlockers" class="layui-alert layui-alert-danger" style="display:none;"></div>
                <div id="precheckDetail">
                    <blockquote class="layui-elem-quote layui-quote-nm" style="font-size:13px;">
                        预检内容：磁盘空间（保守估算导出峰值占用）、zip 扩展与 AES-256 支持、存储目录可写、设置有效性。
                        预检通过后有效期 5 分钟，超时需重新预检。
                    </blockquote>
                    <div class="layui-row layui-col-space10">
                        <div class="layui-col-md6">
                            <div class="layui-card">
                                <div class="layui-card-header">磁盘空间</div>
                                <div class="layui-card-body" id="diskInfo">检查中…</div>
                            </div>
                        </div>
                        <div class="layui-col-md6">
                            <div class="layui-card">
                                <div class="layui-card-header">环境与设置</div>
                                <div class="layui-card-body" id="envInfo">检查中…</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div style="margin-top:14px; text-align:center;">
                    <button class="layui-btn" id="recheckBtn">重新预检</button>
                    <button class="layui-btn" id="toStep2Btn" disabled>下一步：设置确认</button>
                </div>
            </div>

            {{-- ========== 步骤 2：设置确认 ========== --}}
            <div id="stepPane2" style="display:none;">
                <form class="layui-form" lay-filter="migratorSettingForm" onsubmit="return false;">
                    <div class="layui-form-item">
                        <label class="layui-form-label">同步后自动删包</label>
                        <div class="layui-input-block">
                            <input type="checkbox" name="auto_delete_after_sync" lay-skin="switch" lay-text="开启|关闭">
                            <div class="layui-form-mid layui-word-aux">导出端：包被新系统完整拉取后自动删除；导入端：导入成功后自动删除</div>
                        </div>
                    </div>
                    <div class="layui-form-item">
                        <label class="layui-form-label">保留时长(小时)</label>
                        <div class="layui-input-inline" style="width:120px;">
                            <input type="number" name="package_retention_hours" min="1" max="8760" class="layui-input">
                        </div>
                        <div class="layui-form-mid layui-word-aux">超期下载型包自动清理</div>
                    </div>
                    <div class="layui-form-item">
                        <label class="layui-form-label">SQL分卷(MB)</label>
                        <div class="layui-input-inline" style="width:120px;">
                            <input type="number" name="volume_size_mb" min="5" max="1024" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-form-item">
                        <label class="layui-form-label">安全阈值(%)</label>
                        <div class="layui-input-inline" style="width:120px;">
                            <input type="number" name="space_safety_percent" min="10" max="100" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-form-item" style="text-align:center;">
                        <button type="button" class="layui-btn layui-btn-primary" id="backStep1Btn">上一步</button>
                        <button type="button" class="layui-btn" id="saveSettingsBtn">保存设置并继续</button>
                    </div>
                </form>
            </div>

            {{-- ========== 步骤 3：导出执行 ========== --}}
            <div id="stepPane3" style="display:none;">
                <div id="exportIdle">
                    <blockquote class="layui-elem-quote layui-quote-nm" style="font-size:13px;">
                        导出将包含：全库数据（SQL 分卷）、public/uploads、app/Apps 应用代码、public/apps 应用资源。
                        开始后请勿关闭页面；包密码仅展示一次，请立即保存。
                    </blockquote>
                    <div style="text-align:center; margin-top:14px;">
                        <button type="button" class="layui-btn layui-btn-primary" id="startExportBtn">开始备份</button>
                    </div>
                </div>
                <div id="exportRunning" style="display:none;">
                    <div class="layui-progress layui-progress-big" lay-showPercent="true">
                        <div class="layui-progress-bar" id="exportProgressBar" lay-percent="0%"></div>
                    </div>
                    <p id="exportPhaseText" style="text-align:center; margin-top:10px; color:#666;">准备中…</p>
                </div>
                <div id="exportDone" style="display:none;">
                    <div class="layui-alert layui-alert-success">导出完成，请立即保存包密码（仅此一次展示）</div>
                    <div class="pwd-box" id="packagePassword"></div>
                    <div style="text-align:center; margin:10px 0;">
                        <a class="layui-btn" id="downloadBtn" href="javascript:;"><i class="fa fa-download"></i> 下载迁移包</a>
                    </div>
                    {{-- 直连拉取令牌区（任务 8 填充数据） --}}
                    <div id="pullTokenBox" class="layui-card" style="display:none; margin-top:10px;">
                        <div class="layui-card-header">直连拉取（新系统填入此令牌与站点地址）</div>
                        <div class="layui-card-body">
                            <div class="pwd-box" id="pullTokenText" style="background:#e3f2fd; border-color:#bbdefb;"></div>
                            <button type="button" class="layui-btn layui-btn-sm layui-btn-primary" id="copyTokenBtn">复制令牌</button>
                        </div>
                    </div>
                </div>
                <div id="exportFailed" style="display:none;">
                    <div class="layui-alert layui-alert-danger" id="exportFailMsg"></div>
                    <div style="text-align:center; margin-top:10px;">
                        <button type="button" class="layui-btn" id="retryExportBtn">返回重试</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'layer', 'jquery'], function () {
    var form = layui.form, layer = layui.layer, $ = layui.jquery;
    var currentPackageId = 0, statusTimer = null;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: { 401: function () { location.href = '/admin/login'; } }
    });

    function humanSize(bytes) {
        var units = ['B', 'KB', 'MB', 'GB', 'TB'], i = 0, s = bytes;
        while (s >= 1024 && i < units.length - 1) { s /= 1024; i++; }
        return s.toFixed(2) + ' ' + units[i];
    }

    function switchStep(n) {
        [1, 2, 3].forEach(function (i) {
            $('#stepPane' + i).toggle(i === n);
            var tab = $('#stepTab' + i).removeClass('active').removeClass('passed');
            if (i < n) { tab.addClass('passed'); } else if (i === n) { tab.addClass('active'); }
        });
    }

    // ── 步骤1：预检 ──
    function runPrecheck() {
        $('#precheckBlockers').hide();
        $.getJSON('/admin/cmspro/migrator/api/precheck').done(function (res) {
            var d = res.data;
            var diskHtml = '';
            d.items.forEach(function (it) {
                diskHtml += '<div class="kv-row"><span>' + it.name + '</span><span>源 ' + humanSize(it.source_bytes) + '</span></div>';
            });
            diskHtml += '<div class="kv-row"><span style="color:#c62828;"><b>预估峰值占用</b></span><span><b>' + humanSize(d.disk.required_peak_bytes) + '</b></span></div>';
            diskHtml += '<div class="kv-row"><span>磁盘剩余</span><span>' + humanSize(d.disk.free_bytes) + '</span></div>';
            $('#diskInfo').html(diskHtml);

            var envHtml = '';
            envHtml += '<div class="kv-row"><span>zip 扩展</span><span>' + (d.env.zip_extension ? '✔' : '✘') + '</span></div>';
            envHtml += '<div class="kv-row"><span>AES-256 加密</span><span>' + (d.env.zip_aes_support ? '✔' : '✘') + '</span></div>';
            envHtml += '<div class="kv-row"><span>存储可写</span><span>' + (d.env.storage_writable ? '✔' : '✘') + '</span></div>';
            $('#envInfo').html(envHtml);

            if (d.pass) {
                $('#toStep2Btn').prop('disabled', false);
            } else {
                var html = '<b>预检未通过，「开始备份」被阻断：</b><ul class="blocker-list">';
                d.blockers.forEach(function (b) { html += '<li>· ' + b.message + '</li>'; });
                $('#precheckBlockers').html(html + '</ul>').show();
                $('#toStep2Btn').prop('disabled', true);
            }
        }).fail(function () { layer.msg('预检请求失败', { icon: 2 }); });
    }

    $('#recheckBtn').on('click', runPrecheck);
    $('#toStep2Btn').on('click', function () {
        $.getJSON('/admin/cmspro/migrator/api/settings').done(function (res) {
            var data = res.data;
            Object.keys(data).forEach(function (k) {
                $('[name="' + k + '"]').val(data[k]);
            });
            $('[name="auto_delete_after_sync"]').prop('checked', data.auto_delete_after_sync === '1');
            form.render();
            switchStep(2);
        });
    });
    $('#backStep1Btn').on('click', function () { switchStep(1); runPrecheck(); });

    // ── 步骤2：保存设置 ──
    $('#saveSettingsBtn').on('click', function () {
        var data = form.val('migratorSettingForm');
        data.auto_delete_after_sync = data.auto_delete_after_sync === 'on' ? '1' : '0';
        $.ajax({
            url: '/admin/cmspro/migrator/api/settings',
            type: 'POST',
            data: data,
            dataType: 'json',
            success: function (res) {
                if (res.code === 0) {
                    layer.msg('设置已保存', { icon: 1, time: 1200 });
                    switchStep(3);
                } else {
                    layer.msg(res.message || '保存失败', { icon: 2 });
                }
            }
        });
    });

    // ── 步骤3：导出执行 ──
    $('#startExportBtn').on('click', function () {
        if (!window.confirm('确认开始全量备份导出？导出期间请勿执行其他运维操作。')) { return; }
        $.post('/admin/cmspro/migrator/api/export/start').done(function (res) {
            if (res.code !== 0) {
                layer.msg(res.message || '启动失败', { icon: 2 }, function () { switchStep(1); runPrecheck(); });
                return;
            }
            currentPackageId = res.data.id;
            $('#packagePassword').text(res.data.password);
            $('#exportIdle').hide();
            $('#exportRunning').show();
            pollStatus();
        });
    });

    function pollStatus() {
        statusTimer = setInterval(function () {
            $.getJSON('/admin/cmspro/migrator/api/export/status?id=' + currentPackageId).done(function (res) {
                var d = res.data;
                if (d.status === 'done') {
                    clearInterval(statusTimer);
                    $('#downloadBtn').attr('href', '/admin/cmspro/migrator/api/export/download?id=' + d.id);
                    $('#exportRunning').hide();
                    $('#exportDone').show();
                } else if (d.status === 'failed') {
                    clearInterval(statusTimer);
                    $('#exportFailMsg').text('导出失败：' + (d.error_message || '未知原因'));
                    $('#exportRunning').hide();
                    $('#exportFailed').show();
                } else {
                    var p = d.progress || {};
                    var pct = p.table_total ? Math.floor(((p.table_index || 0) / p.table_total) * 90) : 5;
                    if (p.phase === 'files') { pct = 92; }
                    elementProgress(pct);
                    $('#exportPhaseText').text(p.message || '处理中…');
                }
            });
        }, 2000);
    }

    function elementProgress(pct) {
        $('#exportProgressBar').attr('lay-percent', pct + '%');
        layui.element.progress('', pct + '%');
    }

    $('#retryExportBtn').on('click', function () {
        $('#exportFailed').hide(); $('#exportIdle').show();
        switchStep(1); runPrecheck();
    });

    runPrecheck();
});
</script>
</body>
</html>
```

> 视图注意：`layui.use` 需追加 `'element'` 模块（进度条依赖）：`layui.use(['form', 'layer', 'jquery', 'element'], function () {...})`；`elementProgress` 中的 `layui.element.progress()` 需进度条元素带 `lay-filter`（给 `.layui-progress` 加 `lay-filter="exportBar"` 并调用 `layui.element.progress('exportBar', pct + '%')`）。

- [ ] **步骤 7.6：运行测试验证通过**

运行：`php artisan test --testsuite=Apps --filter=ExportApiTest`
预期：PASS（4 个用例；若环境不支持 AES 会 SKIPPED 而非 FAIL——此时需先解决环境再继续后续任务）

- [ ] **步骤 7.7：Commit**

```powershell
git add Jobs/ExportPackageJob.php Controllers/Admin/ExportController.php Routes/admin.php Views/Admin/export.blade.php Tests/Feature/ExportApiTest.php
git commit -m "feat(migrator): 导出Job与向导API（预检门槛启动/进度轮询/流式下载/超期兜底清理）"
```

---

### 任务 8：直连拉取（PullTokenService + HomeApi）

**文件：**
- 创建：`Services/PullTokenService.php`、`Controllers/HomeApi/PullApiController.php`、`Routes/home-api.php`
- 修改：`Controllers/Admin/ExportController.php`（status 返回令牌 + regenToken 接口）、`Routes/admin.php`、`Views/Admin/export.blade.php`（完成区展示令牌）
- 测试：`Tests/Feature/PullApiTest.php`

- [ ] **步骤 8.1：编写失败的测试**

`Tests/Feature/PullApiTest.php`：

```php
<?php

namespace App\Apps\CmsproMigrator\Tests\Feature;

use App\Apps\CmsproMigrator\Models\ExportPackage;
use App\Apps\CmsproMigrator\Services\PullTokenService;
use App\Apps\CmsproMigrator\Tests\RunsAppMigrations;
use Tests\TestCase;

class PullApiTest extends TestCase
{
    use RunsAppMigrations;

    private string $zipPath;

    protected function setUp(): void
    {
        parent::setUp();
        // 构造一个已完成导出的包（真实 zip 二进制无所谓，拉取接口按字节流处理）
        $dir = storage_path('app_migrator/packages');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $this->zipPath = $dir . '/migrate_test_' . uniqid() . '.zip';
        file_put_contents($this->zipPath, random_bytes(1024 * 100)); // 100KB
    }

    protected function tearDown(): void
    {
        @unlink($this->zipPath);
        parent::tearDown();
    }

    private function makeDonePackage(array $attrs = []): ExportPackage
    {
        return ExportPackage::create(array_merge([
            'status' => 'done',
            'file_path' => $this->zipPath,
            'file_size' => (int) filesize($this->zipPath),
            'stats' => [],
            'progress' => [],
            'auto_delete' => 1,
        ], $attrs));
    }

    public function test_info返回分块清单与sha256(): void
    {
        $pkg = $this->makeDonePackage();
        $token = app(PullTokenService::class)->issueFor($pkg);

        $resp = $this->postJson('/api/apps/migrator/pull/info', ['token' => $token]);

        $resp->assertOk();
        $this->assertSame(0, $resp->json('code'));
        $data = $resp->json('data');
        $this->assertSame($pkg->file_size, $data['file_size']);
        $this->assertSame(hash_file('sha256', $this->zipPath), $data['package_sha256']);
        $this->assertNotEmpty($data['chunks']);
        // 每块 sha256 校验
        $fh = fopen($this->zipPath, 'rb');
        foreach ($data['chunks'] as $chunk) {
            fseek($fh, $chunk['offset']);
            $this->assertSame(hash('sha256', (string) fread($fh, $chunk['size'])), $chunk['sha256']);
        }
        fclose($fh);
    }

    public function test_chunk返回正确二进制(): void
    {
        $pkg = $this->makeDonePackage();
        $token = app(PullTokenService::class)->issueFor($pkg);

        $resp = $this->post('/api/apps/migrator/pull/chunk', ['token' => $token, 'index' => 0]);

        $resp->assertOk();
        $chunkSize = min(PullTokenService::CHUNK_SIZE, $pkg->file_size);
        $this->assertSame($chunkSize, strlen($resp->getContent()));
        $fh = fopen($this->zipPath, 'rb');
        $this->assertSame((string) fread($fh, $chunkSize), $resp->getContent());
        fclose($fh);
    }

    public function test_无效令牌被拒绝(): void
    {
        $this->postJson('/api/apps/migrator/pull/info', ['token' => str_repeat('a', 64)])
            ->assertStatus(403);
    }

    public function test_过期令牌被拒绝(): void
    {
        $pkg = $this->makeDonePackage();
        $token = app(PullTokenService::class)->issueFor($pkg);
        $pkg->pull_token_expires_at = now()->subMinute()->format('Y-m-d H:i:s');
        $pkg->save();

        $this->postJson('/api/apps/migrator/pull/info', ['token' => $token])
            ->assertStatus(403);
    }

    public function test_complete后令牌一次性失效且自动删包(): void
    {
        $pkg = $this->makeDonePackage(['auto_delete' => 1]);
        $token = app(PullTokenService::class)->issueFor($pkg);

        $resp = $this->postJson('/api/apps/migrator/pull/complete', ['token' => $token]);
        $resp->assertOk();

        // 令牌失效（记录已删除）
        $this->postJson('/api/apps/migrator/pull/info', ['token' => $token])->assertStatus(403);
        $this->assertFileDoesNotExist($this->zipPath);
        $this->assertDatabaseMissing('app_cmspro_migrator_packages', ['id' => $pkg->id]);
    }

    public function test_complete自动删包关闭时保留文件(): void
    {
        copy($this->zipPath, $this->zipPath . '.keep');
        $pkg = $this->makeDonePackage(['auto_delete' => 0, 'file_path' => $this->zipPath . '.keep']);
        $token = app(PullTokenService::class)->issueFor($pkg);

        $this->postJson('/api/apps/migrator/pull/complete', ['token' => $token])->assertOk();

        $this->assertFileExists($this->zipPath . '.keep');
        $this->assertDatabaseHas('app_cmspro_migrator_packages', ['id' => $pkg->id, 'pulled_at' => now()->format('Y-m-d H:i:s')]);
        @unlink($this->zipPath . '.keep');
    }
}
```

- [ ] **步骤 8.2：运行测试验证失败**

运行：`php artisan test --testsuite=Apps --filter=PullApiTest`
预期：FAIL（Class PullTokenService not found / 路由不存在）

- [ ] **步骤 8.3：实现 PullTokenService**

`Services/PullTokenService.php`：

```php
<?php

namespace App\Apps\CmsproMigrator\Services;

use App\Apps\CmsproMigrator\Models\ExportPackage;
use App\Apps\CmsproMigrator\Support\MigratorConfig;

/**
 * 直连拉取令牌服务
 *
 * 令牌特性：64 位随机 hex、绑定包、时效（direct_token_ttl_minutes）、一次性（complete 后失效）。
 * 安全模型：拉取接口无登录态（调用方是新系统服务端），令牌即唯一凭证。
 */
class PullTokenService
{
    /** 分块大小：4MB */
    public const CHUNK_SIZE = 4194304;

    /**
     * 为包颁发（或刷新）拉取令牌
     */
    public function issueFor(ExportPackage $package): string
    {
        $token = bin2hex(random_bytes(32));
        $minutes = max(5, MigratorConfig::int('direct_token_ttl_minutes', 60));

        $package->pull_token = $token;
        $package->pull_token_expires_at = now()->addMinutes($minutes);
        $package->pulled_at = null;
        $package->save();

        return $token;
    }

    /**
     * 校验令牌：包存在 + status=done + 未被拉取 + 未过期
     */
    public function validateToken(string $token): ?ExportPackage
    {
        if (! preg_match('/^[0-9a-f]{64}$/', $token)) {
            return null;
        }

        $package = ExportPackage::query()
            ->where('pull_token', $token)
            ->where('status', 'done')
            ->whereNull('pulled_at')
            ->first();

        if ($package === null) {
            return null;
        }

        if ($package->pull_token_expires_at !== null && $package->pull_token_expires_at->isPast()) {
            return null;
        }

        if (! is_file($package->file_path)) {
            return null;
        }

        return $package;
    }

    /**
     * 分块清单：每块 offset/size/sha256 + 整包 sha256
     */
    public function chunkManifest(ExportPackage $package): array
    {
        $size = (int) filesize($package->file_path);
        $chunkCount = (int) ceil($size / self::CHUNK_SIZE);

        $chunks = [];
        $fh = fopen($package->file_path, 'rb');
        for ($i = 0; $i < max(1, $chunkCount); $i++) {
            $offset = $i * self::CHUNK_SIZE;
            $readSize = min(self::CHUNK_SIZE, max(0, $size - $offset));
            if ($readSize <= 0) {
                break;
            }
            fseek($fh, $offset);
            $chunks[] = [
                'index' => $i,
                'offset' => $offset,
                'size' => $readSize,
                'sha256' => hash('sha256', (string) fread($fh, $readSize)),
            ];
        }
        fclose($fh);

        return [
            'file_size' => $size,
            'package_sha256' => hash_file('sha256', $package->file_path),
            'chunks' => $chunks,
        ];
    }

    /**
     * 读取指定块二进制内容
     */
    public function readChunk(ExportPackage $package, int $index): string
    {
        $offset = $index * self::CHUNK_SIZE;
        $size = (int) filesize($package->file_path);

        if ($offset < 0 || $offset >= $size) {
            throw new \RuntimeException("分块索引越界：{$index}");
        }

        $fh = fopen($package->file_path, 'rb');
        fseek($fh, $offset);
        $data = (string) fread($fh, min(self::CHUNK_SIZE, $size - $offset));
        fclose($fh);

        return $data;
    }

    /**
     * 标记已完整拉取：令牌失效（一次性）；auto_delete=1 时删除包文件与记录
     */
    public function markPulled(ExportPackage $package): void
    {
        $package->pulled_at = now();
        $package->pull_token = '';
        $package->save();

        if ((int) $package->auto_delete === 1) {
            if (is_file($package->file_path)) {
                @unlink($package->file_path);
            }
            $package->delete();
        }
    }
}
```

- [ ] **步骤 8.4：实现 PullApiController 与路由**

`Controllers/HomeApi/PullApiController.php`：

```php
<?php

namespace App\Apps\CmsproMigrator\Controllers\HomeApi;

use App\Apps\CmsproMigrator\Services\PullTokenService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

/**
 * 直连拉取接口（新系统服务端调用，无登录态，令牌即凭证）
 *
 * 路由前缀 /api/apps/migrator，仅 throttle 限流（ServiceProvider 注册）。
 */
class PullApiController extends Controller
{
    public function __construct(
        private readonly PullTokenService $tokens = new PullTokenService(),
    ) {}

    /**
     * 包元信息 + 分块清单
     */
    public function info(Request $request): JsonResponse
    {
        $package = $this->tokens->validateToken((string) $request->input('token', ''));
        if ($package === null) {
            return response()->json(['code' => 40301, 'message' => '令牌无效、已过期或已被使用', 'data' => null, 'timestamp' => time()], 403);
        }

        return response()->json(['code' => 0, 'message' => 'success', 'data' => $this->tokens->chunkManifest($package), 'timestamp' => time()]);
    }

    /**
     * 分块二进制输出
     */
    public function chunk(Request $request): Response
    {
        $package = $this->tokens->validateToken((string) $request->input('token', ''));
        if ($package === null) {
            return response(['code' => 40301, 'message' => '令牌无效'], 403);
        }

        try {
            $data = $this->tokens->readChunk($package, (int) $request->input('index', -1));
        } catch (\Throwable $e) {
            return response(['code' => 40401, 'message' => $e->getMessage()], 404);
        }

        return response($data, 200, ['Content-Type' => 'application/octet-stream']);
    }

    /**
     * 完整拉取确认：令牌一次性失效，触发自动删包
     */
    public function complete(Request $request): JsonResponse
    {
        $package = $this->tokens->validateToken((string) $request->input('token', ''));
        if ($package === null) {
            return response()->json(['code' => 40301, 'message' => '令牌无效、已过期或已被使用', 'data' => null, 'timestamp' => time()], 403);
        }

        $this->tokens->markPulled($package);
        Log::info('[cmspro.migrator] 迁移包已被完整拉取', ['package_id' => $package->id]);

        return response()->json(['code' => 0, 'message' => '已确认拉取', 'data' => null, 'timestamp' => time()]);
    }
}
```

`Routes/home-api.php`：

```php
<?php

use App\Apps\CmsproMigrator\Controllers\HomeApi\PullApiController;
use Illuminate\Support\Facades\Route;

// 直连拉取（无登录态，令牌即凭证；ServiceProvider 已挂 throttle:240,1）
Route::post('/pull/info', [PullApiController::class, 'info']);
Route::post('/pull/chunk', [PullApiController::class, 'chunk']);
Route::post('/pull/complete', [PullApiController::class, 'complete']);
```

- [ ] **步骤 8.5：ExportController 补令牌接口**

`ExportController::status()` 的 data 数组追加两个字段：

```php
'pull_token' => $package->pull_token,
'pull_token_expires_at' => $package->pull_token_expires_at,
```

`ExportController` 新增方法：

```php
/**
 * （重新）生成直连拉取令牌：done 状态的包才可生成；重新生成会使旧令牌失效
 */
public function regenToken(Request $request): JsonResponse
{
    $package = ExportPackage::findOrFail((int) $request->query('id', 0));

    if ($package->status !== 'done' || ($package->file_path !== '' && ! is_file($package->file_path))) {
        return response()->json(['code' => 40902, 'message' => '仅已完成且文件存在的导出包可生成拉取令牌', 'data' => null, 'timestamp' => time()]);
    }

    $token = app(\App\Apps\CmsproMigrator\Services\PullTokenService::class)->issueFor($package);

    return response()->json(['code' => 0, 'message' => '令牌已生成', 'data' => [
        'token' => $token,
        'expires_at' => $package->refresh()->pull_token_expires_at,
    ], 'timestamp' => time()]);
}
```

`Routes/admin.php` api 组追加：

```php
Route::post('/export/token', [ExportController::class, 'regenToken']);
```

- [ ] **步骤 8.6：导出视图完成区展示令牌**

`Views/Admin/export.blade.php` 的 `pollStatus` 中 done 分支替换为：

```javascript
if (d.status === 'done') {
    clearInterval(statusTimer);
    $('#downloadBtn').attr('href', '/admin/cmspro/migrator/api/export/download?id=' + d.id);
    $('#exportRunning').hide();
    $('#exportDone').show();
    if (d.pull_token) {
        $('#pullTokenText').text(d.pull_token + '（有效期至 ' + (d.pull_token_expires_at || '-') + '）');
        $('#pullTokenBox').show();
    }
}
```

`copyTokenBtn` 点击事件（追加到导出执行区块 JS 末尾）：

```javascript
$('#copyTokenBtn').on('click', function () {
    var token = $('#pullTokenText').text();
    if (navigator.clipboard) {
        navigator.clipboard.writeText(token).then(function () { layer.msg('已复制', { icon: 1 }); });
    } else {
        layer.msg('请手动复制令牌', { icon: 0 });
    }
});
```

> 说明：导出完成的包默认无令牌（按需生成）；用户点击「生成直连令牌」按钮（若需要，可在 pullTokenBox 内加一个 `regenTokenBtn` 调用 `POST /admin/cmspro/migrator/api/export/token?id=`）——本任务先实现 status 返回已有令牌 + regen API，前端按钮作为增强项。

- [ ] **步骤 8.7：运行测试验证通过**

运行：`php artisan test --testsuite=Apps --filter=PullApiTest`
预期：PASS（6 个用例）

同时回归：`php artisan test --testsuite=Apps --filter=ExportApiTest`
预期：PASS（4 个用例）

- [ ] **步骤 8.8：Commit**

```powershell
git add Services/PullTokenService.php Controllers/HomeApi/ Routes/home-api.php Controllers/Admin/ExportController.php Routes/admin.php Views/Admin/export.blade.php Tests/Feature/PullApiTest.php
git commit -m "feat(migrator): 直连拉取通道（4MB分块+sha256校验+一次性时效令牌+自动删包）"
```

---

### 任务 9：PackageImportService 导入核心服务

**文件：**
- 创建：`Services/PackageImportService.php`
- 测试：`Tests/Unit/PackageImportServiceTest.php`

**设计要点（动手前必读）：**
- `app_cmspro_migrator_imports` 表**豁免恢复**（不 TRUNCATE、不 INSERT、不执行其 DDL）：覆盖式导入会清掉导入任务自身记录，必须豁免
- 跨驱动清空表：mysql 用 `TRUNCATE` + `SET FOREIGN_KEY_CHECKS` 包裹；sqlite 用 `DELETE FROM`（sqlite 无 TRUNCATE，且默认不开 FK）
- 不用 `DatabaseBackupHelper::streamRestore()`：其 `SET FOREIGN_KEY_CHECKS` 语法 sqlite 不支持；复用其纯函数 `streamParseSql()` / `resolveSqlFiles()` / `detectStatementType()`
- 文件覆盖采用「先解压到暂存 → 成功后 removeDir+rename 原子替换」，避免解压中途失败导致目标目录被清空
- 备份 DB 复用 `PackageExportService::exportDatabaseTo()`（任务 6 已 public 化）

- [ ] **步骤 9.1：编写失败的测试**

`Tests/Unit/PackageImportServiceTest.php`：

```php
<?php

namespace App\Apps\CmsproMigrator\Tests\Unit;

use App\Apps\CmsproMigrator\Models\ExportPackage;
use App\Apps\CmsproMigrator\Models\ImportLog;
use App\Apps\CmsproMigrator\Services\PackageExportService;
use App\Apps\CmsproMigrator\Services\PackageImportService;
use App\Apps\CmsproMigrator\Tests\RunsAppMigrations;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class PackageImportServiceTest extends TestCase
{
    use RunsAppMigrations;

    private PackageExportService $exporter;

    private PackageImportService $importer;

    private string $password;

    private string $zipPath;

    private string $plainSecret = '导入重加密验证-明文-9527';

    protected function setUp(): void
    {
        parent::setUp();
        $this->exporter = new PackageExportService();
        $this->importer = new PackageImportService();
        $this->password = $this->exporter->generatePassword();

        // 数据集 X：普通行 + 加密行
        \DB::table('admin_users')->insert([
            'username' => 'mig_user',
            'password' => bcrypt('original_pw'),
            'status' => 1,
            'create_time' => now()->format('Y-m-d H:i:s'),
            'update_time' => now()->format('Y-m-d H:i:s'),
        ]);
        \DB::table('app_cmspro_migrator_packages')->insert([
            'status' => 'done',
            'file_path' => '',
            'file_size' => 0,
            'error_message' => Crypt::encryptString($this->plainSecret),
            'create_time' => now()->format('Y-m-d H:i:s'),
            'update_time' => now()->format('Y-m-d H:i:s'),
        ]);

        // 导出快照包
        $pkg = ExportPackage::create(['status' => 'packaging', 'file_path' => '', 'file_size' => 0, 'stats' => [], 'progress' => []]);
        $this->exporter->export($pkg, $this->password);
        $this->zipPath = $pkg->file_path;
    }

    protected function tearDown(): void
    {
        @unlink($this->zipPath);
        foreach (glob(storage_path('app_migrator/backups/*')) ?: [] as $d) {
            $this->rrmdir($d);
        }
        foreach (glob(storage_path('app_migrator/staging/imp_*')) ?: [] as $d) {
            $this->rrmdir($d);
        }
        parent::tearDown();
    }

    private function rrmdir(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($it as $f) {
            $f->isDir() ? @rmdir($f->getRealPath()) : @unlink($f->getRealPath());
        }
        @rmdir($dir);
    }

    /**
     * 解压包并执行导入（upload 通道核心路径）
     */
    private function runImport(): array
    {
        $extractDir = storage_path('app_migrator/staging/imp_' . uniqid());
        $manifest = $this->importer->extract($this->zipPath, $this->password, $extractDir);

        $log = ImportLog::create(['source' => basename($this->zipPath), 'mode' => 'upload', 'status' => 'pending']);

        return $this->importer->import($log, $extractDir, $manifest);
    }

    public function test_导入覆盖式还原数据(): void
    {
        // 篡改：改密码 + 插入脏行
        \DB::table('admin_users')->where('username', 'mig_user')->update(['password' => bcrypt('hacked')]);
        \DB::table('admin_users')->insert([
            'username' => 'dirty_row',
            'password' => bcrypt('x'),
            'status' => 1,
            'create_time' => now()->format('Y-m-d H:i:s'),
            'update_time' => now()->format('Y-m-d H:i:s'),
        ]);

        $report = $this->runImport();

        // 脏行被清除（覆盖式）
        $this->assertSame(0, \DB::table('admin_users')->where('username', 'dirty_row')->count());
        $this->assertSame(1, \DB::table('admin_users')->where('username', 'mig_user')->count());

        // 校验报告：除豁免表外全部 match
        foreach ($report['tables'] as $table => $info) {
            if ($table === 'app_cmspro_migrator_imports') {
                continue;
            }
            $this->assertTrue($info['match'], "表 {$table} 行数不一致：期望 {$info['expected']} 实际 {$info['actual']}");
        }
    }

    public function test_加密字段导入后重加密(): void
    {
        $this->runImport();

        $value = \DB::table('app_cmspro_migrator_packages')
            ->where('error_message', 'like', 'eyJpdiI6%')
            ->value('error_message');

        $this->assertNotNull($value, '导入后应存在加密串（已用本站 APP_KEY 重加密）');
        $this->assertSame($this->plainSecret, Crypt::decryptString((string) $value));
    }

    public function test_密码错误解压被拒(): void
    {
        $dir = storage_path('app_migrator/staging/imp_wrong_' . uniqid());

        try {
            $this->importer->extract($this->zipPath, 'wrong-password-000', $dir);
            $this->fail('密码错误应抛出异常');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('密码', $e->getMessage());
        }
    }

    public function test_备份与回滚还原数据(): void
    {
        $backupDir = storage_path('app_migrator/backups/rollback_test_' . uniqid());
        $this->importer->backupCurrent($backupDir, null);

        // 篡改
        \DB::table('admin_users')->insert([
            'username' => 'rollback_dirty',
            'password' => bcrypt('x'),
            'status' => 1,
            'create_time' => now()->format('Y-m-d H:i:s'),
            'update_time' => now()->format('Y-m-d H:i:s'),
        ]);

        $this->importer->rollback($backupDir);

        $this->assertSame(0, \DB::table('admin_users')->where('username', 'rollback_dirty')->count());
        $this->assertSame(1, \DB::table('admin_users')->where('username', 'mig_user')->count());
    }

    public function test_导入失败自动回滚(): void
    {
        $log = ImportLog::create(['source' => 'fail-test', 'mode' => 'upload', 'status' => 'pending']);

        // 篡改数据后执行一次「必然失败」的导入（manifest 表清单含不存在表 → resolveSqlFiles 正常但恢复时表缺失不致命；改用缺失 SQL 目录触发异常）
        \DB::table('admin_users')->insert([
            'username' => 'fail_dirty',
            'password' => bcrypt('x'),
            'status' => 1,
            'create_time' => now()->format('Y-m-d H:i:s'),
            'update_time' => now()->format('Y-m-d H:i:s'),
        ]);

        try {
            $this->importer->import($log, storage_path('app_migrator/staging/not_exist_dir'), ['tables' => ['admin_users'], 'table_rows' => [], 'file_counts' => []]);
            $this->fail('应抛出异常');
        } catch (\RuntimeException) {
            // 预期异常：备份回滚后重新抛出
        }

        // 自动回滚：脏数据被还原
        $this->assertSame(0, \DB::table('admin_users')->where('username', 'fail_dirty')->count());
        $this->assertSame('failed', $log->refresh()->status);
    }
}
```

- [ ] **步骤 9.2：运行测试验证失败**

运行：`php artisan test --testsuite=Apps --filter=PackageImportServiceTest`
预期：FAIL（Class PackageImportService not found）

- [ ] **步骤 9.3：实现 PackageImportService**

`Services/PackageImportService.php`：

```php
<?php

namespace App\Apps\CmsproMigrator\Services;

use App\Apps\CmsproMigrator\Models\ImportLog;
use App\Apps\CmsproMigrator\Support\MigratorConfig;
use App\Helpers\DatabaseBackupHelper;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use ZipArchive;

/**
 * 迁移包导入核心服务
 *
 * 流程：解密解压 → manifest 签名校验 → 自动备份当前系统 →
 *       恢复 SQL（覆盖式）→ encrypt_map 重加密 → 覆盖文件目录 → 校验报告
 * 任一步失败：若有备份则自动回滚后重抛异常。
 */
class PackageImportService
{
    /** 豁免恢复的表：导入任务自身记录（覆盖会丢失进行中状态） */
    public const SKIP_RESTORE_TABLES = ['app_cmspro_migrator_imports'];

    /**
     * 解密解压迁移包到目录，校验 manifest 签名
     *
     * @return array manifest
     */
    public function extract(string $zipPath, string $password, string $extractDir): array
    {
        if (! is_file($zipPath)) {
            throw new \RuntimeException('迁移包文件不存在');
        }

        if (! is_dir($extractDir) && ! mkdir($extractDir, 0755, true) && ! is_dir($extractDir)) {
            throw new \RuntimeException("无法创建解压目录 {$extractDir}");
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw new \RuntimeException('迁移包无法打开（文件损坏或非 zip 格式）');
        }

        $zip->setPassword($password);
        if (! $zip->extractTo($extractDir)) {
            $zip->close();
            throw new \RuntimeException('解密解压失败：包密码错误或包损坏');
        }

        $manifestJson = $zip->getFromName('manifest.json');
        $zip->close();

        if ($manifestJson === false) {
            throw new \RuntimeException('包内缺少 manifest.json，不是有效的迁移包');
        }

        $manifest = json_decode((string) $manifestJson, true);
        if (! is_array($manifest) || ! isset($manifest['signature'], $manifest['tables'])) {
            throw new \RuntimeException('manifest.json 解析失败');
        }

        // 签名校验（防篡改）
        if (PackageExportService::manifestSignature(PackageExportService::stripSignature($manifest)) !== $manifest['signature']) {
            throw new \RuntimeException('manifest 签名校验失败：迁移包已被篡改或损坏');
        }

        return $manifest;
    }

    /**
     * 导入主流程（异常时自动回滚）
     *
     * @param callable(array): void|null $progress
     * @return array 校验报告（写入 imports.report）
     */
    public function import(ImportLog $log, string $extractDir, array $manifest, ?callable $progress = null): array
    {
        // ① 自动备份
        if (MigratorConfig::enabled('import_auto_backup')) {
            $this->notify($progress, ['phase' => 'backup', 'message' => '备份当前系统']);
            $log->update(['status' => 'backup']);
            $backupDir = storage_path('app_migrator/backups/imp_' . $log->id . '_' . date('YmdHis'));
            $this->backupCurrent($backupDir, $progress);
            $log->update(['backup_path' => $backupDir]);
        }

        try {
            // ② 恢复 SQL
            $this->notify($progress, ['phase' => 'database', 'message' => '恢复数据库']);
            $log->update(['status' => 'database']);
            $this->restoreDatabase($extractDir, $manifest, $progress);

            // ③ 重加密
            $this->notify($progress, ['phase' => 'reencrypt', 'message' => '重加密敏感字段']);
            $log->update(['status' => 'reencrypt']);
            $reencrypted = $this->reencrypt($extractDir, $progress);

            // ④ 覆盖文件
            $this->notify($progress, ['phase' => 'files', 'message' => '覆盖文件目录']);
            $log->update(['status' => 'files']);
            $this->restoreFiles($extractDir, $progress);

            // ⑤ 校验报告
            $this->notify($progress, ['phase' => 'verify', 'message' => '生成校验报告']);
            $log->update(['status' => 'verify']);
            $report = $this->verify($manifest);
            $report['reencrypted'] = $reencrypted;

            $log->update(['status' => 'done', 'report' => $report]);
            $this->notify($progress, ['phase' => 'done', 'message' => '导入完成']);

            return $report;
        } catch (\Throwable $e) {
            Log::error('[cmspro.migrator] 导入失败，开始回滚', ['import_id' => $log->id, 'error' => $e->getMessage()]);

            if ($log->backup_path !== '' && is_dir($log->backup_path)) {
                try {
                    $this->rollback($log->backup_path);
                } catch (\Throwable $rollbackError) {
                    Log::error('[cmspro.migrator] 回滚失败（备份目录保留，可手动恢复）', [
                        'backup_path' => $log->backup_path,
                        'error' => $rollbackError->getMessage(),
                    ]);
                    $log->update(['status' => 'failed', 'error_message' => '导入失败：' . $e->getMessage() . '；且回滚失败，请从备份目录手动恢复：' . $log->backup_path]);
                    throw $e;
                }
            }

            $log->update(['status' => 'failed', 'error_message' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * 备份当前系统：DB 全量 SQL + 三个文件目录
     */
    public function backupCurrent(string $backupDir, ?callable $progress = null): void
    {
        if (! is_dir($backupDir) && ! mkdir($backupDir, 0755, true) && ! is_dir($backupDir)) {
            throw new \RuntimeException("无法创建备份目录 {$backupDir}");
        }

        // DB：复用导出服务的全量导出（含 DROP+CREATE+INSERT，回滚时直接执行）
        $dbDir = $backupDir . '/database';
        if (! is_dir($dbDir)) {
            mkdir($dbDir, 0755, true);
        }
        app(PackageExportService::class)->exportDatabaseTo($dbDir, $progress);

        // 文件：三个目录原样拷贝
        foreach ($this->fileTargets() as $name => $target) {
            if (is_dir($target)) {
                $this->copyDir($target, $backupDir . '/files/' . $name);
            }
        }
    }

    /**
     * 从备份目录回滚：恢复 DB + 还原文件目录
     */
    public function rollback(string $backupDir): void
    {
        if (! is_dir($backupDir)) {
            throw new \RuntimeException("备份目录不存在 {$backupDir}");
        }

        // DB：备份 SQL 为全量 DROP+CREATE+INSERT，直接全部执行
        $sqlFiles = DatabaseBackupHelper::resolveSqlFiles($backupDir . '/database');
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement('SET FOREIGN_KEY_CHECKS = 0');
        }
        try {
            foreach ($sqlFiles as $file) {
                $fh = fopen($file, 'r');
                if ($fh === false) {
                    throw new \RuntimeException("无法读取备份文件 {$file}");
                }
                foreach (DatabaseBackupHelper::streamParseSql($fh) as $stmt) {
                    try {
                        DB::unprepared($stmt);
                    } catch (\Throwable $e) {
                        Log::warning('[cmspro.migrator][rollback] SQL 跳过', ['error' => $e->getMessage(), 'sql' => mb_substr($stmt, 0, 80)]);
                    }
                }
                fclose($fh);
            }
        } finally {
            if ($driver === 'mysql') {
                DB::statement('SET FOREIGN_KEY_CHECKS = 1');
            }
        }

        // 文件：拷回
        foreach ($this->fileTargets() as $name => $target) {
            $src = $backupDir . '/files/' . $name;
            if (is_dir($src)) {
                $this->removeDir($target);
                $this->copyDir($src, $target);
            }
        }
    }

    /**
     * 恢复 SQL：已存在表清空后只执行 INSERT；不存在表执行 DROP+CREATE+INSERT
     * 豁免表（imports）全部语句跳过
     */
    protected function restoreDatabase(string $extractDir, array $manifest, ?callable $progress = null): void
    {
        $sqlFiles = DatabaseBackupHelper::resolveSqlFiles($extractDir . '/database');

        $skip = self::SKIP_RESTORE_TABLES;
        $tables = array_values(array_diff($manifest['tables'], $skip));
        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            DB::statement('SET FOREIGN_KEY_CHECKS = 0');
        }
        try {
            // 清空已存在表（跨驱动）
            foreach ($tables as $table) {
                if (Schema::hasTable($table)) {
                    if ($driver === 'mysql') {
                        DB::statement("TRUNCATE TABLE `{$table}`");
                    } else {
                        DB::table($table)->delete();
                    }
                }
            }

            // 逐语句执行
            $totalFiles = count($sqlFiles);
            foreach ($sqlFiles as $fileIndex => $file) {
                $this->notify($progress, [
                    'phase' => 'database',
                    'message' => '恢复 SQL 分卷 ' . ($fileIndex + 1) . '/' . $totalFiles . '：' . basename($file),
                ]);

                $fh = fopen($file, 'r');
                if ($fh === false) {
                    throw new \RuntimeException("无法读取分卷 {$file}");
                }
                foreach (DatabaseBackupHelper::streamParseSql($fh) as $stmt) {
                    if (! $this->shouldExecuteStatement($stmt, $skip)) {
                        continue;
                    }
                    try {
                        DB::unprepared($stmt);
                    } catch (\Throwable $e) {
                        Log::warning('[cmspro.migrator][restore] SQL 跳过', ['error' => $e->getMessage(), 'sql' => mb_substr($stmt, 0, 80)]);
                    }
                }
                fclose($fh);
            }
        } finally {
            if ($driver === 'mysql') {
                DB::statement('SET FOREIGN_KEY_CHECKS = 1');
            }
        }
    }

    /**
     * 语句执行判定：豁免表全跳；已存在表的 DDL 跳过（已清空，只灌数据）
     */
    protected function shouldExecuteStatement(string $stmt, array $skipTables): bool
    {
        $type = DatabaseBackupHelper::detectStatementType($stmt);
        if ($type !== null) {
            if (in_array($type['table'], $skipTables, true)) {
                return false;
            }
            if ($type['type'] !== 'insert' && Schema::hasTable($type['table'])) {
                return false; // 已存在表：跳过 DROP/CREATE
            }

            return true;
        }

        // detectStatementType 未识别的 DDL（sqlite "table" 引号形式）：提取表名判断
        if (preg_match('/^(?:DROP|CREATE)\s+TABLE\s+(?:IF\s+(?:NOT\s+)?EXISTS\s+)?["`]?(\w+)["`]?/i', $stmt, $m)) {
            return ! in_array($m[1], $skipTables, true) && ! Schema::hasTable($m[1]);
        }

        return true;
    }

    /**
     * 重加密：按 encrypt_map 用本站 APP_KEY 重新加密明文字段
     *
     * @return int 重加密字段数
     */
    protected function reencrypt(string $extractDir, ?callable $progress = null): int
    {
        $mapDir = $extractDir . '/encrypt_map';
        if (! is_dir($mapDir)) {
            return 0;
        }

        $count = 0;
        foreach (glob($mapDir . '/*.json') ?: [] as $file) {
            $table = basename($file, '.json');
            if (! Schema::hasTable($table)) {
                continue;
            }

            $entries = json_decode((string) file_get_contents($file), true) ?: [];
            foreach ($entries as $entry) {
                if (! isset($entry['id']) || $entry['id'] === null) {
                    continue;
                }
                foreach ($entry['columns'] as $column) {
                    $plain = DB::table($table)->where('id', $entry['id'])->value($column);
                    // 明文（不带密文前缀）才重加密；密文前缀说明已加密过（幂等保护）
                    if (is_string($plain) && $plain !== '' && ! str_starts_with($plain, 'eyJpdiI6')) {
                        DB::table($table)->where('id', $entry['id'])->update([
                            $column => Crypt::encryptString($plain),
                        ]);
                        $count++;
                    }
                }
            }
        }

        return $count;
    }

    /**
     * 覆盖三个文件目录：先解压到暂存，成功后原子替换
     *
     * @return array<string, int> 目录名 => 文件数
     */
    protected function restoreFiles(string $extractDir, ?callable $progress = null): array
    {
        $counts = [];
        foreach (array_keys($this->fileTargets()) as $name) {
            $this->notify($progress, ['phase' => 'files', 'message' => "覆盖目录 {$name}"]);

            $innerZip = $extractDir . '/' . $name . '.zip';
            if (! is_file($innerZip)) {
                continue;
            }

            $tmpDir = $extractDir . '/restore_tmp_' . $name;
            $zip = new ZipArchive();
            if ($zip->open($innerZip) !== true) {
                throw new \RuntimeException("内嵌包 {$name}.zip 无法打开");
            }
            if (! $zip->extractTo($tmpDir)) {
                $zip->close();
                throw new \RuntimeException("内嵌包 {$name}.zip 解压失败");
            }
            $counts[$name] = $zip->numFiles;
            $zip->close();

            // 原子替换目标目录
            $target = $this->fileTargets()[$name];
            $this->removeDir($target);
            if (! is_dir($target)) {
                mkdir($target, 0755, true);
            }
            // tmpDir 内容移入 target（rename 目录内容）
            foreach (scandir($tmpDir) ?: [] as $item) {
                if ($item === '.' || $item === '..') {
                    continue;
                }
                @rename($tmpDir . '/' . $item, $target . '/' . $item);
            }
            $this->removeDir($tmpDir);
        }

        return $counts;
    }

    /**
     * 校验报告：表行数对比 + 文件数对比
     */
    protected function verify(array $manifest): array
    {
        $report = ['tables' => [], 'files' => [], 'warnings' => []];

        foreach (($manifest['table_rows'] ?? []) as $table => $expectedRows) {
            if (in_array($table, self::SKIP_RESTORE_TABLES, true)) {
                continue; // 豁免表：导入任务会写入自身状态，不具对比意义
            }
            if (! Schema::hasTable($table)) {
                $report['warnings'][] = "表 {$table} 恢复后不存在";
                $report['tables'][$table] = ['expected' => $expectedRows, 'actual' => -1, 'match' => false];
                continue;
            }
            $actual = DB::table($table)->count();
            $report['tables'][$table] = ['expected' => $expectedRows, 'actual' => $actual, 'match' => $expectedRows === $actual];
        }

        foreach (($manifest['file_counts'] ?? []) as $name => $expectedCount) {
            $target = $this->fileTargets()[$name] ?? null;
            $actualCount = $target !== null ? $this->countFiles($target) : 0;
            $report['files'][$name] = ['expected' => $expectedCount, 'actual' => $actualCount, 'match' => $expectedCount === $actualCount];
        }

        return $report;
    }

    /**
     * 文件目录映射（name => 绝对路径）
     *
     * @return array<string, string>
     */
    protected function fileTargets(): array
    {
        return [
            'uploads' => public_path('uploads'),
            'apps_code' => base_path('app/Apps'),
            'public_apps' => public_path('apps'),
        ];
    }

    protected function countFiles(string $dir): int
    {
        if (! is_dir($dir)) {
            return 0;
        }
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );

        return iterator_count($it);
    }

    protected function copyDir(string $src, string $dst): void
    {
        if (! is_dir($dst) && ! mkdir($dst, 0755, true) && ! is_dir($dst)) {
            throw new \RuntimeException("无法创建目录 {$dst}");
        }
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($src, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($it as $item) {
            $target = $dst . '/' . $item->getBasename();
            // 保持相对结构
            $relative = substr($item->getPathname(), strlen($src));
            $target = $dst . str_replace('\\', '/', $relative);
            if ($item->isDir()) {
                if (! is_dir($target)) {
                    mkdir($target, 0755, true);
                }
            } else {
                copy($item->getPathname(), $target);
            }
        }
    }

    protected function removeDir(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        $it = new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS);
        $files = new \RecursiveIteratorIterator($it, \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($files as $file) {
            $file->isDir() ? @rmdir($file->getRealPath()) : @unlink($file->getRealPath());
        }
        @rmdir($dir);
    }

    protected function notify(?callable $progress, array $payload): void
    {
        if ($progress !== null) {
            $progress($payload);
        }
    }
}
```

> **实现注意：**
> 1. `restoreFiles` 中 `$this->fileTargets()` 在循环内重复调用，可先赋值 `$targets = $this->fileTargets();` 再用（保持代码清晰即可）
> 2. `copyDir` 中第一处 `$target` 赋值是残留写法，实现时删除，只保留「相对路径」版本
> 3. sqlite 环境下 `DB::table($t)->delete()` 大表慢，但豁免表/测试库规模小；生产 mysql 走 TRUNCATE

- [ ] **步骤 9.4：运行测试验证通过**

运行：`php artisan test --testsuite=Apps --filter=PackageImportServiceTest`
预期：PASS（5 个用例）

- [ ] **步骤 9.5：Commit**

```powershell
git add Services/PackageImportService.php Tests/Unit/PackageImportServiceTest.php
git commit -m "feat(migrator): 导入核心服务（解密解压+自动备份+覆盖恢复+重加密+校验报告+失败回滚）"
```

---

### 任务 10：导入 API + Job + 视图（上传/直连双通道）

**文件：**
- 创建：`Jobs/ImportUploadJob.php`、`Jobs/ImportPullJob.php`、`Views/Admin/import.blade.php`
- 修改：`Controllers/Admin/ImportController.php`（替换任务 4 的占位空类）、`Routes/admin.php`
- 测试：`Tests/Feature/ImportFlowTest.php`

**设计要点（动手前必读）：**
- 上传句柄存 Cache（10 分钟）：key `migrator_upload_{upload_id}` → `{path, size, original_name, precheck}`，一次性中间态不入库（YAGNI，避免为上传加表）
- upload 模式预检在上传时即做（文件大小已知）；pull 模式预检在 Job 内做（info 返回包大小后才知道空间需求），预检失败 Job 直接 failed
- 拉取链路双重校验：每块 sha256 + 整包 `package_sha256`；`/pull/complete` 通知失败仅告警不阻断导入
- 进行中任务互斥：`status IN (pending, backup, database, reencrypt, files, verify)` 存在时拒绝新导入
- 导入端 `auto_delete_after_sync`：done 后删除 incoming 包文件；staging 目录 finally 兜底清理；pull 拉取产物无论成败必删
- 手动回滚接口：`failed` 且 `backup_path` 存在时可用（自动回滚失败的兜底通道）
- sync 队列（测试环境）下 Job 异常会使 start 请求返回 500 并触发 `failed()`——测试按此断言

- [ ] **步骤 10.1：编写失败的测试**

`Tests/Feature/ImportFlowTest.php`：

```php
<?php

namespace App\Apps\CmsproMigrator\Tests\Feature;

use App\Apps\CmsproMigrator\Models\ExportPackage;
use App\Apps\CmsproMigrator\Models\ImportLog;
use App\Apps\CmsproMigrator\Services\PackageExportService;
use App\Apps\CmsproMigrator\Services\PullTokenService;
use App\Apps\CmsproMigrator\Tests\RunsAppMigrations;
use App\Models\AdminUser;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ImportFlowTest extends TestCase
{
    use RunsAppMigrations;

    private PackageExportService $exporter;

    private string $password = '';

    private string $zipPath = '';

    protected function setUp(): void
    {
        parent::setUp();
        $this->exporter = new PackageExportService();
        $this->loginAdmin();

        // 数据集：以当前库生成真实加密迁移包（快照含 admin 与 mig_flow_user）
        $this->password = $this->exporter->generatePassword();
        \DB::table('admin_users')->insert([
            'username' => 'mig_flow_user',
            'password' => bcrypt('flow_pw'),
            'status' => 1,
            'create_time' => now()->format('Y-m-d H:i:s'),
            'update_time' => now()->format('Y-m-d H:i:s'),
        ]);
        $pkg = ExportPackage::create(['status' => 'packaging', 'file_path' => '', 'file_size' => 0, 'stats' => [], 'progress' => []]);
        $this->exporter->export($pkg, $this->password);
        $this->zipPath = $pkg->file_path;
    }

    protected function tearDown(): void
    {
        @unlink($this->zipPath);
        foreach (glob(PackageExportService::runtimeDir() . '/incoming/*') ?: [] as $f) {
            @unlink($f);
        }
        foreach (glob(storage_path('app_migrator/backups/*')) ?: [] as $d) {
            $this->rrmdir($d);
        }
        foreach (glob(PackageExportService::runtimeDir() . '/staging/imp_*') ?: [] as $d) {
            $this->rrmdir($d);
        }
        parent::tearDown();
    }

    protected function loginAdmin(): void
    {
        $user = AdminUser::query()->firstOrCreate(
            ['username' => 'admin'],
            ['password' => bcrypt('admin123'), 'status' => 1]
        );
        if (! $user->roles()->where('role_id', 1)->exists()) {
            $user->roles()->attach(1);
        }
        auth('admin')->login($user);
    }

    private function rrmdir(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($it as $f) {
            $f->isDir() ? @rmdir($f->getRealPath()) : @unlink($f->getRealPath());
        }
        @rmdir($dir);
    }

    /**
     * 上传快照包并返回响应数组
     */
    private function uploadPackage(): array
    {
        $file = new UploadedFile($this->zipPath, 'migrate.zip', 'application/zip', null, true);

        return $this->post('/admin/cmspro/migrator/api/import/upload', ['package' => $file])->json();
    }

    public function test_上传导入全链路(): void
    {
        $up = $this->uploadPackage();
        $this->assertSame(0, $up['code']);
        if (! $up['data']['precheck']['pass']) {
            $this->markTestSkipped('环境预检未通过：' . json_encode($up['data']['precheck']['blockers'], JSON_UNESCAPED_UNICODE));
        }

        $resp = $this->postJson('/admin/cmspro/migrator/api/import/start', [
            'upload_id' => $up['data']['upload_id'],
            'password' => $this->password,
        ]);
        $resp->assertOk();
        $this->assertSame(0, $resp->json('code'));

        // sync 队列：start 返回时导入已完成
        $log = ImportLog::find($resp->json('data.id'));
        $this->assertNotNull($log);
        $this->assertSame('done', $log->status);

        // 校验报告：豁免表外全部 match
        foreach ($log->report['tables'] as $table => $info) {
            if ($table === 'app_cmspro_migrator_imports') {
                continue;
            }
            $this->assertTrue($info['match'], "表 {$table} 行数不一致：期望 {$info['expected']} 实际 {$info['actual']}");
        }

        // status 接口
        $statusResp = $this->getJson('/admin/cmspro/migrator/api/import/status?id=' . $log->id);
        $statusResp->assertOk();
        $this->assertSame('done', $statusResp->json('data.status'));

        // 导入端自动删包（auto_delete_after_sync 默认开启）：incoming 文件已删
        $this->assertFileDoesNotExist($up['data']['file_path']);
    }

    public function test_未预检直接启动导入被拒(): void
    {
        Cache::flush();
        $this->loginAdmin();

        // 手动放置上传句柄但预检缓存不存在，验证 start 的预检硬门槛
        Cache::put('migrator_upload_test0001', [
            'path' => $this->zipPath,
            'size' => 1,
            'original_name' => 'x.zip',
            'precheck' => ['pass' => false, 'blockers' => []],
        ], 600);

        $resp = $this->postJson('/admin/cmspro/migrator/api/import/start', [
            'upload_id' => 'test0001',
            'password' => 'whatever-password',
        ]);

        $this->assertNotSame(0, $resp->json('code'));
        $this->assertStringContainsString('预检', (string) $resp->json('message'));
    }

    public function test_密码错误导入失败(): void
    {
        $up = $this->uploadPackage();
        if (! $up['data']['precheck']['pass']) {
            $this->markTestSkipped('环境预检未通过');
        }

        $resp = $this->postJson('/admin/cmspro/migrator/api/import/start', [
            'upload_id' => $up['data']['upload_id'],
            'password' => 'wrong-password-000',
        ]);

        // sync 队列下 Job 异常向上抛 → 500 响应
        $this->assertSame(500, $resp->status());

        $log = ImportLog::latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame('failed', $log->status);
        $this->assertStringContainsString('密码', (string) $log->error_message);
    }

    public function test_存在进行中任务时重复启动被拒(): void
    {
        ImportLog::create(['source' => 'running.zip', 'mode' => 'upload', 'status' => 'database']);

        $up = $this->uploadPackage();
        if (! $up['data']['precheck']['pass']) {
            $this->markTestSkipped('环境预检未通过');
        }

        $resp = $this->postJson('/admin/cmspro/migrator/api/import/start', [
            'upload_id' => $up['data']['upload_id'],
            'password' => $this->password,
        ]);

        $this->assertNotSame(0, $resp->json('code'));
    }

    public function test_直连拉取导入全链路(): void
    {
        $pkg = ExportPackage::where('status', 'done')->latest('id')->first();
        $token = app(PullTokenService::class)->issueFor($pkg);

        // 伪造旧系统三个端点：info/chunk/complete 均从本地真实包读取
        Http::fake(function ($request) use ($token, $pkg) {
            $url = $request->url();
            if (str_contains($url, '/pull/info')) {
                $manifest = app(PullTokenService::class)->chunkManifest($pkg);

                return Http::response(json_encode(['code' => 0, 'message' => 'success', 'data' => $manifest, 'timestamp' => time()], JSON_UNESCAPED_UNICODE));
            }
            if (str_contains($url, '/pull/chunk')) {
                $bin = app(PullTokenService::class)->readChunk($pkg, (int) $request->input('index'));

                return Http::response($bin, 200, ['Content-Type' => 'application/octet-stream']);
            }
            if (str_contains($url, '/pull/complete')) {
                app(PullTokenService::class)->markPulled($pkg->refresh());

                return Http::response(json_encode(['code' => 0, 'message' => '已确认拉取', 'data' => null, 'timestamp' => time()]));
            }

            return Http::response('{}', 404);
        });

        $resp = $this->postJson('/admin/cmspro/migrator/api/import/pull/start', [
            'source_url' => 'http://old-system.test',
            'token' => $token,
            'password' => $this->password,
        ]);
        $resp->assertOk();
        $this->assertSame(0, $resp->json('code'));

        $log = ImportLog::find($resp->json('data.id'));
        $this->assertSame('done', $log->status);
        $this->assertSame('pull', $log->mode);
        $this->assertSame('http://old-system.test', $log->source);

        // 拉取产物已清理（pull_xxx.zip 无论成败必删）
        $this->assertSame([], glob(PackageExportService::runtimeDir() . '/incoming/pull_' . $log->id . '_*'));
    }
}
```

- [ ] **步骤 10.2：运行测试验证失败**

运行：`php artisan test --testsuite=Apps --filter=ImportFlowTest`
预期：FAIL（路由 `api/import/upload` 等不存在，404）

- [ ] **步骤 10.3：实现 ImportUploadJob**

`Jobs/ImportUploadJob.php`：

```php
<?php

namespace App\Apps\CmsproMigrator\Jobs;

use App\Apps\CmsproMigrator\Models\ImportLog;
use App\Apps\CmsproMigrator\Services\PackageExportService;
use App\Apps\CmsproMigrator\Services\PackageImportService;
use App\Apps\CmsproMigrator\Support\MigratorConfig;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

/**
 * 上传包导入 Job：解密解压 → 自动备份 → 覆盖恢复 → 重加密 → 校验报告（失败自动回滚）
 */
class ImportUploadJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $timeout = 3600;

    public function __construct(
        public readonly int $importId,
        public readonly string $zipPath,
        public readonly string $password,
    ) {}

    public function handle(PackageImportService $importer): void
    {
        $log = ImportLog::find($this->importId);
        if ($log === null) {
            Log::warning('[cmspro.migrator] 导入任务不存在', ['import_id' => $this->importId]);

            return;
        }

        $extractDir = PackageExportService::runtimeDir() . '/staging/imp_' . $log->id . '_' . date('YmdHis');
        try {
            $manifest = $importer->extract($this->zipPath, $this->password, $extractDir);
            $importer->import($log, $extractDir, $manifest);

            // 导入端自动删包（上传源文件）
            if (MigratorConfig::enabled('auto_delete_after_sync') && is_file($this->zipPath)) {
                @unlink($this->zipPath);
            }
            Log::info('[cmspro.migrator] 上传导入完成', ['import_id' => $log->id]);
        } finally {
            $this->removeDir($extractDir);
        }
    }

    /**
     * 队列整体失败兜底（extract 阶段抛异常时 import() 内部的状态更新尚未触达）
     */
    public function failed(\Throwable $exception): void
    {
        $log = ImportLog::find($this->importId);
        if ($log !== null && $log->status !== 'done') {
            $log->update(['status' => 'failed', 'error_message' => $exception->getMessage()]);
        }
    }

    protected function removeDir(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        $it = new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS);
        $files = new \RecursiveIteratorIterator($it, \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($files as $file) {
            $file->isDir() ? @rmdir($file->getRealPath()) : @unlink($file->getRealPath());
        }
        @rmdir($dir);
    }
}
```

- [ ] **步骤 10.4：实现 ImportPullJob**

`Jobs/ImportPullJob.php`：

```php
<?php

namespace App\Apps\CmsproMigrator\Jobs;

use App\Apps\CmsproMigrator\Models\ImportLog;
use App\Apps\CmsproMigrator\Services\PackageExportService;
use App\Apps\CmsproMigrator\Services\PackageImportService;
use App\Apps\CmsproMigrator\Services\PrecheckService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * 直连拉取导入 Job：info 元信息 → 空间预检 → 分块拉取（双重 sha256）→
 * complete 通知 → 解密解压导入（复用与上传通道相同的 import 流程）
 */
class ImportPullJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $timeout = 7200;

    public function __construct(
        public readonly int $importId,
        public readonly string $sourceUrl,
        public readonly string $token,
        public readonly string $password,
    ) {}

    public function handle(PackageImportService $importer): void
    {
        $log = ImportLog::find($this->importId);
        if ($log === null) {
            Log::warning('[cmspro.migrator] 导入任务不存在', ['import_id' => $this->importId]);

            return;
        }

        // ① info：包元信息 + 分块清单（令牌即凭证）
        $infoResp = Http::timeout(30)->asForm()->post($this->sourceUrl . '/api/apps/migrator/pull/info', ['token' => $this->token]);
        $info = $infoResp->json();
        if (! $infoResp->ok() || ! is_array($info) || (int) ($info['code'] ?? -1) !== 0) {
            throw new \RuntimeException('获取迁移包信息失败：' . (is_array($info) ? ($info['message'] ?? '') : 'HTTP ' . $infoResp->status()));
        }
        $chunkManifest = $info['data'];

        // ② 空间预检（包大小已知后才可判断）
        $precheck = app(PrecheckService::class)->checkImport((int) $chunkManifest['file_size']);
        $log->update(['precheck' => $precheck]);
        if (! $precheck['pass']) {
            throw new \RuntimeException('导入预检未通过：' . implode('；', array_column($precheck['blockers'], 'message')));
        }

        // ③ 逐块拉取 + 每块 sha256 校验
        $zipPath = PackageExportService::runtimeDir() . '/incoming/pull_' . $log->id . '_' . date('YmdHis') . '.zip';
        $fh = fopen($zipPath, 'wb');
        if ($fh === false) {
            throw new \RuntimeException("无法创建拉取文件 {$zipPath}");
        }
        try {
            foreach ($chunkManifest['chunks'] as $chunk) {
                $resp = Http::timeout(600)->asForm()->post($this->sourceUrl . '/api/apps/migrator/pull/chunk', [
                    'token' => $this->token,
                    'index' => $chunk['index'],
                ]);
                if (! $resp->ok()) {
                    throw new \RuntimeException("分块 {$chunk['index']} 拉取失败：HTTP " . $resp->status());
                }
                $bin = $resp->body();
                if (hash('sha256', $bin) !== $chunk['sha256']) {
                    throw new \RuntimeException("分块 {$chunk['index']} sha256 校验失败，传输数据损坏");
                }
                fwrite($fh, $bin);
            }
        } finally {
            fclose($fh);
        }

        // ④ 整包 sha256 校验
        if (hash_file('sha256', $zipPath) !== $chunkManifest['package_sha256']) {
            @unlink($zipPath);
            throw new \RuntimeException('迁移包整体 sha256 校验失败，请重新发起拉取');
        }

        // ⑤ complete 通知旧系统（触发其令牌失效与自动删包；失败不阻断本端导入）
        try {
            Http::timeout(30)->asForm()->post($this->sourceUrl . '/api/apps/migrator/pull/complete', ['token' => $this->token]);
        } catch (\Throwable $e) {
            Log::warning('[cmspro.migrator] complete 通知失败（不阻断导入）', ['error' => $e->getMessage()]);
        }

        // ⑥ 解压导入（与上传通道共用流程）
        $extractDir = PackageExportService::runtimeDir() . '/staging/imp_' . $log->id . '_' . date('YmdHis');
        try {
            $manifest = $importer->extract($zipPath, $this->password, $extractDir);
            $importer->import($log, $extractDir, $manifest);
            Log::info('[cmspro.migrator] 拉取导入完成', ['import_id' => $log->id]);
        } finally {
            $this->removeDir($extractDir);
            @unlink($zipPath); // 拉取产物必清
        }
    }

    public function failed(\Throwable $exception): void
    {
        $log = ImportLog::find($this->importId);
        if ($log !== null && $log->status !== 'done') {
            $log->update(['status' => 'failed', 'error_message' => $exception->getMessage()]);
        }
    }

    protected function removeDir(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        $it = new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS);
        $files = new \RecursiveIteratorIterator($it, \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($files as $file) {
            $file->isDir() ? @rmdir($file->getRealPath()) : @unlink($file->getRealPath());
        }
        @rmdir($dir);
    }
}
```

- [ ] **步骤 10.5：实现 ImportController 与路由补全**

`Controllers/Admin/ImportController.php`（整体替换任务 4 的占位空类）：

```php
<?php

namespace App\Apps\CmsproMigrator\Controllers\Admin;

use App\Apps\CmsproMigrator\Jobs\ImportPullJob;
use App\Apps\CmsproMigrator\Jobs\ImportUploadJob;
use App\Apps\CmsproMigrator\Models\ImportLog;
use App\Apps\CmsproMigrator\Services\PackageExportService;
use App\Apps\CmsproMigrator\Services\PackageImportService;
use App\Apps\CmsproMigrator\Services\PrecheckService;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * 导入控制器（新系统）：上传包导入 + 直连拉取导入 + 状态轮询 + 手动回滚
 */
class ImportController extends Controller
{
    /** 进行中状态集合（互斥判断用） */
    private const RUNNING_STATUSES = ['pending', 'backup', 'database', 'reencrypt', 'files', 'verify'];

    public function index(): View
    {
        return view('migrator::admin.import');
    }

    /**
     * 上传迁移包：保存到 incoming 并立即执行导入预检（文件大小已知）
     * 句柄存 Cache 10 分钟，start 时消费
     */
    public function upload(Request $request): JsonResponse
    {
        $request->validate(['package' => 'required|file|mimes:zip']);

        $file = $request->file('package');
        $originalName = $file->getClientOriginalName();

        $incomingDir = PackageExportService::runtimeDir() . '/incoming';
        if (! is_dir($incomingDir) && ! mkdir($incomingDir, 0755, true) && ! is_dir($incomingDir)) {
            return response()->json(['code' => 50001, 'message' => '无法创建上传目录', 'data' => null, 'timestamp' => time()]);
        }

        $uploadId = bin2hex(random_bytes(8));
        $storedName = 'upload_' . $uploadId . '.zip';
        $file->move($incomingDir, $storedName);
        $storedPath = $incomingDir . '/' . $storedName;

        $size = (int) filesize($storedPath);
        $precheck = app(PrecheckService::class)->checkImport($size);

        Cache::put('migrator_upload_' . $uploadId, [
            'path' => $storedPath,
            'size' => $size,
            'original_name' => $originalName,
            'precheck' => $precheck,
        ], 600);

        return response()->json(['code' => 0, 'message' => '上传成功', 'data' => [
            'upload_id' => $uploadId,
            'file_size' => $size,
            'file_path' => $storedPath,
            'precheck' => $precheck,
        ], 'timestamp' => time()]);
    }

    /**
     * 启动上传导入：预检硬门槛 + 句柄消费 + 互斥检查
     */
    public function start(Request $request): JsonResponse
    {
        $request->validate(['upload_id' => 'required|string', 'password' => 'required|string']);

        if (! app(PrecheckService::class)->recentlyPassed('import')) {
            return response()->json(['code' => 40900, 'message' => '导入预检未通过或已超时（有效期 5 分钟），请重新上传并预检', 'data' => null, 'timestamp' => time()]);
        }

        $cacheKey = 'migrator_upload_' . $request->string('upload_id');
        $meta = Cache::get($cacheKey);
        if (! is_array($meta)) {
            return response()->json(['code' => 40402, 'message' => '上传记录已过期（10 分钟有效），请重新上传', 'data' => null, 'timestamp' => time()]);
        }
        if (! is_file($meta['path'])) {
            return response()->json(['code' => 40403, 'message' => '上传文件已被清理，请重新上传', 'data' => null, 'timestamp' => time()]);
        }
        if ($this->hasRunning()) {
            return response()->json(['code' => 40901, 'message' => '已有进行中的导入任务，请等待完成后再启动', 'data' => null, 'timestamp' => time()]);
        }

        $log = ImportLog::create([
            'source' => (string) ($meta['original_name'] ?? 'upload.zip'),
            'mode' => 'upload',
            'status' => 'pending',
            'precheck' => $meta['precheck'],
        ]);

        Cache::forget($cacheKey);
        ImportUploadJob::dispatch($log->id, $meta['path'], (string) $request->input('password'));

        Log::info('[cmspro.migrator] 上传导入任务已启动', ['import_id' => $log->id]);

        return response()->json(['code' => 0, 'message' => '导入任务已启动', 'data' => ['id' => $log->id], 'timestamp' => time()]);
    }

    /**
     * 启动直连拉取导入：预检由 Job 在获取包大小后执行
     */
    public function pullStart(Request $request): JsonResponse
    {
        $request->validate([
            'source_url' => 'required|url',
            'token' => 'required|string|size:64',
            'password' => 'required|string',
        ]);

        if ($this->hasRunning()) {
            return response()->json(['code' => 40901, 'message' => '已有进行中的导入任务，请等待完成后再启动', 'data' => null, 'timestamp' => time()]);
        }

        $sourceUrl = rtrim((string) $request->input('source_url'), '/');
        $log = ImportLog::create([
            'source' => $sourceUrl,
            'mode' => 'pull',
            'status' => 'pending',
        ]);

        ImportPullJob::dispatch($log->id, $sourceUrl, (string) $request->input('token'), (string) $request->input('password'));

        Log::info('[cmspro.migrator] 拉取导入任务已启动', ['import_id' => $log->id, 'source' => $sourceUrl]);

        return response()->json(['code' => 0, 'message' => '拉取导入任务已启动', 'data' => ['id' => $log->id], 'timestamp' => time()]);
    }

    /**
     * 状态轮询：status + 错误信息 + 校验报告 + 备份路径（手动回滚入口判断用）
     */
    public function status(Request $request): JsonResponse
    {
        $log = ImportLog::findOrFail((int) $request->query('id', 0));

        return response()->json(['code' => 0, 'message' => 'success', 'data' => [
            'id' => $log->id,
            'mode' => $log->mode,
            'status' => $log->status,
            'error_message' => $log->error_message,
            'report' => $log->report,
            'backup_path' => $log->backup_path,
            'create_time' => $log->create_time,
        ], 'timestamp' => time()]);
    }

    /**
     * 手动回滚：导入失败且回滚失败时的兜底通道（自动回滚失败的备份目录保留）
     */
    public function rollback(Request $request): JsonResponse
    {
        $log = ImportLog::findOrFail((int) $request->input('id', 0));

        if ($log->status !== 'failed' || $log->backup_path === '' || ! is_dir($log->backup_path)) {
            return response()->json(['code' => 40904, 'message' => '仅导入失败且存在备份目录的任务可手动回滚', 'data' => null, 'timestamp' => time()]);
        }

        try {
            app(PackageImportService::class)->rollback($log->backup_path);
        } catch (\Throwable $e) {
            Log::error('[cmspro.migrator] 手动回滚失败', ['import_id' => $log->id, 'error' => $e->getMessage()]);

            return response()->json(['code' => 50002, 'message' => '回滚失败：' . $e->getMessage(), 'data' => null, 'timestamp' => time()]);
        }

        $log->update(['error_message' => ($log->error_message ?? '') . '；已执行手动回滚，系统已还原至导入前状态']);

        return response()->json(['code' => 0, 'message' => '已回滚至导入前状态', 'data' => null, 'timestamp' => time()]);
    }

    private function hasRunning(): bool
    {
        return ImportLog::whereIn('status', self::RUNNING_STATUSES)->exists();
    }
}
```

`Routes/admin.php` 整体重写为（汇总任务 4/5/7/8/10 全部路由）：

```php
<?php

use App\Apps\CmsproMigrator\Controllers\Admin\ExportController;
use App\Apps\CmsproMigrator\Controllers\Admin\ImportController;
use App\Apps\CmsproMigrator\Controllers\Admin\SettingController;
use Illuminate\Support\Facades\Route;

// 页面
Route::get('/export', [ExportController::class, 'index']);
Route::get('/import', [ImportController::class, 'index']);

// API
Route::prefix('api')->group(function () {
    Route::get('/precheck', [ExportController::class, 'precheck']);
    Route::get('/settings', [SettingController::class, 'show']);
    Route::post('/settings', [SettingController::class, 'save']);
    Route::post('/export/start', [ExportController::class, 'start']);
    Route::get('/export/status', [ExportController::class, 'status']);
    Route::get('/export/download', [ExportController::class, 'download']);
    Route::post('/export/token', [ExportController::class, 'regenToken']);

    Route::post('/import/upload', [ImportController::class, 'upload']);
    Route::post('/import/start', [ImportController::class, 'start']);
    Route::post('/import/pull/start', [ImportController::class, 'pullStart']);
    Route::get('/import/status', [ImportController::class, 'status']);
    Route::post('/import/rollback', [ImportController::class, 'rollback']);
});
```

- [ ] **步骤 10.6：实现导入视图**

`Views/Admin/import.blade.php`（双 Tab：上传包 / 直连拉取；阶段进度轮询 + 校验报告 + 失败手动回滚；风格与 export.blade.php 一致）：

```blade
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>一键迁移 · 数据导入</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    @include('admin.partials.permission-script')
    <style>
        .kv-row { display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px dashed #eee; font-size: 13px; }
        .blocker-list li { color: #c62828; line-height: 1.8; }
        .report-tab table { width: 100%; font-size: 13px; }
        .report-tab th, .report-tab td { padding: 6px 10px; border: 1px solid #eee; text-align: left; }
        .ok { color: #16baaa; } .bad { color: #c62828; }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">一键迁移 · 数据导入（新系统，覆盖式）</div>
        <div class="layui-card-body">
            <div class="layui-alert layui-alert-danger">
                导入是<b>覆盖式</b>的：当前系统的全库数据、上传文件、应用代码将被迁移包内容整体替换。
                导入前会自动备份当前系统，失败自动回滚；请确认迁移包密码无误后再启动。
            </div>

            {{-- ========== 方式选择 ========== --}}
            <div class="layui-tab layui-tab-brief" lay-filter="modeTab">
                <ul class="layui-tab-title">
                    <li class="layui-this">方式一：上传迁移包</li>
                    <li>方式二：直连拉取</li>
                </ul>
                <div class="layui-tab-content">
                    {{-- ── Tab1：上传 ── --}}
                    <div class="layui-tab-item layui-show" id="paneUpload">
                        <div class="layui-form-item">
                            <label class="layui-form-label">迁移包</label>
                            <div class="layui-input-inline" style="width:320px;">
                                <input type="file" name="package" id="packageFile" accept=".zip" class="layui-input">
                            </div>
                            <button type="button" class="layui-btn" id="uploadBtn"><i class="fa fa-upload"></i> 上传并预检</button>
                        </div>
                        <div id="uploadPrecheck" style="display:none; margin:10px 0;">
                            <div id="uploadBlockers" class="layui-alert layui-alert-danger" style="display:none;"></div>
                            <div class="layui-row layui-col-space10">
                                <div class="layui-col-md6"><div class="layui-card"><div class="layui-card-header">预检结果</div><div class="layui-card-body" id="uploadDiskInfo"></div></div></div>
                                <div class="layui-col-md6"><div class="layui-card"><div class="layui-card-header">上传信息</div><div class="layui-card-body" id="uploadMeta"></div></div></div>
                            </div>
                        </div>
                        <div class="layui-form-item" id="uploadPwdRow" style="display:none;">
                            <label class="layui-form-label">包密码</label>
                            <div class="layui-input-inline" style="width:320px;">
                                <input type="text" id="uploadPassword" placeholder="导出时展示的 32 位密码" autocomplete="off" class="layui-input">
                            </div>
                        </div>
                        <div style="text-align:center; margin-top:10px;">
                            <button type="button" class="layui-btn layui-btn-primary" id="uploadResetBtn">重置</button>
                            <button type="button" class="layui-btn layui-btn-danger" id="uploadStartBtn" style="display:none;"><i class="fa fa-database"></i> 开始导入</button>
                        </div>
                    </div>

                    {{-- ── Tab2：直连拉取 ── --}}
                    <div class="layui-tab-item" id="panePull">
                        <blockquote class="layui-elem-quote layui-quote-nm" style="font-size:13px;">
                            在旧系统「数据导出」页生成直连拉取令牌后，将<b>旧系统地址 + 令牌 + 包密码</b>填入此处。
                            新系统将直接从旧系统拉取迁移包（分块校验，无需人工下载上传）。
                        </blockquote>
                        <div class="layui-form-item">
                            <label class="layui-form-label">旧系统地址</label>
                            <div class="layui-input-inline" style="width:320px;">
                                <input type="text" id="pullSourceUrl" placeholder="http://old-domain.com" autocomplete="off" class="layui-input">
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">拉取令牌</label>
                            <div class="layui-input-inline" style="width:320px;">
                                <input type="text" id="pullToken" placeholder="64 位一次性令牌" autocomplete="off" class="layui-input">
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">包密码</label>
                            <div class="layui-input-inline" style="width:320px;">
                                <input type="text" id="pullPassword" placeholder="导出时展示的 32 位密码" autocomplete="off" class="layui-input">
                            </div>
                        </div>
                        <div style="text-align:center; margin-top:10px;">
                            <button type="button" class="layui-btn layui-btn-danger" id="pullStartBtn"><i class="fa fa-cloud-download"></i> 开始拉取导入</button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ========== 进度区（两种方式共用） ========== --}}
            <div id="importRunning" style="display:none; margin-top:16px;">
                <div class="layui-progress layui-progress-big" lay-showPercent="true" lay-filter="importBar">
                    <div class="layui-progress-bar layui-bg-blue" lay-percent="0%"></div>
                </div>
                <p id="importPhaseText" style="text-align:center; margin-top:10px; color:#666;">准备中…</p>
            </div>

            {{-- ========== 完成区：校验报告 ========== --}}
            <div id="importDone" style="display:none; margin-top:16px;">
                <div class="layui-alert layui-alert-success">导入完成！请清除缓存并重新登录后台，核对下方校验报告。</div>
                <div class="layui-tab report-tab" lay-filter="reportTab">
                    <ul class="layui-tab-title">
                        <li class="layui-this">数据表校验</li>
                        <li>文件目录校验</li>
                        <li>重加密与警告</li>
                    </ul>
                    <div class="layui-tab-content">
                        <div class="layui-tab-item layui-show"><table id="reportTables"><thead><tr><th>表名</th><th>期望行数</th><th>实际行数</th><th>结果</th></tr></thead><tbody></tbody></table></div>
                        <div class="layui-tab-item"><table id="reportFiles"><thead><tr><th>目录</th><th>期望文件数</th><th>实际文件数</th><th>结果</th></tr></thead><tbody></tbody></table></div>
                        <div class="layui-tab-item"><div id="reportExtra"></div></div>
                    </div>
                </div>
            </div>

            {{-- ========== 失败区 ========== --}}
            <div id="importFailed" style="display:none; margin-top:16px;">
                <div class="layui-alert layui-alert-danger" id="importFailMsg"></div>
                <div style="text-align:center; margin-top:10px;">
                    <button type="button" class="layui-btn" id="manualRollbackBtn" style="display:none;"><i class="fa fa-undo"></i> 手动回滚到导入前</button>
                    <button type="button" class="layui-btn layui-btn-primary" id="retryImportBtn">返回重试</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'layer', 'jquery', 'element', 'upload'], function () {
    var form = layui.form, layer = layui.layer, $ = layui.jquery, element = layui.element;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: { 401: function () { location.href = '/admin/login'; } }
    });

    var currentImportId = 0, statusTimer = null;
    var PHASE_PCT = { pending: 5, backup: 20, database: 45, reencrypt: 65, files: 85, verify: 95, done: 100 };
    var PHASE_TEXT = {
        pending: '准备中…', backup: '正在备份当前系统（导入前自动备份）',
        database: '正在恢复数据库（覆盖式导入）', reencrypt: '正在重加密敏感字段',
        files: '正在覆盖文件目录', verify: '正在生成校验报告', done: '导入完成'
    };

    function humanSize(bytes) {
        var units = ['B', 'KB', 'MB', 'GB', 'TB'], i = 0, s = bytes;
        while (s >= 1024 && i < units.length - 1) { s /= 1024; i++; }
        return s.toFixed(2) + ' ' + units[i];
    }

    function showRunning() {
        $('#paneUpload,#panePull,.layui-tab-title').hide();
        $('#importDone,#importFailed').hide();
        $('#importRunning').show();
    }

    function renderReport(report) {
        var rows = '';
        Object.keys(report.tables || {}).forEach(function (t) {
            var info = report.tables[t];
            rows += '<tr><td>' + t + '</td><td>' + info.expected + '</td><td>' + info.actual + '</td><td class="' + (info.match ? 'ok' : 'bad') + '">' + (info.match ? '✔ 一致' : '✘ 不一致') + '</td></tr>';
        });
        $('#reportTables tbody').html(rows);

        rows = '';
        Object.keys(report.files || {}).forEach(function (n) {
            var info = report.files[n];
            rows += '<tr><td>' + n + '</td><td>' + info.expected + '</td><td>' + info.actual + '</td><td class="' + (info.match ? 'ok' : 'bad') + '">' + (info.match ? '✔ 一致' : '✘ 不一致') + '</td></tr>';
        });
        $('#reportFiles tbody').html(rows);

        var extra = '<div class="kv-row"><span>重加密字段数</span><span>' + (report.reencrypted || 0) + '</span></div>';
        ((report.warnings || []).length ? report.warnings : ['无警告']).forEach(function (w) {
            extra += '<div class="kv-row"><span style="color:#c62828;">' + w + '</span><span></span></div>';
        });
        $('#reportExtra').html(extra);
    }

    function pollStatus(isPull) {
        statusTimer = setInterval(function () {
            $.getJSON('/admin/cmspro/migrator/api/import/status?id=' + currentImportId).done(function (res) {
                var d = res.data;
                var pct = PHASE_PCT[d.status] !== undefined ? PHASE_PCT[d.status] : 5;
                var text = d.status === 'pending' && isPull ? '正在从旧系统拉取迁移包（分块校验中）…' : (PHASE_TEXT[d.status] || '处理中…');
                element.progress('importBar', pct + '%');
                $('#importPhaseText').text(text);

                if (d.status === 'done') {
                    clearInterval(statusTimer);
                    $('#importRunning').hide();
                    renderReport(d.report || {});
                    $('#importDone').show();
                } else if (d.status === 'failed') {
                    clearInterval(statusTimer);
                    $('#importRunning').hide();
                    $('#importFailMsg').html('导入失败：' + (d.error_message || '未知原因') +
                        (d.error_message && d.error_message.indexOf('回滚失败') >= 0 ? '<br>自动回滚失败，可点击下方按钮手动回滚' : '；已自动回滚到导入前状态'));
                    $('#manualRollbackBtn').toggle(!!(d.backup_path && d.error_message && d.error_message.indexOf('回滚失败') >= 0));
                    $('#importFailed').show();
                }
            });
        }, 2000);
    }

    function confirmAndStart() {
        if (!window.confirm('导入是覆盖式操作：当前系统数据与文件将被迁移包整体替换！\n导入前会自动备份当前系统，失败自动回滚。确认继续？')) {
            return false;
        }
        return true;
    }

    // ── Tab1：上传 ──
    var currentUploadId = '';
    $('#uploadBtn').on('click', function () {
        var fileInput = document.getElementById('packageFile');
        if (!fileInput.files.length) { layer.msg('请先选择迁移包 zip 文件', { icon: 2 }); return; }

        var fd = new FormData();
        fd.append('package', fileInput.files[0]);
        var idx = layer.load(2, { shade: [0.5, '#000'] });
        $.ajax({
            url: '/admin/cmspro/migrator/api/import/upload',
            type: 'POST', data: fd, processData: false, contentType: false, dataType: 'json',
            success: function (res) {
                layer.close(idx);
                if (res.code !== 0) { layer.msg(res.message || '上传失败', { icon: 2 }); return; }
                var d = res.data;
                currentUploadId = d.upload_id;
                $('#uploadPrecheck').show();
                $('#uploadDiskInfo').html(
                    '<div class="kv-row"><span>预估峰值占用（解压+备份）</span><span><b>' + humanSize(d.precheck.disk.required_peak_bytes) + '</b></span></div>' +
                    '<div class="kv-row"><span>磁盘剩余</span><span>' + humanSize(d.precheck.disk.free_bytes) + '</span></div>'
                );
                $('#uploadMeta').html('<div class="kv-row"><span>包大小</span><span>' + humanSize(d.file_size) + '</span></div>');

                if (d.precheck.pass) {
                    $('#uploadBlockers').hide();
                    $('#uploadPwdRow').show();
                    $('#uploadStartBtn').show();
                } else {
                    var html = '<b>预检未通过，无法导入：</b><ul class="blocker-list">';
                    d.precheck.blockers.forEach(function (b) { html += '<li>· ' + b.message + '</li>'; });
                    $('#uploadBlockers').html(html + '</ul>').show();
                    $('#uploadStartBtn').hide();
                }
            },
            error: function (xhr) {
                layer.close(idx);
                layer.msg('上传失败：' + (xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'HTTP ' + xhr.status), { icon: 2 });
            }
        });
    });

    $('#uploadStartBtn').on('click', function () {
        var pwd = $.trim($('#uploadPassword').val());
        if (!pwd) { layer.msg('请输入迁移包密码', { icon: 2 }); return; }
        if (!confirmAndStart()) { return; }
        $.post('/admin/cmspro/migrator/api/import/start', { upload_id: currentUploadId, password: pwd }).done(function (res) {
            if (res.code !== 0) { layer.msg(res.message || '启动失败', { icon: 2 }); return; }
            currentImportId = res.data.id;
            showRunning(); pollStatus(false);
        }).fail(function (xhr) {
            // sync 环境异常直接暴露；生产为 Job 异步执行不会出现
            layer.msg('导入启动异常：' + (xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'HTTP ' + xhr.status), { icon: 2 });
        });
    });

    $('#uploadResetBtn').on('click', function () { location.reload(); });

    // ── Tab2：直连拉取 ──
    $('#pullStartBtn').on('click', function () {
        var url = $.trim($('#pullSourceUrl').val());
        var token = $.trim($('#pullToken').val());
        var pwd = $.trim($('#pullPassword').val());
        if (!url || !token || !pwd) { layer.msg('请完整填写地址、令牌与密码', { icon: 2 }); return; }
        if (!confirmAndStart()) { return; }
        $.post('/admin/cmspro/migrator/api/import/pull/start', { source_url: url, token: token, password: pwd }).done(function (res) {
            if (res.code !== 0) { layer.msg(res.message || '启动失败', { icon: 2 }); return; }
            currentImportId = res.data.id;
            showRunning(); pollStatus(true);
        });
    });

    // ── 失败区操作 ──
    $('#manualRollbackBtn').on('click', function () {
        if (!window.confirm('确认手动回滚？当前系统将还原至导入前状态。')) { return; }
        $.post('/admin/cmspro/migrator/api/import/rollback', { id: currentImportId }).done(function (res) {
            layer.msg(res.message, { icon: res.code === 0 ? 1 : 2 });
            if (res.code === 0) { $('#manualRollbackBtn').hide(); }
        });
    });

    $('#retryImportBtn').on('click', function () { location.reload(); });
});
</script>
</body>
</html>
```

> 视图注意：上传大文件需在 `php.ini` 确认 `upload_max_filesize` / `post_max_size` / `memory_limit` 满足包体积（文档在任务 12 使用指南中说明）；`element.progress('importBar', ...)` 依赖进度条容器 `lay-filter="importBar"`（上方 HTML 已带）。

- [ ] **步骤 10.7：运行测试验证通过**

运行：`php artisan test --testsuite=Apps --filter=ImportFlowTest`
预期：PASS（5 个用例；环境不支持 AES 时对应用例 SKIPPED）

- [ ] **步骤 10.8：Commit**

```powershell
git add Jobs/ImportUploadJob.php Jobs/ImportPullJob.php Controllers/Admin/ImportController.php Routes/admin.php Views/Admin/import.blade.php Tests/Feature/ImportFlowTest.php
git commit -m "feat(migrator): 导入双通道（上传包/直连拉取Job与API+进度轮询+校验报告+手动回滚）"
```

---

### 任务 11：全量回归与合规自检

**文件：**
- 修改：如自检发现问题的任意文件（本任务以验证为主，不主动引入新文件）

- [ ] **步骤 11.1：全量应用测试套件回归**

运行：`php artisan test --testsuite=Apps`
预期：本应用 9 个测试类全部 PASS 或环境受限用例 SKIPPED（MigrationTablesTest / SizeEstimatorTest / PrecheckApiTest / SettingApiTest / PackageExportServiceTest / ExportApiTest / PullApiTest / PackageImportServiceTest / ImportFlowTest），且不影响其他应用测试

- [ ] **步骤 11.2：manifest 与目录结构合规自检**

对照 `docs/CmsPro-v5-应用开发文档.md` 逐项核对：

| 检查项 | 预期 |
|--------|------|
| `manifest.json` 的 `id` | `cmspro.migrator`（与目录名 CmsproMigrator 映射一致） |
| 命名空间 | `App\Apps\CmsproMigrator\`，无一级 `App\` 泄漏 |
| 表前缀 | 两张表均 `app_cmspro_migrator_` 前缀 |
| 配置 code 前缀 | `app_cmspro_migrator_` 开头 |
| 菜单 code | 目录菜单 `admin_cmspro_migrator`，子菜单按清单（导出/导入/设置） |
| Install.php | install/upgrade/uninstall 三方法齐全；卸载 drop 两张表 + 回滚配置 + 移除菜单 |
| 无框架侵入 | 应用内无对 `vendor/`、`config/`、`routes/` 全局文件的任何引用写操作 |

发现问题：修复后重跑步骤 11.1。

- [ ] **步骤 11.3：视图规范自检**

对照 `docs/应用视图规范.md` 核对 `export.blade.php` 与 `import.blade.php`：
- 完整 `<!DOCTYPE html>/<html>/<head>/<body>` 结构 ✓
- 公共资源以 `{{ asset() }}` 引用（pear/layui/font-awesome/admin.css）✓
- `@include('admin.partials.permission-script')` ✓
- `$.ajaxSetup` 含 CSRF 头 + 401 跳转 ✓
- 无 `<script type="text/html">` 模板块（本应用用 JS 拼接，无需 `@verbatim`）✓

发现问题：修复后目测验证 `http://www.cmspro.com/admin/cmspro/migrator/export` 与 `/import` 页面渲染正常（登录 admin/admin123）。

- [ ] **步骤 11.4：Commit（如有修复）**

```powershell
git status
# 若步骤 11.2/11.3 产生修复：
git add <具体修复文件>
git commit -m "fix(migrator): 全量回归与合规自检修复"
# 若无变更则跳过 commit
```

---

### 任务 12：应用文档与 README

**文件：**
- 创建：`doc/一键迁移应用-特性清单.md`、`doc/一键迁移应用-使用指南.md`、`doc/一键迁移应用-扩展指南.md`、`README.md`

- [ ] **步骤 12.1：编写特性清单文档**

`doc/一键迁移应用-特性清单.md`：

```markdown
# 一键迁移应用 - 特性清单

> 应用 ID：`cmspro.migrator`　文档版本：1.0.0　适用应用版本：1.0.0

## 应用概述

在旧系统生成 AES-256 加密迁移包（全库 SQL + 加密字段清单 + 上传文件 + 应用代码 + 应用资源），在新系统通过「上传包」或「直连拉取」两种通道一键覆盖式导入，实现 CmsPro v5 系统间完整迁移。

## 核心特性

### 数据导出（旧系统）
- 全库导出：SQL 分卷（默认 64MB/卷，可配），含 DROP+CREATE+INSERT，覆盖式恢复
- 加密字段处理：Laravel Crypt 密文（`eyJpdiI6` 前缀）导出时解密为明文并记录 `encrypt_map` 清单
- 文件目录打包：`public/uploads`、`app/Apps`、`public/apps` 三个目录内嵌 zip
- 外层加密：ZipArchive AES-256 整包加密，密码 32 位随机 hex 仅展示一次（库中只存 sha256）
- manifest 签名：sha256 防篡改校验
- 运行时表排除：导出包表与导入任务表自身不入包

### 预检体系（硬性门槛）
- 空间预测：保守估算导出/导入峰值占用（暂存 + 包体 + 备份 + 余量），对照安全阈值内可用空间
- 环境检查：zip 扩展、AES-256 实际探测（临时包加密验证）、存储目录可写
- 门槛机制：预检通过有效期 5 分钟，超时或未通过无法启动任务

### 数据导入（新系统）
- 双通道：上传包（multipart）/ 直连拉取（旧系统令牌 + 分块下载，双重 sha256 校验）
- 导入前自动备份：全库 SQL + 三目录快照，失败自动回滚；回滚失败保留备份目录支持手动回滚
- 覆盖式恢复：已存在表清空灌数、缺失表建表灌数；导入任务表豁免
- 重加密：encrypt_map 明文字段用新系统 APP_KEY 重新加密（幂等保护）
- 校验报告：表行数对比 + 文件数对比 + 警告 + 重加密计数

### 安全与运维
- 直连拉取令牌：64 位 hex、一次性、可配时效（默认 60 分钟）、throttle 限流
- 同步后自动删包：导出端（被完整拉取后）/ 导入端（导入成功后）双向生效
- 超期包兜底清理：按保留时长（默认 72 小时）自动删除
- 任务互斥：同端同时仅允许一个导出/导入任务

## 数据表

| 表 | 用途 |
|----|------|
| `app_cmspro_migrator_packages` | 导出包记录（状态/路径/令牌/进度/统计） |
| `app_cmspro_migrator_imports` | 导入任务记录（状态/预检/报告/备份路径） |

## API 一览

| 方法 | 路径 | 说明 |
|------|------|------|
| GET | `/admin/cmspro/migrator/api/precheck` | 导出预检 |
| GET/POST | `/admin/cmspro/migrator/api/settings` | 设置读取/保存 |
| POST | `/admin/cmspro/migrator/api/export/start` | 启动导出（预检门槛） |
| GET | `/admin/cmspro/migrator/api/export/status` | 导出进度轮询 |
| GET | `/admin/cmspro/migrator/api/export/download` | 迁移包流式下载 |
| POST | `/admin/cmspro/migrator/api/export/token` | 生成直连拉取令牌 |
| POST | `/admin/cmspro/migrator/api/import/upload` | 上传包并预检 |
| POST | `/admin/cmspro/migrator/api/import/start` | 启动上传导入 |
| POST | `/admin/cmspro/migrator/api/import/pull/start` | 启动拉取导入 |
| GET | `/admin/cmspro/migrator/api/import/status` | 导入状态/报告轮询 |
| POST | `/admin/cmspro/migrator/api/import/rollback` | 手动回滚 |
| POST | `/api/apps/migrator/pull/info` | （旧系统）包元信息+分块清单 |
| POST | `/api/apps/migrator/pull/chunk` | （旧系统）分块二进制输出 |
| POST | `/api/apps/migrator/pull/complete` | （旧系统）拉取完成确认 |

## 配置项

| code | 默认值 | 说明 |
|------|--------|------|
| `app_cmspro_migrator_auto_delete_after_sync` | 1 | 同步完成后自动删除备份包 |
| `app_cmspro_migrator_package_retention_hours` | 72 | 包保留时长（小时） |
| `app_cmspro_migrator_volume_size_mb` | 64 | SQL 分卷大小（MB） |
| `app_cmspro_migrator_space_safety_percent` | 85 | 磁盘安全阈值（%） |
| `app_cmspro_migrator_import_auto_backup` | 1 | 导入前自动备份 |
| `app_cmspro_migrator_direct_token_ttl_minutes` | 60 | 拉取令牌时效（分钟） |
```

- [ ] **步骤 12.2：编写使用指南文档**

`doc/一键迁移应用-使用指南.md`：

```markdown
# 一键迁移应用 - 使用指南

## 环境要求

- PHP >= 8.3，启用 `zip` 扩展且 ZipArchive 支持 AES-256（应用预检会实际探测）
- 新旧系统均安装本应用（版本一致）
- 导出端磁盘空间 ≥ 预估峰值（预检页会给出，通常为 数据库+文件总量 的 1.2 倍以上）
- 导入端磁盘空间 ≥ 包体积 × 3.6 + 100MB（解压暂存 + 源包 + 自动备份 + 余量）
- 上传通道：新系统 `php.ini` 的 `upload_max_filesize` / `post_max_size` 需大于包体积（大包建议用直连拉取）

## 旧系统：导出迁移包

1. 进入 管理后台 → 一键迁移 → 数据导出
2. 步骤①「环境预检」：确认磁盘/zip/AES 检查通过（有效期 5 分钟，超时点「重新预检」）
3. 步骤②「设置确认」：按需调整
   - **同步后自动删包**（建议开启）：包被新系统完整拉取/导入成功后自动删除，避免空间被冗余包占用
   - 保留时长：超期未使用的包自动清理
4. 步骤③「导出执行」：点击「开始备份」，等待进度完成
5. **立即保存包密码**（32 位，仅展示一次，丢失只能重新导出）
6. 选择传输方式：
   - 下载迁移包：点击「下载迁移包」传到新系统
   - 直连拉取：复制页面上展示的拉取令牌 + 本站地址给新系统

## 新系统：导入迁移包

### 方式一：上传迁移包
1. 进入 管理后台 → 一键迁移 → 数据导入
2. 选择 zip 包 → 「上传并预检」：上传后自动执行空间/环境预检
3. 预检通过后输入包密码 → 「开始导入」→ 二次确认
4. 等待进度完成（备份→恢复数据库→重加密→覆盖文件→校验报告）

### 方式二：直连拉取
1. 填写旧系统地址（如 `http://old-domain.com`）、拉取令牌、包密码
2. 点击「开始拉取导入」→ 二次确认
3. 新系统自动分块拉取（每块 sha256 校验）后进入导入流程

### 导入完成后
1. 核对「校验报告」三个页签：数据表行数对比、文件目录数量对比、警告
2. 清除系统缓存并重新登录后台（数据已整体替换，含管理员账号密码）
3. 前台/后台逐项抽查验证

## 失败与回滚

- 导入失败：自动回滚到导入前状态（页面会提示「已自动回滚」）
- 自动回滚失败：页面出现「手动回滚到导入前」按钮，点击即从备份目录还原；备份目录路径见失败详情，请勿删除
- 密码错误：解压阶段即被拒绝，不会触碰现有数据

## 注意事项

- 导入是**覆盖式**操作，导入前系统数据与文件将被整体替换，请确认目标系统无需要保留的新数据
- 加密字段（密文 `eyJpdiI6` 前缀）已解密传输并在导入后用新系统 APP_KEY 重加密，无需人工处理
- 新旧系统 APP_KEY 不同不影响迁移（这正是重加密机制的用途）
- 迁移不包含 `.env` 配置文件：数据库连接、Redis 等环境配置需在新系统自行核对
- 同一时刻仅允许一个导入/导出任务
```

- [ ] **步骤 12.3：编写扩展指南文档**

`doc/一键迁移应用-扩展指南.md`：

```markdown
# 一键迁移应用 - 扩展指南

## 目录结构

```
app/Apps/CmsproMigrator/
├── manifest.json          # 应用声明（菜单/配置组/权限）
├── ServiceProvider.php    # admin + home-api 路由注册
├── Install.php            # 安装/升级/卸载
├── Config/app.php         # 默认配置兜底
├── Migrations/            # 建表迁移（packages/imports）
├── Models/                # ExportPackage / ImportLog
├── Support/MigratorConfig.php   # 配置读取（Cache 60s）
├── Services/              # 核心服务（见下）
├── Jobs/                  # ExportPackageJob / ImportUploadJob / ImportPullJob
├── Controllers/Admin/     # Export/Import/Setting 控制器
├── Controllers/HomeApi/   # PullApiController（旧系统侧）
├── Routes/                # admin.php / home-api.php
├── Views/Admin/           # export.blade.php / import.blade.php
└── Tests/                 # 单元 + 功能测试（RunsAppMigrations trait）
```

## 核心服务接口

### PackageExportService（导出）
- `generatePassword(): string` — 生成 32 位 hex 密码
- `export(ExportPackage $package, string $password, ?callable $progress): array` — 导出全流程
- `exportDatabaseTo(string $dbDir, ?callable $progress): array` — 全库 SQL + encrypt_map 导出（public，导入备份复用）
- `manifestSignature(array $manifest): string` / `stripSignature(array $manifest): array` — 签名工具
- `runtimeDir(): string` / `packagesDir(): string` — `storage/app_migrator`、`storage/app_migrator/packages`

### PackageImportService（导入）
- `extract(string $zipPath, string $password, string $extractDir): array` — 解密解压 + 签名校验
- `import(ImportLog $log, string $extractDir, array $manifest, ?callable $progress): array` — 导入主流程（异常自动回滚）
- `backupCurrent(string $backupDir, ?callable $progress): void` / `rollback(string $backupDir): void` — 备份/回滚
- `SKIP_RESTORE_TABLES` — 恢复豁免表清单

### PullTokenService（直连拉取）
- `issueFor(ExportPackage $package): string` — 颁发一次性令牌
- `validateToken(string $token): ?ExportPackage` — 校验（无效/过期/已用返回 null）
- `chunkManifest(ExportPackage $package): array` / `readChunk(ExportPackage $package, int $index): string`
- `markPulled(ExportPackage $package): void` — 令牌失效 + 触发自动删包

### PrecheckService（预检）
- `checkExport(): array` / `checkImport(int $zipBytes): array` — 预检（pass/blockers/disk/env）
- `recentlyPassed(string $scene): bool` — 预检通过缓存判断（export/import）

## 常见扩展点

### 1. 增加迁移的文件目录
修改 `PackageImportService::fileTargets()` 与 `PackageExportService` 的打包清单（两处保持同名 key），并在 manifest `file_counts` 中自动带上。

### 2. 调整恢复豁免表
修改 `PackageImportService::SKIP_RESTORE_TABLES` 常量（导入任务自身记录必须保留在豁免清单中）。

### 3. 加密字段识别扩展
导出端识别逻辑复用框架 `app/Services/KeyMigrationService.php`（isEncryptedValue/tryDecrypt/getStringColumns），如需扩展自定义加密标记，在该服务层统一调整。

### 4. 预检项扩展
在 `PrecheckService::checkExport()/checkImport()` 中追加检查项，blockers 非空即自动阻断任务启动。

## 测试

```powershell
# 在 e:\wwwroot\cmspro\code 下执行
php artisan test --testsuite=Apps --filter=ImportFlowTest
php artisan test --testsuite=Apps   # 全量
```

- 测试基类 `Tests\TestCase`，应用迁移通过 `RunsAppMigrations` trait 执行
- sqlite `:memory:` 环境；TRUNCATE 等 mysql 语法已做驱动兼容
- 涉及 AES 的用例在不支持的环境自动 SKIPPED
```

- [ ] **步骤 12.4：编写 README.md**

`README.md`：

```markdown
# 一键迁移（CmsproMigrator）应用文档

| 项 | 值 |
|----|----|
| 应用 ID | `cmspro.migrator` |
| 应用名称 | 一键迁移 |
| 应用版本 | 1.0.0 |
| 官方地址 | https://www.cmspro.cn/apps/cmspro.migrator |
| 依赖 | PHP >= 8.3（zip 扩展 + AES-256）、CmsPro >= 5.0.0 |

## 应用概述

CmsPro v5 系统间完整迁移应用：旧系统一键导出 AES-256 加密迁移包（全库数据 + 上传文件 + 应用代码 + 应用资源，加密字段自动解密并附清单），新系统通过「上传包」或「直连拉取」双通道一键覆盖式导入，支持导入前自动备份、失败自动回滚、敏感字段用新系统 APP_KEY 重加密、导入后表行数/文件数校验报告。

## 目录结构

```
app/Apps/CmsproMigrator/
├── manifest.json       # 应用声明
├── ServiceProvider.php # 路由注册（admin + home-api）
├── Install.php         # 安装/升级/卸载
├── Migrations/         # packages/imports 两张表
├── Models/             # ExportPackage / ImportLog
├── Services/           # 导出/导入/令牌/预检/估算核心服务
├── Jobs/               # 导出与导入异步任务
├── Controllers/        # 后台控制器 + 直连拉取 API
├── Routes/  Views/  Tests/  doc/
```

## 文档

- [特性清单](doc/一键迁移应用-特性清单.md) — 功能特性、数据表、API、配置项
- [使用指南](doc/一键迁移应用-使用指南.md) — 导出/导入操作步骤、失败回滚、注意事项
- [扩展指南](doc/一键迁移应用-扩展指南.md) — 目录结构、服务接口、扩展点、测试
```

- [ ] **步骤 12.5：最终提交**

```powershell
git add doc/一键迁移应用-特性清单.md doc/一键迁移应用-使用指南.md doc/一键迁移应用-扩展指南.md README.md
git commit -m "docs(migrator): 交付三类应用文档与README"
git status
```

预期：工作区干净，全部任务完成。

---

## 计划自检（编写者已执行）

**1. 规格覆盖度**（设计文档 → 任务映射）：

| 设计需求 | 覆盖任务 |
|----------|----------|
| 应用骨架/manifest/路由/Install | 任务 1 |
| 数据表（packages/imports）+ 模型 | 任务 2 |
| 空间预测与检查（SizeEstimator） | 任务 3 |
| 导出前预检（空间/环境/设置，5 分钟门槛） | 任务 4 |
| 系统设置（含「同步完成后自动删除备份包」） | 任务 5 |
| 迁移包格式（SQL 分卷/encrypt_map/三目录 zip/AES-256/manifest 签名） | 任务 6 |
| 导出 Job + API + 向导视图（三步：预检→设置→执行） | 任务 7 |
| 直连拉取（一次性令牌 + 分块 + 自动删包） | 任务 8 |
| 导入核心（解密解压/自动备份/覆盖恢复/重加密/校验报告/回滚） | 任务 9 |
| 导入双通道入口（上传/拉取 + 进度 + 手动回滚） | 任务 10 |
| 回归与合规（开发文档/视图规范） | 任务 11 |
| 三类应用文档 + README | 任务 12 |

**2. 占位符扫描**：无「待定/TODO/后续实现」类步骤；所有代码步骤含完整代码。

**3. 类型一致性**：任务 10 引用的 `extract/import/rollback`（任务 9）、`checkImport/recentlyPassed`（任务 4）、`chunkManifest/readChunk/markPulled/issueFor/CHUNK_SIZE`（任务 8）、`runtimeDir`（任务 6）签名与定义一致；`ImportLog` 字段与任务 2 表结构一致。

---

## 执行交接

本计划共 12 个任务，任务 1-12 顺序执行（后置任务依赖前置任务的类与路由）。

