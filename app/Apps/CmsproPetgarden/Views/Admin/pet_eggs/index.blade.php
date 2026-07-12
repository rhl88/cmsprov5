<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>宠物蛋管理</title>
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
                        <input type="text" name="keyword" placeholder="学生名称" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <select name="status">
                        <option value="">全部</option>
                        <option value="unhatched">未孵化</option>
                        <option value="hatched">已孵化</option>
                    </select>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <input type="text" name="student_id" placeholder="学生ID" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-md" lay-submit lay-filter="egg-query">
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
            <table id="egg-table" lay-filter="egg-table"></table>
        </div>
    </div>

    <script type="text/html" id="egg-toolbar">
        <button class="layui-btn layui-btn-sm" lay-event="add">
            <i class="layui-icon layui-icon-add-1"></i> 新增
        </button>
    </script>

    <script type="text/html" id="egg-bar">
        <div class="layui-btn-container">
            <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="del">删除</a>
        </div>
    </script>

    @verbatim
    <script type="text/html" id="egg-status-tpl">
        {{ d.status === 'hatched' ? '<span class="layui-badge layui-bg-green">已孵化</span>' : '<span class="layui-badge layui-bg-blue">未孵化</span>' }}
    </script>
    <script type="text/html" id="egg-selected-tpl">
        {{ d.selected == 1 ? '是' : '否' }}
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

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        });

        var cols = [[
            { title: 'ID', field: 'id', align: 'center', width: 80, sort: true },
            { title: '所属学生', field: 'student_name', align: 'center', minWidth: 100, templet: function(d) { return d.student ? d.student.name : '-'; } },
            { title: '宠物类型', field: 'pet_type_name', align: 'center', minWidth: 100, templet: function(d) { return d.pet_type ? d.pet_type.name : '-'; } },
            { title: '状态', field: 'status', align: 'center', width: 100, templet: '#egg-status-tpl' },
            { title: '敲击次数', field: 'tap_count', align: 'center', width: 100 },
            { title: '是否选中', field: 'selected', align: 'center', width: 100, templet: '#egg-selected-tpl' },
            { title: '创建时间', field: 'create_time', align: 'center', width: 170 },
            { title: '操作', toolbar: '#egg-bar', align: 'center', width: 100, fixed: 'right' }
        ]];

        table.render({
            elem: '#egg-table',
            url: '/admin/cmspro/petgarden/api/pet-eggs',
            page: {
                layout: ['count', 'prev', 'page', 'next', 'limit'],
                groups: 5,
                limit: 20,
                limits: [10, 20, 50, 100]
            },
            cols: cols,
            skin: false,
            toolbar: '#egg-toolbar',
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

        form.on('submit(egg-query)', function(data) {
            table.reload('egg-table', { where: data.field, page: { curr: 1 } });
            return false;
        });

        table.on('toolbar(egg-table)', function(obj) {
            if (obj.event === 'add') {
                layer.open({
                    type: 1,
                    title: '新增宠物蛋',
                    shade: 0.1,
                    area: ['450px', '420px'],
                    content: '<form class="layui-form" lay-filter="egg-add-form" style="padding:20px;">' +
                        '<div class="layui-form-item"><label class="layui-form-label">学生ID</label><div class="layui-input-block"><input type="number" name="student_id" lay-verify="required" placeholder="学生ID" class="layui-input"></div></div>' +
                        '<div class="layui-form-item"><label class="layui-form-label">宠物类型ID</label><div class="layui-input-block"><input type="number" name="pet_type_id" lay-verify="required" placeholder="宠物类型ID" class="layui-input"></div></div>' +
                        '<div class="layui-form-item"><label class="layui-form-label">状态</label><div class="layui-input-block"><select name="status"><option value="unhatched">未孵化</option><option value="hatched">已孵化</option></select></div></div>' +
                        '<div class="layui-form-item"><label class="layui-form-label">敲击次数</label><div class="layui-input-block"><input type="number" name="tap_count" value="0" class="layui-input"></div></div>' +
                        '<div class="layui-form-item" style="text-align:center;margin-top:20px;"><button type="button" class="layui-btn" lay-submit lay-filter="egg-add-submit">提交</button></div>' +
                        '</form>'
                });
                form.on('submit(egg-add-submit)', function(data) {
                    $.ajax({
                        url: '/admin/cmspro/petgarden/api/pet-eggs',
                        type: 'POST',
                        dataType: 'json',
                        contentType: 'application/json',
                        data: JSON.stringify(data.field),
                        success: function(res) {
                            if (res.code === 0) {
                                layer.msg('创建成功', { icon: 1, time: 1000 }, function() {
                                    layer.closeAll();
                                    table.reload('egg-table');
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
                table.reload('egg-table');
            }
        });

        table.on('tool(egg-table)', function(obj) {
            if (obj.event === 'del') {
                layer.confirm('确定要删除该宠物蛋？删除后无法恢复！', {
                    icon: 3,
                    title: '操作提示',
                    btn: ['确定', '取消']
                }, function(index) {
                    layer.close(index);
                    var loading = layer.load();
                    $.ajax({
                        url: '/admin/cmspro/petgarden/api/pet-eggs/' + obj.data.id,
                        type: 'DELETE',
                        dataType: 'json',
                        success: function(res) {
                            layer.close(loading);
                            if (res.code === 0) {
                                layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                                    table.reload('egg-table');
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
        });
    });
</script>
</body>
</html>
