<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>通知日志</title>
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
            <form class="layui-form" lay-filter="notifyFilter">
                <div class="layui-form-item layui-inline-group">
                    <div class="layui-inline">
                        <label class="layui-form-label">类型</label>
                        <div class="layui-input-inline" style="width:140px;">
                            <select name="type">
                                <option value="">全部类型</option>
                                <option value="payment">支付通知</option>
                                <option value="refund">退款通知</option>
                                <option value="order_closed">订单关闭</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">状态</label>
                        <div class="layui-input-inline" style="width:130px;">
                            <select name="status">
                                <option value="">全部状态</option>
                                <option value="0">未处理</option>
                                <option value="1">已处理</option>
                                <option value="2">处理失败</option>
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
            <table id="notify-table" lay-filter="notify-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="notify-status-tpl">
@verbatim
{{# if(d.status == 0){ }}
    <span class="layui-badge layui-bg-blue">未处理</span>
{{# } else if(d.status == 1){ }}
    <span class="layui-badge layui-bg-green">已处理</span>
{{# } else if(d.status == 2){ }}
    <span class="layui-badge layui-bg-red">处理失败</span>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="notify-type-tpl">
@verbatim
{{# if(d.type === 'payment'){ }}
    <span class="layui-badge layui-bg-green">支付通知</span>
{{# } else if(d.type === 'refund'){ }}
    <span class="layui-badge layui-bg-orange">退款通知</span>
{{# } else if(d.type === 'order_closed'){ }}
    <span class="layui-badge layui-bg-gray">订单关闭</span>
{{# } else { }}
    <span class="layui-badge">{{ d.type }}</span>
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
        { title: '类型', field: 'type', align: 'center', width: 120, templet: '#notify-type-tpl' },
        { title: '服务端订单号', field: 'order_no', width: 200 },
        { title: '商户订单号', field: 'out_trade_no', width: 200 },
        { title: '处理状态', field: 'status', align: 'center', width: 110, templet: '#notify-status-tpl' },
        { title: '创建时间', field: 'create_time', width: 170, sort: true }
    ]];

    table.render({
        elem: '#notify-table',
        url: '/admin/payclient/api/notifies',
        page: { layout: ['count','prev','page','next','limit'], groups: 5, limit: 15, limits: [10,15,30,50] },
        cols: cols,
        skin: false,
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
        table.reload('notify-table', { where: data.field, page: {curr:1} });
        return false;
    });

    table.on('toolbar(notify-table)', function(obj) {
        if (obj.event === 'refresh') {
            table.reload('notify-table');
        }
    });

    table.on('row(notify-table)', function(obj) {
        var d = obj.data;
        if (d.content) {
            var contentStr = typeof d.content === 'string' ? d.content : JSON.stringify(d.content, null, 2);
            var html = '<div style="padding:15px;max-height:400px;overflow:auto;">';
            html += '<pre style="background:#f8f8f8;padding:15px;border-radius:4px;font-size:13px;white-space:pre-wrap;word-break:break-all;">' + contentStr + '</pre>';
            html += '</div>';
            layer.open({ type:1, title:'通知内容 #' + d.id, area:['600px','450px'], content:html });
        }
    });
});
</script>
</body>
</html>
