<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title>应用未启用</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .app-disabled-container {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 400px;
            padding: 40px 20px;
        }
        .app-disabled-card {
            text-align: center;
            max-width: 400px;
        }
        .app-disabled-icon {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: linear-gradient(135deg, #FFB800 0%, #FF9500 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 24px;
        }
        .app-disabled-icon i {
            font-size: 36px;
            color: #fff;
        }
        .app-disabled-title {
            font-size: 20px;
            font-weight: 600;
            color: #333;
            margin-bottom: 12px;
        }
        .app-disabled-desc {
            font-size: 14px;
            color: #999;
            line-height: 1.6;
            margin-bottom: 24px;
        }

    </style>
</head>
<body>
<div class="pear-container">
    <div class="layui-card" style="padding: 10px;">
        <div class="layui-card-body">
            <div class="app-disabled-container">
                <div class="app-disabled-card">
                    <div class="app-disabled-icon">
                        <i class="fa fa-pause-circle"></i>
                    </div>
                    <div class="app-disabled-title">应用未启用</div>
                    <div class="app-disabled-desc">应用「{{ $appName }}」未启用，无法访问</div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
