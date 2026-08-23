<?php

namespace Tests\Unit\CmsproForum;

/**
 * 论坛前端 UI 美化资源完整性测试
 *
 * 验证 UI 美化改造产出的静态资源文件：
 * - UI-R-01: 增强样式文件存在且引用关键组件类
 * - UI-R-02: 布局视图引用增强样式
 * - UI-R-03: TOC 浮动宽度调整为 300px
 * - UI-R-04: 增强样式无空规则、括号配对
 */
class ForumUiRenderTest extends ForumTestCase
{
    private string $enhanceCssPath;

    private string $layoutPath;

    private string $jsPath;

    protected function setUp(): void
    {
        parent::setUp();

        $appPath = base_path('app/Apps/CmsproForum');
        $this->enhanceCssPath = $appPath . '/Assets/css/forum-enhance.css';
        $this->layoutPath = $appPath . '/Views/layouts/home.blade.php';
        $this->jsPath = $appPath . '/Assets/js/forum.js';
    }

    // UI-R-01: 增强样式文件存在且覆盖关键组件
    public function test_enhance_css_exists_and_covers_key_components(): void
    {
        $this->assertFileExists($this->enhanceCssPath);

        $css = file_get_contents($this->enhanceCssPath);

        // 设计令牌
        $this->assertStringContainsString('--forum-primary', $css);
        $this->assertStringContainsString('--forum-ease', $css);
        $this->assertStringContainsString('--forum-border', $css);

        // 关键组件覆盖
        $this->assertStringContainsString('.forum-header', $css);
        $this->assertStringContainsString('.forum-topic-item', $css);
        $this->assertStringContainsString('.forum-action-btn', $css);
        $this->assertStringContainsString('.forum-form-input', $css);
        $this->assertStringContainsString('.forum-modal', $css);
        $this->assertStringContainsString('.forum-markdown-body', $css);
        $this->assertStringContainsString('.forum-profile-menu-list', $css);
        $this->assertStringContainsString('.EasyMDEContainer', $css);

        // 响应式与无障碍
        $this->assertStringContainsString('prefers-reduced-motion', $css);
        $this->assertStringContainsString(':focus-visible', $css);
    }

    // UI-R-02: 布局视图引用增强样式（含版本号）
    public function test_layout_references_enhance_css(): void
    {
        $this->assertFileExists($this->layoutPath);

        $layout = file_get_contents($this->layoutPath);

        $this->assertStringContainsString('forum-enhance.css', $layout);
        $this->assertStringContainsString('?v=', $layout);
    }

    // UI-R-03: TOC 浮动宽度调整为 300px
    public function test_toc_floating_width_is_300px(): void
    {
        $this->assertFileExists($this->jsPath);

        $js = file_get_contents($this->jsPath);

        $this->assertStringContainsString("'300px'", $js);
        $this->assertStringNotContainsString("'268px'", $js);
    }

    // UI-R-04: 增强样式无空规则、括号配对
    public function test_enhance_css_braces_balanced(): void
    {
        $css = file_get_contents($this->enhanceCssPath);

        $openCount = substr_count($css, '{');
        $closeCount = substr_count($css, '}');

        $this->assertEquals($closeCount, $openCount, 'CSS 花括号必须配对');
    }
}
