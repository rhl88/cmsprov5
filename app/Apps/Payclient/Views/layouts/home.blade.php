<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title>@yield('title', 'CMSPRO - 专业内容管理系统')</title>
    <meta name="description" content="@yield('description', 'CMSPRO - 专业的中文内容管理系统开发厂商')">
    <meta name="keywords" content="@yield('keywords', 'CMSPRO,内容管理系统,建站系统')">
    <meta name="author" content="order by http://www.cmspro.cn">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}" type="images/x-icon">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="stylesheet" href="{{ asset('Home/css/home.css') }}">
    @stack('page_styles')
</head>
<body>
<header class="home-header" id="homeHeader">
    <div class="header-inner">
        <a href="{{ url('/') }}" class="header-logo">
            <img src="{{ asset('Home/logo-nav.png') }}" alt="CMSPRO">
        </a>
        <nav class="header-nav" id="headerNav">
            @php
                $homeMenus = [];
                try {
                    $homeMenus = \App\Models\AdminMenu::where('status', 1)
                        ->where('visible', 1)
                        ->where('terminal_type', 'home')
                        ->orderBy('sort', 'asc')
                        ->get(['id', 'parent_id', 'name', 'path', 'icon', 'sort', 'visible'])
                        ->toArray();
                } catch (\Throwable $e) {
                    $homeMenus = [];
                }
            @endphp
            @foreach($homeMenus as $menu)
                @if($menu['parent_id'] == 0)
                    <a href="{{ menu_path($menu['path']) }}" class="nav-link{{ is_active_menu($menu['path']) ? ' active' : '' }}">{{ $menu['name'] }}</a>
                @endif
            @endforeach
        </nav>
        <div class="header-actions">
            <a href="{{ url('/user/login') }}" class="btn btn-outline btn-sm">用户中心</a>
            <a href="{{ url('/market/developer/login') }}" class="btn btn-primary btn-sm">开发者中心</a>
        </div>
        <button class="mobile-menu-btn" id="mobileMenuBtn" aria-label="菜单">
            <span></span><span></span><span></span>
        </button>
    </div>
</header>

<main class="home-main">
    @yield('content')
</main>

<footer class="home-footer">
    <div class="footer-inner">
        <div class="footer-grid">
            <div class="footer-col footer-brand">
                <div class="footer-logo"><img src="{{ asset('Home/logo.png') }}" alt="CMSPRO"></div>
                <p class="footer-desc">专业的内容管理系统开发厂商，致力于为企业和个人提供高效、安全、易用的CMS解决方案。</p>
            </div>
            <div class="footer-col">
                <h4>产品服务</h4>
                <ul>
                    <li><a href="{{ url('/about') }}">系统介绍</a></li>
                    <li><a href="{{ url('/apps') }}">应用市场</a></li>
                    <li><a href="{{ url('/license') }}">授权查询</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>支持帮助</h4>
                <ul>
                    <li><a href="{{ url('/help') }}">帮助中心</a></li>
                    <li><a href="{{ url('/news') }}">新闻动态</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>关于我们</h4>
                <ul>
                    <li><a href="https://beian.miit.gov.cn/" target="_blank" rel="nofollow">鲁ICP备18027561号-3</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2015-{{ date('Y') }} CMSPRO. All Rights Reserved.</p>
        </div>
    </div>
</footer>

<div class="mobile-menu-overlay" id="mobileMenuOverlay"></div>

<script>
(function() {
    var navEl = document.getElementById('headerNav');
    var mobileBtn = document.getElementById('mobileMenuBtn');
    var overlay = document.getElementById('mobileMenuOverlay');
    var header = document.getElementById('homeHeader');

    function toggleMobileMenu() {
        mobileBtn.classList.toggle('active');
        navEl.classList.toggle('mobile-open');
        overlay.classList.toggle('active');
    }

    mobileBtn.addEventListener('click', toggleMobileMenu);
    overlay.addEventListener('click', toggleMobileMenu);

    window.addEventListener('scroll', function() {
        if (window.scrollY > 50) {
            header.classList.add('scrolled');
        } else {
            header.classList.remove('scrolled');
        }
    });
})();
</script>
@php $siteAnalytics = \App\Models\ConfigItem::where('code', 'site_analytics')->value('value'); @endphp
@if($siteAnalytics)
{!! $siteAnalytics !!}
@endif
@yield('script')
@stack('page_scripts')
</body>
</html>
