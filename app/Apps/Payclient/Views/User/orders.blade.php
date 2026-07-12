<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>我的订单</title>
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
            <form class="layui-form" lay-filter="orderFilter">
                <div class="layui-inline">
                    <select name="status">
                        <option value="">全部状态</option>
                        <option value="0">待支付</option>
                        <option value="1">已支付</option>
                        <option value="2">已关闭</option>
                        <option value="3">已退款</option>
                    </select>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-sm" lay-submit lay-filter="btnSearch"><i class="fa fa-search"></i> 搜索</button>
                </div>
            </form>
            <table id="orderTable" lay-filter="orderTable"></table>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery', 'layer'], function(){
    var table = layui.table;
    var form = layui.form;
    var $ = layui.jquery;
    var layer = layui.layer;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    var statusMap = {0:'待支付', 1:'已支付', 2:'已关闭', 3:'已退款'};
    var statusColorMap = {0:'#1e9fff', 1:'#16b777', 2:'#999', 3:'#ff5722'};
    var channelMap = {wechat:'微信', wechat_h5:'微信H5', alipay:'支付宝', alipay_h5:'支付宝H5', qqpay:'QQ钱包', unionpay:'银联', kuaishou:'快手', baidu:'百度', meituan:'美团', bestpay:'翼支付'};

    table.render({
        elem: '#orderTable',
        url: '/api/user/payclient/orders',
        page: true,
        limit: 15,
        cols: [[
            {field: 'id', title: 'ID', width: 60, align: 'center'},
            {field: 'out_trade_no', title: '订单号', minWidth: 180},
            {field: 'pay_method', title: '渠道', width: 100, align: 'center', templet: function(d){
                return channelMap[d.pay_method] || d.pay_method || '-';
            }},
            {field: 'amount', title: '金额', width: 100, align: 'center'},
            {field: 'status', title: '状态', width: 90, align: 'center', templet: function(d){
                return '<span style="color:' + (statusColorMap[d.status] || '#333') + '">' + (statusMap[d.status] || '-') + '</span>';
            }},
            {field: 'create_time', title: '创建时间', width: 170, align: 'center'},
            {title: '操作', width: 160, align: 'center', toolbar: '#rowToolbar'}
        ]],
        parseData: function(res) {
            return {
                code: res.code === 0 ? 0 : 1,
                msg: res.message || '',
                count: res.data && res.data.pagination ? res.data.pagination.total : 0,
                data: res.data ? res.data.items : []
            };
        }
    });

    form.on('submit(btnSearch)', function(data){
        table.reload('orderTable', {where: data.field, page: {curr: 1}});
        return false;
    });

    table.on('tool(orderTable)', function(obj){
        console.log('工具栏事件触发:', obj.event, obj.data);

        if(obj.event === 'detail'){
            $.get('/api/user/payclient/orders/' + obj.data.id, function(res){
                if(res.code !== 0){
                    layer.msg(res.message || '获取订单详情失败');
                    return;
                }
                var d = res.data;
                var html = '<table class="layui-table" lay-skin="line">'
                    + '<colgroup><col width="110"><col></colgroup>'
                    + '<tr><td>商户订单号</td><td>' + (d.out_trade_no || '-') + '</td></tr>'
                    + '<tr><td>支付渠道</td><td>' + (channelMap[d.pay_method] || d.pay_method || '-') + '</td></tr>'
                    + '<tr><td>商品描述</td><td>' + (d.subject || '-') + '</td></tr>'
                    + '<tr><td>订单金额</td><td>' + (d.amount || '-') + '</td></tr>'
                    + '<tr><td>实付金额</td><td>' + (d.real_amount || '-') + '</td></tr>'
                    + '<tr><td>状态</td><td><span style="color:' + (statusColorMap[d.status] || '#333') + '">' + (statusMap[d.status] || '-') + '</span></td></tr>'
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
        } else if(obj.event === 'refund'){
            var refundAmount = obj.data.real_amount || obj.data.amount || 0;
            layer.confirm('确定要申请退款吗？<br><span style="color:#ff5722;font-size:18px;font-weight:bold;">¥' + parseFloat(refundAmount).toFixed(2) + '</span>', {
                title: '申请退款',
                btn: ['确定退款', '取消']
            }, function(idx){
                layer.close(idx);
                var loadIdx = layer.load(1, {shade: [0.3,'#000']});
                $.ajax({
                    url: '/api/user/payclient/orders/' + obj.data.id + '/refund',
                    type: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    dataType: 'json',
                    success: function(res){
                        layer.close(loadIdx);
                        if(res.code === 0){
                            layer.msg('退款申请已提交', {icon: 1, time: 2000}, function(){
                                table.reload('orderTable', {page: {curr: 1}});
                            });
                        } else {
                            layer.alert(res.message || '退款申请失败', {icon: 2, title: '提示'});
                        }
                    },
                    error: function(xhr, status, error){
                        layer.close(loadIdx);
                        layer.alert('网络请求失败，请重试', {icon: 2, title: '错误'});
                    }
                });
            });
        }
    });
});
</script>

<script type="text/html" id="rowToolbar">
@verbatim
    <a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="detail">详情</a>
    {{# if(d.status == 1){ }}
    <a class="layui-btn layui-btn-xs layui-btn-warm" lay-event="refund">退款</a>
    {{# } }}
@endverbatim
</script>
</body>
</html>
