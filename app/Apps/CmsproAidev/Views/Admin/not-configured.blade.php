<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>AI开发助手 - 未配置</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-body" style="text-align: center; padding: 60px 20px;">
            <i class="fa fa-cog" style="font-size: 64px; color: #ddd; display: block; margin-bottom: 30px;"></i>
            <h2 style="color: #666; margin-bottom: 15px;">AI开发助手尚未配置</h2>
            <p style="color: #999; margin-bottom: 30px;">请先在设置中配置 AI 服务商和 API 密钥</p>
            <a href="{{ url('admin/cmspro/aidev/settings') }}" class="pear-btn pear-btn-primary pear-btn-lg">
                <i class="fa fa-cog"></i> 前往配置
            </a>
        </div>
    </div>
</div>
</body>
</html>
