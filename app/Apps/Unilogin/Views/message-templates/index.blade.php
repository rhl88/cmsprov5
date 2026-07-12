<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>消息模板</title>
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
            <form class="layui-form" lay-filter="templateFilter">
                <div class="layui-form-item layui-inline-group">
                    <div class="layui-inline">
                        <label class="layui-form-label">模板类型</label>
                        <div class="layui-input-inline" style="width:120px;">
                            <select name="template_type">
                                <option value="">全部类型</option>
                                <option value="1">邮件</option>
                                <option value="2">短信</option>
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
            <table id="template-table" lay-filter="template-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="template-toolbar">
    <button class="layui-btn layui-btn-sm" lay-event="add"><i class="fa fa-plus"></i> 新增模板</button>
</script>

<script type="text/html" id="template-type-tpl">
@verbatim
{{# if(d.template_type == 1){ }}
    <span class="layui-badge layui-bg-blue">邮件</span>
{{# } else { }}
    <span class="layui-badge layui-bg-green">短信</span>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="template-status-tpl">
@verbatim
{{# if(d.status == 1){ }}
    <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="启用|禁用" lay-filter="template-status" {{ d.status == 1 ? 'checked' : '' }} />
{{# } else { }}
    <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="启用|禁用" lay-filter="template-status" {{ d.status == 1 ? 'checked' : '' }} />
{{# } }}
@endverbatim
</script>

<script type="text/html" id="template-bar">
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
        { title: '模板代码', field: 'template_code', width: 130 },
        { title: '模板名称', field: 'template_name', minWidth: 120 },
        { title: '类型', field: 'template_type', width: 80, align: 'center', templet: '#template-type-tpl' },
        { title: '邮件主题', field: 'subject', width: 160 },
        { title: '状态', field: 'status', width: 100, align: 'center', templet: '#template-status-tpl' },
        { title: '创建时间', field: 'create_time', width: 170 },
        { title: '操作', toolbar: '#template-bar', width: 130, align: 'center', fixed: 'right' }
    ]];

    table.render({
        elem: '#template-table',
        url: '/api/admin/unilogin/message-templates',
        page: { layout: ['count','prev','page','next','limit'], groups: 5, limit: 15, limits: [10,15,30,50] },
        cols: cols,
        skin: false,
        toolbar: '#template-toolbar',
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

    form.on('switch(template-status)', function(obj) {
        var id = this.value;
        $.ajax({
            url: '/api/admin/unilogin/message-templates/' + id,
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
        table.reload('template-table', { where: data.field, page: {curr:1} });
        return false;
    });

    table.on('toolbar(template-table)', function(obj) {
        if (obj.event === 'add') {
            openTemplateForm('新增模板', null);
        } else if (obj.event === 'refresh') {
            table.reload('template-table');
        }
    });

    table.on('tool(template-table)', function(obj) {
        if (obj.event === 'edit') {
            openTemplateForm('编辑模板', obj.data);
        } else if (obj.event === 'del') {
            layer.confirm('确定删除此模板？', {icon:3}, function(idx) {
                layer.close(idx);
                $.ajax({ url:'/api/admin/unilogin/message-templates/' + obj.data.id, type:'DELETE', dataType:'json',
                    success: function(res) {
                        if (res.code === 0) { layer.msg('删除成功', {icon:1}, function(){ table.reload('template-table'); }); }
                        else { layer.msg(res.message, {icon:2}); }
                    },
                    error: function() { layer.msg('请求失败', {icon:2}); }
                });
            });
        }
    });

    function openTemplateForm(title, data) {
        layer.open({
            type: 1,
            title: title,
            area: ['600px', '530px'],
            content: '<div style="padding:15px;">'
                + '<form class="layui-form" lay-filter="templateForm">'
                + '<div class="layui-form-item"><label class="layui-form-label"><span style="color:red;">*</span> 模板代码</label><div class="layui-input-block"><input type="text" name="template_code" lay-verify="required" lay-reqtext="请输入模板代码" placeholder="如：login_verify_code、password_reset" class="layui-input" autocomplete="off"></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label"><span style="color:red;">*</span> 模板名称</label><div class="layui-input-block"><input type="text" name="template_name" lay-verify="required" lay-reqtext="请输入模板名称" placeholder="如：登录验证码、密码重置" class="layui-input" autocomplete="off"></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label"><span style="color:red;">*</span> 模板类型</label><div class="layui-input-block"><select name="template_type" lay-verify="required"><option value="">请选择</option><option value="1">邮件</option><option value="2">短信</option></select></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label">邮件主题</label><div class="layui-input-block"><input type="text" name="subject" placeholder="邮件模板的主题（短信模板可留空）" class="layui-input" autocomplete="off"></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label"><span style="color:red;">*</span> 模板内容</label><div class="layui-input-block"><textarea name="content" lay-verify="required" lay-reqtext="请输入模板内容" placeholder="模板内容，使用 {{变量名}} 作为占位符" class="layui-textarea" style="height:120px;"></textarea></div></div>'
                + '<div style="padding:0 0 10px 110px;color:#999;font-size:12px;">可用变量：{{username}} {{code}} {{expire_minutes}} {{app_name}} {{time}} {{ip}}</div>'
                + '<div class="layui-form-item" style="text-align:center;"><button type="button" class="layui-btn" id="btnSaveTemplate" lay-submit lay-filter="btnSaveTemplate">保存</button></div>'
                + '</form></div>',
            success: function(layero) {
                if (data) {
                    form.val('templateForm', {
                        template_code: data.template_code,
                        template_name: data.template_name,
                        template_type: String(data.template_type),
                        subject: data.subject,
                        content: data.content
                    });
                    layero.find('input[name="template_code"]').prop('disabled', true);
                }
                form.render();
                form.on('submit(btnSaveTemplate)', function(formData) {
                    var editId = data ? data.id : null;
                    var url = editId ? '/api/admin/unilogin/message-templates/' + editId : '/api/admin/unilogin/message-templates';
                    var method = editId ? 'PUT' : 'POST';
                    $.ajax({ url: url, type: method, contentType: 'application/json', data: JSON.stringify(formData.field),
                        success: function(res) {
                            if (res.code === 0) { layer.msg('保存成功', {icon:1}, function(){ layer.closeAll(); table.reload('template-table'); }); }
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
