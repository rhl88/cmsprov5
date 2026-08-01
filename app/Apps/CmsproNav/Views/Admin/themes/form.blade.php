<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>风格表单</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        html, body { height: 100%; margin: 0; padding: 0; overflow: hidden; }
        *, *::before, *::after { box-sizing: border-box; }
        .layui-form { height: 100%; }
        .layui-form > .layui-row {
            height: calc(100vh - 52px);
            overflow-y: auto;
            padding: 15px;
            margin: 0;
        }
        .bottom {
            height: 52px;
            background: #fff;
            border-top: 1px solid #e6e6e6;
            text-align: right;
        }
        .bottom .button-container { display: inline-block; }
        .bottom .button-container button { margin-left: 10px; }
        .layui-form-label { white-space: nowrap; }
        .color-input-wrap { display: flex; align-items: center; gap: 8px; }
        .color-input-wrap input[type="color"] {
            width: 36px; height: 30px; padding: 2px; border: 1px solid #e6e6e6; border-radius: 4px; cursor: pointer;
        }
    </style>
</head>
<body>
    <form class="layui-form" lay-filter="themeForm">
        <input type="hidden" id="id" name="id" value="{{ $theme->id ?? '' }}">

        {{-- 滚动内容区 --}}
        <div class="layui-row">
            <div class="layui-col-md12">
                <div class="layui-card-body layui-row">
                    <div class="layui-col-md12">
                        <div class="layui-form-item">
                            <label class="layui-form-label">风格名称</label>
                            <div class="layui-input-block">
                                <input type="text" id="name" name="name" lay-verify="required" placeholder="请输入风格名称" class="layui-input" autocomplete="off" value="{{ $theme->name ?? '' }}">
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">基础风格</label>
                            <div class="layui-input-block">
                                <select name="base_theme" id="baseTheme" lay-filter="baseTheme" {{ $theme ? 'disabled' : '' }}>
                                    @foreach ($builtinThemes as $key => $def)
                                        <option value="{{ $key }}" {{ $baseTheme === $key ? 'selected' : '' }}>{{ $def['name'] }}</option>
                                    @endforeach
                                </select>
                                @if ($theme)
                                    <div class="layui-form-mid layui-word-aux">基础风格创建后不可修改</div>
                                @endif
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label"></label>
                            <div class="layui-input-block layui-word-aux">以下颜色基于基础风格继承，可单独调整；取色器与色值输入框联动。</div>
                        </div>
                        @foreach ($variableDefs as $key => $label)
                            <div class="layui-form-item">
                                <label class="layui-form-label">{{ $label }}</label>
                                <div class="layui-input-block">
                                    <div class="color-input-wrap">
                                        <input type="color" class="color-picker" data-target="{{ $key }}" value="{{ $variables[$key] ?? '#1e9fff' }}">
                                        <input type="text" name="variables[{{ $key }}]" value="{{ $variables[$key] ?? '' }}" class="layui-input" placeholder="如 #1e9fff" autocomplete="off" style="width: 160px;">
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- 固定底部按钮栏 --}}
        <div class="bottom">
            <div class="button-container">
                <button type="submit" class="layui-btn layui-btn-normal layui-btn-sm" lay-submit lay-filter="save">
                    <i class="layui-icon layui-icon-ok"></i> 提交
                </button>
                <button type="reset" class="layui-btn layui-btn-primary layui-btn-sm">
                    <i class="layui-icon layui-icon-refresh"></i> 重置
                </button>
            </div>
        </div>
    </form>

    <script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
    <script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
    <script>
    layui.use(['form', 'jquery'], function () {
        var form = layui.form, $ = layui.jquery;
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

        var editId = $('#id').val();
        var isEdit = !!editId;

        // 切换基础风格时回填默认变量（仅新建模式）
        form.on('select(baseTheme)', function (data) {
            if (isEdit) return;
            $.getJSON('/admin/cmspro/nav/themes/api/base-variables?base=' + data.value, function (res) {
                if (res.code !== 0) return;
                var vars = res.data || {};
                $('.color-picker').each(function () {
                    var target = $(this).data('target');
                    if (vars[target]) {
                        $(this).val(vars[target]);
                        $('input[name="variables[' + target + ']"]').val(vars[target]);
                    }
                });
            });
        });

        // 取色器 ↔ 文本输入联动
        $(document).on('input change', '.color-picker', function () {
            var target = $(this).data('target');
            $('input[name="variables[' + target + ']"]').val($(this).val());
        });
        $(document).on('input', 'input[name^="variables["]', function () {
            var name = $(this).attr('name');
            var key = name.replace('variables[', '').replace(']', '');
            var val = $(this).val().trim();
            if (/^#[0-9a-fA-F]{3,8}$/.test(val)) {
                $('.color-picker[data-target="' + key + '"]').val(val);
            }
        });

        // 提交
        form.on('submit(save)', function (data) {
            var field = data.field;
            var variables = {};
            Object.keys(field).forEach(function (k) {
                if (k.indexOf('variables[') === 0) {
                    var v = field[k];
                    // 过滤空值：清空的变量项继承基础风格值，避免向服务端提交非法颜色
                    if (v && v.trim() !== '') {
                        variables[k.replace('variables[', '').replace(']', '')] = v.trim();
                    }
                }
            });
            field.variables = variables;
            delete field.id;

            var url = isEdit
                ? '/admin/cmspro/nav/themes/api/update/' + editId
                : '/admin/cmspro/nav/themes/api/store';
            var method = isEdit ? 'PUT' : 'POST';

            $.ajax({
                url: url,
                type: method,
                dataType: 'json',
                contentType: 'application/json',
                data: JSON.stringify(field),
                success: function (res) {
                    if (res.code === 0) {
                        layer.msg(isEdit ? '编辑成功' : '新增成功', { icon: 1, time: 1000 }, function () {
                            var index = parent.layer.getFrameIndex(window.name);
                            parent.layer.close(index);
                            parent.location.reload();
                        });
                    } else {
                        layer.msg(res.message || '操作失败', { icon: 2, time: 1500 });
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
            return false;
        });
    });
    </script>
</body>
</html>
