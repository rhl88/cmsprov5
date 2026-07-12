<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>任务分配</title>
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
                        <input type="text" name="task_id" placeholder="任务ID" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <input type="text" name="student_id" placeholder="学生ID" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <select name="status">
                        <option value="">全部</option>
                        <option value="in_progress">进行中</option>
                        <option value="completed">已完成</option>
                        <option value="expired">已过期</option>
                    </select>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-md" lay-submit lay-filter="assignment-query">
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
            <table id="assignment-table" lay-filter="assignment-table"></table>
        </div>
    </div>

    @verbatim
    <script type="text/html" id="assignment-status-tpl">
        {{ {in_progress:'<span class="layui-badge layui-bg-blue">进行中</span>',completed:'<span class="layui-badge layui-bg-green">已完成</span>',expired:'<span class="layui-badge">已过期</span>'}[d.status] || d.status }}
    </script>
    <script type="text/html" id="assignment-task-tpl">
        {{ d.task ? d.task.name : '-' }}
    </script>
    <script type="text/html" id="assignment-student-tpl">
        {{ d.student ? d.student.name : '-' }}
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
            { title: 'ID', field: 'id', align: 'center', width: 80, sort: true },
            { title: '任务', field: 'task', align: 'center', minWidth: 140, templet: '#assignment-task-tpl' },
            { title: '学生', field: 'student', align: 'center', minWidth: 100, templet: '#assignment-student-tpl' },
            { title: '状态', field: 'status', align: 'center', width: 100, templet: '#assignment-status-tpl' },
            { title: '创建时间', field: 'create_time', align: 'center', width: 170 }
        ]];

        table.render({
            elem: '#assignment-table',
            url: '/admin/cmspro/petgarden/api/task-assignments',
            page: {
                layout: ['count', 'prev', 'page', 'next', 'limit'],
                groups: 5,
                limit: 20,
                limits: [10, 20, 50, 100]
            },
            cols: cols,
            skin: false,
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

        form.on('submit(assignment-query)', function(data) {
            table.reload('assignment-table', { where: data.field, page: { curr: 1 } });
            return false;
        });

        table.on('toolbar(assignment-table)', function(obj) {
            if (obj.event === 'refresh') {
                table.reload('assignment-table');
            }
        });
    });
</script>
</body>
</html>
