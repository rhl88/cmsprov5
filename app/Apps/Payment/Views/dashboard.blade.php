<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>支付仪表盘</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .stat-card { padding: 20px; border-radius: 4px; background: #fff; box-shadow: 0 1px 4px rgba(0,0,0,0.08); }
        .stat-card .stat-icon { width: 50px; height: 50px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 22px; color: #fff; float: left; }
        .stat-card .stat-icon.blue { background: #1e9fff; }
        .stat-card .stat-icon.green { background: #16b777; }
        .stat-card .stat-icon.orange { background: #ffb800; }
        .stat-card .stat-icon.red { background: #ff5722; }
        .stat-card .stat-info { margin-left: 65px; }
        .stat-card .stat-value { font-size: 24px; font-weight: 600; color: #333; line-height: 1.2; }
        .stat-card .stat-label { font-size: 13px; color: #999; margin-top: 4px; }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="layui-row layui-col-space15">
        <div class="layui-col-md3">
            <div class="stat-card">
                <div class="stat-icon blue"><i class="fa fa-rmb"></i></div>
                <div class="stat-info">
                    <div class="stat-value" id="todayAmount">0.00</div>
                    <div class="stat-label">今日交易额</div>
                </div>
            </div>
        </div>
        <div class="layui-col-md3">
            <div class="stat-card">
                <div class="stat-icon green"><i class="fa fa-file-text-o"></i></div>
                <div class="stat-info">
                    <div class="stat-value" id="todayOrderCount">0</div>
                    <div class="stat-label">今日订单数</div>
                </div>
            </div>
        </div>
        <div class="layui-col-md3">
            <div class="stat-card">
                <div class="stat-icon orange"><i class="fa fa-percent"></i></div>
                <div class="stat-info">
                    <div class="stat-value" id="successRate">0%</div>
                    <div class="stat-label">今日成功率</div>
                </div>
            </div>
        </div>
        <div class="layui-col-md3">
            <div class="stat-card">
                <div class="stat-icon red"><i class="fa fa-undo"></i></div>
                <div class="stat-info">
                    <div class="stat-value" id="pendingRefundCount">0</div>
                    <div class="stat-label">待处理退款</div>
                </div>
            </div>
        </div>
    </div>

    <div class="layui-card" style="margin-top:15px;">
        <div class="layui-card-header">最近订单</div>
        <div class="layui-card-body">
            <table id="order-table" lay-filter="order-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="order-status-tpl">
@verbatim
{{# if(d.status == 0){ }}
    <span class="layui-badge layui-bg-blue">待支付</span>
{{# } else if(d.status == 1){ }}
    <span class="layui-badge layui-bg-green">已支付</span>
{{# } else if(d.status == 2){ }}
    <span class="layui-badge layui-bg-gray">已关闭</span>
{{# } else if(d.status == 3){ }}
    <span class="layui-badge layui-bg-orange">已退款</span>
{{# } else if(d.status == 4){ }}
    <span class="layui-badge" style="background:#f0ad4e;">部分退款</span>
{{# } }}
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'jquery', 'layer'], function(){
    var table = layui.table,
        $ = layui.jquery,
        layer = layui.layer;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    $.get('/admin/payment/api/dashboard/stats', function(res) {
        if (res.code === 0) {
            var d = res.data;
            $('#todayAmount').text(parseFloat(d.today_amount || 0).toFixed(2));
            $('#todayOrderCount').text(d.today_order_count || 0);
            $('#successRate').text((d.success_rate || 0) + '%');
            $('#pendingRefundCount').text(d.pending_refund_count || 0);
        }
    });

    table.render({
        elem: '#order-table',
        url: '/admin/payment/api/orders',
        page: { layout: ['count','prev','page','next','limit'], groups: 5, limit: 10, limits: [10,15,30] },
        cols: [[
            { title: 'ID', field: 'id', align: 'center', width: 70, sort: true },
            { title: '订单号', field: 'order_no', minWidth: 200 },
            { title: '项目', field: 'project_name', width: 120 },
            { title: '金额', field: 'amount', align: 'center', width: 110 },
            { title: '状态', field: 'status', align: 'center', width: 100, templet: '#order-status-tpl' }
        ]],
        skin: 'line',
        even: true,
        autoFixed: false,
        defaultToolbar: [{ title:'刷新', layEvent:'refresh', icon:'layui-icon-refresh' }],
        parseData: function(res) {
            return {
                code: res.code === 0 ? 0 : 1,
                msg: res.message || '',
                count: res.data && res.data.pagination ? res.data.pagination.total : 0,
                data: res.data ? res.data.items : []
            };
        }
    });

    table.on('toolbar(order-table)', function(obj) {
        if (obj.event === 'refresh') {
            table.reload('order-table');
        }
    });
});
</script>
</body>
</html>
