<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>风控日志</title>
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
            <form class="layui-form" lay-filter="riskLogFilter">
                <div class="layui-form-item layui-inline-group">
                    <div class="layui-inline">
                        <label class="layui-form-label">规则ID</label>
                        <div class="layui-input-inline" style="width:120px;">
                            <input type="number" name="rule_id" placeholder="规则ID" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">日期范围</label>
                        <div class="layui-input-inline" style="width:220px;">
                            <input type="text" name="date_range" id="dateRange" placeholder="开始日期 - 结束日期" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <button class="layui-btn layui-btn-sm" lay-submit lay-filter="btnSearch"><i class="fa fa-search"></i> 查询</button>
                        <button type="reset" class="layui-btn layui-btn-sm layui-btn-primary"><i class="fa fa-refresh"></i> 重置</button>
                    </div>
                </div>
            </form>
            <table id="risklog-table" lay-filter="risklog-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="risklog-action-tpl">
@verbatim
{{# if(d.action === 'captcha'){ }}
    <span class="layui-badge layui-bg-blue">验证码</span>
{{# } else if(d.action === 'review'){ }}
    <span class="layui-badge layui-bg-orange">人工审核</span>
{{# } else if(d.action === 'reject'){ }}
    <span class="layui-badge">拒绝</span>
{{# } else if(d.action === 'pass'){ }}
    <span class="layui-badge layui-bg-green">放行</span>
{{# } }}
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery', 'layer', 'laydate'], function(){
    var table = layui.table,
        form = layui.form,
        $ = layui.jquery,
        layer = layui.layer,
        laydate = layui.laydate;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    laydate.render({ elem: '#dateRange', range: true, format: 'yyyy-MM-dd' });

    var cols = [[
        { title: 'ID', field: 'id', align: 'center', width: 70, sort: true },
        { title: '规则', field: 'rule_name', width: 120 },
        { title: '订单', field: 'order_no', width: 200 },
        { title: '动作', field: 'action', align: 'center', width: 100, templet: '#risklog-action-tpl' },
        { title: '结果', field: 'result', minWidth: 150 },
        { title: '客户端IP', field: 'client_ip', width: 140 },
        { title: '时间', field: 'create_time', width: 170, sort: true }
    ]];

    table.render({
        elem: '#risklog-table',
        url: '/admin/payment/api/risk/logs',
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
        table.reload('risklog-table', { where: data.field, page: {curr:1} });
        return false;
    });

    table.on('toolbar(risklog-table)', function(obj) {
        if (obj.event === 'refresh') {
            table.reload('risklog-table');
        }
    });
});
</script>
</body>
</html>
