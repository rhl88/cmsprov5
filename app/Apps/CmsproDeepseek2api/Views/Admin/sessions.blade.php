<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>DeepSeek2API - 会话管理</title>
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
            <i class="fa fa-comments-o"></i> 会话管理
            <button class="layui-btn layui-btn-sm layui-btn-danger" style="float:right;margin-top:8px;" id="batchDeleteBtn" disabled><i class="fa fa-trash"></i> 批量删除</button>
        </div>
        <div class="layui-card-body">
            <!-- 按标题搜索筛选 -->
            <form class="layui-form" id="filterForm" style="margin-bottom:10px;">
                <div class="layui-inline">
                    <input type="text" name="title" placeholder="按标题搜索" class="layui-input" style="width:240px;">
                </div>
                <div class="layui-inline">
                    <input type="text" name="model" placeholder="模型名称" class="layui-input" style="width:160px;">
                </div>
                <div class="layui-inline">
                    <input type="text" name="client_ip" placeholder="客户端IP" class="layui-input" style="width:140px;">
                </div>
                <div class="layui-inline">
                    <button class="layui-btn" type="button" id="searchBtn"><i class="fa fa-search"></i> 查询</button>
                    <button class="layui-btn layui-btn-primary" type="reset" id="resetBtn">重置</button>
                </div>
            </form>

            <table class="layui-table" id="sessions-table" lay-filter="sessionsTable"></table>
        </div>
    </div>
</div>

<script type="text/html" id="titleTpl">
@verbatim
{{# if(d.title){ }}
<span>{{ d.title }}</span>
{{# } else { }}
<span class="layui-badge layui-bg-gray">未命名</span>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="statusTpl">
@verbatim
{{# if(d.expires_at && new Date(d.expires_at.replace(/-/g,'/')).getTime() < Date.now()){ }}
<span class="layui-badge layui-bg-gray">已过期</span>
{{# } else { }}
<span class="layui-badge layui-bg-green">有效</span>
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

    // 统一登录超时处理
    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: {
            401: function() {
                layer.msg('登录已过期，请重新登录', { icon: 2, time: 1500 }, function() {
                    window.location.href = '/admin/login?redirect=' + encodeURIComponent(window.location.pathname + window.location.search);
                });
            }
        }
    });

    form.render();

    var selectedIds = new Set();

    table.render({
        elem: '#sessions-table',
        url: '/admin/cmspro/deepseek2api/api/sessions',
        page: true,
        limit: 20,
        limits: [10, 20, 50, 100],
        cols: [[
            { type: 'checkbox', width: 40 },
            { field: 'id', title: 'ID', width: 70 },
            { field: 'title', title: '标题', minWidth: 240, templet: '#titleTpl' },
            { field: 'chat_session_id', title: '会话ID', width: 320 },
            { field: 'model', title: '模型', width: 160 },
            { field: 'client_ip', title: '客户端IP', width: 130 },
            { field: 'message_count', title: '消息数', width: 90, align: 'center' },
            { field: 'parent_message_id', title: '父消息ID', width: 110, align: 'center' },
            { field: 'expires_at', title: '过期时间', width: 170 },
            { field: 'update_time', title: '更新时间', width: 170 },
            { field: 'expires_at', title: '状态', width: 90, align: 'center', templet: '#statusTpl' },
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
            // 翻页后清空已选，避免跨页误删
            selectedIds.clear();
            updateBatchBtn();
        }
    });

    // 复选框状态维护
    table.on('checkbox(sessionsTable)', function(obj) {
        if (obj.type === 'all') {
            // 全选/取消全选：以当前页数据为准
            var pageIds = (obj.checked ? (layui.table.cache['sessions-table'] || []) : []).map(function(r) { return r.id; });
            if (obj.checked) {
                pageIds.forEach(function(id) { selectedIds.add(id); });
            } else {
                pageIds.forEach(function(id) { selectedIds.delete(id); });
            }
        } else {
            if (obj.checked) {
                selectedIds.add(obj.data.id);
            } else {
                selectedIds.delete(obj.data.id);
            }
        }
        updateBatchBtn();
    });

    function updateBatchBtn() {
        var $btn = $('#batchDeleteBtn');
        if (selectedIds.size === 0) {
            $btn.prop('disabled', true).addClass('layui-btn-disabled');
        } else {
            $btn.prop('disabled', false).removeClass('layui-btn-disabled');
        }
    }

    // 删除单条会话
    table.on('tool(sessionsTable)', function(obj) {
        var data = obj.data;
        if (obj.event === 'delete') {
            layer.confirm('确定删除此会话？将同时调用 DeepSeek 上游接口删除远端会话。', function(index) {
                $.ajax({
                    url: '/admin/cmspro/deepseek2api/api/sessions/' + data.id,
                    type: 'DELETE',
                    success: function(r) {
                        if (r.code === 0) {
                            layer.msg('删除成功', { icon: 1 });
                            table.reload('sessions-table');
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
        table.reload('sessions-table', {
            where: {
                title: $('input[name=title]').val(),
                model: $('input[name=model]').val(),
                client_ip: $('input[name=client_ip]').val()
            },
            page: { curr: 1 }
        });
    });

    // 重置
    $('#resetBtn').click(function() {
        $('input[name=title]').val('');
        $('input[name=model]').val('');
        $('input[name=client_ip]').val('');
        table.reload('sessions-table', {
            where: {
                title: '',
                model: '',
                client_ip: ''
            },
            page: { curr: 1 }
        });
    });

    // 批量删除
    $('#batchDeleteBtn').click(function() {
        if (selectedIds.size === 0) {
            layer.msg('请先选择要删除的会话', { icon: 0 });
            return;
        }
        var ids = Array.from(selectedIds);
        layer.confirm('确定批量删除选中的 ' + ids.length + ' 条会话？将同时调用 DeepSeek 上游接口删除远端会话。', function(index) {
            var loadIdx = layer.load(2);
            $.ajax({
                url: '/admin/cmspro/deepseek2api/api/sessions/batch-delete',
                type: 'POST',
                contentType: 'application/json',
                data: JSON.stringify({ ids: ids }),
                success: function(r) {
                    layer.close(loadIdx);
                    if (r.code === 0) {
                        var info = r.data || {};
                        var msg = '成功 ' + (info.success_count || 0) + ' / 失败 ' + (info.failed_count || 0);
                        if ((info.failed_count || 0) > 0) {
                            // 列出失败明细
                            var failedItems = (info.items || []).filter(function(it) { return !it.success; });
                            var detail = failedItems.map(function(it) { return 'ID ' + it.id + ': ' + it.message; }).join('<br>');
                            layer.open({
                                type: 1,
                                title: '部分删除失败',
                                area: ['420px', 'auto'],
                                content: '<div style="padding:15px;">' + detail + '</div>'
                            });
                        } else {
                            layer.msg(msg, { icon: 1 });
                        }
                        selectedIds.clear();
                        table.reload('sessions-table');
                    } else {
                        layer.msg(r.message || '批量删除失败', { icon: 2 });
                    }
                },
                error: function() {
                    layer.close(loadIdx);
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
