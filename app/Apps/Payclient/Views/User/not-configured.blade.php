<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>未配置</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .not-configured-container {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 400px;
            padding: 40px;
        }
        .not-configured-card {
            text-align: center;
            max-width: 500px;
        }
        .not-configured-card .icon-wrap {
            font-size: 64px;
            color: #ffb800;
            margin-bottom: 20px;
        }
        .not-configured-card h2 {
            font-size: 20px;
            color: #333;
            margin-bottom: 12px;
        }
        .not-configured-card p {
            font-size: 14px;
            color: #999;
            line-height: 1.8;
            margin-bottom: 20px;
        }
        .not-configured-card .steps {
            text-align: left;
            background: #f8f9fa;
            border-radius: 6px;
            padding: 16px 20px;
            margin-bottom: 20px;
        }
        .not-configured-card .steps ol {
            margin: 0;
            padding-left: 20px;
        }
        .not-configured-card .steps li {
            font-size: 13px;
            color: #666;
            line-height: 2;
        }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="not-configured-container">
        <div class="not-configured-card">
            <div class="icon-wrap">
                <i class="fa fa-exclamation-triangle"></i>
            </div>
            <h2>支付服务未配置</h2>
            <p>当前尚未对接支付服务端，无法使用支付相关功能。<br>请联系管理员完成配置后再使用。</p>
            <div class="steps">
                <ol>
                    <li>管理员在后台「聚合支付客户端 → 基础配置」中填写服务端地址</li>
                    <li>在「项目申请」页面提交申请，等待服务端审核通过</li>
                    <li>审核通过后获取 API 凭证（App ID 和 App Secret）</li>
                    <li>将凭证配置到客户端后即可正常使用</li>
                </ol>
            </div>
        </div>
    </div>
</div>
</body>
</html>
