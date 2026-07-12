<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <title>家园共育宠物园 - 登录</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/layui/css/layui.css') }}">
    <link rel="stylesheet" href="{{ asset('apps/cmspro.petgarden/css/animal-island.css') }}">
</head>
<body>
<div class="ai-login-page">
    <div class="ai-login-card">
        <div class="ai-login-logo">
            <span class="logo-icon">🐾</span>
            <h1>家园共育宠物园</h1>
            <p>和宝贝一起守护小动物</p>
        </div>

        <form id="login-form" onsubmit="return false;">
            <div class="ai-form-group">
                <label>用户名</label>
                <input type="text" name="username" placeholder="请输入用户名" autocomplete="username">
            </div>
            <div class="ai-form-group">
                <label>密码</label>
                <input type="password" name="password" placeholder="请输入密码" autocomplete="current-password">
            </div>
            <button type="button" class="ai-btn ai-btn-primary" id="login-btn">登 录</button>
            <a href="/pet/register" class="ai-link">还没有账号？立即注册</a>
        </form>
    </div>
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script>
    layui.use(['jquery', 'layer'], function() {
        var $ = layui.jquery;
        var layer = layui.layer;

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        });

        $('#login-btn').on('click', function() {
            var username = $('input[name="username"]').val();
            var password = $('input[name="password"]').val();

            if (!username) {
                layer.msg('请输入用户名', { icon: 0, time: 1500 });
                return;
            }
            if (!password) {
                layer.msg('请输入密码', { icon: 0, time: 1500 });
                return;
            }

            var btn = $(this);
            btn.prop('disabled', true).text('登录中...');

            $.ajax({
                url: '/pet/login',
                type: 'POST',
                dataType: 'json',
                contentType: 'application/json',
                data: JSON.stringify({ username: username, password: password }),
                success: function(res) {
                    if (res.code === 0) {
                        layer.msg('登录成功', { icon: 1, time: 1000 }, function() {
                            window.location.href = res.data.redirect;
                        });
                    } else {
                        layer.msg(res.message || '登录失败', { icon: 2, time: 1500 });
                        btn.prop('disabled', false).text('登 录');
                    }
                },
                error: function() {
                    layer.msg('请求失败', { icon: 2, time: 1500 });
                    btn.prop('disabled', false).text('登 录');
                }
            });
        });

        $('input[name="password"]').on('keydown', function(e) {
            if (e.keyCode === 13) {
                $('#login-btn').click();
            }
        });
    });
</script>
</body>
</html>
