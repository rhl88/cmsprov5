<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>前台用户管理</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
    .layui-table img {
        max-width: 30px;
        padding: 6px;
        border-radius: 50%;
    }
    .user-info {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .user-info .user-detail {
        text-align: left;
        line-height: 1.4;
    }
    .user-info .user-detail .username {
        font-weight: 500;
    }
    .user-info .user-detail .nickname {
        font-size: 12px;
        color: #999;
    }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-body">
            <form class="layui-form" action="">
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <input type="text" name="keyword" placeholder="用户名/昵称/邮箱/手机" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <select name="group_id" id="group-filter">
                            <option value="">全部用户组</option>
                        </select>
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <select name="status">
                            <option value="">全部状态</option>
                            <option value="1">正常</option>
                            <option value="0">禁用</option>
                        </select>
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
            <i class="layui-icon layui-icon-add-1"></i> 新增
        </button>
        <button class="layui-btn layui-btn-danger layui-btn-sm" lay-event="batchRemove">
            <i class="layui-icon layui-icon-delete"></i> 批量删除
        </button>
    </script>

    @verbatim
    <script type="text/html" id="user-info-tpl">
        <div class="user-info">
            <img src="{{ d.avatar || '/Admin/images/avatar.png' }}" alt="">
            <div class="user-detail">
                <div class="username">{{ d.username }}</div>
                <div class="nickname">{{ d.nickname || '-' }}</div>
            </div>
        </div>
    </script>
    @endverbatim

    @verbatim
    <script type="text/html" id="user-group-tpl">
        {{# if(d.group){ }}
        <span class="layui-badge" style="background-color:{{ d.group.color || '#5FB878' }}">{{ d.group.name }}</span>
        {{# } else { }}
        -
        {{# } }}
    </script>
    @endverbatim

    @verbatim
    <script type="text/html" id="user-status-tpl">
        <input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="正常|禁用" lay-filter="user-status" {{ d.status == 1 ? 'checked' : '' }} />
    </script>
    @endverbatim

    @verbatim
    <script type="text/html" id="user-last-login-tpl">
        <span>{{# if(d.last_login_at){ }}{{ d.last_login_at }}{{# } else { }}-{{# } }}</span>
    </script>
    @endverbatim

    <script type="text/html" id="user-bar">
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
            },
            statusCode: {
                401: function() {
                    layer.msg('登录已过期，请重新登录', {icon: 2, time: 1500}, function() {
                        window.location.href = '/admin/login?redirect=' + encodeURIComponent(window.location.pathname + window.location.search);
                    });
                }
            }
        });

        var groupOptions = [];
        $.ajax({
            url: '/api/admin/user-groups/all',
            type: 'GET',
            async: false,
            success: function(res) {
                if (res.code === 0 && res.data) {
                    groupOptions = res.data;
                    var html = '<option value="">全部用户组</option>';
                    for (var i = 0; i < groupOptions.length; i++) {
                        html += '<option value="' + groupOptions[i].id + '">' + groupOptions[i].name + '</option>';
                    }
                    $('#group-filter').html(html);
                    form.render('select');
                }
            }
        });

        var cols = [[
            { type: 'checkbox', fixed: 'left' },
            { title: 'ID', field: 'id', align: 'center', width: 80, sort: true },
            { title: '用户信息', field: 'username', align: 'center', minWidth: 140, templet: '#user-info-tpl' },
            { title: '邮箱', field: 'email', align: 'center', minWidth: 160 },
            { title: '手机号', field: 'phone', align: 'center', width: 130 },
            { title: '用户组', field: 'group', align: 'center', width: 110, templet: '#user-group-tpl' },
            { title: '状态', field: 'status', align: 'center', width: 110, templet: '#user-status-tpl' },
            { title: '登录次数', field: 'login_count', align: 'center', width: 100, sort: true },
            { title: '最后登录', field: 'last_login_at', align: 'center', width: 170, templet: '#user-last-login-tpl' },
            { title: '操作', toolbar: '#user-bar', align: 'center', width: 100, fixed: 'right' }
        ]];

        var inst = table.render({
            elem: '#user-table',
            url: '/api/admin/front-users',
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

        form.on('submit(user-query)', function(data) {
            table.reload('user-table', { where: data.field, page: { curr: 1 } });
            return false;
        });

        form.on('switch(user-status)', function(obj) {
            var id = this.value;
            $.ajax({
                url: '/api/admin/front-users/' + id + '/status',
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

        table.on('toolbar(user-table)', function(obj) {
            if (obj.event === 'add') {
                window.add();
            } else if (obj.event === 'refresh') {
                table.reload('user-table');
            } else if (obj.event === 'batchRemove') {
                window.batchRemove(obj);
            }
        });

        table.on('tool(' + inst.config.id + ')', function(obj) {
            if (obj.event === 'more') {
                dropdown.render({
                    elem: this,
                    show: true,
                    align: 'right',
                    data: [
                        { title: '编辑', id: 'edit' },
                        { title: '重置密码', id: 'resetPwd' },
                        { title: '删除', id: 'del' }
                    ],
                    click: function(menudata) {
                        if (menudata.id === 'edit') {
                            window.edit(obj);
                        } else if (menudata.id === 'resetPwd') {
                            window.resetPassword(obj);
                        } else if (menudata.id === 'del') {
                            window.remove(obj);
                        }
                    }
                });
            }
        });

        function buildGroupSelect(selectedId) {
            var html = '<option value="">请选择用户组</option>';
            for (var i = 0; i < groupOptions.length; i++) {
                var selected = (selectedId && groupOptions[i].id == selectedId) ? ' selected' : '';
                html += '<option value="' + groupOptions[i].id + '"' + selected + '>' + groupOptions[i].name + '</option>';
            }
            return html;
        }

        window.add = function() {
            layer.open({
                type: 1,
                title: '新增前台用户',
                shade: 0.1,
                area: ['550px', '560px'],
                content: '<form class="layui-form" lay-filter="user-add-form" style="padding:20px;">' +
                    '<div class="layui-form-item"><label class="layui-form-label">用户名</label><div class="layui-input-block"><input type="text" name="username" lay-verify="required" placeholder="4-20位字母数字下划线" class="layui-input"></div></div>' +
                    '<div class="layui-form-item"><label class="layui-form-label">邮箱</label><div class="layui-input-block"><input type="text" name="email" placeholder="选填" class="layui-input"></div></div>' +
                    '<div class="layui-form-item"><label class="layui-form-label">手机号</label><div class="layui-input-block"><input type="text" name="phone" placeholder="选填" class="layui-input"></div></div>' +
                    '<div class="layui-form-item"><label class="layui-form-label">密码</label><div class="layui-input-block"><input type="password" name="password" lay-verify="required" placeholder="6-20位" class="layui-input"></div></div>' +
                    '<div class="layui-form-item"><label class="layui-form-label">昵称</label><div class="layui-input-block"><input type="text" name="nickname" placeholder="选填" class="layui-input"></div></div>' +
                    '<div class="layui-form-item"><label class="layui-form-label">用户组</label><div class="layui-input-block"><select name="group_id">' + buildGroupSelect() + '</select></div></div>' +
                    '<div class="layui-form-item"><label class="layui-form-label">性别</label><div class="layui-input-block"><select name="gender"><option value="0">未知</option><option value="1">男</option><option value="2">女</option></select></div></div>' +
                    '<div class="layui-form-item" style="text-align:center;"><button type="button" class="layui-btn" lay-submit lay-filter="user-add-submit">提交</button><button type="reset" class="layui-btn layui-btn-primary">重置</button></div>' +
                    '</form>'
            });
            form.render();
            form.on('submit(user-add-submit)', function(data) {
                var loading = layer.load();
                $.ajax({
                    url: '/api/admin/front-users',
                    type: 'POST',
                    dataType: 'json',
                    contentType: 'application/json',
                    data: JSON.stringify(data.field),
                    success: function(res) {
                        layer.close(loading);
                        if (res.code === 0) {
                            layer.msg('创建成功', { icon: 1, time: 1000 }, function() {
                                layer.closeAll();
                                table.reload('user-table');
                            });
                        } else {
                            layer.msg(res.message || '创建失败', { icon: 2, time: 1000 });
                        }
                    },
                    error: function() {
                        layer.close(loading);
                        layer.msg('请求失败', { icon: 2, time: 1000 });
                    }
                });
                return false;
            });
        };

        window.edit = function(obj) {
            var loading = layer.load();
            $.get('/api/admin/front-users/' + obj.data.id, function(res) {
                layer.close(loading);
                if (res.code !== 0) {
                    layer.msg(res.message || '获取失败', { icon: 2 });
                    return;
                }
                var d = res.data;
                layer.open({
                    type: 1,
                    title: '编辑用户：' + d.username,
                    shade: 0.1,
                    area: ['550px', '560px'],
                    content: '<form class="layui-form" lay-filter="user-edit-form" style="padding:20px;">' +
                        '<div class="layui-form-item"><label class="layui-form-label">邮箱</label><div class="layui-input-block"><input type="text" name="email" value="' + (d.email || '') + '" class="layui-input"></div></div>' +
                        '<div class="layui-form-item"><label class="layui-form-label">手机号</label><div class="layui-input-block"><input type="text" name="phone" value="' + (d.phone || '') + '" class="layui-input"></div></div>' +
                        '<div class="layui-form-item"><label class="layui-form-label">新密码</label><div class="layui-input-block"><input type="password" name="password" placeholder="留空则不修改" class="layui-input"></div></div>' +
                        '<div class="layui-form-item"><label class="layui-form-label">昵称</label><div class="layui-input-block"><input type="text" name="nickname" value="' + (d.nickname || '') + '" class="layui-input"></div></div>' +
                        '<div class="layui-form-item"><label class="layui-form-label">用户组</label><div class="layui-input-block"><select name="group_id">' + buildGroupSelect(d.group_id) + '</select></div></div>' +
                        '<div class="layui-form-item"><label class="layui-form-label">性别</label><div class="layui-input-block"><select name="gender"><option value="0"' + (d.gender == 0 ? ' selected' : '') + '>未知</option><option value="1"' + (d.gender == 1 ? ' selected' : '') + '>男</option><option value="2"' + (d.gender == 2 ? ' selected' : '') + '>女</option></select></div></div>' +
                        '<div class="layui-form-item"><label class="layui-form-label">签名</label><div class="layui-input-block"><textarea name="signature" class="layui-textarea">' + (d.signature || '') + '</textarea></div></div>' +
                        '<div class="layui-form-item" style="text-align:center;"><button type="button" class="layui-btn" lay-submit lay-filter="user-edit-submit">提交</button><button type="reset" class="layui-btn layui-btn-primary">重置</button></div>' +
                        '</form>'
                });
                form.render();
                form.on('submit(user-edit-submit)', function(data) {
                    var editLoading = layer.load();
                    $.ajax({
                        url: '/api/admin/front-users/' + d.id,
                        type: 'PUT',
                        dataType: 'json',
                        contentType: 'application/json',
                        data: JSON.stringify(data.field),
                        success: function(res) {
                            layer.close(editLoading);
                            if (res.code === 0) {
                                layer.msg('更新成功', { icon: 1, time: 1000 }, function() {
                                    layer.closeAll();
                                    table.reload('user-table');
                                });
                            } else {
                                layer.msg(res.message || '更新失败', { icon: 2, time: 1000 });
                            }
                        },
                        error: function() {
                            layer.close(editLoading);
                            layer.msg('请求失败', { icon: 2, time: 1000 });
                        }
                    });
                    return false;
                });
            });
        };

        window.resetPassword = function(obj) {
            layer.prompt({
                formType: 1,
                title: '重置用户【' + obj.data.username + '】的密码',
                value: '',
            }, function(value, index) {
                layer.close(index);
                var loading = layer.load();
                $.ajax({
                    url: '/api/admin/front-users/' + obj.data.id + '/reset-password',
                    type: 'PUT',
                    dataType: 'json',
                    contentType: 'application/json',
                    data: JSON.stringify({ password: value }),
                    success: function(res) {
                        layer.close(loading);
                        if (res.code === 0) {
                            layer.msg('重置成功', { icon: 1, time: 1000 });
                        } else {
                            layer.msg(res.message || '重置失败', { icon: 2, time: 1000 });
                        }
                    },
                    error: function() {
                        layer.close(loading);
                        layer.msg('请求失败', { icon: 2, time: 1000 });
                    }
                });
            });
        };

        window.remove = function(obj) {
            layer.confirm('确定要删除该用户？删除后无法恢复！', {
                icon: 3,
                title: '操作提示',
                btn: ['确定', '取消']
            }, function(index) {
                layer.close(index);
                var loading = layer.load();
                $.ajax({
                    url: '/api/admin/front-users/' + obj.data.id,
                    type: 'DELETE',
                    dataType: 'json',
                    success: function(res) {
                        layer.close(loading);
                        if (res.code === 0) {
                            layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                                table.reload('user-table');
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
        };

        window.batchRemove = function(obj) {
            var checkData = table.checkStatus('user-table').data;
            if (checkData.length === 0) {
                layer.msg('未选中数据', { icon: 3, time: 1000 });
                return false;
            }
            var ids = checkData.map(function(item) { return item.id; });
            layer.confirm('确定要删除选中的 ' + ids.length + ' 个用户？删除后无法恢复！', {
                icon: 3,
                title: '操作提示',
                btn: ['确定', '取消']
            }, function(index) {
                layer.close(index);
                var loading = layer.load();
                $.ajax({
                    url: '/api/admin/front-users/batch-delete',
                    type: 'DELETE',
                    dataType: 'json',
                    contentType: 'application/json',
                    data: JSON.stringify({ ids: ids }),
                    success: function(res) {
                        layer.close(loading);
                        if (res.code === 0) {
                            layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                                table.reload('user-table');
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
        };
    });
</script>
</body>
</html>