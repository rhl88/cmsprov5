<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>IP黑名单</title>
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
            <table id="blacklist-table" lay-filter="blacklist-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="blacklist-toolbar">
    <button class="layui-btn layui-btn-sm" lay-event="add"><i class="fa fa-plus"></i> 添加IP</button>
</script>

<script type="text/html" id="blacklist-type-tpl">
@verbatim
{{# if(d.type === 'black'){ }}
    <span class="layui-badge">黑名单</span>
{{# } else { }}
    <span class="layui-badge layui-bg-green">白名单</span>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="blacklist-bar">
@verbatim
    <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="del">删除</a>
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery', 'layer', 'laydate'], function(){
    var table = layui.table,
        form = layui.form,
        $ = layui.jquery,
        layer = layui.layer,
        laydate = layui.laydate;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    var cols = [[
        { type: 'checkbox', fixed: 'left' },
        { title: 'ID', field: 'id', align: 'center', width: 70, sort: true },
        { title: 'IP', field: 'ip', width: 160 },
        { title: '类型', field: 'type', align: 'center', width: 100, templet: '#blacklist-type-tpl' },
        { title: '原因', field: 'reason', minWidth: 150 },
        { title: '过期时间', field: 'expire_time', width: 170 },
        { title: '操作', toolbar: '#blacklist-bar', align: 'center', width: 100, fixed: 'right' }
    ]];

    table.render({
        elem: '#blacklist-table',
        url: '/admin/payment/api/risk/blacklist',
        page: { layout: ['count','prev','page','next','limit'], groups: 5, limit: 15, limits: [10,15,30,50] },
        cols: cols,
        skin: false,
        toolbar: '#blacklist-toolbar',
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

    table.on('toolbar(blacklist-table)', function(obj) {
        if (obj.event === 'add') {
            layer.open({
                type: 1, title: '添加IP', area: ['450px', '350px'],
                content: '<div style="padding:20px;">'
                    + '<form class="layui-form" lay-filter="blacklistForm">'
                    + '<div class="layui-form-item"><label class="layui-form-label">IP地址</label><div class="layui-input-block"><input type="text" name="ip" placeholder="IP地址" class="layui-input" lay-verify="required"></div></div>'
                    + '<div class="layui-form-item"><label class="layui-form-label">类型</label><div class="layui-input-block"><select name="type"><option value="black">黑名单</option><option value="white">白名单</option></select></div></div>'
                    + '<div class="layui-form-item"><label class="layui-form-label">原因</label><div class="layui-input-block"><input type="text" name="reason" placeholder="添加原因" class="layui-input"></div></div>'
                    + '<div class="layui-form-item"><label class="layui-form-label">过期时间</label><div class="layui-input-block"><input type="text" name="expire_time" id="expireTime" placeholder="留空则永久有效" class="layui-input"></div></div>'
                    + '<div class="layui-form-item" style="text-align:center;margin-top:15px;"><button class="layui-btn" lay-submit lay-filter="btnSaveBlacklist">保存</button></div>'
                    + '</form></div>',
                success: function(layero) {
                    laydate.render({ elem: '#expireTime', type: 'datetime', format: 'yyyy-MM-dd HH:mm:ss' });
                    form.render(null, 'blacklistForm');
                    form.on('submit(btnSaveBlacklist)', function(formData) {
                        $.ajax({
                            url: '/admin/payment/api/risk/blacklist', type: 'POST',
                            contentType: 'application/json', data: JSON.stringify(formData.field),
                            success: function(res) {
                                if (res.code === 0) {
                                    layer.msg('添加成功', {icon:1}, function() { layer.closeAll(); table.reload('blacklist-table'); });
                                } else { layer.msg(res.message || '添加失败', {icon:2}); }
                            },
                            error: function() { layer.msg('请求失败', {icon:2}); }
                        });
                        return false;
                    });
                }
            });
        } else if (obj.event === 'refresh') {
            table.reload('blacklist-table');
        }
    });

    table.on('tool(blacklist-table)', function(obj) {
        if (obj.event === 'del') {
            layer.confirm('确定删除此IP记录？', {icon:3}, function(idx) {
                layer.close(idx);
                var loadIdx = layer.load();
                $.ajax({ url:'/admin/payment/api/risk/blacklist/'+obj.data.id, type:'DELETE', dataType:'json',
                    success: function(res) {
                        layer.close(loadIdx);
                        if (res.code === 0) { layer.msg('删除成功', {icon:1}, function(){ table.reload('blacklist-table'); }); }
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
