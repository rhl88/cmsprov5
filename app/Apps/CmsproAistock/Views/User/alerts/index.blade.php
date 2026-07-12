<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>异动消息 - AI智能选股</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('User/css/user.css') }}">
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">
            <h3><i class="fa fa-bell"></i> 盘中异动消息 <span id="unreadBadge" class="layui-badge" style="display:none;"></span></h3>
        </div>
        <div class="layui-card-body">
            <form class="layui-form" lay-filter="alertFilter">
                <div class="layui-form-item layui-inline-group">
                    <div class="layui-inline">
                        <label class="layui-form-label">股票</label>
                        <div class="layui-input-inline" style="width:120px;">
                            <input type="text" name="stock_code" placeholder="代码" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">类型</label>
                        <div class="layui-input-inline" style="width:110px;">
                            <select name="alert_type">
                                <option value="">全部</option>
                                <option value="1">大涨</option>
                                <option value="2">大跌</option>
                                <option value="3">放量</option>
                                <option value="4">利好</option>
                                <option value="5">利空</option>
                                <option value="6">概念异动</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <button class="layui-btn layui-btn-sm" lay-submit lay-filter="btnSearch"><i class="fa fa-search"></i> 查询</button>
                        <button type="button" class="layui-btn layui-btn-sm" id="btnAdd"><i class="fa fa-plus"></i> 添加异动</button>
                    </div>
                </div>
            </form>
            <table id="alert-table" lay-filter="alert-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="alert-type-tpl">
