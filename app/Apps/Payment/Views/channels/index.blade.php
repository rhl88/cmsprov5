<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>渠道列表</title>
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
            <form class="layui-form" lay-filter="channelFilter">
                <div class="layui-form-item layui-inline-group">
                    <div class="layui-inline">
                        <label class="layui-form-label">渠道名称</label>
                        <div class="layui-input-inline" style="width:180px;">
                            <input type="text" name="name" placeholder="渠道名称" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">编码</label>
                        <div class="layui-input-inline" style="width:150px;">
                            <input type="text" name="code" placeholder="渠道编码" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <button class="layui-btn layui-btn-sm" lay-submit lay-filter="btnSearch"><i class="fa fa-search"></i> 查询</button>
                        <button type="reset" class="layui-btn layui-btn-sm layui-btn-primary"><i class="fa fa-refresh"></i> 重置</button>
                    </div>
                </div>
            </form>
            <table id="channel-table" lay-filter="channel-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="channel-toolbar">
    <button class="layui-btn layui-btn-sm" lay-event="add"><i class="fa fa-plus"></i> 新增渠道</button>
</script>

<script type="text/html" id="channel-status-tpl">
@verbatim
{{# if(d.status == 1){ }}
    <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="启用|禁用" lay-filter="channel-status" {{ d.status == 1 ? 'checked' : '' }} />
{{# } else { }}
    <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="启用|禁用" lay-filter="channel-status" {{ d.status == 1 ? 'checked' : '' }} />
{{# } }}
@endverbatim
</script>



<script type="text/html" id="channel-icon-tpl">
@verbatim
{{# if(d.icon && (d.icon.indexOf('/') === 0 || d.icon.match(/\.(png|jpg|jpeg|gif|svg)$/i))){ }}
    <img src="{{ d.icon }}" style="width:32px;height:32px;object-fit:contain;" alt="{{ d.name }}">
{{# } else { }}
    <i class="{{ d.icon || 'fa fa-credit-card' }}" style="font-size:20px;color:#1E9FFF;"></i>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="channel-bar">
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
        { title: '编码', field: 'code', width: 120 },
        { title: '名称', field: 'name', minWidth: 120 },
        { title: '图标', field: 'icon', align: 'center', width: 80, templet: '#channel-icon-tpl' },
        { title: '状态', field: 'status', align: 'center', width: 110, templet: '#channel-status-tpl' },
        { title: '操作', toolbar: '#channel-bar', align: 'center', width: 130, fixed: 'right' }
    ]];

    table.render({
        elem: '#channel-table',
        url: '/admin/payment/api/channels',
        page: { layout: ['count','prev','page','next','limit'], groups: 5, limit: 15, limits: [10,15,30,50] },
        cols: cols,
        skin: false,
        toolbar: '#channel-toolbar',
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

    form.on('switch(channel-status)', function(obj) {
        var id = this.value;
        $.ajax({
            url: '/admin/payment/api/channels/' + id + '/status',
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

    form.on('submit(btnSearch)', function(data) {
        table.reload('channel-table', { where: data.field, page: {curr:1} });
        return false;
    });

    table.on('toolbar(channel-table)', function(obj) {
        if (obj.event === 'add') {
            layer.open({ type:2, title:'新增渠道', shade:0.1, area:['700px','600px'], content:'/admin/payment/channels/form' });
        } else if (obj.event === 'refresh') {
            table.reload('channel-table');
        }
    });

    table.on('tool(channel-table)', function(obj) {
        if (obj.event === 'edit') {
            layer.open({ type:2, title:'编辑渠道：'+obj.data.name, shade:0.1, area:['700px','600px'], content:'/admin/payment/channels/form?id='+obj.data.id });
        } else if (obj.event === 'del') {
            layer.confirm('确定删除此渠道？', {icon:3}, function(idx) {
                layer.close(idx);
                var loadIdx = layer.load();
                $.ajax({ url:'/admin/payment/api/channels/'+obj.data.id, type:'DELETE', dataType:'json',
                    success: function(res) {
                        layer.close(loadIdx);
                        if (res.code === 0) { layer.msg('删除成功', {icon:1}, function(){ table.reload('channel-table'); }); }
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
