<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>签到记录</title>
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
                        <input type="text" name="keyword" placeholder="用户名/昵称" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <input type="text" name="sign_date_start" id="sign_date_start" placeholder="签到开始日期" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <input type="text" name="sign_date_end" id="sign_date_end" placeholder="签到结束日期" class="layui-input">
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

    @verbatim
    <script type="text/html" id="treasure-tpl">
        {{# if(d.treasure_triggered == 1){ }}
        <span class="layui-badge layui-bg-green">是</span> <span>+{{ d.treasure_points }}</span>
        {{# } else { }}
        <span class="layui-badge layui-bg-gray">否</span>
        {{# } }}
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

    laydate.render({ elem: '#sign_date_start' });
    laydate.render({ elem: '#sign_date_end' });

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    var cols = [[
        { title: 'ID', field: 'id', align: 'center', width: 80, sort: true },
        { title: '用户名', field: 'username', align: 'center', minWidth: 120 },
        { title: '昵称', field: 'nickname', align: 'center', minWidth: 120 },
        { title: '签到日期', field: 'sign_date', align: 'center', width: 120 },
        { title: '连续天数', field: 'continuous_days', align: 'center', width: 100 },
        { title: '签到积分', field: 'reward_points', align: 'center', width: 100 },
        { title: '宝箱', field: 'treasure_triggered', align: 'center', width: 120, templet: '#treasure-tpl' },
        { title: 'IP', field: 'ip', align: 'center', width: 140 },
        { title: '签到时间', field: 'create_time', align: 'center', width: 170 }
    ]];

    table.render({
        elem: '#record-table',
        url: '/admin/cmspro/signin/api/records',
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

    form.on('submit(record-query)', function(data) {
        table.reload('record-table', { where: data.field, page: { curr: 1 } });
        return false;
    });

    table.on('toolbar(record-table)', function(obj) {
        if (obj.event === 'refresh') {
            table.reload('record-table');
        }
    });
});
</script>
</body>
</html>
