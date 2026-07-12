@php
$colorSchemes = [
    'logged_in_valid' => ['bg' => '#e8f5e9', 'border' => '#4caf50', 'icon' => 'layui-icon-username', 'text' => '已登录（Cookie 有效）', 'color' => '#2e7d32'],
    'logged_in_invalid' => ['bg' => '#fff3e0', 'border' => '#ff9800', 'icon' => 'layui-icon-username', 'text' => 'Cookie 已过期，请重新登录', 'color' => '#e65100'],
    'not_logged_in' => ['bg' => '#fbe9e7', 'border' => '#f44336', 'icon' => 'layui-icon-close', 'text' => '未登录', 'color' => '#c62828'],
];
$loginStatus = $loginInfo['logged_in'] ? ($loginInfo['valid'] ? 'logged_in_valid' : 'logged_in_invalid') : 'not_logged_in';
$scheme = $colorSchemes[$loginStatus];
@endphp
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>抖音下载 - 应用设置</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .settings-section { margin-bottom: 30px; }
        .settings-section .section-title { font-size: 16px; font-weight: 600; padding: 10px 0; border-bottom: 2px solid #1e9fff; margin-bottom: 20px; }
        .settings-form-wrap { max-width: 750px; }
        .settings-form-wrap .layui-form-label { width: 130px; }
        .settings-form-wrap .layui-input-block { margin-left: 160px; }
        .settings-form-wrap .layui-input { max-width: 400px; }
        .settings-form-wrap .layui-form-select { max-width: 400px; }
        .btn-area { margin-top: 25px; padding-left: 160px; }

        /* 登录状态卡片 */
        .login-status-card { max-width: 750px; padding: 20px; border-radius: 6px; border: 1px solid {{ $scheme['border'] }}; background: {{ $scheme['bg'] }}; margin-bottom: 20px; display: flex; align-items: center; gap: 15px; }
        .login-status-card .status-icon { font-size: 36px; color: {{ $scheme['border'] }}; }
        .login-status-card .status-text { font-size: 15px; color: {{ $scheme['color'] }}; font-weight: 500; }
        .login-status-card .status-detail { font-size: 13px; color: #666; margin-top: 4px; }
        .login-status-card .status-actions { margin-left: auto; display: flex; gap: 8px; }
        .login-info-avatar { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; border: 2px solid #fff; box-shadow: 0 1px 4px rgba(0,0,0,0.1); }
    </style>
</head>
<body>
<div class="pear-container" style="padding: 15px;">
    {{-- 顶部提示：说明 Cookie 用途 --}}
    <div class="layui-row">
        <div class="layui-col-md12">
            <div class="layui-card">
                <div class="layui-card-body" style="padding: 15px 20px; background: #f8f9fa; border-left: 4px solid #1e9fff;">
                    <p style="margin: 0; color: #555; font-size: 14px;">
                        <i class="layui-icon layui-icon-tips" style="color: #1e9fff; margin-right: 5px;"></i>
                        抖音部分博主的最新视频需要登录账号才能查看。设置登录后，系统会在抓取时自动注入 Cookie，以获取完整的视频列表。
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- 登录状态 --}}
    <div class="layui-row">
        <div class="layui-col-md12">
            <div class="layui-card">
                <div class="layui-card-body">
                    <div class="login-status-card" id="loginStatusCard">
                        <div class="status-icon">
                            @if($loginInfo['avatar'])
                            <img src="{{ $loginInfo['avatar'] }}" class="login-info-avatar" alt="头像">
                            @else
                            <i class="layui-icon {{ $scheme['icon'] }}"></i>
                            @endif
                        </div>
                        <div>
                            <div class="status-text">{{ $scheme['text'] }}</div>
                            <div class="status-detail">
                                @if($loginInfo['logged_in'])
                                    @if($loginInfo['nickname'])
                                    账号：{{ $loginInfo['nickname'] }} &nbsp;|&nbsp;
                                    @endif
                                    Cookie 数：{{ $loginInfo['cookie_count'] }} &nbsp;|&nbsp;
                                    验证时间：{{ $loginInfo['verified_at'] ?: '--' }}
                                    @if($loginInfo['error_message'])
                                    <br><span style="color:#e65100;">验证异常：{{ $loginInfo['error_message'] }}</span>
                                    @endif
                                @else
                                    尚未配置登录信息
                                @endif
                            </div>
                        </div>
                        <div class="status-actions">
                            <button type="button" class="layui-btn layui-btn-sm" id="refreshStatusBtn"><i class="layui-icon layui-icon-refresh"></i> 刷新</button>
                            @if($loginInfo['logged_in'])
                            <button type="button" class="layui-btn layui-btn-sm layui-btn-warm" id="clearCookieBtn"><i class="layui-icon layui-icon-delete"></i> 清除 Cookie</button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- 登录操作 --}}
    <div class="layui-row">
        <div class="layui-col-md12">
            <div class="layui-card">
                <div class="layui-card-body">
                    <div style="margin-bottom: 15px; display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
                        <span style="font-weight: 600; font-size: 14px;">登录方式：</span>
                        <button type="button" class="layui-btn layui-btn-normal" id="chromeLoginBtn"><i class="layui-icon layui-icon-browser"></i> 启动Chrome网页登录</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- 基本设置 --}}
    <div class="layui-row">
        <div class="layui-col-md12">
            <div class="layui-card">
                <div class="layui-card-body" style="padding: 20px;">
                    <form class="layui-form settings-form-wrap" lay-filter="settingsForm">
                        <div class="settings-section">
                            <div class="section-title"><i class="layui-icon layui-icon-set"></i> 基本设置</div>

                            <div class="layui-form-item">
                                <label class="layui-form-label">抓取最大视频数</label>
                                <div class="layui-input-block">
                                    <input type="number" name="crawl_max_videos" class="layui-input" value="{{ $settings['crawl_max_videos'] ?? 20 }}" min="1" max="200">
                                    <div class="layui-form-mid layui-word-aux">每次抓取每个博主最多获取的视频数量</div>
                                </div>
                            </div>

                            <div class="layui-form-item">
                                <label class="layui-form-label">直链过期时间（小时）</label>
                                <div class="layui-input-block">
                                    <input type="number" name="direct_url_expire" class="layui-input" value="{{ $settings['direct_url_expire'] ?? 6 }}" min="1" max="168">
                                    <div class="layui-form-mid layui-word-aux">解析后的视频直链有效时长，过期后需重新解析</div>
                                </div>
                            </div>

                            <div class="layui-form-item">
                                <label class="layui-form-label">抓取间隔（秒）</label>
                                <div class="layui-input-block">
                                    <input type="number" name="crawl_interval" class="layui-input" value="{{ $settings['crawl_interval'] ?? 30 }}" min="5" max="3600">
                                    <div class="layui-form-mid layui-word-aux">两次抓取操作之间的最小间隔，避免被抖音风控</div>
                                </div>
                            </div>

                            <div class="layui-form-item">
                                <label class="layui-form-label">抓取后自动解析</label>
                                <div class="layui-input-block">
                                    <input type="checkbox" name="auto_resolve_on_crawl" lay-skin="switch" value="1" {{ ($settings['auto_resolve_on_crawl'] ?? true) ? 'checked' : '' }}>
                                    <div class="layui-form-mid layui-word-aux">抓取完成后自动解析视频直链</div>
                                </div>
                            </div>

                            <div class="layui-form-item">
                                <label class="layui-form-label">视频下载路径</label>
                                <div class="layui-input-block">
                                    <input type="text" name="download_path" class="layui-input" value="{{ $settings['download_path'] ?? '' }}" placeholder="例如：D:\DouyinVideos">
                                    <div class="layui-form-mid layui-word-aux">解析成功后自动将视频下载到此目录（留空则不下载）。需要本地服务已启动。</div>
                                </div>
                            </div>
                        </div>

                        <div class="btn-area">
                            <button class="layui-btn" lay-submit lay-filter="saveSettings"><i class="layui-icon layui-icon-ok"></i> 保存设置</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'jquery', 'layer'], function() {
    var form = layui.form;
    var $ = layui.jquery;
    var layer = layui.layer;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    form.render();

    // ========================================
    //  1. 保存基本设置
    // ========================================
    form.on('submit(saveSettings)', function(data) {
        var field = data.field;
        // 复选框处理：未勾选时不会提交值
        field.auto_resolve_on_crawl = field.auto_resolve_on_crawl ? '1' : '0';

        var loadIdx = layer.load();
        $.ajax({
            url: '/api/admin/cmspro/douyindown/settings',
            type: 'POST',
            dataType: 'json',
            data: field,
            success: function(res) {
                layer.close(loadIdx);
                if (res.code === 0) {
                    layer.msg('保存成功', { icon: 1, time: 1500 });
                } else {
                    layer.msg(res.message || '保存失败', { icon: 2, time: 1500 });
                }
            },
            error: function(jqXHR) {
                layer.close(loadIdx);
                var msg = '请求失败';
                try { var res = JSON.parse(jqXHR.responseText); if (res.message) msg = res.message; } catch(e) {}
                layer.msg(msg, { icon: 2 });
            }
        });
        return false;
    });

    // ========================================
    //  2. 刷新登录状态
    // ========================================
    $('#refreshStatusBtn').on('click', function() {
        var loadIdx = layer.load();
        $.ajax({
            url: '/api/admin/cmspro/douyindown/settings/login-status',
            type: 'GET',
            dataType: 'json',
            success: function(res) {
                layer.close(loadIdx);
                if (res.code === 0 && res.data) {
                    updateLoginStatusUI(res.data);
                }
            },
            error: function() {
                layer.close(loadIdx);
                layer.msg('刷新失败', { icon: 2 });
            }
        });
    });

    // ========================================
    //  3. Chrome 网页登录
    // ========================================
    var chromeLoginSessionToken = '';

    $('#chromeLoginBtn').on('click', function() {
        var loadIdx = layer.load(1, {shade:[0.3,'#000']});
        $.ajax({
            url: '/api/admin/cmspro/douyindown/settings/chrome-login/start',
            type: 'POST',
            dataType: 'json',
            success: function(res) {
                layer.close(loadIdx);
                if (res.code === 0 && res.data && res.data.session_token) {
                    chromeLoginSessionToken = res.data.session_token;
                    // 打开操作弹窗
                    layer.open({
                        type: 1,
                        title: 'Chrome 网页登录',
                        area: ['420px', '320px'],
                        shadeClose: false,
                        content: '<div style="padding: 25px;">' +
                            '<div style="display:flex;align-items:center;gap:12px;margin-bottom:20px;">' +
                            '<i class="layui-icon layui-icon-browser" style="font-size:36px;color:#1e9fff;"></i>' +
                            '<div><div style="font-size:16px;font-weight:600;color:#333;">Chrome 浏览器已启动</div>' +
                            '<div style="font-size:13px;color:#999;margin-top:4px;">请在弹出的浏览器窗口中登录抖音</div></div></div>' +
                            '<div style="background:#f8f9fa;border-radius:6px;padding:15px;margin-bottom:20px;">' +
                            '<p style="margin:0 0 8px;font-size:13px;color:#555;"><i class="layui-icon layui-icon-about" style="color:#1e9fff;margin-right:5px;"></i>操作步骤：</p>' +
                            '<ol style="margin:0;padding-left:20px;font-size:13px;color:#666;line-height:2;">' +
                            '<li>在弹出的 Chrome 浏览器中输入抖音账号密码登录</li>' +
                            '<li>登录成功后，点击下方「保存状态」按钮</li>' +
                            '<li>系统将自动保存登录 Cookie，后续抓取时使用</li></ol></div>' +
                            '<div style="text-align:center;display:flex;gap:10px;justify-content:center;">' +
                            '<button type="button" class="layui-btn" id="saveChromeStateBtn"><i class="layui-icon layui-icon-ok"></i> 保存状态</button>' +
                            '<button type="button" class="layui-btn layui-btn-primary" id="closeChromeLayerBtn">关闭</button></div></div>',
                        success: function(layero, idx) {
                            // 保存状态按钮
                            layero.find('#saveChromeStateBtn').on('click', function() {
                                saveChromeLoginState(idx);
                            });
                            // 关闭按钮
                            layero.find('#closeChromeLayerBtn').on('click', function() {
                                layer.close(idx);
                            });
                        }
                    });
                } else {
                    layer.msg(res.message || '启动 Chrome 失败', { icon: 2 });
                }
            },
            error: function(jqXHR) {
                layer.close(loadIdx);
                var msg = '请求失败';
                try { var res = JSON.parse(jqXHR.responseText); if (res.message) msg = res.message; } catch(e) {}
                layer.msg(msg, { icon: 2 });
            }
        });
    });

    function saveChromeLoginState(layerIdx) {
        if (!chromeLoginSessionToken) {
            layer.msg('会话已过期，请重新启动', { icon: 2 });
            return;
        }
        var loadIdx = layer.load(1, {shade:[0.3,'#000']});
        $.ajax({
            url: '/api/admin/cmspro/douyindown/settings/chrome-login/save-state',
            type: 'POST',
            dataType: 'json',
            data: { session_token: chromeLoginSessionToken },
            success: function(res) {
                layer.close(loadIdx);
                if (res.code === 0) {
                    layer.close(layerIdx);
                    layer.msg('登录状态保存成功', { icon: 1, time: 2000 });
                    chromeLoginSessionToken = '';
                    refreshLoginStatus();
                } else {
                    layer.msg(res.message || '保存失败', { icon: 2 });
                }
            },
            error: function(jqXHR) {
                layer.close(loadIdx);
                var msg = '请求失败';
                try { var res = JSON.parse(jqXHR.responseText); if (res.message) msg = res.message; } catch(e) {}
                layer.msg(msg, { icon: 2 });
            }
        });
    }

    // ========================================
    //  4. 清除 Cookie
    // ========================================
    $('#clearCookieBtn').on('click', function() {
        layer.confirm('确定要清除已保存的 Cookie 吗？', { icon: 3, title: '提示' }, function(confirmIdx) {
            var loadIdx = layer.load();
            $.ajax({
                url: '/api/admin/cmspro/douyindown/settings/cookie',
                type: 'DELETE',
                dataType: 'json',
                success: function(res) {
                    layer.close(loadIdx);
                    layer.close(confirmIdx);
                    if (res.code === 0) {
                        layer.msg('Cookie 已清除', { icon: 1, time: 1500 });
                        refreshLoginStatus();
                    } else {
                        layer.msg(res.message || '清除失败', { icon: 2 });
                    }
                },
                error: function() {
                    layer.close(loadIdx);
                    layer.msg('请求失败', { icon: 2 });
                }
            });
        });
    });

    // ========================================
    //  6. 通用：刷新登录状态 UI
    // ========================================
    function refreshLoginStatus() {
        $.ajax({
            url: '/api/admin/cmspro/douyindown/settings/login-status',
            type: 'GET',
            dataType: 'json',
            success: function(res) {
                if (res.code === 0 && res.data) {
                    updateLoginStatusUI(res.data);
                }
            }
        });
    }

    function updateLoginStatusUI(info) {
        var card = $('#loginStatusCard');
        var loggedIn = info.logged_in;
        var valid = info.valid;

        var scheme = {};
        if (loggedIn && valid) {
            scheme = { bg: '#e8f5e9', border: '#4caf50', text: '已登录（Cookie 有效）', color: '#2e7d32' };
        } else if (loggedIn && !valid) {
            scheme = { bg: '#fff3e0', border: '#ff9800', text: 'Cookie 已过期，请重新登录', color: '#e65100' };
        } else {
            scheme = { bg: '#fbe9e7', border: '#f44336', text: '未登录', color: '#c62828' };
        }

        card.css({ background: scheme.bg, borderColor: scheme.border });
        card.find('.status-icon').html(
            info.avatar
                ? '<img src="' + info.avatar + '" class="login-info-avatar">'
                : '<i class="layui-icon layui-icon-username" style="font-size:36px;color:' + scheme.border + '"></i>'
        );
        card.find('.status-text').css({ color: scheme.color }).text(scheme.text);
        card.find('.status-detail').html(buildDetail(info));

        // 清除按钮显示控制
        if (loggedIn && card.find('#clearCookieBtn').length === 0) {
            card.find('.status-actions').append(
                '<button type="button" class="layui-btn layui-btn-sm layui-btn-warm" id="clearCookieBtn"><i class="layui-icon layui-icon-delete"></i> 清除 Cookie</button>'
            );
            // 重新绑定清除事件
            $('#clearCookieBtn').off('click').on('click', function() {
                $('#clearCookieBtn').trigger('click');
            });
        } else if (!loggedIn) {
            card.find('#clearCookieBtn').remove();
        }
    }

    function buildDetail(info) {
        var parts = [];
        if (info.nickname) parts.push('账号：' + info.nickname);
        if (info.cookie_count !== undefined) parts.push('Cookie 数：' + info.cookie_count);
        if (info.verified_at) parts.push('验证时间：' + info.verified_at);
        if (info.error_message) parts.push('<br><span style="color:#e65100;">验证异常：' + info.error_message + '</span>');
        return parts.join(' &nbsp;|&nbsp; ') || '尚未配置登录信息';
    }
});
</script>
</body>
</html>
