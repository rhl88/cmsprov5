<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', $settings['site_title'] ?? '我的导航')</title>
    <meta name="description" content="{{ $settings['site_subtitle'] ?? '' }}">
    @php
        // 解析前台风格：内置文件或自定义动态 CSS（非法值回退默认）
        $themeInfo = \App\Apps\CmsproNav\Services\ThemeService::resolveTheme($settings['theme'] ?? 'default');
    @endphp
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('apps/cmspro.nav/css/nav.css') }}">
    @if ($themeInfo['file'])
        <link rel="stylesheet" href="{{ asset('apps/cmspro.nav/css/theme-' . $themeInfo['file'] . '.css') }}">
    @elseif ($themeInfo['cssUrl'])
        <link rel="stylesheet" href="{{ $themeInfo['cssUrl'] }}">
    @endif
</head>
<body>
    <header class="nav-header">
        <div class="nav-container">
            <h1 class="nav-title">{{ $settings['site_title'] ?? '我的导航' }}</h1>
            @if (!empty($settings['site_subtitle']))
                <p class="nav-subtitle">{{ $settings['site_subtitle'] }}</p>
            @endif
        </div>
    </header>

    <main class="nav-main">
        <div class="nav-container">
            @yield('content')
        </div>
    </main>

@php
    $siteIcp = \App\Models\ConfigItem::where('code', 'site_icp')->value('value');
    $siteAnalytics = \App\Models\ConfigItem::where('code', 'site_analytics')->value('value');
@endphp

    <footer class="nav-footer">
        <div class="nav-container">
            <p>&copy; {{ date('Y') }} {{ $settings['site_title'] ?? '我的导航' }}
            @if (!empty($siteIcp))
                | <a href="https://beian.miit.gov.cn/" target="_blank" rel="nofollow" style="color: #999;">{{ $siteIcp }}</a>
            @endif
            </p>
        </div>
    </footer>

    @if (!empty($siteAnalytics))
        {!! $siteAnalytics !!}
    @endif
</body>
</html>
