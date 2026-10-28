<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title>应用已熔断</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .circuit-container {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 400px;
            padding: 40px 20px;
        }
        .circuit-card {
            text-align: center;
            max-width: 620px;
            width: 100%;
        }
        .circuit-icon {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: linear-gradient(135deg, #FF5722 0%, #E64A19 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 24px;
        }
        .circuit-icon i {
            font-size: 36px;
            color: #fff;
        }
        .circuit-title {
            font-size: 20px;
            font-weight: 600;
            color: #333;
            margin-bottom: 12px;
        }
        .circuit-desc {
            font-size: 14px;
            color: #999;
            line-height: 1.6;
            margin-bottom: 24px;
        }
        .circuit-meta {
            text-align: left;
            background: #fafafa;
            border: 1px solid #eee;
            border-radius: 4px;
            padding: 16px 18px;
            margin-bottom: 20px;
            font-size: 13px;
            color: #666;
            line-height: 2;
        }
        .circuit-meta b {
            display: inline-block;
            min-width: 92px;
            color: #333;
            font-weight: 600;
        }
        .circuit-detail {
            text-align: left;
            background: #fff5f2;
            border: 1px solid #ffd6c9;
            border-radius: 4px;
            padding: 16px 18px;
            margin-bottom: 20px;
            font-size: 13px;
            line-height: 1.9;
            color: #a1341a;
            word-break: break-all;
        }
        .circuit-detail .label {
            display: inline-block;
            min-width: 92px;
            font-weight: 600;
        }
        .circuit-fix {
            text-align: left;
            background: #f4f8ff;
            border: 1px solid #d6e4ff;
            border-radius: 4px;
            padding: 16px 18px;
            font-size: 13px;
            color: #1d4ed8;
            line-height: 1.9;
        }
        .circuit-fix code {
            display: block;
            background: #fff;
            border: 1px solid #d6e4ff;
            border-radius: 3px;
            padding: 6px 10px;
            margin: 6px 0;
            color: #333;
            word-break: break-all;
            font-family: Consolas, Monaco, monospace;
        }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="layui-card" style="padding: 10px;">
        <div class="layui-card-body">
            <div class="circuit-container">
                <div class="circuit-card">
                    <div class="circuit-icon">
                        <i class="fa fa-exclamation-triangle"></i>
                    </div>
                    <div class="circuit-title">应用启动异常，已自动熔断</div>
                    <div class="circuit-desc">
                        应用「{{ $appName }}」在启动过程中发生错误，系统已自动将其隔离，
                        以保障其余应用与后台管理功能正常运行。
                    </div>

                    <div class="circuit-meta">
                        <div><b>应用标识</b>{{ $appId }}</div>
                        <div><b>熔断时间</b>{{ $state['tripped_at'] ?? '-' }}</div>
                        <div><b>累计失败</b>{{ (int) ($state['failures'] ?? 0) }} 次</div>
                        <div><b>自动重试</b>
                            {{ $retryAfter > 0 ? '约 ' . $retryAfter . ' 秒后放行一次重试' : '冷却已结束，下次访问将自动重试' }}
                        </div>
                    </div>

                    @if ($showDetail)
                        <div class="circuit-detail">
                            <div><span class="label">异常类型</span>{{ $state['last_exception'] ?? '-' }}</div>
                            <div><span class="label">错误信息</span>{{ $state['last_error'] ?? '-' }}</div>
                            <div>
                                <span class="label">故障位置</span>
                                {{ $state['last_file'] ?? '-' }}:{{ (int) ($state['last_line'] ?? 0) }}
                            </div>
                        </div>
                    @else
                        <div class="circuit-detail">
                            详细错误信息仅在开启调试模式（<code style="display:inline;margin:0;padding:0 4px;">APP_DEBUG=true</code>）时展示，
                            或查看状态文件与系统日志。
                        </div>
                    @endif

                    <div class="circuit-fix">
                        <div><b>复位方式</b></div>
                        <div>1. 修复上述故障代码后，删除状态文件即可立即恢复：</div>
                        <code>{{ $stateFile }}</code>
                        <div>2. 或不做处理，等待冷却期结束后系统自动放行一次重试；若仍失败将再次熔断。</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
