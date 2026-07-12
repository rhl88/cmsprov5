<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>统计分析</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<style>
    .stat-card { background: #fff; border-radius: 4px; padding: 20px; text-align: center; margin-bottom: 15px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); }
    .stat-card .stat-num { font-size: 32px; font-weight: 700; color: #1e9fff; }
    .stat-card .stat-label { font-size: 14px; color: #666; margin-top: 5px; }
    .stat-card.green .stat-num { color: #16b777; }
    .stat-card.orange .stat-num { color: #ffb800; }
    .stat-card.red .stat-num { color: #ff5722; }
    .chart-container { background: #fff; border-radius: 4px; padding: 15px; margin-bottom: 15px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); }
    .chart-container h3 { margin-bottom: 10px; padding-bottom: 8px; border-bottom: 1px solid #f0f0f0; }
</style>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-body">
            <form class="layui-form" action="">
                <div class="layui-row layui-col-space10">
                    <div class="layui-col-md3">
                        <input type="text" name="start_date" id="start_date" placeholder="开始日期" class="layui-input" autocomplete="off">
                    </div>
                    <div class="layui-col-md3">
                        <input type="text" name="end_date" id="end_date" placeholder="结束日期" class="layui-input" autocomplete="off">
                    </div>
                    <div class="layui-col-md2">
                        <button class="layui-btn layui-btn-sm" lay-submit lay-filter="search"><i class="layui-icon layui-icon-search"></i> 查询</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="layui-row layui-col-space15">
        <div class="layui-col-md3">
            <div class="stat-card">
                <div class="stat-num" id="stat-total">0</div>
                <div class="stat-label">预约总量</div>
            </div>
        </div>
        <div class="layui-col-md3">
            <div class="stat-card green">
                <div class="stat-num" id="stat-completed">0</div>
                <div class="stat-label">已完成</div>
            </div>
        </div>
        <div class="layui-col-md3">
            <div class="stat-card orange">
                <div class="stat-num" id="stat-pending">0</div>
                <div class="stat-label">待确认</div>
            </div>
        </div>
        <div class="layui-col-md3">
            <div class="stat-card red">
                <div class="stat-num" id="stat-cancelled">0</div>
                <div class="stat-label">已取消</div>
            </div>
        </div>
    </div>

    <div class="layui-row layui-col-space15">
        <div class="layui-col-md6">
            <div class="chart-container">
                <h3>机构预约排行（Top10）</h3>
                <table id="institution-ranking-table" lay-filter="institution-ranking-table"></table>
            </div>
        </div>
        <div class="layui-col-md6">
            <div class="chart-container">
                <h3>医生预约排行（Top10）</h3>
                <table id="doctor-ranking-table" lay-filter="doctor-ranking-table"></table>
            </div>
        </div>
    </div>

    <div class="chart-container">
        <h3>每日预约趋势</h3>
        <table id="daily-trend-table" lay-filter="daily-trend-table"></table>
    </div>
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
    layui.use(['table', 'form', 'jquery', 'laydate'], function() {
        var table = layui.table;
        var form = layui.form;
        var $ = layui.jquery;
        var laydate = layui.laydate;

        $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

        laydate.render({ elem: '#start_date', type: 'date' });
        laydate.render({ elem: '#end_date', type: 'date' });

        function loadData(params) {
            $.ajax({
                url: '/admin/cmspro/appointment/api/statistics/overview',
                type: 'GET', dataType: 'json', data: params,
                success: function(res) {
                    if (res.code === 0 && res.data) {
                        var d = res.data;
                        $('#stat-total').text(d.total || 0);
                        var dist = d.status_distribution || {};
                        $('#stat-completed').text(dist[4] || 0);
                        $('#stat-pending').text(dist[0] || 0);
                        $('#stat-cancelled').text(dist[7] || 0);

                        // 机构排行
                        table.render({
                            elem: '#institution-ranking-table',
                            data: d.institution_ranking || [],
                            cols: [[
                                { title: '排名', type: 'numbers', align: 'center', width: 70 },
                                { title: '机构名称', field: 'institution_name', align: 'center' },
                                { title: '预约数', field: 'total', align: 'center', width: 90, sort: true }
                            ]],
                            skin: false, size: 'sm'
                        });

                        // 医生排行
                        table.render({
                            elem: '#doctor-ranking-table',
                            data: d.doctor_ranking || [],
                            cols: [[
                                { title: '排名', type: 'numbers', align: 'center', width: 70 },
                                { title: '医生姓名', field: 'doctor_name', align: 'center' },
                                { title: '预约数', field: 'total', align: 'center', width: 90, sort: true }
                            ]],
                            skin: false, size: 'sm'
                        });

                        // 每日趋势
                        table.render({
                            elem: '#daily-trend-table',
                            data: d.daily_trend || [],
                            cols: [[
                                { title: '日期', field: 'date', align: 'center'},
                                { title: '预约数', field: 'total', align: 'center', sort: true }
                            ]],
                            skin: false, size: 'sm', page: { limit: 30 }
                        });
                    }
                }
            });
        }

        loadData({});

        form.on('submit(search)', function(data) {
            loadData(data.field);
            return false;
        });
    });
</script>
</body>
</html>
