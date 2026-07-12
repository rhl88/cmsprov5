<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Agent 自主运行{{ $flow ? ' - ' . $flow->name : '' }}</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .agent-header { display:flex; justify-content:space-between; align-items:center; padding:12px 20px; background:#fff; border-bottom:1px solid #e6e6e6; }
        .agent-header h2 { font-size:18px; margin:0; }
        .agent-body { display:flex; gap:10px; padding:10px; align-items:flex-start; }
        .agent-config { width:380px; flex-shrink:0; }
        .agent-result { flex:1; min-width:0; }
        .tools-box label { display:inline-block; margin:2px 4px 2px 0; }
        .step-item { border:1px solid #e6e6e6; border-radius:4px; margin-bottom:8px; padding:10px 12px; background:#fff; }
        .step-head { font-size:13px; color:#666; margin-bottom:6px; }
        .step-type { display:inline-block; padding:0 8px; border-radius:2px; color:#fff; font-size:12px; margin-right:6px; }
        .type-thought { background:#569cd6; }
        .type-action { background:#e6a23c; }
        .type-observation { background:#909399; }
        .type-final { background:#67c23a; }
        .type-approval { background:#f56c6c; }
        .step-body { font-size:13px; white-space:pre-wrap; word-wrap:break-word; color:#333; }
        .step-code { background:#f5f5f5; border-radius:3px; padding:6px 8px; font-family:Consolas,Monaco,monospace; font-size:12px; margin-top:4px; overflow:auto; max-height:200px; }
        .step-error { background:#fef0f0; border:1px solid #fbc4c4; border-radius:3px; padding:6px 8px; font-size:12px; color:#f56c6c; margin-top:4px; white-space:pre-wrap; word-wrap:break-word; }
        .step-metric { display:inline-block; padding:0 6px; border-radius:2px; font-size:11px; margin-right:4px; }
        .metric-latency { background:#ecf5ff; color:#409eff; }
        .metric-token { background:#f4f4f5; color:#909399; }
        .final-box { background:#f0f9eb; border:1px solid #c2e7b0; border-radius:4px; padding:12px; margin-bottom:10px; font-size:14px; white-space:pre-wrap; word-wrap:break-word; }
        .run-meta { color:#999; font-size:12px; margin-bottom:10px; }
        .session-bar { display:flex; align-items:center; gap:8px; flex-wrap:wrap; padding:8px 12px; background:#f7f8fa; border:1px solid #e6e6e6; border-radius:4px; margin-bottom:10px; font-size:12px; color:#666; }
        .session-id { font-family:Consolas,Monaco,monospace; color:#409eff; }
        .memory-list { border:1px solid #e6e6e6; border-radius:4px; margin-bottom:10px; background:#fff; max-height:220px; overflow:auto; }
        .memory-item { padding:8px 12px; border-bottom:1px solid #f0f0f0; font-size:13px; white-space:pre-wrap; word-wrap:break-word; }
        .memory-item:last-child { border-bottom:none; }
        .memory-role { display:inline-block; padding:0 6px; border-radius:2px; color:#fff; font-size:11px; margin-right:6px; }
        .role-user { background:#409eff; }
        .role-assistant { background:#67c23a; }
        .approval-box { background:#fdf6ec; border:1px solid #f5dab1; border-radius:4px; padding:12px 14px; margin-bottom:10px; }
        .approval-box .ap-title { font-size:14px; color:#e6a23c; font-weight:bold; margin-bottom:8px; }
        .approval-box .ap-summary { font-size:13px; color:#666; margin-bottom:8px; white-space:pre-wrap; word-wrap:break-word; }
        .approval-box .ap-tool { background:#fff; border:1px solid #f0e0c0; border-radius:3px; padding:6px 8px; margin-bottom:6px; font-size:12px; }
        .approval-box .ap-tool b { color:#e6a23c; }
        .approval-box .ap-code { font-family:Consolas,Monaco,monospace; font-size:12px; color:#555; word-break:break-all; }
        .approval-box textarea { height:56px; }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="agent-header">
        <div>
            <h2><i class="fa fa-magic"></i> Agent 自主运行</h2>
            <div style="margin-top:4px;color:#666;font-size:13px;">
                @if($flow) 关联工作流：{{ $flow->name }} @else 独立目标运行 @endif
            </div>
        </div>
        <div>
            <button type="button" class="layui-btn layui-btn-primary" id="btnBack"><i class="fa fa-arrow-left"></i> 返回</button>
        </div>
    </div>
    <div class="agent-body">
        <div class="layui-card agent-config">
            <div class="layui-card-header">运行配置</div>
            <div class="layui-card-body">
                <form class="layui-form" lay-filter="agentForm">
                    <div class="layui-form-item">
                        <label class="layui-form-label" style="width:70px;">选择 Agent</label>
                        <div class="layui-input-block">
                            <select name="agent_def_id" id="agentDefSelect" lay-filter="agentDefSelect">
                                <option value="">（不使用，手动配置）</option>
                            </select>
                            <div style="font-size:12px;color:#999;margin-top:2px;">选择后自动回填该 Agent 的角色/工具/步数，可再手动覆盖</div>
                        </div>
                    </div>
                    <div class="layui-form-item layui-form-text">
                        <label class="layui-form-label" style="width:70px;">运行目标</label>
                        <div class="layui-input-block" >
                            <textarea name="goal" placeholder="描述你希望 Agent 完成的目标" class="layui-textarea" style="height:90px;"></textarea>
                        </div>
                    </div>
                    <div class="layui-form-item layui-form-text">
                        <label class="layui-form-label" style="width:70px;">系统提示</label>
                        <div class="layui-input-block" >
                            <textarea name="system_prompt" placeholder="可选，定义 Agent 角色与约束" class="layui-textarea" style="height:60px;"></textarea>
                        </div>
                    </div>
                    <div class="layui-form-item">
                        <label class="layui-form-label" style="width:70px;">最大步数</label>
                        <div class="layui-input-block" >
                            <input type="number" name="max_steps" value="10" min="1" max="50" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-form-item">
                        <label class="layui-form-label" style="width:70px;">可用工具</label>
                        <div class="layui-input-block tools-box" id="toolsBox">
                            <span style="font-size:12px;color:#999;">加载中...</span>
                        </div>
                    </div>
                    <div class="layui-form-item">
                        <label class="layui-form-label" style="width:70px;">需审批工具</label>
                        <div class="layui-input-block tools-box" id="approvalToolsBox"  >
                            <span style="font-size:12px;color:#999;">加载中...</span>
                        </div>
                    </div>
                    <div class="layui-form-item">
                        <label class="layui-form-label" style="width:70px;">执行方式</label>
                        <div class="layui-input-block">
                            <input type="checkbox" name="async" id="asyncSwitch" lay-skin="switch" lay-text="异步队列|同步">
                            <div style="font-size:12px;color:#999;margin-top:4px;">异步：任务入队由后台 worker 执行，前端轮询进度，避免长任务阻塞</div>
                        </div>
                    </div>
                    <div class="layui-form-item">
                        <div class="layui-input-block">
                            <button type="button" class="layui-btn layui-btn-normal" id="btnRun"><i class="fa fa-play"></i> 开始运行</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        <div class="layui-card agent-result">
            <div class="layui-card-header">运行结果与步骤追踪</div>
            <div class="layui-card-body">
                <div class="session-bar">
                    <span>当前会话：<span class="session-id" id="sessionIdText">新会话（首次运行后创建）</span></span>
                    <button type="button" class="layui-btn layui-btn-xs layui-btn-primary" id="btnNewSession"><i class="fa fa-plus"></i> 新建会话</button>
                    <button type="button" class="layui-btn layui-btn-xs layui-btn-primary" id="btnClearMemory"><i class="fa fa-trash"></i> 清空记忆</button>
                </div>
                <div class="memory-list" id="memoryList" style="display:none;"></div>
                <div class="run-meta" id="runMeta">尚未运行</div>
                <div id="approvalBox"></div>
                <div id="resumeBox"></div>
                <div id="finalBox"></div>
                <div id="stepsBox"></div>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form','layer','jquery'], function(){
    var form = layui.form, layer = layui.layer, $ = layui.jquery;
    var flowId = parseInt('{{ $flowId }}') || 0;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: { 401: function(){ layer.msg('登录已过期，请重新登录', {icon:2,time:1500}, function(){ top.location.href='/login'; }); } }
    });

    function escapeHtml(s){ return $('<div>').text(s == null ? '' : String(s)).html(); }

    // 加载工具列表
    $.get('/user/api/cmspro/flow/designer/tools', function(res){
        var box = $('#toolsBox');
        var apBox = $('#approvalToolsBox');
        if(res.code !== 0 || !res.data || res.data.length === 0){
            box.html('<span style="font-size:12px;color:#999;">暂无可用工具</span>');
            apBox.html('<span style="font-size:12px;color:#999;">暂无可用工具</span>');
            return;
        }
        var h = '';
        var ah = '';
        $.each(res.data, function(i, t){
            h += '<input type="checkbox" name="tools" value="'+t.name+'" title="'+escapeHtml(t.label)+'" lay-skin="primary">';
            ah += '<input type="checkbox" name="approval_tools" value="'+t.name+'" title="'+escapeHtml(t.label)+'" lay-skin="primary">';
        });
        box.html(h);
        apBox.html(ah + '<div style="font-size:12px;color:#999;margin-top:2px;">勾选的工具在调用前暂停等待人工审批（须同时属于可用工具）</div>');
        form.render('checkbox');
    }).fail(function(){
        $('#toolsBox').html('<span style="font-size:12px;color:#f56c6c;">工具列表加载失败</span>');
        $('#approvalToolsBox').html('<span style="font-size:12px;color:#f56c6c;">工具列表加载失败</span>');
    });

    // 加载可复用 Agent 列表（下拉选择）
    $.get('/user/api/cmspro/flow/agent-def/options', function(res){
        if(res.code !== 0 || !res.data || !res.data.list){ return; }
        var sel = $('#agentDefSelect');
        $.each(res.data.list, function(i, a){
            sel.append('<option value="'+a.id+'">'+escapeHtml(a.name)+'</option>');
        });
        form.render('select');
    });

    // 选择 Agent 后回填其配置（角色/模型/工具/步数）
    form.on('select(agentDefSelect)', function(data){
        var id = parseInt(data.value) || 0;
        if(!id){ return; }
        $.get('/user/api/cmspro/flow/agent-def/detail', {id: id}, function(res){
            if(res.code !== 0){ return; }
            var a = res.data;
            if(a.persona){ $('textarea[name="system_prompt"]').val(a.persona); }
            if(a.max_steps){ $('input[name="max_steps"]').val(a.max_steps); }
            // 勾选该 Agent 的工具白名单
            if(a.tools && a.tools.length){
                $('#toolsBox input[name="tools"]').each(function(){
                    $(this).prop('checked', a.tools.indexOf($(this).val()) !== -1);
                });
                form.render('checkbox');
            }
            // 勾选该 Agent 的需审批工具名单
            var apTools = a.approval_tools || [];
            $('#approvalToolsBox input[name="approval_tools"]').each(function(){
                $(this).prop('checked', apTools.indexOf($(this).val()) !== -1);
            });
            form.render('checkbox');
            layer.msg('已回填 Agent「'+escapeHtml(a.name)+'」配置', {icon:1, time:1200});
        });
    });

    var typeMap = { thought:'思考', action:'行动', observation:'观察', final:'最终答案', approval:'审批' };

    // 当前会话标识（首次运行由后端返回后记住，实现会话短期记忆延续）
    var currentSessionId = '';
    var roleMap = { user:'用户', assistant:'助手' };

    function updateSessionText(){
        $('#sessionIdText').text(currentSessionId ? currentSessionId : '新会话（首次运行后创建）');
    }

    // 渲染会话记忆列表
    function renderMemories(list){
        var box = $('#memoryList');
        if(!list || list.length === 0){
            box.hide().empty();
            return;
        }
        var h = '';
        $.each(list, function(i, m){
            h += '<div class="memory-item"><span class="memory-role role-'+m.role+'">'+(roleMap[m.role]||m.role)+'</span>'+escapeHtml(m.content)+'</div>';
        });
        box.html(h).show();
    }

    // 加载当前会话的记忆历史
    function loadMemories(){
        if(!currentSessionId){ renderMemories([]); return; }
        $.get('/user/api/cmspro/flow/agent-run/memories', {session_id: currentSessionId}, function(res){
            if(res.code !== 0){ return; }
            renderMemories(res.data.list);
        });
    }

    // 新建会话：清空会话上下文，开始全新对话
    $('#btnNewSession').click(function(){
        currentSessionId = '';
        updateSessionText();
        renderMemories([]);
        $('#runMeta').text('尚未运行');
        $('#finalBox').empty();
        $('#stepsBox').empty();
        $('#approvalBox').empty();
        $('#resumeBox').empty();
        layer.msg('已开始新会话', {icon:1, time:1000});
    });

    // 清空当前会话记忆
    $('#btnClearMemory').click(function(){
        if(!currentSessionId){ layer.msg('当前无会话记忆', {icon:0}); return; }
        layer.confirm('确定清空当前会话的记忆吗？', {icon:3, title:'提示'}, function(idx){
            $.post('/user/api/cmspro/flow/agent-run/clear-memory', {session_id: currentSessionId}, function(res){
                layer.close(idx);
                if(res.code !== 0){ layer.msg(res.message || '清空失败', {icon:2}); return; }
                layer.msg('已清空 '+res.data.deleted+' 条记忆', {icon:1, time:1200});
                renderMemories([]);
            }).fail(function(){ layer.close(idx); layer.msg('请求失败', {icon:2}); });
        });
    });

    function renderSteps(steps){
        var box = $('#stepsBox');
        box.empty();
        if(!steps || steps.length === 0){
            box.html('<div style="color:#999;font-size:13px;">无步骤记录</div>');
            return;
        }
        $.each(steps, function(i, s){
            var h = '<div class="step-item">';
            // 逐步 Tracing 指标徽标：耗时 + token
            var metrics = '';
            if(s.latency_ms !== undefined && s.latency_ms !== null){
                metrics += '<span class="step-metric metric-latency">'+s.latency_ms+' ms</span>';
            }
            if(s.total_tokens){
                metrics += '<span class="step-metric metric-token">'+s.total_tokens+' tok</span>';
            }
            h += '<div class="step-head"><span class="step-type type-'+s.type+'">'+(typeMap[s.type]||s.type)+'</span> 第 '+s.step_no+' 步 '+metrics+' <span style="float:right;">'+escapeHtml(s.create_time)+'</span></div>';
            if(s.thought){
                h += '<div class="step-body">'+escapeHtml(s.thought)+'</div>';
            }
            if(s.tool_name){
                h += '<div class="step-body"><b>工具：</b>'+escapeHtml(s.tool_name)+' <span style="color:'+(s.tool_success?'#67c23a':'#f56c6c')+';">['+(s.tool_success?'成功':'失败')+']</span></div>';
                if(s.tool_arguments){
                    h += '<div class="step-code">入参：'+escapeHtml(JSON.stringify(s.tool_arguments))+'</div>';
                }
            }
            if(s.observation){
                h += '<div class="step-code">'+escapeHtml(s.observation)+'</div>';
            }
            // 错误明细（失败步）
            if(s.error){
                h += '<div class="step-error"><b>错误：</b>'+escapeHtml(s.error)+'</div>';
            }
            h += '</div>';
            box.append(h);
        });
    }

    // 渲染待审批面板：展示命中审批名单的工具调用摘要 + 通过/拒绝操作
    function renderApproval(pa){
        var ab = $('#approvalBox');
        var h = '<div class="approval-box" data-run-id="'+pa.run_id+'">';
        h += '<div class="ap-title"><i class="fa fa-exclamation-triangle"></i> 待人工审批（第 '+pa.step_no+' 步）</div>';
        if(pa.summary){
            h += '<div class="ap-summary">'+escapeHtml(pa.summary)+'</div>';
        }
        var calls = pa.tool_calls || [];
        $.each(calls, function(i, c){
            var fn = c['function'] || {};
            h += '<div class="ap-tool"><b>工具：</b>'+escapeHtml(fn.name || '')+'<div class="ap-code">入参：'+escapeHtml(fn.arguments || '{}')+'</div></div>';
        });
        h += '<div style="margin:8px 0;"><textarea class="layui-textarea ap-comment" placeholder="审批意见（可选）"></textarea></div>';
        h += '<div><button type="button" class="layui-btn layui-btn-sm layui-btn-normal ap-approve"><i class="fa fa-check"></i> 通过并继续</button> ';
        h += '<button type="button" class="layui-btn layui-btn-sm layui-btn-danger ap-reject"><i class="fa fa-times"></i> 拒绝</button></div>';
        h += '</div>';
        ab.html(h);
    }

    // 审批决策提交（通过/拒绝），复用续跑机制恢复运行
    function submitApproval(runId, approved){
        var ab = $('#approvalBox');
        var comment = ab.find('.ap-comment').val() || '';
        var isAsync = $('#asyncSwitch').prop('checked');
        stopPoll();
        var loading = layer.load(2);
        $('#runMeta').text(approved ? (isAsync ? '审批通过，入队恢复中...' : '审批通过，恢复中...') : '正在拒绝...');
        $.post('/user/api/cmspro/flow/agent-run/approve', {
            run_id: runId,
            approved: approved ? 1 : 0,
            comment: comment,
            async: isAsync ? 1 : 0
        }, function(res){
            layer.close(loading);
            if(res.code !== 0){ layer.msg(res.message || '审批提交失败', {icon:2}); return; }
            ab.empty();
            if(res.data && res.data.async){
                layer.msg('审批已提交，正在轮询进度...', {icon:1, time:1500});
                $('#runMeta').text('恢复中...');
                pollDetail(res.data.run_id || runId);
            } else {
                layer.msg(res.message || (approved ? '已通过' : '已拒绝'), {icon:1, time:1200});
                loadDetail((res.data && res.data.run_id) || runId);
                loadMemories();
            }
        }).fail(function(){ layer.close(loading); layer.msg('请求失败', {icon:2}); });
    }

    // 审批按钮事件委托
    $('#approvalBox').on('click', '.ap-approve', function(){
        var runId = parseInt($(this).closest('.approval-box').data('run-id')) || 0;
        if(!runId){ return; }
        submitApproval(runId, true);
    });
    $('#approvalBox').on('click', '.ap-reject', function(){
        var runId = parseInt($(this).closest('.approval-box').data('run-id')) || 0;
        if(!runId){ return; }
        layer.confirm('确定拒绝执行这些工具吗？拒绝后 Agent 将得知调用被人工否决。', {icon:3, title:'提示'}, function(idx){
            layer.close(idx);
            submitApproval(runId, false);
        });
    });

    function loadDetail(runId, cb){
        $.get('/user/api/cmspro/flow/agent-run/detail', {run_id: runId}, function(res){
            if(res.code !== 0){ return; }
            var run = res.data.run;
            var tokenText = run.total_tokens;
            if(run.prompt_tokens || run.completion_tokens){
                tokenText += '（入'+(run.prompt_tokens||0)+'/出'+(run.completion_tokens||0)+'）';
            }
            var metaHtml = '运行 #'+run.id+'　状态：'+escapeHtml(run.status_name)+'　步数：'+run.steps_count+'/'+run.max_steps+'　Token：'+tokenText+'　耗时：'+run.duration+'ms';
            if(run.stop_reason_name){
                metaHtml += '　终止原因：<span style="color:#e6a23c;">'+escapeHtml(run.stop_reason_name)+'</span>';
            }
            $('#runMeta').html(metaHtml);
            // 可续跑状态（3=达上限，4=已中断）展示「继续运行」按钮
            var rb = $('#resumeBox');
            rb.empty();
            if(run.status === 3 || run.status === 4){
                rb.html('<div style="margin-bottom:10px;"><button type="button" class="layui-btn layui-btn-warm layui-btn-sm" id="btnResume" data-run-id="'+run.id+'"><i class="fa fa-play-circle"></i> 继续运行</button> <span style="color:#e6a23c;font-size:12px;">当前运行未完成，可从断点续跑</span></div>');
            }
            // 待审批状态（6）展示审批面板
            var ab = $('#approvalBox');
            ab.empty();
            if(run.status === 6 && res.data.pending_approval){
                renderApproval(res.data.pending_approval);
            }
            var fb = $('#finalBox');
            fb.empty();
            if(run.final_output){
                fb.html('<div class="final-box"><b>最终答案：</b><br>'+escapeHtml(run.final_output)+'</div>');
            } else if(run.error){
                fb.html('<div class="final-box" style="background:#fef0f0;border-color:#fbc4c4;"><b>错误：</b>'+escapeHtml(run.error)+'</div>');
            }
            renderSteps(res.data.steps);
            if(typeof cb === 'function'){ cb(run); }
        });
    }

    // 异步进度轮询：每 2 秒拉一次详情，直到终态或超过最大次数
    var pollTimer = null;
    function stopPoll(){ if(pollTimer){ clearTimeout(pollTimer); pollTimer = null; } }
    function pollDetail(runId){
        stopPoll();
        var maxTimes = 150; // 150 × 2s ≈ 5 分钟，防 worker 未启动时无限轮询
        var times = 0;
        function tick(){
            times++;
            loadDetail(runId, function(run){
                // 终态：0失败 1成功 3达上限 4已中断 6待审批 → 停止；2运行中 5排队中 → 继续
                if(run.status === 2 || run.status === 5){
                    if(times >= maxTimes){
                        $('#runMeta').append('　<span style="color:#f56c6c;">（轮询超时，请确认队列 worker 是否已启动）</span>');
                        stopPoll();
                        return;
                    }
                    pollTimer = setTimeout(tick, 2000);
                } else {
                    stopPoll();
                    loadMemories();
                }
            });
        }
        tick();
    }

    // 继续运行（续跑）：事件委托，从 resumeBox 中的按钮触发
    $('#resumeBox').on('click', '#btnResume', function(){
        var runId = parseInt($(this).data('run-id')) || 0;
        if(!runId){ return; }
        var isAsync = $('#asyncSwitch').prop('checked');
        stopPoll();
        var loading = layer.load(2);
        $('#runMeta').text(isAsync ? '入队续跑中...' : '续跑中...');
        $.post('/user/api/cmspro/flow/agent-run/resume', {run_id: runId, async: isAsync ? 1 : 0}, function(res){
            layer.close(loading);
            if(res.code !== 0){
                layer.msg(res.message || '续跑失败', {icon:2});
                return;
            }
            if(res.data.session_id){
                currentSessionId = res.data.session_id;
                updateSessionText();
            }
            if(res.data.async){
                layer.msg('续跑已入队，正在轮询进度...', {icon:1, time:1500});
                $('#runMeta').text('排队中...');
                pollDetail(res.data.run_id);
            } else {
                layer.msg(res.message || '续跑结束', {icon:1, time:1200});
                loadDetail(res.data.run_id);
                loadMemories();
            }
        }).fail(function(){
            layer.close(loading);
            layer.msg('请求失败', {icon:2});
        });
    });

    $('#btnRun').click(function(){
        var goal = $('textarea[name="goal"]').val().trim();
        if(!goal){ layer.msg('请填写运行目标', {icon:0}); return; }
        var tools = [];
        $('#toolsBox input[name="tools"]:checked').each(function(){ tools.push($(this).val()); });
        var approvalTools = [];
        $('#approvalToolsBox input[name="approval_tools"]:checked').each(function(){ approvalTools.push($(this).val()); });
        var isAsync = $('#asyncSwitch').prop('checked');

        var payload = {
            flow_id: flowId,
            agent_def_id: parseInt($('#agentDefSelect').val()) || 0,
            session_id: currentSessionId,
            goal: goal,
            system_prompt: $('textarea[name="system_prompt"]').val().trim(),
            max_steps: parseInt($('input[name="max_steps"]').val()) || 10,
            tools: tools,
            approval_tools: approvalTools,
            async: isAsync ? 1 : 0
        };

        stopPoll();
        var loading = layer.load(2);
        $('#runMeta').text(isAsync ? '入队中...' : '运行中...');
        $('#finalBox').empty();
        $('#stepsBox').empty();
        $('#resumeBox').empty();
        $('#approvalBox').empty();

        $.post('/user/api/cmspro/flow/agent-run/start', payload, function(res){
            layer.close(loading);
            if(res.code !== 0){
                layer.msg(res.message || '运行失败', {icon:2});
                return;
            }
            // 记住后端返回的会话标识，实现会话短期记忆延续
            if(res.data.session_id){
                currentSessionId = res.data.session_id;
                updateSessionText();
            }
            if(res.data.async){
                // 异步：进入轮询进度
                layer.msg('已进入执行队列，正在轮询进度...', {icon:1, time:1500});
                $('#runMeta').text('排队中...');
                pollDetail(res.data.run_id);
            } else {
                layer.msg(res.message || '运行结束', {icon:1, time:1200});
                loadDetail(res.data.run_id);
                loadMemories();
            }
        }).fail(function(){
            layer.close(loading);
            layer.msg('请求失败', {icon:2});
        });
    });

    $('#btnBack').click(function(){
        if(flowId > 0){ location.href = '/user/cmspro/flow/execute/'+flowId; }
        else { location.href = '/user/cmspro/flow/'; }
    });
});
</script>
</body>
</html>
