<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>数据统计</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">数据概览</div>
        <div class="layui-card-body">
            <div class="layui-row layui-col-space15" id="overview-stats">
                <div class="layui-col-md3">
                    <div class="layui-bg-blue" style="padding:20px;border-radius:4px;text-align:center;color:#fff;">
                        <div style="font-size:28px;font-weight:bold;" id="stat-teacher">-</div>
                        <div>老师数量</div>
                    </div>
                </div>
                <div class="layui-col-md3">
                    <div class="layui-bg-green" style="padding:20px;border-radius:4px;text-align:center;color:#fff;">
                        <div style="font-size:28px;font-weight:bold;" id="stat-class">-</div>
                        <div>班级数量</div>
                    </div>
                </div>
                <div class="layui-col-md3">
                    <div class="layui-bg-orange" style="padding:20px;border-radius:4px;text-align:center;color:#fff;">
                        <div style="font-size:28px;font-weight:bold;" id="stat-student">-</div>
                        <div>学生数量</div>
                    </div>
                </div>
                <div class="layui-col-md3">
                    <div class="layui-bg-red" style="padding:20px;border-radius:4px;text-align:center;color:#fff;">
                        <div style="font-size:28px;font-weight:bold;" id="stat-pet">-</div>
                        <div>宠物数量</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="layui-card">
        <div class="layui-card-header">宠物统计</div>
        <div class="layui-card-body">
            <table id="pet-stat-table" lay-filter="pet-stat-table"></table>
        </div>
    </div>

    <div class="layui-card">
        <div class="layui-card-header">积分趋势（最近7天）</div>
        <div class="layui-card-body">
            <table id="points-trend-table" lay-filter="points-trend-table"></table>
        </div>
    </div>
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
    layui.use(['table', 'jquery'], function() {
        var table = layui.table;
        var $ = layui.jquery;

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        });

        // 加载概览数据
        $.get('/admin/cmspro/petgarden/api/statistics/overview', function(res) {
            if (res.code === 0 && res.data) {
                $('#stat-teacher').text(res.data.teacher_count);
                $('#stat-class').text(res.data.class_count);
                $('#stat-student').text(res.data.student_count);
                $('#stat-pet').text(res.data.pet_count);
            }
        });

        // 宠物统计表格
        table.render({
            elem: '#pet-stat-table',
            url: '/admin/cmspro/petgarden/api/statistics/pet',
            cols: [[
                { title: '宠物类型', field: 'type_name', align: 'center', minWidth: 140 },
                { title: '数量', field: 'count', align: 'center', width: 120, sort: true }
            ]],
            skin: false,
            parseData: function(res) {
                return {
                    "code": res.code === 0 ? 0 : 1,
                    "msg": res.message || "",
                    "data": res.data && res.data.by_type ? res.data.by_type : []
                };
            }
        });

        // 积分趋势表格
        table.render({
            elem: '#points-trend-table',
            url: '/admin/cmspro/petgarden/api/statistics/points-trend',
            cols: [[
                { title: '日期', field: 'date', align: 'center', width: 140 },
                { title: '获得积分', field: 'earned', align: 'center', width: 120, sort: true },
                { title: '消耗积分', field: 'spent', align: 'center', width: 120, sort: true },
                { title: '记录数', field: 'record_count', align: 'center', width: 120, sort: true }
            ]],
            skin: false,
            parseData: function(res) {
                return {
                    "code": res.code === 0 ? 0 : 1,
                    "msg": res.message || "",
                    "data": res.data || []
                };
            }
        });
    });
</script>
</body>
</html>
