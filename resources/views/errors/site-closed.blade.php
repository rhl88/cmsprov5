<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title>系统关闭升级中</title>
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
        .closed-container { text-align: center; max-width: 420px; width: 100%; }
        .closed-card {
            background: #fff;
            border-radius: 12px;
            padding: 48px 40px 40px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.08);
        }
        .closed-icon {
            width: 88px;
            height: 88px;
            border-radius: 50%;
            background: linear-gradient(135deg, #FFB800 0%, #FF9500 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 28px;
            box-shadow: 0 6px 18px rgba(255, 149, 0, 0.35);
        }
        .closed-icon .gear {
            width: 40px;
            height: 40px;
            border: 4px solid #fff;
            border-radius: 50%;
            position: relative;
            animation: rotate 2.4s linear infinite;
        }
        .closed-icon .gear::before {
            content: '';
            position: absolute;
            left: -11px; right: -11px; top: 11px; bottom: 11px;
            border: 4px solid #fff;
            border-radius: 50%;
        }
        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        .closed-title {
            font-size: 22px;
            font-weight: 600;
            color: #333;
            margin-bottom: 14px;
        }
        .closed-desc {
            font-size: 15px;
            color: #666;
            line-height: 1.7;
        }
        .closed-sub {
            font-size: 13px;
            color: #999;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px dashed #eee;
        }
    </style>
</head>
<body>
<div class="closed-container">
    <div class="closed-card">
        <div class="closed-icon">
            <div class="gear"></div>
        </div>
        <div class="closed-title">系统关闭升级中……</div>
        <div class="closed-desc">请稍候访问。</div>
        <div class="closed-sub">系统正在维护升级，给您带来不便敬请谅解</div>
    </div>
</div>
</body>
</html>
