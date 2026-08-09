<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Freebuff 代理配置管理</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        html, body { height: 100%; margin: 0; padding: 0; overflow: hidden; }
        *, *::before, *::after { box-sizing: border-box; }
        .layui-form { height: 100%; }
        .layui-input-block { margin-left: 290px; }
        .layui-form > .layui-row { height: calc(100vh - 52px); overflow-y: auto; padding: 15px; margin: 0; }
        .bottom { height: 52px; background: #fff; border-top: 1px solid #e6e6e6; text-align: right; }
        .bottom .button-container { display: inline-block; line-height: 52px; padding-right: 15px; }
        .bottom .button-container button { margin-left: 10px; }
        .layui-form-label { white-space: nowrap; }
        .page-title { font-size: 16px; font-weight: 600; margin-bottom: 15px; color: #333; padding-bottom: 10px; border-bottom: 1px solid #f0f0f0; }
        .page-title i { margin-right: 8px; color: #1e9fff; }
        .config-card { margin-bottom: 15px; }
        .config-card .layui-card-header { font-weight: 600; background: #fafafa; }
        .hint-text { color: #999; font-size: 12px; margin-top: 5px; line-height: 1.4; }
        .code-text { font-family: Consolas, monospace; color: #1e9fff; font-size: 12px; margin-left: 8px; background: #f0f8ff; padding: 1px 6px; border-radius: 2px; }
    </style>
</head>
<body>
<form class="layui-form" lay-filter="settingForm">
    <div class="layui-row">
        <div class="layui-col-md12">
            <div class="page-title"><i class="fa fa-cog"></i> 配置管理</div>

            <div class="layui-card config-card">
                <div class="layui-card-header"><i class="fa fa-sliders"></i> 配置项</div>
                <div class="layui-card-body">
                    @foreach($settings as $setting)
                    @php
                        $isEncrypted = !empty($setting['encrypted']);
                        $isBool = !$isEncrypted && \Illuminate\Support\Str::endsWith($setting['code'], ['_enabled', '_active', '_status']);
                        $value = $setting['value'] ?? '';
                    @endphp
                    <div class="layui-form-item">
                        <label class="layui-form-label">{{ $setting['description'] ?? $setting['code'] }}</label>
                        <div class="layui-input-block">
                            @if($isEncrypted)
                            <input type="text" name="{{ $setting['code'] }}" data-code="{{ $setting['code'] }}" value="{{ $setting['value'] ?? '' }}" placeholder="请输入{{ $setting['description'] ?? $setting['code'] }}" autocomplete="off" class="layui-input">
                            @elseif($isBool)
                            <input type="checkbox" name="{{ $setting['code'] }}" data-code="{{ $setting['code'] }}" value="1" lay-skin="switch" lay-text="开启|关闭" lay-filter="boolSwitch" {{ ($value === '1' || $value === 1 || $value === true) ? 'checked' : '' }}>
                            @else
                            <input type="text" name="{{ $setting['code'] }}" data-code="{{ $setting['code'] }}" value="{{ $setting['value'] ?? '' }}" placeholder="请输入{{ $setting['description'] ?? $setting['code'] }}" autocomplete="off" class="layui-input">
                            @endif
                            <div class="hint-text">配置键：<span class="code-text">{{ $setting['code'] }}</span></div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            <div class="layui-card config-card">
                <div class="layui-card-header"><i class="fa fa-info-circle"></i> 代理端点信息</div>
                <div class="layui-card-body">
                    <div class="layui-form-item">
                        <label class="layui-form-label">路由前缀</label>
                        <div class="layui-input-block">
                            <input type="text" class="layui-input" value="{{ $proxyPrefix ?? 'v1' }}" readonly style="background:#f2f2f2;">
                            <div class="hint-text">Chat Completions: /api/freebuff/{{ $proxyPrefix ?? 'v1' }}/chat/completions &nbsp;&nbsp; Models: /api/freebuff/{{ $proxyPrefix ?? 'v1' }}/models</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    {{-- 固定底部按钮栏 --}}
    <div class="bottom">
        <div class="button-container">
            <button type="submit" class="layui-btn layui-btn-normal layui-btn-sm" lay-submit lay-filter="save">
                <i class="layui-icon layui-icon-ok"></i> 保存配置
            </button>
        </div>
    </div>
</form>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'layer', 'jquery'], function () {
    var form = layui.form, layer = layui.layer, $ = layui.jquery;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: {
            401: function () {
                layer.msg('登录已过期，请重新登录', { icon: 2, time: 1500 }, function () {
                    window.location.href = '/admin/login?redirect=' + encodeURIComponent(window.location.pathname + window.location.search);
                });
            }
        }
    });

    form.render();

    form.on('submit(save)', function (data) {
        var settings = [];
        $('[data-code]').each(function () {
            var el = $(this);
            var code = el.attr('data-code');
            var type = el.attr('type');
            var value;
            if (type === 'checkbox') {
                value = el.is(':checked') ? '1' : '0';
            } else {
                value = el.val();
            }
            settings.push({ code: code, value: value });
        });

        var loadIndex = layer.load(1, { shade: [0.1, '#000'] });
        $.ajax({
            url: '/admin/cmspro/freebuffproxy/setting',
            type: 'POST',
            dataType: 'json',
            contentType: 'application/json',
            data: JSON.stringify({ settings: settings }),
            success: function (res) {
                layer.close(loadIndex);
                if (res.code === 0) {
                    layer.msg('配置已保存', { icon: 1, time: 1500 });
                } else {
                    layer.msg(res.message || '保存失败', { icon: 2, time: 1500 });
                }
            },
            error: function () {
                layer.close(loadIndex);
                layer.msg('请求失败', { icon: 2, time: 1500 });
            }
        });
        return false;
    });
});
</script>
</body>
</html>
