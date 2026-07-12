<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>积分商城订单管理</title>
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
            <form class="layui-form" action="">
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <input type="text" name="keyword" placeholder="订单号/商品名/用户名" class="layui-input">
                    </div>
                </div>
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
                    <div class="layui-input-inline">
                        <select name="goods_type">
                            <option value="">全部商品类型</option>
                            <option value="1">实物</option>
                            <option value="2">卡密</option>
                            <option value="3">文本</option>
                            <option value="4">链接</option>
                            <option value="5">纯虚拟</option>
                        </select>
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <input type="text" name="create_time" id="create_time" placeholder="下单时间" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-md" lay-submit lay-filter="order-query">
                        <i class="layui-icon layui-icon-search"></i> 查询
                    </button>
                    <button type="reset" class="layui-btn layui-btn-md layui-btn-primary">
                        <i class="layui-icon layui-icon-refresh"></i> 重置
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="layui-card">
        <div class="layui-card-body">
            <table id="order-table" lay-filter="order-table"></table>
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
    <script type="text/html" id="order-bar">
        <div class="layui-btn-container">
            <a class="layui-btn layui-btn-xs" lay-event="detail">详情</a>
            {{# if(d.order_status === 0){ }}
                {{# if(d.goods_type === 1){ }}
                <a class="layui-btn layui-btn-normal layui-btn-xs" lay-event="ship">发货</a>
                {{# } else if(d.goods_type === 5){ }}
                <a class="layui-btn layui-btn-warm layui-btn-xs" lay-event="verify">核验</a>
                {{# } else { }}
                <a class="layui-btn layui-btn-normal layui-btn-xs" lay-event="complete">完成</a>
                {{# } }}
            <a class="layui-btn layui-btn-danger layui-btn-xs" lay-event="cancel">取消</a>
            {{# } }}
        </div>
    </script>
    @endverbatim
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
    var goodsTypeMap = { 1: '实物', 2: '卡密', 3: '文本', 4: '链接', 5: '纯虚拟' };

    layui.use(['table', 'form', 'laydate', 'jquery', 'common'], function() {
        var table = layui.table;
        var form = layui.form;
        var $ = layui.jquery;
        var laydate = layui.laydate;

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        });

        // 日期范围选择器
        laydate.render({
            elem: '#create_time',
            type: 'datetime',
            range: '~'
        });

        var cols = [[
            { title: 'ID', field: 'id', align: 'center', width: 80, sort: true },
            { title: '订单号', field: 'order_no', align: 'center', width: 180 },
            { title: '用户', field: 'username', align: 'center', width: 100 },
            { title: '商品名称', field: 'goods_name', align: 'center', minWidth: 140 },
            { title: '商品类型', field: 'goods_type', align: 'center', width: 100, templet: function(d) { return goodsTypeMap[d.goods_type] || '-'; } },
            { title: '积分价格', field: 'points_price', align: 'center', width: 100 },
            { title: '现金价格', field: 'cash_price', align: 'center', width: 100 },
            { title: '订单状态', field: 'order_status', align: 'center', width: 100, templet: '#order-status-tpl' },
            { title: '时间', field: 'create_time', align: 'center', width: 170 },
            { title: '操作', toolbar: '#order-bar', align: 'center', width: 240, fixed: 'right' }
        ]];

        table.render({
            elem: '#order-table',
            url: '/admin/cmspro/pointshop/api/orders',
            page: {
                layout: ['count', 'prev', 'page', 'next', 'limit'],
                groups: 5,
                limit: 20,
                limits: [10, 20, 50, 100]
            },
            cols: cols,
            skin: false,
            defaultToolbar: [{
                title: '刷新',
                layEvent: 'refresh',
                icon: 'layui-icon-refresh'
            }, 'filter', 'print', 'exports'],
            parseData: function(res) {
                return {
                    "code": res.code === 0 ? 0 : 1,
                    "msg": res.message || "",
                    "count": res.data && res.data.pagination ? res.data.pagination.total : 0,
                    "data": res.data ? res.data.items : []
                };
            }
        });

        form.on('submit(order-query)', function(data) {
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
                window.detail(obj);
            } else if (obj.event === 'ship') {
                window.shipOrder(obj);
            } else if (obj.event === 'complete') {
                window.updateStatus(obj, 1, '确定要完成该订单？');
            } else if (obj.event === 'verify') {
                window.updateStatus(obj, 2, '确定要核验该订单？');
            } else if (obj.event === 'cancel') {
                window.updateStatus(obj, 3, '确定要取消该订单？');
            }
        });

        window.detail = function(obj) {
            layer.open({
                type: 2,
                title: '订单详情：' + obj.data.order_no,
                shade: 0.1,
                area: ['700px', '600px'],
                content: '/admin/cmspro/pointshop/orders/detail?id=' + obj.data.id
            });
        };

        window.shipOrder = function(obj) {
            layer.open({
                type: 1,
                title: '发货 - ' + obj.data.order_no,
                shade: 0.3,
                area: ['450px', '300px'],
                content: '<form class="layui-form" lay-filter="shipForm" style="padding:20px 30px 0">' +
                    '<div class="layui-form-item">' +
                    '  <label class="layui-form-label">快递公司</label>' +
                    '  <div class="layui-input-block">' +
                    '    <input type="text" name="shipping_company" lay-verify="required" lay-reqtext="请输入快递公司" placeholder="如：顺丰、中通、圆通" class="layui-input">' +
                    '  </div>' +
                    '</div>' +
                    '<div class="layui-form-item">' +
                    '  <label class="layui-form-label">快递单号</label>' +
                    '  <div class="layui-input-block">' +
                    '    <input type="text" name="shipping_no" lay-verify="required" lay-reqtext="请输入快递单号" placeholder="请输入快递单号" class="layui-input">' +
                    '  </div>' +
                    '</div>' +
                    '<div class="layui-form-item" style="text-align:center;margin-top:20px">' +
                    '  <button class="layui-btn" lay-submit lay-filter="btnShip">确认发货</button>' +
                    '  <button type="button" class="layui-btn layui-btn-primary" id="btnShipCancel">取消</button>' +
                    '</div>' +
                    '</form>',
                success: function(layero, idx) {
                    form.render(null, 'shipForm');
                    form.on('submit(btnShip)', function(data) {
                        var loading = layer.load();
                        $.ajax({
                            url: '/admin/cmspro/pointshop/api/orders/' + obj.data.id + '/ship',
                            type: 'PUT',
                            contentType: 'application/json',
                            data: JSON.stringify(data.field),
                            success: function(res) {
                                layer.close(loading);
                                if (res.code === 0) {
                                    layer.close(idx);
                                    layer.msg('发货成功', { icon: 1, time: 1000 }, function() {
                                        table.reload('order-table');
                                    });
                                } else {
                                    layer.msg(res.message || '操作失败', { icon: 2 });
                                }
                            },
                            error: function() {
                                layer.close(loading);
                                layer.msg('请求失败', { icon: 2 });
                            }
                        });
                        return false;
                    });
                    layero.find('#btnShipCancel').on('click', function() {
                        layer.close(idx);
                    });
                }
            });
        };

        window.updateStatus = function(obj, status, msg) {
            var actionUrl = '';
            if (status === 1) {
                actionUrl = '/admin/cmspro/pointshop/api/orders/' + obj.data.id + '/complete';
            } else if (status === 2) {
                actionUrl = '/admin/cmspro/pointshop/api/orders/' + obj.data.id + '/verify';
            } else if (status === 3) {
                actionUrl = '/admin/cmspro/pointshop/api/orders/' + obj.data.id + '/cancel';
            }
            layer.confirm(msg, {
                icon: 3,
                title: '操作提示',
                btn: ['确定', '取消']
            }, function(index) {
                layer.close(index);
                var loading = layer.load();
                $.ajax({
                    url: actionUrl,
                    type: 'PUT',
                    dataType: 'json',
                    contentType: 'application/json',
                    success: function(res) {
                        layer.close(loading);
                        if (res.code === 0) {
                            layer.msg('操作成功', { icon: 1, time: 1000 }, function() {
                                table.reload('order-table');
                            });
                        } else {
                            layer.msg(res.message || '操作失败', { icon: 2, time: 1000 });
                        }
                    },
                    error: function() {
                        layer.close(loading);
                        layer.msg('请求失败', { icon: 2, time: 1000 });
                    }
                });
            });
        };
    });
</script>
</body>
</html>
