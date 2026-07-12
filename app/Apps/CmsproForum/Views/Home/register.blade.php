@extends('cmspro.forum::layouts.home')

@section('title', '注册 - ' . ($forumTitle ?? '社区论坛'))

@section('breadcrumb')
    <a href="{{ forum_url() }}">首页</a>
    <span>/</span>
    <span>注册</span>
@endsection

@section('content')
    <div class="forum-auth-section">
        <div class="forum-auth-card">
            <div class="forum-auth-header">
                <h2 class="forum-auth-title">注册</h2>
                <p class="forum-auth-subtitle">注册账号，加入社区</p>
            </div>

            @if($errors->any())
                <div class="forum-alert forum-alert-error">
                    @foreach($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                    <button type="button" class="forum-alert-close" onclick="this.parentElement.remove()">×</button>
                </div>
            @endif

            <form action="{{ forum_url('register') }}{{ request()->filled('redirect') ? '?redirect=' . urlencode(request()->input('redirect')) : '' }}" method="post" class="forum-auth-form">
                @csrf

                <div class="forum-form-group">
                    <label class="forum-form-label" for="username">用户名 <span class="forum-required">*</span></label>
                    <input type="text" name="username" id="username" class="forum-form-input" value="{{ old('username') }}" placeholder="请输入用户名（3-30个字符）" minlength="3" maxlength="30" required autofocus>
                </div>

                <div class="forum-form-group">
                    <label class="forum-form-label" for="email">邮箱 <span class="forum-required">*</span></label>
                    <input type="email" name="email" id="email" class="forum-form-input" value="{{ old('email') }}" placeholder="请输入邮箱地址" required>
                </div>

                <div class="forum-form-group">
                    <label class="forum-form-label" for="nickname">昵称</label>
                    <input type="text" name="nickname" id="nickname" class="forum-form-input" value="{{ old('nickname') }}" placeholder="请输入昵称（不填则使用用户名）" maxlength="50">
                </div>

                <div class="forum-form-group">
                    <label class="forum-form-label" for="password">密码 <span class="forum-required">*</span></label>
                    <input type="password" name="password" id="password" class="forum-form-input" placeholder="请输入密码（至少6位）" minlength="6" required>
                </div>

                <div class="forum-form-group">
                    <label class="forum-form-label" for="password_confirmation">确认密码 <span class="forum-required">*</span></label>
                    <input type="password" name="password_confirmation" id="password_confirmation" class="forum-form-input" placeholder="请再次输入密码" minlength="6" required>
                </div>

                <div class="forum-form-actions">
                    <button type="submit" class="btn btn-primary btn-block">注册</button>
                </div>
            </form>

            <div class="forum-auth-footer">
                <p>已有账号？<a href="{{ forum_url('login') }}{{ request()->filled('redirect') ? '?redirect=' . urlencode(request()->input('redirect')) : '' }}">立即登录</a></p>
            </div>
        </div>
    </div>
@endsection

@section('sidebar')
@endsection
