<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>路由规则列表</title>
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
            <table id="routing-table" lay-filter="routing-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="routing-toolbar">
    <button class="layui-btn layui-btn-sm" lay-event="add"><i class="fa fa-plus"></i> 新增规则</button>
</script>

<script type="text/html" id="routing-status-tpl">
@verbatim
{{# if(d.status == 1){ }}
    <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="启用|禁用" lay-filter="routing-status" {{ d.status == 1 ? 'checked' : '' }} />
{{# } else { }}
    <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="启用|禁用" lay-filter="routing-status" {{ d.status == 1 ? 'checked' : '' }} />
{{# } }}
@endverbatim
</script>

<script type="text/html" id="routing-bar">
@verbatim
    <a class="layui-btn layui-btn-xs" lay-event="edit">编辑</a>
    <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="del">删除</a>
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery', 'layer'], function(){
    var table = layui.table,
        form = layui.form,
        $ = layui.jquery,
        layer = layui.layer;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    var cols = [[
        { type: 'checkbox', fixed: 'left' },
        { title: 'ID', field: 'id', align: 'center', width: 70, sort: true },
        { title: '规则名称', field: 'name', minWidth: 120 },
        { title: '项目', field: 'project_name', width: 130 },
        { title: '优先级', field: 'priority', align: 'center', width: 80, sort: true },
        { title: '权重', field: 'weight', align: 'center', width: 80 },
        { title: '支付方式', field: 'pay_method_text', align: 'center', width: 100 },
        { title: '金额范围', field: 'amount_range', align: 'center', width: 140 },
        { title: '状态', field: 'status', align: 'center', width: 110, templet: '#routing-status-tpl' },
        { title: '操作', toolbar: '#routing-bar', align: 'center', width: 130, fixed: 'right' }
    ]];

    table.render({
        elem: '#routing-table',
        url: '/admin/payment/api/routing',
        page: { layout: ['count','prev','page','next','limit'], groups: 5, limit: 15, limits: [10,15,30,50] },
        cols: cols,
        skin: false,
        toolbar: '#routing-toolbar',
        defaultToolbar: [{ title:'刷新', layEvent:'refresh', icon:'layui-icon-refresh' }, 'filter', 'print', 'exports'],
        parseData: function(res) {
            return {
                code: res.code === 0 ? 0 : 1,
                msg: res.message || '',
                count: res.data && res.data.pagination ? res.data.pagination.total : 0,
                data: res.data ? res.data.items : []
            };
        }
    });

    form.on('switch(routing-status)', function(obj) {
        var id = this.value;
        $.ajax({
            url: '/admin/payment/api/routing/' + id + '/status',
            type: 'PUT',
            contentType: 'application/json',
            data: JSON.stringify({ status: obj.elem.checked ? 1 : 0 }),
            success: function(res) {
                if (res.code === 0) { layer.msg('状态更新成功', {icon:1}); }
                else { layer.msg(res.message, {icon:2}); $(obj.elem).prop('checked', !obj.elem.checked); form.render(); }
            },
            error: function() { layer.msg('请求失败', {icon:2}); $(obj.elem).prop('checked', !obj.elem.checked); form.render(); }
        });
    });

    table.on('toolbar(routing-table)', function(obj) {
        if (obj.event === 'add') {
            layer.open({ type:2, title:'新增路由规则', shade:0.1, area:['700px','600px'], content:'/admin/payment/routing/form' });
        } else if (obj.event === 'refresh') {
            table.reload('routing-table');
        }
    });

    table.on('tool(routing-table)', function(obj) {
        if (obj.event === 'edit') {
            layer.open({ type:2, title:'编辑路由规则：'+obj.data.name, shade:0.1, area:['700px','600px'], content:'/admin/payment/routing/form?id='+obj.data.id });
        } else if (obj.event === 'del') {
            layer.confirm('确定删除此路由规则？', {icon:3}, function(idx) {
                layer.close(idx);
                var loadIdx = layer.load();
                $.ajax({ url:'/admin/payment/api/routing/'+obj.data.id, type:'DELETE', dataType:'json',
                    success: function(res) {
                        layer.close(loadIdx);
                        if (res.code === 0) { layer.msg('删除成功', {icon:1}, function(){ table.reload('routing-table'); }); }
                        else { layer.msg(res.message, {icon:2}); }
                    },
                    error: function() { layer.close(loadIdx); layer.msg('请求失败', {icon:2}); }
                });
            });
        }
    });
});
</script>
</body>
</html>
