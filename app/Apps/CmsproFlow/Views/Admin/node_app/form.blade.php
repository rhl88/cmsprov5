<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>工作流 - 节点应用表单</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        html, body {
            height: 100%;
            margin: 0;
            padding: 0;
            overflow: hidden;
        }
        *, *::before, *::after {
            box-sizing: border-box;
        }
        .layui-form-label {
            padding: 9px 4px;
            width: unset;
        }
        .layui-form {
            height: 100%;
        }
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
        .bottom .button-container {
            display: inline-block;
        }
        .bottom .button-container button {
            margin-left: 10px;
        }
        #config {
            height: 160px;
            font-family: Consolas, Monaco, monospace;
            font-size: 12px;
        }
        .form-tip {
            color: #999;
            font-size: 12px;
            line-height: 1.6;
            margin-top: 4px;
        }
        .form-tip .layui-btn {
            margin-left: 8px;
        }
    </style>
</head>
<body>
    <form class="layui-form" id="nodeAppForm" lay-filter="nodeAppForm">
        <input type="hidden" name="id" id="id" value="0">

        <div class="layui-row">
            <div class="layui-col-md12">
                <div class="layui-card-body layui-row">
                    <div class="layui-col-md12">
                        <div class="layui-form-item">
                            <label class="layui-form-label">分类</label>
                            <div class="layui-input-block">
                                <select name="class_id" id="class_id" lay-verify="required">
                                    <option value="">请选择分类</option>
                                </select>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">名称</label>
                            <div class="layui-input-block">
                                <input type="text" name="name" id="name" lay-verify="required" maxlength="50" placeholder="请输入节点名称" class="layui-input" autocomplete="off">
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">别名</label>
                            <div class="layui-input-block">
                                <input type="text" name="alias" id="alias" lay-verify="required|alias" maxlength="50" placeholder="小写字母开头，仅含小写字母数字下划线" class="layui-input" autocomplete="off">
                                <div class="form-tip">小写字母开头，仅含小写字母、数字、下划线，且全局唯一</div>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">图标</label>
                            <div class="layui-input-block">
                                <input type="text" name="icon" id="icon" value="fa fa-cube" placeholder="点击选择图标" autocomplete="off" class="layui-input icon-selected1">
                                <div class="form-tip">点击输入框选择节点图标，用于设计器与列表展示</div>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">端口类型</label>
                            <div class="layui-input-block">
                                <select name="port_type" id="port_type" lay-verify="required">
                                    <option value="in">仅输入</option>
                                    <option value="out">仅输出</option>
                                    <option value="all">输入输出</option>
                                </select>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">处理器支持</label>
                            <div class="layui-input-block">
                                <input type="hidden" name="handler" id="handler" value="[]">
                                <div id="handlerCheckbox">
                                    <input type="checkbox" name="handler_online" id="handler_online" lay-skin="primary" title="在线" value="online">
                                    <input type="checkbox" name="handler_windows" id="handler_windows" lay-skin="primary" title="Win" value="windows">
                                    <input type="checkbox" name="handler_linux" id="handler_linux" lay-skin="primary" title="Linux" value="linux">
                                </div>
                                <div class="form-tip">多选：在线（服务端执行）、Win（Windows 桌面端）、Linux（Linux 桌面端）。全不选表示仅桌面端但不区分平台</div>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">桌面端任务</label>
                            <div class="layui-input-block">
                                <input type="text" name="local_handler" id="local_handler" maxlength="100" placeholder="如 browser.screenshot、file.read" class="layui-input" autocomplete="off">
                                <div class="form-tip">桌面端执行时对应的本地服务任务类型，直接填 CmsproLocalservice 已注册的任务名（勾选 Win/Linux 时必填）</div>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">排序</label>
                            <div class="layui-input-block">
                                <input type="number" name="sort" id="sort" value="0" min="0" class="layui-input">
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">状态</label>
                            <div class="layui-input-block">
                                <input type="checkbox" name="status" id="status" lay-skin="switch" lay-text="启用|禁用" value="1" checked>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">节点配置</label>
                            <div class="layui-input-block">
                                <textarea name="config" id="config" class="layui-textarea" placeholder='{"inputs":1,"outputs":1,"fields":[]}'>{"inputs":1,"outputs":1,"fields":[]}</textarea>
                                <div class="form-tip">节点配置 JSON，含 inputs/outputs/fields
                                    <button type="button" class="layui-btn layui-btn-xs layui-btn-normal" id="btnFormat"><i class="fa fa-indent"></i> 格式化JSON</button>
                                </div>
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
    layui.use(['form', 'layer', 'jquery', 'iconSelectedPlus'], function () {
        var form = layui.form, layer = layui.layer, $ = layui.jquery;
        var iconSelectedPlus = layui.iconSelectedPlus;
        var id = parseInt('{{ $id }}') || 0;
        var iconRendered = false;

        $.ajaxSetup({
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            statusCode: {
                401: function () {
                    layer.msg('登录已过期，请重新登录', { icon: 2, time: 1500 }, function () {
                        parent.location.href = '/admin/login';
                    });
                }
            }
        });

        form.verify({
            alias: function (value) {
                if (!/^[a-z][a-z0-9_]*$/.test(value)) {
                    return '别名需小写字母开头，仅含小写字母、数字、下划线';
                }
            }
        });

        function loadClassSelect() {
            $.get('/admin/cmspro/flow/node-apps/classes', function (res) {
                if (res.code !== 0) { return; }
                var opts = '<option value="">请选择分类</option>';
                $.each(res.data, function (i, c) {
                    var prefix = c.parent_id > 0 ? '　└ ' : '';
                    opts += '<option value="' + c.id + '">' + prefix + c.name + '</option>';
                });
                $('#class_id').html(opts);
                form.render('select');
                loadDetail();
            });
        }

        function loadDetail() {
            if (id <= 0) { renderIconPicker(); return; }
            $.get('/admin/cmspro/flow/node-apps/list', { page: 1, page_size: 9999 }, function (res) {
                if (res.code !== 0) { return; }
                var app = null;
                if (res.data && res.data.list) {
                    for (var i = 0; i < res.data.list.length; i++) {
                        if (parseInt(res.data.list[i].id) === id) { app = res.data.list[i]; break; }
                    }
                }
                if (app) { fillForm(app); }
            });
        }

        function fillForm(app) {
            $('#id').val(app.id || 0);
            $('#class_id').val(app.class_id || '');
            $('#name').val(app.name || '');
            $('#alias').val(app.alias || '');
            $('#icon').val(app.icon || 'fa fa-cube');
            $('#port_type').val(app.port_type || 'all');
            $('#local_handler').val(app.local_handler || '');
            // 回填 handler checkbox
            var handlerList = app.handler || [];
            if (typeof handlerList === 'string') {
                try { handlerList = JSON.parse(handlerList); } catch (e) { handlerList = []; }
            }
            if (!Array.isArray(handlerList)) { handlerList = []; }
            $('#handler_online').prop('checked', handlerList.indexOf('online') !== -1);
            $('#handler_windows').prop('checked', handlerList.indexOf('windows') !== -1);
            $('#handler_linux').prop('checked', handlerList.indexOf('linux') !== -1);
            $('#handler').val(JSON.stringify(handlerList));
            $('#sort').val(app.sort || 0);
            $('#status').prop('checked', parseInt(app.status) === 1);
            var configVal = '{"inputs":1,"outputs":1,"fields":[]}';
            if (app.config) {
                if (typeof app.config === 'object') {
                    try { configVal = JSON.stringify(app.config, null, 2); } catch (e) { }
                } else {
                    configVal = String(app.config);
                }
            }
            $('#config').val(configVal);
            form.render();
            renderIconPicker();
        }

        function renderIconPicker() {
            if (iconRendered) { return; }
            iconRendered = true;
            iconSelectedPlus.render(".icon-selected1");
        }

        $('#btnFormat').click(function () {
            var raw = ($('#config').val() || '').trim();
            if (!raw) { return; }
            try {
                var obj = JSON.parse(raw);
                $('#config').val(JSON.stringify(obj, null, 2));
                layer.msg('已格式化', { icon: 1, time: 800 });
            } catch (e) {
                layer.msg('JSON 格式错误：' + e.message, { icon: 2 });
            }
        });

        form.on('submit(save)', function (data) {
            var field = data.field;
            var configStr = ($('#config').val() || '').trim();
            var configObj = null;
            if (configStr) {
                try {
                    configObj = JSON.parse(configStr);
                } catch (e) {
                    layer.msg('节点配置不是有效的 JSON：' + e.message, { icon: 2 });
                    return false;
                }
            }
            // 收集 handler checkbox 已选项
            var checkedHandlers = [];
            $('#handlerCheckbox input[type=checkbox]:checked').each(function () {
                checkedHandlers.push($(this).val());
            });
            field.handler = checkedHandlers;
            field.status = $('#status').is(':checked') ? 1 : 0;
            field.sort = parseInt(field.sort, 10) || 0;
            field.icon = $('#icon').val() || 'fa fa-cube';
            field.local_handler = ($('#local_handler').val() || '').trim();
            if (configObj !== null) { field.config = configObj; }

            $.ajax({
                url: '/admin/cmspro/flow/node-apps/save',
                method: 'POST',
                contentType: 'application/json',
                data: JSON.stringify(field),
                success: function (res) {
                    if (res.code === 0) {
                        layer.msg('保存成功', { icon: 1, time: 1000 }, function () {
                            parent.layer.closeAll('iframe');
                            parent.layui.table.reload('nodeAppTable');
                        });
                    } else {
                        layer.msg(res.message, { icon: 2 });
                    }
                }
            });
            return false;
        });

        loadClassSelect();
    });
    </script>
</body>
</html>
