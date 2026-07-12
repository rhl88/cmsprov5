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
        <div class="layui-card-header">签到记录</div>
        <div class="layui-card-body">
            <form class="layui-form" lay-filter="recordFilter">
                <div class="layui-inline">
                    <input type="text" id="monthPicker" class="layui-input" placeholder="选择月份" readonly style="width:180px;">
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-sm" lay-submit lay-filter="btnSearch"><i class="fa fa-search"></i> 查询</button>
                </div>
            </form>
            <table id="recordTable" lay-filter="recordTable"></table>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'laydate', 'jquery', 'layer'], function(){
    var table = layui.table;
    var form = layui.form;
    var laydate = layui.laydate;
    var $ = layui.jquery;
    var layer = layui.layer;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    var currentMonth = new Date().getFullYear() + '-' + padZero(new Date().getMonth() + 1);

    // 月份选择器
    laydate.render({
        elem: '#monthPicker',
        type: 'month',
        value: currentMonth,
        done: function(value) {
            currentMonth = value;
            reloadTable();
        }
    });

    // 渲染表格
    table.render({
        elem: '#recordTable',
        url: '/api/user/cmspro/signin/monthly',
        where: { month: currentMonth },
        page: false,
        cols: [[
            {field: 'sign_date', title: '签到日期', width: 130, align: 'center'},
            {field: 'continuous_days', title: '连续天数', width: 100, align: 'center'},
            {field: 'reward_points', title: '签到积分', width: 100, align: 'center'},
            {field: 'treasure_points', title: '宝箱积分', width: 100, align: 'center', templet: function(d){
                if (d.treasure_triggered == 1 && d.treasure_points > 0) {
                    return '<span style="color:#ffb800;font-weight:bold;">+' + d.treasure_points + '</span>';
                }
                return '-';
            }},
            {field: 'create_time', title: '签到时间', minWidth: 170, align: 'center'}
        ]],
        parseData: function(res) {
            if (res.code === 0) {
                var list = Array.isArray(res.data) ? res.data : [];
                return {
                    code: 0,
                    msg: '',
                    count: list.length,
                    data: list
                };
            }
            return { code: 1, msg: res.message || '获取数据失败', count: 0, data: [] };
        },
        text: { none: '暂无签到记录' }
    });

    // 搜索
    form.on('submit(btnSearch)', function(data) {
        reloadTable();
        return false;
    });

    function reloadTable() {
        table.reload('recordTable', {
            where: { month: currentMonth },
            page: { curr: 1 }
        });
    }

    function padZero(n) {
        return n < 10 ? '0' + n : '' + n;
    }
});
</script>
</body>
</html>
