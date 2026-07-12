<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>量化分析</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <style>
        .chart-box { background:#fff; border-radius:4px; padding:15px; margin-bottom:15px; box-shadow:0 1px 4px rgba(0,0,0,0.08); }
        .chart-box .chart-title { font-size:15px; font-weight:600; margin-bottom:10px; padding-left:10px; border-left:3px solid #1e9fff; }
        .chart-container { width:100%; height:300px; }
        .stat-row { display:flex; gap:15px; margin-bottom:15px; flex-wrap:wrap; }
        .stat-card { flex:1; min-width:120px; background:#fff; border-radius:4px; padding:15px; box-shadow:0 1px 4px rgba(0,0,0,0.08); text-align:center; }
        .stat-card .stat-value { font-size:26px; font-weight:700; color:#1e9fff; }
        .stat-card .stat-label { font-size:13px; color:#999; margin-top:5px; }
        .rank-table { width:100%; }
        .rank-table td { padding:6px 10px; border-bottom:1px solid #f0f0f0; }
        .rank-num { display:inline-block; width:22px; height:22px; line-height:22px; text-align:center; border-radius:50%; font-size:12px; color:#fff; }
        .rank-1 { background:#ff4d4f; } .rank-2 { background:#ff7a45; } .rank-3 { background:#ffc53d; }
        .rank-other { background:#d9d9d9; color:#666; }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="chart-box">
        <div class="chart-title">热点趋势（近7天）</div>
        <div id="hotTrendChart" class="chart-container"></div>
    </div>
    <div style="display:flex; gap:15px; flex-wrap:wrap;">
        <div class="chart-box" style="flex:1; min-width:380px;">
            <div class="chart-title">概念分布</div>
            <div id="conceptChart" class="chart-container"></div>
        </div>
        <div class="chart-box" style="flex:1; min-width:380px;">
            <div class="chart-title">异动统计（近7天）</div>
            <div id="alertChart" class="chart-container"></div>
        </div>
    </div>
    <div style="display:flex; gap:15px; flex-wrap:wrap;">
        <div class="chart-box" style="flex:1; min-width:380px;">
            <div class="chart-title">个股池概况</div>
            <div id="poolStatRow" class="stat-row"></div>
            <div id="poolSourceChart" style="width:100%;height:240px;"></div>
        </div>
        <div class="chart-box" style="flex:1; min-width:380px;">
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
    var $ = layui.jquery, API = '/api/user/cmspro/aistock/analysis';

    $.get(API+'/hot-topic-trend', function(res) {
        if(res.code!==0) return;
        var data=res.data, dates=[], counts=[], heats=[];
        data.forEach(function(d){ dates.push(d.date.substring(5)); counts.push(d.count); heats.push(d.avg_heat); });
        var chart=echarts.init(document.getElementById('hotTrendChart'));
        chart.setOption({tooltip:{trigger:'axis'},legend:{data:['热点数量','平均热度']},
            xAxis:{type:'category',data:dates},yAxis:[{type:'value',name:'数量'},{type:'value',name:'热度',max:100}],
            series:[{name:'热点数量',type:'bar',data:counts,itemStyle:{color:'#1e9fff'}},{name:'平均热度',type:'line',yAxisIndex:1,data:heats,smooth:true,itemStyle:{color:'#ff6b6b'}}]
        });
        window.addEventListener('resize',function(){chart.resize();});
    });

    $.get(API+'/concept-distribution', function(res) {
        if(res.code!==0) return;
        var pieData=[]; for(var k in res.data) pieData.push({name:k,value:res.data[k]});
        var chart=echarts.init(document.getElementById('conceptChart'));
        chart.setOption({tooltip:{trigger:'item',formatter:'{b}: {c} ({d}%)'},
            series:[{type:'pie',radius:['40%','70%'],data:pieData,label:{formatter:'{b}\n{d}%'}}]
        });
        window.addEventListener('resize',function(){chart.resize();});
    });

    $.get(API+'/alert-stats', function(res) {
        if(res.code!==0) return;
        var d=res.data, trend=d.trend, dates=[], counts=[];
        trend.forEach(function(t){ dates.push(t.date.substring(5)); counts.push(t.count); });
        var chart=echarts.init(document.getElementById('alertChart'));
        chart.setOption({tooltip:{trigger:'axis'},xAxis:{type:'category',data:dates},yAxis:{type:'value'},
            series:[{type:'line',data:counts,smooth:true,areaStyle:{opacity:0.3},itemStyle:{color:'#ff6b6b'}}]
        });
        window.addEventListener('resize',function(){chart.resize();});
    });

    $.get(API+'/stock-pool', function(res) {
        if(res.code!==0) return;
        var d=res.data;
        $('#poolStatRow').html(
            '<div class="stat-card"><div class="stat-value">'+d.total+'</div><div class="stat-label">在池个股</div></div>'+
            '<div class="stat-card"><div class="stat-value">'+d.monitoring+'</div><div class="stat-label">监控中</div></div>'+
            '<div class="stat-card"><div class="stat-value">'+d.ai_source+'</div><div class="stat-label">AI筛选</div></div>'+
            '<div class="stat-card"><div class="stat-value">'+d.manual_source+'</div><div class="stat-label">手动添加</div></div>'
        );
        var chart=echarts.init(document.getElementById('poolSourceChart'));
        chart.setOption({tooltip:{trigger:'item',formatter:'{b}: {c} ({d}%)'},
            series:[{type:'pie',radius:'65%',data:[{value:d.ai_source,name:'AI筛选',itemStyle:{color:'#1e9fff'}},{value:d.manual_source,name:'手动添加',itemStyle:{color:'#52c41a'}}]}]
        });
        window.addEventListener('resize',function(){chart.resize();});
    });

    $.get(API+'/keyword-ranking', function(res) {
        if(res.code!==0) return;
        var html='<table class="rank-table">';
        res.data.forEach(function(item,i){
            var cls=i<3?'rank-'+(i+1):'rank-other';
            html+='<tr><td><span class="rank-num '+cls+'">'+(i+1)+'</span></td><td>'+item.keyword+'</td><td style="color:#999">'+item.category+'</td><td style="text-align:right;font-weight:600;color:#1e9fff">'+item.count+'</td></tr>';
        });
        html+='</table>';
        $('#keywordRanking').html(html);
    });
});
</script>
</body>
</html>
