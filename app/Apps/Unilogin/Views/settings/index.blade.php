<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>系统设置</title>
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
            <div class="layui-tab layui-tab-brief" lay-filter="settingTab">
                <ul class="layui-tab-title">
                    <li class="layui-this">基础设置</li>
                    <li>安全设置</li>
                </ul>
                <div class="layui-tab-content" style="padding:20px;">
                    <div class="layui-tab-item layui-show">
                        <form class="layui-form" lay-filter="basicForm">
                            <div class="layui-form-item">
                                <label class="layui-form-label">系统名称</label>
                                <div class="layui-input-block"><input type="text" name="system_name" placeholder="如 UniLogin 统一认证" class="layui-input" autocomplete="off"></div>
                            </div>
                        </form>
                    </div>
                    <div class="layui-tab-item">
                        <form class="layui-form" lay-filter="securityForm">
                            <div class="layui-form-item">
                                <label class="layui-form-label">开放注册</label>
                                <div class="layui-input-block"><input type="checkbox" name="open_register" lay-skin="switch" lay-text="开启|关闭"></div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">社交登录</label>
                                <div class="layui-input-block"><input type="checkbox" name="social_login" lay-skin="switch" lay-text="开启|关闭"></div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">双因素认证</label>
                                <div class="layui-input-block"><input type="checkbox" name="two_factor_auth" lay-skin="switch" lay-text="开启|关闭"></div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">最大登录尝试</label>
                                <div class="layui-input-inline" style="width:120px;"><input type="number" name="max_login_attempts" value="5" class="layui-input" autocomplete="off"></div>
                                <div class="layui-form-mid layui-word-aux">次</div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">锁定时长</label>
                                <div class="layui-input-inline" style="width:120px;"><input type="number" name="lockout_duration" value="30" class="layui-input" autocomplete="off"></div>
                                <div class="layui-form-mid layui-word-aux">分钟</div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">会话超时</label>
                                <div class="layui-input-inline" style="width:120px;"><input type="number" name="session_timeout" value="120" class="layui-input" autocomplete="off"></div>
                                <div class="layui-form-mid layui-word-aux">分钟</div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">密码最小长度</label>
                                <div class="layui-input-inline" style="width:120px;"><input type="number" name="password_min_length" value="8" class="layui-input" autocomplete="off"></div>
                                <div class="layui-form-mid layui-word-aux">位</div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">验证码</label>
                                <div class="layui-input-block"><input type="checkbox" name="captcha_enabled" lay-skin="switch" lay-text="开启|关闭"></div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <div style="padding:0 20px 20px;text-align:center;">
                <button class="layui-btn" id="btnSaveSettings"><i class="fa fa-save"></i> 保存设置</button>
                <button class="layui-btn layui-btn-normal" id="btnBackupSettings"><i class="fa fa-download"></i> 导出备份</button>
                <button class="layui-btn layui-btn-warm" id="btnResetSettings"><i class="fa fa-undo"></i> 重置</button>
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

    var settingsMap = {};

    $.get('/api/admin/unilogin/settings', function(res) {
        if (res.code === 0 && res.data) {
            var data = res.data;
            var basicVal = {};
            var securityVal = {};

            Object.keys(data).forEach(function(category) {
                var items = data[category];
                if (Array.isArray(items)) {
                    items.forEach(function(item) {
                        settingsMap[item.key] = item;
                        if (category === 'basic') {
                            basicVal[item.key] = item.value;
                        } else if (category === 'security') {
                            if (item.value === '1' || item.value === '0') {
                                securityVal[item.key] = item.value === '1';
                            } else {
                                securityVal[item.key] = item.value;
                            }
                        }
                    });
                }
            });

            form.val('basicForm', basicVal);
            form.val('securityForm', securityVal);
            form.render();
        }
    });

    $('#btnSaveSettings').on('click', function() {
        var basicData = form.val('basicForm');
        var securityData = form.val('securityForm');
        var settings = [];

        Object.keys(basicData).forEach(function(key) {
            settings.push({ key: key, value: String(basicData[key]), category: 'basic' });
        });

        Object.keys(securityData).forEach(function(key) {
            var val = securityData[key];
            if (typeof val === 'boolean') {
                val = val ? '1' : '0';
            } else {
                val = String(val);
            }
            settings.push({ key: key, value: val, category: 'security' });
        });

        $.ajax({ url:'/api/admin/unilogin/settings', type:'PUT', contentType:'application/json', data:JSON.stringify({settings: settings}),
            success: function(res) {
                if (res.code === 0) { layer.msg('设置保存成功', {icon:1}); }
                else { layer.msg(res.message, {icon:2}); }
            },
            error: function() { layer.msg('请求失败', {icon:2}); }
        });
    });

    $('#btnBackupSettings').on('click', function() {
        $.ajax({ url:'/api/admin/unilogin/settings/backup', type:'POST', dataType:'json',
            success: function(res) {
                if (res.code === 0) {
                    var blob = new Blob([JSON.stringify(res.data, null, 2)], {type: 'application/json'});
                    var url = URL.createObjectURL(blob);
                    var a = document.createElement('a');
                    a.href = url;
                    a.download = 'unilogin-settings-backup-' + new Date().toISOString().slice(0,10) + '.json';
                    a.click();
                    URL.revokeObjectURL(url);
                    layer.msg('备份导出成功', {icon:1});
                } else { layer.msg(res.message, {icon:2}); }
            },
            error: function() { layer.msg('请求失败', {icon:2}); }
        });
    });

    $('#btnResetSettings').on('click', function() {
        layer.confirm('重置将恢复所有设置为默认值，确定继续？', {icon:3}, function(idx) {
            layer.close(idx);
            $.ajax({ url:'/api/admin/unilogin/settings/reset', type:'POST', contentType:'application/json', data:JSON.stringify({category: 'all'}),
                success: function(res) {
                    if (res.code === 0) { layer.msg('设置已重置', {icon:1}, function(){ location.reload(); }); }
                    else { layer.msg(res.message, {icon:2}); }
                },
                error: function() { layer.msg('请求失败', {icon:2}); }
            });
        });
    });
});
</script>
</body>
</html>
