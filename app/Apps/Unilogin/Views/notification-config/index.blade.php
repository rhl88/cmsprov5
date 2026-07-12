<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>通知配置</title>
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
            <div class="layui-tab layui-tab-brief" lay-filter="configTab">
                <ul class="layui-tab-title">
                    <li class="layui-this">邮件配置</li>
                    <li>短信配置</li>
                </ul>
                <div class="layui-tab-content" style="padding:20px;">
                    <div class="layui-tab-item layui-show">
                        <form class="layui-form" lay-filter="emailForm">
                            <div class="layui-form-item">
                                <label class="layui-form-label">SMTP主机</label>
                                <div class="layui-input-block"><input type="text" name="smtp_host" placeholder="如 smtp.qq.com" class="layui-input" autocomplete="off"></div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">SMTP端口</label>
                                <div class="layui-input-inline" style="width:120px;"><input type="number" name="smtp_port" placeholder="465" class="layui-input" autocomplete="off"></div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">加密方式</label>
                                <div class="layui-input-inline" style="width:150px;">
                                    <select name="smtp_encryption">
                                        <option value="ssl">SSL</option>
                                        <option value="tls">TLS</option>
                                        <option value="none">无加密</option>
                                    </select>
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">用户名</label>
                                <div class="layui-input-block"><input type="text" name="smtp_username" placeholder="SMTP用户名" class="layui-input" autocomplete="off"></div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">密码</label>
                                <div class="layui-input-block"><input type="password" name="smtp_password" placeholder="SMTP密码" class="layui-input" autocomplete="off"></div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">发件人地址</label>
                                <div class="layui-input-block"><input type="text" name="from_address" placeholder="如 noreply@example.com" class="layui-input" autocomplete="off"></div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">发件人名称</label>
                                <div class="layui-input-block"><input type="text" name="from_name" placeholder="如 系统通知" class="layui-input" autocomplete="off"></div>
                            </div>
                            <div class="layui-form-item" style="margin-top:30px;">
                                <div class="layui-input-block">
                                    <button type="button" class="layui-btn" id="btnSaveEmail">保存邮件配置</button>
                                    <button type="button" class="layui-btn layui-btn-normal" id="btnTestEmail">测试发送</button>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="layui-tab-item">
                        <form class="layui-form" lay-filter="smsForm">
                            <div class="layui-form-item">
                                <label class="layui-form-label">网关类型</label>
                                <div class="layui-input-inline" style="width:180px;">
                                    <select name="gateway_type">
                                        <option value="">请选择</option>
                                        <option value="aliyun">阿里云短信</option>
                                        <option value="tencent">腾讯云短信</option>
                                        <option value="yunpian">云片短信</option>
                                    </select>
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">AccessKey</label>
                                <div class="layui-input-block"><input type="text" name="access_key" placeholder="AccessKey ID" class="layui-input" autocomplete="off"></div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">AccessSecret</label>
                                <div class="layui-input-block"><input type="password" name="access_secret" placeholder="AccessKey Secret" class="layui-input" autocomplete="off"></div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">签名</label>
                                <div class="layui-input-block"><input type="text" name="sign_name" placeholder="短信签名" class="layui-input" autocomplete="off"></div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">模板代码</label>
                                <div class="layui-input-block"><input type="text" name="template_code" placeholder="短信模板代码" class="layui-input" autocomplete="off"></div>
                            </div>
                            <div class="layui-form-item" style="margin-top:30px;">
                                <div class="layui-input-block">
                                    <button type="button" class="layui-btn" id="btnSaveSms">保存短信配置</button>
                                    <button type="button" class="layui-btn layui-btn-normal" id="btnTestSms">测试发送</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'jquery', 'layer', 'element'], function(){
    var form = layui.form,
        $ = layui.jquery,
        layer = layui.layer;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    $.get('/api/admin/unilogin/notification-config', function(res) {
        if (res.code === 0 && res.data) {
            var configs = res.data;
            if (configs.email && configs.email.config) {
                var ec = configs.email.config;
                form.val('emailForm', {
                    smtp_host: ec.smtp_host || '',
                    smtp_port: ec.smtp_port || '',
                    smtp_encryption: ec.smtp_encryption || 'ssl',
                    smtp_username: ec.smtp_username || '',
                    from_address: ec.from_address || '',
                    from_name: ec.from_name || ''
                });
            }
            if (configs.sms && configs.sms.config) {
                var sc = configs.sms.config;
                form.val('smsForm', {
                    gateway_type: sc.gateway_type || '',
                    access_key: sc.access_key || '',
                    sign_name: sc.sign_name || '',
                    template_code: sc.template_code || ''
                });
            }
            form.render();
        }
    });

    $('#btnSaveEmail').on('click', function() {
        var data = form.val('emailForm');
        $.ajax({ url:'/api/admin/unilogin/notification-config/email', type:'PUT', contentType:'application/json', data:JSON.stringify({config: data}),
            success: function(res) {
                if (res.code === 0) { layer.msg('邮件配置保存成功', {icon:1}); }
                else { layer.msg(res.message, {icon:2}); }
            },
            error: function() { layer.msg('请求失败', {icon:2}); }
        });
    });

    $('#btnTestEmail').on('click', function() {
        layer.prompt({ formType:0, title:'请输入测试邮箱地址', value:'' }, function(value, idx) {
            layer.close(idx);
            var loadIdx = layer.load();
            $.ajax({ url:'/api/admin/unilogin/notification-config/email/test', type:'POST', contentType:'application/json', data:JSON.stringify({recipient: value}),
                success: function(res) {
                    layer.close(loadIdx);
                    if (res.code === 0) { layer.msg('测试邮件发送成功', {icon:1}); }
                    else { layer.msg(res.message || '发送失败', {icon:2}); }
                },
                error: function() { layer.close(loadIdx); layer.msg('请求失败', {icon:2}); }
            });
        });
    });

    $('#btnSaveSms').on('click', function() {
        var data = form.val('smsForm');
        $.ajax({ url:'/api/admin/unilogin/notification-config/sms', type:'PUT', contentType:'application/json', data:JSON.stringify({config: data}),
            success: function(res) {
                if (res.code === 0) { layer.msg('短信配置保存成功', {icon:1}); }
                else { layer.msg(res.message, {icon:2}); }
            },
            error: function() { layer.msg('请求失败', {icon:2}); }
        });
    });

    $('#btnTestSms').on('click', function() {
        layer.prompt({ formType:0, title:'请输入测试手机号', value:'' }, function(value, idx) {
            layer.close(idx);
            var loadIdx = layer.load();
            $.ajax({ url:'/api/admin/unilogin/notification-config/sms/test', type:'POST', contentType:'application/json', data:JSON.stringify({recipient: value}),
                success: function(res) {
                    layer.close(loadIdx);
                    if (res.code === 0) { layer.msg('测试短信发送成功', {icon:1}); }
                    else { layer.msg(res.message || '发送失败', {icon:2}); }
                },
                error: function() { layer.close(loadIdx); layer.msg('请求失败', {icon:2}); }
            });
        });
    });
});
</script>
</body>
</html>
