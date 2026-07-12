<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Agent 管理</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .search-card { margin-bottom:10px; }
        .tools-box label { display:inline-block; margin:2px 4px 2px 0; }
    </style>
</head>
<body class="pear-container">
<div class="layui-card search-card">
    <div class="layui-card-body">
        <button type="button" class="layui-btn layui-btn-normal" id="btnAdd"><i class="fa fa-plus"></i> 新建 Agent</button>
        <button type="button" class="layui-btn layui-btn-primary" id="btnRefresh"><i class="fa fa-refresh"></i> 刷新</button>
    </div>
</div>
<div class="layui-card">
    <div class="layui-card-body">
        <table id="agentTable" lay-filter="agentTable"></table>
    </div>
</div>

<!-- 状态列模板 -->
<script type="text/html" id="statusTpl">
@verbatim
    {{# if(d.status === 1){ }}
    <span class="layui-badge layui-bg-green">启用</span>
    {{# } else { }}
    <span class="layui-badge layui-bg-gray">停用</span>
    {{# } }}
@endverbatim
</script>

<!-- 操作列模板 -->
<script type="text/html" id="opTpl">
@verbatim
    <button class="layui-btn layui-btn-xs" lay-event="edit"><i class="fa fa-edit"></i> 编辑</button>
    {{# if(d.status === 1){ }}
    <button class="layui-btn layui-btn-xs layui-btn-primary" lay-event="toggle">停用</button>
    {{# } else { }}
    <button class="layui-btn layui-btn-xs layui-btn-normal" lay-event="toggle">启用</button>
    {{# } }}
    <button class="layui-btn layui-btn-xs layui-btn-danger" lay-event="del"><i class="fa fa-trash"></i> 删除</button>
@endverbatim
</script>

<!-- 表单弹窗内容（隐藏，layer.open type:1 使用） -->
<div id="formWrap" style="display:none;">
    <form class="layui-form" lay-filter="agentForm" style="padding:16px 20px 0 0;">
        <input type="hidden" name="id" value="">
        <div class="layui-form-item">
            <label class="layui-form-label">名称</label>
            <div class="layui-input-block">
                <input type="text" name="name" placeholder="Agent 名称" class="layui-input" lay-verify="required">
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">描述</label>
            <div class="layui-input-block">
                <input type="text" name="description" placeholder="可选，简要描述" class="layui-input">
            </div>
        </div>
        <div class="layui-form-item layui-form-text">
            <label class="layui-form-label">角色设定</label>
            <div class="layui-input-block">
                <textarea name="persona" placeholder="定义 Agent 的角色与约束（系统提示词）" class="layui-textarea" style="height:90px;"></textarea>
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">模型</label>
            <div class="layui-input-block">
                <input type="text" name="model" placeholder="可选，留空用系统默认" class="layui-input">
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">最大步数</label>
            <div class="layui-input-block">
                <input type="number" name="max_steps" placeholder="留空用默认" min="1" max="50" class="layui-input">
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">可用工具</label>
            <div class="layui-input-block tools-box" id="toolsBox">
                <span style="font-size:12px;color:#999;">加载中...</span>
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">需审批工具</label>
            <div class="layui-input-block tools-box" id="approvalToolsBox">
                <span style="font-size:12px;color:#999;">加载中...</span>
                <div style="font-size:12px;color:#999;margin-top:2px;">勾选的工具在调用前将暂停等待人工审批（须同时属于可用工具）</div>
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">状态</label>
            <div class="layui-input-block">
                <input type="checkbox" name="status" lay-skin="switch" lay-text="启用|停用" checked>
            </div>
        </div>
    </form>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form','layer','table','jquery'], function(){
    var form = layui.form, layer = layui.layer, table = layui.table, $ = layui.jquery;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: { 401: function(){ layer.msg('登录已过期，请重新登录', {icon:2,time:1500}, function(){ top.location.href='/login'; }); } }
    });

    function escapeHtml(s){ return $('<div>').text(s == null ? '' : String(s)).html(); }

    var allTools = [];
    // 预加载工具列表（表单里勾选用）
    $.get('/user/api/cmspro/flow/designer/tools', function(res){
        if(res.code === 0 && res.data){ allTools = res.data; }
    });

    // 渲染表格
    function renderTable(){
        table.render({
            elem: '#agentTable',
            url: '/user/api/cmspro/flow/agent-def/list',
            parseData: function(res){
                return { code: res.code, msg: res.message, count: res.data ? res.data.total : 0, data: res.data ? res.data.list : [] };
            },
            page: true,
            cols: [[
                { field:'id', title:'ID', width:70 },
                { field:'name', title:'名称', width:160 },
                { field:'description', title:'描述', minWidth:160 },
                { field:'model', title:'模型', width:140 },
                { field:'max_steps', title:'步数', width:70 },
                { field:'run_count', title:'运行次数', width:90 },
                { field:'status', title:'状态', width:80, templet:'#statusTpl' },
                { field:'create_time', title:'创建时间', width:170 },
                { title:'操作', width:220, toolbar:'#opTpl', fixed:'right' }
            ]]
        });
    }
    renderTable();

    // 构建工具勾选框
    function buildTools(selected){
        selected = selected || [];
        var box = $('#toolsBox');
        if(!allTools.length){ box.html('<span style="font-size:12px;color:#999;">暂无可用工具</span>'); return; }
        var h = '';
        $.each(allTools, function(i, t){
            var checked = selected.indexOf(t.name) !== -1 ? 'checked' : '';
            h += '<input type="checkbox" name="tools['+i+']" value="'+t.name+'" title="'+escapeHtml(t.label)+'" lay-skin="primary" '+checked+'>';
        });
        box.html(h);
        form.render('checkbox');
    }

    // 构建需审批工具勾选框
    function buildApprovalTools(selected){
        selected = selected || [];
        var box = $('#approvalToolsBox');
        var tip = '<div style="font-size:12px;color:#999;margin-top:2px;">勾选的工具在调用前将暂停等待人工审批（须同时属于可用工具）</div>';
        if(!allTools.length){ box.html('<span style="font-size:12px;color:#999;">暂无可用工具</span>'+tip); return; }
        var h = '';
        $.each(allTools, function(i, t){
            var checked = selected.indexOf(t.name) !== -1 ? 'checked' : '';
            h += '<input type="checkbox" name="approval_tools['+i+']" value="'+t.name+'" title="'+escapeHtml(t.label)+'" lay-skin="primary" '+checked+'>';
        });
        box.html(h + tip);
        form.render('checkbox');
    }

    // 打开表单弹窗
    function openForm(data){
        data = data || {};
        layer.open({
            type: 1,
            title: data.id ? '编辑 Agent' : '新建 Agent',
            area: ['600px', '560px'],
            content: $('#formWrap'),
            success: function(){
                // 回填
                var f = $('form[lay-filter="agentForm"]');
                f[0].reset();
                f.find('input[name="id"]').val(data.id || '');
                f.find('input[name="name"]').val(data.name || '');
                f.find('input[name="description"]').val(data.description || '');
                f.find('textarea[name="persona"]').val(data.persona || '');
                f.find('input[name="model"]').val(data.model || '');
                f.find('input[name="max_steps"]').val(data.max_steps || '');
                var statusOn = (data.id === undefined) ? true : (data.status === 1);
                f.find('input[name="status"]').prop('checked', statusOn);
                buildTools(data.tools || []);
                buildApprovalTools(data.approval_tools || []);
                form.render(null, 'agentForm');
            },
            btn: ['保存', '取消'],
            yes: function(index){
                var f = $('form[lay-filter="agentForm"]');
                var tools = [];
                f.find('#toolsBox input[name^="tools"]:checked').each(function(){ tools.push($(this).val()); });
                var approvalTools = [];
                f.find('#approvalToolsBox input[name^="approval_tools"]:checked').each(function(){ approvalTools.push($(this).val()); });
                var payload = {
                    id: parseInt(f.find('input[name="id"]').val()) || 0,
                    name: f.find('input[name="name"]').val().trim(),
                    description: f.find('input[name="description"]').val().trim(),
                    persona: f.find('textarea[name="persona"]').val().trim(),
                    model: f.find('input[name="model"]').val().trim(),
                    max_steps: parseInt(f.find('input[name="max_steps"]').val()) || '',
                    status: f.find('input[name="status"]').prop('checked') ? 1 : 0,
                    tools: tools,
                    approval_tools: approvalTools
                };
                if(!payload.name){ layer.msg('请填写名称', {icon:0}); return; }
                $.post('/user/api/cmspro/flow/agent-def/save', payload, function(res){
                    if(res.code !== 0){ layer.msg(res.message || '保存失败', {icon:2}); return; }
                    layer.close(index);
                    layer.msg('保存成功', {icon:1, time:1000});
                    renderTable();
                }).fail(function(){ layer.msg('请求失败', {icon:2}); });
            }
        });
    }

    $('#btnAdd').click(function(){ openForm({}); });
    $('#btnRefresh').click(function(){ renderTable(); });

    // 行工具事件
    table.on('tool(agentTable)', function(obj){
        var row = obj.data;
        if(obj.event === 'edit'){
            $.get('/user/api/cmspro/flow/agent-def/detail', {id: row.id}, function(res){
                if(res.code !== 0){ layer.msg(res.message || '加载失败', {icon:2}); return; }
                openForm(res.data);
            });
        } else if(obj.event === 'toggle'){
            var next = row.status === 1 ? 0 : 1;
            $.post('/user/api/cmspro/flow/agent-def/toggle', {id: row.id, status: next}, function(res){
                if(res.code !== 0){ layer.msg(res.message || '操作失败', {icon:2}); return; }
                layer.msg('操作成功', {icon:1, time:800});
                renderTable();
            }).fail(function(){ layer.msg('请求失败', {icon:2}); });
        } else if(obj.event === 'del'){
            layer.confirm('确定删除该 Agent 吗？', {icon:3, title:'提示'}, function(idx){
                $.post('/user/api/cmspro/flow/agent-def/delete', {id: row.id}, function(res){
                    layer.close(idx);
                    if(res.code !== 0){ layer.msg(res.message || '删除失败', {icon:2}); return; }
                    layer.msg('删除成功', {icon:1, time:800});
                    renderTable();
                }).fail(function(){ layer.close(idx); layer.msg('请求失败', {icon:2}); });
            });
        }
    });
});
</script>
</body>
</html>
