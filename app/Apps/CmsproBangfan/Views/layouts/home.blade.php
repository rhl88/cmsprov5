<!DOCTYPE html>
<html lang="zh-CN" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', '邦.藩 — bang.fan | 数字之邦 · 创作之藩')</title>
    <meta name="description" content="邦.藩（bang.fan）是一个个人项目集合主页，旗下子项目遵循「X.邦」命名约定，以独立子域名运营，各司其职，互联互通。">
    <link rel="stylesheet" href="{{ asset('apps/cmspro.bangfan/css/styles.css') }}">
</head>
<body class="bangfan-body">
@yield('content')

@php $siteAnalytics = \App\Models\ConfigItem::where('code', 'site_analytics')->value('value'); @endphp
@if($siteAnalytics)
{!! $siteAnalytics !!}
@endif
@yield('script')
</body>
</html>
