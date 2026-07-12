<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>家庭任务管理</title>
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
            <form class="layui-form" action="">
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <input type="text" name="keyword" placeholder="任务名称" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <input type="text" name="parent_id" placeholder="家长ID" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <input type="text" name="category_id" placeholder="分类ID" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <select name="status">
                        <option value="">全部</option>
                        <option value="1">启用</option>
                        <option value="0">禁用</option>
                    </select>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-md" lay-submit lay-filter="task-query">
                        <i class="layui-icon layui-icon-search"></i> 查询
                    </button>
                    <button type="reset" class="layui-btn layui-btn-md layui-btn-primary">
                        <i class="layui-icon layui-icon-refresh"></i> 重置
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="layui-card">
        <div class="layui-card-body">
            <table id="task-table" lay-filter="task-table"></table>
        </div>
    </div>

    <script type="text/html" id="task-toolbar">
        <button class="layui-btn layui-btn-sm" lay-event="add">
            <i class="layui-icon layui-icon-add-1"></i> 新增
        </button>
    </script>

    <script type="text/html" id="task-bar">
        <div class="layui-btn-container">
            <a class="layui-btn layui-btn-xs" lay-event="more">操作 <i class="layui-icon layui-icon-down"></i></a>
        </div>
    </script>

    @verbatim
    <script type="text/html" id="task-status-tpl">
        <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="启用|禁用" lay-filter="task-status" {{ d.status == 1 ? 'checked' : '' }} />
    </script>
    <script type="text/html" id="task-cycle-tpl">
        {{ {once:'一次',daily:'每日',daily_multi:'每日多次',weekly:'每周',monthly:'每月'}[d.cycle_type] || d.cycle_type }}
    </script>
    <script type="text/html" id="task-parent-tpl">
        {{ d.parent ? d.parent.name : '-' }}
    </script>
    <script type="text/html" id="task-category-tpl">
        {{ d.category ? d.category.name : '-' }}
    </script>
    <script type="text/html" id="task-duration-tpl">
        {{ d.base_duration ? d.base_duration + '分钟' : '-' }}
    </script>
    @endverbatim
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
    layui.use(['table', 'form', 'jquery', 'common', 'dropdown'], function() {
        var table = layui.table;
        var form = layui.form;
        var $ = layui.jquery;
        var dropdown = layui.dropdown;

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        });

        var cols = [[
            { title: 'ID', field: 'id', align: 'center', width: 80, sort: true },
            { title: '任务名称', field: 'name', align: 'center', minWidth: 140 },
            { title: '家长', field: 'parent', align: 'center', width: 100, templet: '#task-parent-tpl' },
            { title: '分类', field: 'category', align: 'center', width: 100, templet: '#task-category-tpl' },
            { title: '周期类型', field: 'cycle_type', align: 'center', width: 100, templet: '#task-cycle-tpl' },
            { title: '基础时长', field: 'base_duration', align: 'center', width: 100, templet: '#task-duration-tpl' },
            { title: '状态', field: 'status', align: 'center', width: 110, templet: '#task-status-tpl' },
            { title: '创建时间', field: 'create_time', align: 'center', width: 170 },
            { title: '操作', toolbar: '#task-bar', align: 'center', width: 100, fixed: 'right' }
        ]];

        table.render({
            elem: '#task-table',
            url: '/admin/cmspro/petgarden/api/tasks',
            page: {
                layout: ['count', 'prev', 'page', 'next', 'limit'],
                groups: 5,
                limit: 20,
                limits: [10, 20, 50, 100]
            },
            cols: cols,
            skin: false,
            toolbar: '#task-toolbar',
            defaultToolbar: [{
                title: '刷新',
                layEvent: 'refresh',
                icon: 'layui-icon-refresh'
            }, 'filter', 'print', 'exports'],
            parseData: function(res) {
                return {
                    "code": res.code === 0 ? 0 : 1,
                    "msg": res.message || "",
                    "count": res.data && res.data.pagination ? res.data.pagination.total : 0,
                    "data": res.data ? res.data.items : []
                };
            }
        });

        form.on('switch(task-status)', function(obj) {
            var id = this.value;
            $.ajax({
                url: '/admin/cmspro/petgarden/api/tasks/' + id + '/status',
                type: 'PUT',
                dataType: 'json',
                contentType: 'application/json',
                data: JSON.stringify({ status: obj.elem.checked ? 1 : 0 }),
                success: function(res) {
                    if (res.code === 0) {
                        layer.msg('状态更新成功', { icon: 1, time: 1000 });
                    } else {
                        layer.msg(res.message || '操作失败', { icon: 2, time: 1000 });
                        $(obj.elem).prop('checked', !obj.elem.checked);
                        form.render();
                    }
                },
                error: function() {
                    layer.msg('请求失败', { icon: 2, time: 1000 });
                    $(obj.elem).prop('checked', !obj.elem.checked);
                    form.render();
                }
            });
        });

        form.on('submit(task-query)', function(data) {
            table.reload('task-table', { where: data.field, page: { curr: 1 } });
            return false;
        });

        function getTaskFormHtml(data) {
            var isEdit = !!data;
            var d = data || {};
            return '<form class="layui-form" lay-filter="task-form" style="padding:20px;">' +
                '<div class="layui-form-item"><label class="layui-form-label">家长ID</label><div class="layui-input-block"><input type="number" name="parent_id" lay-verify="required" placeholder="家长ID" value="' + (d.parent_id || '') + '" class="layui-input"></div></div>' +
                '<div class="layui-form-item"><label class="layui-form-label">任务名称</label><div class="layui-input-block"><input type="text" name="name" lay-verify="required" placeholder="任务名称" value="' + (d.name || '') + '" class="layui-input"></div></div>' +
                '<div class="layui-form-item"><label class="layui-form-label">分类ID</label><div class="layui-input-block"><input type="number" name="category_id" placeholder="分类ID" value="' + (d.category_id || '') + '" class="layui-input"></div></div>' +
                '<div class="layui-form-item"><label class="layui-form-label">周期类型</label><div class="layui-input-block"><select name="cycle_type" lay-verify="required"><option value="once"' + (d.cycle_type === 'once' ? ' selected' : '') + '>一次</option><option value="daily"' + (d.cycle_type === 'daily' ? ' selected' : '') + '>每日</option><option value="daily_multi"' + (d.cycle_type === 'daily_multi' ? ' selected' : '') + '>每日多次</option><option value="weekly"' + (d.cycle_type === 'weekly' ? ' selected' : '') + '>每周</option><option value="monthly"' + (d.cycle_type === 'monthly' ? ' selected' : '') + '>每月</option></select></div></div>' +
                '<div class="layui-form-item"><label class="layui-form-label">基础时长</label><div class="layui-input-block"><input type="number" name="base_duration" placeholder="基础时长（分钟）" value="' + (d.base_duration || '') + '" class="layui-input"></div></div>' +
                '<div class="layui-form-item"><label class="layui-form-label">任务描述</label><div class="layui-input-block"><textarea name="description" placeholder="任务描述" class="layui-textarea">' + (d.description || '') + '</textarea></div></div>' +
                '<div class="layui-form-item"><label class="layui-form-label">图片地址</label><div class="layui-input-block"><input type="text" name="image_url" placeholder="图片地址" value="' + (d.image_url || '') + '" class="layui-input"></div></div>' +
                '<div class="layui-form-item"><label class="layui-form-label">状态</label><div class="layui-input-block"><select name="status"><option value="1"' + (d.status == 1 || d.status === undefined ? ' selected' : '') + '>启用</option><option value="0"' + (d.status == 0 && d.status !== undefined ? ' selected' : '') + '>禁用</option></select></div></div>' +
                '<div class="layui-form-item" style="text-align:center;margin-top:20px;"><button type="button" class="layui-btn" lay-submit lay-filter="task-submit">提交</button></div>' +
                '</form>';
        }

        table.on('toolbar(task-table)', function(obj) {
            if (obj.event === 'add') {
                layer.open({
                    type: 1,
                    title: '新增家庭任务',
                    shade: 0.1,
                    area: ['550px', '550px'],
                    content: getTaskFormHtml()
                });
                form.on('submit(task-submit)', function(formData) {
                    $.ajax({
                        url: '/admin/cmspro/petgarden/api/tasks',
                        type: 'POST',
                        dataType: 'json',
                        contentType: 'application/json',
                        data: JSON.stringify(formData.field),
                        success: function(res) {
                            if (res.code === 0) {
                                layer.msg('创建成功', { icon: 1, time: 1000 }, function() {
                                    layer.closeAll();
                                    table.reload('task-table');
                                });
                            } else {
                                layer.msg(res.message || '创建失败', { icon: 2, time: 1000 });
                            }
                        },
                        error: function() {
                            layer.msg('请求失败', { icon: 2, time: 1000 });
                        }
                    });
                    return false;
                });
            } else if (obj.event === 'refresh') {
                table.reload('task-table');
            }
        });

        table.on('tool(task-table)', function(obj) {
            if (obj.event === 'more') {
                dropdown.render({
                    elem: this,
                    show: true,
                    align: 'right',
                    data: [
                        { title: '编辑', id: 'edit' },
                        { title: '删除', id: 'del' }
                    ],
                    click: function(menudata) {
                        if (menudata.id === 'edit') {
                            layer.open({
                                type: 1,
                                title: '编辑家庭任务：' + obj.data.name,
                                shade: 0.1,
                                area: ['550px', '550px'],
                                content: getTaskFormHtml(obj.data)
                            });
                            form.on('submit(task-submit)', function(formData) {
                                $.ajax({
                                    url: '/admin/cmspro/petgarden/api/tasks/' + obj.data.id,
                                    type: 'PUT',
                                    dataType: 'json',
                                    contentType: 'application/json',
                                    data: JSON.stringify(formData.field),
                                    success: function(res) {
                                        if (res.code === 0) {
                                            layer.msg('更新成功', { icon: 1, time: 1000 }, function() {
                                                layer.closeAll();
                                                table.reload('task-table');
                                            });
                                        } else {
                                            layer.msg(res.message || '更新失败', { icon: 2, time: 1000 });
                                        }
                                    },
                                    error: function() {
                                        layer.msg('请求失败', { icon: 2, time: 1000 });
                                    }
                                });
                                return false;
                            });
                        } else if (menudata.id === 'del') {
                            layer.confirm('确定要删除该家庭任务？删除后无法恢复！', {
                                icon: 3,
                                title: '操作提示',
                                btn: ['确定', '取消']
                            }, function(index) {
                                layer.close(index);
                                var loading = layer.load();
                                $.ajax({
                                    url: '/admin/cmspro/petgarden/api/tasks/' + obj.data.id,
                                    type: 'DELETE',
                                    dataType: 'json',
                                    success: function(res) {
                                        layer.close(loading);
                                        if (res.code === 0) {
                                            layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                                                table.reload('task-table');
                                            });
                                        } else {
                                            layer.msg(res.message || '删除失败', { icon: 2, time: 1000 });
                                        }
                                    },
                                    error: function() {
                                        layer.close(loading);
                                        layer.msg('请求失败', { icon: 2, time: 1000 });
                                    }
                                });
                            });
                        }
                    }
                });
            }
        });
    });
</script>
</body>
</html>
