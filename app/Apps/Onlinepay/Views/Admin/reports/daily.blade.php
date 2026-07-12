<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>日报统计</title>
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
            <form class="layui-form" lay-filter="reportSearch">
                <div class="layui-inline">
                    <input type="text" name="start_date" id="startDate" placeholder="开始日期" class="layui-input" style="width:130px;">
                </div>
                <div class="layui-inline">
                    <input type="text" name="end_date" id="endDate" placeholder="结束日期" class="layui-input" style="width:130px;">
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
                    <button class="layui-btn" lay-submit lay-filter="search"><i class="fa fa-search"></i> 查询</button>
                </div>
            </form>
        </div>
    </div>

    <div class="layui-card">
        <div class="layui-card-body">
            <table id="statTable" lay-filter="statTable"></table>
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
        elem: '#statTable',
        url: '/admin/onlinepay/api/reports/daily',
        page: true,
        limit: 15,
        cols: [[
            {field: 'stat_date', title: '日期'},
            {field: 'channel', title: '渠道', templet: function(d){
                var map = {wechat:'微信',alipay:'支付宝',qqpay:'QQ钱包',unionpay:'银联'};
                return map[d.channel] || d.channel;
            }},
            {field: 'total_orders', title: '总订单数', align: 'center'},
            {field: 'paid_orders', title: '成功订单数', align: 'center'},
            {field: 'total_amount', title: '总金额', align: 'center'},
            {field: 'paid_amount', title: '成功金额', align: 'center'},
            {field: 'refund_amount', title: '退款金额', align: 'center'}
        ]]
    });

    form.on('submit(search)', function(data){
        table.reload('statTable', {where: data.field, page: {curr: 1}});
        return false;
    });
});
</script>
</body>
</html>
