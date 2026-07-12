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
                            <input type="text" name="keyword" placeholder="商户订单号/服务端订单号" class="layui-input">
                        </div>
                    </div>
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
                </div>
                <div class="layui-form-item layui-inline-group">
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
    {{# if(d.status == 1){ }}
    <a class="layui-btn layui-btn-xs" lay-event="refund" style="background:#FF5722;color:#fff;border-color:#FF5722;">退款</a>
    {{# } }}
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

    var cols = [[
        { type: 'checkbox', width: 50 },
        { title: 'ID', field: 'id', align: 'center', width: 70, sort: true },
        { title: '商户订单号', field: 'out_trade_no', minWidth: 200 },
        { title: '服务端订单号', field: 'order_no', minWidth: 200 },
        { title: '金额', field: 'amount', align: 'center', width: 100 },
        { title: '支付方式', field: 'pay_method', align: 'center', width: 100, templet: function(d){
            var map = {
                'wechat': '微信',
                'alipay': '支付宝',
                'qqpay': 'QQ钱包',
                'unionpay': '银联',
                'kuaishou': '快手',
                'baidu': '百度',
                'meituan': '美团',
                'bestpay': '翼支付'
            };
            return map[d.pay_method] || (d.pay_method || '-');
        }},
        { title: '状态', field: 'status', align: 'center', width: 100, templet: '#order-status-tpl' },
        { title: '创建时间', field: 'create_time', width: 170, sort: true },
        { title: '操作', toolbar: '#order-bar', align: 'center', width: 280 }
    ]];

    table.render({
        elem: '#order-table',
        url: '/admin/payclient/api/orders',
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
            layer.open({ type:2, title:'订单详情', shade:0.1, area:['800px','600px'], content:'/admin/payclient/orders/'+obj.data.id });
        } else if (obj.event === 'sync') {
            var loadIdx = layer.load();
            $.ajax({
                url: '/admin/payclient/api/orders/' + obj.data.id + '/sync',
                type: 'POST', dataType: 'json',
                success: function(res) {
                    layer.close(loadIdx);
                    if (res.code === 0) { layer.msg('同步成功', {icon:1}, function(){ table.reload('order-table'); }); }
                    else { layer.msg(res.message, {icon:2}); }
                },
                error: function() { layer.close(loadIdx); layer.msg('请求失败', {icon:2}); }
            });
        } else if (obj.event === 'close') {
            layer.confirm('确定关闭此订单？', {icon:3}, function(idx) {
                layer.close(idx);
                var loadIdx = layer.load();
                $.ajax({
                    url: '/admin/payclient/api/orders/' + obj.data.id + '/close',
                    type: 'POST', dataType: 'json',
                    success: function(res) {
                        layer.close(loadIdx);
                        if (res.code === 0) { layer.msg('关闭成功', {icon:1}, function(){ table.reload('order-table'); }); }
                        else { layer.msg(res.message, {icon:2}); }
                    },
                    error: function() { layer.close(loadIdx); layer.msg('请求失败', {icon:2}); }
                });
            });
        } else if (obj.event === 'refund') {
            layer.open({
                type: 1,
                title: '申请退款 - 订单号：' + obj.data.out_trade_no,
                area: ['450px', '300px'],
                content: '<div style="padding:20px;">' +
                    '<form class="layui-form" lay-filter="refundForm">' +
                    '<div class="layui-form-item"><label class="layui-form-label">原金额</label>' +
                    '<div class="layui-input-inline" style="width:260px;"><input type="text" class="layui-input" value="' + obj.data.amount + '" disabled></div></div>' +
                    '<div class="layui-form-item"><label class="layui-form-label">退款金额</label>' +
                    '<div class="layui-input-inline" style="width:260px;"><input type="number" name="refund_amount" value="' + obj.data.amount + '" step="0.01" min="0.01" max="' + obj.data.amount + '" class="layui-input" required lay-verify="required|number" placeholder="请输入退款金额"></div></div>' +
                    '<div class="layui-form-item"><label class="layui-form-label">退款原因</label>' +
                    '<div class="layui-input-inline" style="width:260px;"><textarea name="reason" class="layui-textarea" placeholder="选填，退款原因说明"></textarea></div></div>' +
                    '<div class="layui-form-item" style="text-align:center;margin-top:10px;">' +
                    '<button type="button" class="layui-btn layui-btn-normal" id="btnRefundSubmit">确认退款</button> ' +
                    '<button type="button" class="layui-btn layui-btn-primary" onclick="layer.closeAll(\'page\')">取消</button>' +
                    '</div></form></div>',
                success: function(layero, index) {
                    $('#btnRefundSubmit').on('click', function() {
                        var refundAmount = $('input[name="refund_amount"]').val();
                        var reason = $('textarea[name="reason"]').val().trim();
                        if (!refundAmount || parseFloat(refundAmount) <= 0) {
                            layer.msg('请输入有效的退款金额', {icon:2}); return;
                        }
                        if (parseFloat(refundAmount) > parseFloat(obj.data.amount)) {
                            layer.msg('退款金额不能超过订单金额', {icon:2}); return;
                        }
                        var loadIdx = layer.load(2);
                        $.ajax({
                            url: '/admin/payclient/api/refunds',
                            type: 'POST',
                            dataType: 'json',
                            data: {
                                out_trade_no: obj.data.out_trade_no,
                                refund_amount: refundAmount,
                                reason: reason || ''
                            },
                            success: function(res) {
                                layer.close(loadIdx);
                                if (res.code === 0) {
                                    layer.close(index);
                                    layer.msg('退款申请已提交', {icon:1}, function(){ table.reload('order-table'); });
                                } else {
                                    layer.msg(res.message || '退款失败', {icon:2});
                                }
                            },
                            error: function() {
                                layer.close(loadIdx);
                                layer.msg('请求失败', {icon:2});
                            }
                        });
                    });
                }
            });
        }
    });
});
</script>
</body>
</html>
