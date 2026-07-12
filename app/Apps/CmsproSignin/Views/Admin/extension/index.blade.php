<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>拓展管理</title>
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
            <form class="layui-form" lay-filter="extSearch">
                <div class="layui-inline">
                    <select name="status">
                        <option value="">全部状态</option>
                        <option value="1">启用</option>
                        <option value="0">禁用</option>
                    </select>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-md" lay-submit lay-filter="ext-query">
                        <i class="layui-icon layui-icon-search"></i> 查询
                    </button>
                    <button type="reset" class="layui-btn layui-btn-md layui-btn-primary">
                        <i class="layui-icon layui-icon-refresh"></i> 重置
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="layui-card">
        <div class="layui-card-body">
            <table id="ext-table" lay-filter="ext-table"></table>
        </div>
    </div>
</div>

@verbatim
<script type="text/html" id="ext-status-tpl">
    <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="启用|禁用" lay-filter="ext-status" {{ d.status === 1 ? 'checked' : '' }} />
</script>
@endverbatim

@verbatim
<script type="text/html" id="ext-bar">
    <a class="layui-btn layui-btn-xs" lay-event="config">配置</a>
</script>
@endverbatim

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery'], function() {
    var table = layui.table;
    var form = layui.form;
    var $ = layui.jquery;

    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        }
    });

    var cols = [[
        { title: 'ID', field: 'id', align: 'center', width: 80, sort: true },
        { title: '拓展标识', field: 'code', align: 'center', minWidth: 120 },
        { title: '拓展名称', field: 'name', align: 'center', minWidth: 120 },
        { title: '描述', field: 'description', align: 'center', minWidth: 160 },
        { title: '类型', field: 'type', align: 'center', width: 100 },
        { title: '排序', field: 'sort', align: 'center', width: 80, sort: true },
        { title: '状态', field: 'status', align: 'center', width: 110, templet: '#ext-status-tpl' },
        { title: '操作', toolbar: '#ext-bar', align: 'center', width: 100, fixed: 'right' }
    ]];

    table.render({
        elem: '#ext-table',
        url: '/admin/cmspro/signin/api/extensions',
        page: {
            layout: ['count', 'prev', 'page', 'next', 'limit'],
            groups: 5,
            limit: 20,
            limits: [10, 20, 50, 100]
        },
        cols: cols,
        skin: false,
        defaultToolbar: [{
            title: '刷新',
            layEvent: 'refresh',
            icon: 'layui-icon-refresh'
        }, 'filter', 'print', 'exports'],
        parseData: function(res) {
            return {
                "code": res.code === 0 ? 0 : 1,
                "msg": res.message || "",
                "count": res.data && res.data.pagination ? res.data.pagination.total : 0,
                "data": res.data ? res.data.items : []
            };
        }
    });

    // 状态切换
    form.on('switch(ext-status)', function(obj) {
        var id = this.value;
        $.ajax({
            url: '/admin/cmspro/signin/api/extensions/' + id + '/status',
            type: 'PUT',
            dataType: 'json',
            contentType: 'application/json',
            data: JSON.stringify({ status: obj.elem.checked ? 1 : 0 }),
            success: function(res) {
                if (res.code === 0) {
                    layer.msg('状态更新成功', { icon: 1, time: 1000 });
                } else {
                    layer.msg(res.message || '操作失败', { icon: 2, time: 1000 });
                    $(obj.elem).prop('checked', !obj.elem.checked);
                    form.render();
                }
            },
            error: function() {
                layer.msg('请求失败', { icon: 2, time: 1000 });
                $(obj.elem).prop('checked', !obj.elem.checked);
                form.render();
            }
        });
    });

    // 搜索
    form.on('submit(ext-query)', function(data) {
        table.reload('ext-table', { where: data.field, page: { curr: 1 } });
        return false;
    });

    // 工具栏刷新
    table.on('toolbar(ext-table)', function(obj) {
        if (obj.event === 'refresh') {
            table.reload('ext-table');
        }
    });

    // 操作列事件
    table.on('tool(ext-table)', function(obj) {
        if (obj.event === 'config') {
            layer.open({
                type: 2,
                title: '拓展配置 - ' + obj.data.name,
                shade: 0.1,
                area: ['900px', '85vh'],
                maxmin: true,
                content: '/admin/cmspro/signin/extensions/detail/' + obj.data.id
            });
        }
    });
});
</script>
</body>
</html>
