<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title>测试环境数据同步中</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html, body { height: 100%; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", "PingFang SC", "Hiragino Sans GB", "Microsoft YaHei", sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e8ecf1 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .sync-container { text-align: center; max-width: 460px; width: 100%; }
        .sync-card {
            background: #fff;
            border-radius: 12px;
            padding: 48px 40px 40px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.08);
        }
        .sync-icon {
            width: 88px;
            height: 88px;
            border-radius: 50%;
            background: linear-gradient(135deg, #4A90E2 0%, #357ABD 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 28px;
            box-shadow: 0 6px 18px rgba(53, 122, 189, 0.35);
        }
        .sync-icon .arrows {
            width: 42px;
            height: 42px;
            border: 4px solid rgba(255, 255, 255, 0.35);
            border-top-color: #fff;
            border-radius: 50%;
            animation: spin 1.1s linear infinite;
        }
        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        .sync-title {
            font-size: 22px;
            font-weight: 600;
            color: #333;
            margin-bottom: 14px;
        }
        .sync-desc {
            font-size: 15px;
            color: #666;
            line-height: 1.7;
        }
        .sync-sub {
            font-size: 13px;
            color: #999;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px dashed #eee;
            line-height: 1.9;
        }
    </style>
</head>
<body>
<div class="sync-container">
    <div class="sync-card">
        <div class="sync-icon"><div class="arrows"></div></div>
        <div class="sync-title">测试环境数据同步中……</div>
        <div class="sync-desc">系统正在从正式库同步数据，同步期间前台暂停访问。</div>
        <div class="sync-sub">
            @if (! empty($startedAt))
                开始时间：{{ $startedAt }}<br>
            @endif
            同步完成后自动恢复，请稍后刷新页面
        </div>
    </div>
</div>
</body>
</html>
