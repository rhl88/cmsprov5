<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>通知模板</title>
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
            <table id="template-table" lay-filter="template-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="template-toolbar">
    <button class="layui-btn layui-btn-sm" lay-event="add"><i class="fa fa-plus"></i> 新增模板</button>
</script>

<script type="text/html" id="template-type-tpl">
@verbatim
{{# if(d.type === 'payment'){ }}
    <span class="layui-badge layui-bg-blue">支付通知</span>
{{# } else if(d.type === 'refund'){ }}
    <span class="layui-badge layui-bg-orange">退款通知</span>
{{# } else if(d.type === 'close'){ }}
    <span class="layui-badge layui-bg-gray">关闭通知</span>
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
        { title: '模板名称', field: 'name', minWidth: 120 },
        { title: '类型', field: 'type', align: 'center', width: 110, templet: '#template-type-tpl' },
        { title: '描述', field: 'description', minWidth: 150 },
        { title: '更新时间', field: 'update_time', width: 170 },
        { title: '操作', toolbar: '#template-bar', align: 'center', width: 130, fixed: 'right' }
    ]];

    table.render({
        elem: '#template-table',
        url: '/admin/payment/api/notify/templates',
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

    function openTemplateForm(data) {
        var title = data ? '编辑模板：' + data.name : '新增模板';
        var content = '<div style="padding:20px;">'
            + '<form class="layui-form" lay-filter="templateForm">'
            + '<input type="hidden" name="id" value="' + (data ? data.id : '') + '">'
            + '<div class="layui-form-item"><label class="layui-form-label">模板名称</label><div class="layui-input-block"><input type="text" name="name" value="' + (data ? data.name : '') + '" placeholder="模板名称" class="layui-input" lay-verify="required"></div></div>'
            + '<div class="layui-form-item"><label class="layui-form-label">类型</label><div class="layui-input-block"><select name="type" lay-verify="required">'
            + '<option value="">请选择</option>'
            + '<option value="payment"' + (data && data.type === 'payment' ? ' selected' : '') + '>支付通知</option>'
            + '<option value="refund"' + (data && data.type === 'refund' ? ' selected' : '') + '>退款通知</option>'
            + '<option value="close"' + (data && data.type === 'close' ? ' selected' : '') + '>关闭通知</option>'
            + '</select></div></div>'
            + '<div class="layui-form-item"><label class="layui-form-label">描述</label><div class="layui-input-block"><input type="text" name="description" value="' + (data ? data.description || '' : '') + '" placeholder="模板描述" class="layui-input"></div></div>'
            + '<div class="layui-form-item layui-form-text"><label class="layui-form-label">模板内容</label><div class="layui-input-block"><textarea name="content" placeholder="支持变量：@{{trade_no}}, @{{amount}}, @{{status}}, @{{out_trade_no}}" class="layui-textarea" style="height:200px;">' + (data ? data.content || '' : '') + '</textarea></div></div>'
            + '<div class="layui-form-item" style="text-align:center;margin-top:15px;">'
            + '<button class="layui-btn" lay-submit lay-filter="btnSaveTemplate">保存</button>'
            + '<button type="button" class="layui-btn layui-btn-primary" id="btnCancelTemplate">取消</button>'
            + '</div></form></div>';

        layer.open({
            type: 1, title: title, area: ['600px', '520px'], content: content,
            success: function(layero) {
                form.render(null, 'templateForm');
                layero.find('#btnCancelTemplate').on('click', function() { layer.closeAll(); });
                form.on('submit(btnSaveTemplate)', function(formData) {
                    var id = formData.field.id;
                    var url = id ? '/admin/payment/api/notify/templates/' + id : '/admin/payment/api/notify/templates';
                    var method = id ? 'PUT' : 'POST';
                    $.ajax({
                        url: url, type: method, contentType: 'application/json',
                        data: JSON.stringify(formData.field),
                        success: function(res) {
                            if (res.code === 0) {
                                layer.msg('保存成功', {icon:1}, function() { layer.closeAll(); table.reload('template-table'); });
                            } else { layer.msg(res.message || '保存失败', {icon:2}); }
                        },
                        error: function() { layer.msg('请求失败', {icon:2}); }
                    });
                    return false;
                });
            }
        });
    }

    table.on('toolbar(template-table)', function(obj) {
        if (obj.event === 'add') {
            openTemplateForm(null);
        } else if (obj.event === 'refresh') {
            table.reload('template-table');
        }
    });

    table.on('tool(template-table)', function(obj) {
        if (obj.event === 'edit') {
            openTemplateForm(obj.data);
        } else if (obj.event === 'del') {
            layer.confirm('确定删除此模板？', {icon:3}, function(idx) {
                layer.close(idx);
                var loadIdx = layer.load();
                $.ajax({ url:'/admin/payment/api/notify/templates/'+obj.data.id, type:'DELETE', dataType:'json',
                    success: function(res) {
                        layer.close(loadIdx);
                        if (res.code === 0) { layer.msg('删除成功', {icon:1}, function(){ table.reload('template-table'); }); }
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
