<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Freebuff 账号管理</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .pear-container { padding: 15px; }
        .page-title { font-size: 18px; font-weight: 600; margin-bottom: 15px; color: #333; }
        .page-title i { margin-right: 8px; color: #1e9fff; }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="page-title"><i class="fa fa-user-circle"></i> Freebuff 账号管理</div>
    <div class="layui-card">
        <div class="layui-card-body">
            <form class="layui-form" lay-filter="accountFilter">
                <div class="layui-form-item layui-inline-group">
                    <div class="layui-inline">
                        <label class="layui-form-label">关键词</label>
                        <div class="layui-input-inline" style="width:220px;">
                            <input type="text" name="keyword" id="keyword" placeholder="账号名称" autocomplete="off" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <button class="layui-btn layui-btn-sm" lay-submit lay-filter="btnSearch"><i class="fa fa-search"></i> 搜索</button>
                        <button type="reset" class="layui-btn layui-btn-sm layui-btn-primary" id="btnReset"><i class="fa fa-refresh"></i> 重置</button>
                        <button type="button" class="layui-btn layui-btn-sm layui-btn-normal" id="btnAdd"><i class="fa fa-plus"></i> 新增账号</button>
                        <button type="button" class="layui-btn layui-btn-sm layui-btn-warm" id="btnTestAll"><i class="fa fa-stethoscope"></i> 测试全部</button>
                    </div>
                </div>
            </form>
            <table id="accountTable" lay-filter="accountTable"></table>
        </div>
    </div>
</div>

{{-- 状态列模板 --}}
<script type="text/html" id="statusTpl">
@verbatim
    {{# if(d.status === 1){ }}
    <span class="layui-badge layui-bg-green">启用</span>
    {{# } else if(d.status === 3){ }}
    <span class="layui-badge layui-bg-red">登录失效</span>
    {{# } else { }}
    <span class="layui-badge layui-bg-gray">禁用</span>
    {{# } }}
@endverbatim
</script>

{{-- 优先级列模板 --}}
<script type="text/html" id="priorityTpl">
@verbatim
    {{# if(d.priority === 1){ }}
    <span class="layui-badge layui-bg-red">优先</span>
    {{# } else { }}
    <span class="layui-badge layui-bg-gray">普通</span>
    {{# } }}
@endverbatim
</script>

{{-- Streak 列模板 --}}
<script type="text/html" id="streakTpl">
@verbatim
    {{# if(d.streak_info){ }}
    <span title="{{ d.streak_info.note }}" style="cursor:pointer;color:#1e9fff;">{{ d.streak_info.line }}</span>
    {{# } else { }}
    <span style="color:#999;">-</span>
    {{# } }}
@endverbatim
</script>

{{-- 操作列模板 --}}
<script type="text/html" id="actionTpl">
@verbatim
    <a class="layui-btn layui-btn-xs" lay-event="edit">编辑</a>
    {{# if(d.status === 3){ }}
    <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="reauth">重新授权</a>
    {{# } }}
    {{# if(d.priority === 1){ }}
    <a class="layui-btn layui-btn-xs layui-btn-warm" lay-event="unpriority">取消</a>
    {{# } else { }}
    <a class="layui-btn layui-btn-xs" lay-event="priority">优先</a>
    {{# } }}
    <a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="test">测试</a>
    <a class="layui-btn layui-btn-xs layui-btn-warm" lay-event="streak">刷新Streak</a>
    <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="del">删除</a>
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'layer', 'jquery'], function () {
    var table = layui.table,
        form = layui.form,
        layer = layui.layer,
        $ = layui.jquery;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: {
            401: function () {
                layer.msg('登录已过期，请重新登录', { icon: 2, time: 1500 }, function () {
                    window.location.href = '/admin/login?redirect=' + encodeURIComponent(window.location.pathname + window.location.search);
                });
            }
        }
    });

    function escapeHtml(str) {
        if (str == null) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    var cols = [[
        { title: 'ID', field: 'id', align: 'center', width: 70, sort: true },
        { title: '账号名称', field: 'name', minWidth: 160 },
        { title: '状态', field: 'status', align: 'center', width: 100, templet: '#statusTpl' },
        { title: '优先级', field: 'priority', align: 'center', width: 90, templet: '#priorityTpl' },
        { title: 'Streak', field: 'streak_info', align: 'center', width: 130, templet: '#streakTpl' },
        { title: '调用次数', field: 'call_count', align: 'center', width: 100, sort: true },
        { title: '最后使用时间', field: 'last_used_at', align: 'center', width: 170, templet: function (d) { return d.last_used_at || '-'; } },
        { title: '创建时间', field: 'create_time', align: 'center', width: 170 },
        { title: '操作', toolbar: '#actionTpl', align: 'center', width: 380, fixed: 'right' }
    ]];

    table.render({
        elem: '#accountTable',
        url: '/admin/cmspro/freebuffproxy/accounts/list',
        request: { pageName: 'page', limitName: 'per_page' },
        response: { statusCode: 0 },
        page: {
            layout: ['count', 'prev', 'page', 'next', 'limit'],
            groups: 5,
            limit: 15,
            limits: [15, 30, 50, 100]
        },
        cols: cols,
        skin: false,
        parseData: function (res) {
            return {
                code: 0,
                msg: '',
                count: res.pagination ? res.pagination.total : 0,
                data: res.items || []
            };
        }
    });

    form.on('submit(btnSearch)', function (data) {
        table.reload('accountTable', { where: data.field, page: { curr: 1 } });
        return false;
    });

    $('#btnReset').on('click', function () {
        $('#keyword').val('');
        table.reload('accountTable', { where: { keyword: '' }, page: { curr: 1 } });
    });

    $('#btnAdd').on('click', function () {
        layer.open({
            type: 2,
            title: '新增账号',
            area: ['550px', '500px'],
            shade: [0.5, '#000'],
            shadeClose: 0,
            closeBtn: 1,
            content: '/admin/cmspro/freebuffproxy/accounts/create',
            end: function () {
                reloadTable();
            }
        });
    });

    $('#btnTestAll').on('click', function () {
        var loadIdx = layer.load(1, { shade: [0.3, '#000'] });
        $.ajax({
            url: '/admin/cmspro/freebuffproxy/accounts/test-all',
            type: 'POST',
            dataType: 'json',
            success: function (res) {
                layer.close(loadIdx);
                if (res.success) {
                    var rows = res.data || [];
                    var html = '<div style="padding:15px 20px;max-height:400px;overflow-y:auto;">';
                    html += '<div style="margin-bottom:10px;color:#666;font-size:13px;">' + (res.message || '') + '</div>';
                    html += '<table class="layui-table" style="margin:0;">';
                    html += '<thead><tr><th style="width:40px;text-align:center;">#</th><th>账号名称</th><th style="width:80px;text-align:center;">结果</th><th>信息</th></tr></thead><tbody>';
                    for (var i = 0; i < rows.length; i++) {
                        var r = rows[i];
                        var badge = r.success
                            ? '<span class="layui-badge layui-bg-green">成功</span>'
                            : '<span class="layui-badge layui-bg-red">失败</span>';
                        html += '<tr>';
                        html += '<td style="text-align:center;color:#999;">' + (i + 1) + '</td>';
                        html += '<td>' + escapeHtml(r.name || '-') + '</td>';
                        html += '<td style="text-align:center;">' + badge + '</td>';
                        html += '<td style="color:#666;font-size:12px;">' + escapeHtml(r.message || '-') + '</td>';
                        html += '</tr>';
                    }
                    html += '</tbody></table></div>';

                    layer.open({
                        type: 1,
                        title: '测试全部结果',
                        area: ['700px', '500px'],
                        shade: [0.5, '#000'],
                        shadeClose: 0,
                        closeBtn: 1,
                        content: html
                    });
                    table.reload('accountTable');
                } else {
                    layer.msg(res.message || '测试全部失败', { icon: 2, time: 2000 });
                }
            },
            error: function (xhr) {
                layer.close(loadIdx);
                if (xhr.status === 401) return;
                layer.msg('请求失败', { icon: 2, time: 2000 });
            }
        });
    });

    table.on('tool(accountTable)', function (obj) {
        var data = obj.data;
        if (obj.event === 'edit' || obj.event === 'reauth') {
            layer.open({
                type: 2,
                title: (obj.event === 'reauth' ? '重新授权 - ' : '编辑账号 - ') + (data.name || ''),
                area: ['550px', '500px'],
                shade: [0.5, '#000'],
                shadeClose: 0,
                closeBtn: 1,
                content: '/admin/cmspro/freebuffproxy/accounts/' + data.id + '/edit',
                end: function () {
                    reloadTable();
                }
            });
        } else if (obj.event === 'priority' || obj.event === 'unpriority') {
            var isPriority = obj.event === 'priority';
            var actionText = isPriority ? '设为优先使用' : '取消优先使用';
            layer.confirm(
                '确定将账号「' + (data.name || '') + '」' + actionText + '？',
                { icon: 3, title: '确认操作' },
                function (idx) {
                    layer.close(idx);
                    $.ajax({
                        url: '/admin/cmspro/freebuffproxy/accounts/' + data.id + '/priority',
                        type: 'PUT',
                        contentType: 'application/json',
                        data: JSON.stringify({ priority: isPriority ? 1 : 0 }),
                        dataType: 'json',
                        success: function (res) {
                            if (res.code === 0 || res.success) {
                                layer.msg(res.message || (actionText + '成功'), { icon: 1, time: 1500 }, function () {
                                    table.reload('accountTable');
                                });
                            } else {
                                layer.msg(res.message || (actionText + '失败'), { icon: 2 });
                            }
                        },
                        error: function () { layer.msg('请求失败', { icon: 2 }); }
                    });
                }
            );
        } else if (obj.event === 'test') {
            var loadIdx = layer.load(1, { shade: [0.3, '#000'] });
            $.ajax({
                url: '/admin/cmspro/freebuffproxy/accounts/' + data.id + '/test',
                type: 'POST',
                dataType: 'json',
                success: function (res) {
                    layer.close(loadIdx);
                    if (res.success) {
                        layer.msg(res.message || '连通性测试成功', { icon: 1, time: 1500 });
                    } else {
                        layer.msg(res.message || '连通性测试失败', { icon: 2, time: 2000 }, function () {
                            table.reload('accountTable');
                        });
                    }
                },
                error: function (xhr) {
                    layer.close(loadIdx);
                    if (xhr.status === 401) return;
                    layer.msg('请求失败', { icon: 2, time: 3000 });
                }
            });
        } else if (obj.event === 'streak') {
            var loadIdx = layer.load(1, { shade: [0.3, '#000'] });
            $.ajax({
                url: '/admin/cmspro/freebuffproxy/accounts/' + data.id + '/refresh-streak',
                type: 'POST',
                dataType: 'json',
                success: function (res) {
                    layer.close(loadIdx);
                    if (res.success) {
                        layer.msg('streak 已刷新', { icon: 1, time: 1500 }, function () {
                            table.reload('accountTable');
                        });
                    } else {
                        layer.msg(res.message || '刷新失败', { icon: 2, time: 2000 });
                    }
                },
                error: function () {
                    layer.close(loadIdx);
                    layer.msg('请求失败', { icon: 2 });
                }
            });
        } else if (obj.event === 'del') {
            layer.confirm('确定删除账号「' + (data.name || '') + '」？删除后无法恢复。', { icon: 3, title: '确认删除' }, function (idx) {
                layer.close(idx);
                var loadIdx = layer.load(1, { shade: [0.3, '#000'] });
                $.ajax({
                    url: '/admin/cmspro/freebuffproxy/accounts/' + data.id,
                    type: 'DELETE',
                    dataType: 'json',
                    success: function (res) {
                        layer.close(loadIdx);
                        if (res.success) {
                            layer.msg('删除成功', { icon: 1, time: 1000 }, function () {
                                reloadTable();
                            });
                        } else {
                            layer.msg(res.message || '删除失败', { icon: 2 });
                        }
                    },
                    error: function () {
                        layer.close(loadIdx);
                        layer.msg('请求失败', { icon: 2 });
                    }
                });
            });
        }
    });

    function reloadTable() {
        try {
            if (parent && parent.layui && parent.layui.table) {
                parent.layui.table.reload('accountTable');
            } else {
                table.reload('accountTable');
            }
        } catch (e) {
            table.reload('accountTable');
        }
    }
});
</script>
</body>
</html>
