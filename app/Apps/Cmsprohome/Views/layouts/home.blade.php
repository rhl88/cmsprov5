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
    <link rel="stylesheet" href="{{ asset('apps/cmsprohome/css/home.css') }}">
    @stack('page_styles')
</head>
<body>
<header class="home-header" id="homeHeader">
    <div class="header-inner">
        <a href="{{ url('/') }}" class="header-logo">
            <img src="{{ asset('apps/cmsprohome/img/logo-nav.png') }}" alt="CMSPRO">
        </a>
        <nav class="header-nav" id="headerNav">
            @foreach($homeMenus as $menu)
                @if($menu->parent_id == 0)
                    <a href="{{ menu_path($menu->path, $menu) }}" class="nav-link{{ is_active_menu(parse_url($menu->path, PHP_URL_PATH) ?: $menu->path) ? ' active' : '' }}">{{ $menu->name }}</a>
                @endif
            @endforeach
        </nav>
        @php
            $currentUser = \Illuminate\Support\Facades\Auth::guard('web')->user();
            $currentDeveloper = \Illuminate\Support\Facades\Auth::guard('developer')->user();
        @endphp
        <div class="header-actions">
            @if($currentUser)
                <a href="{{ url('/user/') }}" class="btn btn-outline btn-sm" title="进入用户中心">{{ $currentUser->nickname ?: $currentUser->username }}</a>
                <a href="javascript:void(0);" class="home-logout" data-guard="web" title="退出登录">退出</a>
            @else
                <a href="{{ url('/user/login') }}" class="btn btn-outline btn-sm">用户中心</a>
            @endif

            @if($currentDeveloper)
                <a href="{{ url('/market/developer/apps') }}" class="btn btn-primary btn-sm" title="进入开发者中心">{{ $currentDeveloper->username }}</a>
                <a href="javascript:void(0);" class="home-logout" data-guard="developer" title="退出登录">退出</a>
            @else
                <a href="{{ url('/market/developer/login') }}" class="btn btn-primary btn-sm">开发者中心</a>
            @endif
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
                <div class="footer-logo"><img src="{{ asset('apps/cmsprohome/img/logo.png') }}" alt="CMSPRO"></div>
                <p class="footer-desc">专业的内容管理系统开发厂商，致力于为企业和个人提供高效、安全、易用的CMS解决方案。</p>
            </div>
            <div class="footer-col">
                <h4>产品服务</h4>
                <ul>
                    <li><a href="{{ url('/about') }}">系统介绍</a></li>
                    <li><a href="{{ url('/apps') }}">应用市场</a></li>
                    <li><a href="{{ url('/license') }}">授权查询</a></li>
                    <li><a href="{{ url('/download') }}">系统下载</a></li>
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
                <h4>联系我们</h4>
                <ul>
                    <li><a href="tel:17274979865">电话：17274979865</a></li>
                    <li><a href="mailto:715287@qq.com">邮箱：715287@qq.com</a></li>
                    <li><a href="javascript:;">地址：广州-天河/佛山-南海</a></li>
                    <li><a href="javascript:;">微信：715287 QQ：715287</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; 2015-{{ date('Y') }} CMSPRO. All Rights Reserved. <a href="https://beian.miit.gov.cn/" target="_blank" rel="nofollow">鲁ICP备18027561号-3</a></p>
        </div>
    </div>
</footer>

<div class="mobile-menu-overlay" id="mobileMenuOverlay"></div>

<!-- 返回顶部按钮 -->
<button type="button" id="forumBackToTop" class="forum-back-to-top" aria-label="回到顶部">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 15l-6-6-6 6"/></svg>
    <span class="forum-back-to-top-percent"></span>
</button>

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

    // 账号退出（用户中心 / 开发者中心）
    document.querySelectorAll('.home-logout').forEach(function(el) {
        el.addEventListener('click', function() {
            var guard = this.dataset.guard;
            var logoutUrl = guard === 'developer'
                ? '{{ url('/market/developer/logout') }}'
                : '{{ url('/api/user/logout') }}';
            var loginUrl = guard === 'developer'
                ? '{{ url('/market/developer/login') }}'
                : '{{ url('/user/login') }}';
            fetch(logoutUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            }).finally(function() {
                location.href = loginUrl;
            });
        });
    });

    window.addEventListener('scroll', function() {
        if (window.scrollY > 50) {
            header.classList.add('scrolled');
        } else {
            header.classList.remove('scrolled');
        }
    });

    // 返回顶部按钮
    (function() {
        var btn = document.getElementById('forumBackToTop');
        var percentEl = btn ? btn.querySelector('.forum-back-to-top-percent') : null;
        if (!btn) return;

        var visible = false;

        function onScroll() {
            var scrollTop = window.scrollY || document.documentElement.scrollTop;
            var docHeight = document.documentElement.scrollHeight - window.innerHeight;
            var percent = docHeight > 0 ? Math.round((scrollTop / docHeight) * 100) : 0;

            if (percentEl) percentEl.textContent = percent + '%';

            var shouldShow = scrollTop > 200;
            if (shouldShow !== visible) {
                visible = shouldShow;
                btn.classList.toggle('visible', shouldShow);
            }
        }

        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();

        btn.addEventListener('click', function() {
            var start = window.scrollY || document.documentElement.scrollTop;
            var duration = 500;
            var startTime = performance.now();

            function animate(currentTime) {
                var elapsed = currentTime - startTime;
                var progress = Math.min(elapsed / duration, 1);
                var eased = 1 - Math.pow(1 - progress, 3);
                window.scrollTo(0, start * (1 - eased));
                if (progress < 1) requestAnimationFrame(animate);
            }

            requestAnimationFrame(animate);
        });
    })();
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
