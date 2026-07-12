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
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">订单详情</div>
        <div class="layui-card-body">
            <table class="layui-table" lay-skin="line">
                <colgroup><col width="150"><col></colgroup>
                <tr><td>系统订单号</td><td>{{ $order->order_no }}</td></tr>
                <tr><td>商户订单号</td><td>{{ $order->out_trade_no }}</td></tr>
                <tr><td>支付渠道</td><td>{{ $order->channel }}</td></tr>
                <tr><td>支付方式</td><td>{{ $order->pay_method }}</td></tr>
                <tr><td>订单标题</td><td>{{ $order->subject }}</td></tr>
                <tr><td>订单金额</td><td>{{ $order->amount }}</td></tr>
                <tr><td>实付金额</td><td>{{ $order->real_amount ?? '-' }}</td></tr>
                <tr><td>渠道订单号</td><td>{{ $order->channel_order_no ?? '-' }}</td></tr>
                <tr><td>状态</td><td>{{ [0=>'待支付',1=>'已支付',2=>'已关闭',3=>'已退款',4=>'部分退款'][$order->status] ?? '-' }}</td></tr>
                <tr><td>客户端IP</td><td>{{ $order->client_ip ?? '-' }}</td></tr>
                <tr><td>支付时间</td><td>{{ $order->paid_at ?? '-' }}</td></tr>
                <tr><td>创建时间</td><td>{{ $order->create_time ?? '-' }}</td></tr>
            </table>
        </div>
    </div>

    @if($order->refunds->count() > 0)
    <div class="layui-card">
        <div class="layui-card-header">退款记录</div>
        <div class="layui-card-body">
            <table class="layui-table" lay-skin="line">
                <thead><tr><th>退款号</th><th>金额</th><th>原因</th><th>状态</th><th>时间</th></tr></thead>
                <tbody>
                @foreach($order->refunds as $refund)
                <tr>
                    <td>{{ $refund->refund_no }}</td>
                    <td>{{ $refund->refund_amount }}</td>
                    <td>{{ $refund->reason ?? '-' }}</td>
                    <td>{{ [0=>'待处理',1=>'退款中',2=>'已退款',3=>'退款失败'][$refund->status] ?? '-' }}</td>
                    <td>{{ $refund->create_time ?? '-' }}</td>
                </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['jquery'], function(){
    var $ = layui.jquery;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });
});
</script>
</body>
</html>
