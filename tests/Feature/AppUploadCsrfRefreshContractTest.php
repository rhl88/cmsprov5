<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * 应用上传分片链路 CSRF 自愈契约测试
 *
 * 后台与前台共用会话，前台登录/登出/切换会轮换会话 CSRF Token，
 * 页面渲染时固化的旧 Token 提交分片接口即 419「页面已过期」（常见问题第 22 章）。
 * PreventRequestForgery 的校验链在测试环境被 runningUnitTests() 放行，
 * phpunit 无法复现 419，故按第 22 章的契约测试模式断言页面源码结构：
 * 提交前经会话恢复接口（GET /api/admin/csrf-token）刷新 Token + 419 无感重放。
 */
class AppUploadCsrfRefreshContractTest extends TestCase
{
    protected string $script;

    protected function setUp(): void
    {
        parent::setUp();

        $script = file_get_contents(resource_path('views/admin/app/index.blade.php'));
        $this->assertIsString($script);
        $this->script = $script;
    }

    public function test_上传页接入会话恢复接口前置刷新令牌(): void
    {
        // 可更新 Token 变量 + 会话恢复接口（框架为 Token 轮换场景预留的现成接口）
        $this->assertStringContainsString("var CSRF_TOKEN_API = '/api/admin/csrf-token';", $this->script);
        $this->assertStringContainsString("var uploadCsrfToken = '{{ csrf_token() }}';", $this->script);
        $this->assertStringContainsString('function refreshUploadToken()', $this->script);
        // 刷新成功后同步更新 $.ajaxSetup 全局头，一次刷新本页所有后续写请求受益
        $this->assertStringContainsString("\$.ajaxSetup({ headers: { 'X-CSRF-TOKEN': uploadCsrfToken } });", $this->script);
        // 取新 Token 失败静默降级，不新增失败分支
        $this->assertStringContainsString('error: function () { /* 静默降级：沿用旧 Token，由写请求自身暴露错误 */ }', $this->script);
        // 上传主流程入口前置刷新
        $this->assertStringContainsString('await refreshUploadToken();', $this->script);
    }

    public function test_分片链路令牌全部走可更新变量(): void
    {
        // 原生 XHR 分片请求头（不经 $.ajaxSetup，必须显式携带）
        $this->assertStringContainsString("xhr.setRequestHeader('X-CSRF-TOKEN', uploadCsrfToken);", $this->script);
        // 分片、回退通道的 FormData Token 与 init/complete 的对象字面量 Token
        // 全部使用可更新变量，不允许残留页面固化的 '{{ csrf_token() }}'（固化即会 419）
        $this->assertStringContainsString("formData.append('_token', uploadCsrfToken);", $this->script);
        $this->assertSame(2, substr_count($this->script, "formData.append('_token', uploadCsrfToken);"), '分片/回退通道的 FormData Token 消费点应有 2 处');
        $this->assertSame(2, substr_count($this->script, '_token: uploadCsrfToken,'), 'init/complete 的表单 Token 消费点应有 2 处');
        $this->assertStringNotContainsString("formData.append('_token', '{{ csrf_token() }}')", $this->script);
        $this->assertStringNotContainsString("_token: '{{ csrf_token() }}'", $this->script);
    }

    public function test_分片请求遇419静默刷新重放一次(): void
    {
        $this->assertStringContainsString('function attemptAppChunkRequest(url, formData, onProgress, item, retried, resolve, reject)', $this->script);
        $this->assertStringContainsString('} else if (xhr.status === 419 && !retried) {', $this->script);
        $this->assertStringContainsString('refreshUploadToken().then(function () {', $this->script);
        $this->assertStringContainsString('attemptAppChunkRequest(url, formData, onProgress, item, 1, resolve, reject);', $this->script);
    }
}
