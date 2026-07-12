<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>代理设置</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<style>
    .settings-section { margin-bottom: 20px; }
    .settings-section .section-title { font-size: 16px; font-weight: 600; padding: 10px 0; border-bottom: 2px solid #1e9fff; margin-bottom: 15px; }
    .settings-item { margin-bottom: 15px; }
    .settings-item .item-label { display: inline-block; width: 180px; text-align: right; padding-right: 10px; color: #333; font-weight: 500; }
    .settings-item .item-tips { color: #999; font-size: 12px; margin-top: 4px; padding-left: 190px; }
    .settings-item .layui-input { width: 400px; }
    .settings-item .layui-form-switch { margin-top: 6px; }
    .btn-area { padding: 20px 0 20px 190px; }

    .tab-nav { display: flex; gap: 0; border-bottom: 1px solid #e6e6e6; margin-bottom: 20px; }
    .tab-nav-item { padding: 10px 25px; cursor: pointer; font-size: 14px; color: #666; border-bottom: 2px solid transparent; margin-bottom: -1px; transition: all 0.2s; }
    .tab-nav-item:hover { color: #1e9fff; }
    .tab-nav-item.active { color: #1e9fff; border-bottom-color: #1e9fff; font-weight: 600; }
    .tab-panel { display: none; }
    .tab-panel.active { display: block; }

    .api-fieldset { border: 1px solid #e6e6e6; border-radius: 4px; padding: 15px 20px; margin-bottom: 20px; }
    .api-fieldset legend { font-weight: 600; color: #1e9fff; padding: 0 10px; }
    .api-fieldset p { margin: 8px 0; color: #666; line-height: 1.8; }
    .api-fieldset code { background: #f5f5f5; padding: 2px 6px; border-radius: 3px; color: #c7254e; font-size: 13px; }
    .api-code { background: #1e1e1e; color: #d4d4d4; padding: 15px; border-radius: 4px; overflow-x: auto; font-size: 13px; line-height: 1.6; margin: 10px 0; white-space: pre; font-family: 'Consolas', 'Courier New', monospace; }
    .api-table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 13px; }
    .api-table th { background: #f5f5f5; padding: 8px 12px; text-align: left; font-weight: 600; border: 1px solid #e6e6e6; }
    .api-table td { padding: 8px 12px; border: 1px solid #e6e6e6; }

    .test-layout { display: flex; gap: 20px; }
    .test-config { flex: 0 0 380px; }
    .test-chat { flex: 1; min-width: 0; }
    .test-card { border: 1px solid #e6e6e6; border-radius: 6px; padding: 18px; background: #fafbfc; }
    .test-card-title { font-size: 14px; font-weight: 600; color: #333; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 1px solid #e6e6e6; }
    .test-field { margin-bottom: 14px; }
    .test-field label { display: block; font-size: 13px; color: #555; margin-bottom: 5px; font-weight: 500; }
    .test-field .layui-input { width: 100%; border-radius: 4px; border-color: #d9d9d9; }
    .test-field .layui-input:focus { border-color: #1e9fff; }
    .test-tips { font-size: 12px; color: #aaa; margin-top: 4px; }
    .chat-container { border: 1px solid #e8e8e8; border-radius: 6px; background: #fff; display: flex; flex-direction: column; height: 576px; }
    .chat-messages { flex: 1; overflow-y: auto; padding: 15px; }
    .chat-empty { color: #bbb; text-align: center; margin-top: 170px; font-size: 14px; }
    .chat-msg { margin-bottom: 12px; animation: fadeIn 0.3s; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(5px); } to { opacity: 1; transform: translateY(0); } }
    .chat-user-role { font-weight: 600; color: #333; font-size: 13px; margin-bottom: 4px; }
    .chat-user-bubble { background: #f5f5f5; padding: 8px 12px; border-radius: 4px; display: inline-block; max-width: 85%; word-break: break-word; font-size: 13px; }
    .chat-assistant-role { font-weight: 600; color: #1e9fff; font-size: 13px; margin-bottom: 4px; }
    .chat-assistant-bubble { background: linear-gradient(135deg, #e8f4ff 0%, #f0f7ff 100%); padding: 8px 12px; border-radius: 4px; display: inline-block; max-width: 85%; word-break: break-word; font-size: 13px; border-left: 3px solid #1e9fff; }
    .chat-thinking-wrap { margin: 0 0 6px 0; padding: 6px 8px; background: #f7f9fc; border-left: 2px solid #c5cdd9; border-radius: 3px; font-size: 12px; color: #8a94a6; font-style: italic; white-space: pre-wrap; word-break: break-word; max-height: 180px; overflow-y: auto; line-height: 1.5; }
    .chat-thinking-label { display: inline-block; font-style: normal; font-weight: 600; color: #9aa3b2; font-size: 11px; margin-right: 4px; letter-spacing: 0.5px; }
    .chat-assistant-bubble .md-content h1,
    .chat-assistant-bubble .md-content h2,
    .chat-assistant-bubble .md-content h3,
    .chat-assistant-bubble .md-content h4 { margin: 8px 0 4px; font-weight: 600; color: #333; }
    .chat-assistant-bubble .md-content p { margin: 4px 0; line-height: 1.6; }
    .chat-assistant-bubble .md-content ul,
    .chat-assistant-bubble .md-content ol { margin: 4px 0; padding-left: 20px; }
    .chat-assistant-bubble .md-content li { margin: 2px 0; }
    .chat-assistant-bubble .md-content pre { background: #1e1e1e; color: #d4d4d4; padding: 10px 12px; border-radius: 4px; overflow-x: auto; margin: 6px 0; font-size: 12px; line-height: 1.5; }
    .chat-assistant-bubble .md-content code { font-family: Consolas, 'Courier New', monospace; }
    .chat-assistant-bubble .md-content p > code,
    .chat-assistant-bubble .md-content li > code { background: #f0f0f0; padding: 1px 4px; border-radius: 3px; font-size: 12px; color: #d63384; }
    .chat-assistant-bubble .md-content pre code { background: none; padding: 0; color: inherit; font-size: 12px; }
    .chat-assistant-bubble .md-content table { border-collapse: collapse; margin: 6px 0; width: 100%; font-size: 12px; }
    .chat-assistant-bubble .md-content th,
    .chat-assistant-bubble .md-content td { border: 1px solid #ddd; padding: 4px 8px; text-align: left; }
    .chat-assistant-bubble .md-content th { background: #f5f5f5; font-weight: 600; }
    .chat-assistant-bubble .md-content blockquote { margin: 6px 0; padding: 4px 12px; border-left: 3px solid #1e9fff; color: #666; background: #f8f9fa; }
    .chat-assistant-bubble .md-content hr { border: none; border-top: 1px solid #e0e0e0; margin: 10px 0; }
    .quick-phrases { padding: 8px 15px 0; display: flex; flex-wrap: wrap; gap: 8px; }
    .quick-phrase-tag { display: inline-block; padding: 3px 12px; background: #f0f7ff; border: 1px solid #d6e8ff; border-radius: 14px; color: #1e9fff; font-size: 12px; cursor: pointer; transition: all 0.2s; white-space: nowrap; user-select: none; }
    .quick-phrase-tag:hover { background: #e6f3ff; border-color: #1e9fff; }
    .chat-input-area { padding: 12px 15px; border-top: 1px solid #e8e8e8; background: #fafbfc; border-radius: 0 0 6px 6px; }
    .chat-input-row { display: flex; gap: 10px; align-items: flex-end; }
    .chat-textarea { flex: 1; border-radius: 4px; border-color: #d9d9d9; font-size: 13px; }
    .chat-textarea:focus { border-color: #1e9fff; }
    .chat-actions { display: flex; gap: 8px; }
    .stream-indicator { display: inline-block; width: 6px; height: 6px; background: #1e9fff; border-radius: 50%; margin-right: 6px; animation: pulse 1s infinite; vertical-align: middle; }
    @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.3; } }
    .error-text { color: #ff4d4f; }
</style>
<body>
<div class="pear-container" style="padding: 15px;">
    <div class="layui-card">
        <div class="layui-card-body" style="padding: 20px;">

            <!-- Tab 导航 -->
            <div class="tab-nav">
                <div class="tab-nav-item active" data-tab="basic">基础设置</div>
                <div class="tab-nav-item" data-tab="api">API 使用</div>
                <div class="tab-nav-item" data-tab="test">接口测试</div>
            </div>

            <!-- 基础设置面板 -->
            <div class="tab-panel active" id="panel-basic">
                <form class="layui-form" lay-filter="settingsForm">
                    <div class="settings-section">
                        <div class="settings-item">
                            <label class="item-label">代理API密钥</label>
                            <input type="text" name="api_key" class="layui-input" style="display:inline-block;" placeholder="留空则不验证">
                            <div class="item-tips">用于验证代理请求的密钥，留空则不进行验证</div>
                        </div>

                        <div class="settings-item">
                            <label class="item-label">全局超时时间</label>
                            <input type="number" name="global_timeout" class="layui-input" style="display:inline-block;" min="1" max="600" placeholder="默认60" value="60">
                            <div class="item-tips">单位：秒，请求超时时间</div>
                        </div>

                        <div class="settings-item">
                            <label class="item-label">最大降级渠道数</label>
                            <input type="number" name="max_fallback_channels" class="layui-input" style="display:inline-block;" min="1" max="10" placeholder="默认3" value="3">
                            <div class="item-tips">请求失败时最多尝试降级的渠道数量</div>
                        </div>

                        <div class="settings-item">
                            <label class="item-label">日志保留天数</label>
                            <input type="number" name="log_retention_days" class="layui-input" style="display:inline-block;" min="1" max="365" placeholder="默认30" value="30">
                            <div class="item-tips">超过保留天数的日志将自动清理</div>
                        </div>

                        <div class="settings-item">
                            <label class="item-label">启用统计记录</label>
                            <input type="checkbox" name="enable_stats" lay-skin="switch" lay-text="启用|关闭" lay-filter="enable_stats">
                            <div class="item-tips">开启后将记录请求统计数据</div>
                        </div>

                        <div class="settings-item">
                            <label class="item-label">SSL证书校验</label>
                            <input type="checkbox" name="verify_ssl" lay-skin="switch" lay-text="开启|关闭" lay-filter="verify_ssl">
                            <div class="item-tips">生产环境必须开启；本地开发遇到 cURL error 60（自签名证书）可临时关闭</div>
                        </div>
                    </div>

                    <div class="settings-section" style="margin-top:25px;">
                        <div class="section-title" style="font-size:15px;">用户端密钥管理</div>

                        <div class="settings-item">
                            <label class="item-label">允许用户自助申请密钥</label>
                            <input type="checkbox" name="user_key_enabled" lay-skin="switch" lay-text="开启|关闭" lay-filter="user_key_enabled">
                            <div class="item-tips">开启后，用户端（用户中心）可自助申请和管理 API 密钥</div>
                        </div>

                        <div class="settings-item">
                            <label class="item-label">用户最大密钥数</label>
                            <input type="number" name="user_key_max_count" class="layui-input" style="display:inline-block;" min="1" max="100" placeholder="默认5" value="5">
                            <div class="item-tips">单个用户最多可创建的密钥数量</div>
                        </div>
                    </div>

                    <div class="btn-area">
                        <button class="layui-btn" lay-submit lay-filter="saveSettings"><i class="layui-icon layui-icon-ok"></i> 保存设置</button>
                    </div>
                </form>
            </div>

            <!-- API 使用面板 -->
            <div class="tab-panel" id="panel-api">
                <div class="api-guide">
                    <fieldset class="api-fieldset">
                        <legend>基础调用</legend>
                        <p>将以下地址中的域名替换为你的实际域名：</p>
                        <pre class="api-code">base_url: {{ request()->getScheme() }}://{{ request()->getHost() }}/api/v1
api_key: （代理设置中配置的系统密钥）</pre>
                        <p>Python 示例（使用 OpenAI SDK）：</p>
                        <pre class="api-code">from openai import OpenAI

client = OpenAI(
    api_key="你的系统API密钥",
    base_url="{{ request()->getScheme() }}://{{ request()->getHost() }}/api/v1"
)

response = client.chat.completions.create(
    model="text-v1",
    messages=[{"role": "user", "content": "你好"}]
)
print(response.choices[0].message.content)</pre>
                    </fieldset>

                    <fieldset class="api-fieldset">
                        <legend>模型分类别名</legend>
                        <p>调用时使用分类别名作为 model 参数，系统自动路由到优先级最高的可用渠道：</p>
                        <table class="api-table">
                            <tr><th>别名</th><th>类型</th><th>说明</th></tr>
                            <tr><td>text-v1</td><td>文本对话</td><td>通用文本生成、对话</td></tr>
                            <tr><td>vision-v1</td><td>视觉理解</td><td>图文理解、图像分析</td></tr>
                            <tr><td>video-v1</td><td>视频生成</td><td>文生视频、图生视频</td></tr>
                            <tr><td>audio-v1</td><td>语音服务</td><td>语音合成、语音识别</td></tr>
                            <tr><td>multimodal-v1</td><td>多模态</td><td>同时处理文本、图像等多种输入</td></tr>
                        </table>
                        <p style="margin-top:10px;color:#999;">别名可在「模型分类」页面自定义</p>
                    </fieldset>

                    <fieldset class="api-fieldset">
                        <legend>流式调用</legend>
                        <p>在请求中添加 <code>"stream": true</code> 即可启用流式输出：</p>
                        <pre class="api-code">response = client.chat.completions.create(
    model="text-v1",
    messages=[{"role": "user", "content": "写一首诗"}],
    stream=True
)

for chunk in response:
    print(chunk.choices[0].delta.content or "", end="")</pre>
                    </fieldset>

                    <fieldset class="api-fieldset">
                        <legend>cURL 示例</legend>
                        <pre class="api-code">curl {{ request()->getScheme() }}://{{ request()->getHost() }}/api/v1/chat/completions \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer 你的系统API密钥" \
  -d '{
    "model": "text-v1",
    "messages": [{"role": "user", "content": "你好"}],
    "stream": false
  }'</pre>
                    </fieldset>

                    <fieldset class="api-fieldset">
                        <legend>降级机制</legend>
                        <p>当主渠道额度用尽或故障时，系统自动按优先级切换到备用渠道：</p>
                        <ol style="margin-left:20px;line-height:2">
                            <li>收到请求，按分类别名查找映射</li>
                            <li>按优先级从高到低遍历渠道</li>
                            <li>检查配额 → 配额够则发起请求</li>
                            <li>请求成功 → 返回结果</li>
                            <li>请求失败或配额不足 → 记录日志，尝试下一个渠道</li>
                            <li>所有渠道失败 → 返回 503 错误</li>
                        </ol>
                    </fieldset>

                    <fieldset class="api-fieldset">
                        <legend>多协议支持</legend>
                        <p>除 OpenAI 格式外，系统同时原生支持 Gemini 和 Anthropic 协议格式的入站请求：</p>
                        <table class="api-table">
                            <tr><th>协议</th><th>端点</th><th>鉴权 Header</th></tr>
                            <tr><td>OpenAI Chat</td><td><code>POST /api/v1/chat/completions</code></td><td><code>Authorization: Bearer KEY</code></td></tr>
                            <tr><td>Gemini</td><td><code>POST /api/gemini/v1beta/models/{model}:generateContent</code></td><td><code>Authorization: Bearer KEY</code></td></tr>
                            <tr><td>Anthropic</td><td><code>POST /api/anthropic/v1/messages</code></td><td><code>x-api-key: KEY</code> 或 <code>Authorization: Bearer KEY</code></td></tr>
                        </table>
                        <p style="margin-top:8px;color:#666;">所有协议共用同一套 API Key 和配额体系，支持流式输出。</p>
                    </fieldset>
                </div>
            </div>

            <!-- 接口测试面板 -->
            <div class="tab-panel" id="panel-test">
                <div class="test-layout">
                    <!-- 左侧：接口配置 -->
                    <div class="test-config">
                        <div class="test-card">
                            <div class="test-card-title">接口配置</div>
                            <form class="layui-form" lay-filter="testForm">
                                <div class="test-field">
                                    <label>协议类型</label>
                                    <select name="test_protocol" lay-filter="testProtocol">
                                        <option value="openai">OpenAI Chat</option>
                                        <option value="gemini">Gemini</option>
                                        <option value="anthropic">Anthropic</option>
                                    </select>
                                    <div class="test-tips">选择请求的协议格式</div>
                                </div>
                                <div class="test-field">
                                    <label>接口地址</label>
                                    <input type="text" name="test_base_url" class="layui-input" placeholder="https://api.example.com/v1" value="{{ request()->getScheme() }}://{{ request()->getHost() }}/api/v1">
                                    <div class="test-tips">上游 API 基础地址，或本地代理地址 /api/v1（由后端 PHP 代理请求，不受浏览器 CORS 限制）</div>
                                </div>
                                <div class="test-field">
                                    <label>API 密钥</label>
                                    <input type="text" name="test_api_key" class="layui-input" placeholder="输入 API 密钥">
                                    <div class="test-tips">用于验证请求的密钥</div>
                                </div>
                                <div class="test-field">
                                    <button type="button" class="layui-btn layui-btn-sm layui-btn-normal" id="test-connection-btn">
                                        <i class="layui-icon layui-icon-template-1"></i> 测试连接获取模型
                                    </button>
                                    <div class="test-tips">点击向上游请求模型列表并选择</div>
                                </div>
                                <div class="test-field">
                                    <label>模型 ID</label>
                                    <input type="text" name="test_model" class="layui-input" placeholder="text-v1" value="text-v1">
                                    <div class="test-tips">模型 ID 或分类别名</div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- 右侧：对话测试 -->
                    <div class="test-chat">
                        <div class="chat-container">
                            <div class="chat-messages" id="chat-box">
                                <div class="chat-empty">请输入消息开始测试</div>
                            </div>
                            <div class="quick-phrases">
                                <span class="quick-phrase-tag" data-text="你是什么模型，什么版本？">询问模型</span>
                                <span class="quick-phrase-tag" data-text="请用三点总结一下人工智能的发展趋势">总结趋势</span>
                                <span class="quick-phrase-tag" data-text="请写一首关于春天的古诗">写首古诗</span>
                                <span class="quick-phrase-tag" data-text="用通俗易懂的语言解释一下什么是机器学习">解释概念</span>
                                <span class="quick-phrase-tag" data-text="请把'Hello, how are you?'翻译成中文">英译中</span>
                                <span class="quick-phrase-tag" data-text="给我讲一个简短的笑话">讲个笑话</span>
                            </div>
                            <div class="chat-input-area">
                                <div class="chat-input-row">
                                    <textarea id="chat-message" class="layui-textarea chat-textarea" placeholder="输入测试消息..." rows="2"></textarea>
                                    <div class="chat-actions">
                                        <button id="send-chat" class="layui-btn"><i class="layui-icon layui-icon-send"></i> 发送</button>
                                        <button id="clear-chat" class="layui-btn layui-btn-primary">清空</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script src="{{ asset('CmsProUi/component/marked/marked.min.js') }}"></script>
<script>
layui.use(['form', 'jquery', 'layer'], function() {
    var form = layui.form;
    var $ = layui.jquery;
    var layer = layui.layer;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    // Tab 切换
    $('.tab-nav-item').on('click', function() {
        var tab = $(this).data('tab');
        $('.tab-nav-item').removeClass('active');
        $(this).addClass('active');
        $('.tab-panel').removeClass('active');
        $('#panel-' + tab).addClass('active');
    });

    // 加载当前配置
    function loadSettings() {
        $.ajax({
            url: '/admin/cmspro/aiproxy/api/settings',
            type: 'GET',
            dataType: 'json',
            success: function(res) {
                if (res.code === 0 && res.data) {
                    var d = res.data;
                    if (d.api_key !== undefined && d.api_key) {
                        $('input[name="api_key"]').val(d.api_key);
                    } else if (d.api_key_masked !== undefined) {
                        $('input[name="api_key"]').attr('placeholder', d.api_key_masked || '留空则不验证');
                    }
                    if (d.global_timeout !== undefined) {
                        $('input[name="global_timeout"]').val(d.global_timeout);
                    }
                    if (d.max_fallback_channels !== undefined) {
                        $('input[name="max_fallback_channels"]').val(d.max_fallback_channels);
                    }
                    if (d.log_retention_days !== undefined) {
                        $('input[name="log_retention_days"]').val(d.log_retention_days);
                    }
                    if (d.api_key !== undefined) {
                        if (d.api_key) {
                            $('input[name="test_api_key"]').val(d.api_key);
                        } else if (d.api_key_masked !== undefined) {
                            $('input[name="test_api_key"]').attr('placeholder', d.api_key_masked || '输入 API 密钥');
                        }
                    }
                    if (d.enable_stats !== undefined) {
                        $('input[name="enable_stats"]').prop('checked', d.enable_stats == '1' || d.enable_stats === true);
                    }
                    if (d.verify_ssl !== undefined) {
                        $('input[name="verify_ssl"]').prop('checked', d.verify_ssl == '1' || d.verify_ssl === true || d.verify_ssl === '');
                    }
                    if (d.user_key_enabled !== undefined) {
                        $('input[name="user_key_enabled"]').prop('checked', d.user_key_enabled == '1' || d.user_key_enabled === true);
                    }
                    if (d.user_key_max_count !== undefined) {
                        $('input[name="user_key_max_count"]').val(d.user_key_max_count);
                    }
                    form.render();
                }
            }
        });
    }

    loadSettings();

    // 保存设置
    form.on('submit(saveSettings)', function(data) {
        var field = data.field;
        if (!field.enable_stats) field.enable_stats = '0';
        else field.enable_stats = '1';
        if (!field.verify_ssl) field.verify_ssl = '0';
        else field.verify_ssl = '1';
        if (!field.user_key_enabled) field.user_key_enabled = '0';
        else field.user_key_enabled = '1';
        if (!field.user_key_max_count) field.user_key_max_count = '5';
        if (!field.api_key) delete field.api_key;

        var loading = layer.load();
        $.ajax({
            url: '/admin/cmspro/aiproxy/api/settings',
            type: 'PUT',
            dataType: 'json',
            contentType: 'application/json',
            data: JSON.stringify(field),
            success: function(res) {
                layer.close(loading);
                if (res.code === 0) {
                    layer.msg('保存成功', { icon: 1, time: 1500 });
                    loadSettings();
                } else {
                    layer.msg(res.message || '保存失败', { icon: 2, time: 1500 });
                }
            },
            error: function() {
                layer.close(loading);
                layer.msg('请求失败', { icon: 2, time: 1500 });
            }
        });
        return false;
    });

    // 接口测试对话
    var chatMessages = [];

    function appendChat(role, content) {
        var box = $('#chat-box');
        if (box.find('.chat-empty').length) box.empty();
        var div = $('<div class="chat-msg"></div>');
        if (role === 'user') {
            div.html('<div class="chat-user-role">用户</div><div class="chat-user-bubble">' + $('<div>').text(content).html() + '</div>');
        } else {
            var html = typeof marked !== 'undefined' ? marked.parse(content) : $('<div>').text(content).html();
            div.html('<div class="chat-assistant-role">助手</div><div class="chat-assistant-bubble"><div class="md-content">' + html + '</div></div>');
        }
        box.append(div);
        box.scrollTop(box[0].scrollHeight);
    }

    function appendStreamChat() {
        var box = $('#chat-box');
        if (box.find('.chat-empty').length) box.empty();
        var div = $('<div class="chat-msg"><div class="chat-assistant-role">助手</div><div class="chat-assistant-bubble"><div class="chat-thinking-wrap" style="display:none;"><span class="chat-thinking-label">思考中</span><span class="thinking-text"></span></div><div class="md-content"><span class="stream-text"></span></div></div></div>');
        box.append(div);
        box.scrollTop(box[0].scrollHeight);
        return { thinking: div.find('.thinking-text'), thinkingWrap: div.find('.chat-thinking-wrap'), content: div.find('.stream-text'), mdContent: div.find('.md-content') };
    }

    // 测试连接获取模型列表
    $('#test-connection-btn').on('click', function() {
        var baseUrl = $('input[name="test_base_url"]').val().replace(/\/+$/, '');
        var apiKey = $('input[name="test_api_key"]').val();
        var protocol = $('select[name="test_protocol"]').val();

        if (!baseUrl) {
            layer.msg('请先填写接口地址', { icon: 2, time: 1500 });
            return;
        }

        var loadIdx = layer.load(1, { content: '正在连接上游获取模型...', shade: [0.3, '#000'] });
        $.ajax({
            url: '/admin/cmspro/aiproxy/api/settings/test-connection',
            type: 'POST',
            dataType: 'json',
            contentType: 'application/json',
            data: JSON.stringify({
                protocol: protocol,
                base_url: baseUrl,
                api_key: apiKey,
            }),
            success: function(res) {
                layer.close(loadIdx);
                if (res.code === 0 && res.data && res.data.models && res.data.models.length) {
                    openModelPicker(res.data.models, res.data.count);
                } else {
                    layer.msg(res.message || '未能获取到模型列表', { icon: 2, time: 3000 });
                }
            },
            error: function() {
                layer.close(loadIdx);
                layer.msg('请求失败', { icon: 2, time: 1500 });
            }
        });
    });

    // 弹出模型选择层
    function openModelPicker(models, count) {
        var rows = models.map(function(m) {
            return '<tr>'
                + '<td style="word-break:break-all;">' + escapeHtml(m.id) + '</td>'
                + '<td>' + escapeHtml(m.name) + '</td>'
                + '<td>' + escapeHtml(m.type || '') + '</td>'
                + '<td><button type="button" class="layui-btn layui-btn-xs layui-btn-normal btn-pick-model" data-id="' + escapeHtml(m.id) + '">选择</button></td>'
                + '</tr>';
        }).join('');

        var html = '<div style="padding:15px;">'
            + '<div style="margin-bottom:10px;color:#666;">共 ' + count + ' 个模型，点击「选择」填充到模型 ID</div>'
            + '<div style="max-height:380px;overflow:auto;">'
            + '<table class="layui-table" style="margin:0;">'
            + '<colgroup><col width="35%"><col width="30%"><col width="20%"><col></colgroup>'
            + '<thead><tr><th>模型 ID</th><th>名称</th><th>类型</th><th>操作</th></tr></thead>'
            + '<tbody>' + rows + '</tbody>'
            + '</table></div></div>';

        layer.open({
            type: 1,
            title: '选择模型',
            area: ['600px', '500px'],
            shade: 0.3,
            content: html,
            success: function(layero) {
                layero.find('.btn-pick-model').on('click', function() {
                    var modelId = $(this).data('id');
                    $('input[name="test_model"]').val(modelId);
                    layer.closeAll();
                    layer.msg('已选择模型：' + modelId, { icon: 1, time: 1500 });
                });
            }
        });
    }

    function escapeHtml(text) {
        return String(text == null ? '' : text).replace(/[&<>"']/g, function(s) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[s];
        });
    }

    $('#send-chat').on('click', function() {
        var baseUrl = $('input[name="test_base_url"]').val().replace(/\/+$/, '');
        var apiKey = $('input[name="test_api_key"]').val();
        var model = $('input[name="test_model"]').val();
        var message = $('#chat-message').val().trim();
        var protocol = $('select[name="test_protocol"]').val();

        if (!baseUrl || !model || !message) {
            layer.msg('请填写完整的接口地址、模型 ID 和消息内容', { icon: 2, time: 1500 });
            return;
        }

        appendChat('user', message);
        chatMessages.push({ role: 'user', content: message });
        $('#chat-message').val('');

        var loading = layer.load();
        var streamEls = appendStreamChat('assistant');

        // 通过后端 PHP 代理请求上游接口，避免浏览器直接请求上游时因 CORS / Mixed Content 被拦截
        fetch('/admin/cmspro/aiproxy/api/settings/test-chat', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                protocol: protocol,
                base_url: baseUrl,
                api_key: apiKey,
                model: model,
                messages: chatMessages,
            })
        }).then(function(response) {
            layer.close(loading);
            if (!response.ok) {
                throw new Error('HTTP ' + response.status);
            }
            var reader = response.body.getReader();
            var decoder = new TextDecoder();
            var fullContent = '';
            var fullThinking = '';
            var buffer = '';
            var currentEvent = null;

            // 按协议从 SSE 数据块中提取增量文本
            function extractDeltaText(json) {
                switch (protocol) {
                    case 'gemini':
                        // 跳过 thought===true 的 part（思考内容），避免思考被当作正式回复
                        if (json.candidates && json.candidates[0] && json.candidates[0].content && json.candidates[0].content.parts) {
                            var text = '';
                            json.candidates[0].content.parts.forEach(function(p) {
                                if (p && p.text && p.thought !== true) text += p.text;
                            });
                            return text;
                        }
                        return '';
                    case 'anthropic':
                        if (currentEvent === 'content_block_delta' && json.delta && json.delta.text) {
                            return json.delta.text;
                        }
                        return '';
                    default: // openai
                        var delta = json.choices && json.choices[0] && json.choices[0].delta;
                        return (delta && delta.content) || '';
                }
            }

            // 从 SSE 数据块中提取思考过程增量文本（响应慢时作为进度反馈）
            function extractDeltaThinking(json) {
                switch (protocol) {
                    case 'gemini':
                        if (json.candidates && json.candidates[0] && json.candidates[0].content && json.candidates[0].content.parts) {
                            var thinking = '';
                            json.candidates[0].content.parts.forEach(function(p) {
                                if (p && p.text && p.thought === true) thinking += p.text;
                            });
                            return thinking;
                        }
                        return '';
                    case 'anthropic':
                        if (currentEvent === 'content_block_delta' && json.delta && json.delta.type === 'thinking_delta' && json.delta.thinking) {
                            return json.delta.thinking;
                        }
                        return '';
                    default: // openai
                        var delta = json.choices && json.choices[0] && json.choices[0].delta;
                        if (!delta) return '';
                        return delta.reasoning_content || delta.reasoning || '';
                }
            }

            function readStream() {
                return reader.read().then(function(result) {
                    if (result.done) {
                        if (fullContent) {
                            chatMessages.push({ role: 'assistant', content: fullContent });
                            if (typeof marked !== 'undefined') {
                                streamEls.mdContent.html(marked.parse(fullContent));
                            }
                        }
                        return;
                    }
                    buffer += decoder.decode(result.value, { stream: true });
                    var lines = buffer.split('\n');
                    buffer = lines.pop(); // 最后一行可能不完整，保留到下次处理
                    for (var i = 0; i < lines.length; i++) {
                        var line = lines[i].trim();
                        if (!line) {
                            currentEvent = null;
                            continue;
                        }
                        if (line.startsWith('event: ')) {
                            currentEvent = line.slice(7);
                            continue;
                        }
                        if (!line.startsWith('data: ')) continue;
                        var data = line.slice(6);
                        if (data === '[DONE]') {
                            if (fullContent) {
                                chatMessages.push({ role: 'assistant', content: fullContent });
                                if (typeof marked !== 'undefined') {
                                    streamEls.mdContent.html(marked.parse(fullContent));
                                }
                            }
                            return;
                        }
                        try {
                            var json = JSON.parse(data);
                            if (json.error) {
                                streamEls.content.html('<span class="error-text">上游错误：' + (json.error.message || JSON.stringify(json.error)) + '</span>');
                                return;
                            }
                            var thinking = extractDeltaThinking(json);
                            if (thinking) {
                                fullThinking += thinking;
                                streamEls.thinkingWrap.show();
                                streamEls.thinking.text(fullThinking);
                                streamEls.thinkingWrap.scrollTop(streamEls.thinkingWrap[0].scrollHeight);
                                $('#chat-box').scrollTop($('#chat-box')[0].scrollHeight);
                            }
                            var text = extractDeltaText(json);
                            if (text) {
                                fullContent += text;
                                streamEls.content.text(fullContent);
                                $('#chat-box').scrollTop($('#chat-box')[0].scrollHeight);
                            }
                        } catch (e) {
                            // 忽略单行解析错误，继续处理后续数据
                        }
                    }
                    return readStream();
                });
            }
            return readStream();
        }).catch(function(err) {
            layer.close(loading);
            streamEls.content.html('<span class="error-text">请求失败：' + err.message + '</span>');
        });
    });

    // 快捷测试语
    $('.quick-phrase-tag').on('click', function() {
        $('#chat-message').val($(this).data('text')).focus();
    });

    $('#clear-chat').on('click', function() {
        chatMessages = [];
        $('#chat-box').html('<div class="chat-empty">请输入消息开始测试</div>');
    });
});
</script>
</body>
</html>
