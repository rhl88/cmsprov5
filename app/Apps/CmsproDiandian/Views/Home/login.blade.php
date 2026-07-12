<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>点点游戏 - 登录</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'PingFang SC', 'Hiragino Sans GB', 'Microsoft YaHei', sans-serif;
        }
        .login-card {
            width: 400px;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
            padding: 40px 35px;
        }
        .login-card h2 {
            text-align: center;
            color: #333;
            margin-bottom: 30px;
            font-size: 24px;
            font-weight: 600;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 6px;
            color: #555;
            font-size: 14px;
            font-weight: 500;
        }
        .form-group input {
            width: 100%;
            height: 42px;
            padding: 0 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            outline: none;
            transition: border-color 0.3s;
        }
        .form-group input:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 2px rgba(102, 126, 234, 0.2);
        }
        .btn-submit {
            width: 100%;
            height: 44px;
            background: #667eea;
            color: #fff;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            transition: background 0.3s;
            margin-top: 10px;
        }
        .btn-submit:hover {
            background: #5a6fd8;
        }
        .btn-submit:active {
            background: #4e60c7;
        }
        .error-msg {
            color: #e74c3c;
            font-size: 13px;
            text-align: center;
            margin-bottom: 15px;
            display: none;
        }
        .switch-link {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
            color: #95a5a6;
        }
        .switch-link a {
            color: #667eea;
            text-decoration: none;
            cursor: pointer;
            font-weight: 500;
        }
        .switch-link a:hover {
            text-decoration: underline;
        }
        .form-panel { display: none; }
        .form-panel.active { display: block; }
    </style>
</head>
<body>
    <div class="login-card">
        <h2 id="formTitle">点点游戏</h2>

        <!-- 错误提示 -->
        <div class="error-msg" id="errorMsg"></div>

        <!-- 登录表单 -->
        <div class="form-panel active" id="loginPanel">
            <div class="form-group">
                <label for="loginUsername">用户名</label>
                <input type="text" id="loginUsername" placeholder="请输入用户名" autocomplete="username">
            </div>
            <div class="form-group">
                <label for="loginPassword">密码</label>
                <input type="password" id="loginPassword" placeholder="请输入密码" autocomplete="current-password">
            </div>
            <button class="btn-submit" id="loginBtn">登 录</button>
            <div class="switch-link">
                没有账号？<a id="toRegister">立即注册</a>
            </div>
        </div>

        <!-- 注册表单 -->
        <div class="form-panel" id="registerPanel">
            <div class="form-group">
                <label for="regUsername">用户名</label>
                <input type="text" id="regUsername" placeholder="3-20位，字母数字下划线" autocomplete="username">
            </div>
            <div class="form-group">
                <label for="regPassword">密码</label>
                <input type="password" id="regPassword" placeholder="至少6位密码" autocomplete="new-password">
            </div>
            <div class="form-group">
                <label for="regPasswordConfirm">确认密码</label>
                <input type="password" id="regPasswordConfirm" placeholder="再次输入密码" autocomplete="new-password">
            </div>
            <button class="btn-submit" id="registerBtn">注 册</button>
            <div class="switch-link">
                已有账号？<a id="toLogin">立即登录</a>
            </div>
        </div>
    </div>

    <script>
        var API_BASE = '/api/diandian';

        // 切换登录/注册面板
        var loginPanel = document.getElementById('loginPanel');
        var registerPanel = document.getElementById('registerPanel');
        var formTitle = document.getElementById('formTitle');
        var errorMsg = document.getElementById('errorMsg');

        function hideError() {
            errorMsg.style.display = 'none';
            errorMsg.textContent = '';
        }

        function showError(msg) {
            errorMsg.textContent = msg;
            errorMsg.style.display = 'block';
        }

        document.getElementById('toRegister').addEventListener('click', function() {
            loginPanel.classList.remove('active');
            registerPanel.classList.add('active');
            formTitle.textContent = '注册账号';
            hideError();
        });

        document.getElementById('toLogin').addEventListener('click', function() {
            registerPanel.classList.remove('active');
            loginPanel.classList.add('active');
            formTitle.textContent = '点点游戏';
            hideError();
        });

        // 登录
        document.getElementById('loginBtn').addEventListener('click', function() {
            var username = document.getElementById('loginUsername').value.trim();
            var password = document.getElementById('loginPassword').value;

            if (!username) { showError('请输入用户名'); return; }
            if (!password) { showError('请输入密码'); return; }

            hideError();
            var btn = this;
            btn.disabled = true;
            btn.textContent = '登录中...';

            fetch(API_BASE + '/login', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ username: username, password: password })
            })
            .then(function(res) { return res.json(); })
            .then(function(data) {
                btn.disabled = false;
                btn.textContent = '登 录';
                if (data.code === 0) {
                    localStorage.setItem('diandian_token', data.data.token);
                    window.location.href = '/diandian/game';
                } else {
                    showError(data.msg || '登录失败');
                }
            })
            .catch(function() {
                btn.disabled = false;
                btn.textContent = '登 录';
                showError('网络错误，请稍后重试');
            });
        });

        // 注册
        document.getElementById('registerBtn').addEventListener('click', function() {
            var username = document.getElementById('regUsername').value.trim();
            var password = document.getElementById('regPassword').value;
            var passwordConfirmation = document.getElementById('regPasswordConfirm').value;

            if (!username) { showError('请输入用户名'); return; }
            if (username.length < 3 || username.length > 20) { showError('用户名需3-20个字符'); return; }
            if (!/^[a-zA-Z0-9_]+$/.test(username)) { showError('用户名只能包含字母、数字和下划线'); return; }
            if (!password) { showError('请输入密码'); return; }
            if (password.length < 6) { showError('密码至少6位'); return; }
            if (password !== passwordConfirmation) { showError('两次密码输入不一致'); return; }

            hideError();
            var btn = this;
            btn.disabled = true;
            btn.textContent = '注册中...';

            fetch(API_BASE + '/register', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    username: username,
                    password: password,
                    password_confirmation: passwordConfirmation
                })
            })
            .then(function(res) { return res.json(); })
            .then(function(data) {
                btn.disabled = false;
                btn.textContent = '注 册';
                if (data.code === 0) {
                    localStorage.setItem('diandian_token', data.data.token);
                    window.location.href = '/diandian/game';
                } else {
                    showError(data.msg || '注册失败');
                }
            })
            .catch(function() {
                btn.disabled = false;
                btn.textContent = '注 册';
                showError('网络错误，请稍后重试');
            });
        });

        // 回车提交
        document.getElementById('loginPassword').addEventListener('keydown', function(e) {
            if (e.key === 'Enter') document.getElementById('loginBtn').click();
        });
        document.getElementById('regPasswordConfirm').addEventListener('keydown', function(e) {
            if (e.key === 'Enter') document.getElementById('registerBtn').click();
        });

        // 已登录则跳转
        if (localStorage.getItem('diandian_token')) {
            window.location.href = '/diandian/game';
        }
    </script>
@php $siteAnalytics = \App\Models\ConfigItem::where('code', 'site_analytics')->value('value'); @endphp
@if($siteAnalytics)
{!! $siteAnalytics !!}
@endif
</body>
</html>
