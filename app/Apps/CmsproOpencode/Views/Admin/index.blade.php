<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>OpenCode 控制面板</title>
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
            <i class="fa fa-random"></i> OpenCode 控制面板
        </div>
        <div class="layui-card-body">
            <div class="layui-row layui-col-space15">
                <div class="layui-col-md3">
                    <div class="layui-card">
                        <div class="layui-card-body" style="text-align:center;">
                            <div style="font-size:24px;font-weight:600;">{{ $stats['total_calls'] }}</div>
                            <div style="color:#999;font-size:13px;margin-top:5px;">总调用次数</div>
                        </div>
                    </div>
                </div>
                <div class="layui-col-md3">
                    <div class="layui-card">
                        <div class="layui-card-body" style="text-align:center;">
                            <div style="font-size:24px;font-weight:600;color:#51cf66;">{{ $stats['success_calls'] }}</div>
                            <div style="color:#999;font-size:13px;margin-top:5px;">成功</div>
                        </div>
                    </div>
                </div>
                <div class="layui-col-md3">
                    <div class="layui-card">
                        <div class="layui-card-body" style="text-align:center;">
                            <div style="font-size:24px;font-weight:600;color:#ff6b6b;">{{ $stats['error_calls'] }}</div>
                            <div style="color:#999;font-size:13px;margin-top:5px;">失败</div>
                        </div>
                    </div>
                </div>
                <div class="layui-col-md3">
                    <div class="layui-card">
                        <div class="layui-card-body" style="text-align:center;">
                            <div style="font-size:20px;font-weight:600;">{{ number_format($stats['total_tokens_input'] + $stats['total_tokens_output']) }}</div>
                            <div style="color:#999;font-size:13px;margin-top:5px;">总 Tokens</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="layui-row" style="margin-top:15px;">
                <div class="layui-col-md12">
                    <div class="layui-card">
                        <div class="layui-card-header">
                            <i class="fa fa-list"></i> 调用日志
                            <div style="float:right;display:flex;align-items:center;gap:6px;">
                                <div class="layui-form" style="margin-top: 0px;width: 70px;">
                                    <select id="logFilter" lay-filter="logFilter" style="width:100px;">
                                        <option value="">全部</option>
                                        <option value="success">成功</option>
                                        <option value="error">失败</option>
                                    </select>
                                </div>
                                <button type="button" class="pear-btn pear-btn-danger pear-btn-sm" id="btnClearLogs"><i class="fa fa-trash"></i> 清空</button>
                                <button type="button" class="pear-btn pear-btn-info pear-btn-sm" id="btnRefreshLogs"><i class="fa fa-refresh"></i> 刷新</button>
                            </div>
                        </div>
                        <div class="layui-card-body" style="padding:0;">
                            <table id="logTable" lay-filter="logTable"></table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['jquery', 'layer', 'table', 'form'], function() {
    var $ = layui.jquery;
    var layer = layui.layer;
    var table = layui.table;
    var form = layui.form;
    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: {
            401: function() {
                layer.msg('登录已过期，请重新登录', {icon: 2, time: 1500}, function() {
                    window.location.href = '/admin/login?redirect=' + encodeURIComponent(window.location.pathname + window.location.search);
                });
            }
        }
    });

    var currentStatus = '';

    table.render({
        elem: '#logTable',
        url: '/admin/cmspro/opencode/api/logs',
        where: { status: '' },
        method: 'get',
        request: { pageName: 'page', limitName: 'per_page' },
        parseData: function(res) {
            return {
                code: 0,
                msg: '',
                count: res.total,
                data: res.items
            };
        },
        cols: [[
            { field: 'create_time', title: '时间', width: 180 },
            { field: 'model', title: '模型', width: 180 },
            { field: 'status', title: '状态', width: 90, templet: function(d) {
                return d.status === 'success'
                    ? '<span style="color:#51cf66;"><i class="fa fa-check-circle"></i> 成功</span>'
                    : '<span style="color:#ff6b6b;"><i class="fa fa-exclamation-circle"></i> 失败</span>';
            }},
            { field: 'elapsed_ms', title: '耗时', width: 100, templet: function(d) {
                return d.elapsed_ms + 'ms';
            }},
            { title: 'Tokens', width: 120, templet: function(d) {
                var total = (parseInt(d.tokens_input) || 0) + (parseInt(d.tokens_output) || 0);
                return total > 0 ? total : '-';
            }},
            { field: 'error_message', title: '错误信息', minWidth: 200, templet: function(d) {
                return d.error_message || '-';
            }},
            { field: 'ip', title: 'IP', width: 140 }
        ]],
        page: true,
        limit: 50,
        limits: [20, 50, 100, 200],
        response: { statusCode: 0 },
        text: { none: '暂无日志' },
        done: function() {
            form.render('select');
        }
    });

    form.on('select(logFilter)', function(data) {
        currentStatus = data.value;
        table.reload('logTable', { where: { status: currentStatus }, page: { curr: 1 } });
    });

    $('#btnRefreshLogs').click(function() {
        table.reload('logTable', { where: { status: currentStatus }, page: { curr: 1 } });
    });

    $('#btnClearLogs').click(function() {
        layer.confirm('确认清空所有日志？', function(index) {
            $.ajax({
                url: '/admin/cmspro/opencode/api/logs',
                method: 'DELETE',
                success: function() {
                    table.reload('logTable', { where: { status: currentStatus }, page: { curr: 1 } });
                    layer.msg('已清空');
                },
                error: function() {
                    layer.msg('操作失败', { icon: 2 });
                }
            });
            layer.close(index);
        });
    });
});
</script>
</body>
</html>
