<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>个股池 - AI智能选股</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('User/css/user.css') }}">
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">
            <h3><i class="fa fa-star"></i> AI选股池</h3>
        </div>
        <div class="layui-card-body">
            <form class="layui-form" lay-filter="stockPoolFilter">
                <div class="layui-form-item layui-inline-group">
                    <div class="layui-inline">
                        <label class="layui-form-label">股票</label>
                        <div class="layui-input-inline" style="width:140px;">
                            <input type="text" name="keyword" placeholder="代码/名称" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">概念</label>
                        <div class="layui-input-inline" style="width:120px;">
                            <input type="text" name="concept" placeholder="概念" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <button class="layui-btn layui-btn-sm" lay-submit lay-filter="btnSearch"><i class="fa fa-search"></i> 查询</button>
                    </div>
                </div>
            </form>
            <table id="stockPool-table" lay-filter="stockPool-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="stockPool-source-tpl">
@verbatim
{{# if(d.source == 'ai'){ }}<span class="layui-badge layui-bg-blue">AI筛选</span>{{# } else { }}<span class="layui-badge layui-bg-green">手动添加</span>{{# } }}
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery'], function(){
    var table = layui.table, form = layui.form, $ = layui.jquery;
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    table.render({
        elem: '#stockPool-table',
        url: '/api/user/cmspro/aistock/stock-pool',
        page: { layout: ['count','prev','page','next','limit'], groups: 5, limit: 15, limits: [10,15,30] },
        cols: [[
            { title: '股票代码', field: 'stock_code', width: 100 },
            { title: '股票名称', field: 'stock_name', width: 120 },
            { title: '概念', field: 'concept', width: 120 },
            { title: '热度', field: 'heat_score', align: 'center', width: 80, sort: true },
            { title: '来源', field: 'source', align: 'center', width: 100, templet: '#stockPool-source-tpl' },
            { title: 'AI推荐理由', field: 'ai_reason', minWidth: 200 },
            { title: '入池日期', field: 'in_pool_date', align: 'center', width: 120 }
        ]],
        skin: false,
        parseData: function(res) {
            return { code: res.code === 0 ? 0 : 1, msg: res.message || '', count: res.count || 0, data: res.data || [] };
        }
    });

    form.on('submit(btnSearch)', function(data) {
        table.reload('stockPool-table', { where: data.field, page: {curr:1} });
        return false;
    });
});
</script>
</body>
</html>
