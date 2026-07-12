<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>激活码管理</title>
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
                        <select name="type">
                            <option value="">全部类型</option>
                            <option value="student">学生</option>
                            <option value="parent">家长</option>
                            <option value="teacher">老师</option>
                        </select>
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <select name="status">
                            <option value="">全部状态</option>
                            <option value="unused">未使用</option>
                            <option value="used">已使用</option>
                            <option value="expired">已过期</option>
                        </select>
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <input type="text" name="keyword" placeholder="激活码" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-md" lay-submit lay-filter="code-query">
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
            <table id="code-table" lay-filter="code-table"></table>
        </div>
    </div>

    <script type="text/html" id="code-toolbar">
        <button class="layui-btn layui-btn-sm" lay-event="add">
            <i class="layui-icon layui-icon-add-1"></i> 批量生成
        </button>
        <button class="layui-btn layui-btn-sm layui-btn-danger" lay-event="batchDel">
            <i class="layui-icon layui-icon-delete"></i> 批量删除
        </button>
    </script>

    <script type="text/html" id="code-bar">
        <div class="layui-btn-container">
            <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="del">删除</a>
        </div>
    </script>

    @verbatim
    <script type="text/html" id="code-type-tpl">
        {{# if(d.type === 'student'){ }}<span class="layui-badge layui-bg-blue">学生</span>{{# } }}
        {{# if(d.type === 'parent'){ }}<span class="layui-badge layui-bg-green">家长</span>{{# } }}
        {{# if(d.type === 'teacher'){ }}<span class="layui-badge layui-bg-orange">老师</span>{{# } }}
    </script>
    <script type="text/html" id="code-status-tpl">
        {{# if(d.status === 'unused'){ }}<span class="layui-badge layui-bg-green">未使用</span>{{# } }}
        {{# if(d.status === 'used'){ }}<span class="layui-badge">已使用</span>{{# } }}
        {{# if(d.status === 'expired'){ }}<span class="layui-badge layui-bg-gray">已过期</span>{{# } }}
    </script>
    @endverbatim
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
    layui.use(['table', 'form', 'jquery', 'common'], function() {
        var table = layui.table;
        var form = layui.form;
        var $ = layui.jquery;

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        });

        var cols = [[
            { type: 'checkbox', fixed: 'left' },
            { title: 'ID', field: 'id', align: 'center', width: 80, sort: true },
            { title: '激活码', field: 'code', align: 'center', minWidth: 200 },
            { title: '类型', field: 'type', align: 'center', width: 100, templet: '#code-type-tpl' },
            { title: '状态', field: 'status', align: 'center', width: 100, templet: '#code-status-tpl' },
            { title: '使用者ID', field: 'user_id', align: 'center', width: 100 },
            { title: '过期时间', field: 'expire_time', align: 'center', width: 170 },
            { title: '创建时间', field: 'create_time', align: 'center', width: 170 },
            { title: '操作', toolbar: '#code-bar', align: 'center', width: 100, fixed: 'right' }
        ]];

        table.render({
            elem: '#code-table',
            url: '/admin/cmspro/petgarden/api/activation-codes',
            page: {
                layout: ['count', 'prev', 'page', 'next', 'limit'],
                groups: 5,
                limit: 20,
                limits: [10, 20, 50, 100]
            },
            cols: cols,
            skin: false,
            toolbar: '#code-toolbar',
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

        form.on('submit(code-query)', function(data) {
            table.reload('code-table', { where: data.field, page: { curr: 1 } });
            return false;
        });

        table.on('toolbar(code-table)', function(obj) {
            if (obj.event === 'add') {
                layer.open({
                    type: 1,
                    title: '批量生成激活码',
                    shade: 0.1,
                    area: ['450px', '350px'],
                    content: '<form class="layui-form" lay-filter="code-add-form" style="padding:20px;">' +
                        '<div class="layui-form-item"><label class="layui-form-label">类型</label><div class="layui-input-block"><select name="type" lay-verify="required"><option value="student">学生</option><option value="parent">家长</option><option value="teacher">老师</option></select></div></div>' +
                        '<div class="layui-form-item"><label class="layui-form-label">数量</label><div class="layui-input-block"><input type="number" name="count" lay-verify="required" value="10" min="1" max="100" class="layui-input"></div></div>' +
                        '<div class="layui-form-item"><label class="layui-form-label">过期时间</label><div class="layui-input-block"><input type="datetime-local" name="expire_time" class="layui-input"></div></div>' +
                        '<div class="layui-form-item" style="text-align:center;margin-top:20px;"><button type="button" class="layui-btn" lay-submit lay-filter="code-add-submit">生成</button></div>' +
                        '</form>'
                });
                form.on('submit(code-add-submit)', function(data) {
                    $.ajax({
                        url: '/admin/cmspro/petgarden/api/activation-codes',
                        type: 'POST',
                        dataType: 'json',
                        contentType: 'application/json',
                        data: JSON.stringify(data.field),
                        success: function(res) {
                            if (res.code === 0) {
                                layer.msg('生成成功', { icon: 1, time: 1000 }, function() {
                                    layer.closeAll();
                                    table.reload('code-table');
                                });
                            } else {
                                layer.msg(res.message || '生成失败', { icon: 2, time: 1000 });
                            }
                        },
                        error: function() {
                            layer.msg('请求失败', { icon: 2, time: 1000 });
                        }
                    });
                    return false;
                });
            } else if (obj.event === 'batchDel') {
                var checkData = table.checkStatus('code-table').data;
                if (checkData.length === 0) {
                    layer.msg('请选择要删除的数据', { icon: 2 });
                    return;
                }
                layer.confirm('确定要删除选中的' + checkData.length + '条数据？', { icon: 3, title: '操作提示' }, function(index) {
                    layer.close(index);
                    var ids = checkData.map(function(item) { return item.id; });
                    $.ajax({
                        url: '/admin/cmspro/petgarden/api/activation-codes/batch-destroy',
                        type: 'POST',
                        dataType: 'json',
                        contentType: 'application/json',
                        data: JSON.stringify({ ids: ids }),
                        success: function(res) {
                            if (res.code === 0) {
                                layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                                    table.reload('code-table');
                                });
                            } else {
                                layer.msg(res.message || '删除失败', { icon: 2, time: 1000 });
                            }
                        },
                        error: function() {
                            layer.msg('请求失败', { icon: 2, time: 1000 });
                        }
                    });
                });
            } else if (obj.event === 'refresh') {
                table.reload('code-table');
            }
        });

        table.on('tool(code-table)', function(obj) {
            if (obj.event === 'del') {
                layer.confirm('确定要删除该激活码？', { icon: 3, title: '操作提示' }, function(index) {
                    layer.close(index);
                    $.ajax({
                        url: '/admin/cmspro/petgarden/api/activation-codes/' + obj.data.id,
                        type: 'DELETE',
                        dataType: 'json',
                        success: function(res) {
                            if (res.code === 0) {
                                layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                                    table.reload('code-table');
                                });
                            } else {
                                layer.msg(res.message || '删除失败', { icon: 2, time: 1000 });
                            }
                        },
                        error: function() {
                            layer.msg('请求失败', { icon: 2, time: 1000 });
                        }
                    });
                });
            }
        });
    });
</script>
</body>
</html>
