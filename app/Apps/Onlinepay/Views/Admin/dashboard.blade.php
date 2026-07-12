<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>支付概览</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div class="pear-container">
    <div class="layui-row layui-col-space15">
        <div class="layui-col-md3">
            <div class="layui-card">
                <div class="layui-card-body" style="text-align:center;padding:25px 10px;">
                    <i class="fa fa-money" style="font-size:30px;color:#1e9fff;"></i>
                    <p style="font-size:24px;margin:10px 0 5px;" id="todayAmount">0.00</p>
                    <span style="color:#999;">今日交易额(元)</span>
                </div>
            </div>
        </div>
        <div class="layui-col-md3">
            <div class="layui-card">
                <div class="layui-card-body" style="text-align:center;padding:25px 10px;">
                    <i class="fa fa-list" style="font-size:30px;color:#16b777;"></i>
                    <p style="font-size:24px;margin:10px 0 5px;" id="todayOrders">0</p>
                    <span style="color:#999;">今日订单数</span>
                </div>
            </div>
        </div>
        <div class="layui-col-md3">
            <div class="layui-card">
                <div class="layui-card-body" style="text-align:center;padding:25px 10px;">
                    <i class="fa fa-check-circle" style="font-size:30px;color:#ffb800;"></i>
                    <p style="font-size:24px;margin:10px 0 5px;" id="successRate">0%</p>
                    <span style="color:#999;">今日成功率</span>
                </div>
            </div>
        </div>
        <div class="layui-col-md3">
            <div class="layui-card">
                <div class="layui-card-body" style="text-align:center;padding:25px 10px;">
                    <i class="fa fa-undo" style="font-size:30px;color:#ff5722;"></i>
                    <p style="font-size:24px;margin:10px 0 5px;" id="pendingRefunds">0</p>
                    <span style="color:#999;">待处理退款</span>
                </div>
            </div>
        </div>
    </div>

    <div class="layui-card">
        <div class="layui-card-header">最近订单</div>
        <div class="layui-card-body">
            <table id="recentOrders" lay-filter="recentOrders"></table>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'jquery'], function(){
    var table = layui.table;
    var $ = layui.jquery;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    $.get('/admin/onlinepay/api/dashboard/stats', function(res){
        if(res.code === 0){
            var d = res.data;
            $('#todayAmount').text(parseFloat(d.today_amount || 0).toFixed(2));
            $('#todayOrders').text(d.today_orders || 0);
            $('#successRate').text((parseFloat(d.today_success_rate || 0) * 100).toFixed(1) + '%');
            $('#pendingRefunds').text(d.pending_refunds || 0);
        }
    });

    table.render({
        elem: '#recentOrders',
        url: '/admin/onlinepay/api/orders',
        page: true,
        limit: 10,
        cols: [[
            {field: 'id', title: 'ID', width: 60, align: 'center'},
            {field: 'order_no', title: '订单号', minWidth: 180},
            {field: 'channel', title: '渠道', width: 90, align: 'center', templet: function(d){
                var map = {wechat:'微信',alipay:'支付宝',qqpay:'QQ钱包',unionpay:'银联'};
                return map[d.channel] || d.channel;
            }},
            {field: 'amount', title: '金额', width: 100, align: 'center'},
            {field: 'status', title: '状态', width: 90, align: 'center', templet: function(d){
                var map = {0:'待支付',1:'已支付',2:'已关闭',3:'已退款',4:'部分退款'};
                var colorMap = {0:'#1e9fff',1:'#16b777',2:'#999',3:'#ff5722',4:'#e6a23c'};
                return '<span style="color:'+colorMap[d.status]+'">'+map[d.status]+'</span>';
            }},
            {field: 'create_time', title: '创建时间', width: 170, align: 'center'}
        ]]
    });
});
</script>
</body>
</html>
