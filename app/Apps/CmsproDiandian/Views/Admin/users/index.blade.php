<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>用户管理</title>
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
                        <input type="text" name="keyword" placeholder="用户名/手机号" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-md" lay-submit lay-filter="user-query">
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
            <table id="user-table" lay-filter="user-table"></table>
        </div>
    </div>

    <script type="text/html" id="user-toolbar">
        <button class="layui-btn layui-btn-sm" lay-event="add">
            <i class="layui-icon layui-icon-add-1"></i> 添加用户
        </button>
    </script>

    @verbatim
    <script type="text/html" id="user-status-tpl">
        <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="正常|禁用" lay-filter="user-status" {{ d.status == 1 ? 'checked' : '' }} />
    </script>
    @endverbatim

    <script type="text/html" id="user-bar">
        <div class="layui-btn-container">
            <a class="layui-btn layui-btn-xs" lay-event="edit">编辑</a>
            <a class="layui-btn layui-btn-danger layui-btn-xs" lay-event="del">删除</a>
        </div>
    </script>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery', 'common'], function() {
    var table = layui.table;
    var form = layui.form;
    var $ = layui.jquery;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    var API_URL = '/admin/cmspro/diandian/api/users';

    var cols = [[
        { title: 'ID', field: 'id', align: 'center', width: 80, sort: true },
        { title: '用户名', field: 'username', align: 'center', minWidth: 120 },
        { title: '手机号', field: 'phone', align: 'center', width: 130 },
        { title: '等级', field: 'level', align: 'center', width: 80 },
        { title: '星尘', field: 'stardust', align: 'center', width: 100 },
        { title: '分数', field: 'score', align: 'center', width: 100 },
        { title: '状态', field: 'status', align: 'center', width: 110, templet: '#user-status-tpl' },
        { title: '注册时间', field: 'created_at', align: 'center', width: 170 },
        { title: '最后登录', field: 'last_login_at', align: 'center', width: 170 },
        { title: '操作', toolbar: '#user-bar', align: 'center', width: 140, fixed: 'right' }
    ]];

    table.render({
        elem: '#user-table',
        url: API_URL,
        page: {
            layout: ['count', 'prev', 'page', 'next', 'limit'],
            groups: 5,
            limit: 20,
            limits: [10, 20, 50, 100]
        },
        cols: cols,
        skin: false,
        toolbar: '#user-toolbar',
        defaultToolbar: [{
            title: '刷新',
            layEvent: 'refresh',
            icon: 'layui-icon-refresh'
        }, 'filter', 'print', 'exports']
    });

    form.on('submit(user-query)', function(data) {
        table.reload('user-table', { where: data.field, page: { curr: 1 } });
        return false;
    });

    form.on('switch(user-status)', function(obj) {
        var id = this.value;
        $.ajax({
            url: API_URL + '/' + id,
            type: 'PUT',
            dataType: 'json',
            contentType: 'application/json',
            data: JSON.stringify({ status: obj.elem.checked ? 1 : 0 }),
            success: function(res) {
                if (res.code === 0) {
                    layer.msg('状态更新成功', { icon: 1, time: 1000 });
                } else {
                    layer.msg(res.msg || '操作失败', { icon: 2, time: 1000 });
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

    table.on('toolbar(user-table)', function(obj) {
        if (obj.event === 'add') {
            window.addUser();
        } else if (obj.event === 'refresh') {
            table.reload('user-table');
        }
    });

    table.on('tool(user-table)', function(obj) {
        if (obj.event === 'edit') {
            window.editUser(obj);
        } else if (obj.event === 'del') {
            window.removeUser(obj);
        }
    });

    window.addUser = function() {
        layer.open({
            type: 1,
            title: '添加用户',
            area: ['450px', '420px'],
            content: '<div style="padding:20px">' +
                '<form class="layui-form" lay-filter="addUserForm">' +
                '<div class="layui-form-item">' +
                    '<label class="layui-form-label">用户名</label>' +
                    '<div class="layui-input-block">' +
                        '<input type="text" name="username" lay-verify="required" placeholder="请输入用户名" class="layui-input">' +
                    '</div>' +
                '</div>' +
                '<div class="layui-form-item">' +
                    '<label class="layui-form-label">密码</label>' +
                    '<div class="layui-input-block">' +
                        '<input type="password" name="password" lay-verify="required" placeholder="请输入密码" class="layui-input">' +
                    '</div>' +
                '</div>' +
                '<div class="layui-form-item">' +
                    '<label class="layui-form-label">初始星尘</label>' +
                    '<div class="layui-input-block">' +
                        '<input type="number" name="stardust" value="100" class="layui-input">' +
                    '</div>' +
                '</div>' +
                '<div class="layui-form-item">' +
                    '<label class="layui-form-label">初始分数</label>' +
                    '<div class="layui-input-block">' +
                        '<input type="number" name="score" value="0" class="layui-input">' +
                    '</div>' +
                '</div>' +
                '<div class="layui-form-item">' +
                    '<label class="layui-form-label">初始等级</label>' +
                    '<div class="layui-input-block">' +
                        '<input type="number" name="level" value="1" min="1" class="layui-input">' +
                    '</div>' +
                '</div>' +
                '<div class="layui-form-item" style="text-align:center;margin-top:20px">' +
                    '<button type="button" class="layui-btn" lay-submit lay-filter="addUserSubmit">提交</button>' +
                    '<button type="button" class="layui-btn layui-btn-primary" onclick="layer.closeAll()">取消</button>' +
                '</div>' +
                '</form></div>',
            success: function(layero, index) {
                layui.form.render(null, 'addUserForm');
                layui.form.on('submit(addUserSubmit)', function(d) {
                    var loading = layer.load();
                    $.ajax({
                        url: API_URL,
                        type: 'POST',
                        data: d.field,
                        success: function(r) {
                            layer.close(loading);
                            if (r.code === 0) {
                                layer.msg('添加成功', { icon: 1, time: 1000 });
                                layer.close(index);
                                table.reload('user-table');
                            } else {
                                layer.msg(r.msg || '添加失败', { icon: 2 });
                            }
                        },
                        error: function() {
                            layer.close(loading);
                            layer.msg('请求失败', { icon: 2 });
                        }
                    });
                    return false;
                });
            }
        });
    };

    window.editUser = function(obj) {
        var data = obj.data;
        layer.open({
            type: 1,
            title: '编辑用户：' + data.username,
            area: ['450px', '350px'],
            content: '<div style="padding:20px">' +
                '<form class="layui-form" lay-filter="editUserForm">' +
                '<div class="layui-form-item">' +
                    '<label class="layui-form-label">手机号</label>' +
                    '<div class="layui-input-block">' +
                        '<input type="text" name="phone" value="' + (data.phone || '') + '" placeholder="请输入手机号" class="layui-input">' +
                    '</div>' +
                '</div>' +
                '<div class="layui-form-item">' +
                    '<label class="layui-form-label">密码</label>' +
                    '<div class="layui-input-block">' +
                        '<input type="password" name="password" placeholder="留空则不修改" class="layui-input">' +
                    '</div>' +
                '</div>' +
                '<div class="layui-form-item">' +
                    '<label class="layui-form-label">状态</label>' +
                    '<div class="layui-input-block">' +
                        '<select name="status">' +
                            '<option value="1"' + (data.status == 1 ? ' selected' : '') + '>正常</option>' +
                            '<option value="0"' + (data.status == 0 ? ' selected' : '') + '>禁用</option>' +
                        '</select>' +
                    '</div>' +
                '</div>' +
                '<div class="layui-form-item" style="text-align:center;margin-top:20px">' +
                    '<button type="button" class="layui-btn" lay-submit lay-filter="editUserSubmit">保存</button>' +
                    '<button type="button" class="layui-btn layui-btn-primary" onclick="layer.closeAll()">取消</button>' +
                '</div>' +
                '</form></div>',
            success: function(layero, index) {
                layui.form.render(null, 'editUserForm');
                layui.form.on('submit(editUserSubmit)', function(d) {
                    var loading = layer.load();
                    if (!d.field.password) {
                        delete d.field.password;
                    }
                    $.ajax({
                        url: API_URL + '/' + data.id,
                        type: 'PUT',
                        dataType: 'json',
                        contentType: 'application/json',
                        data: JSON.stringify(d.field),
                        success: function(r) {
                            layer.close(loading);
                            if (r.code === 0) {
                                layer.msg('保存成功', { icon: 1, time: 1000 });
                                layer.close(index);
                                table.reload('user-table');
                            } else {
                                layer.msg(r.msg || '保存失败', { icon: 2 });
                            }
                        },
                        error: function() {
                            layer.close(loading);
                            layer.msg('请求失败', { icon: 2 });
                        }
                    });
                    return false;
                });
            }
        });
    };

    window.removeUser = function(obj) {
        layer.confirm('确定要删除该用户？删除后无法恢复！', {
            icon: 3,
            title: '操作提示',
            btn: ['确定', '取消']
        }, function(index) {
            layer.close(index);
            var loading = layer.load();
            $.ajax({
                url: API_URL + '/' + obj.data.id,
                type: 'DELETE',
                dataType: 'json',
                success: function(res) {
                    layer.close(loading);
                    if (res.code === 0) {
                        layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                            table.reload('user-table');
                        });
                    } else {
                        layer.msg(res.msg || '删除失败', { icon: 2 });
                    }
                },
                error: function() {
                    layer.close(loading);
                    layer.msg('请求失败', { icon: 2 });
                }
            });
        });
    };
});
</script>
</body>
</html>
