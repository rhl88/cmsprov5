<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>我的 AI 模型 - 表单</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        html, body { height: 100%; margin: 0; padding: 0; overflow: hidden; }
        *, *::before, *::after { box-sizing: border-box; }
        .layui-input, .layui-textarea { width: 98%; }
        .layui-form { height: 100%; }
        .layui-form > .layui-row { height: calc(100vh - 52px); overflow-y: auto; padding: 15px; margin: 0; }
        .bottom { height: 52px; background: #fff; border-top: 1px solid #e6e6e6; text-align: right; }
        .bottom .button-container { display: inline-block; }
        .bottom .button-container button { margin-left: 10px; }
        .layui-form-label {padding: 9px 0px; }
        .form-tip { color: #999; font-size: 12px; line-height: 1.6; margin-top: 4px; }
    </style>
</head>
<body>
    <form class="layui-form" id="modelForm" lay-filter="modelForm">
        <input type="hidden" name="id" id="id" value="0">
        <div class="layui-row">
            <div class="layui-col-md12">
                <div class="layui-card-body layui-row">
                    <div class="layui-col-md12">
                        <div class="layui-form-item">
                            <label class="layui-form-label">名称</label>
                            <div class="layui-input-block">
                                <input type="text" name="name" id="name" lay-verify="required" maxlength="100" placeholder="如：DeepSeek Chat" class="layui-input" autocomplete="off">
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">提供商</label>
                            <div class="layui-input-block">
                                <select name="provider" id="provider">
                                    <option value="openai">OpenAI 兼容</option>
                                    <option value="deepseek">DeepSeek</option>
                                    <option value="custom">自定义</option>
                                </select>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">API 地址</label>
                            <div class="layui-input-block">
                                <input type="text" name="api_base" id="api_base" maxlength="500" placeholder="如：https://api.deepseek.com/v1" class="layui-input" autocomplete="off">
                                <div class="form-tip">OpenAI 兼容基础地址，无需包含 /chat/completions</div>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">模型标识</label>
                            <div class="layui-input-block">
                                <div style="display:flex; gap:8px; align-items:center;">
                                    <input type="text" name="model" id="model" lay-verify="required" maxlength="100" placeholder="如：deepseek-chat" class="layui-input" autocomplete="off" style="flex:1;">
                                    <button type="button" class="layui-btn layui-btn-sm layui-btn-normal" id="fetchModelsBtn" style="white-space:nowrap; margin:0;">
                                        <i class="layui-icon layui-icon-refresh"></i> 测试连接获取模型
                                    </button>
                                </div>
                                <div class="form-tip">填写好上方 API 地址与密钥后，点击右侧按钮拉取模型列表并选择</div>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">API 密钥</label>
                            <div class="layui-input-block">
                                <input type="text" name="api_key" id="api_key" maxlength="500" placeholder="请输入 API 密钥" class="layui-input" autocomplete="off">
                                <div class="form-tip" id="keyTip">加密存储；编辑时留空则保留原密钥</div>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">最大Token</label>
                            <div class="layui-input-block">
                                <input type="number" name="max_tokens" id="max_tokens" value="4096" min="1" class="layui-input">
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">创造性</label>
                            <div class="layui-input-block">
                                <input type="number" name="temperature" id="temperature" value="0.7" min="0" max="9.99" step="0.1" class="layui-input">
                                <div class="form-tip">temperature，取值 0.00 ~ 9.99，越大越发散</div>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">设为默认</label>
                            <div class="layui-input-block">
                                <input type="checkbox" name="is_default" id="is_default" lay-skin="switch" lay-text="是|否" value="1">
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">状态</label>
                            <div class="layui-input-block">
                                <input type="checkbox" name="status" id="status" lay-skin="switch" lay-text="启用|禁用" value="1" checked>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="bottom">
            <div class="button-container">
                <button type="submit" class="layui-btn layui-btn-normal layui-btn-sm" lay-submit lay-filter="save">
                    <i class="layui-icon layui-icon-ok"></i> 提交
                </button>
                <button type="reset" class="layui-btn layui-btn-primary layui-btn-sm">
                    <i class="layui-icon layui-icon-refresh"></i> 清空
                </button>
            </div>
        </div>
    </form>

    <script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
    <script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
    <script>
    layui.use(['form', 'layer', 'jquery'], function () {
        var form = layui.form, layer = layui.layer, $ = layui.jquery;
        var id = parseInt('{{ $id }}') || 0;

        $.ajaxSetup({
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            statusCode: {
                401: function () {
                    layer.msg('登录已过期，请重新登录', { icon: 2, time: 1500 }, function () {
                        parent.location.href = '/login';
                    });
                }
            }
        });

        function loadDetail() {
            if (id <= 0) { return; }
            $.get('{{ route("cmspro.flow.user_api.model.detail") }}', { id: id }, function (res) {
                if (res.code !== 0) { layer.msg(res.message, { icon: 2 }); return; }
                var d = res.data;
                $('#id').val(d.id || 0);
                $('#name').val(d.name || '');
                $('#provider').val(d.provider || 'openai');
                $('#api_base').val(d.api_base || '');
                $('#model').val(d.model || '');
                $('#api_key').val(d.api_key || '');
                $('#max_tokens').val(d.max_tokens || 4096);
                $('#temperature').val(d.temperature != null ? d.temperature : 0.7);
                $('#is_default').prop('checked', parseInt(d.is_default) === 1);
                $('#status').prop('checked', parseInt(d.status) === 1);
                if (d.has_api_key) { $('#keyTip').text('已配置密钥（明文显示，可直接修改）'); }
                form.render();
            });
        }

        form.on('submit(save)', function (data) {
            var field = data.field;
            field.is_default = $('#is_default').is(':checked') ? 1 : 0;
            field.status = $('#status').is(':checked') ? 1 : 0;
            field.max_tokens = parseInt(field.max_tokens, 10) || 4096;
            field.temperature = parseFloat(field.temperature);
            if (isNaN(field.temperature)) { field.temperature = 0.7; }

            $.ajax({
                url: '{{ route("cmspro.flow.user_api.model.save") }}',
                method: 'POST',
                contentType: 'application/json',
                data: JSON.stringify(field),
                success: function (res) {
                    if (res.code === 0) {
                        layer.msg('保存成功', { icon: 1, time: 1000 }, function () {
                            parent.layer.closeAll('iframe');
                            if (parent.reloadModelTable) { parent.reloadModelTable(); }
                        });
                    } else {
                        layer.msg(res.message, { icon: 2 });
                    }
                }
            });
            return false;
        });

        // 转义 HTML，防止模型名注入
        function escapeHtml(text) {
            return String(text == null ? '' : text).replace(/[&<>"']/g, function (s) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[s];
            });
        }

        // 弹出模型选择列表，点击「选择」后填充到模型标识输入框
        function openModelPicker(models) {
            var rows = models.map(function (m) {
                return '<tr>'
                    + '<td>' + escapeHtml(m.id) + '</td>'
                    + '<td>' + escapeHtml(m.type || '-') + '</td>'
                    + '<td style="text-align:center;"><button type="button" class="layui-btn layui-btn-xs btn-pick-model" data-id="' + escapeHtml(m.id) + '">选择</button></td>'
                    + '</tr>';
            }).join('');

            var html = '<div style="padding:10px;">'
                + '<table class="layui-table" lay-size="sm" style="margin:0;">'
                + '<thead><tr><th>模型标识</th><th>归属</th><th style="width:80px; text-align:center;">操作</th></tr></thead>'
                + '<tbody>' + rows + '</tbody></table></div>';

            layer.open({
                type: 1,
                title: '选择模型（共 ' + models.length + ' 个）',
                area: ['560px', '480px'],
                content: html,
                success: function (layero) {
                    layero.find('.btn-pick-model').on('click', function () {
                        var mid = $(this).data('id');
                        $('#model').val(mid);
                        layer.closeAll();
                        layer.msg('已选择模型：' + mid, { icon: 1 });
                    });
                }
            });
        }

        // 测试连接并获取模型列表
        $('#fetchModelsBtn').on('click', function () {
            var apiBase = ($('#api_base').val() || '').replace(/\/+$/, '');
            if (!apiBase) {
                layer.msg('请先填写 API 地址', { icon: 2 });
                return;
            }
            var loadIdx = layer.load(1, { content: '正在连接上游获取模型...', shade: [0.3, '#000'] });
            $.ajax({
                url: '{{ route("cmspro.flow.user_api.model.fetch_models") }}',
                method: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({
                    id: id,
                    provider: $('#provider').val(),
                    api_base: apiBase,
                    api_key: $('#api_key').val()
                }),
                success: function (res) {
                    layer.close(loadIdx);
                    if (res.code === 0 && res.data && res.data.models && res.data.models.length) {
                        openModelPicker(res.data.models);
                    } else {
                        layer.msg(res.message || '未能获取到模型列表', { icon: 2, time: 3000 });
                    }
                },
                error: function () {
                    layer.close(loadIdx);
                    layer.msg('请求失败，请稍后重试', { icon: 2 });
                }
            });
        });

        loadDetail();
    });
    </script>
</body>
</html>
