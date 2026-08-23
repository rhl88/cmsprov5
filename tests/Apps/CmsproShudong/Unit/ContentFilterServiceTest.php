<?php

namespace Tests\Apps\CmsproShudong\Unit;

use App\Apps\CmsproShudong\Services\ContentFilterService;
use Tests\Apps\CmsproShudong\TestCase;

/**
 * 初爱树洞-敏感词过滤服务单元测试
 * 验证敏感词替换为星号、大小写不敏感、无敏感词原样返回、敏感词检测
 */
class ContentFilterServiceTest extends TestCase
{
    private ContentFilterService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(ContentFilterService::class);
        // 设置测试敏感词
        config(['apps.cmspro.shudong.banned_words' => "垃圾\n广告\nbad"]);
    }

    public function test_filter_replaces_banned_words_with_asterisks(): void
    {
        $result = $this->service->filter('这是垃圾内容');
        $this->assertEquals('这是**内容', $result);
    }

    public function test_filter_returns_original_when_no_banned_words(): void
    {
        $result = $this->service->filter('这是正常内容');
        $this->assertEquals('这是正常内容', $result);
    }

    public function test_filter_is_case_insensitive(): void
    {
        $result = $this->service->filter('This is BAD word');
        $this->assertEquals('This is *** word', $result);
    }

    public function test_has_banned_word(): void
    {
        $this->assertTrue($this->service->hasBanned('这是垃圾'));
        $this->assertFalse($this->service->hasBanned('这是正常内容'));
    }
}
