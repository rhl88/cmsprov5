<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>工作流 - 流程表单</title>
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
        .layui-input, .layui-textarea {
            width: 98%;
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
    </style>
</head>
<body>
    <form class="layui-form" id="flowForm" lay-filter="flowForm">
        <input type="hidden" name="id" id="id" value="0">

        <div class="layui-row">
            <div class="layui-col-md12">
                <div class="layui-card-body layui-row">
                    <div class="layui-col-md12">
                        <div class="layui-form-item">
                            <label class="layui-form-label">所属分类</label>
                            <div class="layui-input-block">
                                <select name="parent_id" id="parent_id" lay-verify="required">
                                    <option value="0">未分类</option>
                                </select>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">流程名称</label>
                            <div class="layui-input-block">
                                <input type="text" name="name" id="name" lay-verify="required" maxlength="100" placeholder="请输入流程名称" class="layui-input" autocomplete="off">
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">运行模式</label>
                            <div class="layui-input-block">
                                <select name="run_mode" id="run_mode" lay-verify="required">
                                    <option value="0">无</option>
                                    <option value="1">在线执行</option>
                                    <option value="2">Win客户端</option>
                                    <option value="3">Linux客户端</option>
                                </select>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">状态</label>
                            <div class="layui-input-block">
                                <input type="checkbox" name="status" id="status" lay-skin="switch" lay-text="启用|禁用" value="1" checked>
                            </div>
                        </div>
                        <div class="layui-form-item">
                            <label class="layui-form-label">调试模式</label>
                            <div class="layui-input-block">
                                <input type="checkbox" name="debug" id="debug" lay-skin="switch" lay-text="开|关" value="1">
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
                        parent.location.href = '/admin/login';
                    });
                }
            }
        });

        function loadCategorySelect() {
            $.get('/admin/cmspro/flow/flow/categories', function (res) {
                if (res.code !== 0) { return; }
                var options = '<option value="0">未分类</option>';
                function walk(items, prefix) {
                    $.each(items, function (i, n) {
                        if (n.id === 0) { return; }
                        options += '<option value="' + n.id + '">' + prefix + n.name + '</option>';
                        if (n.children && n.children.length) { walk(n.children, prefix + '—— '); }
                    });
                }
                walk(res.data, '');
                $('#parent_id').html(options);
                form.render('select');
                loadDetail();
            });
        }

        function loadDetail() {
            if (id <= 0) { return; }
            $.get('/admin/cmspro/flow/flow/list', { page: 1, page_size: 9999 }, function (res) {
                if (res.code !== 0) { return; }
                var flow = null;
                if (res.data && res.data.list) {
                    for (var i = 0; i < res.data.list.length; i++) {
                        if (parseInt(res.data.list[i].id) === id) { flow = res.data.list[i]; break; }
                    }
                }
                if (flow) { fillForm(flow); }
            });
        }

        function fillForm(flow) {
            $('#id').val(flow.id || 0);
            $('#parent_id').val(flow.parent_id || 0);
            $('#name').val(flow.name || '');
            $('#run_mode').val(flow.run_mode || 0);
            $('#status').prop('checked', parseInt(flow.status) === 1);
            $('#debug').prop('checked', parseInt(flow.debug) === 1);
            form.render();
        }

        form.on('submit(save)', function (data) {
            var field = data.field;
            field.status = $('#status').is(':checked') ? 1 : 0;
            field.debug = $('#debug').is(':checked') ? 1 : 0;
            $.post('/admin/cmspro/flow/flow/save', field, function (res) {
                if (res.code === 0) {
                    layer.msg('保存成功', { icon: 1, time: 1000 }, function () {
                        parent.layer.closeAll('iframe');
                        if (parent.reloadFlowTable) { parent.reloadFlowTable(); }
                    });
                } else {
                    layer.msg(res.message, { icon: 2 });
                }
            });
            return false;
        });

        loadCategorySelect();
    });
    </script>
</body>
</html>
