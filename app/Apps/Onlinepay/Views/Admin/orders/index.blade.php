<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>订单管理</title>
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
            <form class="layui-form" lay-filter="orderSearch">
                <div class="layui-inline">
                    <input type="text" name="order_no" placeholder="订单号" class="layui-input" style="width:180px;">
                </div>
                <div class="layui-inline">
                    <input type="text" name="out_trade_no" placeholder="商户订单号" class="layui-input" style="width:180px;">
                </div>
                <div class="layui-inline">
                    <select name="channel">
                        <option value="">全部渠道</option>
                        <option value="wechat">微信支付</option>
                        <option value="alipay">支付宝</option>
                        <option value="qqpay">QQ钱包</option>
                        <option value="unionpay">银联支付</option>
                    </select>
                </div>
                <div class="layui-inline">
                    <select name="status">
                        <option value="">全部状态</option>
                        <option value="0">待支付</option>
                        <option value="1">已支付</option>
                        <option value="2">已关闭</option>
                        <option value="3">已退款</option>
                        <option value="4">部分退款</option>
                        <option value="5">退款中</option>
                    </select>
                </div>
                <div class="layui-inline">
                    <input type="text" name="start_date" id="startDate" placeholder="开始日期" class="layui-input" style="width:130px;">
                </div>
                <div class="layui-inline">
                    <input type="text" name="end_date" id="endDate" placeholder="结束日期" class="layui-input" style="width:130px;">
                </div>
                <div class="layui-inline">
                    <button class="layui-btn" lay-submit lay-filter="search"><i class="fa fa-search"></i> 搜索</button>
                    <button type="reset" class="layui-btn layui-btn-primary"><i class="fa fa-refresh"></i> 重置</button>
                </div>
            </form>
        </div>
    </div>

    <div class="layui-card">
        <div class="layui-card-body">
            <table id="orderTable" lay-filter="orderTable"></table>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'laydate', 'jquery'], function(){
    var table = layui.table;
    var form = layui.form;
    var laydate = layui.laydate;
    var $ = layui.jquery;

    laydate.render({elem: '#startDate'});
    laydate.render({elem: '#endDate'});

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    table.render({
        elem: '#orderTable',
        url: '/admin/onlinepay/api/orders',
        page: true,
        limit: 15,
        cols: [[
            {type: 'checkbox'},
            {field: 'id', title: 'ID', width: 60, align: 'center'},
            {field: 'order_no', title: '订单号', minWidth: 180},
            {field: 'out_trade_no', title: '商户订单号', minWidth: 180},
            {field: 'channel', title: '渠道', width: 90, align: 'center', templet: function(d){
                var map = {wechat:'微信',alipay:'支付宝',qqpay:'QQ钱包',unionpay:'银联'};
                return map[d.channel] || d.channel;
            }},
            {field: 'amount', title: '金额', width: 100, align: 'center'},
            {field: 'real_amount', title: '实付金额', width: 100, align: 'center'},
            {field: 'status', title: '状态', width: 90, align: 'center', templet: function(d){
                var map = {0:'待支付',1:'已支付',2:'已关闭',3:'已退款',4:'部分退款',5:'退款中'};
                var colorMap = {0:'#1e9fff',1:'#16b777',2:'#999',3:'#ff5722',4:'#e6a23c',5:'#9915ea'};
                return '<span style="color:'+colorMap[d.status]+'">'+map[d.status]+'</span>';
            }},
            {field: 'create_time', title: '创建时间', width: 170, align: 'center'},
            {title: '操作', width: 160, align: 'center', toolbar: '#orderBar'}
        ]]
    });

    table.on('tool(orderTable)', function(obj){
        if(obj.event === 'detail'){
            layer.open({type:2, title:'订单详情', area:['800px','600px'], content:'/admin/onlinepay/orders/'+obj.data.id});
        }
        if(obj.event === 'close' && obj.data.status === 0){
            layer.confirm('确定关闭此订单？', function(idx){
                $.ajax({url:'/admin/onlinepay/api/orders/'+obj.data.id+'/close', type:'PUT', success:function(res){
                    if(res.code===0){layer.msg('关闭成功');table.reload('orderTable');}else{layer.msg(res.message);}
                    layer.close(idx);
                }});
            });
        }
        if(obj.event === 'refund' && (obj.data.status === 1 || obj.data.status === 4 || obj.data.status === 5)){
            var maxAmount = parseFloat(obj.data.refundable_amount) || 0;
            if(maxAmount <= 0){
                layer.msg('该订单无可退余额');
                return;
            }
            var html = '<form class="layui-form" lay-filter="refundForm" style="padding:20px 30px 0;">'
                + '<div class="layui-form-item"><label class="layui-form-label">订单号</label><div class="layui-input-block"><input type="text" class="layui-input" value="'+obj.data.order_no+'" disabled></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label">订单金额</label><div class="layui-input-block"><input type="text" class="layui-input" value="'+obj.data.amount+'" disabled></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label">退款金额</label><div class="layui-input-block"><input type="number" name="refund_amount" class="layui-input" step="0.01" min="0.01" max="'+maxAmount+'" value="'+maxAmount+'" required lay-verify="required"></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label">退款原因</label><div class="layui-input-block"><textarea name="reason" class="layui-textarea" placeholder="请输入退款原因"></textarea></div></div>'
                + '<div class="layui-form-item" style="text-align:center;margin-top:20px;"><button type="button" class="layui-btn" id="submitRefund">确认退款</button></div>'
                + '</form>';
            layer.open({
                type: 1,
                title: '申请退款',
                area: ['500px', '420px'],
                content: html,
                success: function(layero){
                    layero.find('#submitRefund').on('click', function(){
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
                        layer.confirm('确定对该订单退款 '+refundAmount+' 元？', function(confirmIdx){
                            $.ajax({
                                url: '/admin/onlinepay/api/refunds',
                                type: 'POST',
                                contentType: 'application/json',
                                data: JSON.stringify({order_id: obj.data.id, refund_amount: refundAmount, reason: reason}),
                                success: function(res){
                                    if(res.code === 0){
                                        layer.msg('退款申请已提交');
                                        table.reload('orderTable');
                                        layer.closeAll();
                                    } else {
                                        layer.msg(res.message || '退款失败');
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

    form.on('submit(search)', function(data){
        table.reload('orderTable', {where: data.field, page: {curr: 1}});
        return false;
    });
});
</script>

<script type="text/html" id="orderBar">
@verbatim
    <a class="layui-btn layui-btn-xs" lay-event="detail">详情</a>
    {{# if(d.status === 0){ }}
    <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="close">关闭</a>
    {{# } }}
    {{# if(d.status === 1 || d.status === 4 || d.status === 5){ }}
    <a class="layui-btn layui-btn-xs layui-btn-warm" lay-event="refund">退款</a>
    {{# } }}
@endverbatim
</script>
</body>
</html>
