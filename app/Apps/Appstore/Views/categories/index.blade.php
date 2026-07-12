<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>应用分类</title>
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
            <div style="margin-bottom:15px;">
                <button class="layui-btn layui-btn-sm" id="btnAddCategory"><i class="fa fa-plus"></i> 新增分类</button>
            </div>
            <table id="category-table" lay-filter="category-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="category-status-tpl">
@verbatim
{{# if(d.status == 1){ }}
    <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="启用|禁用" lay-filter="category-status" {{ d.status == 1 ? 'checked' : '' }} />
{{# } else { }}
    <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="启用|禁用" lay-filter="category-status" {{ d.status == 1 ? 'checked' : '' }} />
{{# } }}
@endverbatim
</script>

<script type="text/html" id="category-bar">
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

    table.render({
        elem: '#category-table',
        url: '/admin/appstore/api/categories',
        page: false,
        cols: [[
            { title: 'ID', field: 'id', width: 70, align: 'center' },
            { title: '分类名称', field: 'name', minWidth: 150 },
            { title: '编码', field: 'code', width: 150 },
            { title: '图标', field: 'icon', width: 120 },
            { title: '排序', field: 'sort', width: 80, align: 'center' },
            { title: '状态', field: 'status', width: 100, align: 'center', templet: '#category-status-tpl' },
            { title: '创建时间', field: 'create_time', width: 170 },
            { title: '操作', toolbar: '#category-bar', width: 130, align: 'center', fixed: 'right' }
        ]],
        parseData: function(res) {
            return { code: res.code === 0 ? 0 : 1, msg: res.message || '', data: res.data || [] };
        }
    });

    form.on('switch(category-status)', function(obj) {
        var id = this.value;
        $.ajax({ url: '/admin/appstore/api/categories/' + id, type: 'PUT', contentType: 'application/json', data: JSON.stringify({ status: obj.elem.checked ? 1 : 0 }),
            success: function(res) {
                if (res.code === 0) { layer.msg('状态更新成功', {icon:1}); }
                else { layer.msg(res.message, {icon:2}); $(obj.elem).prop('checked', !obj.elem.checked); form.render(); }
            },
            error: function() { layer.msg('请求失败', {icon:2}); $(obj.elem).prop('checked', !obj.elem.checked); form.render(); }
        });
    });

    function openCategoryForm(title, data) {
        layer.open({
            type: 1,
            title: title,
            area: ['450px', '340px'],
            content: '<div style="padding:10px;">'
                + '<form class="layui-form" lay-filter="categoryForm">'
                + '<div class="layui-form-item"><label class="layui-form-label"><span style="color:red;">*</span> 名称</label><div class="layui-input-block"><input type="text" name="name" lay-verify="required" lay-reqtext="请输入分类名称" placeholder="请输入分类名称" class="layui-input" autocomplete="off"></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label"><span style="color:red;">*</span> 编码</label><div class="layui-input-block"><input type="text" name="code" lay-verify="required" lay-reqtext="请输入分类编码" placeholder="如 content、social" class="layui-input" autocomplete="off"></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label">图标</label><div class="layui-input-block"><input type="text" name="icon" placeholder="如 fa fa-book" class="layui-input" autocomplete="off"></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label">排序</label><div class="layui-input-block"><input type="number" name="sort" value="0" class="layui-input" autocomplete="off"></div></div>'
                + '<div class="layui-form-item" style="text-align:center;"><button type="button" class="layui-btn" id="btnSaveCategory" lay-submit lay-filter="btnSaveCategory">保存</button></div>'
                + '</form></div>',
            success: function(layero) {
                if (data) {
                    form.val('categoryForm', { name: data.name, code: data.code, icon: data.icon, sort: data.sort });
                    layero.find('input[name="code"]').prop('disabled', true);
                }
                form.render();
                form.on('submit(btnSaveCategory)', function(formData) {
                    var editId = data ? data.id : null;
                    var url = editId ? '/admin/appstore/api/categories/' + editId : '/admin/appstore/api/categories';
                    var method = editId ? 'PUT' : 'POST';
                    $.ajax({ url: url, type: method, contentType: 'application/json', data: JSON.stringify(formData.field),
                        success: function(res) {
                            if (res.code === 0) { layer.msg('保存成功', {icon:1}, function(){ layer.closeAll(); table.reload('category-table'); }); }
                            else { layer.msg(res.message, {icon:2}); }
                        },
                        error: function() { layer.msg('请求失败', {icon:2}); }
                    });
                    return false;
                });
            }
        });
    }

    $('#btnAddCategory').on('click', function() {
        openCategoryForm('新增分类', null);
    });

    table.on('tool(category-table)', function(obj) {
        if (obj.event === 'edit') {
            openCategoryForm('编辑分类', obj.data);
        } else if (obj.event === 'del') {
            layer.confirm('确定删除此分类？', {icon:3}, function(idx) {
                layer.close(idx);
                $.ajax({ url: '/admin/appstore/api/categories/' + obj.data.id, type: 'DELETE', dataType: 'json',
                    success: function(res) {
                        if (res.code === 0) { layer.msg('删除成功', {icon:1}, function(){ table.reload('category-table'); }); }
                        else { layer.msg(res.message, {icon:2}); }
                    },
                    error: function() { layer.msg('请求失败', {icon:2}); }
                });
            });
        }
    });
});
</script>
</body>
</html>
