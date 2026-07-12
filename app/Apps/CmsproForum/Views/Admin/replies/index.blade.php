<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>回复管理</title>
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
                        <select name="status">
                            <option value="">全部状态</option>
                            <option value="pending">待审核</option>
                            <option value="approved">已通过</option>
                            <option value="hidden">已隐藏</option>
                        </select>
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <input type="text" name="keyword" placeholder="回复内容/作者" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-md" lay-submit lay-filter="reply-query">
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
            <table id="reply-table" lay-filter="reply-table"></table>
        </div>
    </div>

    <script type="text/html" id="reply-toolbar">
        <button class="layui-btn layui-btn-danger layui-btn-sm" lay-event="batchRemove">
            <i class="layui-icon layui-icon-delete"></i> 批量删除
        </button>
    </script>

    @verbatim
    <script type="text/html" id="reply-status-tpl">
        {{# if(d.status === 'pending'){ }}
            <span class="layui-badge layui-bg-orange">待审核</span>
        {{# } else if(d.status === 'approved'){ }}
            <span class="layui-badge layui-bg-green">已通过</span>
        {{# } else if(d.status === 'hidden'){ }}
            <span class="layui-badge layui-bg-gray">已隐藏</span>
        {{# } }}
    </script>
    @endverbatim

    <script type="text/html" id="reply-bar">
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
        { title: '回复内容', field: 'content', minWidth: 250 },
        { title: '所属帖子', field: 'topic_title', minWidth: 160 },
        { title: '作者', field: 'author_name', align: 'center', width: 100 },
        { title: '状态', field: 'status', align: 'center', width: 90, templet: '#reply-status-tpl' },
        { title: '创建时间', field: 'created_at', align: 'center', width: 170 },
        { title: '操作', toolbar: '#reply-bar', align: 'center', width: 100, fixed: 'right' }
    ]];

    var inst = table.render({
        elem: '#reply-table',
        url: '/admin/cmspro/forum/api/replies',
        page: {
            layout: ['count', 'prev', 'page', 'next', 'limit'],
            groups: 5,
            limit: 20,
            limits: [10, 20, 50, 100]
        },
        cols: cols,
        skin: false,
        toolbar: '#reply-toolbar',
        defaultToolbar: [{
            title: '刷新',
            layEvent: 'refresh',
            icon: 'layui-icon-refresh'
        }, 'filter', 'print', 'exports'],

    });

    form.on('submit(reply-query)', function(data) {
        table.reload('reply-table', { where: data.field, page: { curr: 1 } });
        return false;
    });

    table.on('toolbar(reply-table)', function(obj) {
        if (obj.event === 'refresh') {
            table.reload('reply-table');
        } else if (obj.event === 'batchRemove') {
            window.batchRemove(obj);
        }
    });

    table.on('tool(' + inst.config.id + ')', function(obj) {
        if (obj.event === 'more') {
            var menuItems = [];
            if (obj.data.status === 'pending') {
                menuItems.push({ title: '审核通过', id: 'approve' });
            }
            if (obj.data.status === 'approved') {
                menuItems.push({ title: '隐藏', id: 'hide' });
            }
            menuItems.push({ title: '删除', id: 'del' });

            dropdown.render({
                elem: this,
                show: true,
                align: 'right',
                data: menuItems,
                click: function(menudata) {
                    if (menudata.id === 'approve') {
                        window.auditReply(obj, 'approved');
                    } else if (menudata.id === 'hide') {
                        window.auditReply(obj, 'hidden');
                    } else if (menudata.id === 'del') {
                        window.remove(obj);
                    }
                }
            });
        }
    });

    window.auditReply = function(obj, status) {
        var statusText = status === 'approved' ? '审核通过' : '隐藏';
        layer.confirm('确定要' + statusText + '该回复？', { icon: 3, title: '操作提示' }, function(index) {
            layer.close(index);
            var loading = layer.load();
            $.ajax({
                url: '/admin/cmspro/forum/api/replies/' + obj.data.id + '/audit',
                type: 'PUT',
                dataType: 'json',
                contentType: 'application/json',
                data: JSON.stringify({ status: status }),
                success: function(res) {
                    layer.close(loading);
                    if (res.code === 0) {
                        layer.msg('操作成功', { icon: 1, time: 1000 }, function() {
                            table.reload('reply-table');
                        });
                    } else {
                        layer.msg(res.msg || '操作失败', { icon: 2 });
                    }
                },
                error: function() {
                    layer.close(loading);
                    layer.msg('请求失败', { icon: 2 });
                }
            });
        });
    };

    window.remove = function(obj) {
        layer.confirm('确定要删除该回复？删除后无法恢复！', {
            icon: 3,
            title: '操作提示',
            btn: ['确定', '取消']
        }, function(index) {
            layer.close(index);
            var loading = layer.load();
            $.ajax({
                url: '/admin/cmspro/forum/api/replies/' + obj.data.id,
                type: 'DELETE',
                dataType: 'json',
                success: function(res) {
                    layer.close(loading);
                    if (res.code === 0) {
                        layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                            table.reload('reply-table');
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
        var checkData = table.checkStatus('reply-table').data;
        if (checkData.length === 0) {
            layer.msg('未选中数据', { icon: 3, time: 1000 });
            return false;
        }
        var ids = checkData.map(function(item) { return item.id; });
        layer.confirm('确定要删除选中的 ' + ids.length + ' 个回复？', {
            icon: 3,
            title: '操作提示',
            btn: ['确定', '取消']
        }, function(index) {
            layer.close(index);
            var loading = layer.load();
            $.ajax({
                url: '/admin/cmspro/forum/api/replies/batch-delete',
                type: 'POST',
                dataType: 'json',
                contentType: 'application/json',
                data: JSON.stringify({ ids: ids }),
                success: function(res) {
                    layer.close(loading);
                    if (res.code === 0) {
                        layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                            table.reload('reply-table');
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
