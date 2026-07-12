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
            <form class="layui-form" lay-filter="blacklistFilter">
                <div class="layui-form-item layui-inline-group">
                    <div class="layui-inline">
                        <label class="layui-form-label">IP地址</label>
                        <div class="layui-input-inline" style="width:160px;">
                            <input type="text" name="ip_address" placeholder="IP地址" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">状态</label>
                        <div class="layui-input-inline" style="width:100px;">
                            <select name="status">
                                <option value="">全部</option>
                                <option value="1">启用</option>
                                <option value="0">禁用</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <button class="layui-btn layui-btn-sm" lay-submit lay-filter="btnSearch"><i class="fa fa-search"></i> 查询</button>
                        <button type="reset" class="layui-btn layui-btn-sm layui-btn-primary"><i class="fa fa-refresh"></i> 重置</button>
                    </div>
                </div>
            </form>
            <table id="blacklist-table" lay-filter="blacklist-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="blacklist-toolbar">
    <button class="layui-btn layui-btn-sm" lay-event="add"><i class="fa fa-plus"></i> 新增</button>
</script>

<script type="text/html" id="blacklist-auto-tpl">
@verbatim
{{# if(d.auto_blocked == 1){ }}
    <span class="layui-badge layui-bg-orange">自动</span>
{{# } else { }}
    <span class="layui-badge layui-bg-blue">手动</span>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="blacklist-status-tpl">
@verbatim
{{# if(d.status == 1){ }}
    <span class="layui-badge layui-bg-green">启用</span>
{{# } else { }}
    <span class="layui-badge layui-bg-gray">禁用</span>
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
        { title: 'ID', field: 'id', align: 'center', width: 70, sort: true },
        { title: 'IP地址/CIDR', field: 'ip_address', width: 160 },
        { title: '原因', field: 'reason', minWidth: 150 },
        { title: '操作人', field: 'added_by', width: 100 },
        { title: '封禁方式', field: 'auto_blocked', width: 100, align: 'center', templet: '#blacklist-auto-tpl' },
        { title: '过期时间', field: 'expires_at', width: 170 },
        { title: '状态', field: 'status', width: 80, align: 'center', templet: '#blacklist-status-tpl' },
        { title: '创建时间', field: 'create_time', width: 170 },
        { title: '操作', toolbar: '#blacklist-bar', width: 90, align: 'center', fixed: 'right' }
    ]];

    table.render({
        elem: '#blacklist-table',
        url: '/api/admin/unilogin/ip-blacklist',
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

    form.on('submit(btnSearch)', function(data) {
        table.reload('blacklist-table', { where: data.field, page: {curr:1} });
        return false;
    });

    table.on('toolbar(blacklist-table)', function(obj) {
        if (obj.event === 'add') {
            openBlacklistForm();
        } else if (obj.event === 'refresh') {
            table.reload('blacklist-table');
        }
    });

    table.on('tool(blacklist-table)', function(obj) {
        if (obj.event === 'del') {
            layer.confirm('确定删除此IP黑名单记录？', {icon:3}, function(idx) {
                layer.close(idx);
                $.ajax({ url:'/api/admin/unilogin/ip-blacklist/' + obj.data.id, type:'DELETE', dataType:'json',
                    success: function(res) {
                        if (res.code === 0) { layer.msg('删除成功', {icon:1}, function(){ table.reload('blacklist-table'); }); }
                        else { layer.msg(res.message, {icon:2}); }
                    },
                    error: function() { layer.msg('请求失败', {icon:2}); }
                });
            });
        }
    });

    function openBlacklistForm() {
        layer.open({
            type: 1,
            title: '新增IP黑名单',
            area: ['450px', '320px'],
            content: '<div style="padding:15px;">'
                + '<form class="layui-form" lay-filter="blacklistForm">'
                + '<div class="layui-form-item"><label class="layui-form-label"><span style="color:red;">*</span> IP地址</label><div class="layui-input-block"><input type="text" name="ip_address" lay-verify="required" lay-reqtext="请输入IP地址" placeholder="如 192.168.1.1 或 10.0.0.0/24" class="layui-input" autocomplete="off"></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label">原因</label><div class="layui-input-block"><input type="text" name="reason" placeholder="封禁原因" class="layui-input" autocomplete="off"></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label">过期时间</label><div class="layui-input-block"><input type="text" name="expires_at" id="expiresAt" placeholder="留空表示永久封禁" class="layui-input" autocomplete="off"></div></div>'
                + '<div class="layui-form-item" style="text-align:center;"><button type="button" class="layui-btn" id="btnSaveBlacklist" lay-submit lay-filter="btnSaveBlacklist">保存</button></div>'
                + '</form></div>',
            success: function(layero) {
                laydate.render({ elem: '#expiresAt', type: 'datetime', format: 'yyyy-MM-dd HH:mm:ss' });
                form.render();
                form.on('submit(btnSaveBlacklist)', function(formData) {
                    var postData = formData.field;
                    if (postData.ip_address && postData.ip_address.indexOf('/') !== -1) {
                        postData.is_cidr = 1;
                    } else {
                        postData.is_cidr = 0;
                    }
                    $.ajax({ url:'/api/admin/unilogin/ip-blacklist', type:'POST', contentType:'application/json', data:JSON.stringify(postData),
                        success: function(res) {
                            if (res.code === 0) { layer.msg('添加成功', {icon:1}, function(){ layer.closeAll(); table.reload('blacklist-table'); }); }
                            else { layer.msg(res.message, {icon:2}); }
                        },
                        error: function() { layer.msg('请求失败', {icon:2}); }
                    });
                    return false;
                });
            }
        });
    }
});
</script>
</body>
</html>
