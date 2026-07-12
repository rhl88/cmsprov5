<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>日报表</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <script src="{{ asset('CmsProUi/component/pear/module/extends/echarts.js') }}"></script>
    <style>
        .summary-card { text-align: center; padding: 20px; border-radius: 4px; background: #fff; box-shadow: 0 1px 4px rgba(0,0,0,0.08); }
        .summary-card .summary-value { font-size: 24px; font-weight: 600; }
        .summary-card .summary-label { font-size: 13px; color: #999; margin-top: 5px; }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-body">
            <form class="layui-form" lay-filter="reportFilter">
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
                        <button class="layui-btn layui-btn-sm layui-btn-normal" id="btnExport"><i class="fa fa-download"></i> 导出</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="layui-row layui-col-space15" style="margin-bottom:15px;">
        <div class="layui-col-md3">
            <div class="summary-card">
                <div class="summary-value" id="totalAmount">0.00</div>
                <div class="summary-label">总交易额</div>
            </div>
        </div>
        <div class="layui-col-md3">
            <div class="summary-card">
                <div class="summary-value" id="totalOrders">0</div>
                <div class="summary-label">总订单数</div>
            </div>
        </div>
        <div class="layui-col-md3">
            <div class="summary-card">
                <div class="summary-value" id="totalSuccess">0</div>
                <div class="summary-label">成功订单数</div>
            </div>
        </div>
        <div class="layui-col-md3">
            <div class="summary-card">
                <div class="summary-value" id="avgRate">0%</div>
                <div class="summary-label">平均成功率</div>
            </div>
        </div>
    </div>

    <div class="layui-card" style="margin-bottom:15px;">
        <div class="layui-card-header">趋势图表</div>
        <div class="layui-card-body">
            <div id="trendChart" style="width:100%;height:350px;"></div>
        </div>
    </div>

    <div class="layui-card">
        <div class="layui-card-header">明细数据</div>
        <div class="layui-card-body">
            <table id="daily-table" lay-filter="daily-table"></table>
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

    var trendChart = null;
    if (typeof echarts !== 'undefined') {
        trendChart = echarts.init(document.getElementById('trendChart'));
    }

    table.render({
        elem: '#daily-table',
        url: '/admin/payment/api/reports/daily',
        cols: [[
            { title: '日期', field: 'date', width: 120, sort: true },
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
        $.get('/admin/payment/api/reports/daily', {
            start_date: startDate, end_date: endDate, project_id: projectId || ''
        }, function(res) {
            if (res.code === 0 && res.data) {
                var items = res.data.items || [];
                var dates = [], amounts = [], counts = [];
                items.forEach(function(item) {
                    dates.push(item.date);
                    amounts.push(parseFloat(item.total_amount || 0));
                    counts.push(parseInt(item.success_count || 0));
                });
                if (trendChart) {
                    trendChart.setOption({
                        tooltip: { trigger: 'axis' },
                        legend: { data: ['交易额', '成功数'] },
                        xAxis: { type: 'category', data: dates },
                        yAxis: [
                            { type: 'value', name: '交易额' },
                            { type: 'value', name: '成功数' }
                        ],
                        series: [
                            { name: '交易额', type: 'bar', data: amounts, yAxisIndex: 0 },
                            { name: '成功数', type: 'line', data: counts, yAxisIndex: 1, smooth: true }
                        ]
                    });
                }

                var summary = res.data.summary || {};
                $('#totalAmount').text(parseFloat(summary.total_amount || 0).toFixed(2));
                $('#totalOrders').text(summary.total_orders || 0);
                $('#totalSuccess').text(summary.total_success || 0);
                $('#avgRate').text((summary.avg_success_rate || 0) + '%');
            }
        });
    }

    form.on('submit(btnSearch)', function(data) {
        var field = data.field;
        var dates = (field.date_range || '').split(' - ');
        if (dates.length === 2) {
            table.reload('daily-table', { where: { start_date: dates[0], end_date: dates[1], project_id: field.project_id }, page: {curr:1} });
            loadChartData(dates[0], dates[1], field.project_id);
        }
        return false;
    });

    $('#btnExport').on('click', function() {
        var dateRange = $('#dateRange').val();
        var projectId = $('#filterProject').val();
        var dates = (dateRange || '').split(' - ');
        if (dates.length !== 2) { layer.msg('请选择日期范围', {icon:2}); return; }
        window.location.href = '/admin/payment/api/reports/export?start_date=' + dates[0] + '&end_date=' + dates[1] + '&project_id=' + (projectId || '');
    });

    table.on('toolbar(daily-table)', function(obj) {
        if (obj.event === 'refresh') {
            table.reload('daily-table');
        }
    });

    window.addEventListener('resize', function() { if (trendChart) trendChart.resize(); });
});
</script>
</body>
</html>
