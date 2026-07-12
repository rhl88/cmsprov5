<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>退款详情</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
        <div class="layui-card-body">
            <table class="layui-table" lay-skin="line">
                <colgroup><col width="150"><col></colgroup>
                <tr><td>退款号</td><td>{{ $refund->refund_no }}</td></tr>
                <tr><td>原订单号</td><td>{{ $refund->order->order_no ?? '-' }}</td></tr>
                <tr><td>支付渠道</td><td>{{ $refund->channel }}</td></tr>
                <tr><td>退款金额</td><td>{{ $refund->refund_amount }}</td></tr>
                <tr><td>原订单金额</td><td>{{ $refund->total_amount }}</td></tr>
                <tr><td>退款原因</td><td>{{ $refund->reason ?? '-' }}</td></tr>
                <tr><td>渠道退款号</td><td>{{ $refund->channel_refund_no ?? '-' }}</td></tr>
                <tr><td>状态</td><td>{{ [0=>'待处理',1=>'退款中',2=>'已退款',3=>'退款失败'][$refund->status] ?? '-' }}</td></tr>
                <tr><td>退款完成时间</td><td>{{ $refund->refunded_at ?? '-' }}</td></tr>
                <tr><td>创建时间</td><td>{{ $refund->create_time ?? '-' }}</td></tr>
            </table>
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
