<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>订单详情</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .detail-card { background: #fff; border-radius: 4px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); padding: 20px; margin-bottom: 15px; }
        .detail-card .card-title { font-size: 16px; font-weight: 600; color: #333; border-bottom: 1px solid #eee; padding-bottom: 10px; margin-bottom: 15px; }
        .detail-row { display: flex; line-height: 2; }
        .detail-row .detail-label { width: 120px; color: #999; text-align: right; padding-right: 15px; flex-shrink: 0; }
        .detail-row .detail-value { color: #333; flex: 1; word-break: break-all; }
        .timeline { position: relative; padding-left: 30px; }
        .timeline .timeline-item { position: relative; padding-bottom: 20px; border-left: 2px solid #e6e6e6; padding-left: 20px; }
        .timeline .timeline-item:last-child { border-left-color: transparent; padding-bottom: 0; }
        .timeline .timeline-item::before { content: ''; position: absolute; left: -7px; top: 5px; width: 12px; height: 12px; border-radius: 50%; background: #1e9fff; }
        .timeline .timeline-item .timeline-time { font-size: 12px; color: #999; }
        .timeline .timeline-item .timeline-content { font-size: 14px; color: #333; margin-top: 4px; }
    </style>
</head>
<body>
    @if($order)
    <div class="detail-card">
        <div class="card-title">订单基本信息</div>
        <div class="layui-row layui-col-space15">
            <div class="layui-col-md6">
                <div class="detail-row"><div class="detail-label">订单号：</div><div class="detail-value">{{ $order->trade_no }}</div></div>
                <div class="detail-row"><div class="detail-label">商户订单号：</div><div class="detail-value">{{ $order->out_trade_no }}</div></div>
                <div class="detail-row"><div class="detail-label">项目：</div><div class="detail-value">{{ $order->project->name ?? '-' }}</div></div>
                <div class="detail-row"><div class="detail-label">渠道：</div><div class="detail-value">{{ $order->channel->name ?? '-' }}</div></div>
            </div>
            <div class="layui-col-md6">
                <div class="detail-row"><div class="detail-label">订单金额：</div><div class="detail-value">{{ $order->amount }}</div></div>
                <div class="detail-row"><div class="detail-label">实际金额：</div><div class="detail-value">{{ $order->real_amount ?? '-' }}</div></div>
                <div class="detail-row"><div class="detail-label">状态：</div><div class="detail-value">
                    @php
                        $statusMap = [0 => '待支付', 1 => '已支付', 2 => '已关闭', 3 => '已退款', 4 => '部分退款'];
                        $statusColorMap = [0 => 'layui-bg-blue', 1 => 'layui-bg-green', 2 => 'layui-bg-gray', 3 => 'layui-bg-orange', 4 => ''];
                    @endphp
                    <span class="layui-badge {{ $statusColorMap[$order->status] ?? '' }}">{{ $statusMap[$order->status] ?? '未知' }}</span>
                </div></div>
                <div class="detail-row"><div class="detail-label">创建时间：</div><div class="detail-value">{{ $order->create_time }}</div></div>
            </div>
        </div>
    </div>

    <div class="detail-card">
        <div class="card-title">状态变更时间线</div>
        <div class="timeline">
            @foreach($order->logs as $log)
            <div class="timeline-item">
                <div class="timeline-time">{{ $log->create_time }}</div>
                <div class="timeline-content">{{ $log->remark ?? $log->action }}</div>
            </div>
            @endforeach
        </div>
    </div>

    <div class="detail-card">
        <div class="card-title">退款记录</div>
        <table id="refund-table" lay-filter="refund-table"></table>
    </div>

    <div class="detail-card">
        <div class="card-title">通知记录</div>
        <table id="notify-table" lay-filter="notify-table"></table>
    </div>
    @else
    <div class="detail-card">
        <div class="card-title">订单不存在</div>
        <p style="text-align:center;color:#999;padding:30px 0;">未找到该订单信息</p>
    </div>
    @endif

<script type="text/html" id="refund-status-tpl">
@verbatim
{{# if(d.status == 0){ }}
    <span class="layui-badge layui-bg-blue">处理中</span>
{{# } else if(d.status == 1){ }}
    <span class="layui-badge layui-bg-green">成功</span>
{{# } else if(d.status == 2){ }}
    <span class="layui-badge">失败</span>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="notify-status-tpl">
@verbatim
{{# if(d.status == 0){ }}
    <span class="layui-badge layui-bg-blue">待发送</span>
{{# } else if(d.status == 1){ }}
    <span class="layui-badge layui-bg-green">成功</span>
{{# } else if(d.status == 2){ }}
    <span class="layui-badge">失败</span>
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

    var orderId = {{ $order->id ?? 0 }};

    if (orderId) {
        table.render({
            elem: '#refund-table',
            url: '/admin/payment/api/refunds?order_id=' + orderId,
            cols: [[
                { title: 'ID', field: 'id', align: 'center', width: 70 },
                { title: '退款单号', field: 'refund_no', width: 200 },
                { title: '退款金额', field: 'refund_amount', align: 'center', width: 110 },
                { title: '状态', field: 'status', align: 'center', width: 100, templet: '#refund-status-tpl' },
                { title: '创建时间', field: 'create_time', width: 170 }
            ]],
            skin: false,
            page: { layout: ['count'], limit: 10 },
            parseData: function(res) {
                return {
                    code: res.code === 0 ? 0 : 1,
                    msg: res.message || '',
                    count: res.data && res.data.pagination ? res.data.pagination.total : 0,
                    data: res.data ? res.data.items : []
                };
            }
        });

        table.render({
            elem: '#notify-table',
            url: '/admin/payment/api/notify/records?order_id=' + orderId,
            cols: [[
                { title: 'ID', field: 'id', align: 'center', width: 70 },
                { title: '类型', field: 'type', width: 100 },
                { title: 'URL', field: 'url', minWidth: 200 },
                { title: '状态', field: 'status', align: 'center', width: 100, templet: '#notify-status-tpl' },
                { title: '重试次数', field: 'retry_count', align: 'center', width: 90 },
                { title: '创建时间', field: 'create_time', width: 170 }
            ]],
            skin: false,
            page: { layout: ['count'], limit: 10 },
            parseData: function(res) {
                return {
                    code: res.code === 0 ? 0 : 1,
                    msg: res.message || '',
                    count: res.data && res.data.pagination ? res.data.pagination.total : 0,
                    data: res.data ? res.data.items : []
                };
            }
        });
    }
});
</script>
</body>
</html>
