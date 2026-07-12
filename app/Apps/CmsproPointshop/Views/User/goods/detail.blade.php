<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>商品详情</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
    .detail-layout {
        display: flex;
        gap: 24px;
        padding: 20px;
    }
    .detail-left {
        flex: 0 0 360px;
    }
    .detail-right {
        flex: 1;
        min-width: 0;
    }
    .cover-box {
        background: #f6f6f6;
        border-radius: 8px;
        overflow: hidden;
        text-align: center;
    }
    .cover-box img {
        width: 100%;
        max-height: 360px;
        object-fit: contain;
        display: block;
    }
    .cover-box .placeholder {
        height: 360px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #ccc;
        font-size: 64px;
    }
    .info-section {
        background: #fff;
        border-radius: 8px;
        box-shadow: 0 2px 12px rgba(0,0,0,0.06);
        padding: 20px;
    }
    .info-section .goods-name {
        font-size: 20px;
        font-weight: 700;
        color: #333;
        margin-bottom: 12px;
    }
    .info-section .price-row {
        display: flex;
        align-items: center;
        gap: 16px;
        margin-bottom: 12px;
    }
    .info-section .price {
        font-size: 24px;
        font-weight: 700;
        color: #ff5722;
    }
    .info-section .stock {
        font-size: 14px;
        color: #999;
    }
    .info-section .type-tag {
        display: inline-block;
        padding: 2px 10px;
        border-radius: 4px;
        font-size: 12px;
        color: #fff;
        background: #1e9fff;
        margin-bottom: 12px;
    }
    .info-section .balance-row {
        font-size: 14px;
        color: #666;
        margin-bottom: 16px;
        padding: 8px 12px;
        background: #f8f8f8;
        border-radius: 4px;
    }
    .info-section .balance-row span {
        color: #ff5722;
        font-weight: 700;
    }
    .desc-section {
        background: #fff;
        border-radius: 8px;
        box-shadow: 0 2px 12px rgba(0,0,0,0.06);
        padding: 20px;
        margin-top: 16px;
    }
    .desc-section h3 {
        font-size: 16px;
        font-weight: 600;
        color: #333;
        margin-bottom: 12px;
        padding-bottom: 8px;
        border-bottom: 1px solid #eee;
    }
    .desc-section .content {
        font-size: 14px;
        color: #666;
        line-height: 1.8;
        word-break: break-all;
    }
    .desc-section .content img {
        max-width: 100%;
    }
    .exchange-form {
        margin-top: 20px;
    }
    @media (max-width: 768px) {
        .detail-layout {
            flex-direction: column;
        }
        .detail-left {
            flex: none;
            width: 100%;
        }
    }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="detail-layout">
        <div class="detail-left">
            <div class="cover-box" id="coverBox">
                <div class="placeholder"><i class="fa fa-image"></i></div>
            </div>
        </div>
        <div class="detail-right">
            <div class="info-section">
                <div class="goods-name" id="goodsName">加载中...</div>
                <div class="type-tag" id="goodsTypeTag">-</div>
                <div class="price-row">
                    <span class="price" id="goodsPrice">-</span>
                    <span class="stock" id="goodsStock">-</span>
                </div>
                <div class="balance-row" id="balanceRow" style="display:none">
                    当前积分余额：<span id="pointsBalance">0</span>
                </div>
                <div class="balance-row" id="cashBalanceRow" style="display:none">
                    当前现金余额：<span id="cashBalance">0</span>
                </div>

                <div class="exchange-form" id="exchangeForm" style="display:none">
                    <form class="layui-form" lay-filter="exchangeForm">
                        <div id="shippingFields">
                        </div>
                        <div class="layui-form-item" style="margin-top:16px">
                            <button class="layui-btn layui-btn-lg layui-btn-normal" lay-submit lay-filter="btnExchange" id="btnExchange">
                                <i class="fa fa-exchange"></i> <span id="btnExchangeText">立即兑换</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="desc-section">
                <h3>商品详情</h3>
                <div class="content" id="goodsDesc">加载中...</div>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['jquery', 'layer', 'form'], function() {
    var $ = layui.jquery;
    var layer = layui.layer;
    var form = layui.form;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    var goodsTypeMap = { 1: '实物', 2: '卡密', 3: '文本', 4: '链接', 5: '纯虚拟' };
    var goodsId = new URLSearchParams(window.location.search).get('id');
    var goodsData = null;

    if (!goodsId) {
        layer.msg('缺少商品ID', { icon: 2 });
        return;
    }

    // 格式化价格显示
    function formatPrice(item) {
        if (item.price_type == 1) {
            return item.points_price + '积分';
        } else if (item.price_type == 2) {
            return item.points_price + '积分+¥' + item.cash_price;
        } else if (item.price_type == 3) {
            return '¥' + item.cash_price;
        }
        return '-';
    }

    // 加载商品详情
    var loadingGoods = layer.load();
    $.get('/api/user/cmspro/pointshop/goods/' + goodsId, function(r) {
        layer.close(loadingGoods);
        if (r.code === 0 && r.data) {
            goodsData = r.data;
            renderGoods(goodsData);
        } else {
            layer.msg(r.message || '加载失败', { icon: 2 });
        }
    }).fail(function() {
        layer.close(loadingGoods);
        layer.msg('请求失败', { icon: 2 });
    });

    // 加载积分余额
    $.get('/api/user/cmspro/pointshop/points-balance', function(r) {
        if (r.code === 0 && r.data) {
            $('#pointsBalance').text(r.data.balance || r.data || '0');
            $('#balanceRow').show();
        }
    });

    // 加载现金余额
    $.get('/api/user/cmspro/pointshop/cash-balance', function(r) {
        if (r.code === 0 && r.data) {
            $('#cashBalance').text('¥' + (r.data.balance || 0));
            $('#cashBalanceRow').show();
        }
    });

    function renderGoods(item) {
        // 封面图
        if (item.cover) {
            $('#coverBox').html('<img src="' + item.cover + '" alt="' + item.name + '">');
        }

        // 基本信息
        $('#goodsName').text(item.name || '-');
        $('#goodsTypeTag').text(goodsTypeMap[item.goods_type] || '-');
        $('#goodsPrice').text(formatPrice(item));

        if (item.stock == 0 || item.stock == null) {
            $('#goodsStock').text('库存不限');
        } else {
            $('#goodsStock').text('库存 ' + item.stock);
        }

        // 详情描述
        $('#goodsDesc').html(item.description || '暂无详情');

        // 实物商品动态插入收货表单
        if (item.goods_type == 1) {
            $('#shippingFields').html(
                '<div class="layui-form-item">' +
                '  <label class="layui-form-label">收货人</label>' +
                '  <div class="layui-input-block">' +
                '    <input type="text" name="receiver_name" lay-verify="required" lay-reqtext="请输入收货人" placeholder="请输入收货人姓名" class="layui-input">' +
                '  </div>' +
                '</div>' +
                '<div class="layui-form-item">' +
                '  <label class="layui-form-label">联系电话</label>' +
                '  <div class="layui-input-block">' +
                '    <input type="text" name="receiver_phone" lay-verify="required|phone" placeholder="请输入联系电话" class="layui-input">' +
                '  </div>' +
                '</div>' +
                '<div class="layui-form-item">' +
                '  <label class="layui-form-label">收货地址</label>' +
                '  <div class="layui-input-block">' +
                '    <input type="text" name="receiver_address" lay-verify="required" lay-reqtext="请输入收货地址" placeholder="请输入详细收货地址" class="layui-input">' +
                '  </div>' +
                '</div>' +
                '<div class="layui-form-item layui-form-text">' +
                '  <label class="layui-form-label">备注</label>' +
                '  <div class="layui-input-block">' +
                '    <textarea name="remark" placeholder="如有特殊要求请填写备注" class="layui-textarea"></textarea>' +
                '  </div>' +
                '</div>'
            );
        } else {
            $('#shippingFields').html(
                '<div class="layui-form-item layui-form-text">' +
                '  <label class="layui-form-label">备注</label>' +
                '  <div class="layui-input-block">' +
                '    <textarea name="remark" placeholder="如有特殊要求请填写备注" class="layui-textarea"></textarea>' +
                '  </div>' +
                '</div>'
            );
        }

        // 显示兑换表单
        $('#exchangeForm').show();
        // 纯现金商品按钮文字改为"立即购买"
        if (item.price_type == 3) {
            $('#btnExchangeText').text('立即购买');
        }
        form.render();
    }

    // 兑换提交
    form.on('submit(btnExchange)', function(data) {
        if (!goodsData) return false;

        var isPurchase = goodsData.price_type == 3;
        var confirmMsg = isPurchase ? '确定要购买「' + goodsData.name + '」吗？' : '确定要兑换「' + goodsData.name + '」吗？';
        layer.confirm(confirmMsg, {
            icon: 3,
            title: isPurchase ? '购买确认' : '兑换确认',
            btn: [isPurchase ? '确定购买' : '确定兑换', '取消']
        }, function(index) {
            layer.close(index);
            var btnLoading = layer.load();
            var postData = {
                goods_id: goodsId
            };

            // 实物商品附加收货信息
            if (goodsData.goods_type == 1) {
                postData.receiver_name = data.field.receiver_name;
                postData.receiver_phone = data.field.receiver_phone;
                postData.receiver_address = data.field.receiver_address;
            }

            // 附加备注
            if (data.field.remark) {
                postData.remark = data.field.remark;
            }

            $.ajax({
                url: '/api/user/cmspro/pointshop/exchange',
                type: 'POST',
                contentType: 'application/json',
                data: JSON.stringify(postData),
                success: function(res) {
                    layer.close(btnLoading);
                    if (res.code === 0) {
                        var successMsg = isPurchase ? '购买成功！' : '兑换成功！';
                        layer.msg(successMsg, { icon: 1, time: 1500 }, function() {
                            // 关闭详情弹出层，刷新商品列表
                            var parentIndex = parent.layer.getFrameIndex(window.name);
                            parent.layer.close(parentIndex);
                        });
                    } else {
                        layer.msg(res.message || '操作失败', { icon: 2 });
                    }
                },
                error: function() {
                    layer.close(btnLoading);
                    layer.msg('请求失败', { icon: 2 });
                }
            });
        });

        return false;
    });
});
</script>
</body>
</html>
