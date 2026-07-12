<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>在线充值</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .recharge-section { max-width: 600px; margin: 0 auto; padding: 20px; }
        .section-title { font-size: 16px; font-weight: bold; margin-bottom: 15px; color: #333; }
        .amount-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 15px; }
        .amount-item { text-align: center; padding: 12px 0; border: 2px solid #e8e8e8; border-radius: 6px; cursor: pointer; font-size: 18px; font-weight: bold; color: #333; transition: all 0.2s; }
        .amount-item:hover { border-color: #1e9fff; color: #1e9fff; }
        .amount-item.active { border-color: #1e9fff; color: #1e9fff; background: #f0f9ff; }
        .custom-amount { margin-bottom: 20px; }
        .custom-amount input { height: 44px; font-size: 16px; }
        .channel-list { margin-bottom: 20px; }
    .channel-item { display: inline-flex; align-items: center; gap: 6px; padding: 10px 16px; border: 2px solid #e8e8e8; border-radius: 6px; margin-right: 10px; margin-bottom: 8px; cursor: pointer; transition: all 0.2s; vertical-align: top; }
    .channel-item:hover { border-color: #1e9fff; }
    .channel-item.active { border-color: #1e9fff; background: #f0f9ff; }
    .channel-item i { font-size: 24px; width: 30px; text-align: center; }
    .channel-item .channel-icon { width: 26px; height: 26px; object-fit: contain; vertical-align: middle; }
    .channel-item .channel-name { font-size: 14px; color: #333; white-space: nowrap; }
        .btn-recharge { width: 100%; height: 48px; font-size: 16px; }
        .pay-dialog { display: none; text-align: center; padding: 20px; }
        .pay-dialog .pay-amount { font-size: 32px; font-weight: bold; color: #ff5722; margin: 15px 0; }
        .pay-dialog .pay-qr { margin: 15px auto; }
        .pay-dialog .pay-qr img { max-width: 200px; max-height: 200px; }
        .pay-dialog .pay-tip { color: #999; font-size: 13px; margin-top: 10px; }
        .pay-dialog .pay-status { margin-top: 15px; }
        .pay-dialog .pay-status.success { color: #16b777; font-size: 18px; font-weight: bold; }
        .order-info { text-align: left; margin-top: 20px; }
        .order-info .info-row { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #f0f0f0; font-size: 14px; }
        .order-info .info-row:last-child { border-bottom: none; }
        .order-info .info-label { color: #999; }
        .order-info .info-value { color: #333; font-weight: 500; }
        .order-info .info-value.amount { color: #ff5722; font-size: 18px; font-weight: bold; }
        .no-channel { text-align: center; color: #999; padding: 40px 0; }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">在线充值</div>
        <div class="layui-card-body">
            <div id="rechargeForm" class="recharge-section">
                <div class="section-title"><i class="fa fa-money"></i> 充值金额</div>
                <div class="amount-grid" id="amountGrid">
                    <div class="amount-item" data-amount="10">¥10</div>
                    <div class="amount-item" data-amount="50">¥50</div>
                    <div class="amount-item" data-amount="100">¥100</div>
                    <div class="amount-item" data-amount="500">¥500</div>
                    <div class="amount-item" data-amount="1000">¥1000</div>
                    <div class="amount-item" data-amount="5000">¥5000</div>
                </div>
                <div class="custom-amount">
                    <input type="number" id="customAmount" class="layui-input" placeholder="自定义金额（0.01~50000元）" min="0.01" max="50000" step="0.01">
                </div>

                <div class="section-title"><i class="fa fa-credit-card"></i> 支付方式</div>
                <div class="channel-list" id="channelList"></div>

                <button class="layui-btn btn-recharge" id="btnRecharge" disabled><i class="fa fa-shopping-cart"></i> 立即充值</button>
            </div>

            <div id="payDialog" class="pay-dialog recharge-section">
                <div class="section-title">请完成支付</div>
                <div class="pay-amount" id="payAmount"></div>
                <div class="pay-qr" id="payQr"></div>
                <div class="pay-tip" id="payTip">请使用手机扫码完成支付</div>
                <div class="pay-status" id="payStatus"></div>
                <button class="layui-btn layui-btn-primary" id="btnBack" style="margin-top:20px;"><i class="fa fa-arrow-left"></i> 返回充值</button>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['jquery', 'layer'], function(){
    var $ = layui.jquery;
    var layer = layui.layer;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    var selectedAmount = 0;
    var selectedChannel = '';
    var pollTimer = null;

    var channelIcons = {
        wechat: '{{ asset("CmsProUi/icon/wechat.png") }}',
        alipay: '{{ asset("CmsProUi/icon/alipay.png") }}',
        qqpay: '{{ asset("CmsProUi/icon/qq_wallet.png") }}',
        unionpay: '{{ asset("CmsProUi/icon/unionpay.png") }}',
        kuaishou: '{{ asset("CmsProUi/icon/kuaishou.png") }}',
        baidu: '{{ asset("CmsProUi/icon/baidu.png") }}',
        meituan: '{{ asset("CmsProUi/icon/meituan.png") }}',
        bestpay: '{{ asset("CmsProUi/icon/best.png") }}'
    };

    var channelNames = {
        wechat: '微信支付',
        alipay: '支付宝',
        qqpay: 'QQ钱包',
        unionpay: '银联支付',
        kuaishou: '快手支付',
        baidu: '百度支付',
        meituan: '美团支付',
        bestpay: '翼支付'
    };

    $.get('/api/user/onlinepay/recharge/check', function(res){
        if(res.code !== 0){
            $('#rechargeForm').html('<div class="no-channel"><i class="fa fa-exclamation-circle" style="font-size:40px;color:#ff5722;"></i><p style="margin-top:15px;font-size:15px;">' + (res.message || '系统未开启财务管理，无法使用充值功能') + '</p></div>');
            return;
        }
        loadChannels();
    });

    function loadChannels(){
        $.get('/api/user/onlinepay/recharge/channels', function(res){
        if(res.code === 0 && res.data && res.data.length > 0){
            var html = '';
            $.each(res.data, function(i, ch){
                html += '<div class="channel-item" data-channel="' + ch.code + '">';
                html += '<img class="channel-icon" src="' + (channelIcons[ch.code] || '') + '" alt="' + (channelNames[ch.code] || ch.name) + '">';
                html += '<span class="channel-name">' + (channelNames[ch.code] || ch.name) + '</span>';
                html += '<i class="fa fa-check-circle channel-check" style="margin-left:auto;font-size:20px;color:#1e9fff;display:none;"></i>';
                html += '</div>';
            });
            $('#channelList').html(html);
            updateBtnState();
        } else {
            $('#channelList').html('<div class="no-channel"><i class="fa fa-info-circle"></i> 暂无可用的支付渠道，请联系管理员</div>');
        }
    });
    }

    $('#amountGrid').on('click', '.amount-item', function(){
        $('.amount-item').removeClass('active');
        $(this).addClass('active');
        selectedAmount = parseFloat($(this).data('amount'));
        $('#customAmount').val('');
        updateBtnState();
    });

    $('#customAmount').on('input', function(){
        var val = parseFloat($(this).val());
        if(val > 0){
            $('.amount-item').removeClass('active');
            selectedAmount = val;
        } else {
            selectedAmount = 0;
        }
        updateBtnState();
    });

    $('#channelList').on('click', '.channel-item', function(){
        $('.channel-item').removeClass('active');
        $('.channel-item .channel-check').hide();
        $(this).addClass('active');
        $(this).find('.channel-check').show();
        selectedChannel = $(this).data('channel');
        updateBtnState();
    });

    function updateBtnState(){
        var btn = $('#btnRecharge');
        if(selectedAmount > 0 && selectedChannel){
            btn.removeAttr('disabled').removeClass('layui-btn-disabled');
        } else {
            btn.attr('disabled', true).addClass('layui-btn-disabled');
        }
    }

    $('#btnRecharge').on('click', function(){
        if(selectedAmount <= 0){
            layer.msg('请选择充值金额');
            return;
        }
        if(!selectedChannel){
            layer.msg('请选择支付方式');
            return;
        }
        if(selectedAmount < 0.01 || selectedAmount > 50000){
            layer.msg('充值金额范围为0.01~50000元');
            return;
        }

        var btn = $(this);
        btn.attr('disabled', true).addClass('layui-btn-disabled').html('<i class="fa fa-spinner fa-spin"></i> 提交中...');

        $.ajax({
            url: '/api/user/onlinepay/recharge/create',
            method: 'POST',
            data: { amount: selectedAmount, channel: selectedChannel },
            success: function(res){
                if(res.code === 0){
                    showPayDialog(res.data);
                } else {
                    layer.msg(res.message || '创建订单失败');
                }
            },
            error: function(){
                layer.msg('网络错误，请重试');
            },
            complete: function(){
                btn.removeAttr('disabled').removeClass('layui-btn-disabled').html('<i class="fa fa-shopping-cart"></i> 立即充值');
            }
        });
    });

    function showPayDialog(data){
        $('#rechargeForm').hide();
        $('#payDialog').show();
        $('#payAmount').text('¥' + selectedAmount.toFixed(2));
        $('#payStatus').removeClass('success').html('');

        if(data.pay_url && isHtmlForm(data.pay_url)){
            var formWin = window.open('', '_blank');
            if(formWin){
                formWin.document.write(data.pay_url);
                formWin.document.close();
            }
            $('#payTip').text('支付页面已在新窗口打开，完成支付后请返回此页面');
        } else if(data.pay_url && (selectedChannel === 'alipay' || selectedChannel === 'unionpay')){
            window.open(data.pay_url, '_blank');
            $('#payTip').text('支付页面已在新窗口打开，完成支付后请返回此页面');
        } else if(data.qr_code){
            var qrImgUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' + encodeURIComponent(data.qr_code);
            $('#payQr').html('<img src="' + qrImgUrl + '" alt="扫码支付">');
            $('#payTip').text('请使用' + (channelNames[selectedChannel] || '') + '扫码完成支付');
        } else if(data.pay_url){
            window.open(data.pay_url, '_blank');
            $('#payTip').text('支付页面已在新窗口打开，完成支付后请返回此页面');
        }

        startPolling(data.order_no);
    }

    function isHtmlForm(str){
        return str && str.indexOf('<form') !== -1 && str.indexOf('</form>') !== -1;
    }

    function startPolling(orderNo){
        if(pollTimer) clearInterval(pollTimer);
        pollTimer = setInterval(function(){
            $.get('/api/user/onlinepay/recharge/status', { order_no: orderNo }, function(res){
                if(res.code === 0 && res.data.status === 1){
                    clearInterval(pollTimer);
                    pollTimer = null;
                    showOrderInfo(res.data);
                }
            });
        }, 3000);
    }

    function showOrderInfo(data){
        var channelName = channelNames[data.channel] || data.channel || '';
        var paidAt = data.paid_at || '--';
        var createTime = data.create_time || '--';
        var displayAmount = data.real_amount ? parseFloat(data.real_amount).toFixed(2) : parseFloat(data.amount).toFixed(2);

        var html = '<div style="text-align:center;margin-bottom:20px;">';
        html += '<i class="fa fa-check-circle" style="font-size:48px;color:#16b777;"></i>';
        html += '<div style="font-size:18px;color:#16b777;font-weight:bold;margin-top:10px;">充值成功</div>';
        html += '</div>';
        html += '<div class="order-info">';
        html += '<div class="info-row"><span class="info-label">订单号</span><span class="info-value">' + data.order_no + '</span></div>';
        html += '<div class="info-row"><span class="info-label">充值金额</span><span class="info-value amount">¥' + displayAmount + '</span></div>';
        html += '<div class="info-row"><span class="info-label">支付方式</span><span class="info-value">' + channelName + '</span></div>';
        html += '<div class="info-row"><span class="info-label">支付时间</span><span class="info-value">' + paidAt + '</span></div>';
        html += '<div class="info-row"><span class="info-label">创建时间</span><span class="info-value">' + createTime + '</span></div>';
        html += '</div>';

        $('#payDialog').html(html + '<button class="layui-btn layui-btn-primary" id="btnBack2" style="margin-top:20px;"><i class="fa fa-arrow-left"></i> 返回充值</button>');
        $('#payDialog').show();

        $(document).on('click', '#btnBack2', function(){
            resetRecharge();
        });
    }

    function resetRecharge(){
        if(pollTimer){
            clearInterval(pollTimer);
            pollTimer = null;
        }
        $('#payDialog').html(
            '<div class="section-title">请完成支付</div>' +
            '<div class="pay-amount" id="payAmount"></div>' +
            '<div class="pay-qr" id="payQr"></div>' +
            '<div class="pay-tip" id="payTip">请使用手机扫码完成支付</div>' +
            '<div class="pay-status" id="payStatus"></div>' +
            '<button class="layui-btn layui-btn-primary" id="btnBack" style="margin-top:20px;"><i class="fa fa-arrow-left"></i> 返回充值</button>'
        ).hide();
        $('#rechargeForm').show();
        selectedAmount = 0;
        selectedChannel = '';
        $('.amount-item').removeClass('active');
        $('.channel-item').removeClass('active');
        $('.channel-item .channel-check').hide();
        $('#customAmount').val('');
        updateBtnState();
    }

    $('#btnBack').on('click', function(){
        resetRecharge();
    });
});
</script>
</body>
</html>
