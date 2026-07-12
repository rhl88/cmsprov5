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
    .status-badge {
        display: inline-block;
        padding: 4px 14px;
        border-radius: 4px;
        font-size: 14px;
        font-weight: 600;
    }
    .status-0 { background: #e8f4ff; color: #1e9fff; }
    .status-4 { background: #fff7e6; color: #ff9900; }
    .status-1 { background: #e8f8e8; color: #5fb878; }
    .status-2 { background: #f0e6ff; color: #a233c6; }
    .status-3 { background: #f2f2f2; color: #999; }
    .virtual-content-box {
        background: #f8f8f8;
        border: 1px solid #eee;
        border-radius: 4px;
        padding: 12px 16px;
        word-break: break-all;
        line-height: 1.8;
    }
    .virtual-content-box a {
        color: #1e9fff;
        text-decoration: underline;
    }
    </style>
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
                    <tr><td>商品名称</td><td id="goods_name">-</td></tr>
                    <tr><td>商品类型</td><td id="goods_type_text">-</td></tr>
                    <tr><td>积分价格</td><td id="points_price">-</td></tr>
                    <tr><td>现金价格</td><td id="cash_price">-</td></tr>
                    <tr><td>订单状态</td><td id="status_text">-</td></tr>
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
            <div class="virtual-content-box" id="virtual-content-box" style="display:none">
                <div id="virtual-items-list"></div>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['layer', 'jquery'], function() {
    var $ = layui.jquery;
    var layer = layui.layer;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    var goodsTypeMap = { 1: '实物', 2: '卡密', 3: '文本', 4: '链接', 5: '纯虚拟' };
    var statusMap = { 0: '待处理', 4: '已发货', 1: '已完成', 2: '已核验', 3: '已取消' };
    var orderId = new URLSearchParams(window.location.search).get('id');

    if (!orderId) {
        layer.msg('缺少订单ID', { icon: 2 });
        return;
    }

    // 加载订单详情
    var loading = layer.load();
    $.get('/api/user/cmspro/pointshop/orders/' + orderId, function(r) {
        layer.close(loading);
        if (r.code === 0 && r.data) {
            var d = r.data;
            $('#order_no').text(d.order_no || '-');
            $('#goods_name').text(d.goods_name || '-');
            $('#goods_type_text').text(goodsTypeMap[d.goods_type] || '-');
            $('#points_price').text(d.points_price || '0');
            $('#cash_price').text(d.cash_price || '0');
            $('#create_time').text(d.create_time || '-');

            // 订单状态
            var statusHtml = '<span class="status-badge status-' + d.order_status + '">' + (statusMap[d.order_status] || '-') + '</span>';
            $('#status_text').html(statusHtml);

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
                $('#virtual-content-box').show();
                var html = '';
                d.virtual_items.forEach(function(item, idx) {
                    if (d.goods_type == 4) {
                        // 链接类型渲染为可点击链接
                        html += '<div>' + (d.virtual_items.length > 1 ? '内容' + (idx + 1) + '：' : '') + '<a href="' + item.content + '" target="_blank">' + item.content + '</a></div>';
                    } else {
                        html += '<div>' + (d.virtual_items.length > 1 ? '内容' + (idx + 1) + '：' : '') + (item.content || '-') + '</div>';
                    }
                });
                $('#virtual-items-list').html(html);
            }
        } else {
            layer.msg(r.message || '加载失败', { icon: 2 });
        }
    }).fail(function() {
        layer.close(loading);
        layer.msg('请求失败', { icon: 2 });
    });
});
</script>
</body>
</html>
