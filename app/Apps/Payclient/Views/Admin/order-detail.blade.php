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
                <div class="detail-row"><div class="detail-label">服务端订单号：</div><div class="detail-value" id="orderNo">-</div></div>
                <div class="detail-row"><div class="detail-label">金额：</div><div class="detail-value" id="amount">-</div></div>
                <div class="detail-row"><div class="detail-label">实付金额：</div><div class="detail-value" id="realAmount">-</div></div>
            </div>
            <div class="layui-col-md6">
                <div class="detail-row"><div class="detail-label">支付方式：</div><div class="detail-value" id="payMethod">-</div></div>
                <div class="detail-row"><div class="detail-label">状态：</div><div class="detail-value" id="status">-</div></div>
                <div class="detail-row"><div class="detail-label">创建时间：</div><div class="detail-value" id="createTime">-</div></div>
                <div class="detail-row"><div class="detail-label">支付时间：</div><div class="detail-value" id="paidAt">-</div></div>
            </div>
        </div>
    </div>

    <div class="detail-card">
        <div class="card-title">操作</div>
        <div style="padding: 10px 0;">
            <button type="button" class="layui-btn layui-btn-sm layui-btn-warm" id="btnSync"><i class="fa fa-refresh"></i> 同步状态</button>
            <button type="button" class="layui-btn layui-btn-sm layui-btn-danger" id="btnClose" style="display:none;"><i class="fa fa-close"></i> 关闭订单</button>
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

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    var orderId = '{{ $id ?? 0 }}';
    var pathParts = window.location.pathname.split('/');
    if (!orderId || orderId === '0') {
        orderId = pathParts[pathParts.length - 1];
    }

    function loadDetail() {
        $.get('/admin/payclient/api/orders/' + orderId, function(res) {
            if (res.code === 0 && res.data) {
                var d = res.data;
                $('#outTradeNo').text(d.out_trade_no || '-');
                $('#orderNo').text(d.order_no || '-');
                $('#amount').text(d.amount || '-');
                $('#realAmount').text(d.real_amount || '-');

                var payMethodMap = {'wechat':'微信','alipay':'支付宝','qqpay':'QQ钱包','unionpay':'银联','kuaishou':'快手','baidu':'百度','meituan':'美团','bestpay':'翼支付'};
                $('#payMethod').text(payMethodMap[d.pay_method] || (d.pay_method || '-'));

                $('#createTime').text(d.create_time || '-');
                $('#paidAt').text(d.paid_at || '-');

                var statusMap = {0:'待支付', 1:'已支付', 2:'已关闭', 3:'已退款', 4:'部分退款'};
                var colorMap = {0:'layui-bg-blue', 1:'layui-bg-green', 2:'layui-bg-gray', 3:'layui-bg-orange', 4:''};
                var statusText = statusMap[d.status] || '未知';
                var statusColor = colorMap[d.status] || '';
                $('#status').html('<span class="layui-badge ' + statusColor + '">' + statusText + '</span>');

                if (d.status === 0) {
                    $('#btnClose').show();
                } else {
                    $('#btnClose').hide();
                }
            } else {
                layer.msg('订单不存在', {icon:2});
            }
        });
    }

    loadDetail();

    $('#btnSync').on('click', function() {
        var loadIdx = layer.load();
        $.ajax({
            url: '/admin/payclient/api/orders/' + orderId + '/sync',
            type: 'POST', dataType: 'json',
            success: function(res) {
                layer.close(loadIdx);
                if (res.code === 0) { layer.msg('同步成功', {icon:1}, function(){ loadDetail(); }); }
                else { layer.msg(res.message, {icon:2}); }
            },
            error: function() { layer.close(loadIdx); layer.msg('请求失败', {icon:2}); }
        });
    });

    $('#btnClose').on('click', function() {
        layer.confirm('确定关闭此订单？', {icon:3}, function(idx) {
            layer.close(idx);
            var loadIdx = layer.load();
            $.ajax({
                url: '/admin/payclient/api/orders/' + orderId + '/close',
                type: 'POST', dataType: 'json',
                success: function(res) {
                    layer.close(loadIdx);
                    if (res.code === 0) { layer.msg('关闭成功', {icon:1}, function(){ loadDetail(); }); }
                    else { layer.msg(res.message, {icon:2}); }
                },
                error: function() { layer.close(loadIdx); layer.msg('请求失败', {icon:2}); }
            });
        });
    });

    $('#btnBack').on('click', function() {
        var index = parent.layer.getFrameIndex(window.name);
        parent.layer.close(index);
    });
});
</script>
</body>
</html>
