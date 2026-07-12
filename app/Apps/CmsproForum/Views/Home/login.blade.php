@extends('cmspro.forum::layouts.home')

@section('title', '登录 - ' . ($forumTitle ?? '社区论坛'))

@section('breadcrumb')
    <a href="{{ forum_url() }}">首页</a>
    <span>/</span>
    <span>登录</span>
@endsection

@section('content')
    <div class="forum-auth-section">
        <div class="forum-auth-card">
            <div class="forum-auth-header">
                <h2 class="forum-auth-title">登录</h2>
                <p class="forum-auth-subtitle">登录后即可发帖和回复</p>
            </div>

            @if($errors->any())
                <div class="forum-alert forum-alert-error">
                    @foreach($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                    <button type="button" class="forum-alert-close" onclick="this.parentElement.remove()">×</button>
                </div>
            @endif

            <form action="{{ forum_url('login') }}" method="post" class="forum-auth-form">
                @csrf

                <div class="forum-form-group">
                    <label class="forum-form-label" for="account">用户名 / 邮箱</label>
                    <input type="text" name="account" id="account" class="forum-form-input" value="{{ old('account') }}" placeholder="请输入用户名或邮箱" required autofocus>
                </div>

                <div class="forum-form-group">
                    <label class="forum-form-label" for="password">密码</label>
                    <input type="password" name="password" id="password" class="forum-form-input" placeholder="请输入密码" required>
                </div>

                <div class="forum-form-group forum-form-row">
                    <label class="forum-form-checkbox">
                        <input type="checkbox" name="remember" value="1">
                        <span>记住我</span>
                    </label>
                </div>

                <div class="forum-form-actions">
                    <button type="submit" class="btn btn-primary btn-block">登录</button>
                </div>
            </form>

            <div class="forum-auth-footer">
                <p>还没有账号？<a href="{{ forum_url('register') }}{{ request()->filled('redirect') ? '?redirect=' . urlencode(request()->input('redirect')) : '' }}">立即注册</a></p>
            </div>
        </div>
    </div>
@endsection

@section('script')
<script>
(function() {
    var storageKey = 'forum_remember_auth';
    var saved = JSON.parse(localStorage.getItem(storageKey) || 'null');

    // 页面加载时：如有记住的账号密码，自动填充并勾选记住我
    if (saved && saved.account) {
        document.getElementById('account').value = saved.account;
        document.getElementById('password').value = saved.password || '';
        document.querySelector('[name="remember"]').checked = true;
    }

    // 表单提交时：根据是否勾选记住我来决定存储或清除
    document.querySelector('.forum-auth-form').addEventListener('submit', function() {
        var account = document.getElementById('account').value.trim();
        var password = document.getElementById('password').value;
        var remember = document.querySelector('[name="remember"]').checked;

        if (remember) {
            localStorage.setItem(storageKey, JSON.stringify({ account: account, password: password }));
        } else {
            localStorage.removeItem(storageKey);
        }
    });
})();
</script>
@endsection
