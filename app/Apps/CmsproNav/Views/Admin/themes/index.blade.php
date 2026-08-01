<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>风格管理</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .theme-grid { display: flex; flex-wrap: wrap; gap: 16px; }
        .theme-card {
            width: 220px;
            border: 1px solid #e6e6e6;
            border-radius: 8px;
            overflow: hidden;
            background: #fff;
            cursor: pointer;
            transition: all .2s;
            position: relative;
        }
        .theme-card:hover { box-shadow: 0 4px 12px rgba(0,0,0,.12); transform: translateY(-2px); }
        .theme-card.active { border-color: #1e9fff; box-shadow: 0 0 0 2px rgba(30,159,255,.25); }
        .theme-preview { height: 90px; }
        .theme-preview .preview-header {
            height: 45px; display: flex; align-items: center; justify-content: center;
            font-size: 13px; color: #fff;
            background: linear-gradient(135deg, var(--pa) 0%, var(--pb) 100%);
        }
        .theme-preview .preview-body {
            height: 45px; background: var(--pg); display: flex; align-items: center; justify-content: center; gap: 6px;
        }
        .theme-preview .preview-card {
            width: 64px; height: 28px; border-radius: 4px; background: var(--pc);
            border: 1px solid var(--pb2); box-shadow: 0 1px 3px var(--ph);
        }
        .theme-preview .preview-card i { color: var(--pp); font-size: 12px; display: block; text-align: center; line-height: 28px; }
        .theme-info { padding: 12px; border-top: 1px solid #f2f2f2; }
        .theme-info .theme-name { font-size: 15px; font-weight: 600; color: #333; }
        .theme-info .theme-desc { font-size: 12px; color: #999; margin-top: 4px; }
        .theme-badge {
            position: absolute; top: 8px; right: 8px;
            background: #1e9fff; color: #fff; font-size: 12px;
            padding: 2px 8px; border-radius: 10px; z-index: 1;
        }
        .theme-actions { margin-top: 8px; display: flex; gap: 8px; }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">
            风格管理
            <button type="button" class="layui-btn layui-btn-normal layui-btn-sm" style="float:right;" onclick="openForm()">
                <i class="layui-icon layui-icon-add-1"></i> 新建风格
            </button>
        </div>
        <div class="layui-card-body">
            <div class="layui-word-aux" style="margin-bottom:16px;">
                选择前台展示风格。内置风格为系统提供（只读）；「新建风格」可基于某个内置风格创建自定义配色风格。
            </div>

            {{-- 内置风格 --}}
            <div class="theme-grid">
                @foreach ($builtinThemes as $theme)
                    @php
                        $vars = $theme['variables'];
                        $isActive = $currentTheme === $theme['key'];
                    @endphp
                    <div class="theme-card {{ $isActive ? 'active' : '' }}" data-key="{{ $theme['key'] }}"
                         style="--pa:{{ $vars['header_grad_a'] }};--pb:{{ $vars['header_grad_b'] }};--pg:{{ $vars['page_bg'] }};--pc:{{ $vars['card_bg'] }};--pb2:{{ $vars['border_color'] }};--pp:{{ $vars['primary'] }};--ph:{{ $vars['hover_shadow'] }};">
                        @if ($isActive)
                            <span class="theme-badge">当前使用中</span>
                        @endif
                        <div class="theme-preview">
                            <div class="preview-header">{{ $theme['name'] }}</div>
                            <div class="preview-body">
                                <div class="preview-card"><i class="fa fa-link"></i></div>
                                <div class="preview-card"><i class="fa fa-compass"></i></div>
                            </div>
                        </div>
                        <div class="theme-info">
                            <div class="theme-name">{{ $theme['name'] }}</div>
                            <div class="theme-desc">内置风格 · 系统提供</div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- 自定义风格 --}}
            @if (!empty($customThemes))
                <div style="margin:24px 0 12px;font-weight:600;color:#333;">自定义风格</div>
                <div class="theme-grid">
                    @foreach ($customThemes as $theme)
                        @php
                            // 自定义风格的 variables 可能只含部分键，基于基础风格合并出完整变量，避免预览取 undefined 键
                            $mergedVars = \App\Apps\CmsproNav\Services\ThemeService::mergeVariables($theme['base_theme'], $theme['variables'] ?? []);
                            $baseName = \App\Apps\CmsproNav\Services\ThemeService::BUILTIN_THEMES[$theme['base_theme']]['name'] ?? $theme['base_theme'];
                            $isActive = $currentTheme === $theme['key'];
                        @endphp
                        <div class="theme-card {{ $isActive ? 'active' : '' }}" data-key="{{ $theme['key'] }}"
                             style="--pa:{{ $mergedVars['header_grad_a'] }};--pb:{{ $mergedVars['header_grad_b'] }};--pg:{{ $mergedVars['page_bg'] }};--pc:{{ $mergedVars['card_bg'] }};--pb2:{{ $mergedVars['border_color'] }};--pp:{{ $mergedVars['primary'] }};--ph:{{ $mergedVars['hover_shadow'] }};">
                            @if ($isActive)
                                <span class="theme-badge">当前使用中</span>
                            @endif
                            <div class="theme-preview">
                                <div class="preview-header">{{ $theme['name'] }}</div>
                                <div class="preview-body">
                                    <div class="preview-card"><i class="fa fa-link"></i></div>
                                    <div class="preview-card"><i class="fa fa-compass"></i></div>
                                </div>
                            </div>
                            <div class="theme-info">
                                <div class="theme-name">{{ $theme['name'] }}</div>
                                <div class="theme-desc">基于「{{ $baseName }}」创建</div>
                                <div class="theme-actions">
                                    <button type="button" class="layui-btn layui-btn-primary layui-btn-xs" onclick="openForm({{ $theme['id'] }})">
                                        <i class="layui-icon layui-icon-edit"></i> 编辑
                                    </button>
                                    <button type="button" class="layui-btn layui-btn-danger layui-btn-xs delete-theme" data-id="{{ $theme['id'] }}" data-name="{{ $theme['name'] }}">
                                        <i class="layui-icon layui-icon-delete"></i> 删除
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['layer', 'jquery'], function () {
    var layer = layui.layer, $ = layui.jquery;
    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: {
            401: function () {
                layer.msg('登录已过期，请重新登录', { icon: 2, time: 1500 }, function () {
                    top.location.href = '/admin/login';
                });
            }
        }
    });

    // 点击卡片（非按钮区）应用风格
    $('.theme-card').on('click', function (e) {
        if ($(e.target).closest('button').length > 0) {
            return;
        }
        var card = $(this);
        if (card.hasClass('active')) {
            return;
        }
        applyTheme(card.data('key'));
    });

    function applyTheme(key) {
        layer.confirm('确认切换到该风格？前台将立即生效。', { title: '应用风格', shade: [0.4, '#000'] }, function (index) {
            $.ajax({
                url: '/admin/cmspro/nav/themes/api/apply',
                type: 'POST',
                dataType: 'json',
                contentType: 'application/json',
                data: JSON.stringify({ theme: key }),
                success: function (res) {
                    if (res.code === 0) {
                        layer.msg('应用成功', { icon: 1, time: 1000 }, function () {
                            location.reload();
                        });
                    } else {
                        layer.msg(res.message || '应用失败', { icon: 2, time: 1500 });
                    }
                },
                error: function (xhr) {
                    var msg = '请求失败';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                    layer.msg(msg, { icon: 2, time: 1500 });
                }
            });
            layer.close(index);
        });
    }

    // 删除风格：事件委托读取 data-* 属性（避免在 HTML 属性中拼接 JS 表达式导致注入）
    $(document).on('click', '.delete-theme', function () {
        var id = $(this).data('id');
        var name = $(this).data('name');
        layer.confirm('确认删除风格「' + name + '」？<br><span style="color:#ff5722">若当前正在使用该风格，将自动回退为默认风格</span>', {
            title: '删除确认', shade: [0.5, '#000'], shadeClose: 0, closeBtn: 1
        }, function (index) {
            $.ajax({
                url: '/admin/cmspro/nav/themes/api/destroy/' + id,
                type: 'DELETE',
                success: function (res) {
                    if (res.code === 0) {
                        layer.msg('删除成功', { icon: 1, time: 1000 }, function () {
                            location.reload();
                        });
                    } else {
                        layer.msg(res.message || '删除失败', { icon: 2, time: 1500 });
                    }
                },
                error: function (xhr) {
                    var msg = '请求失败';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        msg = xhr.responseJSON.message;
                    }
                    layer.msg(msg, { icon: 2, time: 1500 });
                }
            });
            layer.close(index);
        });
    });

    // 打开新建/编辑表单弹窗
    window.openForm = function (id) {
        var title = id ? '编辑风格' : '新建风格';
        var url = '/admin/cmspro/nav/themes/form' + (id ? '?id=' + id : '');
        layer.open({
            type: 2,
            title: title,
            area: ['620px', '560px'],
            shade: [0.5, '#000'],
            shadeClose: 0,
            closeBtn: 1,
            content: url
        });
    };
});
</script>
</body>
</html>
