<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>通知记录</title>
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
            <form class="layui-form" lay-filter="notifyFilter">
                <div class="layui-form-item layui-inline-group">
                    <div class="layui-inline">
                        <label class="layui-form-label">类型</label>
                        <div class="layui-input-inline" style="width:130px;">
                            <select name="type">
                                <option value="">全部类型</option>
                                <option value="payment">支付通知</option>
                                <option value="refund">退款通知</option>
                                <option value="close">关闭通知</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">状态</label>
                        <div class="layui-input-inline" style="width:130px;">
                            <select name="status">
                                <option value="">全部状态</option>
                                <option value="0">待发送</option>
                                <option value="1">成功</option>
                                <option value="2">失败</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">日期范围</label>
                        <div class="layui-input-inline" style="width:220px;">
                            <input type="text" name="date_range" id="dateRange" placeholder="开始日期 - 结束日期" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <button class="layui-btn layui-btn-sm" lay-submit lay-filter="btnSearch"><i class="fa fa-search"></i> 查询</button>
                        <button type="reset" class="layui-btn layui-btn-sm layui-btn-primary"><i class="fa fa-refresh"></i> 重置</button>
                    </div>
                </div>
            </form>
            <table id="notify-table" lay-filter="notify-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="notify-type-tpl">
@verbatim
{{# if(d.type === 'payment'){ }}
    <span class="layui-badge layui-bg-blue">支付</span>
{{# } else if(d.type === 'refund'){ }}
    <span class="layui-badge layui-bg-orange">退款</span>
{{# } else if(d.type === 'close'){ }}
    <span class="layui-badge layui-bg-gray">关闭</span>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="notify-status-tpl">
@verbatim
{{# if(d.status == 0){ }}
    <span class="layui-badge layui-bg-blue">待发送</span>
{{# } else if(d.status == 1){ }}
    <span class="layui-badge layui-bg-green">成功</span>
{{# } else if(d.status == 2){ }}
    <span class="layui-badge">失败</span>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="notify-bar">
@verbatim
    <a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="detail">详情</a>
    <a class="layui-btn layui-btn-xs layui-btn-warm" lay-event="send">发送</a>
    {{# if(d.status == 2){ }}
    <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="retry">重发</a>
    {{# } }}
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

    laydate.render({ elem: '#dateRange', range: true, format: 'yyyy-MM-dd' });

    var cols = [[
        { type: 'checkbox', width: 50 },
        { title: 'ID', field: 'id', align: 'center', width: 70, sort: true },
        { title: '类型', field: 'type', align: 'center', width: 90, templet: '#notify-type-tpl' },
        { title: '项目', field: 'project_name', width: 120 },
        { title: '订单号', field: 'order_no', minWidth: 200 },
        { title: 'URL', field: 'url', minWidth: 200 },
        { title: '状态', field: 'status', align: 'center', width: 90, templet: '#notify-status-tpl' },
        { title: '重试次数', field: 'retry_count', align: 'center', width: 90 },
        { title: '下次重试', field: 'next_retry_time', width: 170 },
        { title: '操作', toolbar: '#notify-bar', align: 'center', width: 220 }
    ]];

    table.render({
        elem: '#notify-table',
        url: '/admin/payment/api/notify/records',
        page: { layout: ['count','prev','page','next','limit'], groups: 5, limit: 15, limits: [10,15,30,50] },
        cols: cols,
        skin: 'line',
        even: true,
        autoFixed: false,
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
        table.reload('notify-table', { where: data.field, page: {curr:1} });
        return false;
    });

    table.on('toolbar(notify-table)', function(obj) {
        if (obj.event === 'refresh') {
            table.reload('notify-table');
        }
    });

    table.on('tool(notify-table)', function(obj) {
        if (obj.event === 'detail') {
            var d = obj.data;
            var contentHtml = '<div style="padding:20px;">' +
                '<table class="layui-table" lay-skin="line" lay-size="sm">' +
                '<colgroup><col width="120"><col></colgroup>' +
                '<tbody>' +
                '<tr><td class="layui-bg-gray">ID</td><td>' + (d.id || '-') + '</td></tr>' +
                '<tr><td class="layui-bg-gray">类型</td><td>' + (d.type || '-') + '</td></tr>' +
                '<tr><td class="layui-bg-gray">项目</td><td>' + (d.project_name || '-') + '</td></tr>' +
                '<tr><td class="layui-bg-gray">订单号</td><td>' + (d.order_no || '-') + '</td></tr>' +
                '<tr><td class="layui-bg-gray">URL</td><td style="word-break:break-all;">' + (d.url || '-') + '</td></tr>' +
                '<tr><td class="layui-bg-gray">状态</td><td>' + (d.status == 0 ? '待发送' : d.status == 1 ? '成功' : '失败') + '</td></tr>' +
                '<tr><td class="layui-bg-gray">重试次数</td><td>' + (d.retry_count || 0) + ' / ' + (d.max_retry || '-') + '</td></tr>' +
                '<tr><td class="layui-bg-gray">下次重试</td><td>' + (d.next_retry_time || '-') + '</td></tr>' +
                '<tr><td class="layui-bg-gray">创建时间</td><td>' + (d.create_time || '-') + '</td></tr>' +
                '<tr><td class="layui-bg-gray">响应内容</td><td style="word-break:break-all;max-height:150px;overflow:auto;white-space:pre-wrap;">' + (d.response || '-') + '</td></tr>' +
                '</tbody></table></div>';

            layer.open({
                type: 1,
                title: '通知详情 - #' + (d.id || ''),
                shade: 0.3,
                area: ['720px', '520px'],
                btn: ['关闭'],
                content: contentHtml
            });
        } else if (obj.event === 'send') {
            layer.confirm('确定手动发送此通知？', {icon:3}, function(idx) {
                layer.close(idx);
                var loadIdx = layer.load();
                $.ajax({
                    url: '/admin/payment/api/notify/' + obj.data.id + '/send',
                    type: 'POST', dataType: 'json',
                    success: function(res) {
                        layer.close(loadIdx);
                        if (res.code === 0) { layer.msg('发送成功', {icon:1}, function(){ table.reload('notify-table'); }); }
                        else { layer.msg(res.message || '发送失败', {icon:2}); }
                    },
                    error: function() { layer.close(loadIdx); layer.msg('请求失败', {icon:2}); }
                });
            });
        } else if (obj.event === 'retry') {
            layer.confirm('确定重新发送此通知？', {icon:3}, function(idx) {
                layer.close(idx);
                var loadIdx = layer.load();
                $.ajax({
                    url: '/admin/payment/api/notify/' + obj.data.id + '/retry',
                    type: 'POST', dataType: 'json',
                    success: function(res) {
                        layer.close(loadIdx);
                        if (res.code === 0) { layer.msg('重发成功', {icon:1}, function(){ table.reload('notify-table'); }); }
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
