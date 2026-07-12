<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>蜘蛛统计 - 访问统计</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">
            <span>蜘蛛统计</span>
            <div class="layui-inline" style="float:right;">
                <div class="layui-input-inline" style="width:130px;">
                    <input type="text" id="startDate" placeholder="开始日期" class="layui-input">
                </div>
                <div class="layui-input-inline" style="width:130px;">
                    <input type="text" id="endDate" placeholder="结束日期" class="layui-input">
                </div>
                <button class="layui-btn layui-btn-sm" id="btnQuery"><i class="fa fa-search"></i> 查询</button>
            </div>
        </div>
        <div class="layui-card-body">
            <div class="layui-row layui-col-space15">
                <div class="layui-col-md6">
                    <div class="layui-card">
                        <div class="layui-card-header">蜘蛛访问趋势</div>
                        <div class="layui-card-body">
                            <div id="trendChart" style="height:300px;"></div>
                        </div>
                    </div>
                </div>
                <div class="layui-col-md6">
                    <div class="layui-card">
                        <div class="layui-card-header">蜘蛛类型分布</div>
                        <div class="layui-card-body">
                            <div id="pieChart" style="height:300px;"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="layui-card" style="margin-top:15px;">
                <div class="layui-card-header">蜘蛛排行</div>
                <div class="layui-card-body">
                    <table id="spiderRankTable" lay-filter="spiderRankTable"></table>
                </div>
            </div>

            <div class="layui-card" style="margin-top:15px;">
                <div class="layui-card-header">
                    <span>最近访问记录</span>
                    <div class="layui-input-inline" style="width:160px;float:right;">
                        <select id="spiderFilter" class="layui-input">
                            <option value="">全部蜘蛛</option>
                        </select>
                    </div>
                </div>
                <div class="layui-card-body">
                    <table id="spiderVisitTable" lay-filter="spiderVisitTable"></table>
                </div>
            </div>
        </div>
    </div>
</div>

<script type="text/html" id="urlTpl">
@verbatim
{{# if(d.url){ }}
<a href="{{ d.url }}" target="_blank" style="color:#1e9fff;">{{ d.url }}</a>
{{# } else { }}
{{ d.path }}
{{# } }}
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script src="{{ asset('apps/cmspro.sitestat/js/echarts.min.js') }}"></script>
<script>
layui.use(['table', 'laydate', 'jquery'], function(){
    var table = layui.table;
    var laydate = layui.laydate;
    var $ = layui.jquery;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    laydate.render({ elem: '#startDate', value: new Date(new Date().getTime() - 30*24*3600*1000) });
    laydate.render({ elem: '#endDate', value: new Date() });

    var trendChart = echarts.init(document.getElementById('trendChart'));
    var pieChart = echarts.init(document.getElementById('pieChart'));

    function loadData() {
        var startDate = $('#startDate').val();
        var endDate = $('#endDate').val();

        $.get('/admin/cmspro/sitestat/api/spider', {
            start_date: startDate,
            end_date: endDate
        }, function(res) {
            if (res.code === 0) {
                var d = res.data;

                // 趋势图
                var dates = d.daily_trend.map(function(i){ return i.date; });
                var visits = d.daily_trend.map(function(i){ return i.visit_count; });
                var ips = d.daily_trend.map(function(i){ return i.ip_count; });

                trendChart.setOption({
                    tooltip: { trigger: 'axis' },
                    legend: { data: ['访问次数', 'IP数'] },
                    grid: { left: '3%', right: '4%', bottom: '3%', containLabel: true },
                    xAxis: { type: 'category', data: dates, axisLabel: { rotate: 30 } },
                    yAxis: { type: 'value' },
                    series: [
                        { name: '访问次数', type: 'line', data: visits, smooth: true, areaStyle: { opacity: 0.1 } },
                        { name: 'IP数', type: 'line', data: ips, smooth: true, areaStyle: { opacity: 0.1 } }
                    ]
                });

                // 饼图
                var pieData = d.by_spider.map(function(i){
                    return { name: i.spider_name, value: i.visit_count };
                });
                pieChart.setOption({
                    tooltip: { trigger: 'item', formatter: '{b}: {c} ({d}%)' },
                    series: [{
                        type: 'pie',
                        radius: ['40%', '70%'],
                        data: pieData,
                        emphasis: { itemStyle: { shadowBlur: 10, shadowOffsetX: 0, shadowColor: 'rgba(0,0,0,0.5)' } }
                    }]
                });

                // 蜘蛛排行表
                table.render({
                    elem: '#spiderRankTable',
                    data: d.by_spider,
                    cols: [[
                        {type: 'numbers', title: '#'},
                        {field: 'spider_name', title: '蜘蛛名称'},
                        {field: 'visit_count', title: '访问次数', sort: true},
                        {field: 'ip_count', title: 'IP数', sort: true}
                    ]],
                    page: true,
                    limit: 10
                });

                // 填充蜘蛛筛选下拉框
                var $spiderFilter = $('#spiderFilter');
                var currentVal = $spiderFilter.val();
                $spiderFilter.empty().append('<option value="">全部蜘蛛</option>');
                d.by_spider.forEach(function(item){
                    $spiderFilter.append('<option value="' + item.spider_name + '">' + item.spider_name + '</option>');
                });
                if (currentVal) {
                    $spiderFilter.val(currentVal);
                }
            }
        });
    }

    // 下拉框变化时重新加载访问记录（原生 select change 事件）
    $('#spiderFilter').on('change', function(){
        table.reload('spiderVisitTable', {
            where: {
                start_date: $('#startDate').val(),
                end_date: $('#endDate').val(),
                spider_name: $(this).val()
            },
            page: { curr: 1 }
        });
    });

    loadData();

    // 最近访问记录表格只渲染一次（后端分页）
    table.render({
        elem: '#spiderVisitTable',
        url: '/admin/cmspro/sitestat/api/spider/visits',
        where: {
            start_date: $('#startDate').val(),
            end_date: $('#endDate').val(),
            spider_name: ''
        },
        page: true,
        limits: [10, 20, 50, 100],
        limit: 20,
        cols: [[
            {field: 'spider_name', title: '蜘蛛'},
            {field: 'ip', title: 'IP'},
            {field: 'path', title: '页面', templet: '#urlTpl'},
            {field: 'user_agent', title: 'UA'},
            {field: 'create_time', title: '访问时间'}
        ]],
        parseData: function(res) {
            return {
                code: res.code,
                msg: '',
                count: res.data.total,
                data: res.data.list
            };
        }
    });

    $('#btnQuery').on('click', function() {
        loadData();
        table.reload('spiderVisitTable', {
            where: {
                start_date: $('#startDate').val(),
                end_date: $('#endDate').val(),
                spider_name: $('#spiderFilter').val()
            },
            page: { curr: 1 }
        });
    });
    window.addEventListener('resize', function(){
        trendChart.resize();
        pieChart.resize();
    });
});
</script>
</body>
</html>
