<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>会话管理</title>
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
            <form class="layui-form" lay-filter="sessionFilter">
                <div class="layui-form-item layui-inline-group">
                    <div class="layui-inline">
                        <label class="layui-form-label">用户ID</label>
                        <div class="layui-input-inline" style="width:120px;">
                            <input type="text" name="user_id" placeholder="用户ID" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">登录方式</label>
                        <div class="layui-input-inline" style="width:130px;">
                            <select name="login_type">
                                <option value="">全部类型</option>
                                <option value="password">密码登录</option>
                                <option value="email">邮箱登录</option>
                                <option value="phone">手机登录</option>
                                <option value="social">社交登录</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">状态</label>
                        <div class="layui-input-inline" style="width:100px;">
                            <select name="status">
                                <option value="">全部</option>
                                <option value="1">活跃</option>
                                <option value="0">已过期</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <button class="layui-btn layui-btn-sm" lay-submit lay-filter="btnSearch"><i class="fa fa-search"></i> 查询</button>
                        <button type="reset" class="layui-btn layui-btn-sm layui-btn-primary"><i class="fa fa-refresh"></i> 重置</button>
                    </div>
                </div>
            </form>
            <table id="session-table" lay-filter="session-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="session-toolbar">
    <button class="layui-btn layui-btn-sm layui-btn-warm" lay-event="cleanup"><i class="fa fa-trash-o"></i> 清理过期会话</button>
</script>

<script type="text/html" id="session-status-tpl">
@verbatim
{{# if(d.status == 1){ }}
    <span class="layui-badge layui-bg-green">活跃</span>
{{# } else { }}
    <span class="layui-badge layui-bg-gray">已过期</span>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="session-bar">
@verbatim
{{# if(d.status == 1){ }}
    <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="invalidate">强制注销</a>
{{# } else { }}
    <span style="color:#999;">-</span>
{{# } }}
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
        { title: 'ID', field: 'id', align: 'center', width: 70, sort: true },
        { title: '用户ID', field: 'user_id', width: 90, align: 'center' },
        { title: '登录方式', field: 'login_type', width: 100, align: 'center' },
        { title: 'IP地址', field: 'ip_address', width: 130 },
        { title: '设备信息', field: 'device_info', minWidth: 150 },
        { title: '位置', field: 'location', width: 100 },
        { title: '过期时间', field: 'expired_at', width: 170 },
        { title: '状态', field: 'status', width: 90, align: 'center', templet: '#session-status-tpl' },
        { title: '操作', toolbar: '#session-bar', width: 110, align: 'center', fixed: 'right' }
    ]];

    table.render({
        elem: '#session-table',
        url: '/api/admin/unilogin/sessions',
        page: { layout: ['count','prev','page','next','limit'], groups: 5, limit: 15, limits: [10,15,30,50] },
        cols: cols,
        skin: false,
        toolbar: '#session-toolbar',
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
        table.reload('session-table', { where: data.field, page: {curr:1} });
        return false;
    });

    table.on('toolbar(session-table)', function(obj) {
        if (obj.event === 'cleanup') {
            layer.confirm('确定清理所有过期会话？', {icon:3}, function(idx) {
                layer.close(idx);
                var loadIdx = layer.load();
                $.ajax({ url:'/api/admin/unilogin/sessions/cleanup', type:'POST', dataType:'json',
                    success: function(res) {
                        layer.close(loadIdx);
                        if (res.code === 0) { layer.msg(res.message || '清理完成', {icon:1}, function(){ table.reload('session-table'); }); }
                        else { layer.msg(res.message, {icon:2}); }
                    },
                    error: function() { layer.close(loadIdx); layer.msg('请求失败', {icon:2}); }
                });
            });
        } else if (obj.event === 'refresh') {
            table.reload('session-table');
        }
    });

    table.on('tool(session-table)', function(obj) {
        if (obj.event === 'invalidate') {
            layer.confirm('确定强制注销此会话？用户将被立即下线。', {icon:3}, function(idx) {
                layer.close(idx);
                $.ajax({ url:'/api/admin/unilogin/sessions/' + obj.data.id, type:'DELETE', dataType:'json',
                    success: function(res) {
                        if (res.code === 0) { layer.msg('会话已注销', {icon:1}, function(){ table.reload('session-table'); }); }
                        else { layer.msg(res.message, {icon:2}); }
                    },
                    error: function() { layer.msg('请求失败', {icon:2}); }
                });
            });
        }
    });
});
</script>
</body>
</html>
