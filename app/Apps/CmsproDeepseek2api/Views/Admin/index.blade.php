<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>DeepSeek2API 概览</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .stat-card { display: flex; align-items: center; padding: 18px 20px; border-radius: 6px; background: #fff; box-shadow: 0 1px 4px rgba(0,0,0,0.06); }
        .stat-card .icon-box { width: 56px; height: 56px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 22px; margin-right: 16px; }
        .stat-card .stat-label { color: #888; font-size: 13px; }
        .stat-card .stat-value { font-size: 22px; font-weight: 600; color: #333; margin-top: 4px; }
        .token-info { line-height: 2; font-size: 14px; }
        .token-info .label { display: inline-block; width: 100px; color: #888; }
        pre { background: #f5f7fa; padding: 12px; border-radius: 4px; font-size: 13px; overflow-x: auto; }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">
            <i class="fa fa-exchange"></i> DeepSeek2API 概览
        </div>
        <div class="layui-card-body">
            <div class="layui-row layui-col-space15">
                <div class="layui-col-md3">
                    <div class="stat-card">
                        <div class="icon-box layui-bg-blue"><i class="fa fa-link"></i></div>
                        <div>
                            <div class="stat-label">连接状态</div>
                            <div class="stat-value" id="statusText" style="color:#999;">检测中</div>
                        </div>
                    </div>
                </div>
                <div class="layui-col-md3">
                    <div class="stat-card">
                        <div class="icon-box layui-bg-green"><i class="fa fa-cubes"></i></div>
                        <div>
                            <div class="stat-label">可用模型</div>
                            <div class="stat-value" id="modelsCount">--</div>
                        </div>
                    </div>
                </div>
                <div class="layui-col-md3">
                    <div class="stat-card">
                        <div class="icon-box layui-bg-orange"><i class="fa fa-bar-chart"></i></div>
                        <div>
                            <div class="stat-label">今日调用</div>
                            <div class="stat-value" id="todayCalls">--</div>
                        </div>
                    </div>
                </div>
                <div class="layui-col-md3">
                    <div class="stat-card">
                        <div class="icon-box layui-bg-red"><i class="fa fa-key"></i></div>
                        <div>
                            <div class="stat-label">Token 状态</div>
                            <div class="stat-value" id="tokenStatus" style="font-size:16px;">--</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="layui-row layui-col-space15" style="margin-top:10px;">
                <div class="layui-col-md6">
                    <div class="layui-card">
                        <div class="layui-card-header">Token 信息</div>
                        <div class="layui-card-body token-info">
                            <div><span class="label">账号：</span><span id="tokenAccount">-</span></div>
                            <div><span class="label">过期时间：</span><span id="tokenExpires">-</span></div>
                            <div><span class="label">最后使用：</span><span id="tokenLastUsed">-</span></div>
                            <div style="margin-top:10px;">
                                <button class="layui-btn layui-btn-sm layui-btn-normal" id="refreshTokenBtn"><i class="fa fa-refresh"></i> 强制刷新 Token</button>
                                <button class="layui-btn layui-btn-sm" id="testBtn"><i class="fa fa-plug"></i> 测试连接</button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="layui-col-md6">
                    <div class="layui-card">
                        <div class="layui-card-header">API 地址</div>
                        <div class="layui-card-body">
                            <div class="layui-form-item">
                                <label class="layui-form-label">Base URL</label>
                                <div class="layui-input-block" style="display:flex;align-items:center;">
                                    <input type="text" class="layui-input" id="apiBaseUrl" value="{{ url('/api/deepseek/v1') }}" readonly style="flex:1;">
                                    <button class="layui-btn layui-btn-sm layui-btn-primary" type="button" onclick="deepseekOverview.copyBaseUrl()" style="margin-left:8px;"><i class="fa fa-copy"></i></button>
                                </div>
                            </div>
                            <div class="layui-form-mid layui-word-aux">兼容 OpenAI 格式，支持 /chat/completions 和 /models 接口</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="layui-card" style="margin-top:10px;">
                <div class="layui-card-header">使用说明</div>
                <div class="layui-card-body">
                    <div class="layui-tab layui-tab-brief">
                        <ul class="layui-tab-title">
                            <li class="layui-this">Python</li>
                            <li>curl</li>
                            <li>JavaScript</li>
                        </ul>
                        <div class="layui-tab-content">
                            <div class="layui-tab-item layui-show">
<pre><code>from openai import OpenAI

client = OpenAI(
    api_key="YOUR_API_KEY",
    base_url="{{ url('/api/deepseek/v1') }}"
)

response = client.chat.completions.create(
    model="deepseek-chat",
    messages=[{"role": "user", "content": "你好"}]
)
print(response.choices[0].message.content)</code></pre>
                            </div>
                            <div class="layui-tab-item">
<pre><code>curl -X POST {{ url('/api/deepseek/v1/chat/completions') }} \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_API_KEY" \
  -d '{
    "model": "deepseek-chat",
    "messages": [{"role": "user", "content": "你好"}]
  }'</code></pre>
                            </div>
                            <div class="layui-tab-item">
<pre><code>import OpenAI from 'openai';

const client = new OpenAI({
    apiKey: 'YOUR_API_KEY',
    baseURL: '{{ url('/api/deepseek/v1') }}'
});

const response = await client.chat.completions.create({
    model: 'deepseek-chat',
    messages: [{ role: 'user', content: '你好' }]
});
console.log(response.choices[0].message.content);</code></pre>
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
<script>
layui.use(['jquery', 'layer', 'table'], function() {
    var $ = layui.jquery,
        layer = layui.layer,
        table = layui.table;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    window.deepseekOverview = {
        copyBaseUrl: function() {
            var url = $('#apiBaseUrl').val();
            var input = document.createElement('input');
            input.value = url;
            document.body.appendChild(input);
            input.select();
            try {
                document.execCommand('copy');
                layer.msg('已复制：' + url, { icon: 1 });
            } catch (e) {
                layer.msg('复制失败', { icon: 2 });
            }
            document.body.removeChild(input);
        }
    };

    function loadOverview() {
        $.get('/admin/cmspro/deepseek2api/api/settings', function(res) {
            if (res.code !== 0) {
                return;
            }
            var data = res.data || {};
            var tokenStatus = data.token_status;
            if (tokenStatus) {
                $('#tokenAccount').text(tokenStatus.account || '-');
                $('#tokenExpires').text(tokenStatus.expires_at || '-');
                $('#tokenLastUsed').text(tokenStatus.last_used_at || '-');
                $('#tokenStatus').text(tokenStatus.is_valid ? '有效' : '已失效').css('color', tokenStatus.is_valid ? '#009688' : '#ff5722');
            } else {
                $('#tokenStatus').text('未配置').css('color', '#ff5722');
            }
            // 今日调用统计
            $('#todayCalls').text(data.today_calls || 0);
        });
    }

    function testConnection() {
        $('#statusText').text('检测中').css('color', '#999');
        $('#testBtn').prop('disabled', true).text('检测中...');
        $.post('/admin/cmspro/deepseek2api/api/test-connection', function(res) {
            $('#testBtn').prop('disabled', false).html('<i class="fa fa-plug"></i> 测试连接');
            if (res.code === 0 && res.data.success) {
                $('#statusText').text('已连接').css('color', '#009688');
                $('#modelsCount').text(res.data.models_count);
            } else {
                $('#statusText').text('未连接').css('color', '#ff5722');
                $('#modelsCount').text('0');
                layer.msg(res.message || '连接失败', { icon: 2 });
            }
        }).fail(function() {
            $('#testBtn').prop('disabled', false).html('<i class="fa fa-plug"></i> 测试连接');
            $('#statusText').text('未连接').css('color', '#ff5722');
        });
    }

    $('#testBtn').click(testConnection);
    $('#refreshTokenBtn').click(function() {
        var btn = $(this);
        layer.confirm('确定强制刷新 Token？将清除现有 Token 并重新登录。', function(index) {
            btn.prop('disabled', true).text('刷新中...');
            layer.close(index);
            $.post('/admin/cmspro/deepseek2api/api/refresh-token', function(res) {
                btn.prop('disabled', false).html('<i class="fa fa-refresh"></i> 强制刷新 Token');
                if (res.code === 0) {
                    layer.msg('Token 已刷新', { icon: 1 });
                    loadOverview();
                } else {
                    layer.msg(res.message || '刷新失败', { icon: 2 });
                }
            }).fail(function() {
                btn.prop('disabled', false).html('<i class="fa fa-refresh"></i> 强制刷新 Token');
                layer.msg('请求失败', { icon: 2 });
            });
        });
    });

    // 初始化
    loadOverview();
    testConnection();
});
</script>
</body>
</html>
