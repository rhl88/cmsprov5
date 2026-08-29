<?php

namespace Tests\Unit\CmsproForum;

/**
 * 论坛前端 UI 样式资源完整性测试
 *
 * 说明：早期"增强样式" forum-enhance.css 已在 UI 1:1 还原中合并进
 * forum.css（shell 布局）与 forum-legacy.css（home 布局）后删除，
 * 本测试改为守护当前双样式体系：
 * - UI-R-01: forum.css 存在且覆盖设计令牌与关键组件
 * - UI-R-02: forum-legacy.css 存在且覆盖 legacy 组件
 * - UI-R-03: 布局视图按需引用对应样式并带版本号
 * - UI-R-04: 样式无括号失配
 * - UI-R-05: TOC 组件样式与初始化逻辑存在
 */
class ForumUiRenderTest extends ForumTestCase
{
    private string $shellCssPath;

    private string $legacyCssPath;

    private string $jsPath;

    protected function setUp(): void
    {
        parent::setUp();

        $appPath = base_path('app/Apps/CmsproForum');
        $this->shellCssPath = $appPath . '/Assets/css/forum.css';
        $this->legacyCssPath = $appPath . '/Assets/css/forum-legacy.css';
        $this->jsPath = $appPath . '/Assets/js/forum.js';
    }

    // UI-R-01: forum.css（shell 布局）存在且覆盖设计令牌与关键组件
    public function test_shell_css_exists_and_covers_key_components(): void
    {
        $this->assertFileExists($this->shellCssPath);

        $css = file_get_contents($this->shellCssPath);

        // 设计令牌
        $this->assertStringContainsString('--brand-500', $css);
        $this->assertStringContainsString('--neutral-0', $css);
        $this->assertStringContainsString('--radius-md', $css);
        $this->assertStringContainsString('--shadow-overlay', $css);

        // 关键组件覆盖
        $this->assertStringContainsString('.forum-modal', $css);
        $this->assertStringContainsString('.forum-markdown-body', $css);
        $this->assertStringContainsString('.forum-empty', $css);
        $this->assertStringContainsString('.forum-btn-primary', $css);

        // 响应式与无障碍
        $this->assertStringContainsString('prefers-reduced-motion', $css);
        $this->assertStringContainsString(':focus-visible', $css);
    }

    // UI-R-02: forum-legacy.css（home 布局）存在且覆盖 legacy 组件
    public function test_legacy_css_exists_and_covers_key_components(): void
    {
        $this->assertFileExists($this->legacyCssPath);

        $css = file_get_contents($this->legacyCssPath);

        $this->assertStringContainsString('.forum-topic-item', $css);
        $this->assertStringContainsString('.forum-form-input', $css);
        $this->assertStringContainsString('.forum-action-btn', $css);
    }

    // UI-R-03: 布局视图按需引用对应样式并带版本号
    public function test_layouts_reference_their_stylesheets_with_version(): void
    {
        $shell = file_get_contents(base_path('app/Apps/CmsproForum/Views/layouts/shell.blade.php'));
        $this->assertStringContainsString('css/forum.css', $shell);
        $this->assertStringContainsString("forum_asset_version('css/forum.css')", $shell);

        $home = file_get_contents(base_path('app/Apps/CmsproForum/Views/layouts/home.blade.php'));
        $this->assertStringContainsString('css/forum-legacy.css', $home);
        $this->assertStringContainsString("forum_asset_version('css/forum-legacy.css')", $home);
    }

    // UI-R-05: TOC 组件样式与初始化逻辑存在
    public function test_toc_styles_and_init_exist(): void
    {
        $this->assertFileExists($this->legacyCssPath);
        $css = file_get_contents($this->legacyCssPath);
        $this->assertStringContainsString('.forum-toc-list', $css);

        $this->assertFileExists($this->jsPath);
        $js = file_get_contents($this->jsPath);
        $this->assertStringContainsString('initToc', $js);
    }

    // UI-R-04: 双样式文件花括号均配对
    public function test_stylesheets_braces_balanced(): void
    {
        foreach ([$this->shellCssPath, $this->legacyCssPath] as $path) {
            $css = file_get_contents($path);
            $openCount = substr_count($css, '{');
            $closeCount = substr_count($css, '}');
            $this->assertEquals($closeCount, $openCount, basename($path) . ' 花括号必须配对');
        }
    }
}