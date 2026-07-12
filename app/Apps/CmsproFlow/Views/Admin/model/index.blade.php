<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>工作流 - AI 系统模型</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-body">
            <div class="layui-form" style="margin-bottom:10px;">
                <button type="button" class="layui-btn layui-btn-sm layui-btn-normal" id="btnAdd"><i class="fa fa-plus"></i> 新增系统模型</button>
                <span style="color:#999;font-size:12px;margin-left:8px;">系统模型对所有用户可用，用于 AI 创建 / 完善工作流</span>
            </div>
            <table id="modelTable" lay-filter="modelTable"></table>
        </div>
    </div>
</div>

<script type="text/html" id="keyTpl">
@verbatim
{{# if(d.has_api_key){ }}
<span class="layui-badge layui-bg-green">已配置</span>
{{# } else { }}
<span class="layui-badge layui-bg-gray">未配置</span>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="defaultTpl">
@verbatim
{{# if(d.is_default === 1){ }}
<span class="layui-badge layui-bg-blue">默认</span>
{{# } else { }}
<a class="layui-btn layui-btn-xs layui-btn-primary" lay-event="setDefault">设为默认</a>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="statusTpl">
@verbatim
{{# if(d.status === 1){ }}
<span class="layui-badge layui-bg-green">启用</span>
{{# } else { }}
<span class="layui-badge layui-bg-gray">禁用</span>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="toolbarTpl">
@verbatim
{{# if(d.status === 1){ }}
<a class="layui-btn layui-btn-xs layui-btn-warm" lay-event="toggle">禁用</a>
{{# } else { }}
<a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="toggle">启用</a>
{{# } }}
<a class="layui-btn layui-btn-xs" lay-event="edit">编辑</a>
<a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="delete">删除</a>
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'layer', 'jquery'], function () {
    var table = layui.table, layer = layui.layer, $ = layui.jquery;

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

    table.render({
        elem: '#modelTable',
        url: '{{ route("cmspro.flow.admin.model.list") }}',
        method: 'get',
        page: false,
        parseData: function (res) {
            return { code: res.code, msg: res.message, count: res.data ? res.data.length : 0, data: res.data || [] };
        },
        cols: [[
            { field: 'id', title: 'ID', width: 70 },
            { field: 'name', title: '名称', minWidth: 160 },
            { field: 'provider', title: '提供商', width: 110 },
            { field: 'model', title: '模型标识', minWidth: 160 },
            { field: 'api_base', title: 'API 地址', minWidth: 200 },
            { field: 'has_api_key', title: '密钥', width: 90, align: 'center', templet: '#keyTpl' },
            { field: 'is_default', title: '默认', width: 100, align: 'center', templet: '#defaultTpl' },
            { field: 'status', title: '状态', width: 80, align: 'center', templet: '#statusTpl' },
            { field: 'create_time', title: '创建时间', width: 170 },
            { title: '操作', width: 200, align: 'center', toolbar: '#toolbarTpl' }
        ]]
    });

    table.on('tool(modelTable)', function (obj) {
        var d = obj.data;
        if (obj.event === 'edit') {
            goForm(d.id);
        } else if (obj.event === 'setDefault') {
            $.post('{{ route("cmspro.flow.admin.model.set_default") }}', { id: d.id }, function (res) {
                layer.msg(res.message, { icon: res.code === 0 ? 1 : 2, time: 1000 });
                if (res.code === 0) { table.reload('modelTable'); }
            });
        } else if (obj.event === 'toggle') {
            $.post('{{ route("cmspro.flow.admin.model.toggle") }}', { id: d.id }, function (res) {
                layer.msg(res.message, { icon: res.code === 0 ? 1 : 2, time: 1000 });
                if (res.code === 0) { table.reload('modelTable'); }
            });
        } else if (obj.event === 'delete') {
            layer.confirm('确认删除该模型？', function (idx) {
                layer.close(idx);
                $.post('{{ route("cmspro.flow.admin.model.delete") }}', { id: d.id }, function (res) {
                    layer.msg(res.message, { icon: res.code === 0 ? 1 : 2, time: 1000 });
                    if (res.code === 0) { table.reload('modelTable'); }
                });
            });
        }
    });

    function goForm(id) {
        layer.open({
            type: 2,
            title: id > 0 ? '编辑系统模型' : '新增系统模型',
            area: ['620px', '560px'],
            content: '{{ route("cmspro.flow.admin.model.form") }}?id=' + id
        });
    }

    $('#btnAdd').click(function () { goForm(0); });

    window.reloadModelTable = function () { table.reload('modelTable'); };
});
</script>
</body>
</html>
