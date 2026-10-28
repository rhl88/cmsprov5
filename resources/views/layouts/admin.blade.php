<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title>CMSPRO v{{ system_version() }}</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.dark.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    @stack('page_styles')
    <style>
        .pear-admin .layui-footer {
            text-align: center;
            display: block;
        }
        .layui-footer a:not(.layui-btn) {
            color: #16b777;
            padding: 0px 2px 0px 2px;
        }
        .layui-tab .layui-tab-title {
            border-bottom-style: inset;
        }

        #sideMenu .pear-nav-tree .layui-nav-child {
            display: none;
        }
        #sideMenu .pear-nav-tree .layui-nav-itemed > .layui-nav-child,
        #sideMenu .pear-nav-tree dd.layui-nav-itemed > .layui-nav-child {
            display: block !important;
            height: auto !important;
            overflow: visible !important;
        }
        .layui-body {
            overflow-y: auto;
        }
        .layui-body .pear-container {
            padding: 20px;
        }
        /* 系统升级提示 — 右下角浮动按钮 */
        .upgrade-float-btn {
            position: fixed;
            right: 24px;
            bottom: 24px;
            z-index: 9999;
            display: none;
            align-items: center;
            padding: 10px 18px;
            padding-right: 34px;
            background: linear-gradient(135deg, #ff6b6b, #ee5a24);
            color: #fff;
            font-size: 13px;
            border-radius: 24px;
            cursor: pointer;
            text-decoration: none;
            box-shadow: 0 4px 12px rgba(238, 90, 36, 0.35);
            animation: upgradePulse 2s ease-in-out infinite;
            transition: transform 0.2s, opacity 0.2s;
        }
        .upgrade-float-btn:hover {
            transform: scale(1.05);
            opacity: 0.9;
        }
        .upgrade-float-btn .layui-icon {
            font-size: 16px;
            margin-right: 5px;
        }
        .upgrade-float-close {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            width: 18px;
            height: 18px;
            line-height: 18px;
            text-align: center;
            font-size: 12px;
            border-radius: 50%;
            background: rgba(255,255,255,0.3);
            color: #fff;
            cursor: pointer;
            transition: background 0.2s;
        }
        .upgrade-float-close:hover {
            background: rgba(255,255,255,0.6);
        }
        @keyframes upgradePulse {
            0%, 100% { box-shadow: 0 4px 12px rgba(238, 90, 36, 0.35); }
            50% { box-shadow: 0 4px 20px rgba(238, 90, 36, 0.6); }
        }
    </style>
</head>
<body class="layui-layout-body pear-admin">
    <style>
    .notify-badge {
        position: absolute; top: 8px; margin-left: -6px; min-width: 16px; height: 16px;
        line-height: 16px; padding: 0 4px; border-radius: 8px; background: #ff5722;
        color: #fff; font-size: 10px; text-align: center; font-style: normal;
    }
    .notify-panel {
        display: none; position: fixed; top: 60px; right: 180px; width: 360px;
        max-height: 480px; background: #fff; border-radius: 4px; z-index: 99999;
        box-shadow: 0 3px 12px rgba(0,0,0,.15); overflow: hidden;
    }
    .notify-panel .notify-tabs { display: flex; border-bottom: 1px solid #eee; }
    .notify-panel .notify-tab {
        flex: 1; text-align: center; padding: 10px 0; cursor: pointer; font-size: 13px; color: #666;
        border-bottom: 2px solid transparent;
    }
    .notify-panel .notify-tab.active { color: #16b777; border-bottom-color: #16b777; font-weight: 600; }
    .notify-panel .notify-body { max-height: 360px; overflow-y: auto; }
    .notify-panel .notify-entry {
        display: flex; align-items: center; padding: 10px 14px; cursor: pointer;
        border-bottom: 1px solid #f5f5f5; font-size: 13px; color: #333;
    }
    .notify-panel .notify-entry:hover { background: #f8f8f8; }
    .notify-panel .notify-entry .n-title { flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .notify-panel .notify-entry.unread .n-title { font-weight: 600; }
    .notify-panel .notify-entry .n-dot {
        width: 8px; height: 8px; border-radius: 50%; margin-right: 8px; flex-shrink: 0; display: inline-block;
    }
    .notify-panel .notify-entry .n-count {
        background: #ff5722; color: #fff; border-radius: 8px; padding: 0 7px;
        font-size: 11px; line-height: 18px; margin-left: 8px;
    }
    .notify-panel .notify-footer {
        display: flex; border-top: 1px solid #eee; text-align: center; font-size: 13px;
    }
    .notify-panel .notify-footer a { flex: 1; padding: 9px 0; color: #666; cursor: pointer; }
    .notify-panel .notify-footer a:hover { color: #16b777; }
    .notify-empty { padding: 30px 0; text-align: center; color: #999; font-size: 13px; }
    </style>
    <div class="notify-panel" id="notifyPanel">
        <div class="notify-tabs">
            <div class="notify-tab active" data-ntab="todo">待办</div>
            <div class="notify-tab" data-ntab="notice">通知</div>
        </div>
        <div class="notify-body" id="notifyBody"></div>
        <div class="notify-footer">
            <a id="notifyReadAll">全部已读</a>
            <a id="notifyViewAll">查看全部</a>
        </div>
    </div>
    <div class="layui-layout layui-layout-admin">
        <div class="layui-header">
            <div class="layui-logo">
                <img class="logo">
                <span class="title"></span>
            </div>
            <ul class="layui-nav layui-layout-left">
                <li class="collapse layui-nav-item"><a href="#" class="layui-icon layui-icon-shrink-right"></a></li>
                <li class="refresh layui-nav-item"><a href="#" class="layui-icon layui-icon-refresh-1" loading=600></a></li>
            </ul>
            <div id="control" class="layui-layout-control"></div>
            <ul class="layui-nav layui-layout-right">
                <li class="layui-nav-item layui-hide-xs"><a href="javascript:;" class="menuSearch layui-icon layui-icon-search" title="搜索菜单"></a></li>
                <li class="layui-nav-item layui-hide-xs"><a href="{{ url('/') }}" class="layui-icon layui-icon-website" target="_blank"></a></li>
                <li class="layui-nav-item notify-item layui-hide-xs">
                    <a href="javascript:;" id="notifyBell" title="通知">
                        <i class="layui-icon layui-icon-notice"></i>
                        <span class="notify-badge" id="notifyBadge" style="display:none;">0</span>
                    </a>
                </li>
                @auth
                <li class="layui-nav-item user">
                    <a class="layui-icon layui-icon-username" href="javascript:;"> {{ auth()->user()->name }}</a>
                    <dl class="layui-nav-child" style="width: 160px;">
                        <dd style="height: 90px; padding: 5px;">
                            <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);">
                                <a user-menu-type="_iframe" user-menu-url="{{ url('/admin/account') }}" user-menu-id="10006" user-menu-title="我的账号">
                                    <img src="{{ auth()->user()->avatar ?? asset('Admin/images/avatar.png') }}" style="max-height: 80px; border-radius: 50%;">
                                </a>
                            </div>
                        </dd>
                        <dd><hr></dd>
                        <dd><a user-menu-type="_iframe" user-menu-url="{{ url('/admin/account') }}" user-menu-id="10006" user-menu-title="账号管理">账号管理</a></dd>
                        <dd><a href="javascript:void(0);" class="SetPassword">修改密码</a></dd>
                        <dd><a href="javascript:void(0);" class="ClearFrontendCache">清理前端缓存</a></dd>
                        <dd><a href="javascript:void(0);" class="ClearBackendCache">清理后端缓存</a></dd>
                        <dd><a href="javascript:void(0);" class="logout">注销登录</a></dd>
                    </dl>
                </li>
                @endauth
                <li class="layui-nav-item layui-hide-xs"><a href="#" class="fullScreen layui-icon layui-icon-screen-full"></a></li>
                <li class="layui-nav-item setting"><a href="#" class="layui-icon layui-icon-more-vertical"></a></li>
            </ul>
        </div>
        <div class="layui-side layui-bg-black">
            <div class="layui-logo">
                <img class="logo">
                <span class="title"></span>
            </div>
            <div class="layui-side-scroll">
                <div id="sideMenu"></div>
            </div>
        </div>
        <div class="layui-body">
            <div id="content">@yield('content')</div>
        </div>
        <div class="layui-footer">
            <a href="http://www.cmspro.cn" target="_blank">CMSPRO</a> v{{ system_version() }} &copy; 2015-{{ date('Y') }} Copyright by <a href="http://www.renhuali.cn" target="_blank">Holley</a>
        </div>
        <div class="pear-cover"></div>
        <div class="loader-wrapper">
            <div class="loader"></div>
        </div>
    </div>
    <div class="pear-collapsed-pe collapse">
        <a href="#" class="layui-icon layui-icon-shrink-right"></a>
    </div>
    <a href="javascript:void(0);" class="upgrade-float-btn" id="upgradeFloatBtn" title="前往版本管理">
        <i class="layui-icon layui-icon-upgrade"></i>
        <span id="upgradeFloatText">新版本可用</span>
        <span class="upgrade-float-close" id="upgradeFloatClose">&times;</span>
    </a>
    <script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
    <script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
    <script>
    // 当前用户权限列表（超管为 ['*']），供子页面按钮权限控制
    window.CMSPRO_PERMISSIONS = @json(auth('admin')->user() ? (auth('admin')->user()->isSuperAdmin() ? ['*'] : auth('admin')->user()->getAllPermissions()) : []);
    window.hasPermission = function(code) {
        if (!code) return true;
        if (window.CMSPRO_PERMISSIONS.indexOf('*') !== -1) return true;
        return window.CMSPRO_PERMISSIONS.indexOf(code) !== -1;
    };
    </script>
    <script>
    // 后台界面主题设置（菜单风格/顶栏风格/主题颜色/更多设置）——按管理员个人保存，不做浏览器记录
    // 实现：拦截 Pear Admin 对主题 key 的 localStorage 读写（内存存取 + 变更同步服务端），
    // 并清理历史浏览器记录。主题值内联注入，避免刷新闪变；页面异步拉取兜底（无内联值时）。
    // 读取优先级：当前管理员个人设置 > 系统级默认（config_items）> Pear 内置默认（config.json）。
    (function() {
        var THEME_KEYS = ['theme-color', 'theme-color-color', 'theme-color-second', 'theme-menu', 'theme-header', 'theme-banner', 'control', 'footer', 'muilt-tab', 'auto-head', 'dark'];
        // localStorage 键 -> config_items code 映射（用于服务端同步）
        var KEY_CODE_MAP = {
            'theme-menu': 'theme_menu',
            'theme-header': 'theme_header',
            'theme-color': 'theme_color',
            'theme-banner': 'theme_banner',
            'footer': 'theme_footer',
            'control': 'theme_control',
            'muilt-tab': 'theme_multi_tab',
            'dark': 'theme_dark'
        };
        // 内联主题值（config_items theme 分组；子页面不注入，直接复用已初始化的内存值）
        var serverValues = @json(isset($themeSettings) ? $themeSettings : null);
        var memory = {};
        var booted = window.__cmsproThemeBooted === true;
        // 原生 Storage 方法引用（模块级）：purgeLegacy 清理真实 localStorage 时必须用原生方法，
        // 若误用拦截后的 removeItem 会把刚初始化的 memory 清空，导致主题回退默认值并覆盖服务端保存
        var rawGet = Storage.prototype.getItem;
        var rawSet = Storage.prototype.setItem;
        var rawRemove = Storage.prototype.removeItem;

        // 仅写入有效值：空值不写入 memory（保持未设置状态），
        // Pear 拿到 null 会回退 config.json 默认值；若写入 undefined 则不会回退，导致主题丢失
        function setMemory(key, value) {
            if (value === undefined || value === null || value === '') return;
            memory[key] = String(value);
        }

        // 初始化内存值：以内联服务端值为准（无则用空，Pear 会回填默认值）
        function initMemory() {
            if (!serverValues) return;
            setMemory('theme-menu', serverValues['theme_menu']);
            setMemory('theme-header', serverValues['theme_header']);
            setMemory('theme-color', serverValues['theme_color']);
            setMemory('theme-banner', serverValues['theme_banner'] === '1' ? 'true' : (serverValues['theme_banner'] === '0' ? 'false' : serverValues['theme_banner']));
            setMemory('footer', serverValues['theme_footer'] === '1' ? 'true' : (serverValues['theme_footer'] === '0' ? 'false' : serverValues['theme_footer']));
            setMemory('control', serverValues['theme_control'] === '1' ? 'true' : (serverValues['theme_control'] === '0' ? 'false' : serverValues['theme_control']));
            setMemory('muilt-tab', serverValues['theme_multi_tab'] === '1' ? 'true' : (serverValues['theme_multi_tab'] === '0' ? 'false' : serverValues['theme_multi_tab']));
            setMemory('dark', serverValues['theme_dark'] === '1' ? 'true' : (serverValues['theme_dark'] === '0' ? 'false' : serverValues['theme_dark']));
        }

        // 初始化同步基线：与内存一致的回写不触发服务端请求
        function initBaseline() {
            Object.keys(KEY_CODE_MAP).forEach(function(k) {
                if (memory[k] !== undefined) {
                    baseline[KEY_CODE_MAP[k]] = memory[k] === 'true' ? '1' : (memory[k] === 'false' ? '0' : memory[k]);
                }
            });
        }

        // 在途同步请求数：刷新页面前等待其完成，避免保存结果丢失
        var pendingPosts = 0;
        var anyPostFailed = false;
        // 同步就绪门闩：基线未建立前（内存值尚未确定），回写只改内存不同步服务端，防止初始化默认值覆盖已保存配置
        var syncReady = false;

        function postSettings(codes) {
            pendingPosts++;
            try {
                var xhr = new XMLHttpRequest();
                xhr.open('POST', '/api/admin/theme-settings', true);
                xhr.setRequestHeader('Content-Type', 'application/json');
                xhr.setRequestHeader('X-CSRF-TOKEN', '{{ csrf_token() }}');
                xhr.onreadystatechange = function() {
                    if (xhr.readyState !== 4) return;
                    pendingPosts--;
                    if (xhr.status < 200 || xhr.status >= 300) anyPostFailed = true;
                };
                xhr.send(JSON.stringify({ settings: codes }));
            } catch (e) {
                pendingPosts--;
                anyPostFailed = true;
            }
        }

        // 已同步基线：内存值与基线一致则不再发请求（初始化回写、重复点击不产生冗余同步）
        var baseline = {};

        function syncToServer(key, value) {
            if (!syncReady) return;
            var code = KEY_CODE_MAP[key];
            if (!code) return;
            var mapped = value === 'true' ? '1' : (value === 'false' ? '0' : value);
            if (baseline[code] === mapped) return;
            baseline[code] = mapped;
            var payload = {};
            payload[code] = mapped;
            postSettings(payload);
        }

        // 供 Pear Admin 保存按钮调用：等待在途同步请求完成，并将实际保存结果回传（true=全部成功）
        window.__cmsproThemeFlush = function (done) {
            anyPostFailed = false;
            var finish = function() {
                if (done) done(!anyPostFailed);
            };
            if (pendingPosts <= 0) {
                finish();
                return;
            }
            var timer = setInterval(function() {
                if (pendingPosts <= 0) {
                    clearInterval(timer);
                    finish();
                }
            }, 50);
            // 兜底：最多等待 3 秒，超时按实际失败情况返回
            setTimeout(function() {
                clearInterval(timer);
                finish();
            }, 3000);
        };

        // 一次性拦截 localStorage 的主题 key 读写
        function interceptStorage() {
            Storage.prototype.getItem = function(k) {
                if (THEME_KEYS.indexOf(k) !== -1) {
                    return Object.prototype.hasOwnProperty.call(memory, k) ? memory[k] : null;
                }
                return rawGet.call(this, k);
            };
            Storage.prototype.setItem = function(k, v) {
                if (THEME_KEYS.indexOf(k) !== -1) {
                    memory[k] = v == null ? null : String(v);
                    syncToServer(k, memory[k]);
                    // 清理可能残留的历史浏览器记录
                    try { rawRemove.call(this, k); } catch (e) {}
                    return;
                }
                rawSet.call(this, k, v);
            };
            Storage.prototype.removeItem = function(k) {
                if (THEME_KEYS.indexOf(k) !== -1) {
                    delete memory[k];
                    return;
                }
                rawRemove.call(this, k);
            };
        }

        // 一次性清理历史浏览器记录（这些 key 曾保存在 localStorage 中）
        // 注意：必须用原生 removeItem 操作真实 localStorage；此时拦截已生效，
        // 直接调 localStorage.removeItem 会走拦截分支误删 memory 中的服务端保存值
        function purgeLegacy() {
            try {
                THEME_KEYS.forEach(function(k) { rawRemove.call(localStorage, k); });
            } catch (e) {}
        }

        if (!window.__cmsproThemeIntercepted) {
            window.__cmsproThemeIntercepted = true;
            if (!booted) {
                initMemory();
                initBaseline();
                interceptStorage();
                purgeLegacy();
                syncReady = true;
                window.__cmsproThemeBooted = true;
            } else {
                // 子页面（iframe）场景：内存值由父页面初始化，仅清理历史记录
                purgeLegacy();
            }
        }

        // 无内联值时（子页面），从服务端拉取兜底
        if (!serverValues && !window.__cmsproThemeLoaded) {
            window.__cmsproThemeLoaded = true;
            try {
                var xhr = new XMLHttpRequest();
                xhr.open('GET', '/api/admin/theme-settings?time=' + Date.now(), true);
                xhr.onreadystatechange = function() {
                    if (xhr.readyState !== 4) return;
                    if (xhr.status < 200 || xhr.status >= 300) { syncReady = true; return; }
                    try {
                        var res = JSON.parse(xhr.responseText);
                        if (res && res.code === 0 && res.data) {
                            setMemory('theme-menu', res.data['theme_menu']);
                            setMemory('theme-header', res.data['theme_header']);
                            setMemory('theme-color', res.data['theme_color']);
                            setMemory('theme-banner', res.data['theme_banner'] === '1' ? 'true' : (res.data['theme_banner'] === '0' ? 'false' : res.data['theme_banner']));
                            setMemory('footer', res.data['theme_footer'] === '1' ? 'true' : (res.data['theme_footer'] === '0' ? 'false' : res.data['theme_footer']));
                            setMemory('control', res.data['theme_control'] === '1' ? 'true' : (res.data['theme_control'] === '0' ? 'false' : res.data['theme_control']));
                            setMemory('muilt-tab', res.data['theme_multi_tab'] === '1' ? 'true' : (res.data['theme_multi_tab'] === '0' ? 'false' : res.data['theme_multi_tab']));
                            setMemory('dark', res.data['theme_dark'] === '1' ? 'true' : (res.data['theme_dark'] === '0' ? 'false' : res.data['theme_dark']));
                            initBaseline();
                        }
                        syncReady = true;
                    } catch (e) { syncReady = true; }
                };
                xhr.send();
            } catch (e) {}
        }
    })();
    </script>
    <script>
    layui.use(['element', 'toast', 'admin', 'form', 'jquery', 'button', 'popup', 'menuSearch'], function() {
        var toast = layui.toast;
        var $ = layui.jquery;
        var form = layui.form;
        var button = layui.button;
        var admin = layui.admin;
        var popup = layui.popup;
        var element = layui.element;

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        });

        $(document).on('click', '.refresh', function(e) {
            e.stopImmediatePropagation();
            if (window.PearAdmin) {
                PearAdmin.refresh();
            } else {
                window.location.reload();
            }
        });

        $(document).on('click', '#sideMenu .site-demo-active', function(e) {
            e.stopImmediatePropagation();
            setTimeout(function() {
                if (window.PearAdmin) {
                    PearAdmin.refresh();
                }
            }, 100);
        });

        $(document).on('click', '[user-menu-id]', function(e) {
            var menuType = $(this).attr('user-menu-type') || $(this).attr('menu-type');
            if (menuType === '0' || menuType === 0) {
                return;
            }
            e.stopImmediatePropagation();
            var menuId = $(this).attr('user-menu-id');
            var type = $(this).attr('user-menu-type');
            var url = $(this).attr('user-menu-url');
            var title = $(this).attr('user-menu-title');
            if (type === '_layer' && url) {
                layer.open({ type: 2, title: title, content: url, area: ['80%', '80%'], maxmin: true });
            } else if (url && window.PearAdmin) {
                PearAdmin.changePage({ id: menuId, title: title, url: url, type: type || '_iframe', close: true });
            } else if (url) {
                window.location.href = url;
            }
        });

        // 加时间戳防止浏览器缓存旧配置（配合后端 no-store 头双保险）
        // 注意：内核 apply() 不再自动注册 menuSearch（历史上与下方定制版叠加出两个面板），
        // 菜单搜索统一由下方 layui.menuSearch.render 注册，全局唯一入口
        admin.setConfigurationPath("{{ url('/api/admin/config.json') }}?time=" + Date.now());
        admin.render();

        // 菜单搜索：预取当前用户可见的后台菜单树（与侧边栏菜单同源、同权限过滤），供 menuSearch 组件过滤
        var menuSearchData = [];
        $.ajax({
            url: '{{ url('/api/admin/menus.json') }}',
            type: 'GET',
            dataType: 'json',
            success: function(res) {
                if (Array.isArray(res)) {
                    menuSearchData = res;
                }
            }
        });

        // 搜索结果为目录时定位侧边栏：切换到目录所属系统菜单（多系统模式），逐层展开父级并高亮该目录
        // 手法与 highlightCurrentMenu 一致（PearAdmin 未暴露 sideMenu，selectItem 在手风琴模式下不完全可控）
        function locateSideMenu(menuId) {
            var $a = $('#sideMenu a[menu-id="' + menuId + '"]');
            if (!$a.length) {
                return;
            }
            var $parentUl = $a.closest('ul[pear-id]');
            if ($parentUl.length) {
                $('#sideMenu .pear-nav-tree').css({display: 'none'});
                $parentUl.css({display: 'block'});
                var pearId = $parentUl.attr('pear-id');
                $('#control .pear-nav-control').find('.layui-this').removeClass('layui-this');
                $('#control .pear-nav-control').find('[pear-id="' + pearId + '"]').addClass('layui-this');
            }
            $('#sideMenu .pear-nav-tree').find('.layui-this').removeClass('layui-this');
            $a.parents('.layui-nav-child').each(function() {
                $(this).css({display: 'block', height: 'auto', overflow: ''});
                $(this).parent('li, dd').addClass('layui-nav-itemed');
            });
            $a.parent().addClass('layui-this');
        }

        // 顶栏搜索图标点击弹出菜单搜索面板（菜单数据未加载完成时显示"暂无信息"，重开面板即恢复）
        layui.menuSearch.render({
            elem: '.menuSearch',
            dataProvider: function() {
                return menuSearchData;
            },
            select: function(item) {
                // 目录节点（type=0，无路径）：定位侧边栏目录并展开；其余按菜单打开方式打开页面
                if (String(item.type) === '0' || !item.url || item.url === 'undefined') {
                    locateSideMenu(item.id);
                    return;
                }
                // 打开方式口径与侧边栏菜单一致：_iframe 嵌套网页（默认）/ _component 路由模式走多选项卡，
                // _blank 新建窗口，_layer 弹窗网页（80%×80% 可最大化），见 CmsPro-v5-应用开发文档「菜单打开方式」
                if (item.openType === '_blank') {
                    window.open(item.url, '_blank');
                } else if (item.openType === '_layer') {
                    layer.open({ type: 2, title: item.title, content: item.url, area: ['80%', '80%'], maxmin: true });
                } else {
                    PearAdmin.changePage({ id: item.id, title: item.title, url: item.url, type: item.openType || '_iframe', close: true });
                }
            }
        });

        function highlightCurrentMenu() {
            var currentPath = window.location.pathname;
            if (currentPath === '/admin' || currentPath === '/admin/') {
                currentPath = '/admin/dashboard';
            }
            var $menuLinks = $('#sideMenu .site-demo-active');
            $menuLinks.each(function() {
                var menuUrl = $(this).attr('menu-url');
                if (menuUrl === currentPath) {
                    $(this).closest('li, dd').addClass('layui-this');
                    $(this).parents('.layui-nav-child').each(function() {
                        $(this).css({ display: 'block', height: 'auto', overflow: '' });
                        $(this).parent('li, dd').addClass('layui-nav-itemed');
                    });
                    var $parentUl = $(this).closest('ul[pear-id]');
                    if ($parentUl.length) {
                        var pearId = $parentUl.attr('pear-id');
                        $('#sideMenu .pear-nav-tree').css({ display: 'none' });
                        $parentUl.css({ display: 'block' });
                        $('#control .pear-nav-control').find('.layui-this').removeClass('layui-this');
                        $('#control .pear-nav-control').find('[pear-id="' + pearId + '"]').addClass('layui-this');
                    }
                    return false;
                }
            });
        }

        var menuObserver = new MutationObserver(function(mutations) {
            if ($('#sideMenu .pear-nav-tree').length) {
                menuObserver.disconnect();
                highlightCurrentMenu();
            }
        });
        menuObserver.observe(document.getElementById('sideMenu'), { childList: true, subtree: true });

        setTimeout(function() {
            if ($('#sideMenu .pear-nav-tree').length) {
                highlightCurrentMenu();
            }
        }, 3000);

        admin.logout(function() {
            doLogout();
            popup.success("注销成功", function() {
                location.href = "{{ url('/admin/login') }}";
            });
            return new Promise(function(resolve) { resolve(true); });
        });

        $(".SetPassword").click(function() {
            layer.open({
                type: 2,
                maxmin: false,
                title: "修改密码",
                shade: 0.1,
                area: ['400px', '268px'],
                content: "{{ url('/admin/account/password') }}"
            });
        });

        // 清理前端缓存（浏览器本地缓存，清理后刷新页面）
        $(".ClearFrontendCache").click(function() {
            layui.cache = {};
            sessionStorage.clear();
            localStorage.clear();
            popup.success("前端缓存已清理", function() {
                location.reload();
            });
            return true;
        });

        // 清理后端缓存（服务器端缓存，不刷新页面）
        $(".ClearBackendCache").click(function() {
            $.ajax({
                url: "{{ url('/api/admin/cache/clear') }}",
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0) {
                        popup.success("后端缓存已清理");
                    } else {
                        popup.error(res.message || "清理失败");
                    }
                }
            });
            return true;
        });

        function doLogout() {
            $.ajax({
                url: "{{ url('/api/admin/auth/logout') }}",
                type: 'POST',
                dataType: 'json',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            });
        }

        // 全局静默检查应用更新（24h 一次，使用 localStorage 节流）
        // 触发场景：用户使用应用时（进入任意后台页面）
        (function() {
            var lastCheck = localStorage.getItem('cmspro_app_update_check_global');
            var now = Date.now();
            if (lastCheck && (now - parseInt(lastCheck)) < 24 * 3600 * 1000) {
                return;
            }
            localStorage.setItem('cmspro_app_update_check_global', now.toString());

            // 静默调用，不弹窗、不显示 loading
            $.ajax({
                url: '/api/admin/apps/check-updates?lazy=1',
                type: 'POST',
                dataType: 'json'
            });
        })();

        // 全局检查系统版本更新（每次进入后台都检测，服务端有缓存不会重复请求远程）
        // 检测到新版本：先弹对话框提示，关闭后右下角常驻升级按钮
        $.ajax({
            url: '{{ url("/admin/versionmgr/api/check") }}',
            type: 'GET',
            dataType: 'json',
            success: function(res) {
                if (res.code === 0 && res.data && res.data.has_update && !res.data.is_skipped) {
                    showUpgradeDialog(res.data);
                }
            },
            error: function() {
                // 应用未安装或接口不可用时静默忽略，不影响后台正常使用
            }
        });

        function showUpgradeDialog(data) {
            var version = data.latest_version || '';
            var current = data.current_version || '';
            layer.open({
                type: 1,
                title: '<i class="layui-icon layui-icon-upgrade" style="color:#ee5a24;margin-right:5px;"></i>发现新版本',
                area: ['420px', 'auto'],
                shade: [0.5, '#000'],
                shadeClose: 0,
                closeBtn: 1,
                content: '<div style="padding:20px;line-height:1.8;">' +
                    '<p style="font-size:15px;">系统检测到新版本 <strong style="color:#ee5a24;">v' + version + '</strong></p>' +
                    '<p style="color:#999;margin-top:6px;">当前版本：v' + current + '</p>' +
                    '</div>',
                btn: ['前往升级', '稍后再说'],
                yes: function(idx) {
                    layer.close(idx);
                    openVersionmgrTab();
                },
                btn2: function() {
                    // 点击"稍后再说"关闭对话框，然后显示右下角常驻按钮
                },
                end: function() {
                    // 对话框关闭后（无论是点按钮还是点X），都显示右下角按钮
                    showUpgradeFloatBtn(version);
                }
            });
        }

        function showUpgradeFloatBtn(version) {
            $('#upgradeFloatText').text('v' + version + ' 可升级');
            $('#upgradeFloatBtn').css('display', 'flex');
        }

        // 在多选项卡中打开版本管理页（与左侧菜单点击效果一致）
        function openVersionmgrTab() {
            var url = '{{ url("/admin/versionmgr") }}';
            if (window.PearAdmin) {
                PearAdmin.changePage({ id: 'versionmgr_upgrade', title: '版本总览', url: url, type: '_iframe', close: true });
            } else {
                window.location.href = url;
            }
        }

        // 关闭右下角浮动按钮
        $('#upgradeFloatClose').on('click', function(e) {
            e.stopPropagation();
            e.preventDefault();
            $('#upgradeFloatBtn').hide();
        });

        // 右下角浮动按钮点击打开多选项卡
        $('#upgradeFloatBtn').on('click', function(e) {
            e.preventDefault();
            openVersionmgrTab();
        });
    });
    </script>
    @yield('script')
    @stack('page_scripts')
    <script>
    // 后台消息通知：badge 轮询（30s）+ 下拉面板（待办/通知两区）+ 条目点击弹处理页层（支持缩小）+ 已读
    // 注意：本布局不暴露全局 $（jQuery 由 layui 内部持有），须与主脚本一致经 layui.use 获取
    layui.use(['jquery', 'layer'], function() {
        var $ = layui.jquery, layer = layui.layer;
        var badgeTimer = null, panelLoaded = false, currentTab = 'todo';

        function refreshBadge() {
            $.get('/api/admin/notifications/badge', function(res) {
                if (!res || res.code !== 0) return;
                var total = (res.data.unread || 0) + (res.data.todo_total || 0);
                var $badge = $('#notifyBadge');
                if (total > 0) { $badge.text(total > 99 ? '99+' : total).show(); }
                else { $badge.hide(); }
            });
        }

        function esc(s) {
            return $('<div>').text(s == null ? '' : String(s)).html()
                .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
        }

        var LEVEL_COLORS = { info: '#1e9fff', success: '#16b777', warning: '#ffb800', error: '#ff5722' };

        function renderPanel(data) {
            var html = '';
            if (currentTab === 'todo') {
                if (!data.todos.length) {
                    html = '<div class="notify-empty">暂无待办</div>';
                } else {
                    data.todos.forEach(function(t) {
                        if (!window.hasPermission(t.permission_code)) return;
                        html += '<div class="notify-entry" data-key="' + esc(t.key) + '" data-count="' + esc(t.count) + '" data-link="' + esc(t.link) + '">' +
                            '<span class="n-dot" style="background:' + LEVEL_COLORS.info + '"></span>' +
                            '<span class="n-title">' + esc(t.title) + '</span>' +
                            '<span class="n-count">' + esc(t.count) + '</span></div>';
                    });
                }
            } else {
                // 面板为未读口径：panel 返回最新 10 条通知（含已读），过滤后只显示未读；
                // 点击通知或「全部已读」后由 loadPanel 重新拉取，已读条目随之收敛消失。
                var unreadNotices = data.notifications.filter(function(n) { return !n.is_read; });
                if (!unreadNotices.length) {
                    html = '<div class="notify-empty">暂无通知</div>';
                } else {
                    unreadNotices.forEach(function(n) {
                        if (!window.hasPermission(n.permission_code)) return;
                        html += '<div class="notify-entry unread" data-id="' + esc(n.id) + '" data-link="' + esc(n.link || '') + '">' +
                            '<span class="n-dot" style="background:' + (LEVEL_COLORS[n.level] || LEVEL_COLORS.info) + '"></span>' +
                            '<span class="n-title">' + esc(n.title) + '</span></div>';
                    });
                }
            }
            $('#notifyBody').html(html);
        }

        function loadPanel() {
            $.get('/api/admin/notifications/panel', function(res) {
                if (!res || res.code !== 0) {
                    $('#notifyBody').html('<div class="notify-empty">加载失败，请重试</div>');
                    return;
                }
                renderPanel(res.data);
                panelLoaded = true;
            }).fail(function() {
                $('#notifyBody').html('<div class="notify-empty">加载失败，请重试</div>');
            });
        }

        function openPage(url) {
            try {
                PearAdmin.changePage({ id: 'notify_' + Date.now(), title: '详情', url: url, type: '_iframe', close: true });
            } catch (e) {
                window.open(url, '_blank');
            }
        }

        // 条目处理页弹层：点击待办/通知条目直接弹出 link 对应的管理页面（iframe 层，maxmin 支持缩小/最大化）
        function openLinkLayer(title, url) {
            hidePanel();
            layer.open({ type: 2, title: title, content: url, area: ['80%', '80%'], maxmin: true });
        }

        // 面板收起统一出口：主工作区是 iframe，iframe 内点击不冒泡到父页文档，
        // 需在面板显示时垫一层透明遮罩（z-index 低于面板、高于 iframe 区）承接「点其它位置关闭」
        var $notifyMask = $('<div id="notifyMask"></div>').css({
            position: 'fixed', top: 0, left: 0, right: 0, bottom: 0,
            'z-index': 99998, display: 'none'
        }).on('click', function() {
            $('#notifyPanel').hide();
            $notifyMask.hide();
        });

        function hidePanel() {
            $('#notifyPanel').hide();
            $notifyMask.hide();
        }

        $(function() {
            refreshBadge();
            badgeTimer = setInterval(refreshBadge, 30000);

            $(document).on('click', '#notifyBell', function() {
                var $panel = $('#notifyPanel');
                if ($panel.is(':visible')) { hidePanel(); return; }
                $('.notify-tab[data-ntab="' + currentTab + '"]').addClass('active')
                    .siblings().removeClass('active');
                $('#notifyBody').html('<div class="notify-empty">加载中...</div>');
                $panel.show();
                $notifyMask.show();
                loadPanel();
            });

            $(document).on('click', '.notify-tab', function() {
                currentTab = $(this).data('ntab');
                $(this).addClass('active').siblings().removeClass('active');
                if (panelLoaded) loadPanel();
            });

            // 条目点击：通知（有 id）标记已读、待办（有 key）记录已见数量；两类均已读后弹出处理页层
            $(document).on('click', '.notify-entry', function() {
                var $entry = $(this);
                var id = $entry.data('id'), key = $entry.data('key'), link = $entry.data('link');
                if (id) {
                    $.post('/api/admin/notifications/' + id + '/read', function(res) {
                        if (!res || res.code !== 0) return;
                        refreshBadge();
                        if (panelLoaded) loadPanel();
                    });
                }
                if (key) {
                    $.post('/api/admin/notifications/todo-read', {
                        key: key,
                        count: parseInt($entry.find('.n-count').text(), 10) || 0
                    }, function(res) {
                        if (!res || res.code !== 0) return;
                        refreshBadge();
                        if (panelLoaded) loadPanel();
                    });
                }
                if (link) {
                    openLinkLayer($entry.find('.n-title').text(), link);
                }
            });

            $(document).on('click', '#notifyReadAll', function() {
                $.post('/api/admin/notifications/read-all', function(res) {
                    if (!res || res.code !== 0) return;
                    refreshBadge();
                    loadPanel();
                });
            });

            $(document).on('click', '#notifyViewAll', function() {
                hidePanel();
                openPage('/admin/notifications');
            });

            $(document).on('click', function(e) {
                if (!$(e.target).closest('#notifyPanel').length && !$(e.target).closest('#notifyBell').length) {
                    hidePanel();
                }
            });
        });
    });
    </script>
</body>
</html>
