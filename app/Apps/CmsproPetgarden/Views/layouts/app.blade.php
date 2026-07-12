<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <title>@yield('title', '家园共育宠物园')</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/layui/css/layui.css') }}">
    <link rel="stylesheet" href="{{ asset('apps/cmspro.petgarden/css/animal-island.css') }}">
    @stack('styles')
</head>
<body>
<div class="ai-app">
    @yield('content')
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script>
    layui.use(['jquery'], function() {
        var $ = layui.jquery;
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        });
    });
</script>
@php $siteAnalytics = \App\Models\ConfigItem::where('code', 'site_analytics')->value('value'); @endphp
@if($siteAnalytics)
{!! $siteAnalytics !!}
@endif
@stack('scripts')
</body>
</html>
