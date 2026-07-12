<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>执行历史 - 工作流</title>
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
            <div class="layui-form" style="margin-bottom:10px;">
                <div class="layui-inline">
                    <select id="searchFlowId" style="width:200px;">
                        <option value="">全部流程</option>
                    </select>
                </div>
                <div class="layui-inline">
                    <select id="searchStatus">
                        <option value="">全部状态</option>
                        <option value="0">运行中</option>
                        <option value="1">成功</option>
                        <option value="2">失败</option>
                    </select>
                </div>
                <button type="button" class="layui-btn layui-btn-sm" id="btnQuery"><i class="fa fa-search"></i> 查询</button>
                <button type="button" class="layui-btn layui-btn-sm layui-btn-primary" id="btnBack"><i class="fa fa-arrow-left"></i> 返回</button>
            </div>
            <table id="historyTable" lay-filter="historyTable"></table>
        </div>
    </div>
</div>

<script type="text/html" id="runModeTpl">
@verbatim
{{# var map={0:'运行中',1:'成功',2:'失败'}; var cls={0:'layui-bg-blue',1:'layui-bg-green',2:'layui-bg-red'}; }}
<span class="layui-badge {{ cls[d.status] }}">{{ map[d.status] }}</span>
@endverbatim
</script>

<script type="text/html" id="modeTpl">
@verbatim
{{# var map={1:'在线执行',2:'Win客户端',3:'Linux客户端'}; }}
<span>{{ map[d.run_mode] || '-' }}</span>
@endverbatim
</script>

<script type="text/html" id="toolbarTpl">
@verbatim
<a class="layui-btn layui-btn-xs" lay-event="detail">详情</a>
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table','form','layer','jquery'], function(){
    var table = layui.table, form = layui.form, layer = layui.layer, $ = layui.jquery;
    var presetFlowId = parseInt('{{ $flowId }}') || 0;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: { 401: function(){ layer.msg('登录已过期，请重新登录', {icon:2,time:1500}, function(){ top.location.href='/login'; }); } }
    });

    form.render('select');

    // 加载流程列表用于筛选
    $.get('/user/api/cmspro/flow/flow/list', {page:1, page_size:9999}, function(res){
        if(res.code === 0 && res.data.list){
            var opts = '<option value="">全部流程</option>';
            $.each(res.data.list, function(i, f){
                opts += '<option value="'+f.id+'"'+(presetFlowId===parseInt(f.id)?' selected':'')+'>'+f.name+'</option>';
            });
            $('#searchFlowId').html(opts);
            form.render('select');
        }
        loadData(1);
    });

    function loadData(page){
        var params = {
            page: page||1, page_size:20,
            status: $('#searchStatus').val()
        };
        if(presetFlowId > 0){ params.flow_id = presetFlowId; }
        else if($('#searchFlowId').val()){ params.flow_id = $('#searchFlowId').val(); }

        $.get('/user/api/cmspro/flow/history/list', params, function(res){
            if(res.code !== 0){ return; }
            table.render({
                elem: '#historyTable', data: res.data.list,
                cols: [[
                    {field:'id', title:'日志ID', width:80},
                    {field:'flow_id', title:'流程', width:200, templet: function(d){ return (d.flow && d.flow.name) ? d.flow.name : '#'+d.flow_id; }},
                    {field:'run_mode', title:'执行模式', width:110, templet:'#modeTpl'},
                    {field:'status', title:'状态', width:90, templet:'#runModeTpl'},
                    {field:'duration', title:'耗时(ms)', width:100},
                    {field:'start_at', title:'开始时间', width:170},
                    {field:'end_at', title:'结束时间', width:170},
                    {title:'操作', width:100, align:'center', toolbar:'#toolbarTpl'}
                ]],
                page: {count:res.data.total, curr:res.data.page, limit:res.data.page_size},
                limit: res.data.page_size
            });
        });
    }

    table.on('page(historyTable)', function(obj){ loadData(obj.curr); });
    table.on('tool(historyTable)', function(obj){
        if(obj.event === 'detail'){
            var d = obj.data;
            var html = '<div style="padding:15px;max-height:400px;overflow:auto;">';
            html += '<p><b>状态：</b>' + (d.status===1?'成功':(d.status===2?'运行中':'失败')) + '</p>';
            html += '<p><b>耗时：</b>' + (d.duration||0) + ' ms</p>';
            html += '<p><b>开始：</b>' + (d.start_at||'-') + '</p>';
            html += '<p><b>结束：</b>' + (d.end_at||'-') + '</p>';
            if(d.output){ html += '<p style="margin-top:10px;"><b>输出：</b></p><pre style="background:#f5f5f5;padding:10px;white-space:pre-wrap;word-wrap:break-word;">'+$('<div>').text(d.output).html()+'</pre>'; }
            if(d.error){ html += '<p style="margin-top:10px;color:#f56c6c;"><b>错误：</b></p><pre style="background:#fef0f0;padding:10px;white-space:pre-wrap;word-wrap:break-word;color:#f56c6c;">'+$('<div>').text(d.error).html()+'</pre>'; }
            html += '</div>';
            layer.open({type:1, title:'执行详情 #'+d.id, area:['700px','500px'], content:html});
        }
    });

    $('#btnQuery').click(function(){ loadData(1); });
    $('#btnBack').click(function(){ location.href = '/user/cmspro/flow'; });
});
</script>
</body>
</html>
