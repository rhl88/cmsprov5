<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>支付设置</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<style>
    .layui-input-block {
        margin-left: 150px;
    }
    .layui-form-label {
        width: 120px;
    }
</style>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">支付设置</div>
        <div class="layui-card-body">
            <div class="layui-tab layui-tab-brief" lay-filter="paySettingTab">
                <ul class="layui-tab-title">
                    <li class="layui-this">全局设置</li>
                    <li>微信支付</li>
                    <li>支付宝</li>
                    <li>QQ钱包</li>
                    <li>银联支付</li>
                    <li>支付设置</li>
                </ul>
                <div class="layui-tab-content">
                    <div class="layui-tab-item layui-show">
                        <form class="layui-form" lay-filter="globalForm">
                            <div class="layui-form-item">
                                <label class="layui-form-label">SSL证书验证</label>
                                <div class="layui-input-block">
                                    <input type="checkbox" name="ssl_verify" lay-skin="switch" lay-text="开启|关闭" data-code="ssl_verify" data-type="switch">
                                    <div style="font-size:12px;color:#999;margin-top:4px;">是否验证微信支付服务器SSL证书。若报 cURL error 60 可关闭，或下载CA证书后保持开启</div>
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">CA证书路径</label>
                                <div class="layui-input-block">
                                    <input type="text" name="ssl_ca_path" class="layui-input" data-code="ssl_ca_path" placeholder="app/onlinepay/certs/cacert.pem">
                                    <div style="font-size:12px;color:#999;margin-top:4px;">相对于storage路径。下载证书后自动填入</div>
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">SSL检查</label>
                                <div class="layui-input-block">
                                    <button type="button" class="layui-btn layui-btn-sm" id="btnCheckSsl"><i class="fa fa-search"></i> 检查SSL证书</button>
                                    <button type="button" class="layui-btn layui-btn-sm layui-btn-normal" id="btnDownloadCa"><i class="fa fa-download"></i> 下载CA证书</button>
                                    <div id="sslCheckResult" style="font-size:13px;margin-top:8px;color:#666;"></div>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="layui-tab-item">
                        <form class="layui-form" lay-filter="wechatForm">
                            <div class="layui-form-item">
                                <label class="layui-form-label">商户号</label>
                                <div class="layui-input-block">
                                    <input type="text" name="wechat_mch_id" class="layui-input" data-code="wechat_mch_id">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">应用ID</label>
                                <div class="layui-input-block">
                                    <input type="text" name="wechat_app_id" class="layui-input" data-code="wechat_app_id">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">APIv3密钥</label>
                                <div class="layui-input-block">
                                    <input type="text" name="wechat_api_v3_key" class="layui-input" data-code="wechat_api_v3_key">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">商户证书序列号</label>
                                <div class="layui-input-block">
                                    <input type="text" name="wechat_merchant_cert_serial_no" class="layui-input" data-code="wechat_merchant_cert_serial_no">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">商户私钥路径</label>
                                <div class="layui-input-block">
                                    <input type="text" name="wechat_merchant_private_key_path" class="layui-input" data-code="wechat_merchant_private_key_path">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">公众号AppID</label>
                                <div class="layui-input-block">
                                    <input type="text" name="wechat_mp_app_id" class="layui-input" data-code="wechat_mp_app_id">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">公众号AppSecret</label>
                                <div class="layui-input-block">
                                    <input type="text" name="wechat_mp_app_secret" class="layui-input" data-code="wechat_mp_app_secret">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">小程序AppID</label>
                                <div class="layui-input-block">
                                    <input type="text" name="wechat_miniapp_app_id" class="layui-input" data-code="wechat_miniapp_app_id">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">小程序AppSecret</label>
                                <div class="layui-input-block">
                                    <input type="text" name="wechat_miniapp_app_secret" class="layui-input" data-code="wechat_miniapp_app_secret">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">微信支付公钥ID</label>
                                <div class="layui-input-block">
                                    <input type="text" name="wechat_public_key_id" class="layui-input" data-code="wechat_public_key_id">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">微信支付公钥路径</label>
                                <div class="layui-input-block">
                                    <input type="text" name="wechat_public_key_path" class="layui-input" data-code="wechat_public_key_path">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">回调地址</label>
                                <div class="layui-input-block">
                                    <input type="text" name="wechat_notify_url" class="layui-input" data-code="wechat_notify_url">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">启用</label>
                                <div class="layui-input-block">
                                    <input type="checkbox" name="wechat_enabled" lay-skin="switch" lay-text="开启|关闭" data-code="wechat_enabled" data-type="switch">
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="layui-tab-item">
                        <form class="layui-form" lay-filter="alipayForm">
                            <div class="layui-form-item">
                                <label class="layui-form-label">应用ID</label>
                                <div class="layui-input-block">
                                    <input type="text" name="alipay_app_id" class="layui-input" data-code="alipay_app_id">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">应用私钥</label>
                                <div class="layui-input-block">
                                    <textarea name="alipay_merchant_private_key" class="layui-textarea" data-code="alipay_merchant_private_key"></textarea>
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">支付宝公钥</label>
                                <div class="layui-input-block">
                                    <textarea name="alipay_public_key" class="layui-textarea" data-code="alipay_public_key"></textarea>
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">异步通知地址</label>
                                <div class="layui-input-block">
                                    <input type="text" name="alipay_notify_url" class="layui-input" data-code="alipay_notify_url">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">同步跳转地址</label>
                                <div class="layui-input-block">
                                    <input type="text" name="alipay_return_url" class="layui-input" data-code="alipay_return_url">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">沙箱模式</label>
                                <div class="layui-input-block">
                                    <input type="checkbox" name="alipay_sandbox" lay-skin="switch" lay-text="开启|关闭" data-code="alipay_sandbox" data-type="switch">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">启用</label>
                                <div class="layui-input-block">
                                    <input type="checkbox" name="alipay_enabled" lay-skin="switch" lay-text="开启|关闭" data-code="alipay_enabled" data-type="switch">
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="layui-tab-item">
                        <form class="layui-form" lay-filter="qqpayForm">
                            <div class="layui-form-item">
                                <label class="layui-form-label">应用ID</label>
                                <div class="layui-input-block">
                                    <input type="text" name="qqpay_app_id" class="layui-input" data-code="qqpay_app_id">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">商户号</label>
                                <div class="layui-input-block">
                                    <input type="text" name="qqpay_mch_id" class="layui-input" data-code="qqpay_mch_id">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">API密钥</label>
                                <div class="layui-input-block">
                                    <input type="text" name="qqpay_api_key" class="layui-input" data-code="qqpay_api_key">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">操作员密码</label>
                                <div class="layui-input-block">
                                    <input type="text" name="qqpay_op_user_passwd" class="layui-input" data-code="qqpay_op_user_passwd">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">回调地址</label>
                                <div class="layui-input-block">
                                    <input type="text" name="qqpay_notify_url" class="layui-input" data-code="qqpay_notify_url">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">启用</label>
                                <div class="layui-input-block">
                                    <input type="checkbox" name="qqpay_enabled" lay-skin="switch" lay-text="开启|关闭" data-code="qqpay_enabled" data-type="switch">
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="layui-tab-item">
                        <form class="layui-form" lay-filter="unionpayForm">
                            <div class="layui-form-item">
                                <label class="layui-form-label">商户号</label>
                                <div class="layui-input-block">
                                    <input type="text" name="unionpay_mer_id" class="layui-input" data-code="unionpay_mer_id">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">证书ID</label>
                                <div class="layui-input-block">
                                    <input type="text" name="unionpay_cert_id" class="layui-input" data-code="unionpay_cert_id">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">签名私钥路径</label>
                                <div class="layui-input-block">
                                    <input type="text" name="unionpay_private_key_path" class="layui-input" data-code="unionpay_private_key_path">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">验签公钥路径</label>
                                <div class="layui-input-block">
                                    <input type="text" name="unionpay_public_key_path" class="layui-input" data-code="unionpay_public_key_path">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">异步通知地址</label>
                                <div class="layui-input-block">
                                    <input type="text" name="unionpay_notify_url" class="layui-input" data-code="unionpay_notify_url">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">前台跳转地址</label>
                                <div class="layui-input-block">
                                    <input type="text" name="unionpay_front_url" class="layui-input" data-code="unionpay_front_url">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">沙箱模式</label>
                                <div class="layui-input-block">
                                    <input type="checkbox" name="unionpay_sandbox" lay-skin="switch" lay-text="开启|关闭" data-code="unionpay_sandbox" data-type="switch">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">启用</label>
                                <div class="layui-input-block">
                                    <input type="checkbox" name="unionpay_enabled" lay-skin="switch" lay-text="开启|关闭" data-code="unionpay_enabled" data-type="switch">
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="layui-tab-item">
                        <form class="layui-form" lay-filter="commonForm">
                            <div class="layui-form-item">
                                <label class="layui-form-label">订单号前缀</label>
                                <div class="layui-input-block">
                                    <input type="text" name="order_prefix" class="layui-input" data-code="order_prefix">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">订单超时(分钟)</label>
                                <div class="layui-input-block">
                                    <input type="number" name="order_timeout" class="layui-input" data-code="order_timeout">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">通知最大重试次数</label>
                                <div class="layui-input-block">
                                    <input type="number" name="notify_max_retry" class="layui-input" data-code="notify_max_retry">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">允许用户申请退款</label>
                                <div class="layui-input-block">
                                    <input type="checkbox" name="user_refund_enabled" lay-skin="switch" lay-text="开启|关闭" data-code="user_refund_enabled" data-type="switch">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">退款需要审核</label>
                                <div class="layui-input-block">
                                    <input type="checkbox" name="refund_review_enabled" lay-skin="switch" lay-text="开启|关闭" data-code="refund_review_enabled" data-type="switch">
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">API签名密钥</label>
                                <div class="layui-input-block">
                                    <input type="text" name="api_secret" class="layui-input" data-code="api_secret">
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <div style="text-align:right;margin-top:18px;">
                <button type="button" class="layui-btn" id="btnSaveSetting"><i class="fa fa-check"></i> 保存</button>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'jquery'], function(){
    var form = layui.form;
    var $ = layui.jquery;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    // 加载配置
    $.get('/admin/onlinepay/api/settings', function(res){
        if (res.code === 0) {
            var d = res.data;
            var tips = res.tips || {};
            $('[data-code]').each(function(){
                var code = $(this).data('code');
                var type = $(this).data('type');
                if (type === 'switch') {
                    $(this).prop('checked', d[code] === '1');
                } else {
                    $(this).val(d[code] || '');
                }
                // 在表单项下方显示 manifest.json 的 tips 提示
                if (tips[code]) {
                    var $block = $(this).closest('.layui-input-block');
                    if ($block && $block.find('.config-tips').length === 0) {
                        $block.append('<div class="config-tips" style="font-size:12px;color:#999;margin-top:4px;line-height:1.5;">' + tips[code] + '</div>');
                    }
                }
            });
            form.render();
        }
    });

    // 保存配置
    $('#btnSaveSetting').on('click', function(){
        var formData = {};
        $('[data-code]').each(function(){
            var code = $(this).data('code');
            var type = $(this).data('type');
            if (type === 'switch') {
                formData[code] = $(this).prop('checked') ? '1' : '0';
            } else {
                formData[code] = $(this).val();
            }
        });

        var loadIdx = layer.load(2);
        $.ajax({
            url: '/admin/onlinepay/api/settings',
            type: 'PUT',
            dataType: 'json',
            contentType: 'application/json',
            data: JSON.stringify(formData),
            success: function(res){
                layer.close(loadIdx);
                if (res.code === 0) {
                    layer.msg('设置保存成功', {icon: 1});
                } else {
                    layer.msg(res.message || '保存失败', {icon: 2});
                }
            },
            error: function(){
                layer.close(loadIdx);
                layer.msg('请求失败', {icon: 2});
            }
        });
    });

    // SSL 证书检查
    $('#btnCheckSsl').on('click', function(){
        var loadIdx = layer.load(2);
        $.get('/admin/onlinepay/api/settings/check-ssl', function(res){
            layer.close(loadIdx);
            if (res.code === 0) {
                var d = res.data;
                var color = d.status === 'ok' ? '#16b777' : (d.status === 'disabled' ? '#ffb800' : '#ff5722');
                var html = '<div style="color:' + color + ';font-weight:600;margin-bottom:6px;">' + d.message + '</div>';
                html += '<div style="font-size:12px;color:#999;line-height:1.8;">';
                html += 'curl.cainfo: ' + (d.curl_cainfo || '未配置') + '<br>';
                html += 'openssl.cafile: ' + (d.openssl_cafile || '未配置') + '<br>';
                html += 'CA文件存在: ' + (d.ca_file_exists ? '是' : '否') + '<br>';
                html += '当前SSL验证: ' + (d.ssl_verify === '1' ? '开启' : '关闭') + '<br>';
                html += 'CA路径: ' + (d.ssl_ca_path || '未配置');
                html += '</div>';
                $('#sslCheckResult').html(html);
            } else {
                layer.msg(res.message || '检查失败', {icon: 2});
            }
        }).fail(function(){
            layer.close(loadIdx);
            layer.msg('请求失败', {icon: 2});
        });
    });

    // 下载 CA 证书
    $('#btnDownloadCa').on('click', function(){
        var loadIdx = layer.load(2);
        $.post('/admin/onlinepay/api/settings/download-ca', function(res){
            layer.close(loadIdx);
            if (res.code === 0) {
                layer.msg('CA证书下载成功', {icon: 1});
                // 自动填入路径
                $('input[data-code="ssl_ca_path"]').val(res.data.path);
                // 刷新检查结果
                $('#btnCheckSsl').trigger('click');
            } else {
                layer.msg(res.message || '下载失败', {icon: 2});
            }
        }).fail(function(){
            layer.close(loadIdx);
            layer.msg('请求失败', {icon: 2});
        });
    });
});
</script>
</body>
</html>
