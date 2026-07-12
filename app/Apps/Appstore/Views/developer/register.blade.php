<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>开发者注册</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 30px 0; }
        .register-card { background: #fff; border-radius: 8px; box-shadow: 0 10px 40px rgba(0,0,0,0.2); width: 480px; padding: 40px 35px; max-height: 90vh; overflow-y: auto; }
        .register-card .title { text-align: center; margin-bottom: 25px; }
        .register-card .title h2 { font-size: 22px; color: #333; margin-bottom: 6px; }
        .register-card .title p { font-size: 13px; color: #999; }
        .register-card .layui-form-item { margin-bottom: 16px; }
        .register-card .layui-form-label { width: 90px; }
        .register-card .layui-input-block { margin-left: 120px; }
        .register-card .section-title { font-size: 14px; font-weight: 600; color: #333; border-left: 3px solid #667eea; padding-left: 10px; margin: 20px 0 15px; }
        .register-card .btn-register { width: 100%; height: 44px; line-height: 44px; font-size: 16px; border-radius: 4px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; }
        .register-card .footer { text-align: center; margin-top: 20px; font-size: 13px; color: #999; }
        .register-card .footer a { color: #667eea; }
    </style>
</head>
<body>
<div class="register-card">
    <div class="title">
        <h2><i class="fa fa-code" style="margin-right:8px;"></i>开发者注册</h2>
        <p>创建您的开发者账号</p>
    </div>
    <form class="layui-form" lay-filter="registerForm">
        <div class="section-title">账号信息</div>
        <div class="layui-form-item">
            <label class="layui-form-label"><span style="color:red;">*</span> 开发者标识</label>
            <div class="layui-input-block">
                <input type="text" name="username" lay-verify="required" lay-reqtext="请输入开发者标识" placeholder="小写字母开头，仅允许小写字母和数字，如 cmspro" class="layui-input" autocomplete="off">
                <div style="font-size:12px;color:#999;margin-top:4px;">用于应用命名前缀，如 cmspro.blog 中的 cmspro</div>
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label"><span style="color:red;">*</span> 邮箱</label>
            <div class="layui-input-block">
                <input type="email" name="email" lay-verify="required|email" lay-reqtext="请输入邮箱" placeholder="请输入邮箱地址" class="layui-input" autocomplete="off">
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label"><span style="color:red;">*</span> 密码</label>
            <div class="layui-input-block">
                <input type="password" name="password" lay-verify="required" lay-reqtext="请输入密码" placeholder="请输入密码（至少6位）" class="layui-input" autocomplete="off">
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label"><span style="color:red;">*</span> 确认密码</label>
            <div class="layui-input-block">
                <input type="password" name="password_confirmation" lay-verify="required" lay-reqtext="请确认密码" placeholder="请再次输入密码" class="layui-input" autocomplete="off">
            </div>
        </div>
        <div class="section-title">个人信息（可选）</div>
        <div class="layui-form-item">
            <label class="layui-form-label">真实姓名</label>
            <div class="layui-input-block">
                <input type="text" name="real_name" placeholder="请输入真实姓名" class="layui-input" autocomplete="off">
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">手机号</label>
            <div class="layui-input-block">
                <input type="text" name="phone" placeholder="请输入手机号" class="layui-input" autocomplete="off">
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">公司名</label>
            <div class="layui-input-block">
                <input type="text" name="company" placeholder="请输入公司名称" class="layui-input" autocomplete="off">
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">公司网址</label>
            <div class="layui-input-block">
                <input type="text" name="url" placeholder="请输入公司网站地址，如 https://example.com" class="layui-input" autocomplete="off">
            </div>
        </div>
        <div class="layui-form-item" style="margin-top:25px;">
            <button type="button" class="layui-btn btn-register" lay-submit lay-filter="btnRegister">注 册</button>
        </div>
    </form>
    <div class="footer">
        已有账号？<a href="/market/developer/login">立即登录</a>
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

    form.on('submit(btnRegister)', function(data){
        var postData = data.field;
        if(postData.password !== postData.password_confirmation){
            layer.msg('两次输入的密码不一致', {icon:2});
            return false;
        }
        var loadIdx = layer.load();
        $.ajax({
            url: '/market/developer/register',
            type: 'POST',
            data: postData,
            dataType: 'json',
            success: function(res){
                layer.close(loadIdx);
                if(res.code === 0){
                    layer.msg('注册成功', {icon:1}, function(){
                        window.location.href = '/market/developer/apps';
                    });
                } else {
                    layer.msg(res.message || '注册失败', {icon:2});
                }
            },
            error: function(){
                layer.close(loadIdx);
                layer.msg('请求失败', {icon:2});
            }
        });
        return false;
    });

    $(document).on('keydown', '.register-card input', function(e) {
        if (e.keyCode === 13) {
            $('.btn-register').trigger('click');
        }
    });
});
</script>
</body>
</html>
