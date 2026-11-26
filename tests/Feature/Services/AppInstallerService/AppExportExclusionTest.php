<?php

namespace Tests\Feature\Services\AppInstallerService;

use App\Models\AppModel;
use App\Services\AppInstallerService;
use App\Services\AppMarketService;
use App\Services\HookManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * 应用导出 - 排除规则测试
 *
 * 锁定 2026-11-26 事故：应用 `.exportignore` 把目录项写成 `.git`（缺尾部斜杠）
 * 或 `.git*`（解析器不支持通配符）时，会从"目录模式"退化为"文件模式"，
 * 一个 `.git/` 下的文件都排除不掉，且不报错、不告警，整个版本库被打进导出包。
 *
 * 目标行为：
 *  - `.git/` 无论 `.exportignore` 是否声明、写法是否正确，都被硬性排除；
 *  - `.exportignore` 声明的其他路径仍按原语义排除（目录模式 / 文件模式）；
 *  - `.gitignore`、`.gitattributes` 等同类文件不受影响，仍正常打包。
 */
class AppExportExclusionTest extends TestCase
{
    use RefreshDatabase;

    private string $root;

    /** 本次测试在真实 app/Apps/ 下创建的应用目录名，tearDown 必须清理 */
    private array $createdAppDirs = [];

    private AppInstallerService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = storage_path('framework/testing/app_export_' . uniqid());
        File::makeDirectory($this->root, 0755, true);

        // 导出包输出到测试目录，避免污染 storage/app_packages
        config()->set('apps.package_path', $this->root . '/packages');
        File::makeDirectory($this->root . '/packages', 0755, true);

