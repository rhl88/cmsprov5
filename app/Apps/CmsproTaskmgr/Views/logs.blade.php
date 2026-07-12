<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>执行日志</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">
            <span>执行日志</span>
            <div class="layui-inline" style="float:right;">
                <div class="layui-input-inline" style="width:140px;">
                    <select id="searchTaskId">
                        <option value="">全部任务</option>
                    </select>
                </div>
                <div class="layui-input-inline" style="width:100px;">
                    <select id="searchStatus">
                        <option value="">全部状态</option>
                        <option value="1">成功</option>
                        <option value="2">队列中</option>
                        <option value="0">失败</option>
                    </select>
                </div>
                <button class="layui-btn layui-btn-sm" id="btnQuery"><i class="fa fa-search"></i> 查询</button>
            </div>
        </div>
        <div class="layui-card-body">
            <table id="logTable" lay-filter="logTable"></table>
        </div>
    </div>
</div>

<script type="text/html" id="logStatusTpl">
@verbatim
{{# if(d.status === 1){ }}
<span class="layui-badge layui-bg-green">成功</span>
{{# } else if(d.status === 2){ }}
<span class="layui-badge layui-bg-blue">队列中</span>
{{# } else { }}
<span class="layui-badge">失败</span>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="taskNameTpl">
@verbatim
{{# if(d.task){ }}
{{ d.task.name }}
{{# } else { }}
-
{{# } }}
@endverbatim
</script>

<script type="text/html" id="durationTpl">
@verbatim
{{# if(d.duration !== null){ }}
{{ d.duration >= 1000 ? (d.duration / 1000).toFixed(2) + 's' : d.duration + 'ms' }}
{{# } }}
@endverbatim
</script>

<script type="text/html" id="logToolbarTpl">
<a class="layui-btn layui-btn-xs" lay-event="detail">详情</a>
<a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="delete">删除</a>
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'layer', 'jquery'], function(){
    var table = layui.table;
    var form = layui.form;
    var layer = layui.layer;
    var $ = layui.jquery;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    // 加载任务下拉列表
    $.get('/admin/cmspro/taskmgr/api/tasks', { page: 1, page_size: 200 }, function(res) {
        if (res.code === 0 && res.data.list) {
            var html = '<option value="">全部任务</option>';
            res.data.list.forEach(function(item) {
                html += '<option value="' + item.id + '">' + item.name + '</option>';
            });
            $('#searchTaskId').html(html);
            form.render('select');
        }
    });

    // URL 参数中可能带有 task_id 筛选
    var urlParams = new URLSearchParams(window.location.search);
    var presetTaskId = urlParams.get('task_id') || '';

    var currentData = [];

    table.render({
        elem: '#logTable',
        data: [],
        cols: [[
            {field: 'id', title: 'ID', width: 70},
            {field: 'task_id', title: '任务', width: 150, templet: '#taskNameTpl'},
            {field: 'status', title: '状态', width: 80, templet: '#logStatusTpl'},
            {field: 'duration', title: '耗时', width: 100, templet: '#durationTpl'},
            {field: 'start_at', title: '开始时间', width: 165},
            {field: 'end_at', title: '结束时间', width: 165},
            {field: 'error', title: '错误信息', minWidth: 200},
            {title: '操作', width: 140, align: 'center', toolbar: '#logToolbarTpl'}
        ]],
        page: true,
        limit: 20
    });

    function loadData(page) {
        var taskId = $('#searchTaskId').val();
        if (presetTaskId && !taskId) {
            taskId = presetTaskId;
            $('#searchTaskId').val(presetTaskId);
            form.render('select');
            presetTaskId = '';
        }

        var params = {
            page: page || 1,
            page_size: 20,
            task_id: taskId,
            status: $('#searchStatus').val()
        };

        $.get('/admin/cmspro/taskmgr/api/logs', params, function(res) {
            if (res.code === 0) {
                currentData = res.data.list;
                table.render({
                    elem: '#logTable',
                    data: currentData,
                    cols: [[
                        {field: 'id', title: 'ID', width: 70},
                        {field: 'task_id', title: '任务', width: 150, templet: '#taskNameTpl'},
                        {field: 'status', title: '状态', width: 80, templet: '#logStatusTpl'},
                        {field: 'duration', title: '耗时', width: 100, templet: '#durationTpl'},
                        {field: 'start_at', title: '开始时间', width: 165},
                        {field: 'end_at', title: '结束时间', width: 165},
                        {field: 'error', title: '错误信息', minWidth: 200},
                        {title: '操作', width: 140, align: 'center', toolbar: '#logToolbarTpl'}
                    ]],
                    page: {
                        count: res.data.total,
                        limit: res.data.page_size,
                        curr: res.data.page
                    },
                    limits: [10, 20, 50, 100],
                    limit: 20
                });
            }
        });
    }

    loadData();

    $('#btnQuery').on('click', function() { loadData(1); });

    // 行操作
    table.on('tool(logTable)', function(obj) {
        var data = obj.data;

        if (obj.event === 'detail') {
            $.get('/admin/cmspro/taskmgr/api/logs/' + data.id, function(res) {
                if (res.code === 0 && res.data) {
                    var log = res.data;
                    var taskName = log.task ? log.task.name : '-';
                    var statusMap = {1:'成功', 2:'队列中', 0:'失败'};
                    var statusColor = {1:'#5FB878', 2:'#1890ff', 0:'#FF5722'};
                    var statusText = '<span style="color:' + (statusColor[log.status] || '#FF5722') + '">' + (statusMap[log.status] || '失败') + '</span>';
                    var durationText = log.duration >= 1000 ? (log.duration / 1000).toFixed(2) + 's' : log.duration + 'ms';

                    var html = '<div style="padding:10px;">' +
                        '<p><b>任务：</b>' + taskName + '</p>' +
                        '<p><b>状态：</b>' + statusText + '</p>' +
                        '<p><b>耗时：</b>' + durationText + '</p>' +
                        '<p><b>开始：</b>' + (log.start_at || '-') + '</p>' +
                        '<p><b>结束：</b>' + (log.end_at || '-') + '</p>' +
                        '<hr style="margin:10px 0;">' +
                        '<p><b>输出：</b></p>' +
                        '<pre style="background:#f8f8f8;padding:10px;max-height:200px;overflow:auto;white-space:pre-wrap;word-break:break-all;">' + (log.output || '无') + '</pre>';

                    if (log.error) {
                        html += '<p style="margin-top:10px;"><b>错误：</b></p>' +
                            '<pre style="background:#fff0f0;padding:10px;max-height:200px;overflow:auto;white-space:pre-wrap;word-break:break-all;color:#FF5722;">' + log.error + '</pre>';
                    }

                    html += '</div>';

                    layer.open({
                        type: 1,
                        title: '日志详情 #' + log.id,
                        area: ['600px', '500px'],
                        content: html
                    });
                }
            });
        } else if (obj.event === 'delete') {
            layer.confirm('确定要删除此日志吗？', function(index) {
                $.ajax({
                    url: '/admin/cmspro/taskmgr/api/logs/' + data.id,
                    method: 'DELETE',
                    success: function(res) {
                        if (res.code === 0) {
                            layer.msg('删除成功', { icon: 1 });
                            loadData();
                        } else {
                            layer.msg(res.message, { icon: 2 });
                        }
                    }
                });
                layer.close(index);
            });
        }
    });
});
</script>
</body>
</html>
