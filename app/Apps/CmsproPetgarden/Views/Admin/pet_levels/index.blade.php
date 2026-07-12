<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>宠物等级配置</title>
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
            <table id="pet-level-table" lay-filter="pet-level-table"></table>
        </div>
    </div>

    <script type="text/html" id="pet-level-toolbar">
        <button class="layui-btn layui-btn-sm" lay-event="add">
            <i class="layui-icon layui-icon-add-1"></i> 新增
        </button>
    </script>

    <script type="text/html" id="pet-level-bar">
        <div class="layui-btn-container">
            <a class="layui-btn layui-btn-xs" lay-event="more">操作 <i class="layui-icon layui-icon-down"></i></a>
        </div>
    </script>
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
            { title: 'ID', field: 'id', align: 'center', sort: true },
            { title: '等级', field: 'level', align: 'center', sort: true },
            { title: '最低经验', field: 'min_exp', align: 'center' },
            { title: '最高经验', field: 'max_exp', align: 'center' },
            { title: '创建时间', field: 'create_time', align: 'center' },
            { title: '操作', toolbar: '#pet-level-bar', align: 'center', fixed: 'right' }
        ]];

        table.render({
            elem: '#pet-level-table',
            url: '/admin/cmspro/petgarden/api/pet-levels',
            page: {
                layout: ['count', 'prev', 'page', 'next', 'limit'],
                groups: 5,
                limit: 20,
                limits: [10, 20, 50, 100]
            },
            cols: cols,
            skin: false,
            toolbar: '#pet-level-toolbar',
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

        function getLevelFormHtml(data) {
            var d = data || {};
            return '<form class="layui-form" lay-filter="pet-level-form" style="padding:20px;">' +
                '<div class="layui-form-item"><label class="layui-form-label">等级</label><div class="layui-input-block"><input type="number" name="level" lay-verify="required" value="' + (d.level || '') + '" class="layui-input"></div></div>' +
                '<div class="layui-form-item"><label class="layui-form-label">最低经验</label><div class="layui-input-block"><input type="number" name="min_exp" lay-verify="required" value="' + (d.min_exp || 0) + '" class="layui-input"></div></div>' +
                '<div class="layui-form-item"><label class="layui-form-label">最高经验</label><div class="layui-input-block"><input type="number" name="max_exp" lay-verify="required" value="' + (d.max_exp || 0) + '" class="layui-input"></div></div>' +
                '<div class="layui-form-item" style="text-align:center;margin-top:20px;"><button type="button" class="layui-btn" lay-submit lay-filter="pet-level-submit">提交</button></div>' +
                '</form>';
        }

        table.on('toolbar(pet-level-table)', function(obj) {
            if (obj.event === 'add') {
                layer.open({
                    type: 1,
                    title: '新增等级配置',
                    shade: 0.1,
                    area: ['450px', '350px'],
                    content: getLevelFormHtml()
                });
                form.on('submit(pet-level-submit)', function(data) {
                    $.ajax({
                        url: '/admin/cmspro/petgarden/api/pet-levels',
                        type: 'POST',
                        dataType: 'json',
                        contentType: 'application/json',
                        data: JSON.stringify(data.field),
                        success: function(res) {
                            if (res.code === 0) {
                                layer.msg('创建成功', { icon: 1, time: 1000 }, function() {
                                    layer.closeAll();
                                    table.reload('pet-level-table');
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
                table.reload('pet-level-table');
            }
        });

        table.on('tool(pet-level-table)', function(obj) {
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
                                title: '编辑等级：Lv.' + obj.data.level,
                                shade: 0.1,
                                area: ['450px', '350px'],
                                content: getLevelFormHtml(obj.data)
                            });
                            form.on('submit(pet-level-submit)', function(data) {
                                $.ajax({
                                    url: '/admin/cmspro/petgarden/api/pet-levels/' + obj.data.id,
                                    type: 'PUT',
                                    dataType: 'json',
                                    contentType: 'application/json',
                                    data: JSON.stringify(data.field),
                                    success: function(res) {
                                        if (res.code === 0) {
                                            layer.msg('更新成功', { icon: 1, time: 1000 }, function() {
                                                layer.closeAll();
                                                table.reload('pet-level-table');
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
                            layer.confirm('确定要删除该等级配置？', {
                                icon: 3,
                                title: '操作提示',
                                btn: ['确定', '取消']
                            }, function(index) {
                                layer.close(index);
                                var loading = layer.load();
                                $.ajax({
                                    url: '/admin/cmspro/petgarden/api/pet-levels/' + obj.data.id,
                                    type: 'DELETE',
                                    dataType: 'json',
                                    success: function(res) {
                                        layer.close(loading);
                                        if (res.code === 0) {
                                            layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                                                table.reload('pet-level-table');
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
