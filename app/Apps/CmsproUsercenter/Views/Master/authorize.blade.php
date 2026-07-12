<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>授权确认</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/layui/css/layui.css') }}">
    <style>
        body { background: #f2f2f2; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
        .auth-card { background: #fff; border-radius: 8px; box-shadow: 0 2px 12px rgba(0,0,0,0.1); padding: 40px; max-width: 460px; width: 90%; }
        .auth-card h2 { text-align: center; margin: 0 0 10px; font-size: 20px; color: #333; }
        .auth-card .app-name { text-align: center; font-size: 16px; color: #1E9FFF; margin-bottom: 20px; }
        .auth-card .scope-list { margin: 20px 0; padding: 15px; background: #f8f8f8; border-radius: 4px; }
        .auth-card .scope-item { padding: 6px 0; font-size: 14px; color: #555; }
        .auth-card .scope-item i { color: #1E9FFF; margin-right: 8px; }
        .auth-card .btn-group { display: flex; gap: 15px; margin-top: 25px; }
        .auth-card .btn-group form { flex: 1; }
        .auth-card .btn-group .layui-btn { width: 100%; }
    </style>
</head>
<body>
<div class="auth-card">
    <h2>授权确认</h2>
    <div class="app-name">{{ $client->app_name }} 请求以下权限</div>

    <div class="scope-list">
        @foreach(explode(',', $scope) as $s)
            @php
                $scopeLabels = [
                    'user' => '用户基本信息（用户名、昵称、头像）',
                    'points' => '积分数据（积分余额、变动记录）',
                    'finance' => '财务数据（账户余额、交易记录）',
                ];
                $label = $scopeLabels[trim($s)] ?? trim($s);
            @endphp
            <div class="scope-item"><i class="layui-icon layui-icon-ok-circle"></i>{{ $label }}</div>
        @endforeach
    </div>

    <div class="btn-group">
        <form method="POST" action="{{ url()->current() }}">
            {{ csrf_field() }}
            <input type="hidden" name="client_id" value="{{ $client->app_id }}">
            <input type="hidden" name="redirect_uri" value="{{ $redirect_uri }}">
            <input type="hidden" name="scope" value="{{ $scope }}">
            <input type="hidden" name="state" value="{{ $state }}">
            <button type="submit" class="layui-btn layui-btn-normal">授权</button>
        </form>
        <form method="POST" action="{{ url()->current() }}">
            {{ csrf_field() }}
            <input type="hidden" name="client_id" value="{{ $client->app_id }}">
            <input type="hidden" name="redirect_uri" value="{{ $redirect_uri }}">
            <input type="hidden" name="scope" value="{{ $scope }}">
            <input type="hidden" name="state" value="{{ $state }}">
            <input type="hidden" name="action" value="deny">
            <button type="submit" class="layui-btn layui-btn-primary">拒绝</button>
        </form>
    </div>
</div>
</body>
</html>
