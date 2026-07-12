<?php
$manifest = json_decode(file_get_contents(base_path('app/Apps/CmsproDeepseek2api/manifest.json')), true);
$configGroups = $manifest['config_groups'] ?? [];
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>DeepSeek2API - 配置管理</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .settings-section { margin-bottom: 25px; }
        .settings-section .section-title { font-size: 16px; font-weight: 600; padding: 10px 0; border-bottom: 2px solid #1e9fff; margin-bottom: 15px; }
        .settings-form-wrap { max-width: 700px; }
        .settings-form-wrap .layui-form-label { width: 140px; }
        .settings-form-wrap .layui-input-block { margin-left: 170px; }
        .settings-form-wrap .layui-input { width: 380px; }
        .api-display { display: flex; align-items: center; gap: 10px; }
        .api-display .key-text { font-family: Consolas, Monaco, monospace; font-size: 14px; color: #333; background: #f5f5f5; padding: 6px 12px; border-radius: 4px; border: 1px solid #e8e8e8; flex: 1; max-width: 380px; word-break: break-all; }
        .btn-area { margin-top: 20px; padding-left: 170px; }
        .layui-form-select { width: 380px; }
        .layui-textarea { width: 380px; }
        .token-card { background: #f7f9fc; padding: 15px; border-radius: 6px; border-left: 4px solid #1e9fff; max-width: 530px; }
        .token-card .row { margin-bottom: 8px; font-size: 14px; }
        .token-card .label { display: inline-block; width: 110px; color: #888; }
    </style>
</head>
<body>
<div class="pear-container" style="padding: 15px;">
    <div class="layui-card">
        <div class="layui-card-body" style="padding: 20px;">
            <!-- API 地址 -->
            <div class="settings-section">
                <div class="section-title">API 地址</div>
                <div class="layui-form-item">
                    <label class="layui-form-label">Base URL</label>
                    <div class="layui-input-block">
                        <div class="api-display">
                            <span class="key-text" id="apiBaseUrl">{{ url('/api/deepseek/v1') }}</span>
                            <span class="layui-btn layui-btn-sm layui-btn-primary" onclick="deepseekSettings.copyBaseUrl()"><i class="fa fa-copy"></i> 复制</span>
                        </div>
                        <div class="layui-form-mid layui-word-aux" style="margin-left: 0; padding: 5px 0 0 0;">兼容 OpenAI 格式，支持 /chat/completions 和 /models 接口</div>
                    </div>
                </div>
            </div>

            <!-- 当前 Token 状态 -->
            <div class="settings-section">
                <div class="section-title">当前 Token 状态</div>
                <div class="token-card" id="tokenCard">
                    <div class="row"><span class="label">账号：</span><span id="tokenAccount">-</span></div>
                    <div class="row"><span class="label">过期时间：</span><span id="tokenExpires">-</span></div>
                    <div class="row"><span class="label">最后使用：</span><span id="tokenLastUsed">-</span></div>
                    <div class="row"><span class="label">状态：</span><span id="tokenValid">-</span></div>
                </div>
            </div>

            <!-- 对接配置 -->
            <form class="layui-form settings-form-wrap" lay-filter="settingsForm">
                @foreach($configGroups as $group)
                <div class="settings-section">
                    <div class="section-title">{{ $group['title'] }}</div>
                    @foreach($group['items'] as $item)
                        @php
                            $name = $item['name'];
                            $type = $item['type'] ?? 'text';
                        @endphp

                        @if($type === 'select')
                        <div class="layui-form-item">
                            <label class="layui-form-label">{{ $item['title'] }}</label>
                            <div class="layui-input-block">
                                <select name="{{ $name }}" lay-filter="{{ $name }}">
                                    @foreach($item['options'] ?? [] as $opt)
                                    <option value="{{ $opt['value'] }}">{{ $opt['label'] }}</option>
                                    @endforeach
                                </select>
                                @if(isset($item['tips']))
                                <div class="layui-form-mid layui-word-aux" style="margin-left: 0; padding: 5px 0 0 0;">{{ $item['tips'] }}</div>
                                @endif
                            </div>
                        </div>

                        @elseif($type === 'password')
                        <div class="layui-form-item">
                            <label class="layui-form-label">{{ $item['title'] }}</label>
                            <div class="layui-input-block">
                                <input type="text" name="{{ $name }}" class="layui-input" placeholder="{{ $item['tips'] ?? '' }}" value="" autocomplete="off">
                                @if(isset($item['tips']))
                                <div class="layui-form-mid layui-word-aux" style="margin-left: 0; padding: 5px 0 0 0;">{{ $item['tips'] }}</div>
                                @endif
                            </div>
                        </div>

                        @elseif($type === 'textarea')
                        <div class="layui-form-item">
                            <label class="layui-form-label">{{ $item['title'] }}</label>
                            <div class="layui-input-block">
                                <textarea name="{{ $name }}" class="layui-textarea" style="height:160px;" placeholder="{{ $item['tips'] ?? '' }}"></textarea>
                                @if(isset($item['tips']))
                                <div class="layui-form-mid layui-word-aux" style="margin-left: 0; padding: 5px 0 0 0;">{{ $item['tips'] }}</div>
                                @endif
                            </div>
                        </div>

                        @elseif($type === 'number')
                        <div class="layui-form-item">
                            <label class="layui-form-label">{{ $item['title'] }}</label>
                            <div class="layui-input-block">
                                <input type="number" name="{{ $name }}" class="layui-input" value="{{ $item['value'] ?? '' }}">
                                @if(isset($item['tips']))
                                <div class="layui-form-mid layui-word-aux" style="margin-left: 0; padding: 5px 0 0 0;">{{ $item['tips'] }}</div>
                                @endif
                            </div>
                        </div>

                        @else
                        <div class="layui-form-item">
                            <label class="layui-form-label">{{ $item['title'] }}</label>
                            <div class="layui-input-block">
                                <input type="text" name="{{ $name }}" class="layui-input" value="{{ $item['value'] ?? '' }}">
                                @if(isset($item['tips']))
                                <div class="layui-form-mid layui-word-aux" style="margin-left: 0; padding: 5px 0 0 0;">{{ $item['tips'] }}</div>
                                @endif
                            </div>
                        </div>
                        @endif
                    @endforeach
                </div>
                @endforeach

                <div class="btn-area">
                    <button class="layui-btn" lay-submit lay-filter="saveSettings"><i class="layui-icon layui-icon-ok"></i> 保存设置</button>
                    <button class="layui-btn layui-btn-normal" type="button" id="testConnectionBtn"><i class="fa fa-plug"></i> 测试连接</button>
                    <button class="layui-btn layui-btn-warm" type="button" id="refreshTokenBtn"><i class="fa fa-refresh"></i> 强制刷新 Token</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'jquery', 'layer'], function() {
    var form = layui.form,
        $ = layui.jquery,
        layer = layui.layer;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    form.render();

    window.deepseekSettings = {
        copyBaseUrl: function() {
            var url = $('#apiBaseUrl').text();
            var input = document.createElement('input');
            input.value = url;
            document.body.appendChild(input);
            input.select();
            try {
                document.execCommand('copy');
                layer.msg('已复制', { icon: 1 });
            } catch (e) {
                layer.msg('复制失败', { icon: 2 });
            }
            document.body.removeChild(input);
        }
    };

    // 加载已保存的配置
    function loadSettings() {
        $.get('/admin/cmspro/deepseek2api/api/settings', function(res) {
            if (res.code !== 0) {
                layer.msg(res.message || '加载配置失败', { icon: 2 });
                return;
            }
            var data = res.data || {};
            // 普通输入框回显
            ['username', 'password', 'captcha_code', 'api_key', 'timeout', 'token_expire_buffer', 'python_path'].forEach(function(key) {
                var input = $('input[name="' + key + '"]');
                if (input.length && data[key] !== undefined && data[key] !== null && data[key] !== '') {
                    input.val(data[key]);
                }
            });
            // select 下拉回显
            ['verify_ssl'].forEach(function(key) {
                var sel = $('select[name="' + key + '"]');
                if (sel.length && data[key] !== undefined && data[key] !== null) {
                    sel.val(String(data[key]));
                }
            });

            var tokenStatus = data.token_status;
            if (tokenStatus) {
                $('#tokenAccount').text(tokenStatus.account || '-');
                $('#tokenExpires').text(tokenStatus.expires_at || '-');
                $('#tokenLastUsed').text(tokenStatus.last_used_at || '-');
                if (tokenStatus.is_valid) {
                    $('#tokenValid').html('<span class="layui-badge layui-bg-green">有效</span>');
                } else {
                    $('#tokenValid').html('<span class="layui-badge layui-bg-red">已失效</span>');
                }
            } else {
                $('#tokenValid').html('<span class="layui-badge layui-bg-gray">未配置</span>');
            }
            form.render();
        });
    }

    // 保存配置
    form.on('submit(saveSettings)', function(data) {
        // 密码与 API Key 为空则不提交，避免覆盖现有值
        var submitData = $.extend({}, data.field);
        if (!submitData.password) delete submitData.password;
        if (!submitData.api_key) delete submitData.api_key;

        $.post('/admin/cmspro/deepseek2api/api/settings', submitData, function(res) {
            if (res.code === 0) {
                layer.msg('保存成功', { icon: 1 });
                loadSettings();
            } else {
                layer.msg(res.message || '保存失败', { icon: 2 });
            }
        }).fail(function() {
            layer.msg('请求失败', { icon: 2 });
        });
        return false;
    });

    // 测试连接
    $('#testConnectionBtn').click(function() {
        var btn = $(this);
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> 测试中...');
        $.post('/admin/cmspro/deepseek2api/api/test-connection', function(res) {
            btn.prop('disabled', false).html('<i class="fa fa-plug"></i> 测试连接');
            if (res.code === 0 && res.data.success) {
                layer.msg('连接成功，可用模型 ' + res.data.models_count + ' 个，耗时 ' + res.data.duration_ms + 'ms', { icon: 1, time: 4000 });
                loadSettings();
            } else {
                layer.msg(res.message || '连接失败', { icon: 2 });
            }
        }).fail(function() {
            btn.prop('disabled', false).html('<i class="fa fa-plug"></i> 测试连接');
            layer.msg('请求失败', { icon: 2 });
        });
    });

    // 强制刷新 Token
    $('#refreshTokenBtn').click(function() {
        var btn = $(this);
        layer.confirm('确定强制刷新 Token？将清除现有 Token 并重新登录。', function(index) {
            btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> 刷新中...');
            layer.close(index);
            $.post('/admin/cmspro/deepseek2api/api/refresh-token', function(res) {
                btn.prop('disabled', false).html('<i class="fa fa-refresh"></i> 强制刷新 Token');
                if (res.code === 0) {
                    layer.msg('Token 已刷新', { icon: 1 });
                    loadSettings();
                } else {
                    layer.msg(res.message || '刷新失败', { icon: 2 });
                }
            }).fail(function() {
                btn.prop('disabled', false).html('<i class="fa fa-refresh"></i> 强制刷新 Token');
                layer.msg('请求失败', { icon: 2 });
            });
        });
    });

    loadSettings();
});
</script>
</body>
</html>
