<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>量化分析</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .chart-box { background:#fff; border-radius:4px; padding:15px; margin-bottom:15px; box-shadow:0 1px 4px rgba(0,0,0,0.08); }
        .chart-box .chart-title { font-size:15px; font-weight:600; margin-bottom:10px; padding-left:10px; border-left:3px solid #1e9fff; }
        .chart-container { width:100%; height:320px; }
        .stat-row { display:flex; gap:15px; margin-bottom:15px; flex-wrap:wrap; }
        .stat-card { flex:1; min-width:140px; background:#fff; border-radius:4px; padding:15px; box-shadow:0 1px 4px rgba(0,0,0,0.08); text-align:center; }
        .stat-card .stat-value { font-size:28px; font-weight:700; color:#1e9fff; }
        .stat-card .stat-label { font-size:13px; color:#999; margin-top:5px; }
        .rank-table { width:100%; }
        .rank-table td { padding:6px 10px; border-bottom:1px solid #f0f0f0; }
        .rank-table tr:hover { background:#f8f8f8; }
        .rank-num { display:inline-block; width:22px; height:22px; line-height:22px; text-align:center; border-radius:50%; font-size:12px; color:#fff; }
        .rank-1 { background:#ff4d4f; } .rank-2 { background:#ff7a45; } .rank-3 { background:#ffc53d; }
        .rank-other { background:#d9d9d9; color:#666; }
    </style>
</head>
<body>
<div class="pear-container">
    <!-- 热点趋势 -->
    <div class="chart-box">
        <div class="chart-title">热点趋势（近7天）</div>
        <div id="hotTrendChart" class="chart-container"></div>
    </div>

    <div style="display:flex; gap:15px; flex-wrap:wrap;">
        <!-- 概念分布 -->
        <div class="chart-box" style="flex:1; min-width:400px;">
            <div class="chart-title">概念分布</div>
            <div id="conceptChart" class="chart-container"></div>
        </div>
        <!-- 异动类型分布 -->
        <div class="chart-box" style="flex:1; min-width:400px;">
            <div class="chart-title">异动类型分布</div>
            <div id="alertTypeChart" class="chart-container"></div>
        </div>
    </div>

    <div style="display:flex; gap:15px; flex-wrap:wrap;">
        <!-- 异动趋势 -->
        <div class="chart-box" style="flex:1; min-width:400px;">
            <div class="chart-title">异动趋势（近7天）</div>
            <div id="alertTrendChart" class="chart-container"></div>
        </div>
        <!-- 采集效率 -->
        <div class="chart-box" style="flex:1; min-width:400px;">
            <div class="chart-title">采集效率（近7天）</div>
            <div id="crawlChart" class="chart-container"></div>
        </div>
    </div>

    <div style="display:flex; gap:15px; flex-wrap:wrap;">
        <!-- 个股池分析 -->
        <div class="chart-box" style="flex:1; min-width:400px;">
            <div class="chart-title">个股池分析</div>
            <div id="poolStatRow" class="stat-row"></div>
            <div id="poolSourceChart" style="width:100%;height:260px;"></div>
        </div>
        <!-- 关键词热度 -->
        <div class="chart-box" style="flex:1; min-width:400px;">
            <div class="chart-title">关键词热度 TOP10</div>
            <div id="keywordRanking"></div>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script src="{{ asset('apps/cmspro.aistock/js/echarts.min.js') }}"></script>
<script>
layui.use(['jquery'], function(){
    var $ = layui.jquery;

    // 热点趋势
    $.get('/api/admin/cmspro/aistock/analysis/hot-topic-trend', function(res) {
        if (res.code !== 0) return;
        var data = res.data, dates = [], counts = [], heats = [];
        data.forEach(function(d) { dates.push(d.date.substring(5)); counts.push(d.count); heats.push(d.avg_heat); });
        var chart = echarts.init(document.getElementById('hotTrendChart'));
        chart.setOption({
            tooltip: { trigger:'axis' }, legend: { data:['热点数量','平均热度'] },
            xAxis: { type:'category', data:dates }, yAxis: [
                { type:'value', name:'数量' }, { type:'value', name:'热度', max:100 }
            ],
            series: [
                { name:'热点数量', type:'bar', data:counts, itemStyle:{color:'#1e9fff'} },
                { name:'平均热度', type:'line', yAxisIndex:1, data:heats, itemStyle:{color:'#ff6b6b'}, smooth:true }
            ]
        });
        window.addEventListener('resize', function(){ chart.resize(); });
    });

    // 概念分布
    $.get('/api/admin/cmspro/aistock/analysis/concept-distribution', function(res) {
        if (res.code !== 0) return;
        var pieData = [];
        for (var k in res.data) { pieData.push({name:k, value:res.data[k]}); }
        var chart = echarts.init(document.getElementById('conceptChart'));
        chart.setOption({
            tooltip: { trigger:'item', formatter:'{b}: {c} ({d}%)' },
            series: [{ type:'pie', radius:['40%','70%'], data:pieData, label:{formatter:'{b}\n{d}%'}, emphasis:{itemStyle:{shadowBlur:10}} }]
        });
        window.addEventListener('resize', function(){ chart.resize(); });
    });

    // 异动类型分布
    $.get('/api/admin/cmspro/aistock/analysis/alert-stats', function(res) {
        if (res.code !== 0) return;
        var d = res.data, labels = d.type_labels, dist = d.type_distribution;
        var barData = [], barLabels = [];
        var typeColors = { 1:'#ff4d4f', 2:'#52c41a', 3:'#faad14', 4:'#1e9fff', 5:'#722ed1', 6:'#13c2c2' };
        for (var k in labels) { barLabels.push(labels[k]); barData.push({value: dist[k]||0, itemStyle:{color:typeColors[k]||'#1e9fff'}}); }
        var chart = echarts.init(document.getElementById('alertTypeChart'));
        chart.setOption({
            tooltip: { trigger:'axis' }, xAxis: { type:'category', data:barLabels },
            yAxis: { type:'value' },
            series: [{ type:'bar', data:barData, barWidth:40 }]
        });
        window.addEventListener('resize', function(){ chart.resize(); });
    });

    // 异动趋势
    $.get('/api/admin/cmspro/aistock/analysis/alert-stats', function(res) {
        if (res.code !== 0) return;
        var trend = res.data.trend, dates = [], counts = [];
        trend.forEach(function(d) { dates.push(d.date.substring(5)); counts.push(d.count); });
        var chart = echarts.init(document.getElementById('alertTrendChart'));
        chart.setOption({
            tooltip: { trigger:'axis' }, xAxis: { type:'category', data:dates },
            yAxis: { type:'value' },
            series: [{ type:'line', data:counts, smooth:true, areaStyle:{opacity:0.3}, itemStyle:{color:'#ff6b6b'} }]
        });
        window.addEventListener('resize', function(){ chart.resize(); });
    });

    // 采集效率
    $.get('/api/admin/cmspro/aistock/analysis/crawl-efficiency', function(res) {
        if (res.code !== 0) return;
        var trend = res.data.daily_trend, dates = [], totals = [], successes = [];
        trend.forEach(function(d) { dates.push(d.date.substring(5)); totals.push(d.total); successes.push(d.success); });
        var chart = echarts.init(document.getElementById('crawlChart'));
        chart.setOption({
            tooltip: { trigger:'axis' }, legend: { data:['总任务','成功'] },
            xAxis: { type:'category', data:dates }, yAxis: { type:'value' },
            series: [
                { name:'总任务', type:'bar', data:totals, itemStyle:{color:'#d9d9d9'} },
                { name:'成功', type:'bar', data:successes, itemStyle:{color:'#52c41a'} }
            ]
        });
        window.addEventListener('resize', function(){ chart.resize(); });
    });

    // 个股池分析
    $.get('/api/admin/cmspro/aistock/analysis/stock-pool', function(res) {
        if (res.code !== 0) return;
        var d = res.data;
        $('#poolStatRow').html(
            '<div class="stat-card"><div class="stat-value">'+d.total+'</div><div class="stat-label">在池个股</div></div>'+
            '<div class="stat-card"><div class="stat-value">'+d.monitoring+'</div><div class="stat-label">监控中</div></div>'+
            '<div class="stat-card"><div class="stat-value">'+d.ai_source+'</div><div class="stat-label">AI筛选</div></div>'+
            '<div class="stat-card"><div class="stat-value">'+d.manual_source+'</div><div class="stat-label">手动添加</div></div>'
        );
        var chart = echarts.init(document.getElementById('poolSourceChart'));
        chart.setOption({
            tooltip: { trigger:'item', formatter:'{b}: {c} ({d}%)' },
            series: [{ type:'pie', radius:'65%', data:[
                {value:d.ai_source, name:'AI筛选', itemStyle:{color:'#1e9fff'}},
                {value:d.manual_source, name:'手动添加', itemStyle:{color:'#52c41a'}}
            ] }]
        });
        window.addEventListener('resize', function(){ chart.resize(); });
    });

    // 关键词热度
    $.get('/api/admin/cmspro/aistock/analysis/keyword-ranking', function(res) {
        if (res.code !== 0) return;
        var html = '<table class="rank-table">';
        res.data.forEach(function(item, i) {
            var cls = i < 3 ? 'rank-'+(i+1) : 'rank-other';
            html += '<tr><td><span class="rank-num '+cls+'">'+(i+1)+'</span></td><td>'+item.keyword+'</td><td style="color:#999">'+item.category+'</td><td style="text-align:right;font-weight:600;color:#1e9fff">'+item.count+'</td></tr>';
        });
        html += '</table>';
        $('#keywordRanking').html(html);
    });
});
</script>
</body>
</html>
