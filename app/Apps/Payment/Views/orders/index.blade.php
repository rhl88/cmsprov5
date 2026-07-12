<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>订单列表</title>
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
            <form class="layui-form" lay-filter="orderFilter">
                <div class="layui-form-item layui-inline-group">
                    <div class="layui-inline">
                        <label class="layui-form-label">订单号</label>
                        <div class="layui-input-inline" style="width:200px;">
                            <input type="text" name="trade_no" placeholder="系统订单号" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">商户订单号</label>
                        <div class="layui-input-inline" style="width:200px;">
                            <input type="text" name="out_trade_no" placeholder="商户订单号" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">项目</label>
                        <div class="layui-input-inline" style="width:140px;">
                            <select name="project_id" id="filterProject">
                                <option value="">全部项目</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">渠道</label>
                        <div class="layui-input-inline" style="width:140px;">
                            <select name="channel_id" id="filterChannel">
                                <option value="">全部渠道</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="layui-form-item layui-inline-group">
                    <div class="layui-inline">
                        <label class="layui-form-label">状态</label>
                        <div class="layui-input-inline" style="width:130px;">
                            <select name="status">
                                <option value="">全部状态</option>
                                <option value="0">待支付</option>
                                <option value="1">已支付</option>
                                <option value="2">已关闭</option>
                                <option value="3">已退款</option>
                                <option value="4">部分退款</option>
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
            <table id="order-table" lay-filter="order-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="order-status-tpl">
@verbatim
{{# if(d.status == 0){ }}
    <span class="layui-badge layui-bg-blue">待支付</span>
{{# } else if(d.status == 1){ }}
    <span class="layui-badge layui-bg-green">已支付</span>
{{# } else if(d.status == 2){ }}
    <span class="layui-badge layui-bg-gray">已关闭</span>
{{# } else if(d.status == 3){ }}
    <span class="layui-badge layui-bg-orange">已退款</span>
{{# } else if(d.status == 4){ }}
    <span class="layui-badge" style="background:#f0ad4e;">部分退款</span>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="order-bar">
@verbatim
    <a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="detail">详情</a>
    <a class="layui-btn layui-btn-xs layui-btn-warm" lay-event="sync">同步</a>
    {{# if(d.status == 0){ }}
    <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="close">关闭</a>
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

    $.get('/admin/payment/api/projects/simple', function(res) {
        if (res.code === 0) {
            (res.data || []).forEach(function(p) {
                $('#filterProject').append('<option value="'+p.id+'">'+p.name+'</option>');
            });
            form.render('select');
        }
    });

    $.get('/admin/payment/api/channels/simple', function(res) {
        if (res.code === 0) {
            (res.data || []).forEach(function(c) {
                $('#filterChannel').append('<option value="'+c.id+'">'+c.name+'</option>');
            });
            form.render('select');
        }
    });

    var cols = [[
        { type: 'checkbox', width: 50 },
        { title: 'ID', field: 'id', align: 'center', width: 70, sort: true },
        { title: '订单号', field: 'order_no', minWidth: 200 },
        { title: '商户订单号', field: 'out_trade_no', minWidth: 200 },
        { title: '项目', field: 'project_name', width: 120 },
        { title: '渠道', field: 'channel_name', width: 100 },
        { title: '金额', field: 'amount', align: 'center', width: 100 },
        { title: '实际金额', field: 'real_amount', align: 'center', width: 110 },
        { title: '状态', field: 'status', align: 'center', width: 100, templet: '#order-status-tpl' },
        { title: '创建时间', field: 'create_time', width: 170, sort: true },
        { title: '操作', toolbar: '#order-bar', align: 'center', width: 180 }
    ]];

    table.render({
        elem: '#order-table',
        url: '/admin/payment/api/orders',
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
        table.reload('order-table', { where: data.field, page: {curr:1} });
        return false;
    });

    table.on('toolbar(order-table)', function(obj) {
        if (obj.event === 'refresh') {
            table.reload('order-table');
        }
    });

    table.on('tool(order-table)', function(obj) {
        if (obj.event === 'detail') {
            layer.open({ type:2, title:'订单详情', shade:0.1, area:['800px','600px'], content:'/admin/payment/orders/'+obj.data.id });
        } else if (obj.event === 'sync') {
            var loadIdx = layer.load();
            $.ajax({
                url: '/admin/payment/api/orders/' + obj.data.id + '/sync',
                type: 'POST', dataType:'json',
                success: function(res) {
                    layer.close(loadIdx);
                    if (res.code === 0) { layer.msg('同步成功', {icon:1}, function(){ table.reload('order-table'); }); }
                    else { layer.msg(res.message || '同步失败', {icon:2}); }
                },
                error: function() { layer.close(loadIdx); layer.msg('请求失败', {icon:2}); }
            });
        } else if (obj.event === 'close') {
            layer.confirm('确定关闭此订单？', {icon:3}, function(idx) {
                layer.close(idx);
                var loadIdx = layer.load();
                $.ajax({
                    url: '/admin/payment/api/orders/' + obj.data.id + '/close',
                    type: 'PUT', dataType:'json',
                    success: function(res) {
                        layer.close(loadIdx);
                        if (res.code === 0) { layer.msg('关闭成功', {icon:1}, function(){ table.reload('order-table'); }); }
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
