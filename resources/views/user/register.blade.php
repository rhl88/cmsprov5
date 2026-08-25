@extends('layouts.auth')

@section('title', '用户注册')

@push('styles')
<link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
<link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
<link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
<link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
<link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
<link rel="stylesheet" href="{{ asset('Admin/css/other/login.css') }}">
<style>
.code-input-group { display: flex; align-items: center; }
.code-input-group .layui-input { flex: 1; border-top-right-radius: 0; border-bottom-right-radius: 0; }
.send-code-btn { width: 110px; height: 38px; line-height: 38px; border-top-left-radius: 0; border-bottom-left-radius: 0; cursor: pointer; font-size: 13px; text-align: center; white-space: nowrap; }
.send-code-btn.disabled { cursor: not-allowed; opacity: 0.6; }
</style>
@endpush

@section('content')
<div class="login-page">
    <div class="layui-row">
        <div class="layui-col-sm6 login-bg">
            <img class="login-bg-img" src="{{ asset('Admin/images/banner.png') }}" alt="">
        </div>
        <div class="layui-col-sm6 login-form">
            <div class="layui-form" lay-filter="form-submit">
                <div class="form-center">
                    <div class="form-center-box">
                        <div class="top-log-title">
                            <img class="top-log" src="{{ asset('Admin/images/logo.png') }}" alt="CMSPRO">
                            <span>用户中心</span>
                        </div>
                        <div class="top-desc">创建新账号</div>
                        @if($errors->any())
                        <div style="margin-top: 15px; padding: 10px; background: #fef0f0; border: 1px solid #fbc4c4; border-radius: 4px; color: #f56c6c; font-size: 13px;">
                            {{ $errors->first() }}
                        </div>
                        @endif
                        @if(session('success'))
                        <div style="margin-top: 15px; padding: 10px; background: #f0f9eb; border: 1px solid #b3e19d; border-radius: 4px; color: #67c23a; font-size: 13px;">
                            {{ session('success') }}
                        </div>
                        @endif
                        <div style="margin-top: 30px;">
                            <form method="POST">
                                @csrf
                                <div class="layui-form-item">
                                    <div class="layui-input-wrap">
                                        <div class="layui-input-prefix">
                                            <i class="layui-icon layui-icon-username"></i>
                                        </div>
                                        <input name="username" value="{{ old('username') }}" lay-verify="required" placeholder="用户名（字母、数字、下划线）" autocomplete="off" class="layui-input" lay-reqText="用户名不能为空">
                                    </div>
                                </div>
                                <div class="layui-form-item">
                                    <div class="layui-input-wrap">
                                        <div class="layui-input-prefix">
                                            <i class="fa fa-envelope"></i>
                                        </div>
                                        <input type="email" name="email" id="emailInput" value="{{ old('email') }}" placeholder="邮箱地址（必填）" autocomplete="off" class="layui-input">
                                    </div>
                                </div>
                                @if($mailConfigured)
                                <div class="layui-form-item">
                                    <div class="code-input-group">
                                        <input type="text" name="email_code" placeholder="邮箱验证码" autocomplete="off" class="layui-input" maxlength="6" style="letter-spacing: 4px;" lay-reqText="验证码不能为空">
                                        <button type="button" id="sendCodeBtn" class="layui-btn layui-btn-primary send-code-btn" onclick="sendRegisterCode()">获取验证码</button>
                                    </div>
                                </div>
                                @endif
                                <div class="layui-form-item">
                                    <div class="layui-input-wrap">
                                        <div class="layui-input-prefix">
                                            <i class="fa fa-mobile"></i>
                                        </div>
                                        <input type="text" name="phone" value="{{ old('phone') }}" placeholder="手机号（选填）" autocomplete="off" class="layui-input">
                                    </div>
                                </div>
                                <div class="layui-form-item">
                                    <div class="layui-input-wrap">
                                        <div class="layui-input-prefix">
                                            <i class="layui-icon layui-icon-password"></i>
                                        </div>
                                        <input type="password" name="password" lay-verify="required" placeholder="密码（6-20位）" autocomplete="off" class="layui-input" lay-affix="eye" lay-reqText="密码不能为空">
                                    </div>
                                </div>
                                <div class="layui-form-item">
                                    <div class="layui-input-wrap">
                                        <div class="layui-input-prefix">
                                            <i class="layui-icon layui-icon-password"></i>
                                        </div>
                                        <input type="password" name="password_confirmation" lay-verify="required" placeholder="确认密码" autocomplete="off" class="layui-input" lay-affix="eye" lay-reqText="确认密码不能为空">
                                    </div>
                                </div>
                                <div class="login-btn">
                                    <button id="registerButton" type="submit" lay-submit lay-filter="register" class="layui-btn login">立即注册</button>
                                </div>
                                <div style="text-align: center; margin-top: 12px;">
                                    已有账号？<a href="{{ url('/user/login') }}" style="color: #16b777;">去登录</a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['toast', 'form', 'jquery', 'button'], function() {
    var toast = layui.toast;
    var form = layui.form;
    var $ = layui.jquery;
    var button = layui.button;

    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        }
    });

    // 从统一响应结构提取用户可读的错误信息：优先取 data 中的字段校验错误明细，否则回落 message
    function extractError(res) {
        if (res && res.data && typeof res.data === 'object') {
            for (var key in res.data) {
                if (Array.isArray(res.data[key]) && res.data[key].length) {
                    return res.data[key][0];
                }
                if (typeof res.data[key] === 'string' && res.data[key]) {
                    return res.data[key];
                }
            }
        }
        return (res && res.message) ? res.message : '请求失败';
    }

    $(document).keypress(function(e) {
        if (e.which == 13) {
            $("#registerButton").click();
        }
    });

    // 发送注册邮箱验证码
    function sendRegisterCode() {
        var email = $('#emailInput').val();
        if (!email) {
            toast.error({ title: '请先填写邮箱地址' });
            return;
        }
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            toast.error({ title: '邮箱格式不正确' });
            return;
        }

        var btn = $('#sendCodeBtn');
        if (btn.hasClass('disabled')) {
            return;
        }
        btn.text('发送中...').addClass('disabled');

        $.ajax({
            url: '/api/user/register/email-code',
            type: 'POST',
            dataType: 'json',
            contentType: 'application/json',
            data: JSON.stringify({ email: email }),
            success: function(res) {
                if (res.code === 0) {
                    toast.success({ title: res.message || '验证码已发送' });
                    startCountdown(btn);
                } else {
                    toast.error({ title: extractError(res) });
                    btn.text('获取验证码').removeClass('disabled');
                }
            },
            error: function(xhr) {
                toast.error({ title: extractError(xhr.responseJSON) });
                btn.text('获取验证码').removeClass('disabled');
            }
        });
    }

    window.sendRegisterCode = sendRegisterCode;

    function startCountdown(btn) {
        var seconds = 60;
        btn.addClass('disabled');
        var timer = setInterval(function() {
            seconds--;
            btn.text(seconds + 's 后重发');
            if (seconds <= 0) {
                clearInterval(timer);
                btn.text('获取验证码').removeClass('disabled');
            }
        }, 1000);
    }

    form.on('submit(register)', function(data) {
        button.load({
            elem: '#registerButton',
            text: '注册中...',
            time: 10000
        });
        $.ajax({
            url: '/api/user/register',
            type: 'POST',
            dataType: 'json',
            contentType: 'application/json',
            data: JSON.stringify(data.field),
            success: function(res) {
                if (res.code === 0) {
                    toast.success({ title: res.message || '注册成功' });
                    // toast 组件不支持回调，延时后跳转用户中心
                    setTimeout(function() {
                        window.location.href = '{{ url('/user/') }}';
                    }, 1500);
                } else {
                    toast.error({ title: extractError(res) });
                    button.stop('#registerButton');
                }
            },
            error: function(xhr) {
                toast.error({ title: extractError(xhr.responseJSON) });
                button.stop('#registerButton');
            }
        });
        return false;
    });
});
</script>
@endpush
