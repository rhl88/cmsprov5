<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>我的订单</title>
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
            <form class="layui-form" lay-filter="orderFilter">
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <select name="order_status">
                            <option value="">全部状态</option>
                            <option value="0">待处理</option>
                            <option value="4">已发货</option>
                            <option value="1">已完成</option>
                            <option value="2">已核验</option>
                            <option value="3">已取消</option>
                        </select>
                    </div>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-sm" lay-submit lay-filter="btnSearch">
                        <i class="fa fa-search"></i> 查询
                    </button>
                    <button type="reset" class="layui-btn layui-btn-sm layui-btn-primary">
                        <i class="fa fa-refresh"></i> 重置
                    </button>
                </div>
            </form>
            <table id="order-table" lay-filter="order-table"></table>
        </div>
    </div>
</div>

@verbatim
<script type="text/html" id="order-status-tpl">
    {{# if(d.order_status === 0){ }}
    <span class="layui-badge layui-bg-blue">待处理</span>
    {{# } else if(d.order_status === 4){ }}
    <span class="layui-badge layui-bg-orange">已发货</span>
    {{# } else if(d.order_status === 1){ }}
    <span class="layui-badge layui-bg-green">已完成</span>
    {{# } else if(d.order_status === 2){ }}
    <span class="layui-badge">已核验</span>
    {{# } else if(d.order_status === 3){ }}
    <span class="layui-badge layui-bg-gray">已取消</span>
    {{# } }}
</script>
@endverbatim

@verbatim
<script type="text/html" id="goods-type-tpl">
    {{# var map = {1:'实物',2:'卡密',3:'文本',4:'链接',5:'纯虚拟'}; }}
    {{ map[d.goods_type] || '-' }}
</script>
@endverbatim

<script type="text/html" id="order-bar">
    <div class="layui-btn-container">
        <a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="detail">查看详情</a>
    </div>
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'layer', 'jquery'], function() {
    var table = layui.table;
    var form = layui.form;
    var layer = layui.layer;
    var $ = layui.jquery;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    var cols = [[
        { title: '订单号', field: 'order_no', align: 'center', width: 180 },
        { title: '商品名称', field: 'goods_name', align: 'center', minWidth: 140 },
        { title: '商品类型', field: 'goods_type', align: 'center', width: 100, templet: '#goods-type-tpl' },
        { title: '积分价格', field: 'points_price', align: 'center', width: 100 },
        { title: '现金价格', field: 'cash_price', align: 'center', width: 100 },
        { title: '订单状态', field: 'order_status', align: 'center', width: 100, templet: '#order-status-tpl' },
        { title: '时间', field: 'create_time', align: 'center', width: 170, sort: true },
        { title: '操作', toolbar: '#order-bar', align: 'center', width: 120, fixed: 'right' }
    ]];

    table.render({
        elem: '#order-table',
        url: '/api/user/cmspro/pointshop/orders',
        page: {
            layout: ['count', 'prev', 'page', 'next', 'limit'],
            groups: 5,
            limit: 15,
            limits: [10, 15, 30, 50]
        },
        cols: cols,
        skin: false,
        defaultToolbar: [{
            title: '刷新',
            layEvent: 'refresh',
            icon: 'layui-icon-refresh'
        }],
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
        table.reload('order-table', { where: data.field, page: { curr: 1 } });
        return false;
    });

    table.on('toolbar(order-table)', function(obj) {
        if (obj.event === 'refresh') {
            table.reload('order-table');
        }
    });

    table.on('tool(order-table)', function(obj) {
        if (obj.event === 'detail') {
            layer.open({
                type: 2,
                title: '订单详情：' + obj.data.order_no,
                shade: 0.3,
                area: ['700px', '550px'],
                content: '/user/cmspro/pointshop/orders/detail?id=' + obj.data.id
            });
        }
    });
});
</script>
</body>
</html>
