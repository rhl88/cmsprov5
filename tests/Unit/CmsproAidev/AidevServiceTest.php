<?php

namespace Tests\Unit\CmsproAidev;

use App\Apps\CmsproAidev\Services\AidevService;
use PHPUnit\Framework\TestCase;

class AidevServiceTest extends TestCase
{
    public function test_parse_generated_files_supports_standard_file_blocks(): void
    {
        $service = new AidevService();

        $content = <<<'TEXT'
`app/Apps/CmsproDemo/Controllers/Admin/DemoController.php`
```php
<?php

class DemoController {}
```
TEXT;

        $files = $service->parseGeneratedFiles($content);

        $this->assertCount(1, $files);
        $this->assertSame('app/Apps/CmsproDemo/Controllers/Admin/DemoController.php', $files[0]['path']);
        $this->assertStringContainsString('class DemoController', $files[0]['content']);
    }

    public function test_parse_generated_files_supports_relaxed_path_headers(): void
    {
        $service = new AidevService();

        $content = <<<'TEXT'
文件路径：app/Apps/CmsproDemo/Views/Admin/index.blade.php
```blade
<div>demo</div>
```
TEXT;

        $files = $service->parseGeneratedFiles($content);

        $this->assertCount(1, $files);
        $this->assertSame('app/Apps/CmsproDemo/Views/Admin/index.blade.php', $files[0]['path']);
        $this->assertSame('<div>demo</div>', $files[0]['content']);
    }

    public function test_normalize_generated_file_path_anchors_relative_paths_to_project_root(): void
    {
        $service = new AidevService();

        $projectRoot = 'E:/wwwroot/cmspro/code/app/Apps/CmsproDemo';
        $normalizedPath = $service->normalizeGeneratedFilePath(
            'Controllers/Admin/DemoController.php',
            $projectRoot
        );

        $this->assertSame(
            str_replace('/', DIRECTORY_SEPARATOR, 'E:/wwwroot/cmspro/code/app/Apps/CmsproDemo/Controllers/Admin/DemoController.php'),
            $normalizedPath
        );
    }

    public function test_system_prompt_requires_new_projects_to_output_initial_app_files(): void
    {
        $config = include $this->basePath() . '/app/Apps/CmsproAidev/Config/aidev.php';
        $prompt = $config['system_prompt'] ?? '';

        $this->assertStringContainsString('第一次回复时必须直接输出可写入的应用文件', $prompt);
        $this->assertStringContainsString('manifest.json', $prompt);
        $this->assertStringContainsString('ServiceProvider.php', $prompt);
    }

    public function test_index_view_uses_css_fallback_for_user_message_bubble(): void
    {
        $view = file_get_contents($this->basePath() . '/app/Apps/CmsproAidev/Views/Admin/index.blade.php');

        $this->assertNotFalse($view);
        $this->assertStringContainsString('background: var(--primary, #1890ff);', $view);
        $this->assertStringContainsString('background: var(--bg-gray, #f5f7fa);', $view);
    }

    private function basePath(): string
    {
        return dirname(__DIR__, 3);
    }
}
