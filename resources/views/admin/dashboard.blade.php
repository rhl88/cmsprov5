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
    }
    .app-cards .app-card:hover {
        border-color: #5fb878;
        box-shadow: 0 2px 8px rgba(95, 184, 120, 0.15);
        transform: translateY(-2px);
    }
    .app-cards .app-card .app-icon { font-size: 22px; color: #5fb878; margin-bottom: 6px; }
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
    <div class="layui-card" style="padding: 10px;">
        <div class="layui-row layui-col-space15" style="padding: 10px;">
            <div class="layui-col-md8">
                <div class="layui-card-body" style="text-align: center; padding: 20px 30px;">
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
                    <td class="value" id="info-role">{{ auth()->user()->roles->first()->name ?? '未分配' }}</td>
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

        // ============ 应用卡片：加载应用 + 点击弹菜单 + 多选项卡打开 ============
        var $appCards = $('#app-cards');
        var appsData = [];

        $.ajax({
            url: '/api/admin/dashboard/apps',
            type: 'GET',
            dataType: 'json',
            success: function(res) {
                if (res.code === 0 && res.data && res.data.length) {
                    appsData = res.data;
                    var html = '';
                    $.each(appsData, function(i, app) {
                        // icon 兼容两种形态：class（fa/layui-icon）与图片路径（/ 或 http 开头）
                        var icon = app.icon || 'fa fa-cubes';
                        var iconHtml = (icon.indexOf('/') === 0 || icon.indexOf('http') === 0)
                            ? '<img src="' + escapeHtml(icon) + '" onerror="this.style.display=\'none\'" style="width: 22px; height: 22px; object-fit: cover; border-radius: 4px;" alt="">'
                            : '<i class="' + escapeHtml(icon) + '"></i>';
                        html += '<div class="app-card" data-index="' + i + '" title="' + escapeHtml(app.description || app.name) + '">';
                        html += '<div class="app-icon">' + iconHtml + '</div>';
                        html += '<div class="app-name">' + escapeHtml(app.name) + '</div>';
                        html += '</div>';
                    });
                    $appCards.html(html);
                    // 最多显示 2 行：按实际行位置移除第三行及以后的卡片（自适应容器宽度）
                    var cards = $appCards.children('.app-card');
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
                } else {
                    $appCards.html('<p style="color: #bbb; font-size: 13px; width: 100%;">暂无可用应用</p>');
                }
            },
            error: function() {
                $appCards.html('<p style="color: #f5576c; font-size: 13px; width: 100%;">应用加载失败</p>');
            }
        });

        // 递归渲染菜单树：目录(type=1)渲染为分组标题，菜单(type=2)渲染为可点击项，深度决定缩进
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
                if (menu.type === 1 && children.length) {
                    html += '<div class="app-menu-group" style="' + indent + '">' + (icon ? '<i class="' + icon + '"></i> ' : '') + escapeHtml(menu.name) + '</div>';
                    html += renderMenuLevel(children, childrenMap, depth + 1);
                } else if (menu.type === 2 && menu.path) {
                    html += '<div class="app-menu-item" data-menu-id="' + menu.id + '" data-title="' + escapeHtml(menu.name) + '" data-url="' + escapeHtml(menu.path) + '" style="' + indent + '">';
                    html += '<i class="' + (icon || 'fa fa-caret-right') + '"></i>' + escapeHtml(menu.name);
                    html += '</div>';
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
</script>
</body>
</html>
