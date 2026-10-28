<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title>页面不存在</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .error-container {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 400px;
            padding: 40px 20px;
        }
        .error-card {
            text-align: center;
            max-width: 400px;
        }
        .error-icon {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: linear-gradient(135deg, #6a7a8c 0%, #4a5a6c 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 24px;
        }
        .error-icon i {
            font-size: 36px;
            color: #fff;
        }
        .error-title {
            font-size: 20px;
            font-weight: 600;
            color: #333;
            margin-bottom: 12px;
        }
        .error-desc {
            font-size: 14px;
            color: #999;
            line-height: 1.6;
        }
        .error-btn {
            margin-top: 24px;
        }
        .error-footer {
            margin-top: 20px;
            padding-top: 16px;
            border-top: 1px solid #f0f0f0;
            font-size: 12px;
            color: #999;
            line-height: 1.8;
        }
        .error-footer a {
            color: #999;
        }
        .error-footer a:hover {
            color: #5fb878;
        }
    </style>
</head>
<body>
@php
    $siteAnalytics = \App\Models\ConfigItem::where('code', 'site_analytics')->value('value');
    $siteCopyright = \App\Models\ConfigItem::where('code', 'site_copyright')->value('value');
    $siteIcp = \App\Models\ConfigItem::where('code', 'site_icp')->value('value');
@endphp
@if($siteAnalytics)
{!! $siteAnalytics !!}
@endif
<div class="pear-container">
    <div class="layui-card" style="padding: 10px;">
        <div class="layui-card-body">
            <div class="error-container">
                <div class="error-card">
                    <div class="error-icon">
                        <i class="fa fa-exclamation-triangle"></i>
                    </div>
                    <div class="error-title">页面不存在</div>
                    <div class="error-desc">您访问的页面不存在或已被移除</div>
                    <div class="error-btn">
                        <a href="/" class="layui-btn"><i class="fa fa-home"></i> 返回首页</a>
                    </div>
                    <div class="error-footer">
                        @if($siteCopyright)
                            <div>{!! $siteCopyright !!}</div>
                        @endif
                        @if($siteIcp)
                            <div><a href="https://beian.miit.gov.cn/" target="_blank" rel="noopener noreferrer">{{ $siteIcp }}</a></div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
