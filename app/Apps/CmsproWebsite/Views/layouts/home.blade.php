<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="{{ $companyInfo['description'] ?? '企业官网' }}">
    <title>@yield('title', $companyInfo['name'] ?? '企业官网')</title>
    <link rel="stylesheet" href="{{ asset('Home/css/home.css') }}">
    <link rel="stylesheet" href="{{ asset('apps/cmspro/website/css/website.css') }}">
    @yield('styles')
</head>
<body>
    <!-- 顶部导航栏 -->
    <header class="site-header" id="siteHeader">
        <div class="header-inner">
            <div class="header-left">
                <a href="/" class="logo-link">
                    <img src="{{ asset('Home/logo-nav.png') }}" alt="{{ $companyInfo['name'] ?? 'Logo' }}" class="logo-nav">
                </a>
            </div>

            <nav class="header-nav" id="headerNav">
                @foreach($homeMenus ?? [] as $menu)
                <a href="{{ $menu->path ?? '#' }}"
                   class="nav-link{{ request()->path() === ltrim($menu->path ?? '', '/') ? ' active' : '' }}">
                    {{ $menu->name ?? '' }}
                </a>
                @endforeach
            </nav>

            <div class="header-right">
                @if(!empty($contactInfo['phone']))
                <a href="tel:{{ $contactInfo['phone'] }}" class="contact-btn">
                    <svg class="icon-phone" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07 19.5 19.5 0 01-6-6 19.79 19.79 0 01-3.07-8.67A2 2 0 014.11 2h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L8.09 9.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 16.92z"/>
                    </svg>
                    {{ $contactInfo['phone'] }}
                </a>
                @endif

                <button class="hamburger-btn" id="hamburgerBtn" aria-label="菜单">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
            </div>
        </div>
    </header>

    <!-- 主体内容 -->
    <main class="site-main">
        @yield('content')
    </main>

    <!-- 页脚 -->
    <footer class="site-footer">
        <div class="footer-inner">
            <div class="footer-columns">
                <!-- 公司信息 -->
                <div class="footer-col">
                    <div class="footer-logo">
                        <img src="{{ asset('Home/logo.png') }}" alt="{{ $companyInfo['name'] ?? 'Logo' }}">
                    </div>
                    <p class="footer-desc">{{ $companyInfo['description'] ?? '' }}</p>
                </div>

                <!-- 产品服务 -->
                <div class="footer-col">
                    <h4 class="footer-col-title">产品服务</h4>
                    <ul class="footer-links">
                        @foreach($homeMenus ?? [] as $menu)
                        @if(isset($menu->name) && isset($menu->path))
                        <li><a href="{{ $menu->path }}">{{ $menu->name }}</a></li>
                        @endif
                        @endforeach
                    </ul>
                </div>

                <!-- 支持帮助 -->
                <div class="footer-col">
                    <h4 class="footer-col-title">支持帮助</h4>
                    <ul class="footer-links">
                        <li><a href="/about">关于我们</a></li>
                        <li><a href="/news">新闻动态</a></li>
                        <li><a href="/contact">联系我们</a></li>
                    </ul>
                </div>

                <!-- 联系我们 -->
                <div class="footer-col">
                    <h4 class="footer-col-title">联系我们</h4>
                    <ul class="footer-contact">
                        @if(!empty($contactInfo['phone']))
                        <li>
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 01-2.18 2 19.79 19.79 0 01-8.63-3.07 19.5 19.5 0 01-6-6 19.79 19.79 0 01-3.07-8.67A2 2 0 014.11 2h3a2 2 0 012 1.72c.127.96.361 1.903.7 2.81a2 2 0 01-.45 2.11L8.09 9.91a16 16 0 006 6l1.27-1.27a2 2 0 012.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0122 16.92z"/></svg>
                            {{ $contactInfo['phone'] }}
                        </li>
                        @endif
                        @if(!empty($contactInfo['email']))
                        <li>
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                            {{ $contactInfo['email'] }}
                        </li>
                        @endif
                        @if(!empty($contactInfo['address']))
                        <li>
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg>
                            {{ $contactInfo['address'] }}
                        </li>
                        @endif
                    </ul>
                </div>
            </div>

            <div class="footer-bottom">
                <p>&copy; {{ date('Y') }} {{ $companyInfo['name'] ?? '公司' }}. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <style>
        :root {
            --primary: #1e40af;
            --primary-light: #3b82f6;
            --primary-dark: #1e3a8a;
            --text: #1e293b;
            --text-light: #64748b;
            --bg: #ffffff;
            --bg-gray: #f8fafc;
            --border: #e2e8f0;
            --radius: 8px;
            --max-width: 1200px;
            --header-height: 72px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "PingFang SC", "Microsoft YaHei", sans-serif;
            color: var(--text);
            background: var(--bg);
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        img {
            max-width: 100%;
            height: auto;
        }

        /* 顶部导航栏 */
        .site-header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            height: var(--header-height);
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid transparent;
            transition: border-color 0.3s, box-shadow 0.3s;
        }

        .site-header.scrolled {
            border-bottom-color: var(--border);
            box-shadow: 0 1px 12px rgba(0, 0, 0, 0.06);
        }

        .header-inner {
            max-width: var(--max-width);
            margin: 0 auto;
            padding: 0 24px;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .header-left {
            flex-shrink: 0;
        }

        .logo-link {
            display: flex;
            align-items: center;
        }

        .logo-nav {
            height: 36px;
            width: auto;
        }

        .header-nav {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .nav-link {
            padding: 8px 16px;
            font-size: 15px;
            color: var(--text);
            border-radius: var(--radius);
            transition: color 0.2s, background 0.2s;
        }

        .nav-link:hover {
            color: var(--primary);
            background: rgba(30, 64, 175, 0.06);
        }

        .nav-link.active {
            color: var(--primary);
            font-weight: 600;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-shrink: 0;
        }

        .contact-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 20px;
            background: var(--primary);
            color: #fff;
            font-size: 14px;
            font-weight: 500;
            border-radius: var(--radius);
            transition: background 0.2s;
        }

        .contact-btn:hover {
            background: var(--primary-dark);
        }

        .hamburger-btn {
            display: none;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            width: 40px;
            height: 40px;
            background: none;
            border: none;
            cursor: pointer;
            gap: 5px;
        }

        .hamburger-btn span {
            display: block;
            width: 22px;
            height: 2px;
            background: var(--text);
            border-radius: 2px;
            transition: transform 0.3s, opacity 0.3s;
        }

        .hamburger-btn.active span:nth-child(1) {
            transform: translateY(7px) rotate(45deg);
        }

        .hamburger-btn.active span:nth-child(2) {
            opacity: 0;
        }

        .hamburger-btn.active span:nth-child(3) {
            transform: translateY(-7px) rotate(-45deg);
        }

        /* 主体内容 */
        .site-main {
            padding-top: var(--header-height);
        }

        /* 页脚 */
        .site-footer {
            background: var(--text);
            color: rgba(255, 255, 255, 0.8);
        }

        .footer-inner {
            max-width: var(--max-width);
            margin: 0 auto;
            padding: 60px 24px 0;
        }

        .footer-columns {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr;
            gap: 40px;
        }

        .footer-logo img {
            height: 36px;
            width: auto;
            margin-bottom: 16px;
        }

        .footer-desc {
            font-size: 14px;
            line-height: 1.8;
            color: rgba(255, 255, 255, 0.6);
        }

        .footer-col-title {
            font-size: 16px;
            font-weight: 600;
            color: #fff;
            margin-bottom: 20px;
        }

        .footer-links {
            list-style: none;
        }

        .footer-links li {
            margin-bottom: 10px;
        }

        .footer-links a {
            font-size: 14px;
            color: rgba(255, 255, 255, 0.6);
            transition: color 0.2s;
        }

        .footer-links a:hover {
            color: #fff;
        }

        .footer-contact {
            list-style: none;
        }

        .footer-contact li {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            margin-bottom: 12px;
            font-size: 14px;
            color: rgba(255, 255, 255, 0.6);
        }

        .footer-contact svg {
            flex-shrink: 0;
            margin-top: 2px;
            stroke: rgba(255, 255, 255, 0.5);
        }

        .footer-bottom {
            margin-top: 48px;
            padding: 20px 0;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
        }

        .footer-bottom p {
            font-size: 13px;
            color: rgba(255, 255, 255, 0.4);
        }

        /* 响应式 */
        @media (max-width: 1024px) {
            .footer-columns {
                grid-template-columns: 1fr 1fr;
                gap: 32px;
            }
        }

        @media (max-width: 768px) {
            .header-nav {
                position: fixed;
                top: var(--header-height);
                left: 0;
                right: 0;
                background: rgba(255, 255, 255, 0.98);
                backdrop-filter: blur(12px);
                -webkit-backdrop-filter: blur(12px);
                flex-direction: column;
                padding: 16px 24px;
                border-bottom: 1px solid var(--border);
                transform: translateY(-100%);
                opacity: 0;
                pointer-events: none;
                transition: transform 0.3s, opacity 0.3s;
            }

            .header-nav.open {
                transform: translateY(0);
                opacity: 1;
                pointer-events: auto;
            }

            .nav-link {
                padding: 12px 0;
                width: 100%;
            }

            .contact-btn {
                display: none;
            }

            .hamburger-btn {
                display: flex;
            }

            .footer-columns {
                grid-template-columns: 1fr;
                gap: 28px;
            }

            .footer-inner {
                padding: 40px 24px 0;
            }
        }
    </style>

    <script>
        (function () {
            // 滚动时 header 添加阴影
            var header = document.getElementById('siteHeader');
            window.addEventListener('scroll', function () {
                if (window.scrollY > 10) {
                    header.classList.add('scrolled');
                } else {
                    header.classList.remove('scrolled');
                }
            });

            // 移动端菜单切换
            var hamburgerBtn = document.getElementById('hamburgerBtn');
            var headerNav = document.getElementById('headerNav');
            hamburgerBtn.addEventListener('click', function () {
                hamburgerBtn.classList.toggle('active');
                headerNav.classList.toggle('open');
            });

            // 点击导航链接后关闭移动端菜单
            headerNav.querySelectorAll('.nav-link').forEach(function (link) {
                link.addEventListener('click', function () {
                    hamburgerBtn.classList.remove('active');
                    headerNav.classList.remove('open');
                });
            });
        })();
    </script>

@php $siteAnalytics = \App\Models\ConfigItem::where('code', 'site_analytics')->value('value'); @endphp
@if($siteAnalytics)
{!! $siteAnalytics !!}
@endif

    @yield('scripts')
</body>
</html>
