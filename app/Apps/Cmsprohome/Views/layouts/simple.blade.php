<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title>@yield('title', 'CMSPRO')</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="stylesheet" href="{{ asset('apps/cmsprohome/css/home.css') }}">
    @stack('page_styles')
    <style>
        body { padding-top: 0; }
        .section { padding-top: 24px; }
    </style>
</head>
<body>
    <main class="home-main" style="max-width: 1200px; margin: 0 auto; padding: 24px;">
        @yield('content')
    </main>

    @yield('script')
    @stack('page_scripts')
</body>
</html>
