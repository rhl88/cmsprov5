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
                        <input type="text" name="keyword" placeholder="用户名/姓名/邮箱" class="layui-input">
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

    <script type="text/html" id="user-bar">
        <div class="layui-btn-container">
            <a class="layui-btn layui-btn-xs" lay-event="more">操作 <i class="layui-icon layui-icon-down"></i></a>
        </div>
    </script>

    @verbatim
    <script type="text/html" id="user-info-tpl">
        <div class="user-info">
            <img src="{{ d.avatar || '/Admin/images/avatar.png' }}" alt="">
            <div class="user-detail">
                <div class="username">{{ d.username }}</div>
                <div class="nickname">{{ d.name }}</div>
            </div>
        </div>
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
            { type: 'checkbox', fixed: 'left' },
            { title: 'ID', field: 'id', align: 'center', width: 80, sort: true },
            { title: '用户信息', field: 'username', align: 'center', minWidth: 140, templet: '#user-info-tpl' },
            { title: '邮箱', field: 'email', align: 'center', minWidth: 160 },
            { title: '手机号', field: 'phone', align: 'center', width: 130 },
            { title: '角色', field: 'roles', align: 'center', width: 120, templet: function(d) {
                if (!d.roles || d.roles.length === 0) return '-';
                return d.roles.map(function(r) { return r.name; }).join(', ');
            }},
            { title: '状态', field: 'status', align: 'center', width: 110, templet: '#user-status-tpl' },
            { title: '登录次数', field: 'login_count', align: 'center', width: 100, sort: true },
            { title: '最后登录', field: 'last_login_at', align: 'center', width: 170, templet: '#user-last-login-tpl' },
            { title: '操作', toolbar: '#user-bar', align: 'center', width: 100, fixed: 'right' }
        ]];

        var inst = table.render({
            elem: '#user-table',
            url: '/api/admin/users',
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
                url: '/api/admin/users/' + id + '/status',
                type: 'POST',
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
                        { title: '删除', id: 'del' }
                    ],
                    click: function(menudata) {
                        if (menudata.id === 'edit') {
                            window.edit(obj);
                        } else if (menudata.id === 'del') {
                            window.remove(obj);
                        }
                    }
                });
            }
        });

        window.add = function() {
            layer.open({
                type: 2,
                title: '新增用户',
                shade: 0.1,
                area: ['550px', '496px'],
                content: '/admin/user/form'
            });
        };

        window.edit = function(obj) {
            layer.open({
                type: 2,
                title: '编辑用户：' + obj.data.username,
                shade: 0.1,
                area: ['550px', '496px'],
                content: '/admin/user/form?id=' + obj.data.id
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
                    url: '/api/admin/users/' + obj.data.id,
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
                    url: '/api/admin/users/batch-delete',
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
