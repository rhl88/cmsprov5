<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>风控规则</title>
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
            <form class="layui-form" lay-filter="ruleFilter">
                <div class="layui-form-item layui-inline-group">
                    <div class="layui-inline">
                        <label class="layui-form-label">规则类型</label>
                        <div class="layui-input-inline" style="width:140px;">
                            <select name="rule_type">
                                <option value="">全部类型</option>
                                <option value="ip">IP规则</option>
                                <option value="frequency">频率规则</option>
                                <option value="device">设备规则</option>
                                <option value="behavior">行为规则</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">状态</label>
                        <div class="layui-input-inline" style="width:100px;">
                            <select name="status">
                                <option value="">全部</option>
                                <option value="1">启用</option>
                                <option value="0">禁用</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <button class="layui-btn layui-btn-sm" lay-submit lay-filter="btnSearch"><i class="fa fa-search"></i> 查询</button>
                        <button type="reset" class="layui-btn layui-btn-sm layui-btn-primary"><i class="fa fa-refresh"></i> 重置</button>
                    </div>
                </div>
            </form>
            <table id="rule-table" lay-filter="rule-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="rule-toolbar">
    <button class="layui-btn layui-btn-sm" lay-event="add"><i class="fa fa-plus"></i> 新增规则</button>
</script>

