<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>退款列表</title>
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
            <form class="layui-form" lay-filter="refundFilter">
                <div class="layui-form-item layui-inline-group">
                    <div class="layui-inline">
                        <label class="layui-form-label">退款号</label>
                        <div class="layui-input-inline" style="width:200px;">
                            <input type="text" name="out_refund_no" placeholder="商户退款号" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">状态</label>
                        <div class="layui-input-inline" style="width:130px;">
                            <select name="status">
                                <option value="">全部状态</option>
                                <option value="0">退款中</option>
                                <option value="1">退款成功</option>
                                <option value="2">退款失败</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="layui-form-item layui-inline-group">
                    <div class="layui-inline">
                        <button class="layui-btn layui-btn-sm" lay-submit lay-filter="btnSearch"><i class="fa fa-search"></i> 查询</button>
                        <button type="reset" class="layui-btn layui-btn-sm layui-btn-primary"><i class="fa fa-refresh"></i> 重置</button>
                    </div>
                </div>
            </form>
            <table id="refund-table" lay-filter="refund-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="refund-status-tpl">
@verbatim
{{# if(d.status == 0){ }}
    <span class="layui-badge layui-bg-blue">退款中</span>
{{# } else if(d.status == 1){ }}
    <span class="layui-badge layui-bg-green">退款成功</span>
{{# } else if(d.status == 2){ }}
    <span class="layui-badge layui-bg-red">退款失败</span>
{{# } }}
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

    var cols = [[
        { type: 'checkbox', fixed: 'left' },
        { title: 'ID', field: 'id', align: 'center', width: 70, sort: true },
        { title: '商户退款号', field: 'out_refund_no', width: 200 },
        { title: '关联订单号', field: 'out_trade_no', width: 200 },
        { title: '退款金额', field: 'refund_amount', align: 'center', width: 110 },
        { title: '原订单金额', field: 'total_amount', align: 'center', width: 110 },
        { title: '原因', field: 'reason', minWidth: 150 },
        { title: '状态', field: 'status', align: 'center', width: 110, templet: '#refund-status-tpl' },
        { title: '创建时间', field: 'create_time', width: 170, sort: true }
    ]];

    table.render({
        elem: '#refund-table',
        url: '/admin/payclient/api/refunds',
        page: true,
        limit: 15,
        cols: cols,
        defaultToolbar: [{ title:'刷新', layEvent:'refresh', icon:'layui-icon-refresh' }, 'filter', 'print', 'exports'],
        parseData: function(res) {
            return {
                code: res.code === 0 ? 0 : 1,
                msg: res.message || '',
                count: res.data && res.data.pagination ? res.data.pagination.total : 0,
                data: res.data ? res.data.items : []
            };
        }
    });

    form.on('submit(btnSearch)', function(data) {
        table.reload('refund-table', { where: data.field, page: {curr:1} });
        return false;
    });

    table.on('toolbar(refund-table)', function(obj) {
        if (obj.event === 'refresh') {
            table.reload('refund-table');
        }
    });
});
</script>
</body>
</html>