@verbatim
{{# if(d.alert_type == 1){ }}<span class="layui-badge layui-bg-red">大涨</span>{{# } }}
{{# if(d.alert_type == 2){ }}<span class="layui-badge layui-bg-green">大跌</span>{{# } }}
{{# if(d.alert_type == 3){ }}<span class="layui-badge layui-bg-orange">放量</span>{{# } }}
{{# if(d.alert_type == 4){ }}<span class="layui-badge layui-bg-blue">利好</span>{{# } }}
{{# if(d.alert_type == 5){ }}<span class="layui-badge layui-bg-gray">利空</span>{{# } }}
{{# if(d.alert_type == 6){ }}<span class="layui-badge layui-bg-purple">概念异动</span>{{# } }}
@endverbatim
</script>

<script type="text/html" id="alert-level-tpl">
@verbatim
{{# if(d.alert_level == 3){ }}<span class="layui-badge layui-bg-red">紧急</span>{{# } }}
{{# if(d.alert_level == 2){ }}<span class="layui-badge layui-bg-orange">重要</span>{{# } }}
{{# if(d.alert_level == 1){ }}<span class="layui-badge layui-bg-blue">普通</span>{{# } }}
@endverbatim
</script>

<script type="text/html" id="alert-bar">
@verbatim
{{# if(d.is_read == 0){ }}<a class="layui-btn layui-btn-xs" lay-event="read">标记已读</a>{{# } }}
@endverbatim
</script>

<script type="text/html" id="alert-source-tpl">
@verbatim
{{# if(d.source == 'system'){ }}<span class="layui-badge layui-bg-cyan">系统监控</span>{{# } }}
{{# if(d.source == 'admin'){ }}<span class="layui-badge layui-bg-blue">后台添加</span>{{# } }}
{{# if(d.source == 'user'){ }}<span class="layui-badge layui-bg-orange">我的</span>{{# } }}
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery', 'layer', 'laydate'], function(){
    var table = layui.table, form = layui.form, $ = layui.jquery, layer = layui.layer;
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    table.render({
        elem: '#alert-table',
        url: '/api/user/cmspro/aistock/alerts',
        page: { layout: ['count','prev','page','next','limit'], groups: 5, limit: 15, limits: [10,15,30] },
        cols: [[
            { title: '股票代码', field: 'stock_code', width: 100 },
            { title: '股票名称', field: 'stock_name', width: 120 },
            { title: '类型', field: 'alert_type', align: 'center', width: 100, templet: '#alert-type-tpl' },
            { title: '级别', field: 'alert_level', align: 'center', width: 90, templet: '#alert-level-tpl' },
            { title: '来源', field: 'source', align: 'center', width: 90, templet: '#alert-source-tpl' },
            { title: '标题', field: 'title', minWidth: 200 },
            { title: '详情', field: 'content', minWidth: 200 },
            { title: '异动时间', field: 'alert_time', align: 'center', width: 170 },
            { title: '操作', toolbar: '#alert-bar', align: 'center', width: 110 }
        ]],
        skin: false,
        parseData: function(res) {
            return { code: res.code === 0 ? 0 : 1, msg: res.message || '', count: res.count || 0, data: res.data || [] };
        }
    });

    form.on('submit(btnSearch)', function(data) {
        table.reload('alert-table', { where: data.field, page: {curr:1} });
        return false;
    });

    table.on('tool(alert-table)', function(obj) {
        if (obj.event === 'read') {
            $.ajax({
                url: '/api/user/cmspro/aistock/alerts/' + obj.data.id + '/read', type: 'PUT', dataType: 'json',
                success: function(res) {
                    if (res.code === 0) { table.reload('alert-table'); }
                }
            });
        }
    });

    // 实时刷新：每10秒检查未读数量
    var lastUnreadCount = 0;
    function checkUnread() {
        $.get('/api/user/cmspro/aistock/alerts/unread-count', function(res) {
            if (res.code === 0) {
                var count = res.data.count;
                if (count > 0) {
                    $('#unreadBadge').text(count).show();
                    document.title = '(' + count + ') 异动消息 - AI智能选股';
                    // 未读数量变化时刷新列表
                    if (count !== lastUnreadCount) {
                        table.reload('alert-table');
                        lastUnreadCount = count;
                    }
                } else {
                    $('#unreadBadge').hide();
                    document.title = '异动消息 - AI智能选股';
                }
            }
        });
    }
    checkUnread();
    setInterval(checkUnread, 10000);

    // 添加异动消息（仅自己可见）
    $('#btnAdd').on('click', function() {
        layer.open({
            type: 1,
            title: '添加异动消息（仅自己可见）',
            area: ['500px', '480px'],
            content: '<form class="layui-form" lay-filter="addForm" style="padding:20px 30px 0;">' +
                '<div class="layui-form-item"><label class="layui-form-label">股票代码</label><div class="layui-input-block"><input type="text" name="stock_code" lay-verify="required" placeholder="如 600519" class="layui-input"></div></div>' +
                '<div class="layui-form-item"><label class="layui-form-label">股票名称</label><div class="layui-input-block"><input type="text" name="stock_name" lay-verify="required" placeholder="如 贵州茅台" class="layui-input"></div></div>' +
                '<div class="layui-form-item"><label class="layui-form-label">类型</label><div class="layui-input-block"><select name="alert_type" lay-verify="required"><option value="">请选择</option><option value="1">大涨</option><option value="2">大跌</option><option value="3">放量</option><option value="4">利好消息</option><option value="5">利空消息</option><option value="6">概念异动</option></select></div></div>' +
                '<div class="layui-form-item"><label class="layui-form-label">级别</label><div class="layui-input-block"><select name="alert_level" lay-verify="required"><option value="">请选择</option><option value="1">普通</option><option value="2">重要</option><option value="3">紧急</option></select></div></div>' +
                '<div class="layui-form-item"><label class="layui-form-label">标题</label><div class="layui-input-block"><input type="text" name="title" lay-verify="required" placeholder="异动标题" class="layui-input"></div></div>' +
                '<div class="layui-form-item"><label class="layui-form-label">详情</label><div class="layui-input-block"><textarea name="content" placeholder="异动详情（选填）" class="layui-textarea"></textarea></div></div>' +
                '<div class="layui-form-item"><label class="layui-form-label">异动时间</label><div class="layui-input-block"><input type="text" name="alert_time" id="addAlertTime" lay-verify="required" placeholder="选择时间" class="layui-input"></div></div>' +
                '<div class="layui-form-item" style="text-align:center;margin-top:10px;"><button type="button" class="layui-btn" lay-submit lay-filter="btnAddSubmit">确定添加</button></div>' +
                '</form>',
            success: function(layero) {
                form.render(null, 'addForm');
                layui.laydate.render({ elem: '#addAlertTime', type: 'datetime', value: new Date() });
            }
        });
    });

    form.on('submit(btnAddSubmit)', function(data) {
        $.ajax({
            url: '/api/user/cmspro/aistock/alerts', type: 'POST', data: data.field, dataType: 'json',
            success: function(res) {
                if (res.code === 0) { layer.msg('添加成功', {icon:1}, function(){ layer.closeAll(); table.reload('alert-table'); }); }
                else { layer.msg(res.message || '添加失败', {icon:2}); }
            }
        });
        return false;
    });
});
</script>
</body>
</html>
