<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <title>@yield('title', '名医预约') - Powered by CMSPRO</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}" type="images/x-icon">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'PingFang SC', 'Hiragino Sans GB', 'Microsoft YaHei', sans-serif; background: #f5f5f5; color: #333; font-size: 14px; line-height: 1.6; }
        a { color: #1e9fff; text-decoration: none; }
        img { max-width: 100%; }

        /* 顶部导航 */
        .appt-header {
            position: fixed; top: 0; left: 0; right: 0; z-index: 100;
            background: #fff; border-bottom: 1px solid #e8e8e8;
            height: 50px; display: flex; align-items: center; padding: 0 15px;
        }
        .appt-header-logo { font-size: 18px; font-weight: bold; color: #1e9fff; }
        .appt-header-nav { display: flex; margin-left: 30px; gap: 20px; }
        .appt-header-nav a { color: #666; font-size: 15px; padding: 15px 0; }
        .appt-header-nav a.active, .appt-header-nav a:hover { color: #1e9fff; }
        .appt-header-right { margin-left: auto; display: flex; align-items: center; gap: 15px; }
        .appt-header-right .btn-login { color: #1e9fff; border: 1px solid #1e9fff; padding: 4px 12px; border-radius: 4px; font-size: 13px; }
        .appt-header-right .btn-register { background: #1e9fff; color: #fff; padding: 4px 12px; border-radius: 4px; font-size: 13px; }
        .appt-header-right .user-name { color: #333; font-size: 14px; }

        /* 内容区域 */
        .appt-main { padding-top: 50px; padding-bottom: 60px; min-height: 100vh; }
        .appt-container { max-width: 1200px; margin: 0 auto; padding: 15px; }

        /* 底部栏 */
        .appt-footer {
            position: fixed; bottom: 0; left: 0; right: 0; z-index: 100;
            background: #fff; border-top: 1px solid #e8e8e8;
            display: flex; height: 50px;
        }
        .appt-footer-item {
            flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center;
            color: #999; font-size: 11px; text-decoration: none;
        }
        .appt-footer-item.active { color: #1e9fff; }
        .appt-footer-item svg { width: 22px; height: 22px; margin-bottom: 2px; }

        /* 通用卡片 */
        .appt-card { background: #fff; border-radius: 8px; padding: 15px; margin-bottom: 12px; }
        .appt-card-title { font-size: 16px; font-weight: bold; margin-bottom: 12px; }

        /* 通用按钮 */
        .appt-btn {
            display: inline-block; padding: 8px 20px; border-radius: 4px;
            font-size: 14px; text-align: center; cursor: pointer; border: none;
        }
        .appt-btn-primary { background: #1e9fff; color: #fff; }
        .appt-btn-primary:hover { background: #0d8bef; }
        .appt-btn-outline { background: #fff; color: #1e9fff; border: 1px solid #1e9fff; }
        .appt-btn-block { display: block; width: 100%; }
        .appt-btn-sm { padding: 5px 12px; font-size: 12px; }

        /* 网格布局 */
        .appt-grid { display: grid; gap: 12px; }
        .appt-grid-2 { grid-template-columns: repeat(2, 1fr); }
        .appt-grid-3 { grid-template-columns: repeat(3, 1fr); }
        .appt-grid-4 { grid-template-columns: repeat(4, 1fr); }

        /* 标签 */
        .appt-badge { display: inline-block; padding: 2px 8px; border-radius: 3px; font-size: 12px; }
        .appt-badge-blue { background: #e6f7ff; color: #1e9fff; }
        .appt-badge-green { background: #f6ffed; color: #52c41a; }
        .appt-badge-orange { background: #fff7e6; color: #fa8c16; }
        .appt-badge-red { background: #fff1f0; color: #f5222d; }
        .appt-badge-gray { background: #f5f5f5; color: #999; }

        /* 空状态 */
        .appt-empty { text-align: center; padding: 40px 20px; color: #999; }

        /* 表单 */
        .appt-form-group { margin-bottom: 15px; }
        .appt-form-label { display: block; margin-bottom: 5px; font-size: 14px; color: #333; }
        .appt-form-input {
            width: 100%; padding: 8px 12px; border: 1px solid #d9d9d9;
            border-radius: 4px; font-size: 14px; outline: none;
        }
        .appt-form-input:focus { border-color: #1e9fff; }
        .appt-form-select { width: 100%; padding: 8px 12px; border: 1px solid #d9d9d9; border-radius: 4px; font-size: 14px; }

        /* 分页 */
        .appt-pagination { display: flex; justify-content: center; gap: 5px; margin-top: 20px; }
        .appt-pagination a, .appt-pagination span {
            display: inline-block; padding: 6px 12px; border: 1px solid #d9d9d9;
            border-radius: 4px; font-size: 13px; color: #333;
        }
        .appt-pagination .active { background: #1e9fff; color: #fff; border-color: #1e9fff; }

        /* 响应式 */
        @media (max-width: 768px) {
            .appt-header-nav { display: none; }
            .appt-grid-3 { grid-template-columns: repeat(2, 1fr); }
            .appt-grid-4 { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 480px) {
            .appt-grid-2 { grid-template-columns: 1fr; }
            .appt-grid-3 { grid-template-columns: 1fr; }
            .appt-grid-4 { grid-template-columns: repeat(2, 1fr); }
        }
    </style>
    @stack('page_styles')
</head>
<body>

<header class="appt-header">
    <a href="/appointment" class="appt-header-logo">🏥 名医预约</a>
    <nav class="appt-header-nav">
        <a href="/appointment" class="@yield('nav-home', '')">首页</a>
        <a href="/appointment/institutions" class="@yield('nav-institutions', '')">机构</a>
        <a href="/appointment/doctors" class="@yield('nav-doctors', '')">名医</a>
        <a href="/appointment/search" class="@yield('nav-search', '')">搜索</a>
    </nav>
    <div class="appt-header-right">
        @auth('web')
            <span class="user-name">{{ auth('web')->user()->nickname ?? auth('web')->user()->username }}</span>
        @else
            <a href="/login?redirect={{ urlencode(request()->fullUrl()) }}" class="btn-login">登录</a>
            <a href="/register?redirect={{ urlencode(request()->fullUrl()) }}" class="btn-register">注册</a>
        @endauth
    </div>
</header>

<main class="appt-main">
    <div class="appt-container">
        @if(session('success'))
            <div style="background:#f6ffed;border:1px solid #b7eb8f;padding:10px 15px;border-radius:4px;margin-bottom:12px;color:#52c41a;">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div style="background:#fff1f0;border:1px solid #ffa39e;padding:10px 15px;border-radius:4px;margin-bottom:12px;color:#f5222d;">{{ session('error') }}</div>
        @endif
        @yield('content')
    </div>
</main>

<footer class="appt-footer">
    <a href="/appointment" class="appt-footer-item @yield('footer-home', '')">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
        首页
    </a>
    <a href="/appointment/institutions" class="appt-footer-item @yield('footer-institutions', '')">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/><path d="M9 9h1"/><path d="M9 13h1"/><path d="M9 17h1"/></svg>
        机构
    </a>
    <a href="/appointment/doctors" class="appt-footer-item @yield('footer-doctors', '')">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        名医
    </a>
    <a href="/appointment/search" class="appt-footer-item @yield('footer-search', '')">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        搜索
    </a>
</footer>

<script>
// 全局配置
window.APPT_CONFIG = {
    isLoggedIn: {{ auth('web')->check() ? 'true' : 'false' }},
    apiBase: '/api/cmspro/appointment'
};

// CSRF Token
(function(){
    var token = document.querySelector('meta[name="csrf-token"]');
    if(token){
        var origFetch = window.fetch;
        window.fetch = function(url, options){
            options = options || {};
            options.headers = options.headers || {};
            if(!options.headers['X-CSRF-TOKEN'] && !options.headers['x-csrf-token']){
                options.headers['X-CSRF-TOKEN'] = token.content;
            }
            return origFetch.call(this, url, options);
        };
    }
})();

// 通用API请求
function apptFetch(url, options){
    options = options || {};
    options.headers = options.headers || {};
    options.headers['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]').content;
    options.headers['Accept'] = 'application/json';
    if(options.body && typeof options.body === 'object' && !(options.body instanceof FormData)){
        options.headers['Content-Type'] = 'application/json';
        options.body = JSON.stringify(options.body);
    }
    return fetch(url, options).then(function(res){
        if(res.status === 401){
            alert('请先登录');
            window.location.href = '/login?redirect=' + encodeURIComponent(window.location.href);
            return Promise.reject(new Error('unauthorized'));
        }
        return res.json();
    });
}
</script>
@yield('script')
@stack('page_scripts')
</body>
</html>
