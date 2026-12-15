<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title>无访问权限</title>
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
            max-width: 440px;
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
            color: #5f5f5f;
            line-height: 1.7;
        }
        .error-code {
            display: inline-block;
            margin-top: 12px;
            padding: 2px 8px;
            border: 1px solid #e6e6e6;
            border-radius: var(--global-border-radius);
            font-size: 12px;
            color: #5f5f5f;
            font-family: Consolas, Monaco, monospace;
        }
        .error-btn {
            margin-top: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .error-btn .layui-btn {
            margin: 0;
        }
        .error-footer {
            margin-top: 20px;
            padding-top: 16px;
            border-top: 1px solid #f0f0f0;
            font-size: 12px;
            color: #5f5f5f;
            line-height: 1.8;
        }
        .error-footer a {
            color: #5f5f5f;
        }
        .error-footer a:hover {
            color: #5fb878;
        }
        /* 手机档：留白收窄，按钮撑满且不小于 44px 触控高度 */
        @media screen and (max-width: 767px) {
            .error-container {
                padding: 24px 15px;
                min-height: 320px;
            }
            .error-card {
                max-width: 100%;
            }
            .error-icon {
                width: 64px;
                height: 64px;
                margin-bottom: 18px;
            }
            .error-icon i {
                font-size: 28px;
            }
            .error-btn {
                flex-direction: column;
                gap: 10px;
            }
            .error-btn .layui-btn {
                width: 100%;
                height: 44px;
                line-height: 44px;
            }
        }
    </style>
</head>
<body>
@php
    // 错误页自身不能再抛异常，配置项查询失败时静默跳过页脚信息
    try {
        $siteAnalytics = \App\Models\ConfigItem::where('code', 'site_analytics')->value('value');
        $siteCopyright = \App\Models\ConfigItem::where('code', 'site_copyright')->value('value');
        $siteIcp = \App\Models\ConfigItem::where('code', 'site_icp')->value('value');
    } catch (\Throwable $e) {
        $siteAnalytics = $siteCopyright = $siteIcp = null;
    }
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
                        <i class="fa fa-lock" aria-hidden="true"></i>
                    </div>
                    <div class="error-title">无访问权限</div>
                    <div class="error-desc">
                        当前账号没有访问该页面的权限。如需访问，请联系超级管理员在「角色权限」中授权，或改用有权限的账号登录。
                    </div>
                    <div class="error-code">HTTP 403</div>
                    <div class="error-btn">
                        <button type="button" class="layui-btn" id="btn-back">
                            <i class="fa fa-arrow-left" aria-hidden="true"></i> 返回上一页
                        </button>
                        <a href="/" class="layui-btn layui-btn-primary">
                            <i class="fa fa-home" aria-hidden="true"></i> 返回首页
                        </a>
                    </div>
                    @if($siteCopyright || $siteIcp)
                        <div class="error-footer">
                            @if($siteCopyright)
                                <div>{!! $siteCopyright !!}</div>
                            @endif
                            @if($siteIcp)
                                <div><a href="https://beian.miit.gov.cn/" target="_blank" rel="noopener noreferrer">{{ $siteIcp }}</a></div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
<script>
    // 无历史记录时（直接输入地址、新窗口打开）回退到后台或首页，避免点击无反应
    document.getElementById('btn-back').addEventListener('click', function () {
        if (window.history.length > 1) {
            window.history.back();
            return;
        }
        window.location.href = '{{ url('/admin') }}';
    });
</script>
</body>
</html>