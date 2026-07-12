<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>错误提示</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-body" style="text-align:center;padding:60px 20px;">
            <i class="layui-icon layui-icon-close-fill" style="font-size:60px;color:#FF5722;"></i>
            <h2 style="margin:20px 0 10px;color:#333;">操作失败</h2>
            <p style="color:#666;font-size:15px;margin-bottom:30px;">{{ $message }}</p>
            <button class="layui-btn" onclick="history.back()">
                <i class="layui-icon layui-icon-return"></i> 返回
            </button>
        </div>
    </div>
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
</body>
</html>
