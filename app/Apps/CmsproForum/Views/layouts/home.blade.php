<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title>@yield('title', $forumTitle ?? '社区论坛') - Powered by CMSPRO</title>
    <meta name="description" content="@yield('description', $forumDescription ?: '社区论坛 - 交流分享平台')">
    <meta name="keywords" content="@yield('keywords', $forumKeywords ?: '论坛,社区,交流')">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}" type="images/x-icon">
    <link rel="stylesheet" href="{{ asset('Home/css/home.css') }}">
    <link rel="stylesheet" href="{{ asset('apps/cmspro.forum/css/forum.css') }}?v=1.3.0">
    <link rel="stylesheet" href="{{ asset('apps/cmspro.forum/css/lib/easymde.min.css') }}">
    <link rel="stylesheet" href="{{ asset('apps/cmspro.forum/css/lib/highlight-github.min.css') }}">
    @stack('page_styles')
</head>
<body>

<header class="forum-header" id="forumHeader">
    <div class="forum-home-nav">
        @foreach($homeMenus as $menu)
            @if($menu->parent_id == 0)
                <a href="{{ menu_path($menu->path, $menu) }}" class="forum-home-nav-link{{ is_active_menu(parse_url($menu->path, PHP_URL_PATH) ?: $menu->path) ? ' active' : '' }}">{{ $menu->name }}</a>
            @endif
        @endforeach
    </div>
    <div class="forum-header-inner">
        <a href="{{ forum_url() }}" class="forum-logo">
            <span class="forum-logo-icon">💬</span>
            <span class="forum-logo-text">{{ $forumTitle ?? '社区论坛' }}</span>
        </a>
        <nav class="forum-nav" id="forumNav">
            @php
                $accessMode = \App\Models\ConfigItem::where('code', 'app_cmspro_forum_access_mode')->value('value') ?? 'path';
                $currentPath = request()->path();
                $isHome = ($accessMode === 'domain') ? ($currentPath === '/') : ($currentPath === 'forum');
                $currentSlug = '';
                // 从 URL 提取版块 slug
                if ($accessMode === 'domain') {
                    if (preg_match('#^c/([^/]+)#', $currentPath, $m)) {
                        $currentSlug = $m[1];
                    } elseif (isset($topic) && isset($topic->category)) {
                        $currentSlug = $topic->category->slug;
                    }
                } else {
                    if (preg_match('#^forum/c/([^/]+)#', $currentPath, $m)) {
                        $currentSlug = $m[1];
                    } elseif (isset($topic) && isset($topic->category)) {
                        $currentSlug = $topic->category->slug;
                    }
                }
            @endphp
            <a href="{{ forum_url() }}" class="forum-nav-link{{ $isHome ? ' active' : '' }}">首页</a>
            @foreach($forumCategories as $cat)
                <a href="{{ forum_url('c/' . $cat->slug) }}" class="forum-nav-link{{ !$isHome && $currentSlug === $cat->slug ? ' active' : '' }}">{{ $cat->name }}</a>
            @endforeach
            <a href="{{ forum_url('search') }}" class="forum-nav-link{{ str_contains($currentPath, 'search') ? ' active' : '' }}">搜索</a>
        </nav>
        <div class="forum-header-search">
            <form action="{{ forum_url('search') }}" method="get" class="forum-search-form">
                <input type="text" name="keyword" class="forum-search-input" placeholder="搜索帖子..." value="{{ request('keyword', '') }}">
                <button type="submit" class="forum-search-btn">搜索</button>
            </form>
        </div>
        <div class="forum-header-actions">
            @auth('web')
                <a href="{{ forum_url('create') }}" class="forum-nav-btn forum-nav-publish">发帖</a>
                <div class="forum-user-dropdown" id="forumUserDropdown">
                    <a href="javascript:;" class="forum-user-link forum-user-dropdown-toggle" id="forumUserToggle">
                        @if(Auth::guard('web')->user()->avatar)
                            <img src="{{ Auth::guard('web')->user()->avatar }}" alt="" class="forum-user-avatar">
                        @else
                            <span class="forum-user-avatar forum-user-avatar-default">{{ mb_substr(Auth::guard('web')->user()->nickname ?? Auth::guard('web')->user()->username, 0, 1) }}</span>
                        @endif
                        <span class="forum-user-name">{{ Auth::guard('web')->user()->nickname ?? Auth::guard('web')->user()->username }}</span>
                    </a>
                    <div class="forum-user-dropdown-menu" id="forumUserMenu">
                        <a href="{{ main_url('user') }}" class="forum-user-dropdown-item">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                            用户中心
                        </a>
                        <a href="{{ forum_url('u/' . Auth::guard('web')->id()) }}" class="forum-user-dropdown-item">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            我的主页
                        </a>
                        <form action="{{ forum_url('logout') }}" method="post">
                            @csrf
                            <button type="submit" class="forum-user-dropdown-item forum-user-dropdown-item-danger">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                                退出登录
                            </button>
                        </form>
                    </div>
                </div>
            @else
                <a href="{{ forum_url('login') }}?redirect={{ urlencode(request()->fullUrl()) }}" class="btn btn-outline btn-sm">登录</a>
                <a href="{{ forum_url('register') }}?redirect={{ urlencode(request()->fullUrl()) }}" class="btn btn-primary btn-sm">注册</a>
            @endauth
        </div>
        <button class="forum-mobile-btn" id="forumMobileBtn" aria-label="菜单">
            <span></span><span></span><span></span>
        </button>
    </div>
