<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>支付记录</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">支付记录</div>
        <div class="layui-card-body">
            <form class="layui-form" lay-filter="userOrderSearch">
                <div class="layui-inline">
                    <select name="status">
                        <option value="">全部状态</option>
                        <option value="0">待支付</option>
                        <option value="1">已支付</option>
                        <option value="2">已关闭</option>
                        <option value="3">已退款</option>
                        <option value="5">退款中</option>
                    </select>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn" lay-submit lay-filter="search"><i class="fa fa-search"></i> 搜索</button>
                </div>
            </form>
            <table id="orderTable" lay-filter="orderTable"></table>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery'], function(){
    var table = layui.table;
    var form = layui.form;
    var $ = layui.jquery;
    var userRefundEnabled = {{ $userRefundEnabled ? 'true' : 'false' }};

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    table.render({
        elem: '#orderTable',
        url: '/api/user/onlinepay/orders',
        page: true,
        limit: 15,
        cols: [[
            {field: 'id', title: 'ID', width: 60, align: 'center'},
            {field: 'order_no', title: '订单号', minWidth: 180},
            {field: 'channel', title: '渠道', width: 90, align: 'center', templet: function(d){
                var map = {wechat:'微信',alipay:'支付宝',qqpay:'QQ钱包',unionpay:'银联',kuaishou:'快手',baidu:'百度',meituan:'美团',bestpay:'翼支付'};
                return map[d.channel] || d.channel;
            }},
            {field: 'amount', title: '金额', width: 100, align: 'center'},
            {field: 'status', title: '状态', width: 90, align: 'center', templet: function(d){
                var map = {0:'待支付',1:'已支付',2:'已关闭',3:'已退款',4:'部分退款',5:'退款中'};
                var colorMap = {0:'#1e9fff',1:'#16b777',2:'#999',3:'#ff5722',4:'#e6a23c',5:'#9915ea'};
                return '<span style="color:'+colorMap[d.status]+'">'+map[d.status]+'</span>';
            }},
            {field: 'create_time', title: '创建时间', width: 170, align: 'center'},
            {title: '操作', width: userRefundEnabled ? 120 : 80, align: 'center', toolbar: '#rowToolbar'}
        ]]
    });

    form.on('submit(search)', function(data){
        table.reload('orderTable', {where: data.field, page: {curr: 1}});
        return false;
    });

    table.on('tool(orderTable)', function(obj){
        if(obj.event === 'detail'){
            $.get('/api/user/onlinepay/orders/' + obj.data.id, function(res){
                if(res.code !== 0){
                    layer.msg(res.message || '获取订单详情失败');
                    return;
                }
                var d = res.data;
                var statusColorMap = {0:'#1e9fff',1:'#16b777',2:'#999',3:'#ff5722',4:'#e6a23c',5:'#9915ea'};
                var html = '<table class="layui-table" lay-skin="line">'
                    + '<colgroup><col width="110"><col></colgroup>'
                    + '<tr><td>系统订单号</td><td>' + (d.order_no || '-') + '</td></tr>'
                    + '<tr><td>商户订单号</td><td>' + (d.out_trade_no || '-') + '</td></tr>'
                    + '<tr><td>支付渠道</td><td>' + (d.channel || '-') + '</td></tr>'
                    + '<tr><td>商品描述</td><td>' + (d.subject || '-') + '</td></tr>'
                    + '<tr><td>订单金额</td><td>' + (d.amount || '-') + '</td></tr>'
                    + '<tr><td>实付金额</td><td>' + (d.real_amount || '-') + '</td></tr>'
                    + '<tr><td>状态</td><td><span style="color:' + (statusColorMap[d.status_code] || '#333') + '">' + (d.status || '-') + '</span></td></tr>'
                    + '<tr><td>支付时间</td><td>' + (d.paid_at || '-') + '</td></tr>'
                    + '<tr><td>创建时间</td><td>' + (d.create_time || '-') + '</td></tr>'
                    + '</table>';
                layer.open({
                    type: 1,
                    title: '订单详情',
                    area: ['500px', '420px'],
                    shadeClose: true,
                    content: html
                });
            });
        }
        if(obj.event === 'refund' && userRefundEnabled && (obj.data.status === 1 || obj.data.status === 4 || obj.data.status === 5)){
            var maxAmount = parseFloat(obj.data.refundable_amount) || 0;
            if(maxAmount <= 0){
                layer.msg('该订单无可退余额');
                return;
            }
            var html = '<form class="layui-form" lay-filter="userRefundForm" style="padding:20px 30px 0;">'
                + '<div class="layui-form-item"><label class="layui-form-label">订单号</label><div class="layui-input-block"><input type="text" class="layui-input" value="'+obj.data.order_no+'" disabled></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label">订单金额</label><div class="layui-input-block"><input type="text" class="layui-input" value="'+obj.data.amount+'" disabled></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label">退款金额</label><div class="layui-input-block"><input type="number" name="refund_amount" class="layui-input" step="0.01" min="0.01" max="'+maxAmount+'" value="'+maxAmount+'" required lay-verify="required"></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label">退款原因</label><div class="layui-input-block"><textarea name="reason" class="layui-textarea" placeholder="请输入退款原因（选填）"></textarea></div></div>'
                + '<div class="layui-form-item" style="text-align:center;margin-top:20px;"><button type="button" class="layui-btn" id="submitUserRefund">提交退款申请</button></div>'
                + '</form>';
            layer.open({
                type: 1,
                title: '申请退款',
                area: ['500px', '420px'],
                content: html,
                success: function(layero){
                    layero.find('#submitUserRefund').on('click', function(){
                        var refundAmount = layero.find('[name="refund_amount"]').val();
                        var reason = layero.find('[name="reason"]').val();
                        if(!refundAmount || parseFloat(refundAmount) <= 0){
                            layer.msg('请输入有效的退款金额');
                            return;
                        }
                        if(parseFloat(refundAmount) > maxAmount){
                            layer.msg('退款金额不能超过 ' + maxAmount + ' 元');
                            return;
                        }
                        layer.confirm('确定申请退款 '+refundAmount+' 元？', function(confirmIdx){
                            $.ajax({
                                url: '/api/user/onlinepay/orders/' + obj.data.id + '/refund',
                                type: 'POST',
                                contentType: 'application/json',
                                data: JSON.stringify({refund_amount: refundAmount, reason: reason}),
                                success: function(res){
                                    if(res.code === 0){
                                        layer.msg('退款申请已提交');
                                        table.reload('orderTable');
                                        layer.closeAll();
                                    } else {
                                        layer.msg(res.message || '退款申请失败');
                                    }
                                    layer.close(confirmIdx);
                                }
                            });
                        });
                    });
                }
            });
        }
    });
});
</script>

<script type="text/html" id="rowToolbar">
@verbatim
    <a class="layui-btn layui-btn-xs" lay-event="detail">详情</a>
@endverbatim
@if($userRefundEnabled)
@verbatim
    {{# if(d.status === 1 || d.status === 4 || d.status === 5){ }}
    <a class="layui-btn layui-btn-xs layui-btn-warm" lay-event="refund">退款</a>
    {{# } }}
@endverbatim
@endif
</script>
</body>
</html>
