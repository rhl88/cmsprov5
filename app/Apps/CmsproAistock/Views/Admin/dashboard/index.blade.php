<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>AI选股数据大屏</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { background:#0a1a3a; color:#e0e6f0; font-family:'Microsoft YaHei',sans-serif; overflow-x:hidden; min-height:100vh; }
        .dashboard-header { text-align:center; padding:12px 0 8px; background:linear-gradient(180deg,rgba(30,80,180,0.4),transparent); border-bottom:1px solid rgba(30,159,255,0.3); position:relative; }
        .dashboard-header h1 { font-size:22px; letter-spacing:6px; background:linear-gradient(90deg,#4fc3f7,#81d4fa,#4fc3f7); -webkit-background-clip:text; -webkit-text-fill-color:transparent; }
        .dashboard-header .update-time { font-size:12px; color:#5c8cbf; margin-top:4px; }
        .dashboard-header .update-time #updateTime { color:#5c8cbf; }
        .countdown { color:#4fc3f7; font-weight:600; margin-left:8px; font-size:12px; }
        .fullscreen-btn { position:absolute; top:10px; right:15px; background:none; border:1px solid rgba(30,159,255,0.4); color:#81d4fa; width:32px; height:32px; border-radius:4px; cursor:pointer; font-size:14px; line-height:30px; text-align:center; transition:all 0.2s; z-index:100; }
        .fullscreen-btn:hover { background:rgba(30,159,255,0.2); border-color:#1e9fff; }
        .dashboard-body { padding:10px 15px; display:flex; gap:12px; align-items:flex-start; }
        .col-left, .col-right { width:28%; display:flex; flex-direction:column; }
        .col-center { flex:1; display:flex; flex-direction:column; }
        .panel { background:rgba(10,30,70,0.6); border:1px solid rgba(30,159,255,0.25); border-radius:4px; margin-bottom:12px; overflow:hidden; display:flex; flex-direction:column; }
        .panel-title { font-size:13px; padding:8px 12px; border-bottom:1px solid rgba(30,159,255,0.2); color:#81d4fa; font-weight:600; }
        .panel-title i { margin-right:6px; }
        .panel-body { padding:10px; overflow:hidden; }
        .chart-area { width:100%; height:240px; }
        /* 指标卡片 */
        .metric-row { display:flex; gap:8px; margin-bottom:12px; }
        .metric-card { flex:1; background:rgba(10,30,70,0.6); border:1px solid rgba(30,159,255,0.25); border-radius:4px; padding:12px 8px; text-align:center; }
        .metric-card .metric-value { font-size:26px; font-weight:700; }
        .metric-card .metric-label { font-size:11px; color:#5c8cbf; margin-top:4px; }
        .mc-blue .metric-value { color:#4fc3f7; } .mc-green .metric-value { color:#66bb6a; }
        .mc-red .metric-value { color:#ef5350; } .mc-yellow .metric-value { color:#ffa726; }
        .mc-purple .metric-value { color:#ab47bc; } .mc-cyan .metric-value { color:#26c6da; }
        /* 异动滚动 */
        .alert-scroll { max-height:240px; overflow-y:auto; }
        .alert-scroll::-webkit-scrollbar { width:4px; } .alert-scroll::-webkit-scrollbar-thumb { background:rgba(30,159,255,0.3); border-radius:2px; }
        .alert-item { padding:8px 10px; border-bottom:1px solid rgba(30,159,255,0.1); font-size:12px; display:flex; align-items:center; gap:8px; }
        .alert-item:hover { background:rgba(30,159,255,0.08); }
        .alert-badge { display:inline-block; padding:1px 6px; border-radius:2px; font-size:11px; color:#fff; }
        .ab-surge { background:#ef5350; } .ab-plunge { background:#66bb6a; } .ab-volume { background:#ffa726; }
        .ab-good { background:#4fc3f7; } .ab-bad { background:#ab47bc; } .ab-concept { background:#26c6da; }
        .alert-time { color:#5c8cbf; font-size:11px; white-space:nowrap; }
        /* TOP10 */
        .top-item { display:flex; align-items:center; padding:6px 10px; border-bottom:1px solid rgba(30,159,255,0.1); font-size:12px; }
        .top-rank { width:22px; height:22px; line-height:22px; text-align:center; border-radius:50%; font-size:11px; margin-right:8px; flex-shrink:0; }
        .top-1 { background:#ef5350; color:#fff; } .top-2 { background:#ffa726; color:#fff; } .top-3 { background:#ffee58; color:#333; }
        .top-n { background:rgba(30,159,255,0.3); color:#81d4fa; }
        .top-name { flex:1; } .top-score { color:#4fc3f7; font-weight:600; }
        .top-bar { height:4px; background:rgba(30,159,255,0.15); border-radius:2px; margin:2px 0 0 30px; }
        .top-bar-fill { height:100%; border-radius:2px; background:linear-gradient(90deg,#1e9fff,#4fc3f7); }
    </style>
</head>
<body>
<div class="dashboard-header">
    <h1>AI智能选股 数据大屏</h1>
    <div class="update-time"><span id="updateTime"></span><span class="countdown" id="countdown"></span></div>
    <button class="fullscreen-btn" id="fullscreenBtn" title="全屏显示"><i class="fa fa-expand"></i></button>
</div>

<!-- 核心指标 -->
<div class="metric-row" style="padding:0 15px;">
    <div class="metric-card mc-blue"><div class="metric-value" id="mHotTopics">-</div><div class="metric-label">今日热点</div></div>
    <div class="metric-card mc-green"><div class="metric-value" id="mStockPool">-</div><div class="metric-label">个股池</div></div>
    <div class="metric-card mc-red"><div class="metric-value" id="mUnreadAlerts">-</div><div class="metric-label">未读异动</div></div>
    <div class="metric-card mc-yellow"><div class="metric-value" id="mSummaries">-</div><div class="metric-label">已发总结</div></div>
    <div class="metric-card mc-purple"><div class="metric-value" id="mRawData">-</div><div class="metric-label">今日采集</div></div>
    <div class="metric-card mc-cyan"><div class="metric-value" id="mCrawlRate">-</div><div class="metric-label">采集成功率</div></div>
</div>

<div class="dashboard-body">
    <!-- 左栏 -->
    <div class="col-left">
        <div class="panel">
            <div class="panel-title"><i class="fa fa-line-chart"></i>热点趋势</div>
            <div class="panel-body"><div id="hotTrendChart" class="chart-area"></div></div>
        </div>
        <div class="panel">
            <div class="panel-title"><i class="fa fa-pie-chart"></i>概念分布</div>
            <div class="panel-body"><div id="conceptChart" class="chart-area"></div></div>
        </div>
    </div>
    <!-- 中栏 -->
    <div class="col-center">
        <div class="panel">
            <div class="panel-title"><i class="fa fa-bar-chart"></i>异动趋势</div>
            <div class="panel-body"><div id="alertTrendChart" class="chart-area"></div></div>
        </div>
        <div class="panel">
            <div class="panel-title"><i class="fa fa-tasks"></i>采集效率</div>
            <div class="panel-body"><div id="crawlChart" class="chart-area"></div></div>
        </div>
    </div>
    <!-- 右栏 -->
    <div class="col-right">
        <div class="panel">
            <div class="panel-title"><i class="fa fa-bell"></i>实时异动</div>
            <div class="panel-body"><div id="alertScroll" class="alert-scroll"></div></div>
        </div>
        <div class="panel">
            <div class="panel-title"><i class="fa fa-star"></i>个股池 TOP10</div>
            <div class="panel-body"><div id="stockTop10"></div></div>
        </div>
    </div>
</div>

<script src="{{ asset('apps/cmspro.aistock/js/echarts.min.js') }}"></script>
<script>
var API = '/api/admin/cmspro/aistock/dashboard';
var darkTheme = { textStyle:{color:'#b0c4de'}, title:{textStyle:{color:'#81d4fa'}}, legend:{textStyle:{color:'#b0c4de'}},
    xAxis:{axisLine:{lineStyle:{color:'#1a4a7a'}},axisLabel:{color:'#7ea8cc'},splitLine:{lineStyle:{color:'rgba(30,159,255,0.1)'}}},
    yAxis:{axisLine:{lineStyle:{color:'#1a4a7a'}},axisLabel:{color:'#7ea8cc'},splitLine:{lineStyle:{color:'rgba(30,159,255,0.1)'}}} };

function updateTime() { document.getElementById('updateTime').textContent = '更新时间：' + new Date().toLocaleString('zh-CN'); }
var countdownSec = 30;
function updateCountdown() {
    document.getElementById('countdown').textContent = '(' + countdownSec + 's后刷新)';
    countdownSec--;
    if (countdownSec < 0) countdownSec = 30;
}
updateTime(); updateCountdown();
setInterval(updateTime, 1000);
setInterval(updateCountdown, 1000);

// 概览指标
function loadOverview() {
    fetch(API+'/overview').then(r=>r.json()).then(function(res) {
        if(res.code!==0) return;
        var d=res.data;
        document.getElementById('mHotTopics').textContent=d.today_hot_topics;
        document.getElementById('mStockPool').textContent=d.stock_pool_count;
        document.getElementById('mUnreadAlerts').textContent=d.unread_alerts;
        document.getElementById('mSummaries').textContent=d.published_summaries;
        document.getElementById('mRawData').textContent=d.total_raw_data;
        document.getElementById('mCrawlRate').textContent=d.crawl_success_rate+'%';
    });
}

// 热点趋势
function loadHotTrend() {
    fetch(API+'/hot-topic-trend').then(r=>r.json()).then(function(res) {
        if(res.code!==0) return;
        var data=res.data, dates=[], counts=[], heats=[];
        data.forEach(function(d){ dates.push(d.date.substring(5)); counts.push(d.count); heats.push(d.avg_heat); });
        var chart=echarts.init(document.getElementById('hotTrendChart'));
        chart.setOption(Object.assign({}, darkTheme, {
            tooltip:{trigger:'axis'}, grid:{left:40,right:40,top:20,bottom:25},
            xAxis:{type:'category',data:dates}, yAxis:[{type:'value'},{type:'value',max:100}],
            series:[
                {name:'数量',type:'bar',data:counts,itemStyle:{color:new echarts.graphic.LinearGradient(0,0,0,1,[{offset:0,color:'#1e9fff'},{offset:1,color:'rgba(30,159,255,0.2)'}])}},
                {name:'热度',type:'line',yAxisIndex:1,data:heats,smooth:true,itemStyle:{color:'#ffa726'},lineStyle:{width:2}}
            ]
        }));
        window.addEventListener('resize',function(){chart.resize();});
    });
}

// 概念分布
function loadConcept() {
    fetch(API+'/concept-distribution').then(r=>r.json()).then(function(res) {
        if(res.code!==0) return;
        var allData=[];
        for(var k in res.data) allData.push({name:k,value:res.data[k]});
        // 按值降序排序，取前8名，其余归入"其他"
        allData.sort(function(a,b){return b.value-a.value;});
        var top8=allData.slice(0,8), other=0;
        if(allData.length>8){ for(var i=8;i<allData.length;i++) other+=allData[i].value; }
        var pieData=top8;
        if(other>0) pieData.push({name:'其他',value:other});
        var chart=echarts.init(document.getElementById('conceptChart'));
        chart.setOption(Object.assign({}, darkTheme, {
            tooltip:{trigger:'item',formatter:'{b}: {c} ({d}%)',position:function(point,params,dom,rect,size){return [point[0]+15,point[1]-size.contentSize[1]/2];},appendToBody:true},
            xAxis:{show:false},yAxis:{show:false},
            legend:{type:'scroll',orient:'vertical',right:10,top:'center',
                textStyle:{color:'#8899aa',fontSize:11},itemWidth:10,itemHeight:10,itemGap:6,
                formatter:function(name){ return name.length>6 ? name.substring(0,6)+'...' : name; }},
            series:[{type:'pie',radius:['30%','55%'],center:['35%','50%'],data:pieData,
                label:{show:false},
                itemStyle:{borderColor:'#0a1a3a',borderWidth:2},
                emphasis:{label:{show:false},itemStyle:{shadowBlur:10,shadowColor:'rgba(30,159,255,0.5)'}}}]
        }));
        window.addEventListener('resize',function(){chart.resize();});
    });
}

// 异动趋势
function loadAlertTrend() {
    fetch(API+'/alert-stats').then(r=>r.json()).then(function(res) {
        if(res.code!==0) return;
        var trend=res.data.trend, dates=[], counts=[];
        trend.forEach(function(d){ dates.push(d.date.substring(5)); counts.push(d.count); });
        var chart=echarts.init(document.getElementById('alertTrendChart'));
        chart.setOption(Object.assign({}, darkTheme, {
            tooltip:{trigger:'axis'}, grid:{left:40,right:20,top:20,bottom:25},
            xAxis:{type:'category',data:dates}, yAxis:{type:'value'},
            series:[{type:'line',data:counts,smooth:true,
                areaStyle:{color:new echarts.graphic.LinearGradient(0,0,0,1,[{offset:0,color:'rgba(239,83,80,0.4)'},{offset:1,color:'rgba(239,83,80,0.05)'}])},
                itemStyle:{color:'#ef5350'},lineStyle:{width:2}}]
        }));
        window.addEventListener('resize',function(){chart.resize();});
    });
}

// 采集效率
function loadCrawl() {
    fetch(API+'/crawl-efficiency').then(r=>r.json()).then(function(res) {
        if(res.code!==0) return;
        var trend=res.data.daily_trend, dates=[], totals=[], successes=[];
        trend.forEach(function(d){ dates.push(d.date.substring(5)); totals.push(d.total); successes.push(d.success); });
        var chart=echarts.init(document.getElementById('crawlChart'));
        chart.setOption(Object.assign({}, darkTheme, {
            tooltip:{trigger:'axis'}, legend:{data:['总任务','成功'],textStyle:{color:'#b0c4de'}},
            grid:{left:40,right:20,top:30,bottom:25},
            xAxis:{type:'category',data:dates}, yAxis:{type:'value'},
            series:[
                {name:'总任务',type:'bar',data:totals,itemStyle:{color:'rgba(30,159,255,0.3)'}},
                {name:'成功',type:'bar',data:successes,itemStyle:{color:new echarts.graphic.LinearGradient(0,0,0,1,[{offset:0,color:'#66bb6a'},{offset:1,color:'rgba(102,187,106,0.3)'}])}}
            ]
        }));
        window.addEventListener('resize',function(){chart.resize();});
    });
}

// 实时异动
function loadAlerts() {
    fetch(API+'/recent-alerts').then(r=>r.json()).then(function(res) {
        if(res.code!==0) return;
        var typeMap={1:'大涨',2:'大跌',3:'放量',4:'利好',5:'利空',6:'概念异动'};
        var badgeMap={1:'ab-surge',2:'ab-plunge',3:'ab-volume',4:'ab-good',5:'ab-bad',6:'ab-concept'};
        var html='';
        res.data.forEach(function(a){
            html+='<div class="alert-item"><span class="alert-badge '+(badgeMap[a.alert_type]||'')+'">'+(typeMap[a.alert_type]||a.alert_type)+'</span>'+
                '<span style="flex:1">'+a.stock_name+'('+a.stock_code+') '+a.content+'</span>'+
                '<span class="alert-time">'+a.create_time.substring(11,16)+'</span></div>';
        });
        if(!html) html='<div style="text-align:center;color:#5c8cbf;padding:30px;">暂无异动消息</div>';
        document.getElementById('alertScroll').innerHTML=html;
    });
}

// TOP10
function loadTop10() {
    fetch(API+'/stock-pool-top10').then(r=>r.json()).then(function(res) {
        if(res.code!==0) return;
        var html='', maxScore=0;
        res.data.forEach(function(s){ if(s.heat_score>maxScore) maxScore=s.heat_score; });
        res.data.forEach(function(s,i){
            var cls=i<3?'top-'+(i+1):'top-n';
            var pct=maxScore>0?Math.round(s.heat_score/maxScore*100):0;
            html+='<div class="top-item"><span class="top-rank '+cls+'">'+(i+1)+'</span>'+
                '<span class="top-name">'+s.stock_name+'('+s.stock_code+')</span>'+
                '<span class="top-score">'+s.heat_score+'</span></div>'+
                '<div class="top-bar"><div class="top-bar-fill" style="width:'+pct+'%"></div></div>';
        });
        if(!html) html='<div style="text-align:center;color:#5c8cbf;padding:30px;">暂无数据</div>';
        document.getElementById('stockTop10').innerHTML=html;
    });
}

// 加载所有数据
loadOverview(); loadHotTrend(); loadConcept(); loadAlertTrend(); loadCrawl(); loadAlerts(); loadTop10();
// 每30秒刷新
setInterval(function(){ loadOverview(); loadAlerts(); countdownSec=30; }, 30000);

// 全屏切换
var fsBtn=document.getElementById('fullscreenBtn');
fsBtn.addEventListener('click',function(){
    if(!document.fullscreenElement){
        document.documentElement.requestFullscreen().then(function(){
            fsBtn.innerHTML='<i class="fa fa-compress"></i>';
            fsBtn.title='退出全屏';
        });
    }else{
        document.exitFullscreen().then(function(){
            fsBtn.innerHTML='<i class="fa fa-expand"></i>';
            fsBtn.title='全屏显示';
        });
    }
});
document.addEventListener('fullscreenchange',function(){
    if(!document.fullscreenElement){
        fsBtn.innerHTML='<i class="fa fa-expand"></i>';
        fsBtn.title='全屏显示';
    }else{
        fsBtn.innerHTML='<i class="fa fa-compress"></i>';
        fsBtn.title='退出全屏';
    }
    // 全屏变化时重绘所有图表
    setTimeout(function(){ window.dispatchEvent(new Event('resize')); }, 100);
});
</script>
</body>
</html>
