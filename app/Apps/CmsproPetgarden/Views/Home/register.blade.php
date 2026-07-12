<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <title>家园共育宠物园 - 注册</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/layui/css/layui.css') }}">
    <link rel="stylesheet" href="{{ asset('apps/cmspro.petgarden/css/animal-island.css') }}">
</head>
<body>
<div class="ai-login-page">
    <div class="ai-login-card">
        <div class="ai-login-logo">
            <span class="logo-icon">🐾</span>
            <h1>加入宠物园</h1>
            <p>选择你的角色，开启奇妙旅程</p>
        </div>

        <form id="register-form" onsubmit="return false;">
            <div class="ai-form-group">
                <label>我是...</label>
                <div class="ai-role-select">
                    <div class="ai-role-option" data-role="teacher">
                        <span class="role-icon">👩‍🏫</span>
                        <span class="role-name">老师</span>
                    </div>
                    <div class="ai-role-option" data-role="parent">
                        <span class="role-icon">👨‍👩‍👧</span>
                        <span class="role-name">家长</span>
                    </div>
                    <div class="ai-role-option" data-role="student">
                        <span class="role-icon">👦</span>
                        <span class="role-name">学生</span>
                    </div>
                </div>
                <input type="hidden" name="role" id="role-input">
            </div>
            <div class="ai-form-group">
                <label>姓名</label>
                <input type="text" name="name" placeholder="请输入真实姓名">
            </div>
            <div class="ai-form-group">
                <label>手机号</label>
                <input type="text" name="phone" placeholder="请输入手机号">
            </div>
            <div class="ai-form-group">
                <label>用户名</label>
                <input type="text" name="username" placeholder="请设置用户名" autocomplete="username">
            </div>
            <div class="ai-form-group">
                <label>密码</label>
                <input type="password" name="password" placeholder="请设置密码（至少6位）" autocomplete="new-password">
            </div>
            <div class="ai-form-group">
                <label>确认密码</label>
                <input type="password" name="password_confirmation" placeholder="请再次输入密码" autocomplete="new-password">
            </div>
            <button type="button" class="ai-btn ai-btn-secondary" id="register-btn">注 册</button>
            <a href="/pet" class="ai-link">已有账号？返回登录</a>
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

        // 角色选择
        $('.ai-role-option').on('click', function() {
            $('.ai-role-option').removeClass('active');
            $(this).addClass('active');
            $('#role-input').val($(this).data('role'));
        });

        $('#register-btn').on('click', function() {
            var role = $('#role-input').val();
            var name = $('input[name="name"]').val();
            var phone = $('input[name="phone"]').val();
            var username = $('input[name="username"]').val();
            var password = $('input[name="password"]').val();
            var passwordConfirmation = $('input[name="password_confirmation"]').val();

            if (!role) {
                layer.msg('请选择角色', { icon: 0, time: 1500 });
                return;
            }
            if (!name) {
                layer.msg('请输入姓名', { icon: 0, time: 1500 });
                return;
            }
            if (!username) {
                layer.msg('请输入用户名', { icon: 0, time: 1500 });
                return;
            }
            if (!password || password.length < 6) {
                layer.msg('密码至少6位', { icon: 0, time: 1500 });
                return;
            }
            if (password !== passwordConfirmation) {
                layer.msg('两次密码不一致', { icon: 0, time: 1500 });
                return;
            }

            var btn = $(this);
            btn.prop('disabled', true).text('注册中...');

            $.ajax({
                url: '/pet/register',
                type: 'POST',
                dataType: 'json',
                contentType: 'application/json',
                data: JSON.stringify({
                    role: role,
                    name: name,
                    phone: phone,
                    username: username,
                    password: password,
                    password_confirmation: passwordConfirmation
                }),
                success: function(res) {
                    if (res.code === 0) {
                        layer.msg('注册成功', { icon: 1, time: 1000 }, function() {
                            window.location.href = res.data.redirect;
                        });
                    } else {
                        layer.msg(res.message || '注册失败', { icon: 2, time: 1500 });
                        btn.prop('disabled', false).text('注 册');
                    }
                },
                error: function() {
                    layer.msg('请求失败', { icon: 2, time: 1500 });
                    btn.prop('disabled', false).text('注 册');
                }
            });
        });
    });
</script>
</body>
</html>
