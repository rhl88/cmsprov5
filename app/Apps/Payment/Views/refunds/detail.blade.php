<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>退款详情</title>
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
    </style>
</head>
<body>
<div class="pear-container">
    @if($refund)
    <div class="detail-card">
        <div class="card-title">退款信息</div>
        <div class="layui-row layui-col-space15">
            <div class="layui-col-md6">
                <div class="detail-row"><div class="detail-label">退款单号：</div><div class="detail-value">{{ $refund->refund_no }}</div></div>
                <div class="detail-row"><div class="detail-label">商户退款号：</div><div class="detail-value">{{ $refund->out_refund_no }}</div></div>
                <div class="detail-row"><div class="detail-label">退款金额：</div><div class="detail-value">{{ $refund->refund_amount }}</div></div>
                <div class="detail-row"><div class="detail-label">退款原因：</div><div class="detail-value">{{ $refund->reason ?? '-' }}</div></div>
            </div>
            <div class="layui-col-md6">
                @php
                    $refundStatusMap = [0 => '处理中', 1 => '成功', 2 => '失败'];
                    $refundStatusColorMap = [0 => 'layui-bg-blue', 1 => 'layui-bg-green', 2 => ''];
                @endphp
                <div class="detail-row"><div class="detail-label">状态：</div><div class="detail-value"><span class="layui-badge {{ $refundStatusColorMap[$refund->status] ?? '' }}">{{ $refundStatusMap[$refund->status] ?? '未知' }}</span></div></div>
                <div class="detail-row"><div class="detail-label">创建时间：</div><div class="detail-value">{{ $refund->create_time }}</div></div>
                <div class="detail-row"><div class="detail-label">更新时间：</div><div class="detail-value">{{ $refund->update_time }}</div></div>
            </div>
        </div>
    </div>

    <div class="detail-card">
        <div class="card-title">关联订单信息</div>
        @if($refund->order)
        <div class="layui-row layui-col-space15">
            <div class="layui-col-md6">
                <div class="detail-row"><div class="detail-label">订单号：</div><div class="detail-value">{{ $refund->order->trade_no }}</div></div>
                <div class="detail-row"><div class="detail-label">商户订单号：</div><div class="detail-value">{{ $refund->order->out_trade_no }}</div></div>
                <div class="detail-row"><div class="detail-label">订单金额：</div><div class="detail-value">{{ $refund->order->amount }}</div></div>
            </div>
            <div class="layui-col-md6">
                <div class="detail-row"><div class="detail-label">实际金额：</div><div class="detail-value">{{ $refund->order->real_amount ?? '-' }}</div></div>
                <div class="detail-row"><div class="detail-label">项目：</div><div class="detail-value">{{ $refund->order->project->name ?? '-' }}</div></div>
                <div class="detail-row"><div class="detail-label">渠道：</div><div class="detail-value">{{ $refund->order->channel->name ?? '-' }}</div></div>
            </div>
        </div>
        @else
        <p style="color:#999;text-align:center;padding:10px 0;">未找到关联订单</p>
        @endif
    </div>

    <div class="detail-card">
        <div class="card-title">状态日志</div>
        <table id="log-table" lay-filter="log-table"></table>
    </div>
    @else
    <div class="detail-card">
        <div class="card-title">退款不存在</div>
        <p style="text-align:center;color:#999;padding:30px 0;">未找到该退款信息</p>
    </div>
    @endif
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'jquery', 'layer'], function(){
    var table = layui.table,
        $ = layui.jquery;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    var refundId = {{ $refund->id ?? 0 }};

    if (refundId) {
        table.render({
            elem: '#log-table',
            url: '/admin/payment/api/refunds/' + refundId + '/logs',
            cols: [[
                { title: 'ID', field: 'id', align: 'center', width: 70 },
                { title: '操作', field: 'action', width: 120 },
                { title: '备注', field: 'remark', minWidth: 200 },
                { title: '时间', field: 'create_time', width: 170 }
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