</header>

<div class="forum-breadcrumb">
    <div class="forum-container">
        @yield('breadcrumb')
    </div>
</div>

<main class="forum-main">
    <div class="forum-container forum-layout">
        <div class="forum-content">
            @if(session('success'))
                <div class="forum-alert forum-alert-success">
                    {{ session('success') }}
                    <button type="button" class="forum-alert-close" onclick="this.parentElement.remove()">×</button>
                </div>
            @endif
            @if(session('error'))
                <div class="forum-alert forum-alert-error">
                    {{ session('error') }}
                    <button type="button" class="forum-alert-close" onclick="this.parentElement.remove()">×</button>
                </div>
            @endif
            @yield('content')
        </div>
        <aside class="forum-sidebar">
            @auth('web')
                <div class="forum-sidebar-block">
                    <h3 class="forum-sidebar-title">用户信息</h3>
                    <div class="forum-sidebar-user">
                        <div class="forum-sidebar-user-avatar">
                            @if(Auth::guard('web')->user()->avatar)
                                <img src="{{ Auth::guard('web')->user()->avatar }}" alt="">
                            @else
                                <span class="forum-user-avatar forum-user-avatar-default forum-user-avatar-lg">{{ mb_substr(Auth::guard('web')->user()->nickname ?? Auth::guard('web')->user()->username, 0, 1) }}</span>
                            @endif
                        </div>
                        <div class="forum-sidebar-user-info">
                            <a href="{{ forum_url('u/' . Auth::guard('web')->id()) }}" class="forum-sidebar-user-name">{{ Auth::guard('web')->user()->nickname ?? Auth::guard('web')->user()->username }}</a>
                            <p class="forum-sidebar-user-sig">{{ Auth::guard('web')->user()->signature ?? '这家伙很懒，什么都没留下' }}</p>
                        </div>
                        {{-- 签到应用集成（状态由 ServiceProvider View Composer 注入） --}}
                        @if($signinAppEnabled)
                        <div class="forum-sidebar-user-actions" id="forumSigninBar">
                            <div class="forum-user-points" id="forumUserPoints">
                                <span class="forum-points-icon">✨</span>
                                <span class="forum-points-label">积分</span>
                                <strong class="forum-points-value" id="forumPointsValue">--</strong>
                            </div>
                            <button type="button" class="forum-signin-btn" id="forumSigninBtn" onclick="Forum.openSigninModal()">
                                <span class="signin-btn-icon">🗓️</span>
                                <span class="signin-btn-text">签到</span>
                            </button>
                        </div>
                        @endif
                    </div>
                </div>
            @else
                <div class="forum-sidebar-block">
                    <h3 class="forum-sidebar-title">登录</h3>
                    <div class="forum-sidebar-login">
                        <p>登录后即可发帖和回复</p>
                        <a href="{{ forum_url('login') }}?redirect={{ urlencode(request()->fullUrl()) }}" class="btn btn-primary btn-block">登录</a>
                        <a href="{{ forum_url('register') }}?redirect={{ urlencode(request()->fullUrl()) }}" class="btn btn-outline btn-block" style="margin-top:8px">注册</a>
                    </div>
                </div>
            @endauth

            <div class="forum-sidebar-block">
                <h3 class="forum-sidebar-title">版块导航</h3>
                <ul class="forum-sidebar-categories">
                    @foreach($forumCategories as $cat)
                        <li>
                            <a href="{{ forum_url('c/' . $cat->slug) }}">{{ $cat->name }}</a>
                            <span class="forum-sidebar-cat-count">{{ $cat->topic_count ?? 0 }}</span>
                        </li>
                        @if($cat->children && $cat->children->count() > 0)
                            @foreach($cat->children as $child)
                                <li class="forum-sidebar-sub">
                                    <a href="{{ forum_url('c/' . $child->slug) }}">└ {{ $child->name }}</a>
                                    <span class="forum-sidebar-cat-count">{{ $child->topic_count ?? 0 }}</span>
                                </li>
                            @endforeach
                        @endif
                    @endforeach
                </ul>
            </div>

            @yield('sidebar')
        </aside>
    </div>
