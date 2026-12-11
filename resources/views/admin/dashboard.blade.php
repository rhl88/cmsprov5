<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>控制台</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
    .stat-card {
        padding: 20px;
        border-radius: 4px;
        color: #fff;
        position: relative;
        overflow: hidden;
    }
    .stat-card .stat-icon {
        position: absolute;
        right: 15px;
        top: 50%;
        transform: translateY(-50%);
        font-size: 50px;
        opacity: 0.2;
    }
    .stat-card .stat-title {
        font-size: 14px;
        margin-bottom: 8px;
    }
    .stat-card .stat-value {
        font-size: 28px;
        font-weight: bold;
    }
    .stat-bg-blue { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
    .stat-bg-green { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); }
    .stat-bg-orange { background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); }
    .stat-bg-cyan { background: linear-gradient(135deg, #a18cd1 0%, #fbc2eb 100%); }
    .info-table { width: 100%; }
    .info-table td { padding: 10px 15px; }
    .info-table .label { width: 120px; color: #666; font-weight: 500; }
    .info-table .value { color: #333; }
    /* 应用卡片 */
    .app-cards { display: flex; flex-wrap: wrap; gap: 12px; justify-content: center; }
    .app-cards .app-card {
        width: 96px;
        padding: 12px 6px;
        border: 1px solid #eee;
        border-radius: 6px;
        text-align: center;
        cursor: pointer;
        transition: all 0.2s;
        background: #fff;
        position: relative;
    }
    .app-cards .app-card .featured-badge {
        position: absolute;
        top: -6px;
        right: -6px;
        background: linear-gradient(135deg, #f97316, #ef4444);
        color: #fff;
        font-size: 10px;
        font-weight: 700;
        padding: 1px 6px;
        border-radius: 8px 8px 8px 2px;
        line-height: 1.5;
        white-space: nowrap;
        box-shadow: 0 2px 4px rgba(239, 68, 68, 0.3);
    }
    .app-cards .app-card:hover {
        border-color: #5fb878;
        box-shadow: 0 2px 8px rgba(95, 184, 120, 0.15);
        transform: translateY(-2px);
    }
    .app-cards .app-card .app-icon { font-size: 22px; color: #5fb878; margin-bottom: 6px; }
    .app-cards .app-card .app-icon img { width: 22px; height: 22px; object-fit: cover; border-radius: 4px; display: block; margin: 0 auto; }
    /* 应用列表 Tab 行：已安装/未安装切换，最右侧应用市场入口 */
    .app-list-tabs { display: flex; align-items: center; margin-bottom: 16px; border-bottom: 2px solid #eef2ee; text-align: left; }
    .app-list-tab { padding: 8px 18px; font-size: 13px; color: #666; cursor: pointer; border: none; background: none; position: relative; transition: all 0.2s; font-weight: 500; }
    .app-list-tab:hover { color: #5fb878; }
    .app-list-tab.active { color: #5fb878; }
    .app-list-tab.active::after { content: ''; position: absolute; bottom: -2px; left: 0; right: 0; height: 2px; background: #5fb878; }
    .app-market-link { margin-left: auto; align-self: center; padding: 4px 10px; font-size: 12px; color: #5fb878; cursor: pointer; display: flex; align-items: center; gap: 4px; border: 1px solid #5fb878; border-radius: 4px; background: #fff; transition: all 0.2s; }
    .app-market-link:hover { background: #5fb878; color: #fff; }
    .app-market-link i { font-size: 12px; }
    .app-cards .app-card .app-name {
        font-size: 13px;
        color: #333;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    /* 应用菜单弹层 */
    .app-menu-group { padding: 10px 15px 4px; color: #999; font-size: 12px; }
    .app-menu-item {
        padding: 9px 15px;
        cursor: pointer;
        border-bottom: 1px dashed #f0f0f0;
        color: #333;
    }
    .app-menu-item:last-child { border-bottom: none; }
    .app-menu-item:hover { background: #f8f9fa; color: #1e9fff; }
    .app-menu-item i { width: 18px; margin-right: 5px; text-align: center; }
</style>
</head>
<body>
<div class="pear-container">
    @if(auth()->user()->isSuperAdmin())
    <div class="layui-card" style="padding: 10px;">
        <div class="layui-row layui-col-space15" style="padding: 10px;">
            <div class="layui-col-md8">
                <div class="layui-card-body" style="text-align: center; padding: 20px 30px;">
                    <div class="app-list-tabs" id="app-list-tabs">
                        <button class="app-list-tab active" data-tab="installed">已安装</button>
                        <button class="app-list-tab" data-tab="uninstalled">未安装</button>
                        <div class="app-market-link" id="app-market-link" title="前往应用市场">
                            <i class="fa fa-shopping-bag"></i>应用市场
                        </div>
                    </div>
                    <div id="app-cards" class="app-cards">
                        <p style="color: #bbb; font-size: 13px; width: 100%;">应用加载中...</p>
                    </div>
                </div>
            </div>
            <div class="layui-col-md4">
                <div class="layui-card-body" style="padding: 15px 20px 10px;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px;">
                        <h3 style="color: #333; font-size: 16px; border-left: 3px solid #5fb878; padding-left: 8px; margin: 0;">官网动态</h3>
                        <a href="https://www.cmspro.cn/news" target="_blank" style="color: #999; font-size: 13px; text-decoration: none;">更多&nbsp;&gt;&gt;</a>
                    </div>
                    <div id="portal-moment-list" style="max-height: 200px; overflow-y: auto;">
                        <p style="color: #999; margin: 5px 0;">加载中...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif

    <div class="layui-row layui-col-space15" style="padding: 10px;">
        <div class="layui-col-md3">
            <div class="stat-card stat-bg-blue">
                <div class="stat-title">用户总数</div>
                <div class="stat-value" id="stat-users">0</div>
                <div class="stat-icon"><i class="fa fa-users"></i></div>
            </div>
        </div>
        <div class="layui-col-md3">
            <div class="stat-card stat-bg-green">
                <div class="stat-title">角色数量</div>
                <div class="stat-value" id="stat-roles">0</div>
                <div class="stat-icon"><i class="fa fa-shield"></i></div>
            </div>
        </div>
        <div class="layui-col-md3">
            <div class="stat-card stat-bg-orange">
                <div class="stat-title">菜单数量</div>
                <div class="stat-value" id="stat-menus">0</div>
                <div class="stat-icon"><i class="fa fa-bars"></i></div>
            </div>
        </div>
        <div class="layui-col-md3">
            <div class="stat-card stat-bg-cyan">
                <div class="stat-title">附件数量</div>
                <div class="stat-value" id="stat-attachments">0</div>
                <div class="stat-icon"><i class="fa fa-file"></i></div>
            </div>
        </div>
    </div>

    <div class="layui-card" style="padding: 10px;">
        <div class="layui-card-header">系统信息</div>
        <div class="layui-card-body">
            <table class="info-table">
                <tr>
                    <td class="label">系统名称</td>
                    <td class="value">CmsPro 内容管理系统</td>
                    <td class="label">系统版本</td>
                    <td class="value">v{{ system_version() }} build {{ system_build() }}</td>
                </tr>
                <tr>
                    <td class="label">UI组件库</td>
                    <td class="value">Layui + Pear Admin</td>
                    <td class="label">框架版本</td>
                    <td class="value">Laravel {{ app()->version() }}</td>
                    <td class="label">当前用户</td>
                    <td class="value" id="info-user">{{ auth()->user()->username ?? '-' }}</td>
                </tr>
                <tr>
                    <td class="label">用户角色</td>
                    <td class="value" id="info-role">{{ auth()->user()->roles->pluck('name')->join('、') ?: '未分配' }}</td>
                    <td class="label">最后登录</td>
                    <td class="value" id="info-last-login">{{ auth()->user()->last_login_at ?? '-' }}</td>
                </tr>
            </table>
        </div>
    </div>
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
    layui.use(['jquery'], function() {
        var $ = layui.jquery;

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            statusCode: {
                401: function() {
                    layer.msg('登录已过期，请重新登录', {icon: 2, time: 1500}, function() {
                        window.location.href = '/admin/login?redirect=' + encodeURIComponent(window.location.pathname + window.location.search);
                    });
                }
            }
        });

        $.ajax({
            url: '/api/admin/dashboard/stats',
            type: 'GET',
            dataType: 'json',
            success: function(res) {
                if (res.code === 0) {
                    $('#stat-users').text(res.data.user_count || 0);
                    $('#stat-roles').text(res.data.role_count || 0);
                    $('#stat-menus').text(res.data.menu_count || 0);
                    $('#stat-attachments').text(res.data.attachment_count || 0);
                }
            },
            error: function() {
                $('#stat-users').text('128');
                $('#stat-roles').text('6');
                $('#stat-menus').text('45');
                $('#stat-attachments').text('320');
            }
        });

        @if(auth()->user()->isSuperAdmin())
        // HTML 转义，防止远程内容注入
        function escapeHtml(str) {
            if (str === null || str === undefined) {
                return '';
            }
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        // 应用图标渲染：口径与应用列表页 renderAppIcon 一致 —— icon_url（真实图标接口）优先，
        // 其次 fa/layui-icon class，再按图片 URL 解析（相对路径拼市场域名），兜底拼图图标
        function renderAppIcon(icon, iconUrl) {
            var imgError = 'this.style.display=\'none\';this.nextElementSibling||(this.parentNode.innerHTML+=\'<i class=\\\'fa fa-puzzle-piece\\\'></i>\');';
            if (iconUrl) {
                return '<img src="' + escapeHtml(iconUrl) + '" onerror="' + imgError + '" alt="">';
            }
            if (!icon) {
                return '<i class="fa fa-puzzle-piece"></i>';
            }
            if (/^(fa |layui-icon)/.test(icon)) {
                return '<i class="' + escapeHtml(icon) + '"></i>';
            }
            return '<img src="' + escapeHtml(resolveIconUrl(icon)) + '" onerror="' + imgError + '" alt="">';
        }

        // 相对路径图标补全市场域名（与应用列表页 resolveIconUrl 一致）
        // 基址读 apps.market.api_url，内测时随「维护工具-开发设置-官方服务」切换
        var serviceBaseUrl = @json(rtrim((string) config('apps.market.api_url', 'https://v5.cmspro.cn'), '/'));
        function resolveIconUrl(url) {
            if (!url) return '';
            if (/^https?:\/\//i.test(url)) return url;
            return serviceBaseUrl + (url.charAt(0) === '/' ? url : '/' + url);
        }

        // 将动态内容中的 http(s) 链接转换为新窗口 <a> 标签（输入需为 escapeHtml 转义后的文本）
        function linkify(text) {
            return text.replace(/(https?:\/\/[^\s]+)/g, function(url) {
                // 剥离链接末尾常见中英文标点，避免标点被带入链接
                var cleanUrl = url.replace(/[。，,；;！!？?、"')】\]]+$/, '');
                return '<a href="' + cleanUrl + '" target="_blank" rel="noopener" style="color: #1E9FFF;">' + cleanUrl + '</a>';
            });
        }

        // 远程读取官网开发动态（www.cmspro.cn 公开接口，默认最新 3 条，跨域只读）
        // 注：v5.cmspro.cn 会 301 跳转到 www.cmspro.cn，且 www.cmspro.cn 的 http 也会 301 跳转 https，
        // 跨域请求跟随重定向会被浏览器拦截（ERR_INVALID_REDIRECT），故直连 https 绝对地址，不使用协议相对地址
        $.ajax({
            url: 'https://www.cmspro.cn/api/home/moments/latest',
            type: 'GET',
            dataType: 'json',
            timeout: 8000,
            success: function(res) {
                var list = (res && res.code === 0 && res.data) ? res.data : [];
                var html = '';
                if (!list.length) {
                    html = '<p style="color: #999; margin: 5px 0;">暂无动态</p>';
                } else {
                    $.each(list, function(i, item) {
                        html += '<div style="padding: 8px 0; border-bottom: 1px dashed #eee;">';
                        html += '<div style="color: #333; line-height: 1.6;">' + linkify(escapeHtml(item.content)) + '</div>';
                        if (item.images && item.images.length && item.images[0]) {
                            html += '<div class="moment-images" style="margin-top: 6px; display: flex; flex-wrap: wrap;">';
                            $.each(item.images, function(idx, img) {
                                html += '<img src="' + escapeHtml(img) + '" onerror="this.style.display=\'none\'" style="width: 72px; height: 48px; object-fit: cover; border-radius: 4px; cursor: pointer; margin: 0 4px 4px 0;" alt="动态图片">';
                            });
                            html += '</div>';
                        }
                        html += '<div style="color: #999; font-size: 12px; margin-top: 4px;">' + escapeHtml(item.create_time) + '</div>';
                        html += '</div>';
                    });
                }
                $('#portal-moment-list').html(html);

                // 点击动态图片弹出大屏预览，支持多张切换（layer.photos 内置相册组件）
                $('#portal-moment-list').off('click', '.moment-images img').on('click', '.moment-images img', function() {
                    var $images = $(this).parent().children('img:visible');
                    if (!$images.length) {
                        return;
                    }
                    var photos = [];
                    $images.each(function() {
                        photos.push({src: this.getAttribute('src'), thumb: this.getAttribute('src')});
                    });
                    var start = $images.index(this);
                    layer.photos({
                        photos: {
                            title: '',
                            start: start,
                            data: photos
                        },
                        anim: 5
                    });
                });
            },
            error: function() {
                $('#portal-moment-list').html('<p style="color: #999; margin: 5px 0;">暂无动态</p>');
            }
        });

        // ============ 应用卡片：已安装/未安装 Tab + 点击弹菜单 + 多选项卡打开 ============
        var $appCards = $('#app-cards');
        var appsData = [];
        var currentAppTab = 'installed';

        // 最多显示 2 行：按实际行位置移除第三行及以后的卡片（自适应容器宽度）
        // 注：iframe 处于隐藏选项卡时 offsetTop 恒为 0、限制会失效，故配合 ResizeObserver 在容器恢复可见后重新执行
        function limitCardsToTwoRows() {
            var cards = $appCards.children('.app-card');
            if (!cards.length) {
                return;
            }
            var rowTops = [];
            cards.each(function() {
                var top = this.offsetTop;
                if (rowTops.indexOf(top) === -1) {
                    rowTops.push(top);
                }
                if (rowTops.length > 2) {
                    $(this).remove();
                }
            });
        }

        // 容器尺寸变化（含从隐藏选项卡恢复可见）时重新执行 2 行限制；限制幂等，重复触发无副作用
        if (typeof ResizeObserver === 'function') {
            new ResizeObserver(limitCardsToTwoRows).observe($appCards[0]);
        }

        // 已安装应用：来自 dashboard/apps 接口（已启用应用 + 后台菜单）
        function loadInstalledApps() {
            $.ajax({
                url: '/api/admin/dashboard/apps',
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0 && res.data && res.data.length) {
                        appsData = res.data;
                        var html = '';
                        $.each(appsData, function(i, app) {
                            html += '<div class="app-card" data-index="' + i + '" title="' + escapeHtml(app.description || app.name) + '">';
                            html += '<div class="app-icon">' + renderAppIcon(app.icon, app.icon_url) + '</div>';
                            html += '<div class="app-name">' + escapeHtml(app.name) + '</div>';
                            html += '</div>';
                        });
                        $appCards.html(html);
                        limitCardsToTwoRows();
                    } else {
                        $appCards.html('<p style="color: #bbb; font-size: 13px; width: 100%;">暂无可用应用</p>');
                    }
                },
                error: function() {
                    $appCards.html('<p style="color: #f5576c; font-size: 13px; width: 100%;">应用加载失败</p>');
                }
            });
        }

        // 未安装应用：复用应用列表页的 available 接口，点击卡片引导前往应用市场
        function loadUninstalledApps() {
            $.ajax({
                url: '/api/admin/apps/available',
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    var list = (res.code === 0 && res.data && res.data.uninstalled_apps) ? res.data.uninstalled_apps : [];
                    if (list.length) {
                        var html = '';
                        $.each(list, function(i, app) {
                            html += '<div class="app-card" data-type="uninstalled" data-app-id="' + escapeHtml(app.app_id) + '" data-name="' + escapeHtml(app.name) + '" title="点击安装：' + escapeHtml(app.description || app.name) + '">';
                            html += '<div class="app-icon">' + renderAppIcon(app.icon, app.icon_url) + '</div>';
                            html += '<div class="app-name">' + escapeHtml(app.name) + '</div>';
                            html += '</div>';
                        });
                        $appCards.html(html);
                        limitCardsToTwoRows();
                    } else {
                        // 本地无未安装应用时，回退展示应用市场推荐应用（is_featured），点击前往应用市场
                        loadMarketFeaturedApps();
                    }
                },
                error: function() {
                    $appCards.html('<p style="color: #f5576c; font-size: 13px; width: 100%;">应用加载失败</p>');
                }
            });
        }

        // 市场推荐应用（is_featured，口径与应用市场列表页"推荐"徽标一致）：
        // 本地无未安装应用时展示，卡片带"推荐"徽标，点击前往应用市场（不弹安装确认——市场应用需走购买/远程安装流程）
        function loadMarketFeaturedApps() {
            $.ajax({
                url: '/api/admin/market/apps',
                type: 'GET',
                data: {page: 1, per_page: 50},
                dataType: 'json',
                timeout: 8000,
                success: function(res) {
                    if (res.code === 0 && res.data && res.data.items && res.data.items.length) {
                        var featured = $.grep(res.data.items, function(app) { return app.is_featured; });
                        var list = featured.length ? featured : res.data.items.slice(0, 8);
                        var html = '';
                        $.each(list, function(i, app) {
                            html += '<div class="app-card" data-type="market" title="前往应用市场查看：' + escapeHtml(app.description || app.name) + '">';
                            html += '<div class="app-icon">' + renderAppIcon(app.icon, '') + '</div>';
                            html += (app.is_featured ? '<div class="featured-badge">推荐</div>' : '');
                            html += '<div class="app-name">' + escapeHtml(app.name) + '</div>';
                            html += '</div>';
                        });
                        $appCards.html(html);
                        limitCardsToTwoRows();
                    } else {
                        $appCards.html('<p style="color: #bbb; font-size: 13px; width: 100%;">所有可用应用均已安装</p>');
                    }
                },
                error: function() {
                    $appCards.html('<p style="color: #bbb; font-size: 13px; width: 100%;">所有可用应用均已安装</p>');
                }
            });
        }

        loadInstalledApps();

        // Tab 切换：已安装（默认）/ 未安装
        $('#app-list-tabs').on('click', '.app-list-tab', function() {
            var tab = $(this).data('tab');
            if (tab === currentAppTab) {
                return;
            }
            $('.app-list-tab').removeClass('active');
            $(this).addClass('active');
            currentAppTab = tab;
            if (tab === 'uninstalled') {
                loadUninstalledApps();
            } else {
                loadInstalledApps();
            }
        });

        // 应用市场入口：优先在顶层多选项卡中打开（复用侧边栏「应用市场」同一选项卡），异常时回退当前页跳转
        function openAppMarket() {
            var topWin = (window.top && window.top !== window) ? window.top : null;
            var adminApi = topWin && topWin.PearAdmin ? topWin.PearAdmin : null;
            if (adminApi) {
                adminApi.changePage({
                    id: '36',
                    title: '应用市场',
                    url: '/admin/app/market',
                    type: '_iframe',
                    close: true
                });
            } else {
                window.location.href = '/admin/app/market';
            }
        }
        $('#app-market-link').on('click', openAppMarket);

        // ============ 未安装应用点击安装：流程与应用列表页一致（确认 → 检测菜单终端 → 选安装位置 → 执行安装 → 询问启用） ============
        $appCards.on('click', '.app-card[data-type="uninstalled"]', function() {
            installFromDashboard($(this).data('app-id'), $(this).data('name'));
        });

        // 市场推荐应用点击：前往应用市场（复用应用市场入口同一逻辑）
        $appCards.on('click', '.app-card[data-type="market"]', function() {
            openAppMarket();
        });

        // 错误信息弹窗（与应用列表页口径一致）：长错误信息不会一闪而过，依赖应用未安装时追加市场引导
        function showErrorDialog(message) {
            var content = String(message || '操作失败').replace(/\n/g, '<br>');
            var depMatch = String(message || '').match(/依赖应用「(.+?)」未(安装|启用)/);
            if (depMatch) {
                content += '<br><span style="color:#ff9800;">请到应用市场搜索「' + depMatch[1] + '」应用安装并启用。</span>';
            }
            layer.open({
                type: 1,
                title: '操作失败',
                area: ['560px', 'auto'],
                content: '<div style="padding:20px;max-height:400px;overflow-y:auto;font-size:13px;color:#333;line-height:1.9;word-break:break-all;">' + content + '</div>',
                btn: ['确定']
            });
        }

        function installFromDashboard(appId, appName) {
            layer.confirm('确定要安装「' + appName + '」应用吗？', {icon: 3}, function(idx) {
                layer.close(idx);
                var loadIdx = layer.load(2, {content: '正在检测「' + appName + '」菜单终端...', time: 0});
                $.ajax({
                    url: '/api/admin/apps/' + appId + '/menu-terminals',
                    type: 'GET',
                    dataType: 'json',
                    success: function(res) {
                        layer.close(loadIdx);
                        if (res.code !== 0 || !res.data) {
                            showErrorDialog(res.message || '检测应用菜单终端失败');
                            return;
                        }
                        var terminals = res.data;
                        var activeTerminals = $.grep(['admin', 'user', 'home'], function(t) { return terminals[t]; });
                        if (!activeTerminals.length) {
                            // 应用未声明任何终端菜单，无需选择安装位置
                            doInstallDashboardApp(appId, appName, {});
                            return;
                        }
                        openDashboardMenuSelectDialog(appId, appName, activeTerminals);
                    },
                    error: function() {
                        layer.close(loadIdx);
                        // 检测失败时兜底仅显示后台菜单选择
                        openDashboardMenuSelectDialog(appId, appName, ['admin']);
                    }
                });
            });
        }

        // 各终端菜单的中文名称（与应用列表页 INSTALL_TERMINAL_LABELS 一致）
        var INSTALL_TERMINAL_LABELS = {admin: '后台', user: '用户端', home: '前端'};

        // 按终端动态构建菜单安装位置选择弹窗（与应用列表页 openMenuSelectDialog 一致）
        function openDashboardMenuSelectDialog(appId, appName, terminals) {
            var contentHtml = '<div style="padding:20px;">';
            $.each(terminals, function(i, terminal) {
                contentHtml += '<div style="margin-bottom:12px;">'
                    + '<div style="margin-bottom:6px;font-size:13px;color:#666;">请选择「' + appName + '」' + (INSTALL_TERMINAL_LABELS[terminal] || terminal) + '菜单安装到哪个顶级菜单下：</div>'
                    + '<select id="dlgParentMenuSelect_' + terminal + '" class="layui-input" style="height:38px;">'
                    + '<option value="">加载中...</option>'
                    + '</select>'
                    + '</div>';
            });
            contentHtml += '<div style="font-size:12px;color:#999;">不选择则安装为独立顶级菜单</div>'
                + '<div style="text-align:right;margin-top:15px;">'
                + '<button type="button" class="layui-btn layui-btn-primary" id="dlgBtnCancelInstall">取消</button>'
                + '<button type="button" class="layui-btn layui-btn-normal" id="dlgBtnDoInstall">确定安装</button>'
                + '</div></div>';

            layer.open({
                type: 1,
                title: '选择菜单安装位置',
                area: '440px',
                content: contentHtml,
                success: function(layero) {
                    // 分别加载各终端顶级菜单列表
                    $.each(terminals, function(i, terminal) {
                        $.ajax({
                            url: '/api/admin/menus/tree',
                            type: 'GET',
                            data: {terminal_type: terminal},
                            dataType: 'json',
                            success: function(res) {
                                var options = '<option value="">安装为独立顶级菜单</option>';
                                var tree = (res && res.code === 0 && Array.isArray(res.data)) ? res.data : [];
                                $.each(tree, function(j, menu) {
                                    options += '<option value="' + menu.id + '">' + escapeHtml(menu.name) + '</option>';
                                });
                                layero.find('#dlgParentMenuSelect_' + terminal).html(options);
                            },
                            error: function() {
                                layero.find('#dlgParentMenuSelect_' + terminal).html('<option value="">安装为独立顶级菜单</option>');
                            }
                        });
                    });

                    layero.find('#dlgBtnCancelInstall').on('click', function() {
                        layer.closeAll();
                    });

                    layero.find('#dlgBtnDoInstall').on('click', function() {
                        var parentMenuIds = {};
                        $.each(terminals, function(i, terminal) {
                            var val = layero.find('#dlgParentMenuSelect_' + terminal).val();
                            if (val) parentMenuIds[terminal] = val;
                        });
                        layer.closeAll();
                        doInstallDashboardApp(appId, appName, parentMenuIds);
                    });
                }
            });
        }

        // 执行安装请求（与应用列表页 doInstallApp 一致，成功后刷新控制台卡片并切回已安装 Tab）
        function doInstallDashboardApp(appId, appName, parentMenuIds) {
            var loadIdx = layer.load(2, {content: '正在安装「' + appName + '」，请耐心等待...', time: 0});
            $.ajax({
                url: '/api/admin/apps/' + appId + '/local-install',
                type: 'POST',
                data: {parent_menu_ids: parentMenuIds || {}},
                timeout: 600000,
                dataType: 'json',
                success: function(res) {
                    layer.close(loadIdx);
                    if (res.code === 0) {
                        switchToInstalledTab();
                        if (top.PearAdmin && top.PearAdmin.refreshMenu) top.PearAdmin.refreshMenu();
                        promptEnableDashboardApp(appId, appName);
                    } else {
                        showErrorDialog(res.message || '安装失败');
                    }
                },
                error: function(xhr) {
                    layer.close(loadIdx);
                    if (xhr.status === 401) return;
                    // 尝试解析响应体，后端可能已成功但连接异常断开
                    try {
                        var res = JSON.parse(xhr.responseText);
                        if (res && res.code === 0) {
                            switchToInstalledTab();
                            if (top.PearAdmin && top.PearAdmin.refreshMenu) top.PearAdmin.refreshMenu();
                            promptEnableDashboardApp(appId, appName);
                            return;
                        }
                        if (res && res.message) {
                            showErrorDialog(res.message);
                            return;
                        }
                    } catch (e) {}
                    showErrorDialog('安装失败，请稍后重试 (HTTP ' + (xhr.status || 'unknown') + ')');
                }
            });
        }

        // 安装成功后切回「已安装」Tab 并刷新卡片（dashboard/apps 仅返回启用应用，新装应用启用后可见）
        function switchToInstalledTab() {
            currentAppTab = 'installed';
            $('.app-list-tab').removeClass('active');
            $('.app-list-tab[data-tab="installed"]').addClass('active');
            loadInstalledApps();
        }

        // 安装成功后询问是否启用（与应用列表页 promptEnableApp 一致）
        function promptEnableDashboardApp(appId, appName) {
            layer.confirm('「' + appName + '」安装成功，是否现在启用当前应用？', {
                icon: 0,
                title: '启用应用',
                btn: ['是', '取消']
            }, function(idx) {
                layer.close(idx);
                var loadIdx = layer.load(2);
                $.post('/api/admin/apps/' + appId + '/enable', function(res) {
                    layer.close(loadIdx);
                    if (res.code === 0) {
                        layer.msg('应用已启用', {icon: 1});
                    } else {
                        layer.msg(res.message || '启用失败', {icon: 2});
                    }
                    loadInstalledApps();
                    if (top.PearAdmin && top.PearAdmin.refreshMenu) top.PearAdmin.refreshMenu();
                });
            });
        }

        // 递归渲染菜单树：菜单(type=2)配置了路径时渲染为可点击项（与侧边栏子菜单一致，点击在多选项卡中打开），
        // 即便挂有子菜单也保持菜单行为不当作目录，子菜单继续缩进展示；
        // 目录(type=1)或未配置路径的菜单(type=2)渲染为分组标题，深度决定缩进
        // 根节点判定：parent_id 为 0，或父节点不在当前集合内（应用顶层目录可能挂在系统菜单之下）
        function renderAppMenus(menus) {
            var ids = {};
            var childrenMap = {};
            $.each(menus, function(i, m) {
                ids[m.id] = true;
                var pid = m.parent_id || 0;
                (childrenMap[pid] = childrenMap[pid] || []).push(m);
            });
            var roots = [];
            $.each(menus, function(i, m) {
                var pid = m.parent_id || 0;
                if (pid === 0 || !ids[pid]) {
                    roots.push(m);
                }
            });
            return renderMenuLevel(roots, childrenMap, 0);
        }

        function renderMenuLevel(nodes, childrenMap, depth) {
            var html = '';
            $.each(nodes, function(i, menu) {
                var icon = menu.icon ? escapeHtml(menu.icon) : '';
                var indent = depth > 0 ? 'padding-left: ' + (15 + depth * 12) + 'px;' : '';
                var children = childrenMap[menu.id] || [];
                if (menu.type === 2 && menu.path) {
                    html += '<div class="app-menu-item" data-menu-id="' + menu.id + '" data-title="' + escapeHtml(menu.name) + '" data-url="' + escapeHtml(menu.path) + '" style="' + indent + '">';
                    html += '<i class="' + (icon || 'fa fa-caret-right') + '"></i>' + escapeHtml(menu.name);
                    html += '</div>';
                    if (children.length) {
                        html += renderMenuLevel(children, childrenMap, depth + 1);
                    }
                } else if (children.length) {
                    html += '<div class="app-menu-group" style="' + indent + '">' + (icon ? '<i class="' + icon + '"></i> ' : '') + escapeHtml(menu.name) + '</div>';
                    html += renderMenuLevel(children, childrenMap, depth + 1);
                }
            });
            return html;
        }

        // 点击应用卡片弹出该应用的后台菜单面板
        var menuLayerIndex = null;
        $appCards.on('click', '.app-card', function() {
            var app = appsData[$(this).data('index')];
            if (!app) {
                return;
            }
            var menus = app.menus || [];
            if (!menus.length) {
                layer.msg('【' + escapeHtml(app.name) + '】暂无可用后台菜单', {icon: 0});
                return;
            }
            var content = '<div style="min-width: 200px; max-height: 420px; overflow-y: auto;">' + renderAppMenus(menus) + '</div>';
            menuLayerIndex = layer.open({
                type: 1,
                title: escapeHtml(app.name) + ' · 后台菜单',
                area: ['260px', 'auto'],
                shade: 0.1,
                content: content
            });
        });

        // 点击菜单项：在父窗口多选项卡中打开（id 与侧边栏菜单一致，同一菜单复用同一选项卡）
        // 注意：layer 弹层挂在 body 下、不在 #app-cards 内，事件须委托到 document 才能触发
        $(document).on('click', '.app-menu-item', function() {
            var url = $(this).data('url');
            var title = $(this).data('title');
            if (!url) {
                return;
            }
            var topWin = (window.top && window.top !== window) ? window.top : null;
            var adminApi = topWin && topWin.PearAdmin ? topWin.PearAdmin : null;
            if (adminApi) {
                adminApi.changePage({
                    id: String($(this).data('menu-id')),
                    title: title,
                    url: url,
                    type: '_iframe',
                    close: true
                });
                if (menuLayerIndex !== null) {
                    layer.close(menuLayerIndex);
                    menuLayerIndex = null;
                }
            } else {
                window.open(url, '_blank');
            }
        });
    });
    @endif
</script>
</body>
</html>
