<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>渠道分析</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <script src="{{ asset('CmsProUi/component/echarts/echarts.min.js') }}"></script>
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-body">
            <form class="layui-form" lay-filter="channelReportFilter">
                <div class="layui-form-item layui-inline-group">
                    <div class="layui-inline">
                        <label class="layui-form-label">日期范围</label>
                        <div class="layui-input-inline" style="width:240px;">
                            <input type="text" name="date_range" id="dateRange" placeholder="开始日期 - 结束日期" class="layui-input" lay-verify="required">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">项目</label>
                        <div class="layui-input-inline" style="width:140px;">
                            <select name="project_id" id="filterProject">
                                <option value="">全部项目</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <button class="layui-btn layui-btn-sm" lay-submit lay-filter="btnSearch"><i class="fa fa-search"></i> 查询</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="layui-card" style="margin-bottom:15px;">
        <div class="layui-card-header">渠道对比</div>
        <div class="layui-card-body">
            <div class="layui-row layui-col-space15">
                <div class="layui-col-md6">
                    <div id="amountChart" style="width:100%;height:350px;"></div>
                </div>
                <div class="layui-col-md6">
                    <div id="countChart" style="width:100%;height:350px;"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="layui-card">
        <div class="layui-card-header">渠道明细</div>
        <div class="layui-card-body">
            <table id="channel-table" lay-filter="channel-table"></table>
        </div>
    </div>
</div>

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

    $.get('/admin/payment/api/projects/simple', function(res) {
        if (res.code === 0) {
            (res.data || []).forEach(function(p) {
                $('#filterProject').append('<option value="'+p.id+'">'+p.name+'</option>');
            });
            form.render('select');
        }
    });

    var amountChart = echarts.init(document.getElementById('amountChart'));
    var countChart = echarts.init(document.getElementById('countChart'));

    table.render({
        elem: '#channel-table',
        url: '/admin/payment/api/reports/channel',
        cols: [[
            { title: '渠道', field: 'channel_name', width: 120 },
            { title: '订单数', field: 'order_count', align: 'center', width: 100 },
            { title: '成功数', field: 'success_count', align: 'center', width: 100 },
            { title: '交易额', field: 'total_amount', align: 'center', width: 120 },
            { title: '成功率', field: 'success_rate', align: 'center', width: 100 },
            { title: '退款数', field: 'refund_count', align: 'center', width: 100 },
            { title: '退款额', field: 'refund_amount', align: 'center', width: 120 }
        ]],
        skin: false,
        page: { layout: ['count','prev','page','next','limit'], groups: 5, limit: 15, limits: [10,15,30,50] },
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

    function loadChartData(startDate, endDate, projectId) {
        $.get('/admin/payment/api/reports/channel', {
            start_date: startDate, end_date: endDate, project_id: projectId || ''
        }, function(res) {
            if (res.code === 0 && res.data) {
                var items = res.data.items || [];
                var names = [], amounts = [], counts = [];
                items.forEach(function(item) {
                    names.push(item.channel_name);
                    amounts.push(parseFloat(item.total_amount || 0));
                    counts.push(parseInt(item.success_count || 0));
                });
                amountChart.setOption({
                    title: { text: '渠道交易额对比', left: 'center' },
                    tooltip: { trigger: 'axis' },
                    xAxis: { type: 'category', data: names },
                    yAxis: { type: 'value', name: '交易额' },
                    series: [{ type: 'bar', data: amounts, itemStyle: { color: '#1e9fff' } }]
                });
                countChart.setOption({
                    title: { text: '渠道成功订单数对比', left: 'center' },
                    tooltip: { trigger: 'axis' },
                    xAxis: { type: 'category', data: names },
                    yAxis: { type: 'value', name: '订单数' },
                    series: [{ type: 'bar', data: counts, itemStyle: { color: '#16b777' } }]
                });
            }
        });
    }

    form.on('submit(btnSearch)', function(data) {
        var field = data.field;
        var dates = (field.date_range || '').split(' - ');
        if (dates.length === 2) {
            table.reload('channel-table', { where: { start_date: dates[0], end_date: dates[1], project_id: field.project_id }, page: {curr:1} });
            loadChartData(dates[0], dates[1], field.project_id);
        }
        return false;
    });

    table.on('toolbar(channel-table)', function(obj) {
        if (obj.event === 'refresh') {
            table.reload('channel-table');
        }
    });

    window.addEventListener('resize', function() {
        amountChart.resize();
        countChart.resize();
    });
});
</script>
</body>
</html>
