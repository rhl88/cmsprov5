<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>对账详情</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .detail-card { background: #fff; border-radius: 4px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); padding: 20px; margin-bottom: 15px; }
        .detail-card .card-title { font-size: 16px; font-weight: 600; color: #333; border-bottom: 1px solid #eee; padding-bottom: 10px; margin-bottom: 15px; }
        .detail-row { display: flex; line-height: 2; }
        .detail-row .detail-label { width: 100px; color: #999; text-align: right; padding-right: 15px; flex-shrink: 0; }
        .detail-row .detail-value { color: #333; flex: 1; word-break: break-all; }
        .summary-card { text-align: center; padding: 15px; border-radius: 4px; background: #f8f8f8; }
        .summary-card .summary-value { font-size: 22px; font-weight: 600; }
        .summary-card .summary-label { font-size: 13px; color: #999; margin-top: 5px; }
    </style>
</head>
<body>
<div class="pear-container">
    @if($reconciliation)
    <div class="detail-card">
        <div class="card-title">批次信息</div>
        <div class="layui-row layui-col-space15">
            <div class="layui-col-md6">
                <div class="detail-row"><div class="detail-label">批次号：</div><div class="detail-value">{{ $reconciliation->batch_no }}</div></div>
                <div class="detail-row"><div class="detail-label">项目：</div><div class="detail-value">{{ $reconciliation->project->name ?? '-' }}</div></div>
                <div class="detail-row"><div class="detail-label">渠道：</div><div class="detail-value">{{ $reconciliation->channel->name ?? '-' }}</div></div>
            </div>
            <div class="layui-col-md6">
                <div class="detail-row"><div class="detail-label">对账日期：</div><div class="detail-value">{{ $reconciliation->recon_date }}</div></div>
                @php
                    $reconStatusMap = [0 => '处理中', 1 => '完成', 2 => '有差异'];
                    $reconStatusColorMap = [0 => 'layui-bg-blue', 1 => 'layui-bg-green', 2 => 'layui-bg-orange'];
                @endphp
                <div class="detail-row"><div class="detail-label">状态：</div><div class="detail-value"><span class="layui-badge {{ $reconStatusColorMap[$reconciliation->status] ?? '' }}">{{ $reconStatusMap[$reconciliation->status] ?? '未知' }}</span></div></div>
                <div class="detail-row"><div class="detail-label">创建时间：</div><div class="detail-value">{{ $reconciliation->create_time }}</div></div>
            </div>
        </div>
    </div>

    <div class="detail-card">
        <div class="card-title">统计摘要</div>
        <div class="layui-row layui-col-space15">
            <div class="layui-col-md3">
                <div class="summary-card">
                    <div class="summary-value">{{ $reconciliation->total_count ?? 0 }}</div>
                    <div class="summary-label">总笔数</div>
                </div>
            </div>
            <div class="layui-col-md3">
                <div class="summary-card">
                    <div class="summary-value" style="color:#16b777;">{{ $reconciliation->match_count ?? 0 }}</div>
                    <div class="summary-label">匹配</div>
                </div>
            </div>
            <div class="layui-col-md3">
                <div class="summary-card">
                    <div class="summary-value" style="color:#ff5722;">{{ $reconciliation->diff_count ?? 0 }}</div>
                    <div class="summary-label">差异</div>
                </div>
            </div>
            <div class="layui-col-md3">
                <div class="summary-card">
                    <div class="summary-value">{{ $reconciliation->total_amount ?? '0.00' }}</div>
                    <div class="summary-label">总金额</div>
                </div>
            </div>
        </div>
    </div>

    <div class="detail-card">
        <div class="card-title">明细列表</div>
        <form class="layui-form" lay-filter="detailFilter">
            <div class="layui-form-item layui-inline-group">
                <div class="layui-inline">
                    <label class="layui-form-label">筛选</label>
                    <div class="layui-input-inline" style="width:140px;">
                        <select name="match_status" lay-filter="matchFilter">
                            <option value="">全部</option>
                            <option value="match">匹配</option>
                            <option value="diff">差异</option>
                        </select>
                    </div>
                </div>
            </div>
        </form>
        <table id="detail-table" lay-filter="detail-table"></table>
    </div>

    <div class="detail-card">
        <div class="card-title">差异记录</div>
        <table id="diff-table" lay-filter="diff-table"></table>
    </div>
    @else
    <div class="detail-card">
        <div class="card-title">对账不存在</div>
        <p style="text-align:center;color:#999;padding:30px 0;">未找到该对账批次信息</p>
    </div>
    @endif
</div>

<script type="text/html" id="diff-bar">
@verbatim
    <a class="layui-btn layui-btn-xs layui-btn-warm" lay-event="handle">处理</a>
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery', 'layer'], function(){
    var table = layui.table,
        form = layui.form,
        $ = layui.jquery,
        layer = layui.layer;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    var reconId = {{ $reconciliation->id ?? 0 }};

    if (reconId) {
        table.render({
            elem: '#detail-table',
            url: '/admin/payment/api/reconciliation/' + reconId + '/details',
            cols: [[
                { title: 'ID', field: 'id', align: 'center', width: 70 },
                { title: '订单号', field: 'trade_no', width: 200 },
                { title: '系统金额', field: 'system_amount', align: 'center', width: 110 },
                { title: '渠道金额', field: 'channel_amount', align: 'center', width: 110 },
                { title: '匹配状态', field: 'match_status', align: 'center', width: 100 },
                { title: '备注', field: 'remark', minWidth: 150 }
            ]],
            skin: false,
            page: { layout: ['count','prev','page','next','limit'], groups: 5, limit: 15 },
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
            elem: '#diff-table',
            url: '/admin/payment/api/reconciliation/' + reconId + '/diffs',
            cols: [[
                { title: 'ID', field: 'id', align: 'center', width: 70 },
                { title: '订单号', field: 'trade_no', width: 200 },
                { title: '差异类型', field: 'diff_type', align: 'center', width: 100 },
                { title: '系统金额', field: 'system_amount', align: 'center', width: 110 },
                { title: '渠道金额', field: 'channel_amount', align: 'center', width: 110 },
                { title: '差异金额', field: 'diff_amount', align: 'center', width: 110 },
                { title: '处理结果', field: 'handle_result', width: 120 },
                { title: '操作', toolbar: '#diff-bar', align: 'center', width: 100, fixed: 'right' }
            ]],
            skin: false,
            page: { layout: ['count','prev','page','next','limit'], groups: 5, limit: 15 },
            parseData: function(res) {
                return {
                    code: res.code === 0 ? 0 : 1,
                    msg: res.message || '',
                    count: res.data && res.data.pagination ? res.data.pagination.total : 0,
                    data: res.data ? res.data.items : []
                };
            }
        });

        form.on('select(matchFilter)', function(data) {
            table.reload('detail-table', { where: { match_status: data.value }, page: {curr:1} });
        });

        table.on('tool(diff-table)', function(obj) {
            if (obj.event === 'handle') {
                layer.open({
                    type: 1, title: '处理差异', area: ['400px', '280px'],
                    content: '<div style="padding:20px;">'
                        + '<div style="margin-bottom:15px;"><strong>订单号：</strong>' + obj.data.trade_no + '</div>'
                        + '<div class="layui-form-item"><label class="layui-form-label">处理结果</label><div class="layui-input-block"><select id="handleResult"><option value="system_correct">以系统为准</option><option value="channel_correct">以渠道为准</option><option value="manual_adjust">手动调整</option><option value="ignore">忽略</option></select></div></div>'
                        + '<div style="text-align:center;margin-top:15px;"><button class="layui-btn" id="btnHandleDiff">确认</button></div>'
                        + '</div>',
                    success: function(layero) {
                        form.render('select');
                        layero.find('#btnHandleDiff').on('click', function() {
                            var handleResult = layero.find('#handleResult').val();
                            $.ajax({
                                url: '/admin/payment/api/reconciliation/' + reconId + '/reconcile',
                                type: 'POST', contentType: 'application/json',
                                data: JSON.stringify({ diff_id: obj.data.id, handle_result: handleResult }),
                                success: function(res) {
                                    if (res.code === 0) {
                                        layer.msg('处理成功', {icon:1}, function() { layer.closeAll(); table.reload('diff-table'); });
                                    } else { layer.msg(res.message || '处理失败', {icon:2}); }
                                },
                                error: function() { layer.msg('请求失败', {icon:2}); }
                            });
                        });
                    }
                });
            }
        });
    }
});
</script>
</body>
</html>