</main>

<footer class="forum-footer">
    <div class="forum-container">
        <p>&copy; {{ date('Y') }} {{ $forumTitle ?? '社区论坛' }}. All Rights Reserved.</p>
        <p class="forum-footer-sub">Powered by CMSPRO</p>
    </div>
</footer>

<div class="forum-mobile-overlay" id="forumMobileOverlay"></div>

<!-- 返回顶部按钮 -->
<button type="button" id="forumBackToTop" class="forum-back-to-top" aria-label="回到顶部">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M18 15l-6-6-6 6"/></svg>
    <span class="forum-back-to-top-percent"></span>
</button>

<script>
// 论坛全局配置
window.FORUM_CONFIG = {
    baseUrl: '{{ forum_url() }}',
    mainUrl: '{{ main_url() }}',
    isLoggedIn: {{ auth('web')->check() ? 'true' : 'false' }}
};
// 服务端注入的签到状态（子域名模式下避免跨域 AJAX，由 ServiceProvider View Composer 查询）
window.forumSigninStatus = @json($signinStatus);
</script>
<script src="{{ asset('apps/cmspro.forum/js/forum.js') }}?v=1.3.0"></script>
<script src="{{ asset('apps/cmspro.forum/js/lib/easymde.min.js') }}"></script>
<script src="{{ asset('apps/cmspro.forum/js/lib/highlight.min.js') }}"></script>
<script>
(function() {
    var navEl = document.getElementById('forumNav');
    var mobileBtn = document.getElementById('forumMobileBtn');
    var overlay = document.getElementById('forumMobileOverlay');
    var header = document.getElementById('forumHeader');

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

    // 自动隐藏提示消息
    document.querySelectorAll('.forum-alert').forEach(function(alert) {
        setTimeout(function() {
            alert.style.opacity = '0';
            setTimeout(function() { alert.remove(); }, 300);
        }, 5000);
    });

    // 用户下拉菜单
    (function() {
        var dropdown = document.getElementById('forumUserDropdown');
        var toggle = document.getElementById('forumUserToggle');
        if (!dropdown || !toggle) return;

        toggle.addEventListener('click', function(e) {
            e.preventDefault();
            dropdown.classList.toggle('open');
        });

        document.addEventListener('click', function(e) {
            if (!dropdown.contains(e.target)) {
                dropdown.classList.remove('open');
            }
        });
    })();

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
