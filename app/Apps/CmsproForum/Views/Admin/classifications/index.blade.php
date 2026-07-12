<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>分类管理</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
</head>
<body>
<div style="padding: 15px;">
    <table id="classification-table" lay-filter="classification-table"></table>
</div>

<script type="text/html" id="classification-toolbar">
    <div class="layui-btn-container">
        <button class="layui-btn layui-btn-sm" lay-event="add">
            <i class="layui-icon layui-icon-add-1"></i> 新增分类
        </button>
    </div>
</script>

@verbatim
<script type="text/html" id="classification-status-tpl">
    <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="启用|禁用" lay-filter="classification-status" {{ d.status == 1 ? 'checked' : '' }} />
@endverbatim

</script>

<script type="text/html" id="classification-bar">
    <div class="layui-btn-container">
        <a class="layui-btn layui-btn-xs" lay-event="edit">编辑</a>
        <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="del">删除</a>
    </div>
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery', 'dropdown'], function() {
    var table = layui.table;
    var form = layui.form;
    var $ = layui.jquery;
    var dropdown = layui.dropdown;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    var categoryId = {{ $category_id }};

    table.render({
        elem: '#classification-table',
        url: '/admin/cmspro/forum/api/classifications?category_id=' + categoryId,
        toolbar: '#classification-toolbar',
        defaultToolbar: ['refresh'],
        cols: [[
            { title: 'ID', field: 'id', align: 'center', width: 70 },
            { title: '分类名称', field: 'name' },
            { title: '排序', field: 'sort', align: 'center', width: 80, edit: 'text' },
            { title: '状态', field: 'status', align: 'center', width: 100, templet: '#classification-status-tpl' },
            { title: '操作', toolbar: '#classification-bar', align: 'center', width: 150 }
        ]],
        skin: false,
        page: false,
    });

    // 新增分类弹窗
    window.add = function() {
        layer.open({
            type: 1,
            title: '新增分类',
            shade: 0.1,
            area: ['400px', '200px'],
            content: '<div style="padding:20px;"><form class="layui-form" lay-filter="addForm">' +
                '<div class="layui-form-item"><label class="layui-form-label">名称</label>' +
                '<div class="layui-input-block"><input type="text" name="name" lay-verify="required" placeholder="请输入分类名称" class="layui-input" autocomplete="off"></div></div>' +
                '</form></div>',
            btn: ['确定', '取消'],
            yes: function(index) {
                var name = $('form[lay-filter="addForm"] input[name="name"]').val();
                if (!name || !name.trim()) {
                    layer.msg('请输入分类名称', { icon: 2 });
                    return;
                }
                $.ajax({
                    url: '/admin/cmspro/forum/api/classifications',
                    type: 'POST',
                    data: { category_id: categoryId, name: name.trim(), sort: 0, status: 1 },
                    success: function(res) {
                        if (res.code === 0) {
                            layer.msg('新增成功', { icon: 1, time: 1000 }, function() {
                                table.reload('classification-table');
                            });
                            layer.close(index);
                        } else {
                            layer.msg(res.msg || '操作失败', { icon: 2 });
                        }
                    },
                    error: function() {
                        layer.msg('请求失败', { icon: 2 });
                    }
                });
            }
        });
    };

    // 编辑排序（行内编辑）
    table.on('edit(classification-table)', function(obj) {
        if (obj.field === 'sort') {
            $.ajax({
                url: '/admin/cmspro/forum/api/classifications/' + obj.data.id,
                type: 'PUT',
                contentType: 'application/json',
                data: JSON.stringify({ name: obj.data.name, sort: obj.value, status: obj.data.status }),
                success: function(res) {
                    if (res.code === 0) {
                        layer.msg('更新成功', { icon: 1, time: 800 });
                    } else {
                        layer.msg(res.msg || '更新失败', { icon: 2 });
                        table.reload('classification-table');
                    }
                },
                error: function() {
                    layer.msg('请求失败', { icon: 2 });
                    table.reload('classification-table');
                }
            });
        }
    });

    // 状态开关
    form.on('switch(classification-status)', function(obj) {
        var id = this.value;
        $.ajax({
            url: '/admin/cmspro/forum/api/classifications/' + id + '/status',
            type: 'PUT',
            dataType: 'json',
            success: function(res) {
                if (res.code === 0) {
                    layer.msg('更新成功', { icon: 1, time: 1000 });
                } else {
                    layer.msg(res.msg || '操作失败', { icon: 2, time: 2000 });
                    $(obj.elem).prop('checked', !obj.elem.checked);
                    form.render();
                }
            },
            error: function() {
                layer.msg('请求失败', { icon: 2, time: 2000 });
                $(obj.elem).prop('checked', !obj.elem.checked);
                form.render();
            }
        });
    });

    // 工具栏事件
    table.on('toolbar(classification-table)', function(obj) {
        if (obj.event === 'add') {
            window.add();
        } else if (obj.event === 'refresh') {
            table.reload('classification-table');
        }
    });

    // 行操作事件
    table.on('tool(classification-table)', function(obj) {
        if (obj.event === 'edit') {
            layer.open({
                type: 1,
                title: '编辑分类',
                shade: 0.1,
                area: ['400px', '200px'],
                content: '<div style="padding:20px;"><form class="layui-form" lay-filter="editForm">' +
                    '<div class="layui-form-item"><label class="layui-form-label">名称</label>' +
                    '<div class="layui-input-block"><input type="text" name="name" value="' + (obj.data.name || '') + '" lay-verify="required" placeholder="请输入分类名称" class="layui-input" autocomplete="off"></div></div>' +
                    '</form></div>',
                btn: ['确定', '取消'],
                yes: function(index) {
                    var name = $('form[lay-filter="editForm"] input[name="name"]').val();
                    if (!name || !name.trim()) {
                        layer.msg('请输入分类名称', { icon: 2 });
                        return;
                    }
                    $.ajax({
                        url: '/admin/cmspro/forum/api/classifications/' + obj.data.id,
                        type: 'PUT',
                        contentType: 'application/json',
                        data: JSON.stringify({ name: name.trim(), sort: obj.data.sort, status: obj.data.status }),
                        success: function(res) {
                            if (res.code === 0) {
                                layer.msg('更新成功', { icon: 1, time: 1000 }, function() {
                                    table.reload('classification-table');
                                });
                                layer.close(index);
                            } else {
                                layer.msg(res.msg || '操作失败', { icon: 2 });
                            }
                        },
                        error: function() {
                            layer.msg('请求失败', { icon: 2 });
                        }
                    });
                }
            });
        } else if (obj.event === 'del') {
            layer.confirm('确定要删除该分类？该分类下的帖子将变为无分类状态。', {
                icon: 3,
                title: '操作提示',
                btn: ['确定', '取消']
            }, function(index) {
                layer.close(index);
                $.ajax({
                    url: '/admin/cmspro/forum/api/classifications/' + obj.data.id,
                    type: 'DELETE',
                    dataType: 'json',
                    success: function(res) {
                        if (res.code === 0) {
                            layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                                table.reload('classification-table');
                            });
                        } else {
                            layer.msg(res.msg || '删除失败', { icon: 2, time: 2000 });
                        }
                    },
                    error: function() {
                        layer.msg('请求失败', { icon: 2, time: 2000 });
                    }
                });
            });
        }
    });
});
</script>
</body>
</html>
