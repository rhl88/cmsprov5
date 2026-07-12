<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>点点游戏</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'PingFang SC', 'Hiragino Sans GB', 'Microsoft YaHei', sans-serif;
            background: #f5f6fa;
            color: #333;
            height: 100vh;
            overflow: hidden;
        }

        /* 整体布局 */
        .app-container {
            display: flex;
            height: 100vh;
        }

        /* 侧边栏 */
        .sidebar {
            width: 200px;
            background: #2c3e50;
            color: #fff;
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
        }
        .sidebar-header {
            padding: 20px 16px;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        .sidebar-header h3 {
            font-size: 18px;
            font-weight: 600;
        }
        .sidebar-nav {
            flex: 1;
            padding: 10px 0;
        }
        .nav-item {
            display: block;
            width: 100%;
            padding: 14px 20px;
            color: #ecf0f1;
            text-decoration: none;
            font-size: 14px;
            cursor: pointer;
            border: none;
            background: none;
            text-align: left;
            transition: background 0.2s;
        }
        .nav-item:hover {
            background: #34495e;
        }
        .nav-item.active {
            background: #667eea;
            color: #fff;
        }
        .nav-item.danger {
            color: #e74c3c;
        }
        .nav-item.danger:hover {
            background: rgba(231, 76, 60, 0.15);
        }

        /* 右侧内容区 */
        .main-content {
            flex: 1;
            overflow-y: auto;
            padding: 24px;
        }

        /* 面板 */
        .panel {
            display: none;
        }
        .panel.active {
            display: block;
        }
        .panel-title {
            font-size: 20px;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 2px solid #667eea;
        }

        /* 卡片 */
        .card {
            background: #fff;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 16px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
        }
        .card-title {
            font-size: 15px;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 12px;
        }

        /* 用户信息 */
        .user-info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }
        .info-item {
            padding: 12px;
            background: #f8f9fa;
            border-radius: 6px;
        }
        .info-item .label {
            font-size: 12px;
            color: #95a5a6;
            margin-bottom: 4px;
        }
        .info-item .value {
            font-size: 18px;
            font-weight: 600;
            color: #2c3e50;
        }

        /* 游戏状态 */
        .state-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
        }
        .state-item {
            padding: 14px;
            background: #f8f9fa;
            border-radius: 6px;
            text-align: center;
        }
        .state-item .label {
            font-size: 12px;
            color: #95a5a6;
            margin-bottom: 4px;
        }
        .state-item .value {
            font-size: 20px;
            font-weight: 700;
            color: #667eea;
        }

        /* 按钮 */
        .btn {
            display: inline-block;
            padding: 10px 24px;
            border: none;
            border-radius: 5px;
            font-size: 14px;
            cursor: pointer;
            transition: background 0.2s, opacity 0.2s;
        }
        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        .btn-primary {
            background: #667eea;
            color: #fff;
        }
        .btn-primary:hover:not(:disabled) {
            background: #5a6fd8;
        }
        .btn-success {
            background: #2ecc71;
            color: #fff;
        }
        .btn-success:hover:not(:disabled) {
            background: #27ae60;
        }
        .btn-danger {
            background: #e74c3c;
            color: #fff;
        }
        .btn-danger:hover:not(:disabled) {
            background: #c0392b;
        }

        /* Tab 切换 */
        .tab-bar {
            display: flex;
            margin-bottom: 16px;
            border-bottom: 2px solid #eee;
        }
        .tab-item {
            padding: 10px 20px;
            font-size: 14px;
            color: #95a5a6;
            cursor: pointer;
            border-bottom: 2px solid transparent;
            margin-bottom: -2px;
            transition: color 0.2s, border-color 0.2s;
        }
        .tab-item:hover {
            color: #667eea;
        }
        .tab-item.active {
            color: #667eea;
            border-bottom-color: #667eea;
            font-weight: 600;
        }

        /* 排行列表 */
        .rank-list {
            list-style: none;
        }
        .rank-item {
            display: flex;
            align-items: center;
            padding: 12px 16px;
            border-bottom: 1px solid #f0f0f0;
        }
        .rank-item:last-child {
            border-bottom: none;
        }
        .rank-num {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            font-weight: 700;
            margin-right: 12px;
            flex-shrink: 0;
        }
        .rank-num.top1 { background: #ffd700; color: #fff; }
        .rank-num.top2 { background: #c0c0c0; color: #fff; }
        .rank-num.top3 { background: #cd7f32; color: #fff; }
        .rank-num.normal { background: #ecf0f1; color: #95a5a6; }
        .rank-name {
            flex: 1;
            font-size: 14px;
            color: #2c3e50;
        }
        .rank-value {
            font-size: 14px;
            font-weight: 600;
            color: #667eea;
        }

        /* 分享列表 */
        .share-list {
            list-style: none;
        }
        .share-item {
            padding: 12px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        .share-item:last-child {
            border-bottom: none;
        }
        .share-id {
            font-size: 13px;
            color: #667eea;
            word-break: break-all;
        }
        .share-meta {
            font-size: 12px;
            color: #95a5a6;
            margin-top: 4px;
        }
        .share-link-box {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 8px;
        }
        .share-link-input {
            flex: 1;
            height: 36px;
            padding: 0 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 12px;
            color: #555;
            background: #f8f9fa;
        }

        /* 设置面板 */
        .setting-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 14px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        .setting-item:last-child {
            border-bottom: none;
        }
        .setting-label {
            font-size: 14px;
            color: #2c3e50;
        }
        .switch {
            position: relative;
            width: 44px;
            height: 24px;
        }
        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        .switch-slider {
            position: absolute;
            top: 0; left: 0; right: 0; bottom: 0;
            background: #ccc;
            border-radius: 24px;
            cursor: pointer;
            transition: background 0.3s;
        }
        .switch-slider::before {
            content: '';
            position: absolute;
            width: 20px;
            height: 20px;
            left: 2px;
            bottom: 2px;
            background: #fff;
            border-radius: 50%;
            transition: transform 0.3s;
        }
        .switch input:checked + .switch-slider {
            background: #667eea;
        }
        .switch input:checked + .switch-slider::before {
            transform: translateX(20px);
        }

        /* 公告/游戏介绍 */
        .content-body {
            line-height: 1.8;
            font-size: 14px;
            color: #555;
        }
        .content-body h1, .content-body h2, .content-body h3 {
            color: #2c3e50;
            margin: 16px 0 8px;
        }
        .content-body p {
            margin-bottom: 10px;
        }
        .empty-tip {
            text-align: center;
            color: #95a5a6;
            padding: 40px 0;
            font-size: 14px;
        }

        /* Toast 提示 */
        .toast {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: rgba(0, 0, 0, 0.75);
            color: #fff;
            padding: 12px 28px;
            border-radius: 6px;
            font-size: 14px;
            z-index: 9999;
            display: none;
            pointer-events: none;
        }
    </style>
</head>
<body>
    <div class="app-container">
        <!-- 侧边栏 -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h3>点点游戏</h3>
            </div>
            <div class="sidebar-nav">
                <button class="nav-item active" data-panel="homePanel" onclick="switchPanel('homePanel', this)">首页</button>
                <button class="nav-item" data-panel="rankingPanel" onclick="switchPanel('rankingPanel', this)">排行榜</button>
                <button class="nav-item" data-panel="sharePanel" onclick="switchPanel('sharePanel', this)">分享</button>
                <button class="nav-item" data-panel="announcementPanel" onclick="switchPanel('announcementPanel', this)">公告</button>
                <button class="nav-item" data-panel="gameIntroPanel" onclick="switchPanel('gameIntroPanel', this)">游戏介绍</button>
                <button class="nav-item" data-panel="settingsPanel" onclick="switchPanel('settingsPanel', this)">个人设置</button>
                <button class="nav-item danger" onclick="logout()">退出登录</button>
            </div>
        </div>

        <!-- 右侧内容区 -->
        <div class="main-content">
            <!-- 首页面板 -->
            <div class="panel active" id="homePanel">
                <div class="panel-title">首页</div>
                <div class="card">
                    <div class="card-title">用户信息</div>
                    <div class="user-info-grid">
                        <div class="info-item">
                            <div class="label">用户名</div>
                            <div class="value" id="infoUsername">--</div>
                        </div>
                        <div class="info-item">
                            <div class="label">等级</div>
                            <div class="value" id="infoLevel">--</div>
                        </div>
                        <div class="info-item">
                            <div class="label">星尘</div>
                            <div class="value" id="infoStardust">--</div>
                        </div>
                        <div class="info-item">
                            <div class="label">分数</div>
                            <div class="value" id="infoScore">--</div>
                        </div>
                    </div>
                </div>
                <div class="card">
                    <div class="card-title">游戏状态</div>
                    <div class="state-grid" id="gameStateGrid">
                        <div class="state-item">
                            <div class="label">分数</div>
                            <div class="value" id="stateScore">0</div>
                        </div>
                        <div class="state-item">
                            <div class="label">星尘</div>
                            <div class="value" id="stateStar">0</div>
                        </div>
                        <div class="state-item">
                            <div class="label">最高等级</div>
                            <div class="value" id="stateMaxLevel">1</div>
                        </div>
                        <div class="state-item">
                            <div class="label">自动速度</div>
                            <div class="value" id="stateAutoSpeed">0</div>
                        </div>
                        <div class="state-item">
                            <div class="label">幸运时间</div>
                            <div class="value" id="stateLuckTime">0</div>
                        </div>
                        <div class="state-item">
                            <div class="label">音效</div>
                            <div class="value" id="stateAudio">开</div>
                        </div>
                    </div>
                    <div style="margin-top: 16px;">
                        <button class="btn btn-primary" id="syncBtn" onclick="syncGameState()">同步游戏状态</button>
                    </div>
                </div>
            </div>

            <!-- 排行榜面板 -->
            <div class="panel" id="rankingPanel">
                <div class="panel-title">排行榜</div>
                <div class="card">
                    <div class="tab-bar">
                        <div class="tab-item active" onclick="switchRankingTab('level', this)">等级排行</div>
                        <div class="tab-item" onclick="switchRankingTab('score', this)">分数排行</div>
                    </div>
                    <ul class="rank-list" id="rankList">
                        <li class="empty-tip">加载中...</li>
                    </ul>
                </div>
            </div>

            <!-- 分享面板 -->
            <div class="panel" id="sharePanel">
                <div class="panel-title">分享</div>
                <div class="card">
                    <div class="card-title">创建分享</div>
                    <button class="btn btn-primary" id="createShareBtn" onclick="createShare()">创建分享链接</button>
                    <div id="shareResult" style="margin-top: 12px; display: none;">
                        <div class="share-link-box">
                            <input type="text" class="share-link-input" id="shareLinkInput" readonly>
                            <button class="btn btn-success" onclick="copyShareLink()">复制</button>
                        </div>
                    </div>
                </div>
                <div class="card">
                    <div class="card-title">分享记录</div>
                    <ul class="share-list" id="shareList">
                        <li class="empty-tip">加载中...</li>
                    </ul>
                </div>
            </div>

            <!-- 公告面板 -->
            <div class="panel" id="announcementPanel">
                <div class="panel-title">公告</div>
                <div class="card">
                    <div class="content-body" id="announcementContent">
                        <p class="empty-tip">加载中...</p>
                    </div>
                </div>
            </div>

            <!-- 游戏介绍面板 -->
            <div class="panel" id="gameIntroPanel">
                <div class="panel-title">游戏介绍</div>
                <div class="card">
                    <div class="content-body" id="gameIntroContent">
                        <p class="empty-tip">加载中...</p>
                    </div>
                </div>
            </div>

            <!-- 个人设置面板 -->
            <div class="panel" id="settingsPanel">
                <div class="panel-title">个人设置</div>
                <div class="card">
                    <div class="setting-item">
                        <span class="setting-label">音效</span>
                        <label class="switch">
                            <input type="checkbox" id="settingAudio" checked>
                            <span class="switch-slider"></span>
                        </label>
                    </div>
                    <div class="setting-item">
                        <span class="setting-label">震动</span>
                        <label class="switch">
                            <input type="checkbox" id="settingVibrate" checked>
                            <span class="switch-slider"></span>
                        </label>
                    </div>
                    <div style="margin-top: 20px;">
                        <button class="btn btn-primary" onclick="saveSettings()">保存设置</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Toast 提示 -->
    <div class="toast" id="toast"></div>

    <script>
        var API_BASE = '/api/diandian';
        var token = localStorage.getItem('diandian_token');

        // 认证检查
        if (!token) {
            window.location.href = '/diandian';
        }

        // 封装 API 请求
        function apiRequest(method, path, body) {
            var options = {
                method: method,
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': 'Bearer ' + token
                }
            };
            if (body) {
                options.body = JSON.stringify(body);
            }
            return fetch(API_BASE + path, options)
                .then(function(res) {
                    if (res.status === 401) {
                        localStorage.removeItem('diandian_token');
                        window.location.href = '/diandian';
                        return Promise.reject('未授权');
                    }
                    return res.json();
                });
        }

        // Toast 提示
        var toastTimer = null;
        function showToast(msg, duration) {
            var toast = document.getElementById('toast');
            toast.textContent = msg;
            toast.style.display = 'block';
            if (toastTimer) clearTimeout(toastTimer);
            toastTimer = setTimeout(function() {
                toast.style.display = 'none';
            }, duration || 2000);
        }

        // 面板切换
        function switchPanel(panelId, navEl) {
            var panels = document.querySelectorAll('.panel');
            for (var i = 0; i < panels.length; i++) {
                panels[i].classList.remove('active');
            }
            document.getElementById(panelId).classList.add('active');

            var navItems = document.querySelectorAll('.nav-item');
            for (var i = 0; i < navItems.length; i++) {
                navItems[i].classList.remove('active');
            }
            if (navEl) navEl.classList.add('active');

            // 切换面板时加载数据
            if (panelId === 'homePanel') loadUserInfo();
            if (panelId === 'rankingPanel') loadRanking('level');
            if (panelId === 'sharePanel') loadShareList();
            if (panelId === 'announcementPanel') loadAnnouncement();
            if (panelId === 'gameIntroPanel') loadGameIntro();
            if (panelId === 'settingsPanel') loadSettings();
        }

        // ===== 首页面板 =====
        function loadUserInfo() {
            apiRequest('GET', '/user')
                .then(function(res) {
                    if (res.code === 0) {
                        var user = res.data;
                        document.getElementById('infoUsername').textContent = user.username || '--';
                        document.getElementById('infoLevel').textContent = user.level || '--';
                        document.getElementById('infoStardust').textContent = user.stardust || 0;
                        document.getElementById('infoScore').textContent = user.score || 0;

                        // 游戏状态
                        var state = user.game_state || {};
                        document.getElementById('stateScore').textContent = state.score || 0;
                        document.getElementById('stateStar').textContent = state.star || 0;
                        document.getElementById('stateMaxLevel').textContent = state.max_level || 1;
                        document.getElementById('stateAutoSpeed').textContent = state.auto_speed || 0;
                        document.getElementById('stateLuckTime').textContent = state.luck_time || 0;
                        document.getElementById('stateAudio').textContent = state.audio == 1 ? '开' : '关';
                    }
                })
                .catch(function() {});
        }

        function syncGameState() {
            var btn = document.getElementById('syncBtn');
            btn.disabled = true;
            btn.textContent = '同步中...';

            apiRequest('POST', '/game/sync', {})
                .then(function(res) {
                    btn.disabled = false;
                    btn.textContent = '同步游戏状态';
                    if (res.code === 0) {
                        showToast('同步成功');
                        loadUserInfo();
                    } else {
                        showToast(res.msg || '同步失败');
                    }
                })
                .catch(function() {
                    btn.disabled = false;
                    btn.textContent = '同步游戏状态';
                    showToast('网络错误');
                });
        }

        // ===== 排行榜面板 =====
        var currentRankingType = 'level';

        function switchRankingTab(type, tabEl) {
            currentRankingType = type;
            var tabs = document.querySelectorAll('.tab-item');
            for (var i = 0; i < tabs.length; i++) {
                tabs[i].classList.remove('active');
            }
            if (tabEl) tabEl.classList.add('active');
            loadRanking(type);
        }

        function loadRanking(type) {
            var rankList = document.getElementById('rankList');
            rankList.innerHTML = '<li class="empty-tip">加载中...</li>';

            apiRequest('GET', '/ranking?type=' + (type || 'level'))
                .then(function(res) {
                    if (res.code === 0 && res.data && res.data.length > 0) {
                        var html = '';
                        for (var i = 0; i < res.data.length; i++) {
                            var item = res.data[i];
                            var rankClass = 'normal';
                            if (i === 0) rankClass = 'top1';
                            else if (i === 1) rankClass = 'top2';
                            else if (i === 2) rankClass = 'top3';

                            var valueLabel = type === 'score' ? '分数' : '等级';
                            var valueText = type === 'score' ? (item.score || 0) : (item.level || 0);

                            html += '<li class="rank-item">' +
                                '<span class="rank-num ' + rankClass + '">' + (i + 1) + '</span>' +
                                '<span class="rank-name">' + (item.username || '未知') + '</span>' +
                                '<span class="rank-value">' + valueLabel + ': ' + valueText + '</span>' +
                                '</li>';
                        }
                        rankList.innerHTML = html;
                    } else {
                        rankList.innerHTML = '<li class="empty-tip">暂无排行数据</li>';
                    }
                })
                .catch(function() {
                    rankList.innerHTML = '<li class="empty-tip">加载失败</li>';
                });
        }

        // ===== 分享面板 =====
        function createShare() {
            var btn = document.getElementById('createShareBtn');
            btn.disabled = true;
            btn.textContent = '创建中...';

            apiRequest('POST', '/share/create')
                .then(function(res) {
                    btn.disabled = false;
                    btn.textContent = '创建分享链接';
                    if (res.code === 0) {
                        var shareId = res.data.share_id;
                        var shareUrl = window.location.origin + '/diandian?share_id=' + shareId;
                        document.getElementById('shareLinkInput').value = shareUrl;
                        document.getElementById('shareResult').style.display = 'block';
                        showToast('分享链接创建成功');
                        loadShareList();
                    } else {
                        showToast(res.msg || '创建失败');
                    }
                })
                .catch(function() {
                    btn.disabled = false;
                    btn.textContent = '创建分享链接';
                    showToast('网络错误');
                });
        }

        function copyShareLink() {
            var input = document.getElementById('shareLinkInput');
            input.select();
            document.execCommand('copy');
            showToast('链接已复制');
        }

        function loadShareList() {
            var shareList = document.getElementById('shareList');
            shareList.innerHTML = '<li class="empty-tip">加载中...</li>';

            apiRequest('GET', '/share/list')
                .then(function(res) {
                    if (res.code === 0 && res.data && res.data.length > 0) {
                        var html = '';
                        for (var i = 0; i < res.data.length; i++) {
                            var item = res.data[i];
                            var statusText = item.status === 'completed' ? '已完成' : '待使用';
                            var statusColor = item.status === 'completed' ? '#2ecc71' : '#95a5a6';
                            html += '<li class="share-item">' +
                                '<div class="share-id">分享ID: ' + item.share_id + '</div>' +
                                '<div class="share-meta">' +
                                    '分享时间: ' + (item.share_time || '--') +
                                    ' &nbsp;|&nbsp; 状态: <span style="color:' + statusColor + '">' + statusText + '</span>' +
                                '</div>' +
                                '</li>';
                        }
                        shareList.innerHTML = html;
                    } else {
                        shareList.innerHTML = '<li class="empty-tip">暂无分享记录</li>';
                    }
                })
                .catch(function() {
                    shareList.innerHTML = '<li class="empty-tip">加载失败</li>';
                });
        }

        // ===== 公告面板 =====
        function loadAnnouncement() {
            var container = document.getElementById('announcementContent');
            container.innerHTML = '<p class="empty-tip">加载中...</p>';

            apiRequest('GET', '/announcement')
                .then(function(res) {
                    if (res.code === 0 && res.data) {
                        var data = res.data;
                        if (typeof data === 'string') {
                            container.innerHTML = '<p>' + data + '</p>';
                        } else if (data.content) {
                            container.innerHTML = data.content;
                        } else if (data.title) {
                            container.innerHTML = '<h3>' + data.title + '</h3>' +
                                (data.content ? data.content : '');
                        } else {
                            container.innerHTML = '<p class="empty-tip">暂无公告</p>';
                        }
                    } else {
                        container.innerHTML = '<p class="empty-tip">暂无公告</p>';
                    }
                })
                .catch(function() {
                    container.innerHTML = '<p class="empty-tip">加载失败</p>';
                });
        }

        // ===== 游戏介绍面板 =====
        function loadGameIntro() {
            var container = document.getElementById('gameIntroContent');
            container.innerHTML = '<p class="empty-tip">加载中...</p>';

            apiRequest('GET', '/game-intro')
                .then(function(res) {
                    if (res.code === 0 && res.data) {
                        var data = res.data;
                        if (typeof data === 'string') {
                            container.innerHTML = '<p>' + data + '</p>';
                        } else if (data.content) {
                            container.innerHTML = data.content;
                        } else if (data.title) {
                            container.innerHTML = '<h3>' + data.title + '</h3>' +
                                (data.content ? data.content : '');
                        } else {
                            container.innerHTML = '<p class="empty-tip">暂无游戏介绍</p>';
                        }
                    } else {
                        container.innerHTML = '<p class="empty-tip">暂无游戏介绍</p>';
                    }
                })
                .catch(function() {
                    container.innerHTML = '<p class="empty-tip">加载失败</p>';
                });
        }

        // ===== 个人设置面板 =====
        function loadSettings() {
            apiRequest('GET', '/user')
                .then(function(res) {
                    if (res.code === 0 && res.data && res.data.game_state) {
                        var state = res.data.game_state;
                        document.getElementById('settingAudio').checked = state.audio != 0;
                        document.getElementById('settingVibrate').checked = state.vibrate != 0;
                    }
                })
                .catch(function() {});
        }

        function saveSettings() {
            var audio = document.getElementById('settingAudio').checked ? 1 : 0;
            var vibrate = document.getElementById('settingVibrate').checked ? 1 : 0;

            apiRequest('POST', '/game/sync', { audio: audio, vibrate: vibrate })
                .then(function(res) {
                    if (res.code === 0) {
                        showToast('设置已保存');
                    } else {
                        showToast(res.msg || '保存失败');
                    }
                })
                .catch(function() {
                    showToast('网络错误');
                });
        }

        // ===== 退出登录 =====
        function logout() {
            apiRequest('POST', '/logout')
                .then(function() {
                    localStorage.removeItem('diandian_token');
                    window.location.href = '/diandian';
                })
                .catch(function() {
                    localStorage.removeItem('diandian_token');
                    window.location.href = '/diandian';
                });
        }

        // 页面初始化：加载首页数据
        loadUserInfo();
    </script>
@php $siteAnalytics = \App\Models\ConfigItem::where('code', 'site_analytics')->value('value'); @endphp
@if($siteAnalytics)
{!! $siteAnalytics !!}
@endif
</body>
</html>
