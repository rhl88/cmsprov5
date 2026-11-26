<?php

namespace Tests\Feature\Services\AppBackupService;

use App\Services\AppBackupService;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * 应用备份/恢复 - 程序文件环节测试
 *
 * 复现并锁定两起事故缺陷：
 *  1. 备份夹带 .git/：应用本地仓库的 .git/objects/* 带只读属性，被打进备份包后，
 *     恢复时清空目录会因只读文件删不掉而失败（清空了一半、代码没了）。
 *  2. restoreCodeFiles 先删后建且无校验：一旦删除不彻底就抛异常退出，
 *     应用目录处于"已被清空、尚未写入"的空洞状态，造成不可逆的数据丢失。
 *
 * 目标行为：
 *  - 备份排除 .git/ 及 .exportignore 声明的路径；
 *  - 删除目录能清除只读文件；
 *  - 恢复前校验备份代码非空，且以"原子替换"方式落盘，失败不破坏现有应用目录。
 */
class AppBackupServiceCodeFilesTest extends TestCase
{
    private string $root;

    private AppBackupService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = storage_path('framework/testing/app_backup_' . uniqid());
        File::makeDirectory($this->root, 0755, true);
        $this->service = new AppBackupService();
    }

    protected function tearDown(): void
    {
        $this->forceDelete($this->root);
        parent::tearDown();
    }

    /**
     * 递归删除：先清只读属性，避免测试残留目录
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

    /**
     * 写入一个文件，可指定只读
     */
    private function writeFile(string $path, string $content, bool $readOnly = false): void
    {
        if (! File::isDirectory(dirname($path))) {
            File::makeDirectory(dirname($path), 0755, true);
        }
        file_put_contents($path, $content);
        if ($readOnly) {
            chmod($path, 0444);
        }
    }

    /**
     * 构造模拟应用目录：普通代码 + 带只读对象的 .git/
     */
    private function makeAppDir(): string
    {
        $appPath = $this->root . '/App';

        $this->writeFile($appPath . '/manifest.json', '{"id":"demo.app"}');
        $this->writeFile($appPath . '/Controllers/DemoController.php', '<?php // demo');
        $this->writeFile($appPath . '/.exportignore', ".git/\nTests/\n");
        $this->writeFile($appPath . '/Tests/DemoTest.php', '<?php // test');
        // git 对象文件默认只读，这是 Windows 下删除失败的元凶
        $this->writeFile($appPath . '/.git/objects/ab/cdef123456', 'x', true);
        $this->writeFile($appPath . '/.git/objects/cd/ef12345678', 'y', true);

        return $appPath;
    }

    private function invoke(string $method, array $args): mixed
    {
        $ref = new \ReflectionMethod($this->service, $method);
        $ref->setAccessible(true);

        return $ref->invokeArgs($this->service, $args);
    }

    /**
     * 取备份目录下 code/ 的全部相对路径（正斜杠）
     */
    private function listBackupCode(string $backupDir): array
    {
        $codeDir = $backupDir . '/code';
        if (! File::isDirectory($codeDir)) {
            return [];
        }

        $result = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($codeDir, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );
        foreach ($iterator as $file) {
            if (! $file->isFile()) {
                continue;
            }
            $result[] = str_replace('\\', '/', substr($file->getRealPath(), strlen(realpath($codeDir)) + 1));
        }
        sort($result);

        return $result;
    }

    // ------------------------------------------------------------------
    // 缺陷一：备份夹带 .git/
    // ------------------------------------------------------------------

    public function test_备份程序文件时排除_git_目录(): void
    {
        $appPath = $this->makeAppDir();
        $backupDir = $this->root . '/backup';

        $ok = $this->invoke('backupCodeFiles', [$backupDir, $appPath]);
        $this->assertTrue($ok, '备份应成功');

        $files = $this->listBackupCode($backupDir);

        $this->assertContains('manifest.json', $files, '普通代码文件应被备份');
        $this->assertContains('Controllers/DemoController.php', $files, '普通代码文件应被备份');

        $gitFiles = array_filter($files, fn ($p) => str_starts_with($p, '.git/'));
        $this->assertSame([], array_values($gitFiles), '备份不应夹带 .git/ 下的任何文件');
    }

    /**
     * 嵌套子目录中的 .git/ 同样不能进备份包
     *
     * 与 AppInstallerService::isExcludedFromPackage 保持一致：
     * 硬性排除必须覆盖任意层级的 .git/，而不只是应用根层。
     */
    public function test_备份程序文件时排除嵌套的_git_目录(): void
    {
        $appPath = $this->makeAppDir();
        $this->writeFile($appPath . '/Sub/.git/objects/xx/yy123456', 'z', true);

        $backupDir = $this->root . '/backup';
        $ok = $this->invoke('backupCodeFiles', [$backupDir, $appPath]);
        $this->assertTrue($ok, '备份应成功');

        $files = $this->listBackupCode($backupDir);

        $nestedGit = array_filter($files, fn ($p) => str_contains($p, '.git/'));
        $this->assertSame([], array_values($nestedGit), '备份不应夹带任何层级的 .git/');
    }

    public function test_备份程序文件时排除_exportignore_声明的路径(): void
    {
        $appPath = $this->makeAppDir();
        $backupDir = $this->root . '/backup';

        $this->invoke('backupCodeFiles', [$backupDir, $appPath]);
        $files = $this->listBackupCode($backupDir);

        $testFiles = array_filter($files, fn ($p) => str_starts_with($p, 'Tests/'));
        $this->assertSame([], array_values($testFiles), '.exportignore 声明的 Tests/ 应被排除');

        // 排除规则自身应保留，便于复原后仍可继续排除
        $this->assertContains('.exportignore', $files, '.exportignore 自身应被备份');
    }

    // ------------------------------------------------------------------
    // 缺陷二：只读文件导致目录无法清空
    // ------------------------------------------------------------------

    public function test_可靠删除可清除含只读文件的目录(): void
    {
        $dir = $this->root . '/RoDir';
        $this->writeFile($dir . '/normal.txt', 'n');
        $this->writeFile($dir . '/readonly.txt', 'r', true);
        $this->writeFile($dir . '/sub/deep_readonly.txt', 'd', true);

        $this->invoke('deleteDirectoryReliably', [$dir]);

        $this->assertFalse(File::isDirectory($dir), '含只读文件的目录应被彻底删除');
    }

    // ------------------------------------------------------------------
    // 缺陷三：恢复"先删后建、无校验"，失败即空洞
    // ------------------------------------------------------------------

    public function test_恢复时备份代码为空不删除现有应用目录(): void
    {
        $appPath = $this->makeAppDir();
        $emptyCodeDir = $this->root . '/empty_code';
        File::makeDirectory($emptyCodeDir, 0755, true);

        $threw = false;
        try {
            $this->invoke('restoreCodeFiles', [$emptyCodeDir, $appPath]);
        } catch (\Throwable $e) {
            $threw = true;
        }

        $this->assertTrue($threw, '备份代码为空时应抛错终止');
        $this->assertTrue(
            File::exists($appPath . '/manifest.json'),
            '备份内容为空时，绝不能删除现有应用目录（防数据丢失）'
        );
    }

    public function test_恢复可替换含只读文件的应用目录(): void
    {
        // 现有应用目录：含只读的 .git 残留（还原事故现场）
        $appPath = $this->makeAppDir();

        // 备份代码：新版本，且不含 .git
        $codeDir = $this->root . '/backup_code';
        $this->writeFile($codeDir . '/manifest.json', '{"id":"demo.app","version":"2.0.0"}');
        $this->writeFile($codeDir . '/Controllers/NewController.php', '<?php // new');
        $this->writeFile($codeDir . '/.exportignore', ".git/\nTests/\n");

        $this->invoke('restoreCodeFiles', [$codeDir, $appPath]);

        $this->assertTrue(File::isDirectory($appPath), '恢复后应用目录应存在');
        $this->assertFileExists($appPath . '/Controllers/NewController.php', '新代码应写入');
        $this->assertStringContainsString('2.0.0', (string) file_get_contents($appPath . '/manifest.json'));
        $this->assertFileDoesNotExist($appPath . '/.git/objects/ab/cdef123456', '旧目录的 .git 残留应被清除');
        $this->assertFileDoesNotExist($appPath . '/Tests/DemoTest.php', '旧目录中未包含在备份里的文件应被替换掉');
    }

    public function test_恢复失败时不留下空洞目录(): void
    {
        $appPath = $this->makeAppDir();

        // 用一个非法来源（不存在的目录）触发失败
        $missingCodeDir = $this->root . '/not_exists_dir';

        $threw = false;
        try {
            $this->invoke('restoreCodeFiles', [$missingCodeDir, $appPath]);
        } catch (\Throwable $e) {
            $threw = true;
        }

        $this->assertTrue($threw, '来源不存在时应抛错');
        $this->assertFileExists($appPath . '/manifest.json', '失败时应用目录应保持原样，不被清空');
    }

    /**
     * 兼容性：历史遗留的备份包（内含 .git 只读对象）也必须能安全恢复
     *
     * 修复前，这类备份包会因 .git 只读文件删不掉而中断，把应用目录清成空洞。
     * 修复后应能整体替换成功，恢复正常代码。
     */
    public function test_含只读git对象的历史备份包也能安全恢复(): void
    {
        // 现有应用目录：只剩只读 .git 残留（事故现场）
        $appPath = $this->root . '/App';
        $this->writeFile($appPath . '/.git/objects/ab/cdef123456', 'x', true);
        $this->writeFile($appPath . '/.git/objects/cd/ef12345678', 'y', true);

        // 旧备份解出的 code/：夹带 .git 只读对象 + 正常代码
        $codeDir = $this->root . '/legacy_code';
        $this->writeFile($codeDir . '/manifest.json', '{"id":"demo.app"}');
        $this->writeFile($codeDir . '/Controllers/C.php', '<?php // c');
        $this->writeFile($codeDir . '/.git/objects/ab/cdef123456', 'x', true);

        $this->invoke('restoreCodeFiles', [$codeDir, $appPath]);

        $this->assertFileExists($appPath . '/manifest.json', '正常代码应恢复成功');
        $this->assertFileExists($appPath . '/Controllers/C.php', '正常代码应恢复成功');
        $this->assertStringContainsString('demo.app', (string) file_get_contents($appPath . '/manifest.json'));
    }

    /**
     * 边界：应用目录原本不存在时，恢复应能新建目录
     */
    public function test_应用目录不存在时恢复可新建(): void
    {
        $appPath = $this->root . '/BrandNewApp';
        $codeDir = $this->root . '/new_code';
        $this->writeFile($codeDir . '/manifest.json', '{"id":"brand.new"}');
        $this->writeFile($codeDir . '/Services/S.php', '<?php // s');

        $this->invoke('restoreCodeFiles', [$codeDir, $appPath]);

        $this->assertFileExists($appPath . '/manifest.json');
        $this->assertFileExists($appPath . '/Services/S.php');
    }

    /**
     * 边界：恢复过程不应在应用目录同级留下临时目录（staging / rollback）
     */
    public function test_恢复完成后不残留临时目录(): void
    {
        $appPath = $this->makeAppDir();
        $codeDir = $this->root . '/clean_code';
        $this->writeFile($codeDir . '/manifest.json', '{"id":"demo.app"}');

        $this->invoke('restoreCodeFiles', [$codeDir, $appPath]);

        $leftovers = array_values(array_filter(
            scandir($this->root) ?: [],
            fn ($name) => str_starts_with($name, '.restore_staging_') || str_starts_with($name, '.restore_rollback_')
        ));
        $this->assertSame([], $leftovers, '恢复完成后不应残留暂存/回滚目录');
    }
}