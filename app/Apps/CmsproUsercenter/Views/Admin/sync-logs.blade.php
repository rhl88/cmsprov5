<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>用户中心 - 同步日志</title>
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
                        <select name="direction">
                            <option value="">全部方向</option>
                            <option value="push">推送(push)</option>
                            <option value="pull">拉取(pull)</option>
                        </select>
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <select name="data_type">
                            <option value="">全部类型</option>
                            <option value="user">用户</option>
                            <option value="points">积分</option>
                            <option value="finance">财务</option>
                        </select>
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <select name="status">
                            <option value="">全部状态</option>
                            <option value="0">待处理</option>
                            <option value="1">成功</option>
                            <option value="2">失败</option>
                        </select>
                    </div>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-md" lay-submit lay-filter="log-query">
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
            <table id="log-table" lay-filter="log-table"></table>
        </div>
    </div>

    <script type="text/html" id="log-toolbar">
        <button class="layui-btn layui-btn-sm layui-btn-warm" lay-event="retry-failed">
            <i class="layui-icon layui-icon-refresh"></i> 批量重试失败记录
        </button>
    </script>

    @verbatim
    <script type="text/html" id="log-direction-tpl">
        {{# if(d.direction === 'push'){ }}
        <span class="layui-badge layui-bg-blue">推送</span>
        {{# } else { }}
        <span class="layui-badge layui-bg-green">拉取</span>
        {{# } }}
    </script>
    @endverbatim

    @verbatim
    <script type="text/html" id="log-status-tpl">
        {{# if(d.status === 0){ }}
        <span class="layui-badge layui-bg-orange">待处理</span>
        {{# } else if(d.status === 1){ }}
        <span class="layui-badge layui-bg-green">成功</span>
        {{# } else { }}
        <span class="layui-badge">失败</span>
        {{# } }}
    </script>
    @endverbatim

    @verbatim
    <script type="text/html" id="log-bar">
        <div class="layui-btn-container">
            {{# if(d.status === 2){ }}
            <a class="layui-btn layui-btn-xs layui-btn-warm" lay-event="retry">重试</a>
            {{# } }}
        </div>
    </script>
    @endverbatim
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
    layui.use(['table', 'form', 'jquery'], function() {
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
            { title: '方向', field: 'direction', align: 'center', width: 100, templet: '#log-direction-tpl' },
            { title: '数据类型', field: 'data_type', align: 'center' },
            { title: '数据ID', field: 'data_id', align: 'center', width: 100 },
            { title: '状态', field: 'status', align: 'center', width: 100, templet: '#log-status-tpl' },
            { title: '重试次数', field: 'retry_count', align: 'center', width: 90 },
            { title: '错误信息', field: 'error_message', align: 'center', minWidth: 200 },
            { title: '创建时间', field: 'create_time', align: 'center', width: 170 },
            { title: '操作', toolbar: '#log-bar', align: 'center', width: 100, fixed: 'right' }
        ]];

        table.render({
            elem: '#log-table',
            url: '/admin/cmspro/usercenter/api/sync-logs',
            page: {
                layout: ['count', 'prev', 'page', 'next', 'limit'],
                groups: 5,
                limit: 15,
                limits: [10, 15, 20, 50]
            },
            cols: cols,
            skin: false,
            toolbar: '#log-toolbar',
            defaultToolbar: [{
                title: '刷新',
                layEvent: 'refresh',
                icon: 'layui-icon-refresh'
            }, 'filter', 'print', 'exports'],
            parseData: function(res) {
                return {
                    "code": res.code === 0 ? 0 : 1,
                    "msg": res.message || "",
                    "count": res.count || 0,
                    "data": res.data || []
                };
            }
        });

        // 搜索
        form.on('submit(log-query)', function(data) {
            table.reload('log-table', { where: data.field, page: { curr: 1 } });
            return false;
        });

        // 工具栏事件
        table.on('toolbar(log-table)', function(obj) {
            if (obj.event === 'retry-failed') {
                retryAllFailed();
            } else if (obj.event === 'refresh') {
                table.reload('log-table');
            }
        });

        // 行操作事件
        table.on('tool(log-table)', function(obj) {
            if (obj.event === 'retry') {
                retryOne(obj.data);
            }
        });

        // 重试单条
        function retryOne(data) {
            var loading = layer.load();
            $.ajax({
                url: '/admin/cmspro/usercenter/api/sync-logs/' + data.id + '/retry',
                type: 'POST',
                dataType: 'json',
                success: function(res) {
                    layer.close(loading);
                    if (res.code === 0) {
                        layer.msg('重试成功', { icon: 1, time: 1500 }, function() {
                            table.reload('log-table');
                        });
                    } else {
                        layer.msg(res.message || '重试失败', { icon: 2, time: 2000 });
                    }
                },
                error: function() {
                    layer.close(loading);
                    layer.msg('请求失败', { icon: 2, time: 2000 });
                }
            });
        }

        // 批量重试失败记录
        function retryAllFailed() {
            layer.confirm('确定要重试所有失败的同步记录？', {
                icon: 3,
                title: '操作提示',
                btn: ['确定', '取消']
            }, function(index) {
                layer.close(index);
                var loading = layer.load();
                $.ajax({
                    url: '/admin/cmspro/usercenter/api/sync-logs/retry-failed',
                    type: 'POST',
                    dataType: 'json',
                    success: function(res) {
                        layer.close(loading);
                        if (res.code === 0) {
                            layer.msg(res.message || '批量重试完成', { icon: 1, time: 2000 }, function() {
                                table.reload('log-table');
                            });
                        } else {
                            layer.msg(res.message || '操作失败', { icon: 2, time: 2000 });
                        }
                    },
                    error: function() {
                        layer.close(loading);
                        layer.msg('请求失败', { icon: 2, time: 2000 });
                    }
                });
            });
        }
    });
</script>
</body>
</html>