<script type="text/html" id="rule-action-tpl">
@verbatim
{{# if(d.action === 'block'){ }}
    <span class="layui-badge">拦截</span>
{{# } else if(d.action === 'challenge'){ }}
    <span class="layui-badge layui-bg-orange">验证</span>
{{# } else { }}
    <span class="layui-badge layui-bg-blue">记录</span>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="rule-status-tpl">
@verbatim
{{# if(d.status == 1){ }}
    <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="启用|禁用" lay-filter="rule-status" {{ d.status == 1 ? 'checked' : '' }} />
{{# } else { }}
    <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="启用|禁用" lay-filter="rule-status" {{ d.status == 1 ? 'checked' : '' }} />
{{# } }}
@endverbatim
</script>

<script type="text/html" id="rule-bar">
@verbatim
    <a class="layui-btn layui-btn-xs" lay-event="edit">编辑</a>
    <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="del">删除</a>
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery', 'layer'], function(){
    var table = layui.table,
        form = layui.form,
        $ = layui.jquery,
        layer = layui.layer;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    var cols = [[
        { type: 'checkbox', fixed: 'left' },
        { title: 'ID', field: 'id', align: 'center', width: 70, sort: true },
        { title: '规则名称', field: 'rule_name', minWidth: 120 },
        { title: '规则标识', field: 'rule_code', width: 120 },
        { title: '规则类型', field: 'rule_type', width: 100, align: 'center' },
        { title: '触发条件', field: 'conditions', width: 180, templet: function(d) { return '<span title="' + htmlspecialchars(JSON.stringify(d.conditions)) + '">' + truncate(JSON.stringify(d.conditions), 30) + '</span>'; } },
        { title: '执行动作', field: 'action', width: 80, align: 'center', templet: '#rule-action-tpl' },
        { title: '优先级', field: 'priority', width: 80, align: 'center', sort: true },
        { title: '状态', field: 'status', width: 100, align: 'center', templet: '#rule-status-tpl' },
        { title: '操作', toolbar: '#rule-bar', width: 130, align: 'center', fixed: 'right' }
    ]];

    function truncate(str, len) {
        if (!str) return '-';
        return str.length > len ? str.substring(0, len) + '...' : str;
    }

    function htmlspecialchars(str) {
        if (!str) return '';
        return str.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    table.render({
        elem: '#rule-table',
        url: '/api/admin/unilogin/risk-rules',
        page: { layout: ['count','prev','page','next','limit'], groups: 5, limit: 15, limits: [10,15,30,50] },
        cols: cols,
        skin: false,
        toolbar: '#rule-toolbar',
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

    form.on('switch(rule-status)', function(obj) {
        var id = this.value;
        $.ajax({
            url: '/api/admin/unilogin/risk-rules/' + id,
            type: 'PUT',
            contentType: 'application/json',
            data: JSON.stringify({ status: obj.elem.checked ? 1 : 0 }),
            success: function(res) {
                if (res.code === 0) { layer.msg('状态更新成功', {icon:1}); }
                else { layer.msg(res.message, {icon:2}); $(obj.elem).prop('checked', !obj.elem.checked); form.render(); }
            },
            error: function() { layer.msg('请求失败', {icon:2}); $(obj.elem).prop('checked', !obj.elem.checked); form.render(); }
        });
    });

    form.on('submit(btnSearch)', function(data) {
        table.reload('rule-table', { where: data.field, page: {curr:1} });
        return false;
    });

    table.on('toolbar(rule-table)', function(obj) {
        if (obj.event === 'add') {
            openRuleForm('新增规则', null);
        } else if (obj.event === 'refresh') {
            table.reload('rule-table');
        }
    });

    table.on('tool(rule-table)', function(obj) {
        if (obj.event === 'edit') {
            openRuleForm('编辑规则', obj.data);
        } else if (obj.event === 'del') {
            layer.confirm('确定删除此规则？', {icon:3}, function(idx) {
                layer.close(idx);
                $.ajax({ url:'/api/admin/unilogin/risk-rules/' + obj.data.id, type:'DELETE', dataType:'json',
                    success: function(res) {
                        if (res.code === 0) { layer.msg('删除成功', {icon:1}, function(){ table.reload('rule-table'); }); }
                        else { layer.msg(res.message, {icon:2}); }
                    },
                    error: function() { layer.msg('请求失败', {icon:2}); }
                });
            });
        }
    });

    function openRuleForm(title, data) {
        var conditionsStr = data && data.conditions ? JSON.stringify(data.conditions, null, 2) : '';
        layer.open({
            type: 1,
            title: title,
            area: ['600px', '520px'],
            content: '<div style="padding:15px;">'
                + '<form class="layui-form" lay-filter="ruleForm">'
                + '<div class="layui-form-item"><label class="layui-form-label"><span style="color:red;">*</span> 规则名称</label><div class="layui-input-block"><input type="text" name="rule_name" lay-verify="required" lay-reqtext="请输入规则名称" placeholder="请输入规则名称" class="layui-input" autocomplete="off"></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label"><span style="color:red;">*</span> 规则标识</label><div class="layui-input-block"><input type="text" name="rule_code" lay-verify="required" lay-reqtext="请输入规则标识" placeholder="如：ip_frequency_check" class="layui-input" autocomplete="off"></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label"><span style="color:red;">*</span> 规则类型</label><div class="layui-input-block"><select name="rule_type" lay-verify="required"><option value="">请选择</option><option value="ip">IP规则</option><option value="frequency">频率规则</option><option value="device">设备规则</option><option value="behavior">行为规则</option></select></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label"><span style="color:red;">*</span> 触发条件</label><div class="layui-input-block"><textarea name="conditions" lay-verify="required" lay-reqtext="请输入触发条件" placeholder=\'如：{"max_attempts":5,"window_minutes":10}\' class="layui-textarea" style="height:100px;">' + conditionsStr + '</textarea></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label"><span style="color:red;">*</span> 执行动作</label><div class="layui-input-block"><select name="action" lay-verify="required"><option value="">请选择</option><option value="block">拦截</option><option value="challenge">验证</option><option value="log">记录</option></select></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label">优先级</label><div class="layui-input-block"><input type="number" name="priority" value="0" class="layui-input" autocomplete="off"></div></div>'
                + '<div class="layui-form-item" style="text-align:center;"><button type="button" class="layui-btn" id="btnSaveRule" lay-submit lay-filter="btnSaveRule">保存</button></div>'
                + '</form></div>',
            success: function(layero) {
                if (data) {
                    form.val('ruleForm', {
                        rule_name: data.rule_name,
                        rule_code: data.rule_code,
                        rule_type: data.rule_type,
                        action: data.action,
                        priority: data.priority
                    });
                    layero.find('input[name="rule_code"]').prop('disabled', true);
                }
                form.render();
                form.on('submit(btnSaveRule)', function(formData) {
                    var editId = data ? data.id : null;
                    var url = editId ? '/api/admin/unilogin/risk-rules/' + editId : '/api/admin/unilogin/risk-rules';
                    var method = editId ? 'PUT' : 'POST';
                    var postData = formData.field;
                    try {
                        postData.conditions = JSON.parse(postData.conditions);
                    } catch(e) {
                        layer.msg('触发条件必须是有效的JSON格式', {icon:2});
                        return false;
                    }
                    $.ajax({ url: url, type: method, contentType: 'application/json', data: JSON.stringify(postData),
                        success: function(res) {
                            if (res.code === 0) { layer.msg('保存成功', {icon:1}, function(){ layer.closeAll(); table.reload('rule-table'); }); }
                            else { layer.msg(res.message, {icon:2}); }
                        },
                        error: function() { layer.msg('请求失败', {icon:2}); }
                    });
                    return false;
                });
            }
        });
    }
});
</script>
</body>
</html>
