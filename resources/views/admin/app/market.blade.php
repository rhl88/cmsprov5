<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>应用市场</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <script src="{{ asset('CmsProUi/component/qrcodejs/qrcode.min.js') }}"></script>
    <style>
    .layui-layer-loading .layui-layer-content { white-space: nowrap; }
    .market-wrap { display: flex; min-height: calc(100vh - 120px); }
    .market-sidebar { width: 200px; background: #fff; border-right: 1px solid #e6e6e6; padding: 15px 0; flex-shrink: 0; }
    .market-sidebar h3 { padding: 0 20px; font-size: 14px; color: #333; margin-bottom: 10px; }
    .market-sidebar-item { display: block; padding: 10px 20px; font-size: 13px; color: #666; cursor: pointer; transition: all 0.2s; }
    .market-sidebar-item:hover { background: #f5f5f5; color: #333; }
    .market-sidebar-item.active { background: #e8f5e9; color: #4caf50; font-weight: 600; border-right: 3px solid #4caf50; }
    .market-main { flex: 1; padding: 15px 20px; background: #fafafa; }
    .market-search { display: flex; align-items: center; gap: 12px; margin-bottom: 20px; }
    .market-search-input { display: flex; gap: 8px; width: 360px; flex-shrink: 0; }
    .market-search-input input { flex: 1; }
    /* 排序按钮组 —— Segmented Control */
    .market-sort-bar { display: flex; align-items: center; gap: 8px; margin-left: auto; }
    .market-sort-label { font-size: 13px; color: #666; }
    .market-sort-group { display: inline-flex; padding: 3px; background: #f0f0f0; border-radius: 6px; gap: 2px; }
    .market-sort-btn { display: inline-flex; align-items: center; gap: 4px; padding: 5px 12px; border: none; background: transparent; color: #666; font-size: 13px; border-radius: 4px; cursor: pointer; transition: color 0.2s, background 0.2s, box-shadow 0.2s; white-space: nowrap; text-decoration: none; }
    .market-sort-btn:hover { color: #1e9fff; }
    .market-sort-btn.active { background: #fff; color: #1e9fff; box-shadow: 0 1px 3px rgba(0,0,0,0.08); }
    .market-sort-btn .arrow { font-size: 12px; line-height: 1; }
    .market-sort-time-wrap { position: relative; }
    .market-time-sort-btn .arrow { font-size: 10px; color: #999; }
    .market-time-sort-dropdown { position: absolute; top: calc(100% + 6px); left: 0; z-index: 99; min-width: 140px; background: #fff; border: 1px solid #e6e6e6; border-radius: 6px; box-shadow: 0 4px 14px rgba(0,0,0,0.12); padding: 4px; display: none; }
    .market-time-sort-item { display: block; padding: 7px 12px; font-size: 13px; color: #666; border-radius: 4px; cursor: pointer; white-space: nowrap; text-decoration: none; }
    .market-time-sort-item:hover { background: #f5f5f5; color: #1e9fff; }
    .market-time-sort-item.active { background: #e8f5e9; color: #4caf50; font-weight: 600; }
    .market-app-card { background: #fff; border-radius: 8px; border: 1px solid #e6e6e6; padding: 20px; margin-bottom: 15px; display: flex; gap: 15px; transition: all 0.2s; }
    .market-app-card:hover { box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
    .market-app-icon { width: 56px; height: 56px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 28px; color: #fff; flex-shrink: 0; background: #f0f0f0; overflow: hidden; }
    .market-app-featured-badge { position: absolute; top: -6px; right: -6px; background: linear-gradient(135deg, #f97316, #ef4444); color: #fff; font-size: 10px; font-weight: 700; padding: 1px 6px; border-radius: 8px 8px 8px 2px; line-height: 1.5; white-space: nowrap; box-shadow: 0 2px 4px rgba(239,68,68,0.3); z-index: 1; }
    .market-app-info { flex: 1; }
    .market-app-name { font-size: 16px; font-weight: 600; color: #333; margin-bottom: 4px; }
    .market-app-desc { font-size: 13px; color: #999; margin-bottom: 8px; }
    .market-app-meta { display: flex; gap: 15px; font-size: 12px; color: #999; align-items: center; }
    .market-app-meta .rating { color: #ff9800; }
    .market-app-action { display: flex; align-items: center; flex-shrink: 0; }
    .market-empty { text-align: center; padding: 60px 0; color: #999; }
    .market-empty i { font-size: 48px; margin-bottom: 12px; display: block; }
    .market-offline { text-align: center; padding: 40px 0; color: #999; }
    .market-app-icon.clickable { cursor: pointer; }
    .market-app-name.clickable { cursor: pointer; }
    .market-app-name.clickable:hover { color: #4caf50; }
    .app-detail-header { display: flex; gap: 16px; align-items: center; padding-bottom: 16px; border-bottom: 1px solid #eee; margin-bottom: 16px; }
    .app-detail-icon { width: 64px; height: 64px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 32px; color: #fff; flex-shrink: 0; background: #f0f0f0; overflow: hidden; }
    .app-detail-title { font-size: 20px; font-weight: 600; color: #333; }
    .app-detail-author { font-size: 13px; color: #999; margin-top: 4px; }
    .app-detail-author a { color: #2196f3; text-decoration: none; }
    .app-detail-author a:hover { text-decoration: underline; }
    .app-detail-section { margin-bottom: 16px; }
    .app-detail-section-title { font-size: 14px; font-weight: 600; color: #333; margin-bottom: 8px; padding-bottom: 6px; border-bottom: 1px solid #f0f0f0; }
    .app-detail-desc { font-size: 13px; color: #666; line-height: 1.8; }
    .app-detail-meta { display: flex; flex-wrap: wrap; gap: 16px; }
    .app-detail-meta-item { display: flex; align-items: center; gap: 4px; font-size: 13px; color: #666; }
    .app-detail-meta-item .label { color: #999; }
    .app-detail-meta-item .value { color: #333; font-weight: 500; }
    .app-detail-meta-item .value.free { color: #4caf50; }
    .app-detail-meta-item .value.paid { color: #ff9800; }
    .app-detail-meta-item .value.rating { color: #ff9800; }
    .app-detail-screenshots { display: flex; gap: 10px; overflow-x: auto; padding-bottom: 6px; }
    .app-detail-screenshots img { height: 160px; border-radius: 6px; border: 1px solid #eee; cursor: pointer; transition: transform 0.2s; flex-shrink: 0; }
    .app-detail-screenshots img:hover { transform: scale(1.03); }
    .screenshot-group-tab { padding: 2px 10px; font-size: 12px; border: 1px solid #e0e0e0; border-radius: 3px; background: #fff; color: #666; cursor: pointer; transition: all 0.15s; }
    .screenshot-group-tab:hover { border-color: #4caf50; color: #4caf50; }
    .screenshot-group-tab.active { background: #4caf50; border-color: #4caf50; color: #fff; }
    .screenshot-version-select { padding: 2px 8px; border: 1px solid #e0e0e0; border-radius: 3px; font-size: 12px; color: #333; outline: none; cursor: pointer; }
    .app-detail-versions { width: 100%; border-collapse: collapse; font-size: 13px; }
    .app-detail-versions th { background: #f5f5f5; padding: 8px 10px; text-align: left; color: #666; font-weight: 600; }
    .app-detail-versions td { padding: 8px 10px; border-bottom: 1px solid #f0f0f0; color: #333; }
    .app-detail-footer { display: flex; justify-content: flex-end; gap: 10px; padding-top: 16px; border-top: 1px solid #eee; margin-top: 16px; flex-shrink: 0; background: #fff; }
    .app-detail-layer .layui-layer-content { overflow: hidden !important; padding: 0 !important; }
    .app-detail-require { font-size: 13px; color: #666; }
    .app-detail-require span { display: inline-block; background: #f5f5f5; padding: 2px 8px; border-radius: 3px; margin-right: 6px; margin-bottom: 4px; }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-body" style="padding:0;">
            <div style="display:flex;justify-content:space-between;align-items:center;padding:0 20px;background:#fff;border-bottom:1px solid #e6e6e6;">
                <div class="market-tabs" style="display:flex;gap:0;">
                    <div class="market-tab" data-tab="market" style="padding:12px 20px;font-size:14px;cursor:pointer;border-bottom:2px solid #4caf50;color:#4caf50;font-weight:600;transition:all 0.2s;"><i class="fa fa-store" style="margin-right:5px;"></i> 应用市场</div>
                    <div class="market-tab" data-tab="purchased" style="padding:12px 20px;font-size:14px;cursor:pointer;border-bottom:2px solid transparent;color:#666;transition:all 0.2s;"><i class="fa fa-download" style="margin-right:5px;"></i> 已购应用</div>
                </div>
                <div>
                    <a href="{{ rtrim((string) config('apps.market.api_url', 'https://v5.cmspro.cn'), '/') }}/market/developer/apps" target="_blank" class="layui-btn layui-btn-sm layui-btn-normal"><i class="fa fa-user"></i> 开发者中心</a>
                </div>
            </div>
            <div class="market-wrap">
                <div class="market-sidebar">
                    <div id="categoryList">
                        <div class="market-sidebar-item active" data-category="">全部</div>
                    </div>
                </div>
                <div class="market-main">
                    <div id="siteUnregisteredTip" style="display:none;background:#fff7e6;border:1px solid #ffd591;border-radius:8px;padding:15px 20px;margin-bottom:15px;">
                        <div style="display:flex;align-items:center;gap:15px;">
                            <i class="fa fa-exclamation-triangle" style="font-size:24px;color:#faad14;"></i>
                            <div style="flex:1;">
                                <div style="font-size:14px;font-weight:600;color:#d46b08;">站点未注册</div>
                                <div style="font-size:12px;color:#ad6800;margin-top:4px;">购买付费应用前需先注册站点身份到 {{ parse_url(rtrim((string) config('apps.market.api_url', 'https://v5.cmspro.cn'), '/'), PHP_URL_HOST) ?: '官方服务端' }}</div>
                            </div>
                            <button class="layui-btn layui-btn-sm layui-btn-warm" id="btnRegisterSite"><i class="fa fa-link"></i> 立即注册</button>
                        </div>
                    </div>
                    <div id="siteMismatchTip" style="display:none;background:#fff7e6;border:1px solid #ffd591;border-radius:8px;padding:15px 20px;margin-bottom:15px;">
                        <div style="display:flex;align-items:center;gap:15px;">
                            <i class="fa fa-exclamation-triangle" style="font-size:24px;color:#faad14;"></i>
                            <div style="flex:1;">
                                <div style="font-size:14px;font-weight:600;color:#d46b08;">域名不一致</div>
                                <div style="font-size:12px;color:#ad6800;margin-top:4px;" id="mismatchDetail"></div>
                            </div>
                            <button class="layui-btn layui-btn-sm" id="btnSyncSite" style="margin-right:8px;"><i class="fa fa-cloud-upload"></i> 同步到服务端</button>
                            <button class="layui-btn layui-btn-sm layui-btn-warm" id="btnReregisterSite"><i class="fa fa-refresh"></i> 重新注册</button>
                        </div>
                    </div>
                    <div class="market-search">
                        <div class="market-search-input">
                            <input type="text" id="searchKeyword" class="layui-input" placeholder="搜索应用...">
                            <button class="layui-btn" id="btnSearch"><i class="fa fa-search"></i> 搜索</button>
                        </div>
                        <div class="market-sort-bar">
                            <span class="market-sort-label">排序</span>
                            <div class="market-sort-group" id="marketSortGroup">
                                <div class="market-sort-time-wrap">
                                    <a href="javascript:;" class="market-sort-btn market-time-sort-btn" id="marketTimeSortBtn" title="时间排序">
                                        <span class="sort-time-label" id="marketTimeSortLabel">更新时间 降序</span>
                                        <span class="arrow">▼</span>
                                    </a>
                                    <div class="market-time-sort-dropdown" id="marketTimeSortDropdown">
                                        <a href="javascript:;" class="market-time-sort-item" data-value="updated_desc">更新时间 ↓</a>
                                        <a href="javascript:;" class="market-time-sort-item" data-value="updated_asc">更新时间 ↑</a>
                                        <a href="javascript:;" class="market-time-sort-item" data-value="created_desc">发布时间 ↓</a>
                                        <a href="javascript:;" class="market-time-sort-item" data-value="created_asc">发布时间 ↑</a>
                                    </div>
                                </div>
                                <a href="javascript:;" class="market-sort-btn" data-sort="downloads">安装量</a>
                                <a href="javascript:;" class="market-sort-btn" data-sort="views">访问量</a>
                                <a href="javascript:;" class="market-sort-btn" data-sort="rating">评分</a>
                            </div>
                        </div>
                    </div>
                    <div id="marketList"></div>
                    <div id="marketEmpty" class="market-empty" style="display:none;">
                        <i class="fa fa-shopping-bag"></i>
                        <p>暂无应用</p>
                        <p style="font-size:12px;margin-top:5px;">前往"开发者中心"提交您的应用</p>
                    </div>
                    <div id="marketOffline" class="market-offline" style="display:none;">
                        <i class="fa fa-plug" style="font-size:36px;display:block;margin-bottom:10px;"></i>
                        <p>应用市场暂不可用</p>
                        <p style="font-size:12px;">请检查网络连接或联系管理员</p>
                    </div>
                    <div id="marketPager" style="text-align:center;margin-top:15px;"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
{{-- 2.1.164 安装进度可视化：四阶段行 + 真实下载进度条（流式接口推送字节进度） --}}
<style>
    .install-progress-stages { display: flex; gap: 6px; flex-wrap: wrap; }
    .install-progress-stage { flex: 1 1 auto; display: flex; align-items: center; justify-content: center; gap: 5px; padding: 6px 8px; border-radius: 6px; font-size: 12px; color: #8a97a8; background: rgba(100, 116, 139, 0.08); transition: color .2s, background .2s; }
    .install-progress-stage i { font-size: 13px; }
    .install-progress-stage.is-active { color: #0d9f93; background: rgba(22, 186, 170, 0.12); font-weight: 600; }
    .install-progress-stage.is-done { color: #2e9e6b; background: rgba(46, 158, 107, 0.12); }
    .install-progress-bar { position: relative; margin-top: 12px; height: 18px; border-radius: 9px; background: rgba(100, 116, 139, 0.15); overflow: hidden; }
    .install-progress-fill { position: absolute; top: 0; bottom: 0; left: 0; width: 0; background: linear-gradient(90deg, rgba(13, 159, 147, 0.75), #16baaa); transition: width .2s, left .3s; }
    .install-progress-bar.is-indeterminate .install-progress-fill { width: 40%; animation: install-progress-indeterminate 1.2s ease-in-out infinite; }
    .install-progress-text { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; font-size: 11px; color: #4b5563; }
    @keyframes install-progress-indeterminate { 0% { left: -40%; } 100% { left: 100%; } }
    /* 2.1.192：升级弹窗「其它版本」折叠条与收起列表（最新版本置顶默认选中，旧版本默认收起） */
    .upgrade-older-toggle { display: flex; align-items: center; justify-content: space-between; padding: 8px 6px; margin: 2px 0; border-radius: 4px; color: #16baaa; font-size: 13px; cursor: pointer; user-select: none; }
    .upgrade-older-toggle:hover { background: rgba(22, 186, 170, 0.08); }
    .upgrade-older-toggle i { transition: transform 0.2s; }
    .upgrade-older-toggle.is-open i { transform: rotate(180deg); }
</style>
<script>
layui.use(['jquery', 'layer', 'laypage'], function(){
    var $ = layui.jquery,
        layer = layui.layer,
        laypage = layui.laypage;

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

    var currentCategory = '';
    var currentKeyword = '';
    var currentPage = 1;
    var currentTab = 'market';
    var purchasedItems = []; // 已购应用全部数据（客户端分页用）
    // 排序状态：时间排序走下拉浮层（updated/created × desc/asc），其余为 downloads/views/rating 按钮
    var currentSort = 'updated';
    var currentOrder = 'desc';

    // 时间排序下拉浮层：点击按钮弹出，选项点击生效；当前为时间排序时按钮高亮（↓ 降序、↑ 升序）
    var timeSortLabels = {
        updated_desc: '更新时间 ↓',
        updated_asc: '更新时间 ↑',
        created_desc: '发布时间 ↓',
        created_asc: '发布时间 ↑'
    };
    function renderTimeSortBtn() {
        var key = currentSort + '_' + currentOrder;
        if (timeSortLabels[key]) {
            $('#marketTimeSortLabel').text(timeSortLabels[key]);
            $('#marketTimeSortBtn').addClass('active');
        } else {
            $('#marketTimeSortLabel').text('更新时间 ↓');
            $('#marketTimeSortBtn').removeClass('active');
        }
        // 右侧始终为下拉指示箭头
        $('#marketTimeSortBtn .arrow').html('▼');
        $('#marketTimeSortDropdown .market-time-sort-item').each(function() {
            $(this).toggleClass('active', $(this).data('value') === key);
        });
    }
    function closeTimeSortDropdown() {
        $('#marketTimeSortDropdown').hide();
    }
    $('#marketTimeSortBtn').on('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        renderTimeSortBtn();
        $('#marketTimeSortDropdown').toggle();
    });
    $('#marketTimeSortDropdown').on('click', '.market-time-sort-item', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var parts = ($(this).data('value') || 'updated_desc').split('_');
        currentSort = parts[0];
        currentOrder = parts[1];
        // 切换到时间排序时清除其它排序按钮的激活态
        $('#marketSortGroup .market-sort-btn:not(.market-time-sort-btn)').removeClass('active').find('.arrow').remove();
        renderTimeSortBtn();
        closeTimeSortDropdown();
        loadMarketApps(1);
    });
    $(document).on('click', function(e) {
        if (!$(e.target).closest('.market-sort-time-wrap').length) {
            closeTimeSortDropdown();
        }
    });
    // 初始渲染时间排序按钮（默认 更新时间 降序 高亮）
    renderTimeSortBtn();

    function switchTab(tab) {
        currentTab = tab;
        $('.market-tab').each(function() {
            var isActive = $(this).data('tab') === tab;
            $(this).css({
                'border-bottom': '2px solid ' + (isActive ? '#4caf50' : 'transparent'),
                'color': isActive ? '#4caf50' : '#666',
                'font-weight': isActive ? '600' : 'normal'
            });
        });
        // 已购应用 Tab 隐藏分类侧栏和搜索栏
        if (tab === 'purchased') {
            $('.market-sidebar').hide();
            $('.market-search').hide();
        } else {
            $('.market-sidebar').show();
            $('.market-search').show();
        }
        // 清空已购缓存，切换时重新加载
        purchasedItems = [];
        loadMarketApps(1);
    }
    function compareVersions(v1, v2) {
        var parts1 = (v1 || '0').split('.');
        var parts2 = (v2 || '0').split('.');
        var len = Math.max(parts1.length, parts2.length);
        for (var i = 0; i < len; i++) {
            var n1 = parseInt(parts1[i]) || 0;
            var n2 = parseInt(parts2[i]) || 0;
            if (n1 < n2) return -1;
            if (n1 > n2) return 1;
        }
        return 0;
    }

    var iconColors = ['#4caf50','#2196f3','#ff9800','#9c27b0','#e91e63','#00bcd4','#795548','#607d8b'];

    // 图标基址读 apps.market.api_url，内测时随「维护工具-开发设置-官方服务」切换
    var serviceBaseUrl = @json(rtrim((string) config('apps.market.api_url', 'https://v5.cmspro.cn'), '/'));
    function resolveIconUrl(url) {
        if (!url) return '';
        if (/^https?:\/\//i.test(url)) return url;
        return serviceBaseUrl + (url.charAt(0) === '/' ? url : '/' + url);
    }

    var installedApps = {};
    var purchasedApps = {};
    var installedAppsReady = $.get('/api/admin/apps').then(function(res) {
        if (res.code === 0) {
            (res.data || []).forEach(function(app) {
                installedApps[app.app_id.toLowerCase()] = app.version;
            });
        }
        // 返回内层 promise，确保 installedAppsReady 等待两个请求都完成
        return $.get('/api/admin/market/purchase/list', function(res) {
            if (res.code === 0 && res.data) {
                (res.data || []).forEach(function(p) {
                    purchasedApps[(p.app_id || '').toLowerCase()] = true;
                });
            }
        });
    });

    function loadCategories() {
        $.get('/api/admin/market/categories', function(res) {
            if (res.code !== 0 || !res.data) return;
            var html = '<div class="market-sidebar-item active" data-category="">全部</div>';
            (res.data || []).forEach(function(cat) {
                html += '<div class="market-sidebar-item" data-category="'+cat.code+'">'
                    + (cat.icon ? '<i class="'+cat.icon+'" style="margin-right:5px;"></i>' : '')
                    + cat.name + '</div>';
            });
            $('#categoryList').html(html);
            $('.market-sidebar-item').on('click', function() {
                $('.market-sidebar-item').removeClass('active');
                $(this).addClass('active');
                currentCategory = $(this).data('category');
                loadMarketApps(1);
            });
        });
    }

    loadCategories();

    // 检查站点注册状态
    $.get('/api/admin/market/site/status', function(res) {
        if (res.code === 0 && res.data) {
            if (!res.data.registered) {
                // 未注册
                $('#siteUnregisteredTip').show();
            } else if (res.data.domain_match === false) {
                // 域名不一致
                var localDomain = res.data.domain || '';
                var remoteDomain = res.data.remote_domain || '';
                $('#mismatchDetail').html('本地域名 <b>' + localDomain + '</b> 与服务端记录 <b>' + remoteDomain + '</b> 不一致，可能是域名变更或重装系统导致。请选择"同步到服务端"将本地信息更新到服务端，或"重新注册"重新验证。');
                $('#siteMismatchTip').show();
            }
        }
    });

    // 注册站点
    $('#btnRegisterSite').on('click', function() {
        doRegister(false);
    });

    function doRegister(force) {
        var btn = $('#btnRegisterSite');
        btn.attr('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> 注册中...');
        var params = {};
        if (force) params.force = true;
        $.post('/api/admin/market/site/register', params, function(res) {
            btn.attr('disabled', false).html('<i class="fa fa-link"></i> 立即注册');
            if (res.code === 0 && res.data) {
                // 域名验证失败（内网环境），提示人工确认
                if (res.data.verify_failed) {
                    var oldDomain = res.data.old_domain || '';
                    var newDomain = res.data.new_domain || '';
                    layer.open({
                        type: 1,
                        title: '域名验证失败',
                        area: ['520px', '320px'],
                        content: '<div style="padding:25px;">'
                            + '<div style="color:#faad14;font-size:15px;font-weight:600;margin-bottom:15px;"><i class="fa fa-exclamation-triangle"></i> 无法通过公网验证域名</div>'
                            + '<div style="font-size:13px;color:#666;margin-bottom:10px;">可能是内网环境或站点无法从公网访问。服务端记录的域名为 <b>' + oldDomain + '</b>，当前域名为 <b>' + newDomain + '</b>。</div>'
                            + '<div style="font-size:13px;color:#999;margin-bottom:15px;">如果确认当前域名正确，可以跳过验证直接注册（人工确认模式）。</div>'
                            + '<div style="background:#fff7e6;border:1px solid #ffd591;border-radius:4px;padding:10px;font-size:12px;color:#d46b08;"><i class="fa fa-info-circle"></i> 内网环境（localhost/127.0.0.1/内网IP）可以正常使用，但无法通过公网验证。</div>'
                            + '</div>',
                        btn: ['跳过验证，直接注册', '取消'],
                        yes: function(index) {
                            layer.close(index);
                            doRegister(true); // force=true
                        }
                    });
                    return;
                }

                // 注册成功
                var siteKey = res.data.site_key || '';
                var autoWritten = res.data.auto_written;

                if (autoWritten) {
                    layer.open({
                        type: 1,
                        title: '站点注册成功',
                        area: ['500px', '260px'],
                        content: '<div style="padding:25px;">'
                            + '<div style="color:#52c41a;font-size:16px;font-weight:600;margin-bottom:15px;"><i class="fa fa-check-circle"></i> 站点注册成功！</div>'
                            + '<div style="background:#f6ffed;border:1px solid #b7eb8f;border-radius:6px;padding:15px;margin-bottom:15px;">'
                            + '<div style="font-size:13px;color:#389e0d;"><i class="fa fa-check"></i> site_key 已自动写入 .env 文件</div>'
                            + '<div style="font-size:12px;color:#666;margin-top:6px;">站点密钥：</div>'
+ '<code style="display:block;background:#fff;padding:10px;border-radius:4px;font-size:13px;color:#d73a49;word-break:break-all;margin-top:4px;">CMSPRO_SITE_KEY=' + siteKey + '</code>'
                            + '</div>'
                            + '<div style="font-size:13px;color:#faad14;"><i class="fa fa-exclamation-circle"></i> 需重启服务使配置生效，重启后刷新此页面即可购买应用。</div>'
                            + '</div>',
                        btn: ['重启后刷新页面'],
                        yes: function(index) {
                            layer.close(index);
                            location.reload();
                        }
                    });
                } else {
                    layer.msg('注册成功，请重启服务', {icon: 1});
                    setTimeout(function() { location.reload(); }, 2000);
                }
            } else {
                layer.msg(res.message || '注册失败', {icon: 2});
            }
        }).fail(function() {
            btn.attr('disabled', false).html('<i class="fa fa-link"></i> 立即注册');
            layer.msg('注册失败，请检查网络连接', {icon: 2});
        });
    }

    // 同步站点身份到服务端（域名变更后）
    $('#btnSyncSite').on('click', function() {
        var btn = $(this);
        btn.attr('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> 同步中...');
        $.post('/api/admin/market/site/sync', function(res) {
            btn.attr('disabled', false).html('<i class="fa fa-cloud-upload"></i> 同步到服务端');
            if (res.code === 0) {
                layer.msg('站点身份已同步到服务端', {icon: 1});
                setTimeout(function() { location.reload(); }, 1500);
            } else {
                layer.msg(res.message || '同步失败', {icon: 2});
            }
        }).fail(function() {
            btn.attr('disabled', false).html('<i class="fa fa-cloud-upload"></i> 同步到服务端');
            layer.msg('同步失败', {icon: 2});
        });
    });

    // 重新注册站点
    $('#btnReregisterSite').on('click', function() {
        $('#btnRegisterSite').trigger('click');
    });

    function loadMarketApps(page) {
        currentPage = page || 1;

        if (currentTab === 'purchased') {
            // 已购应用：只拉一次全部数据，后续客户端分页
            if (purchasedItems.length > 0) {
                // 已有缓存数据，直接客户端分页
                var total = purchasedItems.length;
                var perPage = 10;
                var start = (currentPage - 1) * perPage;
                var pageItems = purchasedItems.slice(start, start + perPage);
                renderMarketList(pageItems, {
                    total: total,
                    per_page: perPage,
                    current_page: currentPage,
                    last_page: Math.ceil(total / perPage) || 1
                });
                return;
            }

            // 首次加载：拉取全部应用并过滤
            var loadIdx = layer.load(2);
            $.get('/api/admin/market/apps', { page: 1, per_page: 200 }, function(res) {
                layer.close(loadIdx);
                if (res.code !== 0) {
                    $('#marketList').html('');
                    $('#marketOffline').show();
                    return;
                }
                $('#marketOffline').hide();

                var items = (res.data || {}).items || [];

                // 过滤已购应用并缓存
                purchasedItems = items.filter(function(app) {
                    return purchasedApps[(app.app_id || '').toLowerCase()] === true;
                });

                // 客户端分页
                var total = purchasedItems.length;
                var perPage = 10;
                var start = 0;
                var pageItems = purchasedItems.slice(start, start + perPage);

                $.when(installedAppsReady).then(function() {
                    renderMarketList(pageItems, {
                        total: total,
                        per_page: perPage,
                        current_page: 1,
                        last_page: Math.ceil(total / perPage) || 1
                    });
                });
            }).fail(function() {
                layer.close(loadIdx);
                $('#marketList').html('');
                $('#marketOffline').show();
            });
            return;
        }

        // 应用市场 Tab：正常分页请求
        var params = { page: currentPage, per_page: 10 };
        if (currentCategory) params.category = currentCategory;
        if (currentKeyword) params.keyword = currentKeyword;
        params.sort = currentSort;
        params.order = currentOrder;

        var loadIdx = layer.load(2);
        $.get('/api/admin/market/apps', params, function(res) {
            layer.close(loadIdx);
            if (res.code !== 0) {
                $('#marketList').html('');
                $('#marketOffline').show();
                return;
            }
            $('#marketOffline').hide();

            var data = res.data || {};
            var items = data.items || [];
            var pagination = data.pagination || {};

            $.when(installedAppsReady).then(function() {
                renderMarketList(items, pagination);
            });
        }).fail(function() {
            layer.close(loadIdx);
            $('#marketList').html('');
            $('#marketOffline').show();
        });
    }

    function renderMarketList(items, pagination) {
        if (items.length === 0) {
            $('#marketList').html(currentTab === 'purchased'
                ? '<div class="market-empty"><i class="fa fa-download"></i><div>暂无已购应用</div></div>'
                : '');
            $('#marketEmpty').toggle(currentTab !== 'purchased');
            $('#marketPager').html('');
            return;
        }
        $('#marketEmpty').hide();

        var html = '';
        items.forEach(function(app, idx) {
            var appIdLower = (app.app_id || '').toLowerCase();
            var isInstalled = installedApps[appIdLower] !== undefined;
            var hasUpdate = isInstalled && compareVersions(installedApps[appIdLower], app.latest_version) < 0;
            var color = iconColors[idx % iconColors.length];

            var actionBtn = '';
            if (hasUpdate) {
                actionBtn = '<button class="layui-btn layui-btn-sm layui-btn-warm" onclick="upgradeFromMarket(\''+app.app_id+'\', \''+(app.name||'').replace(/'/g, "\\'")+'\')">更新</button>';
            } else if (isInstalled) {
                actionBtn = '<button class="layui-btn layui-btn-sm layui-btn-disabled">已安装</button>';
            } else if (parseFloat(app.price) > 0) {
                if (purchasedApps[appIdLower]) {
                    actionBtn = '<button class="layui-btn layui-btn-sm" onclick="installFromMarket(\''+app.app_id+'\', \''+(app.name||'').replace(/'/g, "\\'")+'\')">安装</button>';
                } else {
                    actionBtn = '<button class="layui-btn layui-btn-sm layui-btn-normal" onclick="purchaseApp(\''+app.app_id+'\', '+parseFloat(app.price).toFixed(2)+')">¥'+parseFloat(app.price).toFixed(2)+' 购买</button>';
                }
            } else {
                actionBtn = '<button class="layui-btn layui-btn-sm" onclick="installFromMarket(\''+app.app_id+'\', \''+(app.name||'').replace(/'/g, "\\'")+'\')">安装</button>';
            }

            html += '<div class="market-app-card">'
                + '<div style="position:relative;display:inline-block;">'
                + '<div class="market-app-icon clickable" onclick="showAppDetail(\''+app.app_id+'\')">' + (app.icon ? '<img src="'+resolveIconUrl(app.icon)+'" style="width:100%;height:100%;object-fit:cover;border-radius:12px;" onerror="this.style.display=\'none\';this.nextElementSibling||(this.parentNode.innerHTML+=\'<i class=\\\'fa fa-puzzle-piece\\\'></i>\');">' : '<i class="fa fa-puzzle-piece"></i>') + '</div>'
                + (app.is_featured ? '<span class="market-app-featured-badge">推荐</span>' : '')
                + '</div>'
                + '<div class="market-app-info">'
                + '<div class="market-app-name clickable" onclick="showAppDetail(\''+app.app_id+'\')">'+app.name+'</div>'
                + '<div class="market-app-desc">'+(app.description||'')+'</div>'
                + '<div class="market-app-meta">'
                + (app.category ? '<span style="background:#f0f0f0;padding:1px 6px;border-radius:3px;font-size:11px;">'+app.category.name+'</span>' : '')
                + (app.price > 0 ? '<span style="color:#ff9800;font-weight:600;">¥'+parseFloat(app.price).toFixed(2)+'</span>' : '<span style="color:#4caf50;">免费</span>')
                + '<span>v'+app.latest_version+'</span>'
                + '<span>by '+app.author+'</span>'
                + '<span class="rating">★'+(app.rating != null ? parseFloat(app.rating).toFixed(1) : '-')+'</span>'
                + '<span>下载 '+(app.downloads||0)+'</span>'
                + (isInstalled ? '<span style="color:#4caf50;">已安装 v'+installedApps[appIdLower]+'</span>' : '')
                + '</div>'
                + '</div>'
                + '<div class="market-app-action">'+actionBtn+'</div>'
                + '</div>';
        });

        $('#marketList').html(html);

        if (pagination.total > pagination.per_page) {
            laypage.render({
                elem: 'marketPager',
                count: pagination.total,
                limit: pagination.per_page,
                curr: currentPage,
                jump: function(obj, first) {
                    if (!first) loadMarketApps(obj.curr);
                }
            });
        } else {
            $('#marketPager').html('');
        }
    }

    loadMarketApps(1);

    // Tab 切换
    $(document).on('click', '.market-tab', function() {
        switchTab($(this).data('tab'));
    });

    $('.market-sidebar-item').on('click', function() {
        $('.market-sidebar-item').removeClass('active');
        $(this).addClass('active');
        currentCategory = $(this).data('category');
        loadMarketApps(1);
    });

    $('#btnSearch').on('click', function() {
        currentKeyword = $('#searchKeyword').val().trim();
        loadMarketApps(1);
    });

    $('#searchKeyword').on('keydown', function(e) {
        if (e.keyCode === 13) {
            currentKeyword = $(this).val().trim();
            loadMarketApps(1);
        }
    });

    // 排序按钮：同字段点击切换升降序，不同字段默认降序
    $('#marketSortGroup').on('click', '.market-sort-btn', function() {
        var $btn = $(this);
        var sort = $btn.data('sort');
        if (!sort) return; // 时间排序按钮由浮层逻辑处理（无 data-sort）
        if (sort === currentSort) {
            currentOrder = currentOrder === 'desc' ? 'asc' : 'desc';
        } else {
            currentSort = sort;
            currentOrder = 'desc';
        }
        // 非时间排序时，重置时间排序按钮显示并关闭浮层，避免误导
        $('#marketTimeSortBtn').removeClass('active');
        $('#marketTimeSortLabel').text('更新时间 ↓');
        $('#marketTimeSortBtn .arrow').html('▼');
        closeTimeSortDropdown();
        // 更新按钮 UI：清除其它按钮的 active 和箭头，给当前按钮加 active 和方向箭头
        $('#marketSortGroup .market-sort-btn:not(.market-time-sort-btn)').removeClass('active').find('.arrow').remove();
        $btn.addClass('active').append('<span class="arrow">' + (currentOrder === 'asc' ? '↑' : '↓') + '</span>');
        loadMarketApps(1);
    });

    // 错误信息弹窗：替代 layer.msg，长错误信息（如路由冲突明细）不会一闪而过。
    // 依赖失败（code 50004/50017 附带结构化 data.missing_apps / disabled_apps）时在
    // 「确定」左侧追加「安装依赖」/「启用依赖」按钮：单依赖直接进入其安装/启用链路，
    // 多依赖弹出列表逐个处理；依赖装完后自动回到原应用继续安装（依赖的依赖按同样规则套娃）
    var dependencyReturnStack = [];

    // 依赖列表弹窗上下文（列表模式：保持打开逐个手动安装）：装完单项后更新行状态（✔/已安装），
    // 全部装完自动回到原应用继续安装；prev 链支持套娃（依赖又有依赖时保留外层列表状态）
    var dependencyListState = null;

    // 依赖处理完成后回到原应用安装：延迟避开安装成功提示与启用询问弹层
    function reopenAfterDependencyResolved(failedApp) {
        if (!failedApp) return;
        setTimeout(function() {
            openParentMenuDialog(failedApp.appId, failedApp.appName);
        }, 1600);
    }

    // 打开依赖应用的安装链路（复用市场安装弹层）；push 触发失败的原应用，装完自动回退
    function openDependencyInstall(item, failedApp) {
        dependencyReturnStack.push(failedApp);
        openParentMenuDialog(item.app_id, item.name || item.app_id);
    }

    // 启用已安装但未启用的依赖应用，成功后回到原应用继续安装
    function enableDependencyApp(item, failedApp) {
        var loadIdx = layer.load(2);
        $.post('/api/admin/apps/' + item.app_id + '/enable', function(res) {
            layer.close(loadIdx);
            if (res.code === 0) {
                layer.msg('依赖应用「' + (item.name || item.app_id) + '」已启用', {icon:1});
                // 列表模式下由列表状态接管（打勾/全部启用完自动回原应用），否则走单依赖自动回退
                if (!notifyDependencyInstalled(item.app_id)) {
                    reopenAfterDependencyResolved(failedApp);
                }
            } else {
                showErrorDialog(res.message || '启用失败');
            }
        }).fail(function() {
            layer.close(loadIdx);
            showErrorDialog('启用失败，请检查网络连接');
        });
    }

    // 多依赖列表：逐个安装/启用（依赖的依赖在同一链路内递归处理）。
    // 列表保持打开：点击某项安装后不关闭列表，装完在名称后打 ✔、按钮变「已安装」，
    // 用户据此手动继续下一个未安装项。
    // 底部「继续安装xx应用」按钮：全部依赖处理完才可点击（未满足时为「待安装依赖」），
    // 点击关闭列表并回到最初失败的应用发起安装（替代原「全部装完自动弹出」）
    function openDependencyListDialog(items, action, failedApp) {
        var rows = items.map(function(item, index) {
            return '<div style="display:flex;align-items:center;justify-content:space-between;padding:9px 4px;border-bottom:1px solid #f2f2f2;">'
                + '<div><div style="font-size:13px;color:#333;">' + (item.name || item.app_id)
                + '<span data-dep-check="' + index + '"></span></div>'
                + '<div style="font-size:12px;color:#999;">' + item.app_id + '</div></div>'
                + '<button type="button" class="layui-btn layui-btn-sm layui-btn-normal" data-dep-index="' + index + '">'
                + (action === 'enable' ? '启用' : '安装') + '</button></div>';
        }).join('');
        var continueAppName = (failedApp && (failedApp.appName || failedApp.appId)) || '原应用';
        var listState = null;
        layer.open({
            type: 1,
            title: action === 'enable' ? '选择要启用的依赖应用' : '选择要安装的依赖应用',
            area: ['480px', 'auto'],
            content: '<div style="padding:12px 16px;">' + rows
                + '<div style="text-align:right;padding-top:12px;">'
                + '<button type="button" class="layui-btn layui-btn-sm layui-btn-disabled" data-dep-continue disabled>待安装依赖</button>'
                + '</div></div>',
            success: function(layero) {
                // 记录列表上下文供 notifyDependencyInstalled 更新行状态；prev 保留外层列表（套娃场景）
                listState = {layero: layero, items: items, action: action, failedApp: failedApp, prev: dependencyListState};
                dependencyListState = listState;
                var selfIndex = layero.attr('id').replace('layui-layer', '');
                layero.on('click', '[data-dep-index]', function() {
                    var item = items[Number(this.getAttribute('data-dep-index'))];
                    if (item.installed) return;
                    if (action === 'enable') {
                        enableDependencyApp(item, failedApp);
                    } else {
                        // 列表保持打开且不进自动回退栈：装完单项由列表状态驱动（打勾/全完解锁继续按钮）
                        openParentMenuDialog(item.app_id, item.name || item.app_id);
                    }
                });
                layero.on('click', '[data-dep-continue]', function() {
                    // 双保险：按钮 disabled 之外再校验一遍全部已处理
                    var allDone = items.every(function(it) { return it.installed; });
                    if (!allDone) return;
                    // 列表完成使命：关闭列表并回到最初失败的应用发起安装
                    layer.close(selfIndex);
                    openParentMenuDialog(failedApp.appId, continueAppName);
                });
            },
            end: function() {
                // 用户手动关闭列表：仅当它仍是当前列表时清空（套娃场景可能已恢复为外层）
                if (dependencyListState === listState) dependencyListState = null;
            }
        });
    }

    // 依赖列表模式下更新已处理依赖的行状态（名称后打 ✔、按钮变已安装/已启用）；
    // 全部处理完解锁底部「继续安装xx应用」按钮，并恢复外层列表状态（套娃）。
    // 返回 true 表示命中打开的列表并由其接管后续（单依赖自动回退链路据此跳过）
    function notifyDependencyInstalled(appId) {
        var state = dependencyListState;
        if (!state) return false;
        var idLower = String(appId || '').toLowerCase();
        var index = -1;
        state.items.forEach(function(item, i) {
            if (!item.installed && String(item.app_id || '').toLowerCase() === idLower) index = i;
        });
        if (index < 0) return false;
        state.items[index].installed = true;
        state.layero.find('[data-dep-check="' + index + '"]').html('<span style="color:#16baaa;font-weight:600;">&#10004;</span>');
        state.layero.find('[data-dep-index="' + index + '"]')
            .addClass('layui-btn-disabled').prop('disabled', true)
            .removeClass('layui-btn-normal').text(state.action === 'enable' ? '已启用' : '已安装');
        var allDone = state.items.every(function(it) { return it.installed; });
        if (allDone) {
            // 全部处理完：恢复外层列表指针（套娃），底部按钮解锁为「继续安装xx应用」；
            // 不再自动回原应用，由用户点击该按钮发起原应用安装
            dependencyListState = state.prev;
            state.layero.find('[data-dep-continue]')
                .removeClass('layui-btn-disabled').prop('disabled', false)
                .text('继续安装「' + ((state.failedApp && (state.failedApp.appName || state.failedApp.appId)) || '原应用') + '」应用');
        }
        return true;
    }

    function showErrorDialog(message, payload) {
        var content = String(message || '操作失败').replace(/\n/g, '<br>');
        var data = payload && payload.data ? payload.data : null;
        var missing = data && Array.isArray(data.missing_apps) ? data.missing_apps : [];
        var disabled = data && Array.isArray(data.disabled_apps) ? data.disabled_apps : [];
        var actionType = '';
        if (payload && Number(payload.code) === 50004 && missing.length) {
            actionType = 'install';
        } else if (payload && Number(payload.code) === 50017 && disabled.length) {
            actionType = 'enable';
        }
        layer.open({
            type: 1,
            title: '安装失败',
            area: ['560px', 'auto'],
            content: '<div style="padding:20px;max-height:400px;overflow-y:auto;font-size:13px;color:#333;line-height:1.9;word-break:break-all;">' + content + '</div>',
            btn: actionType ? [actionType === 'install' ? '安装依赖' : '启用依赖', '确定'] : ['确定'],
            yes: function(index) {
                layer.close(index);
                if (!actionType || !payload.failedApp) return;
                var items = actionType === 'install' ? missing : disabled;
                if (items.length === 1) {
                    if (actionType === 'install') {
                        openDependencyInstall(items[0], payload.failedApp);
                    } else {
                        enableDependencyApp(items[0], payload.failedApp);
                    }
                } else {
                    openDependencyListDialog(items, actionType, payload.failedApp);
                }
            }
        });
    }

    // 应用安装/升级成功后，询问是否现在启用当前应用（点击"是"则启用，否则不做任何操作）
    function promptEnableApp(appId, appName, message) {
        layer.confirm(message || ('「' + appName + '」安装成功，是否现在启用当前应用？'), {
            icon: 0,
            title: '启用应用',
            btn: ['是', '取消']
        }, function(idx) {
            layer.close(idx);
            var loadIdx = layer.load(2);
            $.post('/api/admin/apps/' + appId + '/enable', function(res) {
                layer.close(loadIdx);
                if (res.code === 0) {
                    layer.msg('应用已启用', {icon:1});
                } else {
                    layer.msg(res.message || '启用失败', {icon:2});
                }
                loadMarketApps(currentPage);
                if (top.PearAdmin && top.PearAdmin.refreshMenu) top.PearAdmin.refreshMenu();
            });
        });
    }

    // 安装完成后，定位刚安装的应用名称并询问是否立即启用；仅当处于"已安装未启用"（status===0）时触发
    function promptEnableAfterInstall(appId) {
        var idLower = (appId || '').toLowerCase();
        $.get('/api/admin/apps', function(res) {
            if (res.code !== 0) return;
            (res.data || []).forEach(function(app) {
                if (app.app_id.toLowerCase() === idLower && app.status === 0) {
                    promptEnableApp(app.app_id, app.name);
                }
            });
        });
    }

    // ===== 应用市场升级（对齐已安装应用页 upgradeApp 流程：启用中的应用先禁用再升级，完成后询问是否启用）=====

    // 升级成功后清除该应用的待升级记录（与已安装应用页共享 localStorage，避免"有更新"徽标残留）
    function clearPendingUpdate(appId) {
        try {
            var map = JSON.parse(localStorage.getItem('cmspro_app_pending_updates') || '{}') || {};
            if (map[appId] !== undefined) {
                delete map[appId];
                localStorage.setItem('cmspro_app_pending_updates', JSON.stringify(map));
            }
        } catch (e) {}
    }

    // 应用升级成功后询问是否启用：先查询最新状态，若应用已处于启用状态则不再询问
    function promptEnableAfterUpgrade(appId) {
        $.get('/api/admin/apps', function(res) {
            if (res.code !== 0) return;
            var app = (res.data || []).find(function(a) { return a.app_id === appId; });
            if (!app || app.status === 1) return;
            // 重新拉取已安装应用列表，获取真实版本号，避免市场列表误判为可更新
            installedApps = {};
            (res.data || []).forEach(function(a) {
                installedApps[a.app_id.toLowerCase()] = a.version;
            });
            loadMarketApps(currentPage);
            promptEnableApp(appId, app.name, '「' + app.name + '」升级成功，当前版本 v' + app.version + '，是否现在启用当前应用？');
        });
    }

    // 市场升级入口：升级前检查应用启用状态（启用中需先禁用），完成后询问是否启用
    window.upgradeFromMarket = function(appId, appName) {
        appName = appName || '此应用';
        var loadIdx = layer.load(2);
        // 并行获取已安装应用状态与可用更新版本
        $.when(
            $.get('/api/admin/apps'),
            $.post('/api/admin/apps/check-updates')
        ).then(function(appsRes, updatesRes) {
            layer.close(loadIdx);
            var apps = (appsRes[0].code === 0) ? (appsRes[0].data || []) : [];
            var app = apps.find(function(a) { return a.app_id === appId; });
            var updates = (updatesRes[0].code === 0) ? (updatesRes[0].data || []) : [];
            var updateInfo = updates.find(function(u) { return u.app_id === appId; });
            var availableVersions = updateInfo ? (updateInfo.available_versions || []) : [];
            if (!availableVersions.length) {
                layer.msg('没有可用的更新', {icon:1});
                return;
            }
            var proceed = function() {
                showMarketUpgradeDialog(appId, appName, app ? app.version : (installedApps[(appId||'').toLowerCase()] || '?'), availableVersions);
            };
            // 启用中的应用需先禁用（与已安装应用页升级拦截一致）
            if (app && app.status === 1) {
                layer.confirm('「' + appName + '」当前仍处于启用状态，请先禁用应用再进行升级操作。', {
                    icon: 0,
                    title: '操作提示',
                    btn: ['禁用并继续升级', '取消']
                }, function(idx) {
                    layer.close(idx);
                    var disIdx = layer.load(2);
                    $.post('/api/admin/apps/' + appId + '/disable', function(res) {
                        layer.close(disIdx);
                        if (res.code === 0) {
                            if (top.PearAdmin && top.PearAdmin.refreshMenu) top.PearAdmin.refreshMenu();
                            layer.msg('已禁用应用，正在继续升级', {icon:1, time:1200}, function() {
                                proceed();
                            });
                        } else {
                            layer.msg(res.message || '禁用失败', {icon:2});
                        }
                    }).fail(function() {
                        layer.close(disIdx);
                        layer.msg('禁用请求失败，请稍后重试', {icon:2});
                    });
                });
                return;
            }
            proceed();
        }, function() {
            layer.close(loadIdx);
            layer.msg('获取更新信息失败，请检查网络连接', {icon:2});
        });
    };

    // 升级版本选择弹窗（样式与已安装应用页一致）
    // 2.1.192：版本列表按版本号从新到旧排列——最新版本置顶并默认选中，其它旧版本默认收起
    function showMarketUpgradeDialog(appId, appName, currentVersion, availableVersions) {
        var sortedVersions = availableVersions.slice().sort(function(a, b) {
            return compareVersions(b.version, a.version);
        });
        var latestVersion = sortedVersions.length ? sortedVersions[0] : null;
        var olderVersions = sortedVersions.slice(1);

        var renderUpgradeOption = function(v, label, checked) {
            return '<div style="padding:8px 0;border-bottom:1px solid #f0f0f0;">'
                + '<input type="radio" name="upgrade_version" value="' + v.version + '" title="v' + v.version + ' ' + label + '" ' + (checked ? 'checked' : '') + '>'
                + '<div style="padding-left:24px;color:#999;font-size:12px;margin-top:4px;">' + (v.changelog || '无更新日志') + '</div>'
                + '</div>';
        };

        var radioHtml = '<div style="padding:15px;">'
            + '<div style="margin-bottom:10px;color:#666;">当前版本：<strong style="color:#333;">v' + currentVersion + '</strong></div>'
            + '<div style="margin-bottom:12px;padding:8px 12px;background:#fff8e1;border-left:3px solid #ff9800;color:#e65100;font-size:13px;">'
            + '<i class="fa fa-exclamation-triangle"></i> 升级前请先使用「备份」功能备份应用，以防升级失败可恢复'
            + '</div>'
            + '<form class="layui-form" id="marketUpgradeVersionForm">';

        // 最新版本置顶、默认选中
        if (latestVersion) {
            radioHtml += renderUpgradeOption(latestVersion, '（最新版本）', true);
        }
        // 其它版本默认收起，点击折叠条展开/收起（仍从新到旧；最末一条即「下一小步」标单步升级推荐）
        if (olderVersions.length) {
            radioHtml += '<div class="upgrade-older-toggle" data-upgrade-older-toggle role="button" tabindex="0" aria-expanded="false">'
                + '<span>其它版本（' + olderVersions.length + ' 个）</span><i class="fa fa-angle-down" aria-hidden="true"></i>'
                + '</div>'
                + '<div class="upgrade-older-list" data-upgrade-older-list style="display:none;max-height:300px;overflow-y:auto;">';
            olderVersions.forEach(function(v, idx) {
                var label = idx === olderVersions.length - 1 ? '（单步升级，推荐）' : '（跳跃升级）';
                radioHtml += renderUpgradeOption(v, label, false);
            });
            radioHtml += '</div>';
        }

        // 追加「一键升级到最新版」单选选项（逐级自动升级）
        radioHtml += '<div style="padding:8px 0;border-bottom:1px solid #f0f0f0;">'
            + '<input type="radio" name="upgrade_version" value="__auto__" title="一键升级到最新版">'
            + '<i class="fa fa-question-circle" id="marketAutoUpgradeTip" style="color:#999;cursor:pointer;margin-left:4px;"></i>'
            + '</div>';

        radioHtml += '</form></div>';

        layer.open({
            type: 1,
            title: '升级「' + appName + '」',
            area: ['500px', '450px'],
            content: radioHtml,
            btn: ['我已备份，确认升级', '取消'],
            success: function(layero) {
                layui.form.render('radio');
                layero.find('#marketAutoUpgradeTip').off('mouseenter').on('mouseenter', function() {
                    layer.tips('按版本自动升级到最新（逐级升级，任一步失败即停止）！', this, {tips: [1, '#666']});
                });
                // 2.1.192：「其它版本」折叠条——点击展开/收起旧版本列表
                layero.find('[data-upgrade-older-toggle]').off('click').on('click', function() {
                    var $toggle = $(this);
                    var $list = $toggle.next('[data-upgrade-older-list]');
                    if (!$list.length) return;
                    var expand = !$list.is(':visible');
                    $list.toggle(expand);
                    $toggle.toggleClass('is-open', expand).attr('aria-expanded', expand ? 'true' : 'false');
                });
            },
            btn1: function(idx) {
                var targetVersion = $('input[name="upgrade_version"]:checked').val();
                if (!targetVersion) {
                    layer.msg('请选择升级版本', {icon:2});
                    return;
                }
                layer.close(idx);
                if (targetVersion === '__auto__') {
                    // 一键升级到最新版：逐级自动升级
                    runMarketAutoUpgradeStep(appId, availableVersions, 0, appName);
                } else {
                    doMarketUpgrade(appId, targetVersion, appName);
                }
            }
        });
    }

    // 分步下载指定版本市场包（升级场景）：与安装下载同通道，但带 version 参数，
    // 包落缓存为 {appId}-{version}.zip，供升级接口命中直接安装。
    // reject 且 err.fallback=true 表示市场端不支持 Range 分步，由调用方回退整体下载
    function marketStepDownloadVersion(appId, $layero, version) {
        return postMarketStep('/api/admin/market/install/' + appId + '/prepare-download', {version: version})
        .then(function(res) {
            if (res.code !== undefined && res.success === undefined) throw stepError(res);
            if (!res.success) throw stepError(res);
            if (res.ready) {
                // 本地已有有效完整包：直接复用（进度条满格）
                updateInstallProgress($layero, res.total || 1, res.total || 1);
                return;
            }
            if (!res.range) {
                var err = new Error(res.message || '市场端不支持分步下载');
                err.fallback = true;
                throw err;
            }
            var total = Number(res.total);
            if (!isFinite(total) || total <= 0) throw new Error('无法获取应用包大小，请重试');
            var chunkSize = Number(res.chunk_size);
            if (!isFinite(chunkSize) || chunkSize <= 0 || chunkSize > 8 * 1048576) chunkSize = 2 * 1048576;
            var downloaded = Number(res.downloaded);
            if (!isFinite(downloaded) || downloaded < 0) downloaded = 0;
            // 刷新后重入：断点位置立即渲染，再从断点字节继续
            updateInstallProgress($layero, Math.min(downloaded, total), total);
            return chunkedMarketDownload(appId, $layero, {
                total: total, downloaded: Math.min(downloaded, total), chunkSize: chunkSize, version: version
            });
        });
    }

    // 单步升级核心：四阶段进度层实时显示进度（分步下载升级包 → 调用升级接口安装）。
    // 分步下载失败或不支持时回退升级接口整体下载（后端下载，行为与改造前一致）。
    // 返回 Promise：resolve=升级完成；reject=失败（进度层已关闭，错误带 payload 时可取后端响应）
    function marketUpgradeOnce(appId, targetVersion, appName) {
        return new Promise(function(resolve, reject) {
            var progressLayero = null;
            var progressIndex = openInstallProgressLayer(appName || '此应用', function(layero) { progressLayero = layero; }, '升级');
            setProgressStage(progressLayero, 'download');
            var runUpgradeApi = function() {
                // 升级无依赖预检环节，检查阶段直接视为完成
                setProgressStage(progressLayero, 'install');
                $.post('/api/admin/apps/' + appId + '/upgrade?version=' + encodeURIComponent(targetVersion), function(res) {
                    if (res.code !== 0) {
                        layer.close(progressIndex);
                        reject(stepError(res, '升级失败'));
                        return;
                    }
                    setProgressStage(progressLayero, 'done');
                    setTimeout(function() {
                        layer.close(progressIndex);
                        resolve();
                    }, 700);
                }).fail(function() {
                    layer.close(progressIndex);
                    reject(new Error('升级失败，请检查网络连接'));
                });
            };
            marketStepDownloadVersion(appId, progressLayero, targetVersion)
            .then(runUpgradeApi)
            .catch(function() {
                // 分步下载失败/不支持 Range：回退升级接口整体下载
                runUpgradeApi();
            });
        });
    }

    // 执行升级（下载升级包并安装）：四阶段进度层实时显示下载与安装进度
    function doMarketUpgrade(appId, targetVersion, appName) {
        marketUpgradeOnce(appId, targetVersion, appName)
        .then(function() {
            clearPendingUpdate(appId);
            layer.msg('升级成功，当前版本：v' + targetVersion, {icon:1}, function() {
                promptEnableAfterUpgrade(appId);
            });
        })
        .catch(function(error) {
            layer.msg(error.message || '升级失败', {icon:2});
        });
    }

    // 一键升级到最新版：从当前版本逐级升级，任一步失败即停止并报错；每步显示实时进度层
    function runMarketAutoUpgradeStep(appId, versions, step, appName) {
        if (step >= versions.length) {
            clearPendingUpdate(appId);
            layer.msg('已升级到最新版本', {icon:1}, function() {
                promptEnableAfterUpgrade(appId);
            });
            return;
        }
        var targetVersion = versions[step].version;
        marketUpgradeOnce(appId, targetVersion, appName)
        .then(function() {
            // 本步成功，继续下一步
            runMarketAutoUpgradeStep(appId, versions, step + 1, appName);
        })
        .catch(function(error) {
            var res = error && error.payload;
            if (res && res.code === 50010 && (res.message || '').indexOf('没有可用的更新') !== -1) {
                // 已升级到最新版，后端提示无可用更新，视为升级完成
                clearPendingUpdate(appId);
                layer.msg('已升级到最新版本', {icon:1}, function() {
                    promptEnableAfterUpgrade(appId);
                });
                return;
            }
            // 任一步失败即停止并报错
            layer.msg('自动升级在第 ' + (step + 1) + ' 步（v' + targetVersion + '）失败：' + (error.message || '未知错误'), {icon:2});
        });
    }

    window.installFromMarket = function(appId, appName) {
        appName = appName || '此应用';
        layer.confirm('确定要安装「' + appName + '」应用吗？', {icon:3}, function(idx) {
            layer.close(idx);
            openParentMenuDialog(appId, appName);
        });
    };

    // 各终端菜单的中文名称
    var INSTALL_TERMINAL_LABELS = {admin: '后台', user: '用户端', home: '前端'};

    // 打开菜单安装位置选择弹窗：不再预下载应用包（原 prepare 链路在未确认安装前就整包下载，
    // 取消安装白白浪费流量与等待）；远程应用清单在包内无法预知声明终端，直接展示全部三终端
    // 选择器，安装时按清单声明生效、未声明终端的挂载自动忽略
    window.openParentMenuDialog = function(appId, appName) {
        openMenuSelectDialog(appId, appName, ['admin', 'user', 'home']);
    };

    // 按终端动态构建菜单安装位置选择弹窗
    function openMenuSelectDialog(appId, appName, terminals) {
        var contentHtml = '<div style="padding:20px;">';
        $.each(terminals, function(i, terminal) {
            contentHtml += '<div style="margin-bottom:12px;">'
                + '<div style="margin-bottom:6px;font-size:13px;color:#666;">请选择「' + appName + '」' + (INSTALL_TERMINAL_LABELS[terminal] || terminal) + '菜单安装到哪个顶级菜单下：</div>'
                + '<select id="dlgParentMenuSelect_' + terminal + '" class="layui-input" style="height:38px;">'
                + '<option value="">加载中...</option>'
                + '</select>'
                + '</div>';
        });
        contentHtml += '<div style="font-size:12px;color:#999;">不选择则安装为独立顶级菜单；应用实际未声明的终端挂载将被自动忽略</div>'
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
                                options += '<option value="' + menu.id + '">' + menu.name + '</option>';
                            });
                            layero.find('#dlgParentMenuSelect_' + terminal).html(options);
                        },
                        error: function() {
                            layero.find('#dlgParentMenuSelect_' + terminal).html('<option value="">安装为独立顶级菜单</option>');
                        }
                    });
                });

                // 只关自身：依赖列表模式下列表弹窗保持打开，不能用 closeAll 一并关闭
                var selfIndex = layero.attr('id').replace('layui-layer', '');

                layero.find('#dlgBtnCancelInstall').on('click', function() {
                    layer.close(selfIndex);
                });

                layero.find('#dlgBtnDoInstall').on('click', function() {
                    var parentMenuIds = {};
                    $.each(terminals, function(i, terminal) {
                        var val = layero.find('#dlgParentMenuSelect_' + terminal).val();
                        if (val) parentMenuIds[terminal] = val;
                    });
                    layer.close(selfIndex);
                    doInstallApp(appId, appName, parentMenuIds);
                });
            }
        });
    }

    // 2.1.164 安装进度可视化：四阶段层（下载应用包/检查依赖应用/执行安装/安装完成）+ 真实下载进度条
    // verb 区分「安装/升级」，决定标题与阶段文案（升级场景由 setProgressStage 从 layero data 读取）
    function openInstallProgressLayer(appName, onReady, verb) {
        verb = verb || '安装';
        var labels = verb === '升级'
            ? {download: '下载升级包', check: '检查依赖应用', install: '执行升级', done: '升级完成'}
            : {download: '下载应用包', check: '检查依赖应用', install: '执行安装', done: '安装完成'};
        var icons = {download: 'fa-cloud-download', check: 'fa-shield', install: 'fa-cog', done: 'fa-check-circle'};
        var stagesHtml = ['download', 'check', 'install', 'done'].map(function(stage) {
            return '<div class="install-progress-stage" data-install-stage="' + stage + '">'
                + '<i class="fa ' + icons[stage] + '"></i><span>' + labels[stage] + '</span></div>';
        }).join('');
        return layer.open({
            type: 1,
            title: '正在' + verb + '「' + appName + '」',
            area: ['500px', 'auto'],
            closeBtn: 0,
            content: '<div style="padding:18px 20px;">'
                + '<div class="install-progress-stages">' + stagesHtml + '</div>'
                + '<div class="install-progress-bar"><div class="install-progress-fill"></div>'
                + '<span class="install-progress-text"></span></div>'
                + '</div>',
            success: function(layero) {
                layero.data('installVerb', verb);
                if (onReady) onReady(layero);
            }
        });
    }

    function setProgressStage($layero, stage) {
        var target = $layero.find('[data-install-stage="' + stage + '"]');
        if (!target.length) return;
        var index = $layero.find('[data-install-stage]').index(target);
        $layero.find('[data-install-stage]').each(function(i) {
            $(this).toggleClass('is-active', i === index).toggleClass('is-done', i < index);
        });
        if (stage !== 'download') {
            // 非下载阶段没有字节进度：用不确定进度条 + 阶段文案，
            // 不能沿用 updateInstallProgress(0,0) 的「准备下载…」
            var verb = $layero.data('installVerb') || '安装';
            var bar = $layero.find('.install-progress-bar');
            var fill = $layero.find('.install-progress-fill');
            var text = $layero.find('.install-progress-text');
            bar.addClass('is-indeterminate');
            fill.css({width: '40%', left: '-40%'});
            var stageHints = {check: '正在检查依赖应用…', install: '正在' + verb + '…', done: verb + '完成'};
            text.text(stageHints[stage] || '处理中…');
        }
    }

    function updateInstallProgress($layero, downloaded, total) {
        var bar = $layero.find('.install-progress-bar');
        var fill = $layero.find('.install-progress-fill');
        var text = $layero.find('.install-progress-text');
        function fmt(size) {
            if (size >= 1048576) return (size/1048576).toFixed(1) + ' MB';
            if (size >= 1024) return (size/1024).toFixed(0) + ' KB';
            return size + ' B';
        }
        if (total > 0) {
            var percent = Math.min(100, Math.floor(downloaded / total * 100));
            bar.removeClass('is-indeterminate');
            fill.css({width: percent + '%', left: '0'});
            text.text(percent + '%（' + fmt(downloaded) + ' / ' + fmt(total) + '）');
        } else {
            bar.addClass('is-indeterminate');
            fill.css({width: '40%', left: '-40%'});
            text.text(downloaded > 0 ? fmt(downloaded) : '准备下载…');
        }
    }

    // 流式读取市场包下载进度（NDJSON 行）：fetch reader 逐行解析，真实字节进度驱动进度条
    // 断点续传改造后作为回退通道：仅当市场端不支持 Range 分步下载时使用
    function streamMarketDownloadLegacy(appId, $layero) {
        return fetch('/api/admin/market/install/' + appId + '/download-stream', {
            headers: {'Accept': 'application/x-ndjson', 'X-CSRF-TOKEN': '{{ csrf_token() }}'}
        }).then(function(response) {
            return response.text().then(function(text) {
                var payloads = [];
                text.split('\n').forEach(function(line) {
                    line = line.trim();
                    if (!line) return;
                    try { payloads.push(JSON.parse(line)); } catch (e) {}
                });
                // 购买校验等普通 JSON 错误响应（非 NDJSON）：按业务错误抛出
                if (payloads.length === 1 && payloads[0].code !== undefined) {
                    var err = new Error(payloads[0].message || '应用包下载失败');
                    err.payload = payloads[0];
                    throw err;
                }
                var downloadError = null;
                payloads.forEach(function(item) {
                    if (item.type === 'progress') updateInstallProgress($layero, item.downloaded || 0, item.total || 0);
                    else if (item.type === 'cached') updateInstallProgress($layero, item.total || 0, item.total || 0);
                    else if (item.type === 'error') downloadError = new Error(item.message || '应用包下载失败');
                });
                if (downloadError) throw downloadError;
            });
        });
    }

    // ===== 市场包分步下载（断点续传）：prepare → chunk 循环 → finish =====
    // 分步接口响应为 {success:...} 顶层结构；购买校验错误为 {code:...} 形态，据此区分
    function postMarketStep(url, data) {
        return new Promise(function(resolve, reject) {
            $.ajax({
                url: url, type: 'POST', data: data, dataType: 'json',
                success: function(res) { resolve(res); },
                error: function(xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) || ('请求失败（HTTP ' + xhr.status + '）');
                    reject(new Error(msg));
                }
            });
        });
    }

    function stepError(res, fallbackMsg) {
        var err = new Error(res.message || fallbackMsg || '应用包下载失败');
        err.payload = res;
        return err;
    }

    // 分片下载主循环（async/await 扁平结构）：单片失败退避重试 3 次，
    // 断点失配（远端包变更被清零）自动从头重来，重试以服务端返回的实际断点继续
    async function chunkedMarketDownload(appId, $layero, state) {
        var retry = 0;
        var delay = 1000;
        var chunkUrl = '/api/admin/market/install/' + appId + '/download-chunk';
        var finishUrl = '/api/admin/market/install/' + appId + '/finish-download';
        // version 透传（升级场景下载指定版本缓存包）；空值时后端净化为 latest，与原行为一致
        var versionData = state.version ? {version: state.version} : {};

        while (true) {
            if (state.downloaded >= state.total) {
                var fin = await postMarketStep(finishUrl, versionData);
                if (fin.code !== undefined && fin.success === undefined) throw stepError(fin);
                if (fin.success) return;
                if (fin.resync) {
                    // 包损坏已由服务端清除缓存:从头重下
                    state.downloaded = 0;
                    retry = 0; delay = 1000;
                    updateInstallProgress($layero, 0, state.total);
                    continue;
                }
                if (typeof fin.downloaded === 'number' && isFinite(fin.downloaded) && fin.downloaded > state.downloaded) {
                    state.downloaded = fin.downloaded;
                }
                throw stepError(fin, '应用包校验失败');
            }
            try {
                var r = await postMarketStep(chunkUrl, {
                    offset: state.downloaded,
                    length: Math.min(state.chunkSize, state.total - state.downloaded),
                    total: state.total,
                    version: state.version || ''
                });
                if (r.code !== undefined && r.success === undefined) throw stepError(r);
                if (!r.success) {
                    if (r.resync) {
                        state.downloaded = 0;
                        retry = 0; delay = 1000;
                        updateInstallProgress($layero, 0, state.total);
                        continue;
                    }
                    // 网络中断留下的部分数据已落盘:以服务端返回的实际断点继续,不浪费已下载字节
                    if (typeof r.downloaded === 'number' && isFinite(r.downloaded) && r.downloaded > state.downloaded) {
                        state.downloaded = r.downloaded;
                    }
                    var err = stepError(r);
                    if (r.http_code === 429) err.retryDelay = 5000;
                    throw err;
                }
                state.downloaded = r.downloaded;
                retry = 0; delay = 1000;
                updateInstallProgress($layero, state.downloaded, state.total);
            } catch (err) {
                retry++;
                if (retry > 3) {
                    var percent = state.total > 0 ? Math.floor(state.downloaded / state.total * 100) : 0;
                    throw new Error((err && err.message ? err.message : '下载失败')
                        + '；已下载 ' + percent + '%，重试将从断点继续');
                }
                await new Promise(function(res2) { setTimeout(res2, (err && err.retryDelay) ? err.retryDelay * retry : delay); });
                delay *= 2;
            }
        }
    }

    // 市场包下载入口：优先分步断点续传，旧版市场端（不支持 Range）回退流式下载
    function streamMarketDownload(appId, $layero) {
        return postMarketStep('/api/admin/market/install/' + appId + '/prepare-download', {})
        .then(function(res) {
            if (res.code !== undefined && res.success === undefined) throw stepError(res);
            if (!res.success) throw stepError(res);
            if (res.ready) {
                // 本地已有有效完整包:直接复用(进度条满格)
                updateInstallProgress($layero, res.total || 1, res.total || 1);
                return;
            }
            if (!res.range) return streamMarketDownloadLegacy(appId, $layero);

            var total = Number(res.total);
            if (!isFinite(total) || total <= 0) throw new Error('无法获取应用包大小，请重试');
            var chunkSize = Number(res.chunk_size);
            if (!isFinite(chunkSize) || chunkSize <= 0 || chunkSize > 8 * 1048576) chunkSize = 2 * 1048576;
            var downloaded = Number(res.downloaded);
            if (!isFinite(downloaded) || downloaded < 0) downloaded = 0;
            // 刷新后重入:断点位置立即渲染,再从断点字节继续
            updateInstallProgress($layero, Math.min(downloaded, total), total);
            return chunkedMarketDownload(appId, $layero, {total: total, downloaded: Math.min(downloaded, total), chunkSize: chunkSize});
        });
    }

    // 执行安装请求（2.1.164 起分步驱动：流式下载 → 依赖预检 → 安装，失败弹窗接依赖按钮链路）
    window.doInstallApp = function(appId, appName, parentMenuIds) {
        var progressLayero = null;
        var progressIndex = openInstallProgressLayer(appName, function(layero) { progressLayero = layero; });
        var failedApp = {appId: appId, appName: appName};
        setProgressStage(progressLayero, 'download');
        streamMarketDownload(appId, progressLayero)
            .then(function() {
                // 阶段二：安装前依赖预检（复用缓存包内 manifest），失败即弹依赖引导，不浪费安装步骤
                setProgressStage(progressLayero, 'check');
                return new Promise(function(resolve, reject) {
                    $.ajax({
                        url: '/api/admin/market/install/' + appId + '/check-dependencies',
                        type: 'POST',
                        dataType: 'json',
                        success: function(res) {
                            if (res.code === 0) { resolve(); return; }
                            var err = new Error(res.message || '依赖检查失败');
                            err.payload = res;
                            reject(err);
                        },
                        error: function() { reject(new Error('依赖检查失败，请检查网络连接')); }
                    });
                });
            })
            .then(function() {
                // 阶段三：执行安装（应用包已在缓存，接口内直接安装）
                setProgressStage(progressLayero, 'install');
                return new Promise(function(resolve, reject) {
                    $.post('/api/admin/market/install/' + appId, {parent_menu_ids: parentMenuIds || {}}, function(res) {
                        if (res.code === 0) { resolve(res); return; }
                        var err = new Error(res.message || '安装失败');
                        err.payload = res;
                        reject(err);
                    }).fail(function() { reject(new Error('安装失败，请检查网络连接')); });
                });
            })
            .then(function() {
                // 阶段四：安装完成（停留片刻让用户感知）
                setProgressStage(progressLayero, 'done');
                return new Promise(function(resolve) { setTimeout(resolve, 700); });
            })
            .then(function() {
                layer.close(progressIndex);
                layer.msg('安装成功', {icon:1});
                // 重新拉取已安装应用列表，获取真实版本号，避免误判为可更新
                $.get('/api/admin/apps', function(res2) {
                    installedApps = {};
                    if (res2.code === 0) {
                        (res2.data || []).forEach(function(app) {
                            installedApps[app.app_id.toLowerCase()] = app.version;
                        });
                    }
                    loadMarketApps(currentPage);
                });
                // 若本次为新安装（处于"已安装未启用"状态），询问是否现在启用
                promptEnableAfterInstall(appId);
                // 依赖列表模式下更新该依赖的行状态（名称后 ✔、按钮变已安装），全部装完自动回原应用
                notifyDependencyInstalled(appId);
                // 依赖链路闭环：本次安装是作为依赖被发起的，装完后自动回到触发它的原应用继续安装（套娃）
                if (dependencyReturnStack.length) {
                    reopenAfterDependencyResolved(dependencyReturnStack.pop());
                }
            })
            .catch(function(error) {
                layer.close(progressIndex);
                if (error.payload) {
                    showErrorDialog(error.payload.message || '安装失败', {code: error.payload.code, data: error.payload.data, failedApp: failedApp});
                } else {
                    showErrorDialog(error.message || '安装失败，请检查网络连接');
                }
            });
    };

    window.showAppDetail = function(appId) {
        var loadIdx = layer.load(2);
        $.get('/api/admin/market/apps/'+appId, function(res) {
            layer.close(loadIdx);
            if (res.code !== 0 || !res.data) {
                layer.msg(res.message || '获取应用详情失败', {icon:2});
                return;
            }
            var app = res.data;
            var appIdLower = (app.app_id || '').toLowerCase();
            var isInstalled = installedApps[appIdLower] !== undefined;
            var hasUpdate = isInstalled && installedApps[appIdLower] !== app.latest_version;
            var color = iconColors[0];

            var html = '<div style="padding:15px 15px; height:100%; box-sizing:border-box; display:flex; flex-direction:column;">';

            html += '<div style="flex:1; overflow-y:auto; min-height:0; padding-right:6px;">';

            html += '<div class="app-detail-header">';
            html += '<div class="app-detail-icon">' + (app.icon ? '<img src="'+resolveIconUrl(app.icon)+'" style="width:100%;height:100%;object-fit:cover;border-radius:14px;" onerror="this.style.display=\'none\';this.nextElementSibling||(this.parentNode.innerHTML+=\'<i class=\\\'fa fa-puzzle-piece\\\'></i>\');">' : '<i class="fa fa-puzzle-piece"></i>') + '</div>';
            html += '<div style="flex:1;">';
            html += '<div class="app-detail-title" style="display:flex;align-items:center;justify-content:space-between;gap:12px;"><span>'+app.name+'</span>'+(app.forum_url ? '<a href="'+app.forum_url+'" target="_blank" rel="noopener noreferrer" style="font-size:14px;font-weight:normal;color:#1e9fff;text-decoration:none;">论坛讨论</a>' : '')+'</div>';
            html += '<div class="app-detail-author">by '+(app.author_url ? '<a href="'+app.author_url+'" target="_blank">'+app.author+'</a>' : app.author)+'</div>';
            html += '</div></div>';

            html += '<div class="app-detail-section">';
            html += '<div class="app-detail-section-title">基本信息</div>';
            html += '<div class="app-detail-meta">';
            if (app.category) {
                html += '<div class="app-detail-meta-item"><span class="label">分类：</span><span class="value">'+app.category.name+'</span></div>';
            }
            html += '<div class="app-detail-meta-item"><span class="label">最新版本：</span><span class="value">v'+app.latest_version+'</span></div>';
            html += '<div class="app-detail-meta-item"><span class="label">价格：</span><span class="value '+(app.price > 0 ? 'paid' : 'free')+'">'+(app.price > 0 ? '¥'+parseFloat(app.price).toFixed(2) : '免费')+'</span></div>';
            html += '<div class="app-detail-meta-item"><span class="label">评分：</span><span class="value rating">★'+(app.rating != null ? parseFloat(app.rating).toFixed(1) : '-')+'</span></div>';
            html += '<div class="app-detail-meta-item"><span class="label">下载量：</span><span class="value">'+(app.downloads||0)+'</span></div>';
            html += '<div class="app-detail-meta-item"><span class="label">访问量：</span><span class="value">'+(app.view_count||0)+'</span></div>';
            if (isInstalled) {
                html += '<div class="app-detail-meta-item"><span class="label">本地版本：</span><span class="value" style="color:#4caf50;">v'+installedApps[appIdLower]+'</span></div>';
            }
            html += '</div></div>';

            if (app.cmspro_require) {
                html += '<div class="app-detail-section">';
                html += '<div class="app-detail-section-title">系统要求</div>';
                html += '<div class="app-detail-require"><span>CmsPro ≥ '+app.cmspro_require+'</span></div>';
                html += '</div>';
            }

            if (app.description) {
                html += '<div class="app-detail-section">';
                html += '<div class="app-detail-section-title">应用介绍</div>';
                html += '<div class="app-detail-desc">'+app.description+'</div>';
                html += '</div>';
            }

            // 应用截图：分组展示 + 版本切换（与前台应用详情一致）
            // 向下兼容：优先取分组结构字段，旧服务端无分组字段时回退平铺 URL 数组
            var appScreenshots = normalizeGroupsData(app.screenshots_groups || app.screenshots);
            var versionScreenshotsMap = {};
            var versionList = [];
            (app.versions || []).forEach(function(v) {
                versionList.push({ version: v.version, createTime: v.create_time || '' });
                var shots = normalizeGroupsData(v.screenshots_groups || v.screenshots);
                if (shots.length > 0) versionScreenshotsMap[v.version] = shots;
            });
            // 服务端旧数据可能未按创建时间降序返回，前端统一排序（最新在前），截图回溯依赖此顺序
            versionList.sort(function(a, b) { return (b.createTime || '').localeCompare(a.createTime || ''); });
            var allVersions = versionList.map(function(item) { return item.version; });
            var hasVersionShots = allVersions.some(function(ver) {
                return versionScreenshotsMap[ver] && versionScreenshotsMap[ver].length > 0;
            });
            if (appScreenshots.length > 0 || hasVersionShots) {
                html += '<div class="app-detail-section" id="screenshotSection">';
                html += '<div class="app-detail-section-title" style="display:flex;align-items:center;justify-content:space-between;gap:8px;">';
                html += '<span style=" width: 100px; ">应用截图</span>';
                html += '<span style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;justify-content:flex-end;font-weight:normal;">';
                html += '<span id="screenshotGroupTabs" style="display:none;gap:6px;flex-wrap:wrap;"></span>';
                html += '<select id="screenshotVersionSelect" class="screenshot-version-select" style="display:none;"></select>';
                html += '</span></div>';
                html += '<div class="app-detail-screenshots" id="screenshotContainer"></div>';
                html += '</div>';
                var shotPayload = {
                    appScreenshots: appScreenshots,
                    versionScreenshotsMap: versionScreenshotsMap,
                    allVersions: allVersions,
                    latestVer: app.latest_version || ''
                };
                // 转义 "<" 防止分组名中含脚本结束标签提前截断内联脚本（XSS 防护）
                var shotJson = JSON.stringify(shotPayload).replace(/</g, '\\u003c');
                html += '<script>window.renderMarketScreenshots && window.renderMarketScreenshots(' + shotJson + ');<\/script>';
            }

            if (app.versions && app.versions.length > 0) {
                html += '<div class="app-detail-section">';
                html += '<div class="app-detail-section-title">版本记录</div>';
                html += '<table class="app-detail-versions"><thead><tr><th>版本</th><th>更新说明</th><th>大小</th><th>发布时间</th></tr></thead><tbody>';
                (app.versions || []).forEach(function(v) {
                    html += '<tr>';
                    html += '<td>v'+v.version+'</td>';
                    html += '<td>'+(v.changelog||'-')+'</td>';
                    html += '<td>'+(v.package_size ? (v.package_size/1024).toFixed(1)+'KB' : '-')+'</td>';
                    html += '<td>'+(v.create_time||'-')+'</td>';
                    html += '</tr>';
                });
                html += '</tbody></table></div>';
            }

            html += '</div>'; // 关闭滚动容器

            html += '<div class="app-detail-footer">';
            if (hasUpdate) {
                html += '<button class="layui-btn layui-btn-warm" onclick="layer.closeAll();setTimeout(function(){upgradeFromMarket(\''+app.app_id+'\', \''+app.name.replace(/'/g, "\\'")+'\')},150);">更新</button>';
            } else if (isInstalled) {
                html += '<button class="layui-btn layui-btn-disabled">已安装</button>';
            } else if (parseFloat(app.price) > 0) {
                if (purchasedApps[appIdLower]) {
                    html += '<button class="layui-btn" onclick="layer.closeAll();setTimeout(function(){installFromMarket(\''+app.app_id+'\', \''+app.name.replace(/'/g, "\\'")+'\')},150);">安装</button>';
                } else {
                    html += '<button class="layui-btn layui-btn-normal" onclick="layer.closeAll();setTimeout(function(){purchaseApp(\''+app.app_id+'\', '+parseFloat(app.price).toFixed(2)+')},150);">¥'+parseFloat(app.price).toFixed(2)+' 购买安装</button>';
                }
            } else {
                html += '<button class="layui-btn" onclick="layer.closeAll();setTimeout(function(){installFromMarket(\''+app.app_id+'\', \''+app.name.replace(/'/g, "\\'")+'\')},150);">安装</button>';
            }
            html += '<button class="layui-btn layui-btn-primary" onclick="layer.closeAll()">关闭</button>';
            html += '</div>';

            html += '</div>';

            layer.open({
                type: 1,
                title: '应用详情',
                area: ['620px', '520px'],
                maxmin: true,
                shadeClose: true,
                skin: 'app-detail-layer',
                content: html
            });
        }).fail(function() {
            layer.close(loadIdx);
            layer.msg('获取应用详情失败，请检查网络连接', {icon:2});
        });
    };

    window.purchaseApp = function(appId, price) {
        layer.open({
            type: 1,
            title: '购买应用 - ¥' + price.toFixed(2),
            area: ['420px', '440px'],
            content: '<div style="padding:20px;" id="purchasePanel">'
                + '<div style="margin-bottom:15px;">请选择支付方式：</div>'
                + '<div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:15px;" id="payMethodBtns">'
                + '<button class="layui-btn" onclick="doPurchase(\''+appId+'\',\'wechat\')"><i class="fa fa-wechat"></i> 微信支付</button>'
                + '<button class="layui-btn layui-btn-normal" onclick="doPurchase(\''+appId+'\',\'alipay\')"><i class="fa fa-alipay"></i> 支付宝</button>'
                + '</div>'
                + '<div id="payQrCode" style="display:none;text-align:center;">'
                + '<div id="qrCodeContainer" style="display:inline-block;padding:10px;background:#fff;border:1px solid #e6e6e6;border-radius:8px;"></div>'
                + '<p id="payPriceText" style="font-size:16px;font-weight:600;color:#e74c3c;margin-top:12px;"></p>'
                + '<p style="font-size:13px;color:#666;margin-top:6px;">请使用<span id="payChannelName">手机</span>扫描二维码完成支付</p>'
                + '<p id="countdownText" style="font-size:12px;color:#999;margin-top:6px;"></p>'
                + '</div>'
                + '</div>',
            end: function() { 
                if (window.purchasePollTimer) clearInterval(window.purchasePollTimer);
                window.purchaseInProgress = false; 
            }
        });
    };

    window.doPurchase = function(appId, channel) {
        // 防重入：防止双击或重复点击导致多个倒计时定时器冲突
        if (window.purchaseInProgress) {
            layer.msg('正在处理中，请稍候...', {icon: 16, time: 1500});
            return;
        }
        window.purchaseInProgress = true;

        var loadIdx2 = layer.load(2);
        $('#payMethodBtns').hide();
        
        $.ajax({
            url: '/api/admin/market/purchase/create',
            type: 'POST',
            data: {
                app_id: appId,
                channel: channel
            },
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/x-www-form-urlencoded',
                'Accept': 'application/json'
            },
            timeout: 30000,
            beforeSend: function(xhr) {
                layer.msg('正在创建订单...', {icon: 16, time: 0});
            }
        }).done(function(res) {
            layer.close(loadIdx2);

            if (res.code !== 0) {
                layer.msg('订单创建失败：' + (res.message || '未知错误'), {icon: 2});
                $('#payMethodBtns').show();
                window.purchaseInProgress = false;
                return;
            }
            
            var data = res.data || {};

            if (data.qr_code) {
                $('#payQrCode').show();
                $('#payChannelName').text(channel === 'wechat' ? '微信' : '支付宝');
                $('#payPriceText').text('¥' + parseFloat(data.price || 0).toFixed(2));
                $('#qrCodeContainer').html('');
                new QRCode(document.getElementById('qrCodeContainer'), {
                    text: data.qr_code,
                    width: 200,
                    height: 200,
                    colorDark: '#000000',
                    colorLight: '#ffffff',
                    correctLevel: QRCode.CorrectLevel.M
                });

                // 倒计时 5 分钟
                var remainSec = 300;
                function updateCountdown() {
                    var m = Math.floor(remainSec / 60);
                    var s = remainSec % 60;
                    $('#countdownText').text('有效期剩余 ' + m + ':' + (s < 10 ? '0' : '') + s);
                    remainSec--;
                    if (remainSec < 0) {
                        if (window.purchasePollTimer) clearInterval(window.purchasePollTimer);
                        $('#qrCodeContainer').html('<p style="color:#999;padding:20px;">二维码已过期，请重新下单</p>');
                        $('#countdownText').text('订单已超时');
                        $('#payMethodBtns').show();
                        $('#payQrCode').hide();
                    }
                }
                updateCountdown();
                var cdTimer = setInterval(updateCountdown, 1000);

                pollPurchaseStatus(appId, data.out_trade_no, cdTimer);
            } else if (data.pay_url) {
                window.open(data.pay_url, '_blank');
                pollPurchaseStatus(appId, data.out_trade_no, null);
            } else {
                layer.msg('未获取到支付信息', {icon: 2});
                $('#payMethodBtns').show();
                window.purchaseInProgress = false;
            }
        }).fail(function(xhr, status, error) {
            layer.close(loadIdx2);

            var errorMsg = '创建订单失败';
            if (xhr.status === 0) {
                errorMsg = '网络连接失败，请检查网络连接';
            } else if (xhr.status === 401) {
                errorMsg = '登录已过期，请重新登录';
                setTimeout(function() {
                    top.location.href = '/admin/login';
                }, 1500);
            } else if (xhr.status === 403) {
                errorMsg = '权限不足，无法创建订单';
            } else if (xhr.status === 422) {
                errorMsg = '请求参数不合法';
            } else if (xhr.status === 500) {
                errorMsg = '服务器内部错误';
            } else if (xhr.responseJSON) {
                errorMsg = xhr.responseJSON.message || xhr.responseJSON.error || errorMsg;
            } else if (xhr.responseText) {
                try {
                    var errorData = JSON.parse(xhr.responseText);
                    errorMsg = errorData.message || errorData.error || errorMsg;
                } catch (e) {
                    if (xhr.responseText.length < 500) {
                        errorMsg = xhr.responseText;
                    } else {
                        errorMsg = '服务器返回异常';
                    }
                }
            } else {
                errorMsg = 'HTTP ' + xhr.status + ' 错误';
            }
            
            layer.msg(errorMsg, {icon: 2});
            $('#payMethodBtns').show();
            window.purchaseInProgress = false;
        });
    };

    window.pollPurchaseStatus = function(appId, outTradeNo, cdTimer) {
        var pollCount = 0;
        var pollTimer = setInterval(function() {
            pollCount++;
            if (pollCount > 60) {
                clearInterval(pollTimer);
                if (cdTimer) clearInterval(cdTimer);
                return;
            }
            $.get('/api/admin/market/purchase/status', { out_trade_no: outTradeNo }, function(res) {
                if (res.code === 0 && res.data && res.data.paid) {
                    clearInterval(pollTimer);
                    if (cdTimer) clearInterval(cdTimer);
                    layer.closeAll();
                    layer.msg('购买成功！可前往应用列表安装', {icon: 1, time: 2500});
                    purchasedApps[appId.toLowerCase()] = true;
                    loadMarketApps(currentPage);
                }
            });
        }, 3000);
        window.purchasePollTimer = pollTimer;
    };

    // === 应用截图：分组展示 + 版本切换（与前台应用详情逻辑一致） ===
    var DEFAULT_GROUP_NAME = '默认分组';
    // 当前详情弹窗内可见的截图 URL 列表（预览用）
    window._currentScreenshots = [];

    // 将截图数据归一化为分组结构 [{name, sort, images:[url]}]
    // 向下兼容两种格式：旧纯 URL 数组（归入默认分组）、新分组结构
    window.normalizeGroupsData = function(screenshots) {
        if (!screenshots || !screenshots.length) return [];
        if (typeof screenshots[0] === 'string') {
            return [{ name: DEFAULT_GROUP_NAME, sort: 1, images: screenshots.slice() }];
        }
        return screenshots.map(function(g, i) {
            return {
                name: (g && g.name) ? g.name : DEFAULT_GROUP_NAME,
                sort: (g && g.sort) ? g.sort : (i + 1),
                images: (g && g.images) ? g.images.slice() : []
            };
        }).filter(function(g) { return g.images.length > 0; });
    };

    // 将分组结构平铺为 URL 数组（按分组顺序）
    function flattenGroupImages(groups) {
        var urls = [];
        groups.forEach(function(g) { g.images.forEach(function(u) { urls.push(u); }); });
        return urls;
    }

    // 回溯查找某版本可展示的截图：优先自身，其次向历史版本回溯（从新到旧找最近一个有截图的版本），最后降级应用级截图
    function findScreenshotsForVersion(payload, ver) {
        if (payload.versionScreenshotsMap[ver] && payload.versionScreenshotsMap[ver].length > 0) {
            return payload.versionScreenshotsMap[ver];
        }
        var idx = payload.allVersions.indexOf(ver);
        if (idx < 0) idx = payload.allVersions.length;
        for (var i = idx + 1; i < payload.allVersions.length; i++) {
            var shots = payload.versionScreenshotsMap[payload.allVersions[i]];
            if (shots && shots.length > 0) return shots;
        }
        return payload.appScreenshots;
    }

    // 渲染分组 tab（仅 1 个分组时不显示 tab）
    function renderGroupTabs(groups) {
        var tabWrap = document.getElementById('screenshotGroupTabs');
        if (!tabWrap) return;
        tabWrap.innerHTML = '';
        if (groups.length <= 1) {
            tabWrap.style.display = 'none';
            return;
        }
        var allBtn = document.createElement('button');
        allBtn.className = 'screenshot-group-tab active';
        allBtn.type = 'button';
        allBtn.textContent = '全部';
        allBtn.dataset.group = '__all__';
        allBtn.onclick = function() { switchScreenshotGroup(this, groups); };
        tabWrap.appendChild(allBtn);
        groups.forEach(function(g) {
            var btn = document.createElement('button');
            btn.className = 'screenshot-group-tab';
            btn.type = 'button';
            btn.textContent = g.name;
            btn.dataset.group = g.name;
            btn.onclick = function() { switchScreenshotGroup(this, groups); };
            tabWrap.appendChild(btn);
        });
        tabWrap.style.display = 'inline-flex';
    }

    // 点击分组 tab：切换显示对应分组的截图
    function switchScreenshotGroup(btn, groups) {
        var tabWrap = document.getElementById('screenshotGroupTabs');
        if (tabWrap) {
            tabWrap.querySelectorAll('.screenshot-group-tab').forEach(function(t) { t.classList.remove('active'); });
        }
        btn.classList.add('active');
        if (btn.dataset.group === '__all__') {
            showGroupImages(flattenGroupImages(groups));
        } else {
            var target = groups.find(function(g) { return g.name === btn.dataset.group; });
            showGroupImages(target ? target.images : []);
        }
    }

    // 渲染指定 URL 列表到截图容器，并同步预览数组
    function showGroupImages(urls) {
        var container = document.getElementById('screenshotContainer');
        if (!container) return;
        container.innerHTML = '';
        urls.forEach(function(url, index) {
            var fullSrc = resolveIconUrl(url);
            var img = document.createElement('img');
            img.src = fullSrc;
            img.dataset.index = index;
            img.onclick = function() { previewMarketScreenshots(parseInt(this.dataset.index, 10)); };
            container.appendChild(img);
        });
        window._currentScreenshots = urls.map(function(u) { return resolveIconUrl(u); });
    }

    // 渲染截图区入口：默认展示最新版本截图（含回溯兜底），构建分组 tab 与版本下拉
    window.renderMarketScreenshots = function(payload) {
        // 等待弹窗 DOM 插入后再渲染（layer.open 同步执行此脚本时 DOM 已就绪）
        function render() {
            var container = document.getElementById('screenshotContainer');
            if (!container) return;
            var initial = findScreenshotsForVersion(payload, payload.latestVer);
            renderGroupTabs(initial);
            showGroupImages(flattenGroupImages(initial));

            // 版本下拉（与前台应用详情一致）：仅展示有自有截图的版本；
            // 最旧版本例外——其截图存于应用基本信息中，始终保留
            var selector = document.getElementById('screenshotVersionSelect');
            if (selector && payload.allVersions.length > 0) {
                var hasAppShots = payload.appScreenshots.length > 0;
                payload.allVersions.forEach(function(ver, idx) {
                    var isOldest = idx === payload.allVersions.length - 1;
                    var verShots = payload.versionScreenshotsMap[ver];
                    if ((!verShots || verShots.length === 0) && !(isOldest && hasAppShots)) return;
                    var opt = document.createElement('option');
                    opt.value = ver;
                    opt.textContent = 'v' + ver;
                    if (ver === payload.latestVer) opt.selected = true;
                    selector.appendChild(opt);
                });
                if (selector.options.length > 0) {
                    selector.style.display = '';
                    selector.onchange = function() {
                        var groups = findScreenshotsForVersion(payload, this.value);
                        renderGroupTabs(groups);
                        showGroupImages(flattenGroupImages(groups));
                    };
                }
            }
        }
        // jQuery html() 会在 detached fragment 中同步执行内联脚本，此时弹窗 DOM 尚未插入文档，
        // 需延迟到同步流程结束后渲染，确保 getElementById 能取到容器
        setTimeout(render, 0);
    };

    // 应用截图预览（支持左右切换）
    window.previewMarketScreenshots = function(index) {
        var photos = (window._currentScreenshots || []).map(function(src, i) {
            return { alt: '截图 ' + (i + 1), src: src };
        });
        if (photos.length === 0) return;
        layer.photos({
            photos: { data: photos },
            shade: 0.8,
            anim: 5
        });
    };
});
</script>
</body>
</html>
