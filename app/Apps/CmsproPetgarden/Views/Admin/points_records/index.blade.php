<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>积分记录</title>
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
                        <input type="text" name="student_id" placeholder="学生ID" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <select name="type">
                        <option value="">全部类型</option>
                        <option value="add">增加</option>
                        <option value="reduce">减少</option>
                    </select>
                </div>
                <div class="layui-inline">
                    <select name="source">
                        <option value="">全部来源</option>
                        <option value="school">学校</option>
                        <option value="family">家庭</option>
                    </select>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <input type="text" name="start_date" id="start_date" placeholder="开始日期" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <input type="text" name="end_date" id="end_date" placeholder="结束日期" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-md" lay-submit lay-filter="record-query">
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
            <table id="record-table" lay-filter="record-table"></table>
        </div>
    </div>

    <script type="text/html" id="record-toolbar">
        <button class="layui-btn layui-btn-sm" lay-event="adjust">
            <i class="layui-icon layui-icon-add-1"></i> 积分调整
        </button>
    </script>

    @verbatim
    <script type="text/html" id="record-type-tpl">
        {{ d.type === 'add' ? '<span class="layui-badge layui-bg-green">增加</span>' : '<span class="layui-badge layui-bg-red">减少</span>' }}
    </script>
    <script type="text/html" id="record-source-tpl">
        {{ d.source === 'school' ? '学校' : '家庭' }}
    </script>
    <script type="text/html" id="record-student-tpl">
        {{ d.student ? d.student.name : '-' }}
    </script>
    @endverbatim
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
    layui.use(['table', 'form', 'jquery', 'laydate'], function() {
        var table = layui.table;
        var form = layui.form;
        var $ = layui.jquery;
        var laydate = layui.laydate;

        laydate.render({ elem: '#start_date' });
        laydate.render({ elem: '#end_date' });

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        });

        var cols = [[
            { title: 'ID', field: 'id', align: 'center', width: 80, sort: true },
            { title: '学生', field: 'student', align: 'center', minWidth: 100, templet: '#record-student-tpl' },
            { title: '类型', field: 'type', align: 'center', width: 90, templet: '#record-type-tpl' },
            { title: '积分', field: 'points', align: 'center', width: 80 },
            { title: '原因', field: 'reason', align: 'center', minWidth: 150 },
            { title: '来源', field: 'source', align: 'center', width: 90, templet: '#record-source-tpl' },
            { title: '操作人', field: 'operator_id', align: 'center', width: 90 },
            { title: '创建时间', field: 'create_time', align: 'center', width: 170 }
        ]];

        table.render({
            elem: '#record-table',
            url: '/admin/cmspro/petgarden/api/points-records',
            page: {
                layout: ['count', 'prev', 'page', 'next', 'limit'],
                groups: 5,
                limit: 20,
                limits: [10, 20, 50, 100]
            },
            cols: cols,
            skin: false,
            toolbar: '#record-toolbar',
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

        form.on('submit(record-query)', function(data) {
            table.reload('record-table', { where: data.field, page: { curr: 1 } });
            return false;
        });

        table.on('toolbar(record-table)', function(obj) {
            if (obj.event === 'adjust') {
                layer.open({
                    type: 1,
                    title: '积分调整',
                    shade: 0.1,
                    area: ['450px', '480px'],
                    content: '<form class="layui-form" lay-filter="record-adjust-form" style="padding:20px;">' +
                        '<div class="layui-form-item"><label class="layui-form-label">学生ID</label><div class="layui-input-block"><input type="number" name="student_id" lay-verify="required" placeholder="学生ID" class="layui-input"></div></div>' +
                        '<div class="layui-form-item"><label class="layui-form-label">类型</label><div class="layui-input-block"><select name="type" lay-verify="required"><option value="">请选择</option><option value="add">增加</option><option value="reduce">减少</option></select></div></div>' +
                        '<div class="layui-form-item"><label class="layui-form-label">积分数量</label><div class="layui-input-block"><input type="number" name="points" lay-verify="required" placeholder="积分数量" min="1" class="layui-input"></div></div>' +
                        '<div class="layui-form-item"><label class="layui-form-label">来源</label><div class="layui-input-block"><select name="source" lay-verify="required"><option value="">请选择</option><option value="school">学校</option><option value="family">家庭</option></select></div></div>' +
                        '<div class="layui-form-item"><label class="layui-form-label">调整原因</label><div class="layui-input-block"><input type="text" name="reason" lay-verify="required" placeholder="调整原因" class="layui-input"></div></div>' +
                        '<div class="layui-form-item" style="text-align:center;margin-top:20px;"><button type="button" class="layui-btn" lay-submit lay-filter="record-adjust-submit">提交</button></div>' +
                        '</form>'
                });
                form.on('submit(record-adjust-submit)', function(data) {
                    $.ajax({
                        url: '/admin/cmspro/petgarden/api/points-records/adjust',
                        type: 'POST',
                        dataType: 'json',
                        contentType: 'application/json',
                        data: JSON.stringify(data.field),
                        success: function(res) {
                            if (res.code === 0) {
                                layer.msg('调整成功', { icon: 1, time: 1000 }, function() {
                                    layer.closeAll();
                                    table.reload('record-table');
                                });
                            } else {
                                layer.msg(res.message || '调整失败', { icon: 2, time: 1000 });
                            }
                        },
                        error: function() {
                            layer.msg('请求失败', { icon: 2, time: 1000 });
                        }
                    });
                    return false;
                });
            } else if (obj.event === 'refresh') {
                table.reload('record-table');
            }
        });
    });
</script>
</body>
</html>
