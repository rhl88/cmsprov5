<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'AI智能选股')</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/layui/css/layui.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; background: #f5f7fa; color: #333; }
        .header { background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%); color: #fff; padding: 20px 0; text-align: center; box-shadow: 0 2px 8px rgba(0,0,0,0.1); }
        .header h1 { font-size: 28px; margin-bottom: 8px; }
        .header p { font-size: 14px; opacity: 0.9; }
        .container { max-width: 1200px; margin: 20px auto; padding: 0 15px; }
        .footer { text-align: center; padding: 20px; color: #999; font-size: 12px; }
        @yield('styles')
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="fa fa-line-chart"></i> AI智能选股</h1>
        <p>24小时AI驱动 · 多平台数据采集 · 智能热点分析</p>
    </div>

    <div class="container">
        @yield('content')
    </div>

    <div class="footer">
        <p>Powered by CmsPro v5 · AI智能选股系统</p>
    </div>

    <script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
    @yield('scripts')
</body>
</html>
