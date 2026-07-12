<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>开发者登录</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .login-card { background: #fff; border-radius: 8px; box-shadow: 0 10px 40px rgba(0,0,0,0.2); width: 400px; padding: 40px 35px; }
        .login-card .title { text-align: center; margin-bottom: 30px; }
        .login-card .title h2 { font-size: 22px; color: #333; margin-bottom: 6px; }
        .login-card .title p { font-size: 13px; color: #999; }
        .login-card .layui-form-item { margin-bottom: 20px; }
        .login-card .layui-form-label { display: none; }
        .login-card .layui-input-block { margin-left: 0; }
        .login-card .layui-input { height: 44px; line-height: 44px; border-radius: 4px; padding-left: 40px; }
        .login-card .input-wrap { position: relative; }
        .login-card .input-wrap i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #999; font-size: 16px; z-index: 1; }
        .login-card .btn-login { width: 100%; height: 44px; line-height: 44px; font-size: 16px; border-radius: 4px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; }
        .login-card .footer { text-align: center; margin-top: 20px; font-size: 13px; color: #999; }
        .login-card .footer a { color: #667eea; }
    </style>
</head>
<body>
<div class="login-card">
    <div class="title">
        <h2><i class="fa fa-code" style="margin-right:8px;"></i>开发者中心</h2>
        <p>登录您的开发者账号</p>
    </div>
    <form class="layui-form" lay-filter="loginForm">
        <div class="layui-form-item">
            <div class="input-wrap">
                <i class="fa fa-user"></i>
                <input type="text" name="username" lay-verify="required" lay-reqtext="请输入开发者标识" placeholder="开发者" class="layui-input" autocomplete="off">
            </div>
        </div>
        <div class="layui-form-item">
            <div class="input-wrap">
                <i class="fa fa-lock"></i>
                <input type="password" name="password" lay-verify="required" lay-reqtext="请输入密码" placeholder="密码" class="layui-input" autocomplete="off">
            </div>
        </div>
        <div class="layui-form-item">
            <button type="button" class="layui-btn btn-login" lay-submit lay-filter="btnLogin">登 录</button>
        </div>
    </form>
    <div class="footer">
        还没有账号？<a href="/market/developer/register">立即注册</a>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'jquery', 'layer'], function(){
    var form = layui.form,
        $ = layui.jquery,
        layer = layui.layer;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    form.on('submit(btnLogin)', function(data){
        var loadIdx = layer.load();
        $.ajax({
            url: '/market/developer/login',
            type: 'POST',
            data: data.field,
            dataType: 'json',
            success: function(res){
                layer.close(loadIdx);
                if(res.code === 0){
                    layer.msg('登录成功', {icon:1}, function(){
                        window.location.href = '/market/developer/apps';
                    });
                } else {
                    layer.msg(res.message || '登录失败', {icon:2});
                }
            },
            error: function(){
                layer.close(loadIdx);
                layer.msg('请求失败', {icon:2});
            }
        });
        return false;
    });

    $(document).on('keydown', '.login-card input', function(e) {
        if (e.keyCode === 13) {
            $('.btn-login').trigger('click');
        }
    });
});
</script>
</body>
</html>
