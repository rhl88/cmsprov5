<?php

namespace Tests\Unit;

use FilesystemIterator;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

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
                $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
            }

            rmdir($this->tempRoot);
        }

        parent::tearDown();
    }

    public function test_根目录入口模式同时生成三种服务器的通用伪静态规则(): void
    {
        $runner = $this->tempRoot . DIRECTORY_SEPARATOR . 'run-setup.php';
        $setup = $this->tempRoot . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'setup.php';
        $script = '<?php'
            . PHP_EOL . '$_SERVER[\'DOCUMENT_ROOT\'] = ' . var_export($this->tempRoot, true) . ';'
            . PHP_EOL . '$_SERVER[\'SERVER_SOFTWARE\'] = \'nginx/1.26\';'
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

        $this->assertFileExists($this->tempRoot . DIRECTORY_SEPARATOR . 'index.php');
        $this->assertFileExists($this->tempRoot . DIRECTORY_SEPARATOR . '.htaccess');
        $this->assertFileExists($this->tempRoot . DIRECTORY_SEPARATOR . 'web.config');
        $this->assertFileExists($this->tempRoot . DIRECTORY_SEPARATOR . 'nginx.txt');

        $nginx = file_get_contents($this->tempRoot . DIRECTORY_SEPARATOR . 'nginx.txt');
        $this->assertStringContainsString(
            'try_files /public$uri /index.php?$query_string;',
            $nginx
        );
        $this->assertStringNotContainsString($this->tempRoot, $nginx);

        $apache = file_get_contents($this->tempRoot . DIRECTORY_SEPARATOR . '.htaccess');
        $this->assertStringContainsString('RewriteRule ^(.+)$ public/$1', $apache);

        $iis = file_get_contents($this->tempRoot . DIRECTORY_SEPARATOR . 'web.config');
        $this->assertNotFalse(simplexml_load_string($iis));
        $this->assertStringContainsString('url="public/{R:1}"', $iis);
        $this->assertStringContainsString('url="index.php"', $iis);
        $this->assertStringNotContainsString($this->tempRoot, $iis);
    }
}
