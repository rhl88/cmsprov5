<?php

namespace Tests\Unit;

use FilesystemIterator;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * 根目录入口模式的伪静态产物测试。
 *
 * 自 070466e 起，根目录模式的行为已调整为：
 *   - 始终生成根入口转发器 index.php；
 *   - .htaccess 仅在 Apache / LiteSpeed 下生成；
 *   - nginx.txt / web.config 不再生成（规则统一从程序包 Rewrite/ 目录读取）。
 *
 * 本测试按「Web 服务类型」分别断言产物，不再假设三套规则同时生成。
 */
class SetupRootRewriteGenerationTest extends TestCase
{
    private string $tempRoot;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tempRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR
            . 'cmspro_setup_' . bin2hex(random_bytes(8));
        mkdir($this->tempRoot . DIRECTORY_SEPARATOR . 'public', 0777, true);
        copy(
            dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'setup.php',
            $this->tempRoot . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'setup.php'
        );
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tempRoot)) {
            $files = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($this->tempRoot, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::CHILD_FIRST
            );

            foreach ($files as $file) {
                // Windows 下杀毒/索引服务可能短暂占用刚写入的文件，删除失败不应影响测试结论
                $file->isDir() ? @rmdir($file->getPathname()) : @unlink($file->getPathname());
            }

            @rmdir($this->tempRoot);
        }

        parent::tearDown();
    }

    /**
     * 在独立 PHP 进程中加载 setup.php，模拟指定 Web 服务下的根目录部署。
     *
     * @param string $serverSoftware 写入 $_SERVER['SERVER_SOFTWARE'] 的值
     */
    private function runSetup(string $serverSoftware): void
    {
        $runner = $this->tempRoot . DIRECTORY_SEPARATOR . 'run-setup.php';
        $setup = $this->tempRoot . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'setup.php';
        $script = '<?php'
            . PHP_EOL . '$_SERVER[\'DOCUMENT_ROOT\'] = ' . var_export($this->tempRoot, true) . ';'
            . PHP_EOL . '$_SERVER[\'SERVER_SOFTWARE\'] = ' . var_export($serverSoftware, true) . ';'
            . PHP_EOL . '$_SERVER[\'REQUEST_METHOD\'] = \'GET\';'
            . PHP_EOL . '$_SERVER[\'SCRIPT_NAME\'] = \'/public/setup.php\';'
            . PHP_EOL . 'ob_start();'
            . PHP_EOL . 'require ' . var_export($setup, true) . ';'
            . PHP_EOL . 'ob_end_clean();';
        file_put_contents($runner, $script);

        $process = proc_open(
            [PHP_BINARY, $runner],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes
        );
        $this->assertIsResource($process);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        $this->assertSame(0, proc_close($process), $stdout . PHP_EOL . $stderr);
    }

    public function test_nginx_根目录模式只生成根入口转发器(): void
    {
        $this->runSetup('nginx/1.26');

        $this->assertFileExists($this->tempRoot . DIRECTORY_SEPARATOR . 'index.php');

        // Nginx 不解析 .htaccess；nginx.txt / web.config 自 070466e 起不再生成
        $this->assertFileDoesNotExist($this->tempRoot . DIRECTORY_SEPARATOR . '.htaccess');
        $this->assertFileDoesNotExist($this->tempRoot . DIRECTORY_SEPARATOR . 'nginx.txt');
        $this->assertFileDoesNotExist($this->tempRoot . DIRECTORY_SEPARATOR . 'web.config');
    }

    public function test_apache_根目录模式生成根入口与htaccess(): void
    {
        $this->runSetup('Apache/2.4.57');

        $this->assertFileExists($this->tempRoot . DIRECTORY_SEPARATOR . 'index.php');
        $this->assertFileExists($this->tempRoot . DIRECTORY_SEPARATOR . '.htaccess');

        $apache = (string) file_get_contents($this->tempRoot . DIRECTORY_SEPARATOR . '.htaccess');
        $this->assertStringContainsString('RewriteRule ^(.+)$ public/$1', $apache);
        $this->assertStringNotContainsString($this->tempRoot, $apache);

        // 非 Apache 专属产物仍不应出现
        $this->assertFileDoesNotExist($this->tempRoot . DIRECTORY_SEPARATOR . 'nginx.txt');
        $this->assertFileDoesNotExist($this->tempRoot . DIRECTORY_SEPARATOR . 'web.config');
    }

    public function test_litespeed_根目录模式同样生成htaccess(): void
    {
        $this->runSetup('LiteSpeed');

        $this->assertFileExists($this->tempRoot . DIRECTORY_SEPARATOR . 'index.php');
        $this->assertFileExists($this->tempRoot . DIRECTORY_SEPARATOR . '.htaccess');
    }
}
