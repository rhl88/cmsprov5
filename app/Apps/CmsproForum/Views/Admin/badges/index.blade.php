<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>勋章管理</title>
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
                        <input type="text" name="keyword" placeholder="勋章名称" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <select name="type">
                            <option value="">全部类型</option>
                            <option value="auto">自动颁发</option>
                            <option value="manual">手动颁发</option>
                        </select>
                    </div>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-md" lay-submit lay-filter="badge-query">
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
            <table id="badge-table" lay-filter="badge-table"></table>
        </div>
    </div>

    <script type="text/html" id="badge-toolbar">
        <button class="layui-btn layui-btn-sm" lay-event="add">
            <i class="layui-icon layui-icon-add-1"></i> 新增勋章
        </button>
        <button class="layui-btn layui-btn-normal layui-btn-sm" lay-event="grant">
            <i class="fa fa-gift"></i> 手动颁发
        </button>
        <button class="layui-btn layui-btn-danger layui-btn-sm" lay-event="batchRemove">
            <i class="layui-icon layui-icon-delete"></i> 批量删除
        </button>
    </script>

    @verbatim
    <script type="text/html" id="badge-type-tpl">
        {{# if(d.type === 'auto'){ }}
            <span class="layui-badge layui-bg-blue">自动</span>
        {{# } else { }}
            <span class="layui-badge layui-bg-orange">手动</span>
        {{# } }}
    </script>
    @endverbatim

    <script type="text/html" id="badge-bar">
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
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    var cols = [[
        { type: 'checkbox', fixed: 'left' },
        { title: 'ID', field: 'id', align: 'center', width: 80, sort: true },
        { title: '图标', field: 'icon', align: 'center', width: 80, templet: function(d) {
            return d.icon ? '<i class="fa ' + d.icon + '" style="font-size:20px;color:#ffb800"></i>' : '-';
        }},
        { title: '勋章名称', field: 'name', align: 'center', minWidth: 140 },
        { title: '描述', field: 'description', minWidth: 180 },
        { title: '类型', field: 'type', align: 'center', width: 90, templet: '#badge-type-tpl' },
        { title: '获得条件', field: 'condition_desc', align: 'center', width: 140 },
        { title: '已颁发', field: 'user_count', align: 'center', width: 80 },
        { title: '操作', toolbar: '#badge-bar', align: 'center', width: 100, fixed: 'right' }
    ]];

    var inst = table.render({
        elem: '#badge-table',
        url: '/admin/cmspro/forum/api/badges',
        page: {
            layout: ['count', 'prev', 'page', 'next', 'limit'],
            groups: 5,
            limit: 20,
            limits: [10, 20, 50, 100]
        },
        cols: cols,
        skin: false,
        toolbar: '#badge-toolbar',
        defaultToolbar: [{
            title: '刷新',
            layEvent: 'refresh',
            icon: 'layui-icon-refresh'
        }, 'filter', 'print', 'exports'],

    });

    form.on('submit(badge-query)', function(data) {
        table.reload('badge-table', { where: data.field, page: { curr: 1 } });
        return false;
    });

    table.on('toolbar(badge-table)', function(obj) {
        if (obj.event === 'add') {
            window.add();
        } else if (obj.event === 'refresh') {
            table.reload('badge-table');
        } else if (obj.event === 'grant') {
            window.grantBadge();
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
            title: '新增勋章',
            shade: 0.1,
            area: ['550px', '500px'],
            content: '/admin/cmspro/forum/badges/create'
        });
    };

    window.edit = function(obj) {
        layer.open({
            type: 2,
            title: '编辑勋章：' + obj.data.name,
            shade: 0.1,
            area: ['550px', '500px'],
            content: '/admin/cmspro/forum/badges/' + obj.data.id + '/edit'
        });
    };

    window.grantBadge = function() {
        layer.open({
            type: 1,
            title: '手动颁发勋章',
            area: ['450px', '350px'],
            content: '<div style="padding:20px">' +
                '<form class="layui-form" lay-filter="grantForm">' +
                '<div class="layui-form-item">' +
                '<label class="layui-form-label">用户ID</label>' +
                '<div class="layui-input-block">' +
                '<input type="number" name="user_id" lay-verify="required" placeholder="请输入用户ID" class="layui-input">' +
                '</div></div>' +
                '<div class="layui-form-item">' +
                '<label class="layui-form-label">勋章ID</label>' +
                '<div class="layui-input-block">' +
                '<input type="number" name="badge_id" lay-verify="required" placeholder="请输入勋章ID" class="layui-input">' +
                '</div></div>' +
                '<div class="layui-form-item" style="text-align:center;margin-top:20px">' +
                '<button type="button" class="layui-btn" lay-submit lay-filter="grantSubmit">颁发</button>' +
                '</div></form></div>',
            success: function(layero, index) {
                layui.form.render(null, 'grantForm');
                layui.form.on('submit(grantSubmit)', function(d) {
                    var loading = layui.layer.load();
                    $.ajax({
                        url: '/admin/cmspro/forum/api/badges/grant',
                        type: 'POST',
                        data: d.field,
                        success: function(r) {
                            layui.layer.close(loading);
                            if (r.code === 0) {
                                layui.layer.msg('颁发成功', { icon: 1 });
                                layui.layer.close(index);
                                table.reload('badge-table');
                            } else {
                                layui.layer.msg(r.msg || '颁发失败', { icon: 2 });
                            }
                        },
                        error: function() {
                            layui.layer.close(loading);
                            layui.layer.msg('请求失败', { icon: 2 });
                        }
                    });
                    return false;
                });
            }
        });
    };

    window.remove = function(obj) {
        layer.confirm('确定要删除该勋章？删除后无法恢复！', {
            icon: 3,
            title: '操作提示',
            btn: ['确定', '取消']
        }, function(index) {
            layer.close(index);
            var loading = layer.load();
            $.ajax({
                url: '/admin/cmspro/forum/api/badges/' + obj.data.id,
                type: 'DELETE',
                dataType: 'json',
                success: function(res) {
                    layer.close(loading);
                    if (res.code === 0) {
                        layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                            table.reload('badge-table');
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

    window.batchRemove = function(obj) {
        var checkData = table.checkStatus('badge-table').data;
        if (checkData.length === 0) {
            layer.msg('未选中数据', { icon: 3, time: 1000 });
            return false;
        }
        var ids = checkData.map(function(item) { return item.id; });
        layer.confirm('确定要删除选中的 ' + ids.length + ' 个勋章？', {
            icon: 3,
            title: '操作提示',
            btn: ['确定', '取消']
        }, function(index) {
            layer.close(index);
            var loading = layer.load();
            $.ajax({
                url: '/admin/cmspro/forum/api/badges/batch-delete',
                type: 'POST',
                dataType: 'json',
                contentType: 'application/json',
                data: JSON.stringify({ ids: ids }),
                success: function(res) {
                    layer.close(loading);
                    if (res.code === 0) {
                        layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                            table.reload('badge-table');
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
