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
</head>
<body>
<div>
    <div class="layui-card">
        <div class="layui-card-body" style="padding:20px">
            <fieldset class="layui-elem-field layui-field-title">
                <legend>订单基本信息</legend>
            </fieldset>
            <table class="layui-table" lay-skin="line">
                <colgroup><col width="120"><col></colgroup>
                <tbody>
                    <tr><td>订单号</td><td id="order_no">-</td></tr>
                    <tr><td>用户</td><td id="username">-</td></tr>
                    <tr><td>商品名称</td><td id="goods_name">-</td></tr>
                    <tr><td>商品类型</td><td id="goods_type_text">-</td></tr>
                    <tr><td>积分价格</td><td id="points_price">-</td></tr>
                    <tr><td>现金价格</td><td id="cash_price">-</td></tr>
                    <tr><td>订单状态</td><td id="status_text">-</td></tr>
                    <tr><td>备注</td><td id="remark">-</td></tr>
                    <tr><td>下单时间</td><td id="create_time">-</td></tr>
                </tbody>
            </table>

            <fieldset class="layui-elem-field layui-field-title" id="shipping-field" style="display:none">
                <legend>收货信息</legend>
            </fieldset>
            <table class="layui-table" lay-skin="line" id="shipping-table" style="display:none">
                <colgroup><col width="120"><col></colgroup>
                <tbody>
                    <tr><td>收货人</td><td id="receiver_name">-</td></tr>
                    <tr><td>联系电话</td><td id="receiver_phone">-</td></tr>
                    <tr><td>收货地址</td><td id="receiver_address">-</td></tr>
                </tbody>
            </table>

            <fieldset class="layui-elem-field layui-field-title" id="express-field" style="display:none">
                <legend>快递信息</legend>
            </fieldset>
            <table class="layui-table" lay-skin="line" id="express-table" style="display:none">
                <colgroup><col width="120"><col></colgroup>
                <tbody>
                    <tr><td>快递公司</td><td id="shipping_company">-</td></tr>
                    <tr><td>快递单号</td><td id="shipping_no">-</td></tr>
                    <tr><td>发货时间</td><td id="shipping_time">-</td></tr>
                </tbody>
            </table>

            <fieldset class="layui-elem-field layui-field-title" id="virtual-field" style="display:none">
                <legend>虚拟内容</legend>
            </fieldset>
            <table class="layui-table" lay-skin="line" id="virtual-table" style="display:none">
                <colgroup><col width="120"><col></colgroup>
                <tbody id="virtual-tbody">
                    <tr><td>内容</td><td>-</td></tr>
                </tbody>
            </table>

            <div id="action-buttons" style="text-align:center;margin-top:20px;display:none">
                <button type="button" class="layui-btn layui-btn-normal" id="btn-ship" style="display:none">发货</button>
                <button type="button" class="layui-btn" id="btn-complete" style="display:none">完成</button>
                <button type="button" class="layui-btn layui-btn-warm" id="btn-verify" style="display:none">核验</button>
                <button type="button" class="layui-btn layui-btn-danger" id="btn-cancel">取消</button>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['layer', 'form', 'jquery'], function() {
    var $ = layui.jquery;
    var layer = layui.layer;
    var form = layui.form;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    var goodsTypeMap = { 1: '实物', 2: '卡密', 3: '文本', 4: '链接', 5: '纯虚拟' };
    var statusMap = { 0: '待处理', 4: '已发货', 1: '已完成', 2: '已核验', 3: '已取消' };
    var orderId = new URLSearchParams(window.location.search).get('id');

    if (!orderId) {
        layer.msg('缺少订单ID', { icon: 2 });
        return;
    }

    // 加载订单详情
    $.get('/admin/cmspro/pointshop/api/orders/' + orderId, function(r) {
        if (r.code === 0 && r.data) {
            var d = r.data;
            $('#order_no').text(d.order_no || '-');
            $('#username').text(d.username || d.nickname || '-');
            $('#goods_name').text(d.goods_name || '-');
            $('#goods_type_text').text(goodsTypeMap[d.goods_type] || '-');
            $('#points_price').text(d.points_price || '0');
            $('#cash_price').text(d.cash_price || '0');
            $('#status_text').text(statusMap[d.order_status] || '-');
            $('#remark').text(d.remark || '-');
            $('#create_time').text(d.create_time || '-');

            // 实物商品显示收货信息
            if (d.goods_type == 1 && d.receiver_name) {
                $('#shipping-field').show();
                $('#shipping-table').show();
                $('#receiver_name').text(d.receiver_name || '-');
                $('#receiver_phone').text(d.receiver_phone || '-');
                $('#receiver_address').text(d.receiver_address || '-');
            }

            // 实物商品显示快递信息
            if (d.goods_type == 1 && d.shipping_company) {
                $('#express-field').show();
                $('#express-table').show();
                $('#shipping_company').text(d.shipping_company || '-');
                $('#shipping_no').text(d.shipping_no || '-');
                $('#shipping_time').text(d.shipping_time || '-');
            }

            // 卡密/文本/链接显示虚拟内容
            if (d.virtual_items && d.virtual_items.length > 0) {
                $('#virtual-field').show();
                $('#virtual-table').show();
                var html = '';
                d.virtual_items.forEach(function(item, idx) {
                    html += '<tr><td>内容' + (d.virtual_items.length > 1 ? (idx + 1) : '') + '</td><td>' + (item.content || '-') + '</td></tr>';
                });
                $('#virtual-tbody').html(html);
            }

            // 待处理状态显示操作按钮
            if (d.order_status === 0) {
                $('#action-buttons').show();
                if (d.goods_type == 1) {
                    // 实物：显示发货按钮
                    $('#btn-ship').show();
                } else if (d.goods_type == 5) {
                    // 纯虚拟：显示核验按钮
                    $('#btn-verify').show();
                } else {
                    // 卡密/文本/链接：显示完成按钮
                    $('#btn-complete').show();
                }
            }
        } else {
            layer.msg(r.message || '加载失败', { icon: 2 });
        }
    });

    // 发货按钮
    $('#btn-ship').on('click', function() {
        layer.open({
            type: 1,
            title: '填写快递信息',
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
                '</div>' +
                '</form>',
            success: function(layero, idx) {
                form.render(null, 'shipForm');
                form.on('submit(btnShip)', function(data) {
                    var loading = layer.load();
                    $.ajax({
                        url: '/admin/cmspro/pointshop/api/orders/' + orderId + '/ship',
                        type: 'PUT',
                        contentType: 'application/json',
                        data: JSON.stringify(data.field),
                        success: function(res) {
                            layer.close(loading);
                            if (res.code === 0) {
                                layer.close(idx);
                                layer.msg('发货成功', { icon: 1, time: 1000 }, function() {
                                    parent.layer.closeAll();
                                    parent.layui.table.reload('order-table');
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
            }
        });
    });

    // 完成按钮
    $('#btn-complete').on('click', function() {
        window.updateStatus('/admin/cmspro/pointshop/api/orders/' + orderId + '/complete', '确定要完成该订单？');
    });

    // 核验按钮
    $('#btn-verify').on('click', function() {
        window.updateStatus('/admin/cmspro/pointshop/api/orders/' + orderId + '/verify', '确定要核验该订单？');
    });

    // 取消按钮
    $('#btn-cancel').on('click', function() {
        window.updateStatus('/admin/cmspro/pointshop/api/orders/' + orderId + '/cancel', '确定要取消该订单？');
    });

    window.updateStatus = function(actionUrl, msg) {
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
                            parent.layer.closeAll();
                            parent.layui.table.reload('order-table');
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
        });
    };
});
</script>
</body>
</html>
