<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>执行工作流 - {{ $flow->name }}</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .exec-header { display:flex; justify-content:space-between; align-items:center; padding:12px 20px; background:#fff; border-bottom:1px solid #e6e6e6; }
        .exec-header h2 { font-size:18px; margin:0; }
        .exec-actions .layui-btn { margin-left:8px; }
        .exec-body { display:flex; gap:10px; padding:10px; }
        .exec-log { flex:1; min-width:0; }
        .exec-history { width:380px; flex-shrink:0; }
        .log-box { background:#1e1e1e; color:#d4d4d4; padding:12px; font-family:Consolas,Monaco,monospace; font-size:13px; min-height:400px; max-height:600px; overflow:auto; border-radius:2px; white-space:pre-wrap; word-wrap:break-word; }
        .log-box .log-success { color:#4ec9b0; }
        .log-box .log-fail { color:#f56c6c; }
        .log-box .log-info { color:#569cd6; }
        .log-box .log-warn { color:#dcdcaa; }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="exec-header">
        <div>
            <h2><i class="fa fa-play-circle"></i> {{ $flow->name }}</h2>
            <div style="margin-top:4px;color:#666;font-size:13px;">
                模式：<span id="flowRunMode">{{ $flow->run_mode_name }}</span>　|　
                状态：<span id="flowStatus">{{ $flow->status === 1 ? '启用' : '禁用' }}</span>
            </div>
        </div>
        <div class="exec-actions">
            <button type="button" class="layui-btn layui-btn-normal" id="btnOnline"><i class="fa fa-cloud"></i> 在线执行</button>
            <button type="button" class="layui-btn layui-btn-warm" id="btnDesktop"><i class="fa fa-desktop"></i> 桌面端执行</button>
            <button type="button" class="layui-btn" id="btnSchedule"><i class="fa fa-clock-o"></i> 定时调度</button>
            <button type="button" class="layui-btn layui-btn-primary" id="btnFeedbackGood" title="这个流程好用"><i class="fa fa-thumbs-o-up"></i> 好用</button>
            <button type="button" class="layui-btn layui-btn-primary" id="btnFeedbackBad" title="这个流程不好用"><i class="fa fa-thumbs-o-down"></i> 不好用</button>
            <button type="button" class="layui-btn layui-btn-normal" id="btnAgentRun"><i class="fa fa-magic"></i> Agent 运行</button>
            <button type="button" class="layui-btn layui-btn-primary" id="btnDesign"><i class="fa fa-pencil"></i> 设计</button>
            <button type="button" class="layui-btn layui-btn-primary" id="btnBack"><i class="fa fa-arrow-left"></i> 返回</button>
        </div>
    </div>
    <div class="exec-body">
        <div class="layui-card exec-log">
            <div class="layui-card-header">执行输出</div>
            <div class="layui-card-body">
                <div class="log-box" id="logBox">等待执行...</div>
            </div>
        </div>
        <div class="layui-card exec-history">
            <div class="layui-card-header">最近执行记录</div>
            <div class="layui-card-body" style="padding:5px;">
                <table id="historyTable" lay-filter="historyTable"></table>
            </div>
        </div>
    </div>
</div>

<script type="text/html" id="statusTpl">
@verbatim
{{# var map={0:'失败',1:'成功',2:'运行中'}; var cls={0:'layui-bg-red',1:'layui-bg-green',2:'layui-bg-blue'}; }}
<span class="layui-badge {{ cls[d.status] }}">{{ map[d.status] }}</span>
@endverbatim
</script>

<script type="text/html" id="toolbarTpl">
@verbatim
<a class="layui-btn layui-btn-xs" lay-event="view">查看</a>
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table','layer','jquery'], function(){
    var table = layui.table, layer = layui.layer, $ = layui.jquery;
    var flowId = parseInt('{{ $flow->id }}');

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: { 401: function(){ layer.msg('登录已过期，请重新登录', {icon:2,time:1500}, function(){ top.location.href='/login'; }); } }
    });

    function appendLog(text, type){
        var cls = type ? ('log-'+type) : '';
        var line = '<div class="'+cls+'">'+$('<div>').text(text).html()+'</div>';
        var box = $('#logBox');
        if(box.find('div').length === 0 || box.text().indexOf('等待执行') === 0){ box.empty(); }
        box.append(line);
        box.scrollTop(box[0].scrollHeight);
    }

    function loadHistory(){
        $.get('/user/api/cmspro/flow/execute/logs/'+flowId, {page:1, page_size:10}, function(res){
            if(res.code !== 0){ return; }
            table.render({
                elem: '#historyTable', data: res.data.list,
                cols: [[
                    {field:'id', title:'ID', width:60},
                    {field:'status', title:'状态', width:80, templet:'#statusTpl'},
                    {field:'duration', title:'耗时', width:70, templet: function(d){ return d.duration+'ms'; }},
                    {field:'start_at', title:'时间', width:140, templet: function(d){ return (d.start_at||'').substring(5,16); }},
                    {title:'操作', width:70, align:'center', toolbar:'#toolbarTpl'}
                ]],
                limit: 10
            });
        });
    }

    table.on('tool(historyTable)', function(obj){
        if(obj.event === 'view'){
            var d = obj.data;
            var html = '<div style="padding:15px;max-height:400px;overflow:auto;">';
            html += '<p><b>状态：</b>' + (d.status===1?'成功':(d.status===2?'失败':'运行中')) + '</p>';
            html += '<p><b>耗时：</b>' + (d.duration||0) + ' ms</p>';
            html += '<p><b>开始：</b>' + (d.start_at||'-') + '</p>';
            html += '<p><b>结束：</b>' + (d.end_at||'-') + '</p>';
            if(d.output){ html += '<p style="margin-top:10px;"><b>输出：</b></p><pre style="background:#f5f5f5;padding:10px;white-space:pre-wrap;word-wrap:break-word;">'+$('<div>').text(d.output).html()+'</pre>'; }
            if(d.error){ html += '<p style="margin-top:10px;color:#f56c6c;"><b>错误：</b></p><pre style="background:#fef0f0;padding:10px;white-space:pre-wrap;word-wrap:break-word;color:#f56c6c;">'+$('<div>').text(d.error).html()+'</pre>'; }
            html += '</div>';
            layer.open({type:1, title:'执行详情 #'+d.id, area:['680px','480px'], content:html});
        }
    });

    // 在线执行
    $('#btnOnline').click(function(){
        var btn = $(this);
        btn.attr('disabled', true);
        $('#logBox').empty();
        appendLog('开始在线执行流程 #'+flowId+'...', 'info');
        $.post('/user/api/cmspro/flow/execute/online/'+flowId, {}, function(res){
            btn.attr('disabled', false);
            if(res.code === 0){
                var d = res.data;
                if(d.status === 1){
                    appendLog('执行成功，耗时 '+d.duration+'ms', 'success');
                } else {
                    appendLog('执行失败', 'fail');
                }
                if(d.output){ appendLog('\n输出：\n'+d.output); }
                if(d.error){ appendLog('\n错误：\n'+d.error, 'fail'); }
            } else {
                appendLog('执行失败：'+res.message, 'fail');
            }
            loadHistory();
        }).fail(function(){
            btn.attr('disabled', false);
            appendLog('请求失败，请检查网络', 'fail');
        });
    });

    // 桌面端执行
    $('#btnDesktop').click(function(){
        var btn = $(this);
        btn.attr('disabled', true);
        $('#logBox').empty();
        appendLog('正在下发流程至桌面客户端...', 'info');
        $.post('/user/api/cmspro/flow/execute/desktop/'+flowId, {}, function(res){
            btn.attr('disabled', false);
            if(res.code === 0){
                appendLog('流程已下发至桌面客户端，等待执行回报', 'success');
                appendLog('日志ID：'+res.data.log_id, 'info');
            } else {
                appendLog('下发失败：'+res.message, 'fail');
            }
            loadHistory();
        }).fail(function(){
            btn.attr('disabled', false);
            appendLog('请求失败，请检查网络', 'fail');
        });
    });

    $('#btnDesign').click(function(){ location.href = '/user/cmspro/flow/designer/'+flowId; });
    $('#btnAgentRun').click(function(){ location.href = '/user/cmspro/flow/agent/run?flow_id='+flowId; });
    $('#btnBack').click(function(){
        if (window.top !== window.self) {
            window.parent.postMessage('switch-tab:flows', '*');
        } else {
            location.href = '/user/cmspro/flow';
        }
    });

    // ========== 反馈评分 ==========
    var currentRating = 0;

    function renderFeedbackState(){
        // 好评：绿底；差评：红底；未评价：默认
        $('#btnFeedbackGood').removeClass('layui-btn-normal').addClass('layui-btn-primary');
        $('#btnFeedbackBad').removeClass('layui-btn-danger').addClass('layui-btn-primary');
        if(currentRating === 1){
            $('#btnFeedbackGood').removeClass('layui-btn-primary').addClass('layui-btn-normal');
        } else if(currentRating === -1){
            $('#btnFeedbackBad').removeClass('layui-btn-primary').addClass('layui-btn-danger');
        }
    }

    function loadFeedback(){
        $.get('/user/api/cmspro/flow/execute/feedback/'+flowId, function(res){
            if(res.code === 0 && res.data){
                currentRating = res.data.rating || 0;
                renderFeedbackState();
            }
        });
    }

    function submitFeedback(rating){
        // 差评时弹出说明输入，好评直接提交
        if(rating === -1){
            layer.prompt({
                title: '哪里不好用？（选填，帮助我们改进）',
                formType: 2,
                area: ['420px', '110px']
            }, function(comment, idx){
                layer.close(idx);
                doSubmitFeedback(rating, comment || '');
            });
        } else {
            doSubmitFeedback(rating, '');
        }
    }

    function doSubmitFeedback(rating, comment){
        $.post('/user/api/cmspro/flow/execute/feedback/'+flowId, {
            rating: rating,
            comment: comment
        }, function(res){
            if(res.code === 0){
                currentRating = res.data.rating;
                renderFeedbackState();
                layer.msg(res.message, {icon:1, time:1200});
            } else {
                layer.msg(res.message || '提交失败', {icon:2});
            }
        }).fail(function(){
            layer.msg('提交失败，请检查网络', {icon:2});
        });
    }

    $('#btnFeedbackGood').click(function(){ submitFeedback(1); });
    $('#btnFeedbackBad').click(function(){ submitFeedback(-1); });

    // 定时调度任务创建
    $('#btnSchedule').click(function(){
        var html = '<div style="padding:15px;">';
        html += '<form class="layui-form" id="scheduleForm" lay-filter="scheduleForm">';
        html += '<div class="layui-form-item"><label class="layui-form-label">任务名称</label><div class="layui-input-block"><input type="text" name="name" class="layui-input" placeholder="如：每日数据同步" value="{{ $flow->name }}-定时执行"></div></div>';
        html += '<div class="layui-form-item"><label class="layui-form-label">Cron 表达式</label><div class="layui-input-block"><input type="text" name="cron_expression" class="layui-input" placeholder="如：0 3 * * *（每天3点）" value="0 * * * *"></div></div>';
        html += '<div class="layui-form-item"><label class="layui-form-label">常用预设</label><div class="layui-input-block"><select id="cronPreset"><option value="">自定义</option><option value="* * * * *">每分钟</option><option value="*/5 * * * *">每5分钟</option><option value="*/30 * * * *">每30分钟</option><option value="0 * * * *">每小时</option><option value="0 0 * * *">每天0点</option><option value="0 3 * * *">每天3点</option><option value="0 0 * * 1">每周一</option><option value="0 0 1 * *">每月1号</option></select></div></div>';
        html += '<div class="layui-form-item"><label class="layui-form-label">描述</label><div class="layui-input-block"><textarea name="description" class="layui-textarea" placeholder="任务描述（选填）"></textarea></div></div>';
        html += '<div class="layui-form-item" style="text-align:center;"><button type="button" class="layui-btn" id="btnSaveSchedule">创建调度任务</button></div>';
        html += '<div style="margin-top:10px;padding:10px;background:#f0f7ff;border-radius:3px;font-size:12px;color:#666;">';
        html += '将创建 Artisan 命令 <code>flow:run '+flowId+'</code> 的定时任务，由任务管理应用自动调度执行。';
        html += '</div>';
        html += '</form></div>';

        layer.open({
            type: 1, title: '创建定时调度任务', area: ['500px', '420px'],
            content: html, success: function(){
                form.render('select');
                // 预设选择联动
                form.on('select(cronPreset)', function(data){
                    if(data.value){ $('input[name="cron_expression"]').val(data.value); }
                });
                $('#btnSaveSchedule').click(function(){
                    var postData = {
                        name: $('input[name="name"]').val(),
                        cron_expression: $('input[name="cron_expression"]').val(),
                        description: $('textarea[name="description"]').val()
                    };
                    if(!postData.name || !postData.cron_expression){
                        layer.msg('任务名称和 Cron 表达式必填', {icon:0});
                        return;
                    }
                    $.post('/user/api/cmspro/flow/execute/schedule/'+flowId, postData, function(res){
                        if(res.code === 0){
                            layer.msg('调度任务创建成功，ID: '+res.data.task_id, {icon:1, time:2000}, function(){
                                layer.closeAll();
                                appendLog('定时调度任务已创建：'+res.data.task_name+' (Cron: '+res.data.cron_expression+')', 'success');
                            });
                        } else {
                            layer.msg(res.message, {icon:2});
                        }
                    });
                });
            }
        });
    });

    loadHistory();
    loadFeedback();
});
</script>
</body>
</html>
