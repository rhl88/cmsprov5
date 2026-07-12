<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>DeepSeek2API - 调用日志</title>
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
            <i class="fa fa-file-text"></i> 调用日志
            <button class="layui-btn layui-btn-sm layui-btn-danger" style="float:right;margin-top:8px;" id="clearBtn"><i class="fa fa-trash"></i> 清空全部</button>
        </div>
        <div class="layui-card-body">
            <!-- 筛选条件 -->
            <form class="layui-form" id="filterForm" style="margin-bottom:10px;">
                <div class="layui-inline">
                    <input type="text" name="model" placeholder="模型名称" class="layui-input" style="width:180px;">
                </div>
                <div class="layui-inline">
                    <select name="status">
                        <option value="">全部状态</option>
                        <option value="1">成功</option>
                        <option value="0">失败</option>
                    </select>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn" type="button" id="searchBtn"><i class="fa fa-search"></i> 查询</button>
                    <button class="layui-btn layui-btn-primary" type="reset">重置</button>
                </div>
            </form>

            <table class="layui-table" id="logs-table" lay-filter="logsTable"></table>
        </div>
    </div>
</div>

<script type="text/html" id="streamTpl">
@verbatim
{{# if(d.is_stream === 1){ }}
<span class="layui-badge layui-bg-blue">是</span>
{{# } else { }}
<span class="layui-badge layui-bg-gray">否</span>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="statusTpl">
@verbatim
{{# if(d.status === 1){ }}
<span class="layui-badge layui-bg-green">成功</span>
{{# } else { }}
<span class="layui-badge layui-bg-red">失败</span>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="actionTpl">
<a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="delete">删除</a>
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'layer', 'jquery', 'form'], function() {
    var table = layui.table,
        layer = layui.layer,
        form = layui.form,
        $ = layui.jquery;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    form.render();

    table.render({
        elem: '#logs-table',
        url: '/admin/cmspro/deepseek2api/api/logs',
        page: true,
        limit: 20,
        limits: [10, 20, 50, 100],
        cols: [[
            { field: 'request_id', title: '请求ID', width: 250 },
            { field: 'model', title: '模型', width: 160 },
            { field: 'is_stream', title: '流式', width: 80, align: 'center', templet: '#streamTpl' },
            { field: 'prompt_tokens', title: 'Prompt', width: 90, align: 'center' },
            { field: 'completion_tokens', title: 'Completion', width: 110, align: 'center' },
            { field: 'total_tokens', title: 'Total', width: 90, align: 'center' },
            { field: 'duration_ms', title: '耗时(ms)', width: 100, align: 'center' },
            { field: 'status', title: '状态', width: 80, align: 'center', templet: '#statusTpl' },
            { field: 'error_message', title: '错误信息', minWidth: 300 },
            { field: 'client_ip', title: '客户端IP', width: 130 },
            { field: 'create_time', title: '时间', width: 170 },
            { title: '操作', width: 90, align: 'center', toolbar: '#actionTpl', fixed: 'right' },
        ]],
        parseData: function (res) {
            var data = res.data || {};
            var items = data.items || [];
            var pagination = data.pagination || {};
            return {
                code: res.code === 0 ? 0 : res.code,
                msg: res.message || '',
                count: pagination.total || 0,
                data: items
            };
        },
        done: function(res) {
            if (res.code !== 0) {
                layer.msg(res.msg || '加载失败', { icon: 2 });
            }
        }
    });

    // 删除单条日志
    table.on('tool(logsTable)', function(obj) {
        var data = obj.data;
        if (obj.event === 'delete') {
            layer.confirm('确定删除此日志？', function(index) {
                $.ajax({
                    url: '/admin/cmspro/deepseek2api/api/logs/' + data.id,
                    type: 'DELETE',
                    success: function(r) {
                        if (r.code === 0) {
                            layer.msg('删除成功', { icon: 1 });
                            table.reload('logs-table');
                        } else {
                            layer.msg(r.message || '删除失败', { icon: 2 });
                        }
                    },
                    error: function() {
                        layer.msg('请求失败', { icon: 2 });
                    }
                });
                layer.close(index);
            });
        }
    });

    // 查询
    $('#searchBtn').click(function() {
        table.reload('logs-table', {
            where: {
                model: $('input[name=model]').val(),
                status: $('select[name=status]').val()
            },
            page: { curr: 1 }
        });
    });

    // 清空全部日志
    $('#clearBtn').click(function() {
        layer.confirm('确定清空所有调用日志？此操作不可恢复！', function(index) {
            $.ajax({
                url: '/admin/cmspro/deepseek2api/api/logs',
                type: 'DELETE',
                success: function(r) {
                    if (r.code === 0) {
                        layer.msg('已清空', { icon: 1 });
                        table.reload('logs-table');
                    } else {
                        layer.msg(r.message || '清空失败', { icon: 2 });
                    }
                },
                error: function() {
                    layer.msg('请求失败', { icon: 2 });
                }
            });
            layer.close(index);
        });
    });
});
</script>
</body>
</html>
