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
            <table id="risk-table" lay-filter="risk-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="risk-toolbar">
    <button class="layui-btn layui-btn-sm" lay-event="add"><i class="fa fa-plus"></i> 新增规则</button>
</script>

<script type="text/html" id="risk-type-tpl">
@verbatim
{{# if(d.type === 'amount_limit'){ }}
    <span class="layui-badge layui-bg-blue">金额限制</span>
{{# } else if(d.type === 'frequency'){ }}
    <span class="layui-badge layui-bg-green">频率限制</span>
{{# } else if(d.type === 'ip_blacklist'){ }}
    <span class="layui-badge layui-bg-orange">IP黑名单</span>
{{# } else if(d.type === 'device'){ }}
    <span class="layui-badge">设备指纹</span>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="risk-action-tpl">
@verbatim
{{# if(d.action === 'captcha'){ }}
    <span class="layui-badge layui-bg-blue">验证码</span>
{{# } else if(d.action === 'review'){ }}
    <span class="layui-badge layui-bg-orange">人工审核</span>
{{# } else if(d.action === 'reject'){ }}
    <span class="layui-badge">拒绝</span>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="risk-status-tpl">
@verbatim
{{# if(d.status == 1){ }}
    <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="启用|禁用" lay-filter="risk-status" {{ d.status == 1 ? 'checked' : '' }} />
{{# } else { }}
    <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="启用|禁用" lay-filter="risk-status" {{ d.status == 1 ? 'checked' : '' }} />
{{# } }}
@endverbatim
</script>

<script type="text/html" id="risk-bar">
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
        { title: '名称', field: 'name', minWidth: 120 },
        { title: '类型', field: 'type', align: 'center', width: 110, templet: '#risk-type-tpl' },
        { title: '动作', field: 'action', align: 'center', width: 110, templet: '#risk-action-tpl' },
        { title: '优先级', field: 'priority', align: 'center', width: 80, sort: true },
        { title: '状态', field: 'status', align: 'center', width: 110, templet: '#risk-status-tpl' },
        { title: '操作', toolbar: '#risk-bar', align: 'center', width: 130, fixed: 'right' }
    ]];

    table.render({
        elem: '#risk-table',
        url: '/admin/payment/api/risk/rules',
        page: { layout: ['count','prev','page','next','limit'], groups: 5, limit: 15, limits: [10,15,30,50] },
        cols: cols,
        skin: false,
        toolbar: '#risk-toolbar',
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

    form.on('switch(risk-status)', function(obj) {
        var id = this.value;
        $.ajax({
            url: '/admin/payment/api/risk/rules/' + id + '/status',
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

    function openRuleForm(data) {
        var title = data ? '编辑规则：' + data.name : '新增规则';
        var content = '<div style="padding:20px;">'
            + '<form class="layui-form" lay-filter="ruleForm">'
            + '<input type="hidden" name="id" value="' + (data ? data.id : '') + '">'
            + '<div class="layui-form-item"><label class="layui-form-label">名称</label><div class="layui-input-block"><input type="text" name="name" value="' + (data ? data.name : '') + '" placeholder="规则名称" class="layui-input" lay-verify="required"></div></div>'
            + '<div class="layui-form-item"><label class="layui-form-label">类型</label><div class="layui-input-block"><select name="type" lay-verify="required">'
            + '<option value="">请选择</option>'
            + '<option value="amount_limit"' + (data && data.type === 'amount_limit' ? ' selected' : '') + '>金额限制</option>'
            + '<option value="frequency"' + (data && data.type === 'frequency' ? ' selected' : '') + '>频率限制</option>'
            + '<option value="ip_blacklist"' + (data && data.type === 'ip_blacklist' ? ' selected' : '') + '>IP黑名单</option>'
            + '<option value="device"' + (data && data.type === 'device' ? ' selected' : '') + '>设备指纹</option>'
            + '</select></div></div>'
            + '<div class="layui-form-item"><label class="layui-form-label">动作</label><div class="layui-input-block"><select name="action" lay-verify="required">'
            + '<option value="">请选择</option>'
            + '<option value="captcha"' + (data && data.action === 'captcha' ? ' selected' : '') + '>验证码</option>'
            + '<option value="review"' + (data && data.action === 'review' ? ' selected' : '') + '>人工审核</option>'
            + '<option value="reject"' + (data && data.action === 'reject' ? ' selected' : '') + '>拒绝</option>'
            + '</select></div></div>'
            + '<div class="layui-form-item"><label class="layui-form-label">优先级</label><div class="layui-input-inline" style="width:150px;"><input type="number" name="priority" value="' + (data ? data.priority : 0) + '" class="layui-input"></div></div>'
            + '<div class="layui-form-item" style="text-align:center;margin-top:20px;">'
            + '<button class="layui-btn" lay-submit lay-filter="btnSaveRule">保存</button>'
            + '<button type="button" class="layui-btn layui-btn-primary" id="btnCancelRule">取消</button>'
            + '</div></form></div>';

        layer.open({
            type: 1, title: title, area: ['500px', '420px'], content: content,
            success: function(layero) {
                form.render(null, 'ruleForm');
                layero.find('#btnCancelRule').on('click', function() { layer.closeAll(); });
                form.on('submit(btnSaveRule)', function(formData) {
                    var id = formData.field.id;
                    var url = id ? '/admin/payment/api/risk/rules/' + id : '/admin/payment/api/risk/rules';
                    var method = id ? 'PUT' : 'POST';
                    $.ajax({
                        url: url, type: method, contentType: 'application/json',
                        data: JSON.stringify(formData.field),
                        success: function(res) {
                            if (res.code === 0) {
                                layer.msg('保存成功', {icon:1}, function() { layer.closeAll(); table.reload('risk-table'); });
                            } else { layer.msg(res.message || '保存失败', {icon:2}); }
                        },
                        error: function() { layer.msg('请求失败', {icon:2}); }
                    });
                    return false;
                });
            }
        });
    }

    table.on('toolbar(risk-table)', function(obj) {
        if (obj.event === 'add') {
            openRuleForm(null);
        } else if (obj.event === 'refresh') {
            table.reload('risk-table');
        }
    });

    table.on('tool(risk-table)', function(obj) {
        if (obj.event === 'edit') {
            openRuleForm(obj.data);
        } else if (obj.event === 'del') {
            layer.confirm('确定删除此规则？', {icon:3}, function(idx) {
                layer.close(idx);
                var loadIdx = layer.load();
                $.ajax({ url:'/admin/payment/api/risk/rules/'+obj.data.id, type:'DELETE', dataType:'json',
                    success: function(res) {
                        layer.close(loadIdx);
                        if (res.code === 0) { layer.msg('删除成功', {icon:1}, function(){ table.reload('risk-table'); }); }
                        else { layer.msg(res.message, {icon:2}); }
                    },
                    error: function() { layer.close(loadIdx); layer.msg('请求失败', {icon:2}); }
                });
            });
        }
    });
});
</script>
</body>
</html>
