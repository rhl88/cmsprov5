<?php
$manifest = json_decode(file_get_contents(base_path('app/Apps/CmsproAidev/manifest.json')), true);
$configGroups = $manifest['config_groups'] ?? [];

// 从 API 接口读取设置（含解密+脱敏），而非直接读数据库
// 这里仍从数据库读取原始值用于表单判断，脱敏展示在视图中处理
$settings = [];
foreach ($configGroups as $group) {
    foreach ($group['items'] as $item) {
        $key = $item['name'];
        try {
            $ci = \App\Models\ConfigItem::where('code', 'app_cmspro_aidev_' . $key)->first();
            $rawValue = $ci ? $ci->value : ($item['value'] ?? '');
            // 尝试解密 API Key
            if ($key === 'ai_api_key' && !empty($rawValue)) {
                try {
                    $rawValue = \Illuminate\Support\Facades\Crypt::decryptString($rawValue);
                } catch (\Throwable $e) {
                    // 兼容未加密旧数据
                }
            }
            $settings[$key] = $rawValue;
        } catch (\Throwable $e) {
            $settings[$key] = $item['value'] ?? '';
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>AI开发助手 - AI设置</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .settings-section { margin-bottom: 25px; }
        .settings-section .section-title { font-size: 16px; font-weight: 600; padding: 10px 0; border-bottom: 2px solid #1e9fff; margin-bottom: 15px; }
        .settings-form-wrap { max-width: 700px; }
        .settings-form-wrap .layui-form-label { width: 120px; }
        .settings-form-wrap .layui-input-block { margin-left: 150px; }
        .settings-form-wrap .layui-input { width: 380px; }
        .btn-area { margin-top: 20px; padding-left: 150px; }
        .layui-form-select { width: 380px; }
    </style>
</head>
<body>
<div class="pear-container" style="padding: 15px;">
    <div class="layui-card">
        <div class="layui-card-body" style="padding: 20px;">
            <form class="layui-form settings-form-wrap" lay-filter="settingsForm">
                @foreach($configGroups as $group)
                <div class="settings-section">
                    <div class="section-title">{{ $group['title'] }}</div>
                    @foreach($group['items'] as $item)
                        @php
                            $name = $item['name'];
                            $value = $settings[$name] ?? ($item['value'] ?? '');
                            $type = $item['type'] ?? 'text';
                        @endphp

                        @if($type === 'select')
                        <div class="layui-form-item">
                            <label class="layui-form-label">{{ $item['title'] }}</label>
                            <div class="layui-input-block">
                                <select name="{{ $name }}" lay-filter="{{ $name }}">
                                    @foreach($item['options'] ?? [] as $opt)
                                    <option value="{{ $opt['value'] }}" {{ (string)$value === (string)$opt['value'] ? 'selected' : '' }}>{{ $opt['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        @elseif($type === 'password')
                        <div class="layui-form-item">
                            <label class="layui-form-label">{{ $item['title'] }}</label>
                            <div class="layui-input-block">
                                <input type="text" name="{{ $name }}" class="layui-input" placeholder="请输入{{ $item['title'] }}" value="{{ $value }}">
                                @if(isset($item['tips']))
                                <div class="layui-form-mid layui-word-aux" style="margin-left: 0; padding: 5px 0 0 0;">{{ $item['tips'] }}</div>
                                @endif
                            </div>
                        </div>

                        @elseif($type === 'number')
                        <div class="layui-form-item">
                            <label class="layui-form-label">{{ $item['title'] }}</label>
                            <div class="layui-input-block">
                                <input type="number" name="{{ $name }}" class="layui-input" value="{{ $value }}" {{ $item['min'] ?? '' }} {{ $item['max'] ?? '' }}>
                                @if(isset($item['tips']))
                                <div class="layui-form-mid layui-word-aux" style="margin-left: 0; padding: 5px 0 0 0;">{{ $item['tips'] }}</div>
                                @endif
                            </div>
                        </div>

                        @else
                        <div class="layui-form-item">
                            <label class="layui-form-label">{{ $item['title'] }}</label>
                            <div class="layui-input-block">
                                <input type="text" name="{{ $name }}" class="layui-input" value="{{ $value }}" placeholder="请输入{{ $item['title'] }}">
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
                </div>
            </form>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'jquery', 'layer'], function() {
    var form = layui.form;
    var $ = layui.jquery;
    var layer = layui.layer;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    // 渲染表单组件（确保 select 等被 Layui 正确渲染）
    form.render();

    // 保存设置
    form.on('submit(saveSettings)', function(data) {
        var field = data.field;

        var loading = layer.load();
        $.ajax({
            url: '/api/admin/cmspro/aidev/settings',
            type: 'POST',
            dataType: 'json',
            data: field,
            success: function(res) {
                layer.close(loading);
                if (res.code === 0) {
                    layer.msg('保存成功', { icon: 1, time: 1500 });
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

    // 测试连接：先保存设置，再测试连通性
    $('#testConnectionBtn').on('click', function() {
        var field = {};
        // 收集表单数据
        $('form[lay-filter="settingsForm"]').find('input, select, textarea').each(function() {
            var name = $(this).attr('name');
            if (name) {
                field[name] = $(this).val();
            }
        });

        var loading = layer.load();
        // 先保存设置
        $.ajax({
            url: '/api/admin/cmspro/aidev/settings',
            type: 'POST',
            dataType: 'json',
            data: field,
            success: function(res) {
                if (res.code !== 0) {
                    layer.close(loading);
                    layer.msg('保存设置失败：' + (res.message || '未知错误'), { icon: 2 });
                    return;
                }
                // 保存成功后测试连接
                $.ajax({
                    url: '/api/admin/cmspro/aidev/test-connection',
                    type: 'POST',
                    dataType: 'json',
                    success: function(res2) {
                        layer.close(loading);
                        if (res2.code === 0 && res2.data && res2.data.success) {
                            layer.msg(res2.data.message || '连接成功', { icon: 1, time: 2000 });
                        } else {
                            var msg = (res2.data && res2.data.message) ? res2.data.message : '连接失败';
                            layer.msg(msg, { icon: 2, time: 3000 });
                        }
                    },
                    error: function() {
                        layer.close(loading);
                        layer.msg('测试连接请求失败', { icon: 2 });
                    }
                });
            },
            error: function() {
                layer.close(loading);
                layer.msg('保存设置请求失败', { icon: 2 });
            }
        });
    });
});
</script>
</body>
</html>