        $hookManager = $this->createMock(HookManager::class);
        $marketService = $this->createMock(AppMarketService::class);
        $this->service = new AppInstallerService($hookManager, $marketService);
    }

    protected function tearDown(): void
    {
        // 清理在真实 app/Apps/ 下创建的应用目录
        foreach ($this->createdAppDirs as $dir) {
            $this->forceDelete($dir);
        }
        $this->createdAppDirs = [];

        $this->forceDelete($this->root);
        parent::tearDown();
    }

    /**
     * 递归删除：先清只读属性，避免 .git 对象残留导致测试目录删不掉
     */
    private function forceDelete(string $path): void
    {
        if (! file_exists($path)) {
            return;
        }

        if (is_file($path)) {
            @chmod($path, 0666);
            @unlink($path);

            return;
        }

        foreach (scandir($path) ?: [] as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $this->forceDelete($path . DIRECTORY_SEPARATOR . $item);
        }

        @rmdir($path);
    }

    private function writeFile(string $path, string $content = 'x'): void
    {
        if (! File::isDirectory(dirname($path))) {
            File::makeDirectory(dirname($path), 0755, true);
        }
        file_put_contents($path, $content);
    }

    /**
     * 调用受保护的判定方法
     *
     * @param  string[]  $patterns
     */
    private function isExcluded(string $relativePath, array $patterns): bool
    {
        $method = new \ReflectionMethod($this->service, 'isExcludedFromPackage');
        $method->setAccessible(true);

        return $method->invoke($this->service, $relativePath, $patterns);
    }

    /**
     * 在真实 app/Apps/ 下创建一个临时应用目录（export() 走 manifest.id 扫描分支），
     * 目录名带唯一后缀避免与真实的 CmsproDemo 等应用冲突。
     */
    private function makeAppDir(string $exportIgnoreContent, ?string $appId = null): string
    {
        $appId = $appId ?? 'test.export' . substr(uniqid(), -8);
        $dirName = 'TestExport' . substr(uniqid(), -8);
        $appPath = app_path('Apps') . DIRECTORY_SEPARATOR . $dirName;
        $this->createdAppDirs[] = $appPath;

        $manifest = json_encode(['id' => $appId, 'version' => '1.0.0']);
        $this->writeFile($appPath . '/manifest.json', $manifest);
        $this->writeFile($appPath . '/Controllers/DemoController.php', '<?php // demo');
        if ($exportIgnoreContent !== '') {
            $this->writeFile($appPath . '/.exportignore', $exportIgnoreContent);
        }
        $this->writeFile($appPath . '/.gitignore', '*.log');
        $this->writeFile($appPath . '/.git/config', '[core]');
        $this->writeFile($appPath . '/.git/HEAD', 'ref: refs/heads/master');
        $this->writeFile($appPath . '/.git/objects/ab/cdef123456', 'obj');

        return $appPath;
    }

    /**
     * 读出临时应用目录里 manifest.json 声明的 id
     */
    private function appIdOf(string $appPath): string
    {
        $manifest = json_decode((string) file_get_contents($appPath . '/manifest.json'), true);
        $this->assertNotEmpty($manifest['id'] ?? null, '临时应用必须有 manifest.id');

        return $manifest['id'];
    }

    /**
     * 取导出 ZIP 内的全部文件路径
     *
     * @return string[]
     */
    private function zipEntries(string $zipPath): array
    {
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($zipPath) === true, '导出包应可打开');

        $entries = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (str_ends_with($name, '/')) {
                continue; // 跳过目录条目，只看文件
            }
            $entries[] = $name;
        }
        $zip->close();

        return $entries;
    }

    // ------------------------------------------------------------------
    // 缺陷：`.git` / `.git*` 写法导致版本库被打包
    // ------------------------------------------------------------------

    /**
     * 事故原样复现：.exportignore 写成 `.git`（无斜杠）
     */
    public function test_exportignore_写成_git_无斜杠时版本库仍被排除(): void
    {
        $appPath = $this->makeAppDir(".git\n.gitignore\nTests/\n");
        $appId = $this->appIdOf($appPath);

        $zipPath = $this->service->export($appId);
        $entries = $this->zipEntries($zipPath);

        $gitFiles = array_values(array_filter($entries, fn ($p) => str_starts_with($p, '.git/')));
        $this->assertSame([], $gitFiles, '写成 `.git` 时，.git/ 仍应被硬性排除');
        $this->assertContains('Controllers/DemoController.php', $entries, '正常代码文件应入包');
    }

    /**
     * `.git*` 通配符写法同样无效，不应导致版本库入包
     */
    public function test_exportignore_写成_git_通配符时版本库仍被排除(): void
    {
        $appPath = $this->makeAppDir(".git*\n.gitignore\nTests/\n");
        $appId = $this->appIdOf($appPath);

        $zipPath = $this->service->export($appId);
        $entries = $this->zipEntries($zipPath);

        $gitFiles = array_values(array_filter($entries, fn ($p) => str_starts_with($p, '.git/')));
        $this->assertSame([], $gitFiles, '写成 `.git*` 时，.git/ 仍应被硬性排除');
    }

    /**
     * 完全没有 .exportignore 时，也不允许夹带版本库
     */
    public function test_无_exportignore_时版本库仍被排除(): void
    {
        $appPath = $this->makeAppDir('');
        $appId = $this->appIdOf($appPath);

        $zipPath = $this->service->export($appId);
        $entries = $this->zipEntries($zipPath);

        $gitFiles = array_values(array_filter($entries, fn ($p) => str_starts_with($p, '.git/')));
        $this->assertSame([], $gitFiles, '无 .exportignore 时，.git/ 也应被硬性排除');
        $this->assertContains('Controllers/DemoController.php', $entries);
        $this->assertNotContains('.exportignore', $entries, '未创建 .exportignore 时不应凭空出现该条目');
    }

    // ------------------------------------------------------------------
    // 不误伤：同类文件与既有排除语义必须保持
    // ------------------------------------------------------------------

    /**
     * .gitignore / .gitattributes 是正常文件，不能因为排除 .git/ 而被误杀
     */
    public function test_硬性排除不影响_gitignore_与_gitattributes(): void
    {
        $appPath = $this->makeAppDir(".git/\n.gitignore\n");
        $this->writeFile($appPath . '/.gitattributes', "*.php text\n");
        $appId = $this->appIdOf($appPath);

        $zipPath = $this->service->export($appId);
        $entries = $this->zipEntries($zipPath);

        // .gitignore 被 .exportignore 显式声明为文件模式，应排除
        $this->assertNotContains('.gitignore', $entries, '.exportignore 声明的 .gitignore 应被排除');
        // .gitattributes 未被声明，应正常入包（证明不是"凡 .git 开头都排掉"）
        $this->assertContains('.gitattributes', $entries, '.gitattributes 未被声明，应正常入包');
    }

    /**
     * 嵌套子目录中的 .git/ 也应排除（目录模式匹配任意层级）
     */
    public function test_嵌套子目录的_git_也应被排除(): void
    {
        $appPath = $this->makeAppDir(".git/\n");
        $this->writeFile($appPath . '/Sub/.git/config', '[core]');
        $this->writeFile($appPath . '/Sub/.git/objects/xx/yy123456', 'obj');
        $appId = $this->appIdOf($appPath);

        $zipPath = $this->service->export($appId);
        $entries = $this->zipEntries($zipPath);

        $nestedGit = array_values(array_filter($entries, fn ($p) => str_contains($p, '.git/')));
        $this->assertSame([], $nestedGit, '嵌套的 Sub/.git/ 也应被排除');
    }

    // ------------------------------------------------------------------
    // 判定方法单元级断言
    // ------------------------------------------------------------------

    public function test_判定方法硬性排除_git_目录(): void
    {
        $this->assertTrue($this->isExcluded('.git', []), '.git 自身应排除');
        $this->assertTrue($this->isExcluded('.git/config', []), '.git/config 应排除');
        $this->assertTrue($this->isExcluded('.git/objects/ab/cd', []), '.git 深处对象应排除');
        $this->assertTrue($this->isExcluded('Sub/.git/HEAD', []), '嵌套 .git 应排除');
    }

    public function test_判定方法不误伤_git_开头的普通文件(): void
    {
        $this->assertFalse($this->isExcluded('.gitignore', []), '.gitignore 是文件，不应被硬性排除');
        $this->assertFalse($this->isExcluded('.gitattributes', []), '.gitattributes 不应被硬性排除');
    }

    public function test_判定方法保持_exportignore_原有语义(): void
    {
        // 目录模式：匹配任意层级同名目录
        $this->assertTrue($this->isExcluded('Tests/DemoTest.php', ['Tests/']));
        $this->assertTrue($this->isExcluded('Sub/Tests/DemoTest.php', ['Tests/']));
        $this->assertFalse($this->isExcluded('TestsBackup/Demo.php', ['Tests/']), '前缀相同的其他目录不应被排除');

        // 文件模式：精确文件名，可匹配任意层级
        $this->assertTrue($this->isExcluded('.env', ['.env']));
        $this->assertTrue($this->isExcluded('Sub/.env', ['.env']));
        $this->assertFalse($this->isExcluded('.env.example', ['.env']));

        // 目录项漏写斜杠时确实失效（这正是需要硬性排除的原因，语义保持不变）
        $this->assertFalse(
            $this->isExcluded('Tests/DemoTest.php', ['Tests']),
            '目录项少写斜杠时按文件模式匹配，语义应保持原样'
        );
    }
}