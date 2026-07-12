<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>订单详情</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .detail-card { background: #fff; border-radius: 4px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); padding: 20px; margin-bottom: 15px; }
        .detail-card .card-title { font-size: 16px; font-weight: 600; color: #333; border-bottom: 1px solid #eee; padding-bottom: 10px; margin-bottom: 15px; }
        .detail-row { display: flex; line-height: 2; }
        .detail-row .detail-label { width: 120px; color: #999; text-align: right; padding-right: 15px; flex-shrink: 0; }
        .detail-row .detail-value { color: #333; flex: 1; word-break: break-all; }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="detail-card">
        <div class="card-title">订单基本信息</div>
        <div class="layui-row layui-col-space15">
            <div class="layui-col-md6">
                <div class="detail-row"><div class="detail-label">商户订单号：</div><div class="detail-value" id="outTradeNo">-</div></div>
                <div class="detail-row"><div class="detail-label">金额：</div><div class="detail-value" id="amount">-</div></div>
                <div class="detail-row"><div class="detail-label">实付金额：</div><div class="detail-value" id="realAmount">-</div></div>
            </div>
            <div class="layui-col-md6">
                <div class="detail-row"><div class="detail-label">支付方式：</div><div class="detail-value" id="payMethod">-</div></div>
                <div class="detail-row"><div class="detail-label">状态：</div><div class="detail-value" id="status">-</div></div>
            </div>
        </div>
    </div>

    <div class="detail-card">
        <div class="card-title">时间信息</div>
        <div class="layui-row layui-col-space15">
            <div class="layui-col-md6">
                <div class="detail-row"><div class="detail-label">创建时间：</div><div class="detail-value" id="createTime">-</div></div>
            </div>
            <div class="layui-col-md6">
                <div class="detail-row"><div class="detail-label">支付时间：</div><div class="detail-value" id="paidAt">-</div></div>
            </div>
        </div>
    </div>

    <div class="detail-card">
        <div class="card-title">操作</div>
        <div style="padding: 10px 0;">
            <button type="button" class="layui-btn layui-btn-sm layui-btn-primary" id="btnBack"><i class="fa fa-arrow-left"></i> 返回列表</button>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['jquery', 'layer'], function(){
    var $ = layui.jquery,
        layer = layui.layer;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    var pathParts = window.location.pathname.split('/');
    var orderId = pathParts[pathParts.length - 1];

    $.get('/api/user/payclient/orders?limit=1&keyword=' + orderId, function(res) {
        if (res.code === 0 && res.data && res.data.items && res.data.items.length > 0) {
            var d = res.data.items[0];
            $('#outTradeNo').text(d.out_trade_no || '-');
            $('#amount').text(d.amount || '-');
            $('#realAmount').text(d.real_amount || '-');
            $('#payMethod').text(d.pay_method || '-');
            $('#createTime').text(d.create_time || '-');
            $('#paidAt').text(d.paid_at || '-');

            var statusMap = {0:'待支付', 1:'已支付', 2:'已关闭', 3:'已退款', 4:'部分退款'};
            var colorMap = {0:'layui-bg-blue', 1:'layui-bg-green', 2:'layui-bg-gray', 3:'layui-bg-orange', 4:''};
            var statusText = statusMap[d.status] || '未知';
            var statusColor = colorMap[d.status] || '';
            $('#status').html('<span class="layui-badge ' + statusColor + '">' + statusText + '</span>');
        } else {
            layer.msg('订单不存在', {icon:2});
        }
    });

    $('#btnBack').on('click', function() {
        parent.PearAdmin.changePage({
            id: 'payclient_orders',
            title: '我的订单',
            url: '/user/payclient/orders',
            type: '_iframe',
            close: true
        });
    });
});
</script>
</body>
</html>
