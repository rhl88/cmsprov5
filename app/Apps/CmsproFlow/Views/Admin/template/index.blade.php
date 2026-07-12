<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>工作流 - Agent模板库</title>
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
                <div class="layui-inline"><input type="text" id="searchName" placeholder="模板名称" class="layui-input" style="width:160px;"></div>
                <div class="layui-inline">
                    <select id="searchCategory">
                        <option value="">全部分类</option>
                        <option value="common">通用模板</option>
                        <option value="cron">定时采集</option>
                        <option value="ai">智能分析</option>
                        <option value="notice">通知推送</option>
                        <option value="webhook">HTTP入口</option>
                    </select>
                </div>
                <div class="layui-inline">
                    <select id="searchStatus">
                        <option value="">全部状态</option>
                        <option value="1">启用</option>
                        <option value="0">禁用</option>
                    </select>
                </div>
                <button type="button" class="layui-btn layui-btn-sm" id="btnQuery"><i class="fa fa-search"></i> 查询</button>
                <button type="button" class="layui-btn layui-btn-sm layui-btn-normal" id="btnAdd"><i class="fa fa-plus"></i> 新建模板</button>
            </div>
            <table id="templateTable" lay-filter="templateTable"></table>
        </div>
    </div>
</div>

<script type="text/html" id="categoryTpl">
@verbatim
{{# var catMap={'common':'<span class="layui-badge layui-bg-blue">通用模板</span>','cron':'<span class="layui-badge layui-bg-green">定时采集</span>','ai':'<span class="layui-badge layui-bg-orange">智能分析</span>','notice':'<span class="layui-badge layui-bg-cyan">通知推送</span>','webhook':'<span class="layui-badge layui-bg-purple">HTTP入口</span>'}; }}
{{# if(catMap[d.category]){ }}
{{ catMap[d.category] }}
{{# } else { }}
<span class="layui-badge layui-bg-gray">{{ d.category }}</span>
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
    var table = layui.table, form = layui.form, layer = layui.layer, $ = layui.jquery;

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

    form.render('select');

    // 表格渲染
    table.render({
        elem: '#templateTable',
        url: '{{ route("cmspro.flow.admin.template.list") }}',
        method: 'get',
        page: true,
        limit: 20,
        limits: [20, 50, 100],
        parseData: function (res) {
            return {
                code: res.code,
                msg: res.message,
                count: res.data ? res.data.pagination.total : 0,
                data: res.data ? res.data.items : []
            };
        },
        cols: [[
            { type: 'checkbox', width: 50 },
            { field: 'id', title: 'ID', width: 70 },
            { field: 'name', title: '模板名称', minWidth: 160, templet: function (d) {
                return '<i class="' + (d.icon||'fa fa-cube') + '" style="margin-right:4px;"></i> ' + d.name;
            }},
            { field: 'alias', title: '标识', width: 160 },
            { field: 'category', title: '分类', width: 120, templet: '#categoryTpl' },
            { field: 'status', title: '状态', width: 80, templet: '#statusTpl' },
            { field: 'sort', title: '排序', width: 80 },
            { field: 'create_time', title: '创建时间', width: 170 },
            { title: '操作', width: 200, align: 'center', toolbar: '#toolbarTpl' }
        ]]
    });

    // 行操作
    table.on('tool(templateTable)', function (obj) {
        var d = obj.data;
        if (obj.event === 'edit') {
            goForm(d.id);
        } else if (obj.event === 'toggle') {
            $.post('{{ route("cmspro.flow.admin.template.toggle") }}', { id: d.id }, function (res) {
                layer.msg(res.message, { icon: res.code === 0 ? 1 : 2, time: 1000 });
                if (res.code === 0) { table.reload('templateTable'); }
            });
        } else if (obj.event === 'delete') {
            layer.confirm('确认删除该模板？', function (idx) {
                layer.close(idx);
                $.post('{{ route("cmspro.flow.admin.template.delete") }}', { id: d.id }, function (res) {
                    layer.msg(res.message, { icon: res.code === 0 ? 1 : 2, time: 1000 });
                    if (res.code === 0) { table.reload('templateTable'); }
                });
            });
        }
    });

    // 打开表单弹窗（iframe）
    function goForm(id) {
        layer.open({
            type: 2,
            title: id > 0 ? '编辑Agent模板' : '新建Agent模板',
            area: ['720px', '680px'],
            content: '{{ route("cmspro.flow.admin.template.form") }}?id=' + id
        });
    }

    // 查询
    $('#btnQuery').click(function () {
        table.reload('templateTable', {
            where: {
                name: $('#searchName').val(),
                category: $('#searchCategory').val(),
                status: $('#searchStatus').val()
            },
            page: { curr: 1 }
        });
    });

    $('#btnAdd').click(function () { goForm(0); });
});
</script>
</body>
</html>
