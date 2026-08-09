<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Freebuff 槽位管理</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .pear-container { padding: 15px; }
        .page-title { font-size: 18px; font-weight: 600; margin-bottom: 15px; color: #333; }
        .page-title i { margin-right: 8px; color: #1e9fff; }
        .slot-tip { background: #fff8e6; border: 1px solid #ffe58f; border-radius: 4px; padding: 8px 12px; margin-bottom: 10px; font-size: 12px; color: #ad6800; line-height: 1.6; }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="page-title"><i class="fa fa-tasks"></i> 槽位管理</div>
    <div class="slot-tip">
        <i class="fa fa-info-circle"></i>
        Freebuff limited 档位同一账号同时仅 1 个会话槽。本页展示各账号槽位状态，可手动释放。
        槽位存活满配置的轮换间隔（默认 1 小时）会自动轮换新槽。
    </div>
    <div class="layui-card">
        <div class="layui-card-body">
            <table id="slotTable" lay-filter="slotTable"></table>
        </div>
    </div>
</div>

{{-- 槽位状态列模板 --}}
<script type="text/html" id="slotStatusTpl">
@verbatim
    {{# if(d.slot_valid){ }}
    <span class="layui-badge layui-bg-green">有效</span>
    {{# } else if(d.slot_expired){ }}
    <span class="layui-badge layui-bg-orange">已过期</span>
    {{# } else { }}
    <span class="layui-badge layui-bg-gray">无槽位</span>
    {{# } }}
@endverbatim
</script>

{{-- 操作列模板 --}}
<script type="text/html" id="actionTpl">
@verbatim
    {{# if(d.slot_instance_id){ }}
    <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="release">释放槽位</a>
    {{# } }}
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'layer', 'jquery'], function () {
    var table = layui.table, layer = layui.layer, $ = layui.jquery;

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

    var cols = [[
        { title: 'ID', field: 'id', align: 'center', width: 70 },
        { title: '账号名称', field: 'name', minWidth: 160 },
        { title: '槽位状态', field: 'slot_valid', align: 'center', width: 100, templet: '#slotStatusTpl' },
        { title: '实例ID', field: 'slot_instance_id', minWidth: 200, templet: function (d) { return d.slot_instance_id || '-'; } },
        { title: '创建时间', field: 'slot_created_at', align: 'center', width: 170, templet: function (d) { return d.slot_created_at || '-'; } },
        { title: '到期时间', field: 'slot_expires_at', align: 'center', width: 170, templet: function (d) { return d.slot_expires_at || '-'; } },
        { title: '操作', toolbar: '#actionTpl', align: 'center', width: 120, fixed: 'right' }
    ]];

    table.render({
        elem: '#slotTable',
        url: '/admin/cmspro/freebuffproxy/slots/list',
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

    table.on('tool(slotTable)', function (obj) {
        var data = obj.data;
        if (obj.event === 'release') {
            layer.confirm('确定释放账号「' + (data.name || '') + '」的槽位？', { icon: 3, title: '确认释放' }, function (idx) {
                layer.close(idx);
                var loadIdx = layer.load(1, { shade: [0.3, '#000'] });
                $.ajax({
                    url: '/admin/cmspro/freebuffproxy/slots/' + data.id + '/release',
                    type: 'POST',
                    dataType: 'json',
                    success: function (res) {
                        layer.close(loadIdx);
                        if (res.code === 0 || res.success) {
                            layer.msg(res.message || '槽位已释放', { icon: 1, time: 1500 }, function () {
                                table.reload('slotTable');
                            });
                        } else {
                            layer.msg(res.message || '释放失败', { icon: 2 });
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
});
</script>
</body>
</html>
