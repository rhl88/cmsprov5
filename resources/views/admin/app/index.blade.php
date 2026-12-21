<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>应用管理</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/highlight.js/styles/github-dark.min.css') }}">
    <style>
    .layui-layer-loading .layui-layer-content { white-space: nowrap; }
    .layui-btn+.layui-btn { margin-left: 0px; }
    .bk-type-badge { display:inline-block; padding:2px 8px; border-radius:10px; font-size:12px; font-weight:500; }
    .bk-type-full { background:#e3f2fd; color:#1976d2; }
    .bk-type-data { background:#e8f5e9; color:#4caf50; }
    .bk-type-app { background:#fff3e0; color:#ff9800; }
    .bk-type-import { background:#f3e5f5; color:#9c27b0; }
    .app-card-wrap { display: grid; grid-template-columns: repeat(auto-fill, minmax(380px, 1fr)); gap: 16px; padding: 10px 0; }
    .app-card { background: #fff; border-radius: 8px; border: 1px solid #e6e6e6; padding: 16px 10px; transition: all 0.2s; position: relative; display: flex; flex-direction: column; gap: 10px; height:100%; box-sizing:border-box; }
    .app-card:hover { box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
    .app-card-top { display:flex; gap:14px; align-items:flex-start; }
    .app-card-icon { width: 56px; height:56px; border-radius: 14px; display:flex; align-items:center; justify-content:center; font-size:24px; color:#fff; flex-shrink:0; background:#f0f0f0; overflow:hidden; }
    .app-card-icon img { width:100%;height:100%;object-fit:cover;border-radius:14px; }
    .app-card-body { flex:1; min-width:0; position:relative; }
    .app-card-head { display:flex;flex-direction:column;align-items:flex-start;gap:4px;margin-bottom:6px; }
    .app-card-head-row { display:flex;align-items:center;gap:8px;flex-wrap:nowrap;width:100%; }
    .app-card-name { font-size:16px;font-weight:600;color:#333;flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap; }
    .app-card-help { position:absolute; top:-2px; right:0; width:18px; height:18px; line-height:18px; text-align:center; border-radius:50%; background:#1e9fff; color:#fff !important; font-size:11px; font-weight:bold; cursor:pointer; text-decoration:none; transition:background 0.2s; z-index:2; }
    .app-card-help:hover { background:#0c87eb; color:#fff !important; }
    .app-card-backup-btn { margin-left:auto;font-size:12px;padding:2px 8px;border-radius:4px;cursor:pointer;background:#e3f2fd;color:#1976d2;border:1px solid #bbdefb;transition:all 0.2s; }
    .app-card-backup-btn:hover { background:#1976d2;color:#fff; }
    .app-card-doc-btn { margin-left:auto;font-size:12px;padding:2px 8px;border-radius:4px;cursor:pointer;background:#ede7f6;color:#5e35b1;border:1px solid #d1c4e9;transition:all 0.2s; }
    .app-card-doc-btn:hover { background:#5e35b1;color:#fff; }
    /* ===== 文档弹层 Markdown 正文样式（参考 mddoc Home） ===== */
    .doc-markdown-body h1 { font-size:24px;font-weight:600;border-bottom:2px solid #1890ff;padding-bottom:10px;margin:0 0 20px; }
    .doc-markdown-body h2 { font-size:20px;font-weight:600;border-left:4px solid #1890ff;padding-left:12px;margin:28px 0 16px; }
    .doc-markdown-body h3, .doc-markdown-body h4, .doc-markdown-body h5, .doc-markdown-body h6 { font-weight:600;margin:22px 0 12px; }
    .doc-markdown-body h3 { font-size:17px; }
    .doc-markdown-body h4 { font-size:15px; }
    .doc-markdown-body h5, .doc-markdown-body h6 { font-size:14px; color:#666; }
    .doc-markdown-body p { margin:0 0 16px; line-height:1.8; }
    .doc-markdown-body ul, .doc-markdown-body ol { margin:0 0 16px; padding-left:24px; }
    .doc-markdown-body li { margin-bottom:6px; line-height:1.8; }
    .doc-markdown-body a { color:#1890ff; text-decoration:none; }
    .doc-markdown-body a:hover { color:#096dd9; text-decoration:underline; }
    .doc-markdown-body table { width:100%; border-collapse:collapse; margin:16px 0; font-size:13px; }
    .doc-markdown-body th { background:#e6f7ff; color:#096dd9; font-weight:600; text-align:left; padding:10px 14px; border-bottom:2px solid #1890ff; }
    .doc-markdown-body td { padding:10px 14px; border-bottom:1px solid #e8e8e8; vertical-align:top; }
    .doc-markdown-body tr:last-child td { border-bottom:none; }
    .doc-markdown-body tr:hover td { background:#fafafa; }
    .doc-markdown-body blockquote { margin:16px 0; padding:12px 20px; border-left:4px solid #1890ff; background:#e6f7ff; color:#666; border-radius:0 4px 4px 0; }
    .doc-markdown-body blockquote p { margin:0 0 8px; }
    .doc-markdown-body blockquote p:last-child { margin-bottom:0; }
    .doc-markdown-body hr { border:none; height:1px; background:#e8e8e8; margin:24px 0; }
    .doc-markdown-body pre { background:#0d1117; border-radius:6px; padding:16px 20px; margin:16px 0; overflow:auto; }
    .doc-markdown-body pre code { background:transparent; padding:0; color:#e6edf3; }
    .doc-markdown-body code { font-family:Consolas, Monaco, 'Courier New', monospace; font-size:13px; }
    .doc-markdown-body p code, .doc-markdown-body li code, .doc-markdown-body td code, .doc-markdown-body th code { background:rgba(0,0,0,0.05); padding:2px 6px; border-radius:4px; color:#d73a49; }
    .doc-markdown-body img { max-width:100%; }
    .doc-toc-active { color:#1890ff !important; background:#e6f7ff; border-left:2px solid #1890ff !important; }
    .app-card-version { background:#e8f5e9;color:#4caf50;padding:2px 8px;border-radius:4px;font-size:12px;font-weight:500; }
    .app-card-desc { font-size:13px;color:#999;line-height:1.7;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden; margin-bottom:4px; }
    .app-card-badge { display:inline-block;padding:2px 8px;border-radius:10px;font-size:12px; }
    .app-card-badge.enabled { background:#e8f5e9;color:#4caf50; }
    .app-card-badge.installed { background:#fff3e0;color:#ff9800; }
    .app-card-badge.disabled { background:#fce4ec;color:#f44336; }
    .app-card-system { position: absolute; top: -10px; left: -10px; background: #e3f2fd; color: #1976d2; padding: 2px 3px; border-radius: 8px; font-size: 11px; }    .app-card-actions { display:flex;gap:6px;flex-wrap:nowrap; margin-top:auto; }
    .app-card-update { position: absolute; top: -10px; right: -10px; background: #e3f2fd; color: #1976d2; padding: 2px 3px; border-radius: 8px; font-size: 11px; }    .app-card-actions { display:flex;gap:6px;flex-wrap:nowrap; margin-top:auto; }
    .app-stats { display: flex; gap: 20px; margin-bottom: 20px; padding: 15px 20px; background: #fff; border-radius: 8px; border: 1px solid #e6e6e6; }
    .app-stats-item { font-size: 13px; color: #666; }
    .app-stats-item span { font-weight: 600; color: #333; font-size: 18px; margin-right: 4px; }
    .app-empty { text-align: center; padding: 60px 0; color: #999; }
    .app-empty i { font-size: 48px; margin-bottom: 12px; display: block; }
    .app-upload-zone { border: 2px dashed #d9d9d9; border-radius: 8px; padding: 30px 20px; text-align: center; transition: all 0.3s; cursor: pointer; background: #fafafa; }
    .app-upload-zone:hover, .app-upload-zone.dragover { border-color: #1e9fff; background: #f0f8ff; }
    .app-upload-zone.dragover .app-upload-icon { color: #1e9fff; transform: scale(1.1); }
    .app-upload-icon { font-size: 40px; color: #c0c4cc; margin-bottom: 10px; transition: all 0.3s; }
    .app-upload-text { font-size: 14px; color: #333; margin-bottom: 6px; }
    .app-upload-or { font-size: 12px; color: #999; margin: 8px 0; }
    .app-upload-hint { font-size: 12px; color: #c0c4cc; margin-top: 10px; }
    .app-upload-file { margin-top: 12px; }
    .app-upload-file-info { display: flex; align-items: center; gap: 12px; padding: 12px 15px; background: #f6f8fa; border-radius: 6px; border: 1px solid #e6e6e6; }
    .app-upload-file-detail { flex: 1; }
    .app-upload-file-name { font-size: 13px; color: #333; font-weight: 500; word-break: break-all; }
    .app-upload-file-size { font-size: 12px; color: #999; margin-top: 2px; }
    .app-upload-file-remove { background: none; border: none; color: #999; cursor: pointer; font-size: 16px; padding: 4px 8px; border-radius: 4px; transition: all 0.2s; }
    .app-upload-file-remove:hover { color: #ff5722; background: #fff0f0; }
    .app-tabs { display: flex; gap: 0; margin-bottom: 20px; border-bottom: 2px solid #e6e6e6; }
    .app-tab { padding: 10px 24px; font-size: 14px; color: #666; cursor: pointer; border: none; background: none; position: relative; transition: all 0.2s; font-weight: 500; }
    .app-tab:hover { color: #1e9fff; }
    .app-tab.active { color: #1e9fff; }
    .app-tab.active::after { content: ''; position: absolute; bottom: -2px; left: 0; right: 0; height: 2px; background: #1e9fff; }
    /* ===== 显示模式切换与列表模式样式 ===== */
    .app-view-toggle { display: flex; align-items: center; gap: 4px; }
    .app-view-btn { padding: 5px 12px; font-size: 13px; color: #666; cursor: pointer; background: none; border: 1px solid #e6e6e6; transition: all 0.2s; }
    .app-view-btn i { margin-right: 4px; }
    .app-view-btn:first-child { border-radius: 4px 0 0 4px; }
    .app-view-btn:last-child { border-radius: 0 4px 4px 0; border-left: none; }
    .app-view-btn.active { color: #fff; background: #1e9fff; border-color: #1e9fff; }
    /* ===== 检查更新按钮右上角的待更新数量徽标 ===== */
    .update-badge { position: absolute; top: -6px; right: -6px; min-width: 16px; height: 16px; line-height: 16px; padding: 0 4px; border-radius: 8px; background: #ff5722; color: #fff; font-size: 11px; text-align: center; font-weight: 600; box-shadow: 0 1px 3px rgba(0,0,0,0.25); }
    .app-list-wrap { display: none;  overflow-x: auto; background: #fff; border: 1px solid #e6e6e6; border-radius: 8px; }
    .app-list-wrap table { width: 100%; border-collapse: collapse; }
    .app-list-wrap th, .app-list-wrap td { border-bottom: 1px solid #e8e8e8; padding: 12px 14px; text-align: left; font-size: 13px; color: #333; vertical-align: middle; white-space: nowrap; }
    .app-list-wrap th { background: #f7f8fa; color: #666; font-weight: 600; white-space: nowrap; }
    .app-list-wrap tbody tr:hover td { background: #fafafa; }
    .app-list-wrap tbody tr:last-child td { border-bottom: none; }
    .app-list-icon { display: inline-flex; width: 32px; height: 32px; border-radius: 8px; align-items: center; justify-content: center; font-size: 15px; color: #fff; background: #f0f0f0; overflow: hidden; flex-shrink: 0; }
    .app-list-icon img { width: 100%; height: 100%; object-fit: cover; border-radius: 8px; }
    .app-list-name { font-weight: 600; color: #333; }
    .app-list-desc { color: #999; max-width: 420px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .app-list-actions { display: flex; gap: 6px; flex-wrap: nowrap; white-space: nowrap; }
    .app-list-software { display: flex; align-items: center; gap: 10px; }
    .app-list-feature { display: inline-flex; gap: 6px; align-items: center; }
    .app-list-feature .app-card-backup-btn, .app-list-feature .app-card-doc-btn { margin-left: 0; }
    /* ===== 列表模式自适应：容器拥挤时自动收窄/隐藏描述列（由 applyListAdapt 分档控制） ===== */
    .app-list-wrap.narrow-desc .app-list-desc { max-width: 240px; }
    .app-list-wrap.hide-desc .col-desc { display: none !important; }
    /* ===== 检查更新弹窗（扫描动画 + 结果列表） ===== */
    .chk-wrap { padding: 18px 20px; min-height: 240px; }
    .chk-scanning { text-align: center; padding: 30px 0 12px; }
    .chk-scan-ring { width: 54px; height: 54px; margin: 0 auto 16px; border-radius: 50%; border: 4px solid #e6f0ff; border-top-color: #1e9fff; animation: chkSpin 0.9s linear infinite; position: relative; }
    .chk-scan-ring::after { content: ''; position: absolute; inset: 7px; border-radius: 50%; border: 3px solid transparent; border-bottom-color: #8fc7ff; animation: chkSpinReverse 1.3s linear infinite; }
    @keyframes chkSpin { to { transform: rotate(360deg); } }
    @keyframes chkSpinReverse { to { transform: rotate(-360deg); } }
    .chk-scan-text { font-size: 14px; color: #333; }
    .chk-scan-app { margin-top: 8px; font-size: 12px; color: #666; height: 20px; overflow: hidden; }
    .chk-scan-app .fa { color: #1e9fff; margin-right: 5px; }
    .chk-scan-count { margin-top: 5px; font-size: 12px; color: #bbb; }
    .chk-result-head { display: flex; align-items: center; gap: 10px; padding: 2px 0 12px; border-bottom: 1px solid #f0f0f0; }
    .chk-head-icon { width: 34px; height: 34px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 17px; flex-shrink: 0; }
    .chk-head-icon.warn { background: #fff3e0; color: #ff9800; }
    .chk-head-title { font-size: 14px; font-weight: 600; color: #333; }
    .chk-head-sub { font-size: 12px; color: #999; margin-top: 2px; }
    .chk-list { margin-top: 4px; max-height: 330px; overflow-y: auto; }
    .chk-item { display: flex; align-items: center; gap: 12px; padding: 10px 2px; border-bottom: 1px solid #f5f5f5; transition: opacity 0.4s; }
    .chk-item:last-child { border-bottom: none; }
    .chk-item.done { opacity: 0.55; }
    .chk-item-icon { width: 38px; height: 38px; border-radius: 8px; overflow: hidden; background: #f0f2f5; display: flex; align-items: center; justify-content: center; color: #c0c4cc; font-size: 17px; flex-shrink: 0; }
    .chk-item-icon img { width: 100%; height: 100%; object-fit: cover; }
    .chk-item-info { flex: 1; min-width: 0; }
    .chk-item-name { font-size: 13px; font-weight: 600; color: #333; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .chk-item-versions { font-size: 12px; color: #999; margin-top: 2px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .chk-item-versions .ver-old { color: #bbb; text-decoration: line-through; }
    .chk-item-versions .ver-arrow { color: #ccc; margin: 0 4px; }
    .chk-item-versions .ver-new { color: #4caf50; font-weight: 600; }
    .chk-item-actions { display: flex; gap: 6px; flex-shrink: 0; }
    .chk-item-done-tag { color: #4caf50; font-size: 12px; white-space: nowrap; }
    .chk-item-done-tag .fa { margin-right: 3px; }
    .chk-all-ok { text-align: center; padding: 40px 0 26px; }
    .chk-all-ok .fa { font-size: 54px; color: #4caf50; }
    .chk-all-ok .txt { margin-top: 14px; font-size: 15px; font-weight: 600; color: #333; }
    .chk-all-ok .sub { margin-top: 6px; font-size: 12px; color: #999; }
    /* 2.1.192：升级弹窗「其它版本」折叠条与收起列表（最新版本置顶默认选中，旧版本默认收起） */
    .upgrade-older-toggle { display: flex; align-items: center; justify-content: space-between; padding: 8px 6px; margin: 2px 0; border-radius: 4px; color: #16baaa; font-size: 13px; cursor: pointer; user-select: none; }
    .upgrade-older-toggle:hover { background: rgba(22, 186, 170, 0.08); }
    .upgrade-older-toggle i { transition: transform 0.2s; }
    .upgrade-older-toggle.is-open i { transform: rotate(180deg); }
    </style>
    @include('admin.partials.permission-script')
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-body">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:-20px;">
                <div style="display:flex;align-items:center;gap:14px;flex:0 0 auto;">
                    <div class="app-stats" id="appStats">
                        <div class="app-stats-item"><span id="totalCount">0</span>个应用</div>
                        <div class="app-stats-item"><span id="installedCount">0</span>已安装</div>
                        <div class="app-stats-item"><span id="uninstalledCount">0</span>未安装</div>
                        <div class="app-stats-item"><span id="enabledCount">0</span>已启用</div>
                        <div class="app-stats-item"><span id="disabledCount">0</span>已禁用</div>
                    </div>
                    <div style="position:relative;width:180px;flex-shrink:0;">
                        <i class="fa fa-search" style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:#b0b0b0;font-size:13px;pointer-events:none;"></i>
                        <input type="text" id="appSearch" placeholder="搜索应用" autocomplete="off" style="width:100%;height:34px;padding:0 10px 0 30px;border:1px solid #e6e6e6;border-radius:4px;font-size:13px;color:#333;outline:none;">
                    </div>
                </div>
                <div style="display:flex;align-items:center;gap:10px;flex:0 0 auto;">
                    <button class="layui-btn layui-btn-sm" id="btnUpload" style="flex-shrink:0;"><i class="fa fa-upload"></i> 上传安装</button>
                    <button class="layui-btn layui-btn-sm layui-btn-normal" id="btnCheckUpdates" style="flex-shrink:0;position:relative;"><i class="fa fa-refresh"></i> 检查更新<span class="update-badge" id="updateBadge" style="display:none;">0</span></button>
                </div>
            </div>
            <div class="app-tabs" id="appTabs">
                <button class="app-tab active" data-tab="installed">已安装</button>
                <button class="app-tab" data-tab="uninstalled">未安装</button>
                <div class="app-sort-toggle" id="appSortToggle" style="margin-left:auto;align-self:center;padding-bottom:6px;display:flex;align-items:center;gap:6px;" title="排序方式">
                    <i class="fa fa-sort-amount-desc" style="font-size:13px;color:#666;"></i>
                    <select id="appSortSelect" style="height:28px;border:1px solid #e6e6e6;border-radius:4px;font-size:13px;color:#333;padding:0 4px;outline:none;cursor:pointer;background:#fff;">
                        <option value="default" selected>默认</option>
                        <option value="update_time">更新时间</option>
                        <option value="install_time">安装时间</option>
                    </select>
                </div>
                <div class="app-view-toggle" id="appViewToggle" style="margin-left:10px;align-self:center;padding-bottom:6px;" title="显示模式">
                    <button class="app-view-btn active" data-view="card"><i class="fa fa-th-large"></i>卡片</button>
                    <button class="app-view-btn" data-view="list"><i class="fa fa-list"></i>列表</button>
                </div>
            </div>
            <div class="app-card-wrap" id="appList"></div>
            <div class="app-list-wrap" id="appListTable"></div>
            <div class="app-empty" id="appEmpty" style="display:none;">
                <i class="fa fa-puzzle-piece"></i>
                <p id="emptyText">暂无已安装的应用</p>
                <p style="font-size:12px;" id="emptyHint">点击"上传安装"或前往"应用市场"安装应用</p>
            </div>
        </div>
    </div>
</div>



<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script src="{{ asset('CmsProUi/component/marked/marked.min.js') }}"></script>
<script src="{{ asset('CmsProUi/component/highlight.js/highlight.min.js') }}"></script>
<script src="{{ asset('CmsProUi/component/highlight.js/languages/bash.min.js') }}"></script>
<script src="{{ asset('CmsProUi/component/highlight.js/languages/css.min.js') }}"></script>
<script src="{{ asset('CmsProUi/component/highlight.js/languages/javascript.min.js') }}"></script>
<script src="{{ asset('CmsProUi/component/highlight.js/languages/json.min.js') }}"></script>
<script src="{{ asset('CmsProUi/component/highlight.js/languages/php.min.js') }}"></script>
<script src="{{ asset('CmsProUi/component/highlight.js/languages/sql.min.js') }}"></script>
<script src="{{ asset('CmsProUi/component/highlight.js/languages/xml.min.js') }}"></script>
<script>
layui.use(['jquery', 'layer', 'form'], function(){
    var $ = layui.jquery,
        layer = layui.layer,
        form = layui.form;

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

    function formatSize(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / 1048576).toFixed(1) + ' MB';
    }

    // 图标基址读 apps.market.api_url，内测时随「维护工具-开发设置-官方服务」切换
    var serviceBaseUrl = @json(rtrim((string) config('apps.market.api_url', 'https://v5.cmspro.cn'), '/'));
    function resolveIconUrl(url) {
        if (!url) return '';
        if (/^https?:\/\//i.test(url)) return url;
        return serviceBaseUrl + (url.charAt(0) === '/' ? url : '/' + url);
    }

    function renderAppIcon(icon, iconUrl) {
        if (iconUrl) return '<img src="'+iconUrl+'" onerror="this.style.display=\'none\';this.nextElementSibling||(this.parentNode.innerHTML+=\'<i class=\\\'fa fa-puzzle-piece\\\'></i>\');">';
        if (!icon) return '<i class="fa fa-puzzle-piece"></i>';
        if (/^(fa |layui-icon)/.test(icon)) return '<i class="' + icon + '"></i>';
        return '<img src="'+resolveIconUrl(icon)+'" onerror="this.style.display=\'none\';this.nextElementSibling||(this.parentNode.innerHTML+=\'<i class=\\\'fa fa-puzzle-piece\\\'></i>\');">';
    }

    // 应用安装/升级成功后，询问是否现在启用当前应用（点击"是"则启用，否则不做任何操作）
    // onEnabled：启用成功后的可选回调（如 Versionmgr 启用后引导进入系统升级页）
    function promptEnableApp(appId, appName, actionText, onEnabled) {
        layer.confirm('「' + appName + '」' + (actionText || '安装成功') + '，是否现在启用当前应用？', {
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
                    if (onEnabled) onEnabled();
                } else {
                    layer.msg(res.message || '启用失败', {icon: 2});
                 }
                 loadApps();
                 if (top.PearAdmin && top.PearAdmin.refreshMenu) top.PearAdmin.refreshMenu();
            });
        });
    }

    // 上传安装（非手动升级）成功后，定位本次新安装的应用（已安装未启用 status===0）并询问是否启用
    function promptEnableFirstInstalledApp() {
        $.get('/api/admin/apps', function(res) {
            if (res.code !== 0) return;
            var fresh = (res.data || []).filter(function(a) { return a.status === 0; });
            if (fresh.length === 1) {
                promptEnableApp(fresh[0].app_id, fresh[0].name);
            }
        });
    }

    // 应用升级成功后询问是否启用：先查询最新状态，若应用已处于启用状态则不再询问。
    // Versionmgr 启用成功后追加引导：是否进入版本管理页面进行系统升级
    function promptEnableAfterUpgrade(appId) {
        $.get('/api/admin/apps', function(res) {
            if (res.code !== 0) return;
            var app = (res.data || []).find(function(a) { return a.app_id === appId; });
            if (!app || app.status === 1) return;
            promptEnableApp(appId, app.name, '升级成功，当前版本 v' + app.version, function() {
                if (String(appId || '').toLowerCase() === 'versionmgr') promptSystemUpgradeEntry();
            });
        });
    }

    // Versionmgr 启用后引导进入系统升级页（/admin/versionmgr）：
    // 沿用 admin 布局的版本管理选项卡打开方式（与左侧菜单点击效果一致）
    function promptSystemUpgradeEntry() {
        layer.confirm('是否进入版本管理页面进行系统升级？', {
            icon: 0,
            title: '系统升级',
            btn: ['是', '取消']
        }, function(idx) {
            layer.close(idx);
            var url = '/admin/versionmgr';
            if (top.PearAdmin && top.PearAdmin.changePage) {
                top.PearAdmin.changePage({id: 'versionmgr_upgrade', title: '版本总览', url: url, type: '_iframe', close: true});
            } else {
                window.location.href = url;
            }
        });
    }

    // 错误信息弹窗：替代 layer.msg，长错误信息（如路由冲突明细）不会一闪而过
    function showErrorDialog(message) {
        var content = String(message || '操作失败').replace(/\n/g, '<br>');
        // 依赖应用未安装/未启用时，追加应用市场引导提示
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

    // ===== 应用包分片上传（断点续传）辅助 =====
    // 与附件管理（admin/attachment/index.blade.php）同一套分片协议：
    // init 由服务端按 PHP 体积限制推导权威 chunk_size 并判定通道；分片幂等落盘；
    // complete 合并后直接安装/升级。服务端实现见 AppPackageChunkUploadService。
    var APP_CHUNK_API_INIT = '/api/admin/apps/chunk/init';
    var APP_CHUNK_API_UPLOAD = '/api/admin/apps/chunk/upload';
    var APP_CHUNK_API_COMPLETE = '/api/admin/apps/chunk/complete';
    var APP_CHUNK_CONCURRENCY = 3;   // 并发分片数：过高会触发浏览器同域连接限制并挤占其他请求
    var APP_CHUNK_MAX_RETRY = 3;     // 单片失败重试次数，退避 1s / 2s / 4s

    // CSRF Token 用可更新变量而非页面固化值：后台与前台共用会话，前台登录/登出/切换
    // 会轮换会话 Token，页面渲染时固化的旧 Token 提交即 419（常见问题第 22 章）。
    // 初值为渲染时 Token，每次上传提交前经 refreshUploadToken() 换取会话最新值。
    var CSRF_TOKEN_API = '/api/admin/csrf-token';
    var uploadCsrfToken = '{{ csrf_token() }}';

    /**
     * 上传提交前取会话最新 CSRF Token，并同步更新 $.ajaxSetup 全局头
     * （一次刷新，本页所有后续写请求都受益）；取失败静默降级沿用旧值。
     */
    function refreshUploadToken() {
        return new Promise(function (resolve) {
            $.ajax({
                url: CSRF_TOKEN_API, type: 'GET', dataType: 'json',
                success: function (res) {
                    if (res && res.data && res.data.token) {
                        uploadCsrfToken = res.data.token;
                        $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': uploadCsrfToken } });
                    }
                },
                error: function () { /* 静默降级：沿用旧 Token，由写请求自身暴露错误 */ }
            }).always(function () { resolve(); });
        });
    }

    /**
     * FNV-1a 32 位哈希（字符串输入）
     * 乘法用移位加法实现，避免 JS 数值精度丢失；每步 >>> 0 保持无符号 32 位。
     */
    function fnv1aText(text, seed) {
        var hash = seed >>> 0;
        for (var i = 0; i < text.length; i++) {
            hash ^= text.charCodeAt(i);
            hash = (hash + ((hash << 1) + (hash << 4) + (hash << 7) + (hash << 8) + (hash << 24))) >>> 0;
        }
        return hash >>> 0;
    }

    /** FNV-1a 32 位哈希（字节输入），以上一次的 hash 作为种子续算 */
    function fnv1aBytes(bytes, seed) {
        var hash = seed >>> 0;
        for (var i = 0; i < bytes.length; i++) {
            hash ^= bytes[i];
            hash = (hash + ((hash << 1) + (hash << 4) + (hash << 7) + (hash << 8) + (hash << 24))) >>> 0;
        }
        return hash >>> 0;
    }

    function toHex8(value) {
        return ('00000000' + value.toString(16)).slice(-8);
    }

    /**
     * 计算文件标识（identifier）：32 位十六进制
     *
     * 输入 = 文件名 + 字节数 + 首 1MB 内容 + 尾 1MB 内容。只读首尾各 1MB，
     * 不读全文件——大包全量哈希在浏览器侧需数十秒，体验不可接受。
     * 用 4 个不同种子的 FNV-1a 拼成 128 位，碰撞概率对本场景足够低；
     * 服务端另以 meta.json 的 name + size 二次比对，碰撞时作废旧会话重建。
     * 续传能力完全由服务端 identifier 提供：刷新页面后重新选择同一文件，
     * init 返回已传分片序号，自动跳过已传部分。
     */
    async function calcFileIdentifier(file) {
        var MB = 1048576;
        var headSize = Math.min(MB, file.size);
        var tailSize = Math.min(MB, Math.max(0, file.size - headSize));
        var head = new Uint8Array(await file.slice(0, headSize).arrayBuffer());
        var tail = tailSize > 0
            ? new Uint8Array(await file.slice(file.size - tailSize).arrayBuffer())
            : new Uint8Array(0);

        var prefix = file.name + '|' + file.size + '|';
        var seeds = [0x811c9dc5, 0x01000193, 0x9e3779b9, 0x85ebca6b];
        var hex = '';
        for (var i = 0; i < seeds.length; i++) {
            var hash = fnv1aText(prefix, seeds[i]);
            hash = fnv1aBytes(head, hash);
            hash = fnv1aBytes(tail, hash);
            hex += toHex8(hash);
        }
        return hex;
    }

    /**
     * JSON 表单请求（init / complete 用）
     * 走 jQuery 以自动继承 $.ajaxSetup 的 X-CSRF-TOKEN；显式声明 dataType: 'json'
     * 使响应恒为对象，避免调用方到处判空。
     */
    function postAppForm(url, data) {
        return new Promise(function (resolve, reject) {
            $.ajax({
                url: url, type: 'POST', data: data, dataType: 'json',
                success: function (res) { resolve(res); },
                error: function (xhr) {
                    var msg = xhr.responseJSON && xhr.responseJSON.message;
                    reject(new Error(msg || ('请求失败（HTTP ' + xhr.status + '）')));
                }
            });
        });
    }

    /**
     * 原生 XHR 分片上传（带上传进度）
     * 必须手动补三个请求头：
     * - X-CSRF-TOKEN：原生 XHR 不经过 $.ajaxSetup，缺它会被 CSRF 中间件拒绝；
     * - X-Requested-With / Accept：缺它们时 Laravel 的 expectsJson() 为假，
     *   参数校验失败会返回 302 重定向而非 JSON，前端拿到空响应无从提示。
     * 遇 419（Token 在前置刷新后被轮换）静默刷新重放一次，全程无感。
     */
    function postAppChunk(url, formData, onProgress, item) {
        return new Promise(function (resolve, reject) {
            attemptAppChunkRequest(url, formData, onProgress, item, 0, resolve, reject);
        });
    }

    function attemptAppChunkRequest(url, formData, onProgress, item, retried, resolve, reject) {
        var xhr = new XMLHttpRequest();
        if (item) item.xhr = xhr;   // 供弹窗关闭时中断当前分片请求
        xhr.open('POST', url, true);
        xhr.setRequestHeader('X-CSRF-TOKEN', uploadCsrfToken);
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.upload.onprogress = function (event) {
            if (event.lengthComputable) onProgress(event.loaded);
        };
        xhr.onload = function () {
            var res = null;
            try { res = JSON.parse(xhr.responseText); } catch (err) { res = null; }
            if (xhr.status >= 200 && xhr.status < 300 && res && res.code === 0) {
                resolve(res);
            } else if (xhr.status === 419 && !retried) {
                // 会话 Token 在前置刷新之后又被轮换：刷新后重放一次
                refreshUploadToken().then(function () {
                    attemptAppChunkRequest(url, formData, onProgress, item, 1, resolve, reject);
                });
            } else {
                reject(new Error((res && res.message) || ('请求失败（HTTP ' + xhr.status + '）')));
            }
        };
        xhr.onerror = function () { reject(new Error('网络异常，请检查连接后重试')); };
        xhr.ontimeout = function () { reject(new Error('请求超时')); };
        xhr.send(formData);
    }

    function openUploadDialog(title, submitUrl, onSuccess, extraData) {
        var fileInput = $('<input type="file" accept=".zip" style="position:absolute;top:0;left:0;width:0;height:0;opacity:0;">');
        $('body').append(fileInput);

        // 单文件分片上传上下文：进度渲染、暂停/续传、弹窗关闭终止共用
        var uploadCtx = {
            file: null, identifier: '', uploadId: '', chunkSize: 0, totalChunks: 0,
            loadedMap: {}, paused: false, stopped: false, useChunk: false, uploading: false
        };

        var contentHtml = '<div style="padding:20px;">'
            + '<div class="app-upload-zone" id="dlgUploadZone">'
            + '<div class="app-upload-icon"><i class="fa fa-cloud-upload"></i></div>'
            + '<div class="app-upload-text">拖拽 .zip 文件到此处</div>'
            + '<div class="app-upload-or">或</div>'
            + '<button type="button" class="layui-btn layui-btn-sm layui-btn-normal" id="dlgBtnSelectFile"><i class="fa fa-folder-open"></i> 选择文件</button>'
            + '<div class="app-upload-hint">仅支持 .zip 格式的应用包，大文件自动分片上传，中断可续传</div>'
            + '</div>'
            + '<div class="app-upload-file" id="dlgUploadFileInfo" style="display:none;">'
            + '<div class="app-upload-file-info">'
            + '<i class="fa fa-file-archive-o" style="font-size:28px;color:#ff9800;"></i>'
            + '<div class="app-upload-file-detail">'
            + '<div class="app-upload-file-name" id="dlgUploadFileName"></div>'
            + '<div class="app-upload-file-size" id="dlgUploadFileSize"></div>'
            + '</div>'
            + '<button type="button" class="app-upload-file-remove" id="dlgBtnRemoveFile"><i class="fa fa-times"></i></button>'
            + '</div></div>'
            + '<div id="dlgUploadProgress" style="display:none;margin-top:15px;">'
            + '<div style="height:8px;background:#e8e8e8;border-radius:4px;overflow:hidden;">'
            + '<div id="dlgUploadProgressInner" style="height:100%;width:0;background:#1e9fff;transition:width .2s;"></div></div>'
            + '<div style="display:flex;justify-content:space-between;margin-top:6px;font-size:12px;color:#999;">'
            + '<span id="dlgUploadStatusText">等待上传</span>'
            + '<span id="dlgUploadMetaText"></span></div>'
            + '</div>'
            + '<div style="text-align:center;margin-top:15px;">'
            + '<button type="button" class="layui-btn layui-btn-primary layui-btn-sm" id="dlgBtnPauseResume" style="display:none;margin-right:8px;">暂停</button>'
            + '<button type="button" class="layui-btn layui-btn-disabled" id="dlgBtnSubmit" disabled><i class="fa fa-download"></i> ' + (title || '开始安装') + '</button>'
            + '</div></div>';

        var upDlgIdx = layer.open({
            type: 1,
            title: title || '上传安装应用',
            area: ['480px', '400px'],
            content: contentHtml,
            end: function() {
                // 弹窗关闭即终止：不再派发后续分片（已发出的请求不中断，结果被忽略）
                uploadCtx.stopped = true;
                fileInput.remove();
            },
            success: function(layero) {
                var selectedFile = null;
                var uploadZone = layero.find('#dlgUploadZone');
                var fileInfo = layero.find('#dlgUploadFileInfo');
                var btnSubmit = layero.find('#dlgBtnSubmit');
                var btnPause = layero.find('#dlgBtnPauseResume');
                var $progress = layero.find('#dlgUploadProgress');
                var $progressInner = layero.find('#dlgUploadProgressInner');
                var $statusText = layero.find('#dlgUploadStatusText');
                var $metaText = layero.find('#dlgUploadMetaText');
                var speedSamples = [];   // 速度采样：滑动窗口（最近 3 秒）

                function setFile(file) {
                    if (uploadCtx.uploading) {
                        layer.msg('正在上传中，请等待完成或关闭弹窗终止', {icon:0});
                        return;
                    }
                    if (!file || !file.name.endsWith('.zip')) {
                        layer.msg('请选择 .zip 格式的应用包', {icon:2});
                        return;
                    }
                    selectedFile = file;
                    layero.find('#dlgUploadFileName').text(file.name);
                    layero.find('#dlgUploadFileSize').text(formatSize(file.size));
                    uploadZone.hide();
                    fileInfo.show();
                    btnSubmit.prop('disabled', false).removeClass('layui-btn-disabled');
                }

                function clearFile() {
                    if (uploadCtx.uploading) {
                        layer.msg('正在上传中，请等待完成或关闭弹窗终止', {icon:0});
                        return;
                    }
                    selectedFile = null;
                    fileInput.val('');
                    uploadZone.show();
                    fileInfo.hide();
                    btnSubmit.prop('disabled', true).addClass('layui-btn-disabled');
                }

                layero.find('#dlgBtnSelectFile').on('click', function(e) {
                    e.stopPropagation();
                    fileInput.trigger('click');
                });

                uploadZone.on('click', function() {
                    fileInput.trigger('click');
                });

                fileInput.on('change', function() {
                    if (this.files && this.files.length) setFile(this.files[0]);
                });

                uploadZone.on('dragover', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    $(this).addClass('dragover');
                }).on('dragleave drop', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    $(this).removeClass('dragover');
                }).on('drop', function(e) {
                    var files = e.originalEvent.dataTransfer.files;
                    if (files.length) setFile(files[0]);
                });

                layero.find('#dlgBtnRemoveFile').on('click', function() {
                    clearFile();
                });

                // ===== 进度渲染 =====
                function chunkBytesOf(index) {
                    var start = index * uploadCtx.chunkSize;
                    return Math.max(0, Math.min(uploadCtx.chunkSize, uploadCtx.file.size - start));
                }

                /** 已传字节 = 各片已收字节之和（并发时各片只更新自己的槽位，避免重复计数） */
                function sumLoaded() {
                    var total = 0;
                    for (var key in uploadCtx.loadedMap) {
                        if (Object.prototype.hasOwnProperty.call(uploadCtx.loadedMap, key)) total += uploadCtx.loadedMap[key];
                    }
                    return total;
                }

                function renderProgress(statusText) {
                    if (!uploadCtx.file) return;
                    var loaded = sumLoaded();
                    var percent = uploadCtx.file.size > 0
                        ? Math.min(100, Math.floor(loaded / uploadCtx.file.size * 100)) : 0;
                    $progressInner.css('width', percent + '%');
                    $statusText.text(statusText);

                    var now = Date.now();
                    speedSamples.push({ t: now, b: loaded });
                    while (speedSamples.length > 2 && now - speedSamples[0].t > 3000) speedSamples.shift();
                    var span = (now - speedSamples[0].t) / 1000;
                    var speed = span > 0.2 ? Math.max(0, (loaded - speedSamples[0].b) / span) : 0;

                    var meta = percent + '%';
                    if (speed > 0 && statusText === '上传中') {
                        meta += ' · ' + (speed / 1048576).toFixed(2) + ' MB/s';
                        var remain = (uploadCtx.file.size - loaded) / speed;
                        if (remain > 0 && isFinite(remain)) meta += ' · 约' + Math.ceil(remain) + '秒';
                    }
                    $metaText.text(meta);
                }

                function sleep(ms) {
                    return new Promise(function (resolve) { setTimeout(resolve, ms); });
                }

                /** 等待取消暂停；弹窗已关闭时返回 false 让派发立即终止 */
                async function waitWhilePaused() {
                    while (uploadCtx.paused && !uploadCtx.stopped) await sleep(300);
                    return !uploadCtx.stopped;
                }

                // ===== 分片通道（参照附件管理实现）=====
                /**
                 * 并发池：最多 limit 个任务同时跑，任一任务抛错即停止派发新任务。
                 * 已发出的请求不中断（浏览器无法取消已发出的分片而不浪费），
                 * 但不再派发后续分片，尽快进入「已暂停」态等待用户续传。
                 */
                async function runPool(tasks, limit) {
                    var cursor = 0;
                    var failure = null;

                    async function worker() {
                        while (cursor < tasks.length && failure === null) {
                            if (uploadCtx.stopped) { failure = failure || new Error('已取消上传'); break; }
                            if (!(await waitWhilePaused())) { failure = failure || new Error('已取消上传'); break; }
                            var current = cursor++;
                            try {
                                await tasks[current]();
                            } catch (err) {
                                failure = err;
                            }
                        }
                    }

                    var workers = [];
                    var count = Math.min(limit, tasks.length);
                    for (var i = 0; i < count; i++) workers.push(worker());
                    await Promise.all(workers);

                    if (failure !== null) throw failure;
                }

                /** 单片上传，失败自动重试（退避 1s / 2s / 4s）；服务端对同一序号幂等覆盖 */
                async function sendChunkWithRetry(index) {
                    var start = index * uploadCtx.chunkSize;
                    var blob = uploadCtx.file.slice(start, start + uploadCtx.chunkSize);
                    var delay = 1000;

                    for (var attempt = 1; attempt <= APP_CHUNK_MAX_RETRY; attempt++) {
                        if (uploadCtx.stopped) throw new Error('已取消上传');
                        await waitWhilePaused();
                        try {
                            var formData = new FormData();
                            formData.append('_token', uploadCsrfToken);
                            formData.append('upload_id', uploadCtx.uploadId);
                            formData.append('chunk_index', String(index));
                            formData.append('chunk', blob, 'chunk_' + index + '.part');

                            await postAppChunk(APP_CHUNK_API_UPLOAD, formData, function (loaded) {
                                // 单片已传字节不得超过该片实际大小，取高水位保证重试时进度只前进不后退
                                uploadCtx.loadedMap[index] = Math.max(
                                    uploadCtx.loadedMap[index] || 0,
                                    Math.min(loaded, chunkBytesOf(index))
                                );
                                renderProgress('上传中');
                            }, uploadCtx);

                            uploadCtx.loadedMap[index] = chunkBytesOf(index);
                            renderProgress('上传中');
                            return;
                        } catch (err) {
                            if (uploadCtx.stopped || attempt === APP_CHUNK_MAX_RETRY) throw err;
                            await sleep(delay);
                            delay *= 2;
                        }
                    }
                }

                /**
                 * 分片通道：init 取权威片数 → 只传缺失片 → complete 合并并安装/升级
                 * init 返回的 uploaded 数组即「服务端已收片序号」，续传时重新 init
                 * 即可拿到最新缺失清单，从断点继续。
                 */
                async function uploadByChunk(initRes) {
                    var data = initRes.data;
                    uploadCtx.uploadId = data.upload_id;
                    uploadCtx.chunkSize = data.chunk_size;
                    uploadCtx.totalChunks = data.total_chunks;
                    uploadCtx.loadedMap = {};

                    data.uploaded.forEach(function (index) {
                        uploadCtx.loadedMap[index] = chunkBytesOf(index);
                    });
                    renderProgress('上传中');

                    var pending = [];
                    for (var index = 0; index < data.total_chunks; index++) {
                        if (data.uploaded.indexOf(index) === -1) pending.push(index);
                    }

                    if (pending.length > 0) {
                        var tasks = pending.map(function (chunkIndex) {
                            return function () { return sendChunkWithRetry(chunkIndex); };
                        });
                        await runPool(tasks, APP_CHUNK_CONCURRENCY);
                    }

                    if (uploadCtx.stopped) throw new Error('已取消上传');

                    renderProgress('合并中，正在安装/升级...');
                    $metaText.text('');

                    var completeData = {
                        _token: uploadCsrfToken,
                        upload_id: uploadCtx.uploadId,
                        name: uploadCtx.file.name,
                        app_id: (extraData && extraData.app_id) || ''
                    };
                    if (extraData) {
                        for (var key in extraData) {
                            if (key !== 'app_id' && extraData.hasOwnProperty(key)) completeData[key] = extraData[key];
                        }
                    }

                    var completeRes = await postAppForm(APP_CHUNK_API_COMPLETE, completeData);

                    if (!completeRes || completeRes.code !== 0) {
                        throw new Error((completeRes && completeRes.message) || '合并失败');
                    }
                    return completeRes;
                }

                /**
                 * 单请求通道（use_chunk = false 时的小包分支）：与改造前完全一致
                 * 仍 POST 原 submitUrl（apps/upload），仅补上传进度回调。
                 */
                function uploadByLegacy() {
                    var formData = new FormData();
                    formData.append('package', uploadCtx.file);
                    formData.append('_token', uploadCsrfToken);
                    if (extraData) {
                        for (var key in extraData) {
                            if (extraData.hasOwnProperty(key)) formData.append(key, extraData[key]);
                        }
                    }
                    return new Promise(function (resolve, reject) {
                        $.ajax({
                            url: submitUrl, type: 'POST', data: formData,
                            processData: false, contentType: false, timeout: 600000, dataType: 'json',
                            xhr: function () {
                                var xhr = new XMLHttpRequest();
                                xhr.upload.onprogress = function (event) {
                                    if (event.lengthComputable) {
                                        uploadCtx.loadedMap = { 0: event.loaded };
                                        renderProgress('上传中');
                                    }
                                };
                                return xhr;
                            },
                            success: function (res) {
                                if (res && res.code === 0) { resolve(res); return; }
                                reject(new Error((res && res.message) || '操作失败'));
                            },
                            error: function (xhr) {
                                if (xhr.status === 401) { reject(new Error('登录已过期，请重新登录')); return; }
                                // 尝试解析响应体，后端可能已成功但连接异常断开
                                var res = null;
                                try { res = JSON.parse(xhr.responseText); } catch (e) {}
                                if (res && res.code === 0) { resolve(res); return; }
                                reject(new Error((res && res.message) || ('操作失败（HTTP ' + (xhr.status || 'unknown') + '）')));
                            }
                        });
                    });
                }

                /** 成功收尾：与原单请求通道的成功处理完全一致 */
                function handleSuccess(res) {
                    $progressInner.css('width', '100%');
                    $statusText.text('安装完成').css('color', '#16b777');
                    $metaText.text('100%');
                    btnPause.hide().text('暂停');
                    // 手动升级（指定 app_id）成功后清除该应用的待升级记录
                    if (extraData && extraData.app_id) clearPendingUpdate(extraData.app_id);
                    var msg = onSuccess ? onSuccess(res) : '操作成功';
                    layer.msg(msg, {icon:1, time:1500}, function() {
                        layer.close(upDlgIdx);
                        loadApps();
                        if (top.PearAdmin && top.PearAdmin.refreshMenu) top.PearAdmin.refreshMenu();
                        // 手动升级成功后更新检查更新弹窗状态并询问是否启用
                        if (extraData && extraData.app_id) {
                            markCheckItemUpgraded(extraData.app_id, '');
                            promptEnableAfterUpgrade(extraData.app_id);
                        } else {
                            promptEnableFirstInstalledApp();
                        }
                    });
                }

                /** 失败收尾：分片通道转「已暂停」可续传；单请求通道恢复按钮并报错 */
                function handleFailure(err) {
                    uploadCtx.uploading = false;
                    speedSamples = [];
                    if (uploadCtx.useChunk && uploadCtx.uploadId) {
                        // 会话保留在服务端，点「继续上传」重新 init 即从断点继续
                        renderProgress('已暂停');
                        $statusText.css('color', '#ff5722');
                        $metaText.text(err.message || '上传中断');
                        btnPause.show().text('继续上传');
                    } else {
                        $progress.hide();
                        btnPause.hide().text('暂停');
                        btnSubmit.prop('disabled', false).removeClass('layui-btn-disabled');
                        showErrorDialog(err.message || '操作失败');
                    }
                }

                /** 主流程：init 由服务端判定通道（小包自动回退单请求通道） */
                async function processUpload(isResume) {
                    try {
                        // 提交前刷新会话 CSRF Token：前台登录/登出轮换会让页面固化的
                        // 旧 Token 419（常见问题第 22 章），静默降级不影响正常流程
                        await refreshUploadToken();

                        if (!isResume) {
                            uploadCtx.identifier = '';
                            uploadCtx.uploadId = '';
                            uploadCtx.useChunk = false;
                            uploadCtx.loadedMap = {};
                            speedSamples = [];
                            $progressInner.css('width', '0');
                            $statusText.css('color', '');
                            $progress.show();
                            renderProgress('计算校验中...');
                        }

                        if (!uploadCtx.identifier) {
                            uploadCtx.identifier = await calcFileIdentifier(uploadCtx.file);
                        }
                        if (uploadCtx.stopped) return;

                        var initRes = await postAppForm(APP_CHUNK_API_INIT, {
                            _token: uploadCsrfToken, name: uploadCtx.file.name,
                            size: String(uploadCtx.file.size), identifier: uploadCtx.identifier
                        });

                        if (!initRes || initRes.code !== 0) {
                            throw new Error((initRes && initRes.message) || '初始化失败');
                        }

                        var res;
                        if (initRes.data.use_chunk) {
                            // 通道判定唯一真相源在服务端
                            uploadCtx.useChunk = true;
                            btnPause.show().text(uploadCtx.paused ? '继续上传' : '暂停');
                            res = await uploadByChunk(initRes);
                        } else {
                            res = await uploadByLegacy();
                        }

                        handleSuccess(res);
                    } catch (err) {
                        if (uploadCtx.stopped) return;
                        if (err && /已取消上传/.test(err.message || '')) return;
                        handleFailure(err);
                    }
                }

                btnSubmit.on('click', function() {
                    if (!selectedFile || uploadCtx.uploading) return;
                    uploadCtx.file = selectedFile;
                    uploadCtx.uploading = true;
                    uploadCtx.paused = false;
                    btnSubmit.prop('disabled', true).addClass('layui-btn-disabled');
                    processUpload(false);
                });

                // 暂停 / 继续上传（仅分片通道可见）：
                // 暂停不中断已发出的分片，只停止派发；继续时重新 init 取最新缺失片
                btnPause.on('click', function() {
                    if (uploadCtx.paused) {
                        uploadCtx.paused = false;
                        $(this).text('暂停');
                        $statusText.css('color', '');
                        processUpload(true);
                    } else {
                        uploadCtx.paused = true;
                        $(this).text('继续上传');
                        renderProgress('已暂停');
                    }
                });
            }
        });
    }

    var currentTab = 'installed';
    var allAvailableApps = null;
    var installedAppsCache = [];
    var appSearchKeyword = '';
    var currentViewMode = 'card';
    var currentSortKey = 'default';

    // 切换显示模式（卡片/列表）：重新渲染当前 Tab 数据（容器显隐由渲染函数控制）
    function applyViewMode() {
        if (currentTab === 'installed') {
            renderInstalledApps(installedAppsCache);
        } else {
            renderUninstalledApps(allAvailableApps ? (allAvailableApps.uninstalled_apps || []) : []);
        }
    }

    // 切换排序方式（更新时间/安装时间）：仅对已安装 Tab 生效，重新渲染当前数据
    $('#appSortSelect').on('change', function() {
        currentSortKey = $(this).val();
        if (currentTab === 'installed') {
            renderInstalledApps(installedAppsCache);
        }
    });

    var appViewModeItemId = null;

    $('#appViewToggle').on('click', '.app-view-btn', function() {
        var mode = $(this).data('view');
        if (mode === currentViewMode) return;
        $('#appViewToggle .app-view-btn').removeClass('active');
        $(this).addClass('active');
        currentViewMode = mode;
        applyViewMode();

        // 保存到系统（config_items，全局共享）；首次保存前需先拿到配置项 id
        if (appViewModeItemId) {
            saveViewMode();
        } else {
            $.get('/api/admin/config-items', { keyword: 'admin_app_view_mode' }, function(res) {
                if (res.code === 0 && Array.isArray(res.data) && res.data.length) {
                    appViewModeItemId = res.data[0].id;
                    saveViewMode();
                } else {
                    layer.msg('显示模式保存失败：未找到配置项', {icon: 2});
                }
            }).fail(function() { layer.msg('显示模式保存失败', {icon: 2}); });
        }
    });

    // 将当前显示模式持久化到系统配置（失败时回滚按钮状态并提示）
    function saveViewMode() {
        var prevMode = (currentViewMode === 'card') ? 'list' : 'card';
        $.ajax({
            url: '/api/admin/config-items/batch',
            type: 'POST',
            dataType: 'json',
            contentType: 'application/json',
            data: JSON.stringify({ items: [{ id: appViewModeItemId, value: currentViewMode }] }),
            success: function(res) {
                if (res.code !== 0) {
                    rollbackViewMode(prevMode);
                    layer.msg(res.message || '显示模式保存失败', {icon: 2});
                }
            },
            error: function() {
                rollbackViewMode(prevMode);
                layer.msg('显示模式保存失败', {icon: 2});
            }
        });
    }

    // 保存失败时回滚 UI 到上一个模式
    function rollbackViewMode(mode) {
        currentViewMode = mode;
        $('#appViewToggle .app-view-btn').removeClass('active')
            .filter('[data-view="' + mode + '"]').addClass('active');
        applyViewMode();
    }

    // 按关键词过滤应用（匹配名称/ID/描述/作者）
    function applySearch(apps) {
        var kw = (appSearchKeyword || '').trim().toLowerCase();
        if (!kw) return apps;
        return apps.filter(function(app) {
            var hay = [(app.name||''), (app.app_id||''), (app.description||''), (app.author||'')].join('|').toLowerCase();
            return hay.indexOf(kw) !== -1;
        });
    }

    // 取应用参与排序的时间：
    // 默认模式取"最后安装、最近更新"中较新的时间（安装时间与更新时间的较大者），其余模式取对应字段
    function sortTimeOf(app) {
        if (currentSortKey === 'default') {
            var installTime = app.install_time || '';
            var updateTime = app.update_time || '';
            return installTime > updateTime ? installTime : updateTime;
        }
        return app[currentSortKey] || '';
    }

    // 按排序键（默认/更新时间/安装时间）降序排列（最新在前）；
    // 时间为 Y-m-d H:i:s 格式，字符串比较即时间序；无时间记录排在最后
    function applySort(apps) {
        return apps.slice().sort(function(a, b) {
            var av = sortTimeOf(a), bv = sortTimeOf(b);
            if (av === bv) return 0;
            if (!av) return 1;
            if (!bv) return -1;
            return av < bv ? 1 : -1;
        });
    }

    function loadApps() {
        var installedDefer = $.get('/api/admin/apps');
        var availableDefer = $.get('/api/admin/apps/available');

        $.when(installedDefer, availableDefer).done(function(installedRes, availableRes) {
            var apps = (installedRes[0] && installedRes[0].code === 0) ? (installedRes[0].data || []) : [];
            var availableData = (availableRes[0] && availableRes[0].code === 0) ? (availableRes[0].data || {}) : {};

            var installedCount = apps.length;
            var enabled = 0, disabled = 0;
            apps.forEach(function(app) {
                if (app.status === 1) enabled++;
                else disabled++;
            });

            var uninstalledCount = availableData.uninstalled || 0;
            var totalCount = installedCount + uninstalledCount;

            $('#totalCount').text(totalCount);
            $('#installedCount').text(installedCount);
            $('#uninstalledCount').text(uninstalledCount);
            $('#enabledCount').text(enabled);
            $('#disabledCount').text(disabled);

            allAvailableApps = availableData;
            installedAppsCache = apps;
            refreshUpdateBadge();

            // 保存当前版本映射，供升级对话框显示
            window.currentAppVersions = {};
            apps.forEach(function(app) {
                window.currentAppVersions[app.app_id] = app.version;
            });

            if (currentTab === 'installed') {
                renderInstalledApps(apps);
            } else {
                renderUninstalledApps(allAvailableApps.uninstalled_apps || []);
            }

            // 页面加载完成后静默触发懒检查（24h 一次）
            triggerLazyUpdateCheck();
        });
    }

    // 待升级状态持久化（localStorage）：检测到更新后保存 {app_id: 最新版本}，
    // 避免后端缓存过期（1h）后"有更新"徽标消失；升级/卸载成功后自动清除
    function getPendingUpdates() {
        try { return JSON.parse(localStorage.getItem('cmspro_app_pending_updates') || '{}') || {}; } catch (e) { return {}; }
    }

    // 全量检查结果重建记录（check-updates 为全量检查，返回列表即当前真实待升级状态）
    function rebuildPendingUpdates(updates) {
        var map = {};
        (updates || []).forEach(function(u) { map[u.app_id] = u.latest_version; });
        localStorage.setItem('cmspro_app_pending_updates', JSON.stringify(map));
    }

    function clearPendingUpdate(appId) {
        var map = getPendingUpdates();
        if (map[appId] !== undefined) {
            delete map[appId];
            localStorage.setItem('cmspro_app_pending_updates', JSON.stringify(map));
            refreshUpdateBadge();
        }
    }

    // 刷新"检查更新"按钮右上角的待更新数量徽标：
    // 以 pendingUpdates（待升级记录）与当前实际版本的差异为准，已升级的应用不计入
    function refreshUpdateBadge() {
        var pending = getPendingUpdates();
        var count = 0;
        (installedAppsCache || []).forEach(function(app) {
            var pendingVersion = pending[app.app_id];
            if (pendingVersion !== undefined && pendingVersion !== app.version) count++;
        });
        var $badge = $('#updateBadge');
        if (count > 0) {
            $badge.text(count).show();
        } else {
            $badge.hide();
        }
    }

    // 静默触发懒检查（前端 localStorage 24h 节流，后端 Cache 24h 节流）
    function triggerLazyUpdateCheck() {
        var lastCheck = localStorage.getItem('cmspro_app_update_check_apps_page');
        var now = Date.now();
        if (lastCheck && (now - parseInt(lastCheck)) < 24 * 3600 * 1000) {
            return;
        }
        localStorage.setItem('cmspro_app_update_check_apps_page', now.toString());

        $.post('/api/admin/apps/check-updates?lazy=1', function(res) {
            if (res.code === 0) {
                // 重建待升级状态（全量结果，含清空），供下次加载直接显示"有更新"徽标
                rebuildPendingUpdates(res.data || []);
                if (res.data && res.data.length > 0) {
                    // 有更新，重新加载应用列表以显示徽标
                    loadApps();
                    layer.msg('检测到 ' + res.data.length + ' 个应用有可用更新', {icon: 0, time: 3000});
                }
            }
        }).fail(function() {
            // 静默失败，不打扰用户
        });
    }

    function renderInstalledApps(apps) {
        var enabled = 0, disabled = 0;
        var pendingUpdates = getPendingUpdates();
        apps.forEach(function(app) {
            if (app.status === 1) enabled++;
            else if (app.status === 0 || app.status === 2) disabled++;
        });

        // 合并持久化的待升级状态：后端缓存过期（1h）后徽标仍可见；
        // 当前版本已达到记录版本时说明已升级，自动清除记录
        apps.forEach(function(app) {
            var pendingVersion = pendingUpdates[app.app_id];
            if (pendingVersion !== undefined) {
                if (pendingVersion === app.version) {
                    clearPendingUpdate(app.app_id);
                } else {
                    app.has_update = true;
                }
            }
        });

        apps = applySearch(apps);
        apps = applySort(apps);

        if (apps.length === 0) {
            $('#appList').html('');
            $('#appListTable').html('').hide();
            $('#appEmpty').show();
            if (appSearchKeyword) {
                $('#emptyText').text('未找到匹配「' + appSearchKeyword + '」的应用');
                $('#emptyHint').text('请更换关键词重试');
            } else {
                $('#emptyText').text('暂无已安装的应用');
                $('#emptyHint').text('点击"上传安装"或前往"应用市场"安装应用');
            }
            $('#enabledCount').text(enabled);
            $('#disabledCount').text(disabled);
            return;
        }
        $('#appEmpty').hide();

        var html = '';
        var listRows = '';
        apps.forEach(function(app, idx) {
                var statusBadge = '';
                if (app.status === 1) { statusBadge = '<span class="app-card-badge enabled">已启用</span>'; }
                else if (app.status === 0) { statusBadge = '<span class="app-card-badge installed">已安装</span>'; }
                else if (app.status === 2) { statusBadge = '<span class="app-card-badge disabled">已禁用</span>'; }

                var systemTag = app.is_system ? '<span class="app-card-system">系统</span>' : '';
                var updateBadge = app.has_update ? '<span class="app-card-update" style="background:#fff3e0;color:#ff9800;">有更新</span>' : '';

                var actions = '';
                if (app.status === 1) {
                    actions += '<button class="layui-btn layui-btn-sm layui-btn-warm" onclick="toggleApp(\''+app.app_id+'\',\'disable\')">禁用</button>';
                } else if (app.status === 0 || app.status === 2) {
                    actions += '<button class="layui-btn layui-btn-sm" onclick="toggleApp(\''+app.app_id+'\',\'enable\')">启用</button>';
                }
                if (app.has_update) {
                    actions += '<button class="layui-btn layui-btn-sm layui-btn-normal" data-tip="在线升级应用到最新版本" onclick="upgradeApp(\''+app.app_id+'\',\''+app.name.replace(/'/g, "\\'")+'\')"><i class="fa fa-cloud-download"></i> 升级</button>';
                }
                actions += '<button class="layui-btn layui-btn-sm" data-tip="使用本地应用升级包升级应用" onclick="manualUpgrade(\''+app.app_id+'\',\''+app.name+'\')"><i class="fa fa-upload"></i> 手动</button>';
                actions += '<button class="layui-btn layui-btn-sm layui-btn-primary" onclick="exportApp(\''+app.app_id+'\',\''+app.name+'\')">导出</button>';
                var hasConfig = app.manifest && app.manifest.config_groups && app.manifest.config_groups.length > 0;
                if (hasConfig) {
                    actions += '<button class="layui-btn layui-btn-sm" style="background:#9575cd;color:#fff;" onclick="openAppSettings(\''+app.app_id+'\',\''+app.name+'\')"><i class="fa fa-cog"></i> 设置</button>';
                }
                if (!app.is_system) {
                    actions += '<button class="layui-btn layui-btn-sm layui-btn-danger" onclick="uninstallApp(\''+app.app_id+'\',\''+app.name+'\')">卸载</button>';
                }

                html += '<div class="app-card">'
                    + systemTag
                    + updateBadge
                    + '<div class="app-card-top">'
                    + '<div class="app-card-icon">' + renderAppIcon(app.icon, app.icon_url) + '</div>'
                    + '<div class="app-card-body">'
                    + (app.forum_url ? '<a class="app-card-help" href="'+app.forum_url+'" target="_blank" rel="noopener noreferrer" title="应用文档">?</a>' : '')
                    + '<div class="app-card-head">'
                    + '<div class="app-card-head-row">'
                    + '<span class="app-card-name">'+app.name+'</span>'
                    + '<span class="app-card-backup-btn" onclick="openBackupDialog(\''+app.app_id+'\',\''+app.name+'\')"><i class="fa fa-database"></i> 备份</span>'
                    + '</div>'
                    + '<div class="app-card-head-row">'
                    + '<span class="app-card-version">v'+app.version+'</span>'
                    + statusBadge
                    + (app.author ? '<span style="font-size:13px;color:#999;">by '+app.author+'</span>' : '')
                    + '<span class="app-card-doc-btn" onclick="openAppDocs(\''+app.app_id+'\',\''+app.name.replace(/'/g, "\\'")+'\')"><i class="fa fa-book"></i> 文档</span>'
                    + '</div></div>'
                    + '</div></div>'
                    + '<div class="app-card-desc">'+(app.description||'')+'</div>'
                    + '<div class="app-card-actions">'+actions+'</div>'
                    + '</div>';

                // 列表模式行：软件（图标+名称+版本）/功能/状态/作者/描述/操作
                listRows += '<tr>'
                    + '<td><div class="app-list-software">'
                    + '<span class="app-list-icon">' + renderAppIcon(app.icon, app.icon_url) + '</span>'
                    + '<span class="app-list-name">' + app.name + '</span>'
                    + '<span class="app-card-version">v'+app.version+'</span>'
                    + (app.is_system ? '<span style="background:#e3f2fd;color:#1976d2;padding:2px 8px;border-radius:10px;font-size:12px;">系统</span>' : '')
                    + (app.has_update ? '<span style="background:#fff3e0;color:#ff9800;padding:2px 8px;border-radius:10px;font-size:12px;">有更新</span>' : '')
                    + '</div></td>'
                    + '<td><div class="app-list-feature">'
                    + '<span class="app-card-backup-btn" onclick="openBackupDialog(\''+app.app_id+'\',\''+app.name+'\')"><i class="fa fa-database"></i> 备份</span>'
                    + '<span class="app-card-doc-btn" onclick="openAppDocs(\''+app.app_id+'\',\''+app.name.replace(/'/g, "\\'")+'\')"><i class="fa fa-book"></i> 文档</span>'
                    + '</div></td>'
                    + '<td>' + statusBadge + '</td>'
                    + '<td>' + (app.author || '-') + '</td>'
                    + '<td class="col-desc"><div class="app-list-desc" title="'+(app.description||'').replace(/"/g, '&quot;')+'">'+(app.description||'')+'</div></td>'
                    + '<td><div class="app-list-actions">' + actions + '</div></td>'
                    + '</tr>';
            });

            if (currentViewMode === 'list') {
                $('#appList').html('').hide();
                $('#appListTable').html('<table><thead><tr><th>软件</th><th>功能</th><th>状态</th><th>作者</th><th class="col-desc">描述</th><th>操作</th></tr></thead><tbody>' + listRows + '</tbody></table>').show();
                applyListAdapt();
            } else {
                $('#appListTable').html('').hide();
                $('#appList').html(html).show();
            }
            $('#enabledCount').text(enabled);
            $('#disabledCount').text(disabled);
    }

    function renderUninstalledApps(apps) {
        apps = applySearch(apps);

        if (apps.length === 0) {
            $('#appList').html('');
            $('#appListTable').html('').hide();
            $('#appEmpty').show();
            if (appSearchKeyword) {
                $('#emptyText').text('未找到匹配「' + appSearchKeyword + '」的应用');
                $('#emptyHint').text('请更换关键词重试');
            } else {
                $('#emptyText').text('暂无未安装的应用');
                $('#emptyHint').text('所有可用应用均已安装');
            }
            return;
        }
        $('#appEmpty').hide();

        var html = '';
        var listRows = '';
        apps.forEach(function(app, idx) {
            html += '<div class="app-card">'
                + '<div class="app-card-top">'
                + '<div class="app-card-icon">' + renderAppIcon(app.icon, app.icon_url) + '</div>'
                + '<div class="app-card-body">'
                + '<div class="app-card-head">'
                + '<span class="app-card-name">'+app.name+'</span>'
                + '<div class="app-card-head-row">'
                + '<span class="app-card-version">v'+app.version+'</span>'
                + '<span class="app-card-badge installed">未安装</span>'
                + (app.author ? '<span style="font-size:13px;color:#999;">by '+app.author+'</span>' : '')
                + '<span class="app-card-doc-btn" onclick="openAppDocs(\''+app.app_id+'\',\''+app.name.replace(/'/g, "\\'")+'\')"><i class="fa fa-book"></i> 文档</span>'
                + '</div></div>'
                + '</div></div>'
                + '<div class="app-card-desc">'+(app.description||'')+'</div>'
                + '<div class="app-card-actions">'
                + '<button class="layui-btn layui-btn-sm layui-btn-normal" onclick="installFromMarket(\''+app.app_id+'\',\''+app.name+'\')"><i class="fa fa-download"></i> 安装</button>'
                + '<button class="layui-btn layui-btn-sm layui-btn-primary" onclick="exportApp(\''+app.app_id+'\',\''+app.name+'\')"><i class="fa fa-file-archive-o"></i> 导出</button>'
                + '<button class="layui-btn layui-btn-sm layui-btn-danger" onclick="deleteAppFiles(\''+app.app_id+'\',\''+app.name+'\')"><i class="fa fa-trash"></i> 删除</button>'
                + '</div>'
                + '</div>';

            // 列表模式行：软件（图标+名称+版本）/功能/状态/作者/描述/操作
            var uninstalledBadge = '<span class="app-card-badge installed">未安装</span>';
            listRows += '<tr>'
                + '<td><div class="app-list-software">'
                + '<span class="app-list-icon">' + renderAppIcon(app.icon, app.icon_url) + '</span>'
                + '<span class="app-list-name">' + app.name + '</span>'
                + '<span class="app-card-version">v'+app.version+'</span>'
                + '</div></td>'
                + '<td><div class="app-list-feature">'
                + '<span class="app-card-doc-btn" onclick="openAppDocs(\''+app.app_id+'\',\''+app.name.replace(/'/g, "\\'")+'\')"><i class="fa fa-book"></i> 文档</span>'
                + '</div></td>'
                + '<td>' + uninstalledBadge + '</td>'
                + '<td>' + (app.author || '-') + '</td>'
                + '<td class="col-desc"><div class="app-list-desc" title="'+(app.description||'').replace(/"/g, '&quot;')+'">'+(app.description||'')+'</div></td>'
                + '<td><div class="app-list-actions">'
                + '<button class="layui-btn layui-btn-sm layui-btn-normal" onclick="installFromMarket(\''+app.app_id+'\',\''+app.name+'\')"><i class="fa fa-download"></i> 安装</button>'
                + '<button class="layui-btn layui-btn-sm layui-btn-primary" onclick="exportApp(\''+app.app_id+'\',\''+app.name+'\')"><i class="fa fa-file-archive-o"></i> 导出</button>'
                + '<button class="layui-btn layui-btn-sm layui-btn-danger" onclick="deleteAppFiles(\''+app.app_id+'\',\''+app.name+'\')"><i class="fa fa-trash"></i> 删除</button>'
                + '</div></td>'
                + '</tr>';
        });

        if (currentViewMode === 'list') {
            $('#appList').html('').hide();
            $('#appListTable').html('<table><thead><tr><th>软件</th><th>功能</th><th>状态</th><th>作者</th><th class="col-desc">描述</th><th>操作</th></tr></thead><tbody>' + listRows + '</tbody></table>').show();
            applyListAdapt();
        } else {
            $('#appListTable').html('').hide();
            $('#appList').html(html).show();
        }
    }

    window.installFromMarket = function(appId, appName) {
        layer.confirm('确定要安装「' + appName + '」应用吗？', {icon:3}, function(idx) {
            layer.close(idx);
            openParentMenuDialog(appId, appName);
        });
    };

    // 各终端菜单的中文名称
    var INSTALL_TERMINAL_LABELS = {admin: '后台', user: '用户端', home: '前端'};

    // 检测应用声明的菜单终端，再选择菜单安装位置
    window.openParentMenuDialog = function(appId, appName) {
        var loadIdx = layer.load(2, {content: '正在检测「'+appName+'」菜单终端...', time: 0});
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
                    doInstallApp(appId, appName, {});
                    return;
                }
                openMenuSelectDialog(appId, appName, activeTerminals);
            },
            error: function() {
                layer.close(loadIdx);
                // 检测失败时兜底仅显示后台菜单选择
                openMenuSelectDialog(appId, appName, ['admin']);
            }
        });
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
                                options += '<option value="' + menu.id + '">' + menu.name + '</option>';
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
                    doInstallApp(appId, appName, parentMenuIds);
                });
            }
        });
    }

    // 自适应宽度的加载提示层：layer.load 宽度固定，长文案会出现左右滚动条；
    // 用 area:auto 按内容撑开，maxWidth 保证最大不超过 700px（窄屏再收窄）
    function openAutoWidthLoading(text) {
        var widthLimit = Math.min(700, $(window).width() - 30);
        var safeText = $('<div>').text(text).html();
        return layer.open({
            type: 1,
            title: false,
            closeBtn: 0,
            shade: 0.01,
            shadeClose: false,
            scrollbar: false,
            area: 'auto',
            maxWidth: widthLimit,
            content: '<div style="padding:22px 26px;display:flex;align-items:center;gap:12px;">'
                + '<i class="layui-icon layui-icon-loading layui-anim layui-anim-rotate layui-anim-loop" style="font-size:26px;color:#1e9fff;flex-shrink:0;"></i>'
                + '<span style="font-size:14px;color:#333;line-height:1.5;">' + safeText + '</span>'
                + '</div>'
        });
    }

    // 执行安装请求
    window.doInstallApp = function(appId, appName, parentMenuIds) {
        var loadIdx = openAutoWidthLoading('正在安装「'+appName+'」，请耐心等待...');
        $.ajax({
            url: '/api/admin/apps/' + appId + '/local-install',
            type: 'POST',
            data: {parent_menu_ids: parentMenuIds || {}},
            timeout: 600000,
            dataType: 'json',
            success: function(res) {
                layer.close(loadIdx);
                if (res.code === 0) {
                    loadApps();
                    if (top.PearAdmin && top.PearAdmin.refreshMenu) top.PearAdmin.refreshMenu();
                    promptEnableApp(appId, appName);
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
                        loadApps();
                        if (top.PearAdmin && top.PearAdmin.refreshMenu) top.PearAdmin.refreshMenu();
                        promptEnableApp(appId, appName);
                        return;
                    }
                    if (res && res.message) {
                        showErrorDialog(res.message);
                        return;
                    }
                } catch(e) {}
                showErrorDialog('安装失败，请稍后重试 (HTTP ' + (xhr.status || 'unknown') + ')');
            }
        });
    };

    window.deleteAppFiles = function(appId, appName) {
        var contentHtml = '<div style="padding:20px;">'
            + '<div style="text-align:center;margin-bottom:15px;">'
            + '<i class="fa fa-exclamation-triangle" style="font-size:36px;color:#ff5722;"></i>'
            + '<h3 style="margin:10px 0 5px;">确认删除「<span id="dlgDeleteName"></span>」</h3>'
            + '</div>'
            + '<div style="background:#fff3e0;padding:12px 15px;border-radius:6px;margin-bottom:15px;font-size:13px;color:#e65100;">'
            + '<p>此操作将永久删除应用的所有文件，此操作不可恢复！</p>'
            + '</div>'
            + '<div style="margin-bottom:15px;">'
            + '<label style="font-size:13px;color:#666;">请输入「<span id="dlgDeleteConfirmName"></span>」确认删除：</label>'
            + '<input type="text" id="dlgDeleteInput" class="layui-input" style="margin-top:5px;" placeholder="请输入应用名称">'
            + '</div>'
            + '<div style="text-align:center;">'
            + '<button type="button" class="layui-btn layui-btn-primary" id="dlgBtnCancelDelete">取消</button>'
            + '<button type="button" class="layui-btn layui-btn-danger" id="dlgBtnDoDelete" disabled>确认删除</button>'
            + '</div></div>';

        layer.open({
            type: 1,
            title: '确认删除',
            area: ['420px', '440px'],
            content: contentHtml,
            success: function(layero) {
                layero.find('#dlgDeleteName').text(appName);
                layero.find('#dlgDeleteConfirmName').text(appName);
                var confirmInput = layero.find('#dlgDeleteInput');
                var btnDelete = layero.find('#dlgBtnDoDelete');
                confirmInput.on('input', function() {
                    btnDelete.prop('disabled', $(this).val() !== appName);
                });
                layero.find('#dlgBtnCancelDelete').on('click', function() { layer.closeAll(); });
                btnDelete.on('click', function() {
                    if (confirmInput.val() !== appName) return;
                    var loadIdx = layer.load(2);
                    $.post('/api/admin/apps/' + appId + '/delete', function(res) {
                        layer.close(loadIdx);
                        if (res.code === 0) {
                            clearPendingUpdate(appId);
                            layer.msg('删除成功', {icon:1});
                            layer.closeAll();
                            loadApps();
                        } else {
                            layer.msg(res.message, {icon:2});
                        }
                    });
                });
            }
        });
    };

    $('#appTabs').on('click', '.app-tab', function() {
        var tab = $(this).data('tab');
        if (tab === currentTab) return;

        $('.app-tab').removeClass('active');
        $(this).addClass('active');
        currentTab = tab;

        // 未安装列表无更新/安装时间字段，排序下拉不可用
        $('#appSortSelect').prop('disabled', tab !== 'installed');

        if (tab === 'installed') {
            $.get('/api/admin/apps', function(res) {
                if (res.code !== 0) { layer.msg(res.message, {icon:2}); return; }
                renderInstalledApps(res.data || []);
            });
        } else if (tab === 'uninstalled') {
            $.get('/api/admin/apps/available', function(res) {
                if (res.code !== 0) { layer.msg(res.message, {icon:2}); return; }
                allAvailableApps = res.data || {};
                renderUninstalledApps(allAvailableApps.uninstalled_apps || []);
            });
        }
    });

    // 读取系统保存的显示模式（config_items: admin_app_view_mode），成功后加载应用数据
    function initViewMode() {
        $.get('/api/admin/config-items', { keyword: 'admin_app_view_mode' }, function(res) {
            if (res.code === 0 && Array.isArray(res.data) && res.data.length) {
                var saved = String((res.data[0].value || 'card')).toLowerCase();
                if (saved === 'list' || saved === 'card') {
                    currentViewMode = saved;
                    $('#appViewToggle .app-view-btn').removeClass('active')
                        .filter('[data-view="' + saved + '"]').addClass('active');
                }
            }
            loadApps();
        }).fail(function() { loadApps(); });
    }

    initViewMode();

    // ===== 列表模式自适应：检测表格真实溢出（拥挤），先收窄描述列，仍溢出则隐藏描述列 =====
    function applyListAdapt() {
        var el = document.getElementById('appListTable');
        if (!el) return;
        var table = el.querySelector('table');
        if (!table) { el.classList.remove('narrow-desc', 'hide-desc'); return; }
        // 溢出判定以"无档状态"为基准逐级升级：先移除档位测量，溢出则收窄，仍溢出再隐藏
        el.classList.remove('narrow-desc', 'hide-desc');
        if (table.scrollWidth > el.clientWidth + 1) {
            el.classList.add('narrow-desc');
            if (table.scrollWidth > el.clientWidth + 1) {
                el.classList.add('hide-desc');
            }
        }
    }

    if (window.ResizeObserver) {
        new ResizeObserver(function() { applyListAdapt(); })
            .observe(document.getElementById('appListTable'));
    } else {
        $(window).on('resize', applyListAdapt);
    }

    $('#appSearch').on('input', function() {
        appSearchKeyword = this.value;
        if (currentTab === 'installed') {
            renderInstalledApps(installedAppsCache);
        } else {
            renderUninstalledApps(allAvailableApps.uninstalled_apps || []);
        }
    });

    $('#btnUpload').on('click', function() {
        openUploadDialog('上传安装应用', '/api/admin/apps/upload', function(res) { return res.message || '操作成功'; });
    });

    // 通用悬停提示：带 data-tip 属性的元素（含动态渲染），鼠标移入显示 layui tips，移出自动关闭
    $(document).on('mouseenter', '[data-tip]', function() {
        layer.closeAll('tips');
        layer.tips($(this).attr('data-tip'), this, {tips: [1, '#666']});
    }).on('mouseleave', '[data-tip]', function() {
        layer.closeAll('tips');
    });

    // ===== 检查更新（电脑管家式：点击弹窗先播放扫描动画，检测完成展示可升级列表） =====
    var chkDlgIndex = null;   // 检查更新弹窗层索引
    var chkScanTimer = null;  // 扫描轮播定时器

    $('#btnCheckUpdates').on('click', function() {
        openCheckUpdatesDialog();
    });

    function openCheckUpdatesDialog() {
        stopScanAnimation();
        if (chkDlgIndex !== null) layer.close(chkDlgIndex);
        chkDlgIndex = layer.open({
            type: 1,
            title: '检查更新',
            area: ['500px', 'auto'],
            content: '<div class="chk-wrap"><div class="chk-scanning">'
                + '<div class="chk-scan-ring"></div>'
                + '<div class="chk-scan-text">正在检查应用更新，请稍候...</div>'
                + '<div class="chk-scan-app" id="chkScanApp"></div>'
                + '<div class="chk-scan-count" id="chkScanCount"></div>'
                + '</div></div>',
            end: function() { chkDlgIndex = null; stopScanAnimation(); }
        });
        startScanAnimation();
        $.post('/api/admin/apps/check-updates', function(res) {
            stopScanAnimation();
            if (chkDlgIndex === null) return;
            if (res.code !== 0) {
                layer.close(chkDlgIndex); chkDlgIndex = null;
                layer.msg(res.message, {icon:2});
                return;
            }
            var updates = res.data || [];
            // 重建待升级状态（全量结果，含清空），供下次加载直接显示"有更新"徽标
            rebuildPendingUpdates(updates);
            refreshUpdateBadge();
            renderCheckResult(updates);
        }).fail(function() {
            stopScanAnimation();
            if (chkDlgIndex === null) return;
            layer.close(chkDlgIndex); chkDlgIndex = null;
            layer.msg('检查更新失败，请检查网络连接', {icon:2});
        });
    }

    // 扫描轮播：快速轮播已安装应用，模拟逐个检测的过程感
    function startScanAnimation() {
        var apps = (installedAppsCache || []);
        var i = 0;
        function tick() {
            var $app = $('#chkScanApp'), $count = $('#chkScanCount');
            if (!$app.length) { stopScanAnimation(); return; }
            if (!apps.length) {
                $app.html('<i class="fa fa-cloud"></i>正在连接更新服务器');
                return;
            }
            var app = apps[i % apps.length];
            i++;
            $app.html('<i class="fa fa-cube"></i>' + app.name);
            $count.text('已检测 ' + Math.min(i, apps.length) + ' / ' + apps.length + ' 个应用');
        }
        tick();
        chkScanTimer = setInterval(tick, 120);
    }

    function stopScanAnimation() {
        if (chkScanTimer) { clearInterval(chkScanTimer); chkScanTimer = null; }
    }

    // 渲染检测结果：无更新显示"全部最新"，有更新逐项列出（图标/版本变化/升级按钮）
    function renderCheckResult(updates) {
        var totalCount = (installedAppsCache || []).length;
        var html;
        if (!updates.length) {
            html = '<div class="chk-wrap">'
                + '<div class="chk-all-ok"><i class="fa fa-check-circle"></i>'
                + '<div class="txt">所有应用均为最新版本</div>'
                + '<div class="sub">共检测 ' + totalCount + ' 个已安装应用，均无需升级</div>'
                + '</div></div>';
        } else {
            var items = '';
            updates.forEach(function(u) {
                var cached = (installedAppsCache || []).find(function(a) { return a.app_id === u.app_id; });
                var iconHtml = (cached && (cached.icon || cached.icon_url)) ? renderAppIcon(cached.icon, cached.icon_url) : '<i class="fa fa-puzzle-piece"></i>';
                var safeName = u.name.replace(/'/g, "\\'");
                var versionsJson = JSON.stringify(u.available_versions || []).replace(/"/g, '&quot;');
                items += '<div class="chk-item" data-app-id="' + u.app_id + '">'
                    + '<div class="chk-item-icon">' + iconHtml + '</div>'
                    + '<div class="chk-item-info">'
                    + '<div class="chk-item-name">' + u.name + '</div>'
                    + '<div class="chk-item-versions"><span class="ver-old">v' + u.current_version + '</span><span class="ver-arrow"><i class="fa fa-long-arrow-right"></i></span><span class="ver-new">v' + u.latest_version + '</span></div>'
                    + '</div>'
                    + '<div class="chk-item-actions">'
                    + '<button class="layui-btn layui-btn-xs layui-btn-normal" data-tip="在线升级应用到最新版本" onclick="upgradeApp(\'' + u.app_id + '\',\'' + safeName + '\',' + versionsJson + ')">在线升级</button>'
                    + '<button class="layui-btn layui-btn-xs layui-btn-primary" data-tip="使用本地应用升级包升级应用" onclick="manualUpgrade(\'' + u.app_id + '\',\'' + safeName + '\')">手动升级</button>'
                    + '</div></div>';
            });
            html = '<div class="chk-wrap">'
                + '<div class="chk-result-head">'
                + '<div class="chk-head-icon warn"><i class="fa fa-cloud-download"></i></div>'
                + '<div><div class="chk-head-title">发现 <span class="chk-stat-count">' + updates.length + '</span> 个应用可升级</div>'
                + '<div class="chk-head-sub">升级前建议先使用「备份」功能备份应用，以防升级失败可恢复</div></div>'
                + '</div>'
                + '<div class="chk-list">' + items + '</div>'
                + '</div>';
        }
        $('#layui-layer' + chkDlgIndex + ' .layui-layer-content').html(html);
    }

    // 升级成功后：若检查更新弹窗仍打开，将对应行标记为"已升级"并刷新统计，全部完成后切换为"全部最新"视图
    function markCheckItemUpgraded(appId, version) {
        if (chkDlgIndex === null) return;
        var $dlg = $('#layui-layer' + chkDlgIndex);
        if (!$dlg.length) { chkDlgIndex = null; return; }
        var $item = $dlg.find('.chk-item[data-app-id="' + appId + '"]');
        if (!$item.length || $item.hasClass('done')) return;
        if (version) $item.find('.ver-new').text('v' + version);
        $item.addClass('done');
        $item.find('.chk-item-actions').html('<span class="chk-item-done-tag"><i class="fa fa-check-circle"></i>已升级</span>');
        var remaining = $dlg.find('.chk-item').not('.done').length;
        $dlg.find('.chk-stat-count').text(remaining);
        if (remaining === 0) {
            setTimeout(function() {
                if (chkDlgIndex !== null) renderCheckResult([]);
            }, 900);
        }
    }

    window.exportApp = function(appId, appName) {
        layer.confirm('确定要导出「' + appName + '」应用包吗？', {icon:3}, function(idx) {
            layer.close(idx);
            var loadIdx = layer.load(2);
            var xhr = new XMLHttpRequest();
            xhr.open('GET', '/api/admin/apps/' + appId + '/export', true);
            xhr.setRequestHeader('X-CSRF-TOKEN', '{{ csrf_token() }}');
            xhr.responseType = 'blob';
            xhr.onload = function() {
                layer.close(loadIdx);
                if (xhr.status === 401) {
                    layer.msg('登录已过期，请重新登录', {icon: 2, time: 1500}, function() {
                        window.location.href = '/admin/login?redirect=' + encodeURIComponent(window.location.pathname + window.location.search);
                    });
                    return;
                }
                if (xhr.status === 200) {
                    var blob = xhr.response;
                    var contentDisposition = xhr.getResponseHeader('Content-Disposition');
                    var fileName = appId + '.zip';
                    if (contentDisposition) {
                        var matches = contentDisposition.match(/filename[^;=\n]*=((['"]).*?\2|[^;\n]*)/);
                        if (matches && matches[1]) {
                            fileName = matches[1].replace(/['"]/g, '');
                        }
                    }
                    var url = window.URL.createObjectURL(blob);
                    var a = document.createElement('a');
                    a.href = url;
                    a.download = fileName;
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    window.URL.revokeObjectURL(url);
                    layer.msg('导出成功', {icon:1});
                } else {
                    layer.msg('导出失败', {icon:2});
                }
            };
            xhr.onerror = function() {
                layer.close(loadIdx);
                layer.msg('导出失败', {icon:2});
            };
            xhr.send();
        });
    };

    // 卸载被拦截：应用仍为启用状态时，弹出对话框引导用户先禁用；点"禁用应用"则直接禁用，否则不做操作
    function handleUninstallBlocked(appId, appName, message) {
        var pattern = /请先禁用应用/;
        if (!message || !pattern.test(String(message))) return false;
        layer.confirm('「' + appName + '」当前仍处于启用状态，请先禁用应用再进行卸载操作。', {
            icon: 0,
            title: '操作提示',
            btn: ['禁用应用', '取消']
        }, function(idx) {
            layer.close(idx);
            var loadIdx = layer.load(2);
            $.post('/api/admin/apps/'+appId+'/disable', function(res) {
                layer.close(loadIdx);
                if (res.code === 0) {
                    layer.msg('已禁用应用，可再次点击「卸载」继续操作', {icon:1});
                } else {
                    layer.msg(res.message || '禁用失败', {icon:2});
                }
                loadApps();
                if (top.PearAdmin && top.PearAdmin.refreshMenu) top.PearAdmin.refreshMenu();
            });
        });
        return true;
    }

    window.toggleApp = function(appId, action) {
        var actionLabel = action === 'enable' ? '启用' : '禁用';
        layer.confirm('确定要'+actionLabel+'此应用吗？', {icon:3}, function(idx) {
            layer.close(idx);
            var loadIdx = layer.load(2);
            $.post('/api/admin/apps/'+appId+'/'+action, function(res) {
                layer.close(loadIdx);
                if (res.code === 0) {
                    layer.msg(actionLabel+'成功', {icon:1});
                    loadApps();
                    // 无刷新更新侧边菜单
                    if (top.PearAdmin && top.PearAdmin.refreshMenu) top.PearAdmin.refreshMenu();
                } else {
                    layer.msg(res.message, {icon:2});
                }
            });
        });
    };

    window.uninstallApp = function(appId, appName) {
        var contentHtml = '<div style="padding:20px;">'
            + '<div style="text-align:center;margin-bottom:15px;">'
            + '<i class="fa fa-exclamation-triangle" style="font-size:36px;color:#ff5722;"></i>'
            + '<h3 style="margin:10px 0 5px;">确认卸载「<span id="dlgUninstallName"></span>」</h3>'
            + '</div>'
            + '<div style="background:#fff3e0;padding:12px 15px;border-radius:6px;margin-bottom:15px;font-size:13px;color:#e65100;">'
            + '<p>此操作将删除以下内容：</p>'
            + '<ul style="padding-left:20px;margin-top:5px;"><li>数据库表</li><li>菜单项</li><li>配置项</li><li>权限项</li><li>静态资源</li></ul>'
            + '<p style="margin-top:8px;font-weight:600;">应用文件将保留，可重新安装或手动删除！</p>'
            + '</div>'
            + '<div style="margin-bottom:15px;">'
            + '<label style="font-size:13px;color:#666;">请输入「<span id="dlgUninstallConfirmName"></span>」确认卸载：</label>'
            + '<input type="text" id="dlgUninstallInput" class="layui-input" style="margin-top:5px;" placeholder="请输入应用名称">'
            + '</div>'
            + '<div style="text-align:center;">'
            + '<button type="button" class="layui-btn layui-btn-primary" id="dlgBtnCancelUninstall">取消</button>'
            + '<button type="button" class="layui-btn layui-btn-danger" id="dlgBtnDoUninstall" disabled>确认卸载</button>'
            + '</div></div>';

        layer.open({
            type: 1,
            title: '确认卸载',
            area: ['420px', '520px'],
            content: contentHtml,
            success: function(layero) {
                layero.find('#dlgUninstallName').text(appName);
                layero.find('#dlgUninstallConfirmName').text(appName);
                var confirmInput = layero.find('#dlgUninstallInput');
                var btnUninstall = layero.find('#dlgBtnDoUninstall');
                confirmInput.on('input', function() {
                    btnUninstall.prop('disabled', $(this).val() !== appName);
                });
                layero.find('#dlgBtnCancelUninstall').on('click', function() { layer.closeAll(); });
                btnUninstall.on('click', function() {
                    if (confirmInput.val() !== appName) return;
                    var loadIdx = openAutoWidthLoading('正在卸载「'+appName+'」，请耐心等待...');
                    $.ajax({
                        url: '/api/admin/apps/'+appId+'/uninstall',
                        type: 'POST',
                        timeout: 600000,
                        dataType: 'json',
                        success: function(res) {
                            layer.close(loadIdx);
                            if (res.code === 0) {
                                clearPendingUpdate(appId);
                                layer.msg('卸载成功', {icon:1, time:1500}, function() {
                                    layer.closeAll();
                                    loadApps();
                                    if (top.PearAdmin && top.PearAdmin.refreshMenu) top.PearAdmin.refreshMenu();
                                });
                            } else if (handleUninstallBlocked(appId, appName, res && res.message)) {
                                // 已用"请先禁用应用"对话框接管，无需额外提示
                            } else {
                                layer.msg(res.message || '卸载失败', {icon:2, time:3000});
                            }
                        },
                        error: function(xhr) {
                            layer.close(loadIdx);
                            if (xhr.status === 401) return;
                            // 尝试解析响应体，后端可能已成功但连接异常断开
                            try {
                                var res = JSON.parse(xhr.responseText);
                                if (res && res.code === 0) {
                                    clearPendingUpdate(appId);
                                    layer.msg('卸载成功', {icon:1, time:1500}, function() {
                                        layer.closeAll();
                                        loadApps();
                                        if (top.PearAdmin && top.PearAdmin.refreshMenu) top.PearAdmin.refreshMenu();
                                    });
                                    return;
                                }
                                if (res && res.message) {
                                    if (!handleUninstallBlocked(appId, appName, res.message)) {
                                        layer.msg(res.message, {icon:2, time:3000});
                                    }
                                    return;
                                }
                            } catch(e) {}
                            layer.msg('卸载请求失败，请稍后重试 (HTTP ' + (xhr.status || 'unknown') + ')', {icon:2, time:3000});
                        }
                    });
                });
            }
        });
    };

    // 2.1.192：升级版本号比较（按段数值比较，缺段按 0）
    function compareUpgradeVersions(v1, v2) {
        var parts1 = String(v1 || '0').split('.');
        var parts2 = String(v2 || '0').split('.');
        var len = Math.max(parts1.length, parts2.length);
        for (var i = 0; i < len; i++) {
            var n1 = parseInt(parts1[i], 10) || 0;
            var n2 = parseInt(parts2[i], 10) || 0;
            if (n1 < n2) return -1;
            if (n1 > n2) return 1;
        }
        return 0;
    }

    window.upgradeApp = function(appId, appName, availableVersions, skipStatusCheck) {
        // 升级前检查应用状态：启用中的应用需先禁用（与卸载拦截一致），禁用成功后自动继续升级
        if (!skipStatusCheck) {
            var cachedApp = (installedAppsCache || []).find(function(a) { return a.app_id === appId; });
            if (cachedApp && cachedApp.status === 1) {
                layer.confirm('「' + appName + '」当前仍处于启用状态，请先禁用应用再进行升级操作。', {
                    icon: 0,
                    title: '操作提示',
                    btn: ['禁用并继续升级', '取消']
                }, function(idx) {
                    layer.close(idx);
                    var loadIdx = layer.load(2);
                    $.post('/api/admin/apps/'+appId+'/disable', function(res) {
                        layer.close(loadIdx);
                        if (res.code === 0) {
                            loadApps();
                            if (top.PearAdmin && top.PearAdmin.refreshMenu) top.PearAdmin.refreshMenu();
                            layer.msg('已禁用应用，正在继续升级', {icon:1, time:1200}, function() {
                                window.upgradeApp(appId, appName, availableVersions, true);
                            });
                        } else {
                            layer.msg(res.message || '禁用失败', {icon:2});
                        }
                    });
                });
                return;
            }
        }

        // 若未传入版本列表，先调用 checkUpdates 获取
        if (!availableVersions || !availableVersions.length) {
            var loadIdx0 = layer.load(2);
            $.post('/api/admin/apps/check-updates', function(res) {
                layer.close(loadIdx0);
                if (res.code !== 0) { layer.msg(res.message, {icon:2}); return; }
                var updateInfo = (res.data || []).find(function(u) { return u.app_id === appId; });
                if (!updateInfo) {
                    layer.msg('没有可用的更新', {icon:1});
                    return;
                }
                var nextVersions = updateInfo.available_versions || [];
                if (!nextVersions.length) {
                    layer.msg('没有可用的更新', {icon:1});
                    return;
                }
                // 透传 skipStatusCheck：禁用成功后重入时不得再依赖可能尚未回填的 installedAppsCache 做二次拦截
                window.upgradeApp(appId, appName, nextVersions, skipStatusCheck);
            }).fail(function() {
                layer.close(loadIdx0);
                layer.msg('获取更新信息失败', {icon:2});
            });
            return;
        }

        var currentVersion = (window.currentAppVersions && window.currentAppVersions[appId]) || '?';

        // 2.1.192：升级版本列表按版本号从新到旧排列——最新版本置顶并默认选中，其它旧版本默认收起
        var sortedUpgradeVersions = availableVersions.map(function(v, idx) {
            return { item: v, index: idx };
        }).sort(function(a, b) {
            return compareUpgradeVersions(b.item.version, a.item.version);
        });
        var latestUpgrade = sortedUpgradeVersions.length ? sortedUpgradeVersions[0] : null;
        var olderUpgradeVersions = sortedUpgradeVersions.slice(1);

        var renderUpgradeOption = function(entry, label, checked) {
            var v = entry.item;
            return '<div style="padding:8px 0;border-bottom:1px solid #f0f0f0;">'
                + '<input type="radio" name="upgrade_version" value="' + v.version + '" title="v' + v.version + ' ' + label + '" ' + (checked ? 'checked' : '') + '>'
                + '<div class="app-upgrade-changelog" data-changelog-idx="' + entry.index + '" style="padding-left:24px;color:#999;font-size:12px;margin-top:4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">' + (v.changelog || '无更新日志') + '</div>'
                + '</div>';
        };

        // 构建版本选择 HTML
        var radioHtml = '<div style="padding:15px;">'
            + '<div style="margin-bottom:10px;color:#666;">当前版本：<strong style="color:#333;">v' + currentVersion + '</strong></div>'
            + '<div style="margin-bottom:12px;padding:8px 12px;background:#fff8e1;border-left:3px solid #ff9800;color:#e65100;font-size:13px;">'
            + '<i class="fa fa-exclamation-triangle"></i> 升级前请先使用「备份」功能备份应用，以防升级失败可恢复'
            + '</div>'
            + '<form class="layui-form" id="upgradeVersionForm">';

        // 最新版本置顶、默认选中
        if (latestUpgrade) {
            radioHtml += renderUpgradeOption(latestUpgrade, '（最新版本）', true);
        }
        // 其它版本默认收起，点击折叠条展开/收起（仍从新到旧；最末一条即「下一小步」标单步升级推荐）
        if (olderUpgradeVersions.length) {
            radioHtml += '<div class="upgrade-older-toggle" data-upgrade-older-toggle role="button" tabindex="0" aria-expanded="false">'
                + '<span>其它版本（' + olderUpgradeVersions.length + ' 个）</span><i class="fa fa-angle-down" aria-hidden="true"></i>'
                + '</div>'
                + '<div class="upgrade-older-list" data-upgrade-older-list style="display:none;max-height:300px;overflow-y:auto;">';
            olderUpgradeVersions.forEach(function(entry, i) {
                var label = i === olderUpgradeVersions.length - 1 ? '（单步升级，推荐）' : '（跳跃升级）';
                radioHtml += renderUpgradeOption(entry, label, false);
            });
            radioHtml += '</div>';
        }

        // 追加「一键升级到最新版」单选选项（逐级自动升级）
        radioHtml += '<div style="padding:8px 0;border-bottom:1px solid #f0f0f0;">'
            + '<input type="radio" name="upgrade_version" value="__auto__" title="一键升级到最新版">'
            + '<i class="fa fa-question-circle" id="autoUpgradeTip" style="color:#999;cursor:pointer;margin-left:4px;"></i>'
            + '</div>';

        radioHtml += '</form></div>';

        layer.open({
            type: 1,
            title: '升级「' + appName + '」',
            area: ['500px', '450px'],
            content: radioHtml,
            btn: ['我已备份，确认升级', '先去备份', '取消'],
            success: function(layero, index) {
                layui.form.render('radio');
                // 「一键升级到最新版」问号图标：鼠标悬停显示 layui tips 说明
                layero.find('#autoUpgradeTip').off('mouseenter').on('mouseenter', function() {
                    layer.tips('按版本自动升级到最新（逐级升级，任一步失败即停止）！', this, {tips: [1, '#666']});
                });
                // 更新日志单行截断：仅溢出的版本显示「查看详情」，点击弹层以 Markdown 展示完整更新日志
                var setupUpgradeChangelogDetails = function() {
                    layero.find('.app-upgrade-changelog').each(function() {
                        var $log = $(this);
                        if ($log.attr('data-detail-bound') || $log[0].clientHeight <= 0) return;
                        $log.attr('data-detail-bound', '1');
                        if ($log[0].scrollHeight <= $log[0].clientHeight + 1) return;
                        var item = availableVersions[parseInt($log.attr('data-changelog-idx'), 10)] || {};
                        var changelog = (item.changelog || '').trim().replace(/^\d+\.\d+\.\d+:\s*/, '');
                        var version = item.version || '';
                        $('<a href="javascript:;" style="display:inline-block;margin:4px 0 0 24px;color:#1e9fff;font-size:12px;cursor:pointer;">查看详情</a>')
                            .on('click', function() {
                                layer.open({
                                    type: 1,
                                    title: 'v' + version + ' 更新日志详情',
                                    area: ['680px', 'auto'],
                                    content: '<div style="padding:15px 20px;max-height:60vh;overflow-y:auto;font-size:14px;line-height:1.8;color:#333;">' + (changelog ? marked.parse(changelog) : '无更新日志') + '</div>'
                                });
                            })
                            .insertAfter($log);
                    });
                };
                setupUpgradeChangelogDetails();
                // 2.1.192：「其它版本」折叠条——点击展开/收起（展开后对刚显示的更新日志补挂「查看详情」）
                layero.find('[data-upgrade-older-toggle]').off('click').on('click', function() {
                    var $toggle = $(this);
                    var $list = $toggle.next('[data-upgrade-older-list]');
                    if (!$list.length) return;
                    var expand = !$list.is(':visible');
                    $list.toggle(expand);
                    $toggle.toggleClass('is-open', expand).attr('aria-expanded', expand ? 'true' : 'false');
                    if (expand) setupUpgradeChangelogDetails();
                });
            },
            btn2: function() {
                // 打开备份对话框，不关闭当前对话框
                openBackupDialog(appId, appName);
                return false;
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
                    startAutoUpgrade({ appId: appId, appName: appName, versions: availableVersions });
                } else {
                    doUpgrade(appId, targetVersion);
                }
            }
        });
    };

    // ===== 升级包分步下载（断点续传） =====
    // 复用市场分步接口(/api/admin/market/install/{appId}/*):prepare → chunk 循环 → finish;
    // 下载完成后调 upgrade 接口,后端命中缓存包直接跳过下载进入校验部署
    function updateLoadText(loadIdx, text) {
        $('#layui-layer' + loadIdx).find('.layui-layer-content').text(text);
    }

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

    /**
     * 分步下载升级包(断点续传):单片失败退避重试 3 次,断点失配自动从头重来。
     * 返回 {ok:true} 下载完成;{fallback:true} 市场端不支持 Range,由 upgrade 接口自行下载。
     */
    async function downloadUpgradePackage(appId, version, onProgress) {
        var res = await postMarketStep('/api/admin/market/install/' + appId + '/prepare-download', {version: version});
        if (!res.success) throw new Error(res.message || '初始化下载失败');
        if (res.ready) return {ok: true};
        if (!res.range) return {fallback: true};

        var total = Number(res.total);
        if (!isFinite(total) || total <= 0) throw new Error('无法获取升级包大小，请重试');
        var chunkSize = Number(res.chunk_size);
        if (!isFinite(chunkSize) || chunkSize <= 0 || chunkSize > 8 * 1048576) chunkSize = 2 * 1048576;
        var downloaded = Number(res.downloaded);
        if (!isFinite(downloaded) || downloaded < 0) downloaded = 0;
        // 刷新后重入:断点位置立即渲染,再从断点字节继续
        onProgress && onProgress(Math.min(downloaded, total), total);

        var retry = 0;
        var delay = 1000;
        while (true) {
            if (downloaded >= total) {
                var fin = await postMarketStep('/api/admin/market/install/' + appId + '/finish-download', {version: version});
                if (fin.success) return {ok: true};
                if (fin.resync) {
                    // 包损坏已由服务端清除缓存:从头重下
                    downloaded = 0;
                    retry = 0; delay = 1000;
                    onProgress && onProgress(0, total);
                    continue;
                }
                if (typeof fin.downloaded === 'number' && isFinite(fin.downloaded) && fin.downloaded > downloaded) {
                    downloaded = fin.downloaded;
                }
                throw new Error(fin.message || '升级包校验失败');
            }
            try {
                var r = await postMarketStep('/api/admin/market/install/' + appId + '/download-chunk', {
                    version: version,
                    offset: downloaded,
                    length: Math.min(chunkSize, total - downloaded),
                    total: total
                });
                if (!r.success) {
                    if (r.resync) {
                        downloaded = 0;
                        retry = 0; delay = 1000;
                        onProgress && onProgress(0, total);
                        continue;
                    }
                    // 网络中断留下的部分数据已落盘:以服务端返回的实际断点继续
                    if (typeof r.downloaded === 'number' && isFinite(r.downloaded) && r.downloaded > downloaded) {
                        downloaded = r.downloaded;
                    }
                    var err = new Error(r.message || '分片下载失败');
                    if (r.http_code === 429) err.retryDelay = 5000;
                    throw err;
                }
                downloaded = r.downloaded;
                retry = 0; delay = 1000;
                onProgress && onProgress(downloaded, total);
            } catch (err) {
                retry++;
                if (retry > 3) {
                    var percent = total > 0 ? Math.floor(downloaded / total * 100) : 0;
                    throw new Error((err && err.message ? err.message : '下载失败')
                        + '；已下载 ' + percent + '%，重试将从断点继续');
                }
                await new Promise(function(res2) { setTimeout(res2, (err && err.retryDelay) ? err.retryDelay * retry : delay); });
                delay *= 2;
            }
        }
    }

    // 执行升级（升级包分步断点续传下载 + 安装部署）
    async function doUpgrade(appId, targetVersion) {
        var loadIdx = layer.load(2, {content:'正在下载升级包 v' + targetVersion + '...', time:0});
        try {
            var result = await downloadUpgradePackage(appId, targetVersion, function(downloaded, total) {
                var percent = total > 0 ? Math.floor(downloaded / total * 100) : 0;
                updateLoadText(loadIdx, '正在下载升级包 v' + targetVersion + '（' + percent + '% · 支持断点续传）');
            });
            if (!(result && result.fallback)) {
                updateLoadText(loadIdx, '升级包下载完成，正在部署 v' + targetVersion + '...');
            }
        } catch (e) {
            layer.close(loadIdx);
            layer.msg(e.message || '升级包下载失败', {icon:2});
            return;
        }
        $.post('/api/admin/apps/' + appId + '/upgrade?version=' + encodeURIComponent(targetVersion), function(res) {
            layer.close(loadIdx);
            if (res.code === 0) {
                clearPendingUpdate(appId);
                markCheckItemUpgraded(appId, targetVersion);
                layer.msg('升级成功，当前版本：v' + targetVersion, {icon:1}, function() {
                    loadApps();
                    promptEnableAfterUpgrade(appId);
                });
            } else {
                layer.msg(res.message, {icon:2});
            }
        }).fail(function() {
            layer.close(loadIdx);
            layer.msg('升级失败，请检查网络连接', {icon:2});
        });
    }

    // 一键升级到最新版：从当前版本逐级升级，任一步失败即停止并报错
    function startAutoUpgrade(ctx) {
        var versions = (ctx.versions || []).slice();
        if (versions.length === 0) {
            layer.msg('没有可用的升级版本', {icon:2});
            return;
        }
        runAutoUpgradeStep(ctx.appId, ctx.appName, versions, 0);
    }

    async function runAutoUpgradeStep(appId, appName, versions, step) {
        if (step >= versions.length) {
            clearPendingUpdate(appId);
            markCheckItemUpgraded(appId, versions.length ? versions[versions.length - 1].version : '');
            layer.msg('已升级到最新版本', {icon:1}, function() {
                loadApps();
                promptEnableAfterUpgrade(appId);
            });
            return;
        }
        var targetVersion = versions[step].version;
        var loadIdx = layer.load(2, {content:'正在自动升级（' + (step + 1) + '/' + versions.length + '）到 v' + targetVersion + '...', time:0});
        try {
            var result = await downloadUpgradePackage(appId, targetVersion, function(downloaded, total) {
                var percent = total > 0 ? Math.floor(downloaded / total * 100) : 0;
                updateLoadText(loadIdx, '正在自动升级（' + (step + 1) + '/' + versions.length + '）到 v' + targetVersion + '（' + percent + '%）');
            });
            if (!(result && result.fallback)) {
                updateLoadText(loadIdx, '升级包下载完成，正在部署 v' + targetVersion + '...');
            }
        } catch (e) {
            layer.close(loadIdx);
            layer.msg('自动升级在第 ' + (step + 1) + ' 步（v' + targetVersion + '）失败：' + (e.message || '下载失败'), {icon:2}, function() {
                loadApps();
            });
            return;
        }
        $.post('/api/admin/apps/' + appId + '/upgrade?version=' + encodeURIComponent(targetVersion), function(res) {
            layer.close(loadIdx);
            if (res.code === 0) {
                // 本步成功，继续下一步
                runAutoUpgradeStep(appId, appName, versions, step + 1);
            } else if (res.code === 50010 && (res.message || '').indexOf('没有可用的更新') !== -1) {
                // 已升级到最新版，后端提示无可用更新，视为升级完成
                clearPendingUpdate(appId);
                markCheckItemUpgraded(appId, '');
                layer.msg('已升级到最新版本', {icon:1}, function() {
                    loadApps();
                    promptEnableAfterUpgrade(appId);
                });
            } else {
                // 任一步失败即停止并报错
                layer.msg('自动升级在第 ' + (step + 1) + ' 步（v' + targetVersion + '）失败：' + (res.message || '未知错误'), {icon:2}, function() {
                    loadApps();
                });
            }
        }).fail(function() {
            layer.close(loadIdx);
            layer.msg('自动升级在第 ' + (step + 1) + ' 步（v' + targetVersion + '）失败：网络错误', {icon:2}, function() {
                loadApps();
            });
        });
    }

    window.manualUpgrade = function(appId, appName) {
        openUploadDialog('手动升级「' + appName + '」', '/api/admin/apps/upload', function(res) { return res.message || '操作成功'; }, { app_id: appId });
    };

    window.openAppSettings = function(appId, appName) {
        var loadIdx = layer.load(2);
        $.get('/api/admin/apps/' + appId + '/config', function(res) {
            layer.close(loadIdx);
            if (res.code !== 0) { layer.msg(res.message || '获取配置失败', {icon:2}); return; }

            var groups = res.data || [];
            if (groups.length === 0) {
                layer.msg('该应用暂无配置项', {icon:3});
                return;
            }

            var contentHtml = '<div style="padding:20px;">'
                + '<form class="layui-form" lay-filter="appSettingForm_' + appId + '" id="appSettingForm_' + appId + '">';

            for (var gi = 0; gi < groups.length; gi++) {
                var g = groups[gi];
                var items = g.items || [];

                if (gi > 0) {
                    contentHtml += '<div style="margin-top:16px;padding-top:12px;border-top:1px solid #f0f0f0;">';
                }
                contentHtml += '<div style="font-size:14px;font-weight:600;margin-bottom:12px;color:#333;">' + g.title + '</div>';

                if (items.length > 0) {
                    for (var j = 0; j < items.length; j++) {
                        contentHtml += renderConfigItem(items[j]);
                    }
                } else {
                    contentHtml += '<div style="padding:15px;text-align:center;color:#999;font-size:13px;">该分组暂无配置项</div>';
                }

                if (gi > 0) {
                    contentHtml += '</div>';
                }
            }

            contentHtml += '</form>'
                + '<div style="text-align:right;margin-top:18px;padding-top:14px;border-top:1px solid #f0f0f0;">'
                + '<button type="button" class="layui-btn layui-btn-primary" id="dlgBtnCancelSetting">取消</button> '
                + '<button type="button" class="layui-btn" id="dlgBtnSaveSetting" data-app-id="' + appId + '"><i class="fa fa-check"></i> 保存</button>'
                + '</div></div>';

            layer.open({
                type: 1,
                title: '「' + appName + '」应用设置',
                area: ['560px', 'auto'],
                maxHeight: 500,
                content: contentHtml,
                success: function(layero) {
                    form.render();

                    bindImagePreviewsInDialog(layero);

                    layero.find('#dlgBtnCancelSetting').on('click', function() {
                        layer.closeAll();
                    });

                    layero.find('#dlgBtnSaveSetting').on('click', function() {
                        saveAppConfig(appId, layero);
                    });
                }
            });
        }).fail(function() {
            layer.close(loadIdx);
            layer.msg('请求失败', {icon:2});
        });
    };

    function renderConfigItem(item) {
        var val = item.value || '';
        var tips = item.tips ? '<div style="font-size:12px;color:#999;margin-top:4px;line-height:1.5;">' + item.tips + '</div>' : '';
        var html = '<div class="layui-form-item" style="display:flex;align-items:center;margin-bottom:12px;">';
        html += '<label class="layui-form-label" style="width:120px;flex-shrink:0;padding:0 10px 0 0;text-align:right;float:none;">' + item.name + '</label>';
        html += '<div class="layui-input-block" style="margin-left:0!important;flex:1;min-width:0;float:none;">';

        switch (item.type) {
            case 'switch':
                var checked = val === '1' || val === 'true';
                html += '<input type="checkbox" name="' + item.code + '" lay-skin="switch" lay-text="开启|关闭" ' + (checked ? 'checked' : '') + ' data-code="' + item.code + '" data-type="switch">';
                break;
            case 'select':
                var opts = item.options || [];
                html += '<select name="' + item.code + '" data-code="' + item.code + '">';
                for (var i = 0; i < opts.length; i++) {
                    var opt = opts[i];
                    if (typeof opt === 'object') {
                        html += '<option value="' + opt.value + '"' + (opt.value == val ? ' selected' : '') + '>' + opt.label + '</option>';
                    } else {
                        html += '<option value="' + opt + '"' + (opt == val ? ' selected' : '') + '>' + opt + '</option>';
                    }
                }
                html += '</select>';
                break;
            case 'textarea':
                html += '<textarea name="' + item.code + '" class="layui-textarea" data-code="' + item.code + '">' + val + '</textarea>';
                break;
            case 'number':
                html += '<input type="number" name="' + item.code + '" value="' + val + '" class="layui-input" data-code="' + item.code + '">';
                break;
            case 'image':
                html += '<div style="display:flex;align-items:center;gap:6px;">';
                html += '<input type="text" name="' + item.code + '" value="' + val + '" class="layui-input" placeholder="图片URL" data-code="' + item.code + '" data-type="image" style="flex:1;">';
                html += '<button type="button" class="layui-btn layui-btn-sm layui-btn-normal" onclick="chooseAppImage(\''+item.code+'\')">选择</button>';
                html += '</div>';
                html += '<img class="image-preview" id="app_preview_' + item.code + '" src="' + val + '" style="max-width:180px;max-height:60px;margin-top:4px;border:1px solid #e6e6e6;border-radius:4px;display:none;">';
                break;
            default:
                html += '<input type="text" name="' + item.code + '" value="' + val + '" class="layui-input" data-code="' + item.code + '">';
        }

        html += tips;
        html += '</div></div>';
        return html;
    }

    function bindImagePreviewsInDialog(layero) {
        layero.find('input[data-type="image"]').each(function() {
            var input = $(this);
            var code = input.data('code');
            var preview = layero.find('#app_preview_' + code);
            if (input.val()) {
                preview.show();
            }
            input.on('input', function() {
                if ($(this).val()) {
                    preview.attr('src', $(this).val()).show();
                } else {
                    preview.hide();
                }
            });
        });
    }

    function saveAppConfig(appId, layero) {
        var formData = {};
        layero.find('[data-code]').each(function() {
            var code = $(this).data('code');
            var type = $(this).data('type');
            var value;
            if (type === 'switch') {
                value = $(this).prop('checked') ? '1' : '0';
            } else {
                value = $(this).val();
            }
            formData[code] = value;
        });

        if ($.isEmptyObject(formData)) {
            layer.msg('没有需要保存的配置', {icon:3});
            return;
        }

        var loadIdx = layer.load(2);
        $.ajax({
            url: '/api/admin/apps/' + appId + '/config',
            type: 'PUT',
            dataType: 'json',
            contentType: 'application/json',
            data: JSON.stringify(formData),
            success: function(res) {
                layer.close(loadIdx);
                if (res.code === 0) {
                    layer.msg('保存成功', {icon:1}, function() {
                        layer.closeAll();
                    });
                } else {
                    layer.msg(res.message || '保存失败', {icon:2});
                }
            },
            error: function() {
                layer.close(loadIdx);
                layer.msg('请求失败', {icon:2});
            }
        });
    }

    window.chooseAppImage = function(code) {
        layer.open({
            type: 2,
            title: '选择图片',
            area: ['90%', '80%'],
            content: '/admin/attachment?picker=1',
            end: function() {
                var selectedUrl = sessionStorage.getItem('selectedAttachmentUrl');
                if (selectedUrl) {
                    $('input[data-code="' + code + '"]').val(selectedUrl).trigger('input');
                    sessionStorage.removeItem('selectedAttachmentUrl');
                }
            }
        });
    };

    // 应用备份功能
    // 备份类型徽章：full=全量（数据+应用）、data=数据（仅应用数据）、app=应用（仅应用代码）、import=恢复记录
    function backupTypeBadge(backupType) {
        var map = {
            full:   { text: '全量', title: '全量（数据+应用）', cls: 'bk-type-full' },
            data:   { text: '数据', title: '数据（仅应用数据）', cls: 'bk-type-data' },
            app:    { text: '应用', title: '应用（仅应用代码）', cls: 'bk-type-app' },
            import: { text: '恢复', title: '恢复（导入或恢复操作记录）', cls: 'bk-type-import' }
        };
        var item = map[backupType] || map.full;
        return '<span class="bk-type-badge ' + item.cls + '" title="' + item.title + '">' + item.text + '</span>';
    }

    window.openBackupDialog = function(appId, appName) {
        var loadIdx = layer.load(2);
        $.get('/api/admin/apps/' + appId + '/backups', function(res) {
            layer.close(loadIdx);
            if (res.code !== 0) { layer.msg(res.message || '获取备份列表失败', {icon:2}); return; }

            var backups = res.data || [];
            var listHtml = '';
            if (backups.length === 0) {
                listHtml = '<div style="text-align:center;padding:40px 0;color:#999;"><i class="fa fa-database" style="font-size:36px;display:block;margin-bottom:10px;"></i>暂无备份记录</div>';
            } else {
                listHtml = '<table class="layui-table" style="margin:0;">'
                    + '<colgroup><col width="150"><col width="80"><col width="80"><col width="80"><col width="120"><col></colgroup>'
                    + '<thead><tr><th>备份时间</th><th>备份</th><th>版本</th><th>大小</th><th style="text-align:right;">操作</th></tr></thead><tbody>';
                backups.forEach(function(b) {
                    var actions = '';
                    if (b.status === 1) {
                        actions += '<button class="layui-btn layui-btn-xs layui-btn-warm" onclick="downloadAppBackup('+b.id+')">导出</button> ';
                        actions += '<button class="layui-btn layui-btn-xs" onclick="restoreAppBackup('+b.id+',\''+appId+'\',\''+appName+'\',\''+(b.backup_type || 'full')+'\')">恢复</button> ';
                    }
                    actions += '<button class="layui-btn layui-btn-xs layui-btn-danger" onclick="deleteAppBackup('+b.id+',\''+appId+'\',\''+appName+'\')">删除</button>';
                    listHtml += '<tr>'
                        + '<td>' + (b.create_time || '') + '</td>'
                        + '<td>' + backupTypeBadge(b.backup_type) + '</td>'
                        + '<td>v' + (b.app_version || '') + '</td>'
                        + '<td>' + formatSize(b.file_size || 0) + '</td>'
                        + '<td style="text-align:right;">' + actions + '</td>'
                        + '</tr>';
                });
                listHtml += '</tbody></table>';
            }

            var contentHtml = '<div style="padding:15px;">'
                + '<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">'
                + '<div style="display:flex;gap:8px;align-items:center;">'
                + '<span style="font-size:14px;color:#666;">共 ' + backups.length + ' 条备份记录</span>'
                + '<button class="layui-btn layui-btn-sm layui-btn-warm" id="dlgBtnImportBackup" data-app-id="' + appId + '" data-app-name="' + appName + '" style="margin-left:8px;"><i class="fa fa-upload"></i> 导入恢复</button>'
                + '</div>'
                + '<div style="display:flex;gap:8px;">'
                + '<button class="layui-btn layui-btn-sm layui-btn-normal" id="dlgBtnCreateBackup" data-app-id="' + appId + '"><i class="fa fa-plus"></i> 立即备份</button>'
                + '</div>'
                + '</div>'
                + listHtml
                + '</div>';

            layer.open({
                type: 1,
                title: '「' + appName + '」备份管理',
                area: ['680px', '480px'],
                content: contentHtml,
                success: function(layero) {
                    layero.find('#dlgBtnCreateBackup').on('click', function() {
                        var btn = $(this);
                        var aid = btn.data('app-id');
                        layer.open({
                            type: 1,
                            title: '确认备份「' + appName + '」',
                            area: ['460px', 'auto'],
                            content: '<div style="padding:20px;">'
                                + '<div style="margin-bottom:16px;font-size:13px;color:#666;">请选择备份内容，默认全选（数据 + 应用）</div>'
                                + '<div class="layui-form-item" style="margin-bottom:16px;">'
                                + '<label style="font-size:13px;color:#333;display:block;margin-bottom:6px;">备份内容</label>'
                                + '<div style="display:flex;gap:20px;">'
                                + '<label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-size:13px;color:#333;"><input type="checkbox" id="dlgBkData" checked> 备份数据</label>'
                                + '<label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-size:13px;color:#333;"><input type="checkbox" id="dlgBkApp" checked> 备份应用</label>'
                                + '</div>'
                                + '<div style="font-size:12px;color:#999;margin-top:6px;">可单独备份应用或数据，至少选择一项</div>'
                                + '</div>'
                                + '<div class="layui-form-item" style="margin-bottom:16px;" id="dlgVolumeWrap">'
                                + '<label style="font-size:13px;color:#333;display:block;margin-bottom:6px;">分卷大小（MB）</label>'
                                + '<input type="number" id="dlgVolumeSize" class="layui-input" value="2" min="1" max="100" style="width:120px;">'
                                + '<div style="font-size:12px;color:#999;margin-top:6px;line-height:1.6;">'
                                + '分卷越小单次操作越稳定，但卷数越多；分卷越大效率越高，但服务器性能不足时容易超时。'
                                + '<br>建议值：虚拟主机 1-5MB，云服务器 10-50MB。'
                                + '</div></div>'
                                + '<div style="text-align:right;padding-top:10px;border-top:1px solid #f0f0f0;">'
                                + '<button type="button" class="layui-btn layui-btn-primary" id="dlgBtnCancelBackup">取消</button> '
                                + '<button type="button" class="layui-btn" id="dlgBtnConfirmBackup"><i class="fa fa-database"></i> 确认备份</button>'
                                + '</div></div>',
                            success: function(layero) {
                                // 分卷仅作用于数据备份，取消勾选备份数据时隐藏该选项
                                var toggleVolume = function() {
                                    layero.find('#dlgVolumeWrap').toggle(layero.find('#dlgBkData').is(':checked'));
                                };
                                layero.find('#dlgBkData').on('change', toggleVolume);
                                layero.find('#dlgBtnCancelBackup').on('click', function() { layer.closeAll(); });
                                layero.find('#dlgBtnConfirmBackup').on('click', function() {
                                    var bkData = layero.find('#dlgBkData').is(':checked');
                                    var bkApp = layero.find('#dlgBkApp').is(':checked');
                                    if (!bkData && !bkApp) {
                                        layer.msg('请至少选择一项备份内容', {icon:2});
                                        return;
                                    }
                                    var backupType = bkData && bkApp ? 'full' : (bkData ? 'data' : 'app');
                                    var vs = parseInt(layero.find('#dlgVolumeSize').val()) || 2;
                                    if (vs < 1) vs = 1;
                                    if (vs > 100) vs = 100;
                                    layer.closeAll();
                                    doBackupWithProgress(aid, appName, vs, backupType);
                                });
                            }
                        });
                    });

                    // 导入恢复按钮
                    layero.find('#dlgBtnImportBackup').on('click', function() {
                        var btn = $(this);
                        var aid = btn.data('app-id');
                        var aname = btn.data('app-name');
                        openImportDialog(aid, aname);
                    });
                }
            });
        }).fail(function() {
            layer.close(loadIdx);
            layer.msg('获取备份列表失败', {icon:2});
        });
    };

    /**
     * 多步备份 - 带进度展示
     */
    window.doBackupWithProgress = function(aid, appName, volumeSize, backupType) {
        var layerIdx = layer.open({
            type: 1,
            title: '正在备份「' + appName + '」',
            area: ['480px', '280px'],
            shadeClose: false,
            content: '<div style="padding:24px;">'
                + '<div style="margin-bottom:12px;"><span id="bkStatus">正在准备...</span></div>'
                + '<div class="layui-progress layui-progress-big" lay-showpercent="true">'
                + '<div class="layui-progress-bar" id="bkProgressBar" lay-percent="0%"></div></div>'
                + '<div style="margin-top:12px;font-size:12px;color:#999;" id="bkDetail"></div>'
                + '</div>'
        });

        var totalTables = 0;
        var sessionId = '';

        // 步骤1：准备
        $.ajax({
            url: '/api/admin/apps/' + aid + '/backups/prepare',
            type: 'POST',
            data: { volume_size: volumeSize, backup_type: backupType || 'full' },
            timeout: 30000,
            success: function(res) {
                if (res.code !== 0) {
                    layer.close(layerIdx);
                    layer.msg(res.message || '准备失败', {icon:2});
                    return;
                }
                totalTables = res.data.total_tables;
                sessionId = res.data.session_id;
                updateProgress(0, totalTables, '准备完成，共 ' + totalTables + ' 张表', '');
                // 开始逐表备份
                backupNextTable(0, res.data.tables);
            },
            error: function() {
                layer.close(layerIdx);
                layer.msg('备份请求失败', {icon:2});
            }
        });

        function backupNextTable(index, tables) {
            if (index >= tables.length) {
                doFinish();
                return;
            }
            var table = tables[index];
            // 开始备份当前表的第一页
            backupTablePage(index, tables, table, null);
        }

        function backupTablePage(index, tables, table, lastId) {
            var postData = { session_id: sessionId, table: table, volume_size: volumeSize };
            if (lastId !== null) {
                postData.last_id = lastId;
            }

            updateProgress(index, tables.length, '正在备份表 ' + (index+1) + '/' + tables.length,
                lastId === null ? table : (table + ' | 正在分页处理...'));

            $.ajax({
                url: '/api/admin/apps/' + aid + '/backups/table',
                type: 'POST',
                data: postData,
                timeout: 300000, // 5分钟/页
                success: function(res) {
                    if (res.code !== 0) {
                        layer.close(layerIdx);
                        layer.msg(res.message || '表备份失败', {icon:2});
                        return;
                    }

                    var d = res.data;
                    if (d.has_more) {
                        // 该表还有下一页 → 继续分页
                        var processed = d.last_id || 0;
                        var total = d.total_rows || 0;
                        var pct = total > 0 ? Math.round(processed / total * 100) : 0;
                        var detail = '第 ' + d.page + ' 页，已处理 ' + processed + '/' + total + ' 行 (' + pct + '%)';
                        updateProgress(index, tables.length, '正在备份表 ' + (index+1) + '/' + tables.length, detail);
                        backupTablePage(index, tables, table, d.last_id);
                    } else {
                        // 该表已全部完成 → 下一张表
                        var detail = '已完成 ' + (d.total_rows || 0) + ' 行';
                        updateProgress(index + 1, tables.length, '表 ' + table + ' 备份完成', detail);
                        backupNextTable(index + 1, tables);
                    }
                },
                error: function() {
                    layer.close(layerIdx);
                    layer.msg('备份请求失败：表 ' + table, {icon:2});
                }
            });
        }

        function doFinish() {
            updateProgress(totalTables, totalTables, '正在打包...', '');
            $.ajax({
                url: '/api/admin/apps/' + aid + '/backups/finish',
                type: 'POST',
                data: { session_id: sessionId },
                timeout: 120000,
                success: function(res) {
                    layer.close(layerIdx);
                    if (res.code === 0) {
                        layer.msg('备份成功！文件大小：' + formatSize(res.data.file_size), {icon:1}, function() {
                            layer.closeAll();
                            openBackupDialog(aid, appName);
                        });
                    } else {
                        layer.msg(res.message || '打包失败', {icon:2});
                    }
                },
                error: function() {
                    layer.close(layerIdx);
                    layer.msg('打包请求失败', {icon:2});
                }
            });
        }

        function updateProgress(current, total, status, detail) {
            var pct = total > 0 ? Math.round(current / total * 100) : 0;
            if (pct > 100) pct = 100;
            // 更新 layui 进度条
            var bar = $('#bkProgressBar');
            if (bar.length > 0) {
                bar.css('width', pct + '%').attr('lay-percent', pct + '%');
                bar.text(pct + '%');
            }
            $('#bkStatus').text(status);
            if (detail) {
                $('#bkDetail').text(detail);
            }
        }
    };

    window.restoreAppBackup = function(backupId, appId, appName, backupType) {
        var scopeMap = {
            full: '恢复操作将覆盖当前应用的数据表和程序文件',
            data: '恢复操作将覆盖当前应用的数据表',
            app: '恢复操作将覆盖当前应用的程序文件'
        };
        var scopeText = scopeMap[backupType || 'full'] || scopeMap.full;
        layer.confirm('确定要从备份恢复「' + appName + '」吗？<br><br><span style="color:#ff5722;font-size:13px;font-weight:600;">警告：' + scopeText + '，此操作不可逆！</span>', {icon:0, title:'确认恢复'}, function(idx) {
            layer.close(idx);
            layer.closeAll();
            doRestoreWithProgress(appId, { backup_id: backupId }, appName);
        });
    };

    window.deleteAppBackup = function(backupId, appId, appName) {
        layer.confirm('确定要删除此备份记录吗？<br><span style="color:#999;font-size:12px;">备份文件将一并删除，此操作不可恢复</span>', {icon:3, title:'确认删除'}, function(idx) {
            layer.close(idx);
            var loadIdx = layer.load(2);
            $.ajax({
                url: '/api/admin/apps/backups/' + backupId,
                type: 'DELETE',
                success: function(res) {
                    layer.close(loadIdx);
                    if (res.code === 0) {
                        layer.msg('删除成功', {icon:1}, function() {
                            layer.closeAll();
                            openBackupDialog(appId, appName);
                        });
                    } else {
                        layer.msg(res.message || '删除失败', {icon:2});
                    }
                },
                error: function() {
                    layer.close(loadIdx);
                    layer.msg('删除请求失败', {icon:2});
                }
            });
        });
    };

    // 下载备份文件（导出到本地）
    window.downloadAppBackup = function(backupId) {
        var loadIdx = layer.load(2, {content:'正在准备下载...', time:0});
        // 先验证备份文件存在
        $.ajax({
            url: '/api/admin/apps/backups/' + backupId + '/download',
            type: 'GET',
            xhrFields: { responseType: 'blob' },
            success: function(data, status, xhr) {
                layer.close(loadIdx);
                if (xhr.status === 200 && data.size > 0) {
                    // 从响应头获取文件名
                    var disposition = xhr.getResponseHeader('Content-Disposition');
                    var fileName = 'backup_' + backupId + '.zip';
                    if (disposition) {
                        var matches = disposition.match(/filename[^;=\n]*=((['"]).*?\2|[^;\n]*)/);
                        if (matches && matches[1]) fileName = matches[1].replace(/['"]/g, '');
                    }
                    var blob = new Blob([data], { type: 'application/zip' });
                    var url = window.URL.createObjectURL(blob);
                    var a = document.createElement('a');
                    a.href = url;
                    a.download = fileName;
                    document.body.appendChild(a);
                    a.click();
                    document.body.removeChild(a);
                    window.URL.revokeObjectURL(url);
                    layer.msg('下载成功', {icon:1});
                } else {
                    // JSON错误响应
                    var reader = new FileReader();
                    reader.onload = function() {
                        try {
                            var res = JSON.parse(reader.result);
                            layer.msg(res.message || '下载失败', {icon:2});
                        } catch(e) {
                            layer.msg('下载失败', {icon:2});
                        }
                    };
                    reader.readAsText(data);
                }
            },
            error: function() {
                layer.close(loadIdx);
                layer.msg('下载请求失败', {icon:2});
            }
        });
    };

    // 导入恢复弹窗（含上传文件 + 从服务器选择）
    window.openImportDialog = function(appId, appName) {
        // 两个 Tab 的内容区域
        var contentHtml = '<div style="padding:20px;">'
            + '<div style="display:flex;border-bottom:1px solid #e6e6e6;margin-bottom:16px;">'
            + '<button class="import-tab active" data-tab="upload" style="padding:8px 20px;border:none;background:none;cursor:pointer;font-size:14px;font-weight:500;color:#1e9fff;border-bottom:2px solid #1e9fff;">上传文件</button>'
            + '<button class="import-tab" data-tab="server" style="padding:8px 20px;border:none;background:none;cursor:pointer;font-size:14px;font-weight:500;color:#999;border-bottom:2px solid transparent;">从服务器选择</button>'
            + '</div>'

            // Tab 1: 上传文件
            + '<div id="importTabUpload">'
            + '<div style="background:#fff3e0;padding:12px 15px;border-radius:6px;margin-bottom:16px;font-size:13px;color:#e65100;">'
            + '<p style="font-weight:600;margin-bottom:6px;">跨站点导入说明</p>'
            + '<ul style="padding-left:18px;margin:0;">'
            + '<li>请选择从其他站点「导出」的 .zip 备份包</li>'
            + '<li>导入将覆盖当前应用的数据库表和程序文件</li>'
            + '<li>请确保目标应用已安装且版本兼容</li>'
            + '</ul></div>'
            + '<div class="app-upload-zone" id="dlgImportZone" style="border-color:#e6e6e6;">'
            + '<div class="app-upload-icon"><i class="fa fa-upload"></i></div>'
            + '<div class="app-upload-text">拖拽 .zip 备份包到此处，或点击下方按钮选择文件</div>'
            + '<button type="button" class="layui-btn layui-btn-sm layui-btn-warm" id="dlgBtnSelectImportFile"><i class="fa fa-folder-open"></i> 选择备份包</button>'
            + '</div>'
            + '<div class="app-upload-file" id="dlgImportFileInfo" style="display:none;">'
            + '<div class="app-upload-file-info">'
            + '<i class="fa fa-file-archive-o" style="font-size:28px;color:#ff9800;"></i>'
            + '<div class="app-upload-file-detail">'
            + '<div class="app-upload-file-name" id="dlgImportFileName"></div>'
            + '<div class="app-upload-file-size" id="dlgImportFileSize"></div>'
            + '</div>'
            + '<button type="button" class="app-upload-file-remove" id="dlgBtnRemoveImportFile"><i class="fa fa-times"></i></button>'
            + '</div></div>'
            + '<div style="text-align:center;margin-top:15px;">'
            + '<button type="button" class="layui-btn layui-btn-disabled" id="dlgBtnDoImport" disabled><i class="fa fa-cloud-upload"></i> 确认导入恢复</button>'
            + '</div></div>'

            // Tab 2: 从服务器选择
            + '<div id="importTabServer" style="display:none;">'
            + '<div style="background:#e8eaf6;padding:10px 14px;border-radius:6px;margin-bottom:12px;font-size:13px;color:#283593;">'
            + '<i class="fa fa-server"></i> 从服务器本地备份文件恢复，无需上传，不受文件大小限制'
            + '</div>'
            + '<div id="dlgServerFileList"><div style="text-align:center;padding:20px;color:#999;">加载中...</div></div>'
            + '</div>'

            + '</div>';

        layer.open({
            type: 1,
            title: '导入恢复「' + appName + '」',
            area: ['580px', '480px'],
            content: contentHtml,
            success: function(layero) {
                var fileInput = $('<input type="file" accept=".zip" style="position:absolute;top:0;left:0;width:0;height:0;opacity:0;">');
                $('body').append(fileInput);

                var selectedFile = null;
                var importZone = layero.find('#dlgImportZone');
                var fileInfo = layero.find('#dlgImportFileInfo');
                var btnDoImport = layero.find('#dlgBtnDoImport');
                var serverTabLoaded = false;

                // Tab 切换
                layero.on('click', '.import-tab', function() {
                    var tab = $(this).data('tab');
                    layero.find('.import-tab').removeClass('active').css({color:'#999', borderBottom:'2px solid transparent'});
                    $(this).addClass('active').css({color:'#1e9fff', borderBottom:'2px solid #1e9fff'});

                    if (tab === 'upload') {
                        layero.find('#importTabUpload').show();
                        layero.find('#importTabServer').hide();
                    } else {
                        layero.find('#importTabUpload').hide();
                        layero.find('#importTabServer').show();
                        // 懒加载服务器文件列表
                        if (!serverTabLoaded) {
                            serverTabLoaded = true;
                            loadServerFiles(layero);
                        }
                    }
                });

                // 加载服务器本地备份文件列表
                function loadServerFiles(lyr) {
                    var listEl = lyr.find('#dlgServerFileList');
                    listEl.html('<div style="text-align:center;padding:20px;color:#999;"><i class="fa fa-spinner fa-spin"></i> 正在读取...</div>');
                    $.get('/api/admin/apps/' + appId + '/backups/local-files', function(res) {
                        if (res.code !== 0) {
                            listEl.html('<div style="text-align:center;padding:20px;color:#f44336;">' + (res.message || '读取失败') + '</div>');
                            return;
                        }
                        var files = res.data || [];
                        if (files.length === 0) {
                            listEl.html('<div style="text-align:center;padding:40px 0;color:#999;">'
                                + '<i class="fa fa-folder-open" style="font-size:36px;display:block;margin-bottom:10px;"></i>'
                                + '<p>服务器备份目录中暂无 .zip 文件</p>'
                                + '<p style="font-size:12px;margin-top:6px;">请先将备份包上传至：/storage/app_backups/' + appId + '/</p>'
                                + '</div>');
                            return;
                        }
                        var html = '<div style="margin-bottom:8px;font-size:12px;color:#999;">'
                            + '<i class="fa fa-info-circle"></i> 文件位于 /storage/app_backups/' + appId + '/ 目录'
                            + '</div>'
                            + '<table class="layui-table" style="margin:0;">'
                            + '<colgroup><col><col width="90"><col width="140"><col width="80"></colgroup>'
                            + '<thead><tr><th>文件名</th><th>大小</th><th>修改时间</th><th style="text-align:right;">操作</th></tr></thead><tbody>';
                        files.forEach(function(f) {
                            var safeName = f.file_name.replace(/'/g, "\\'");
                            html += '<tr>'
                                + '<td style="word-break:break-all;">' + f.file_name + '</td>'
                                + '<td>' + formatSize(f.file_size) + '</td>'
                                + '<td>' + f.modified_time + '</td>'
                                + '<td style="text-align:right;"><button class="layui-btn layui-btn-xs" onclick="doLocalRestore(\''+appId+'\',\''+safeName+'\',\''+appName+'\')"><i class="fa fa-undo"></i> 恢复</button></td>'
                                + '</tr>';
                        });
                        html += '</tbody></table>';
                        listEl.html(html);
                    }).fail(function() {
                        listEl.html('<div style="text-align:center;padding:20px;color:#f44336;">读取服务器文件失败</div>');
                    });
                }

                // 上传文件相关逻辑
                function setImportFile(file) {
                    if (!file || !file.name.endsWith('.zip')) {
                        layer.msg('请选择 .zip 格式的备份包', {icon:2}); return;
                    }
                    selectedFile = file;
                    layero.find('#dlgImportFileName').text(file.name);
                    layero.find('#dlgImportFileSize').text(formatSize(file.size));
                    importZone.hide();
                    fileInfo.show();
                    btnDoImport.prop('disabled', false).removeClass('layui-btn-disabled');
                }

                function clearImportFile() {
                    selectedFile = null;
                    fileInput.val('');
                    importZone.show();
                    fileInfo.hide();
                    btnDoImport.prop('disabled', true).addClass('layui-btn-disabled');
                }

                layero.find('#dlgBtnSelectImportFile').on('click', function(e) {
                    e.stopPropagation(); fileInput.trigger('click');
                });

                importZone.on('click', function() { fileInput.trigger('click'); });

                fileInput.on('change', function() {
                    if (this.files && this.files.length) setImportFile(this.files[0]);
                });

                importZone.on('dragover', function(e) {
                    e.preventDefault(); e.stopPropagation();
                    $(this).addClass('dragover');
                }).on('dragleave drop', function(e) {
                    e.preventDefault(); e.stopPropagation();
                    $(this).removeClass('dragover');
                }).on('drop', function(e) {
                    var files = e.originalEvent.dataTransfer.files;
                    if (files.length) setImportFile(files[0]);
                });

                layero.find('#dlgBtnRemoveImportFile').on('click', clearImportFile);

                btnDoImport.on('click', function() {
                    if (!selectedFile) return;

                    layer.confirm('确定要从此备份包恢复「' + appName + '」吗？<br><br>'
                        + '<span style="color:#ff5722;font-size:13px;font-weight:600;">警告：当前应用的数据表和程序文件将被覆盖！</span>',
                        {icon:0, title:'确认导入恢复'}, function(idx) {
                            layer.close(idx);
                            layer.closeAll();

                            // 先上传文件到服务器本地目录，再走分步恢复
                            var formData = new FormData();
                            formData.append('package', selectedFile);

                            var uploadLoadIdx = layer.load(2, {content:'正在上传文件...', time:0});
                            $.ajax({
                                url: '/api/admin/apps/' + appId + '/backups/upload-file',
                                type: 'POST',
                                data: formData,
                                processData: false,
                                contentType: false,
                                timeout: 600000,
                                success: function(res) {
                                    layer.close(uploadLoadIdx);
                                    if (res.code === 0) {
                                        // 上传成功，走分步恢复
                                        doRestoreWithProgress(appId, { local_file_name: res.data.file_name }, appName);
                                    } else {
                                        layer.msg(res.message || '上传失败', {icon:2});
                                    }
                                },
                                error: function() {
                                    layer.close(uploadLoadIdx);
                                    layer.msg('上传请求失败', {icon:2});
                                }
                            });
                        });
                });

                // 清理
                layero.on('remove', function() { fileInput.remove(); });
            }
        });
    };

    // 从服务器本地文件恢复（分步进度）
    window.doLocalRestore = function(appId, fileName, appName) {
        layer.confirm('确定要从本地文件「' + fileName + '」恢复「' + appName + '」吗？<br><br>'
            + '<span style="color:#ff5722;font-size:13px;font-weight:600;">警告：当前应用的数据表和程序文件将被覆盖！</span>',
            {icon:0, title:'确认本地恢复'}, function(idx) {
                layer.close(idx);
                layer.closeAll();
                doRestoreWithProgress(appId, { local_file_name: fileName }, appName);
            });
    };

    /**
     * 通用分步恢复（带进度显示）
     */
    window.doRestoreWithProgress = function(appId, prepareData, appName) {
        var layerIdx = layer.open({
            type: 1,
            title: '正在恢复「' + appName + '」',
            area: ['480px', '280px'],
            shadeClose: false,
            content: '<div style="padding:24px;">'
                + '<div style="margin-bottom:12px;"><span id="rsStatus">正在准备...</span></div>'
                + '<div class="layui-progress layui-progress-big" lay-showpercent="true">'
                + '<div class="layui-progress-bar" id="rsProgressBar" lay-percent="0%" style="width:0%;background:#1e9fff;"></div></div>'
                + '<div style="margin-top:12px;font-size:12px;color:#999;" id="rsDetail"></div>'
                + '</div>'
        });

        var totalTables = 0;
        var sessionId = '';

        // 步骤1：准备
        $.ajax({
            url: '/api/admin/apps/' + appId + '/backups/restore-prepare',
            type: 'POST',
            data: prepareData,
            timeout: 300000,
            success: function(res) {
                if (res.code !== 0) {
                    layer.close(layerIdx);
                    layer.msg(res.message || '准备失败', {icon:2});
                    return;
                }
                totalTables = res.data.total_tables;
                sessionId = res.data.session_id;
                updateProgress(0, totalTables, '准备完成，共 ' + totalTables + ' 张表', '');
                restoreNextTable(0, res.data.tables, 0);
            },
            error: function() {
                layer.close(layerIdx);
                layer.msg('恢复准备请求失败', {icon:2});
            }
        });

        // 步骤2：逐表恢复（支持大表分批续传，带自动重试）
        var retryCount = {};
        var maxRetries = 3;

        function restoreNextTable(tableIndex, tables, tableOffset) {
            if (tableIndex >= tables.length) {
                doFinish();
                return;
            }
            var table = tables[tableIndex];
            var key = table + '_' + tableOffset;
            if (!retryCount[key]) retryCount[key] = 0;

            updateProgress(tableIndex, tables.length,
                '正在恢复表 ' + (tableIndex+1) + '/' + tables.length + (tableOffset > 0 ? ' (续传 ' + tableOffset + ')' : ''),
                table + (retryCount[key] > 0 ? ' (重试 ' + retryCount[key] + '/' + maxRetries + ')' : ''));

            $.ajax({
                url: '/api/admin/apps/' + appId + '/backups/restore-table',
                type: 'POST',
                data: { session_id: sessionId, table: table, offset: tableOffset },
                timeout: 300000,
                success: function(res) {
                    if (res.code !== 0) {
                        if (retryCount[key] < maxRetries) {
                            retryCount[key]++;
                            updateProgress(tableIndex, tables.length,
                                '表 ' + table + ' 返回异常，' + retryCount[key] + '/' + maxRetries + ' 重试...',
                                res.message);
                            setTimeout(function() {
                                restoreNextTable(tableIndex, tables, tableOffset);
                            }, 1000);
                            return;
                        }
                        layer.close(layerIdx);
                        layer.msg(res.message || '表恢复失败', {icon:2});
                        return;
                    }
                    // 成功，清除重试计数
                    delete retryCount[key];
                    if (res.data.has_more) {
                        // 大表未完成，继续分批执行
                        updateProgress(tableIndex, tables.length,
                            '表 ' + table + ' 恢复中 (' + res.data.offset + '/' + res.data.total + ')',
                            table);
                        restoreNextTable(tableIndex, tables, res.data.offset);
                    } else {
                        // 该表完成，进入下一张表
                        updateProgress(tableIndex + 1, tables.length,
                            '表 ' + table + ' 恢复完成', '');
                        restoreNextTable(tableIndex + 1, tables, 0);
                    }
                },
                error: function() {
                    if (retryCount[key] < maxRetries) {
                        retryCount[key]++;
                        updateProgress(tableIndex, tables.length,
                            '表 ' + table + ' 请求失败，' + retryCount[key] + '/' + maxRetries + ' 重试...',
                            '');
                        setTimeout(function() {
                            restoreNextTable(tableIndex, tables, tableOffset);
                        }, 2000);
                        return;
                    }
                    layer.close(layerIdx);
                    layer.msg('恢复请求失败：表 ' + table + '（已重试 ' + maxRetries + ' 次）', {icon:2});
                }
            });
        }

        // 步骤3：完成
        function doFinish() {
            updateProgress(totalTables, totalTables, '正在恢复程序文件...', '');
            $.ajax({
                url: '/api/admin/apps/' + appId + '/backups/restore-finish',
                type: 'POST',
                data: { session_id: sessionId },
                timeout: 120000,
                success: function(res) {
                    layer.close(layerIdx);
                    if (res.code === 0) {
                        layer.msg('恢复成功', {icon:1}, function() {
                            layer.closeAll();
                            loadApps();
                        });
                    } else {
                        layer.msg(res.message || '恢复完成步骤失败', {icon:2});
                    }
                },
                error: function() {
                    layer.close(layerIdx);
                    layer.msg('恢复完成请求失败', {icon:2});
                }
            });
        }

        function updateProgress(current, total, status, detail) {
            var pct = total > 0 ? Math.round(current / total * 100) : 0;
            if (pct > 100) pct = 100;
            var bar = $('#rsProgressBar');
            if (bar.length > 0) {
                bar.css('width', pct + '%');
                bar.text(pct + '%');
            }
            $('#rsStatus').text(status);
            if (detail) {
                $('#rsDetail').text(detail);
            }
        }
    };

    // ========== 应用文档 ==========

    // HTML 转义（用于文档列表/目录渲染）
    function docEscapeHtml(str) {
        var div = document.createElement('div');
        div.textContent = str == null ? '' : String(str);
        return div.innerHTML;
    }

    // 打开应用文档预览弹层（直接显示 90% 宽高预览，无文档列表）
    window.openAppDocs = function(appId, appName) {
        currentDocAppId = appId;
        var loadIdx = layer.load(2, {content: '加载文档...', time: 0});
        $.get('/api/admin/apps/' + appId + '/docs', function(res) {
            layer.close(loadIdx);
            if (res.code !== 0) {
                layer.msg(res.message || '加载文档失败', {icon: 2});
                return;
            }

            if (!res.data || !res.data.has_doc || !res.data.tree || res.data.tree.length === 0) {
                layer.msg('该应用暂无文档', {icon: 0, time: 1500});
                return;
            }

            // 找到第一个文档作为默认显示
            var first = findFirstDocFile(res.data.tree);
            if (!first) {
                layer.msg('该应用暂无文档', {icon: 0, time: 1500});
                return;
            }

            openDocViewer(first.path, first.name);
        }).fail(function() {
            layer.close(loadIdx);
            layer.msg('加载文档列表失败', {icon: 2});
        });
    };

    // 在文档目录树中查找第一个 .md 文件
    function findFirstDocFile(items) {
        for (var i = 0; i < items.length; i++) {
            var item = items[i];
            if (item.type === 'file') {
                return {path: item.path, name: item.name};
            }
            if (item.type === 'directory' && item.children) {
                var found = findFirstDocFile(item.children);
                if (found) return found;
            }
        }
        return null;
    }

    // 渲染文档目录树
    function renderDocTree(items, parentPath) {
        var html = '<ul style="list-style:none;margin:0;padding:0;">';
        items.forEach(function(item) {
            if (item.type === 'directory') {
                var dirPath = parentPath ? parentPath + '/' + item.name : item.name;
                html += '<li style="margin:2px 0;">'
                    + '<div style="display:flex;align-items:center;gap:6px;padding:6px 8px;color:#666;font-weight:500;cursor:pointer;" class="doc-dir" data-path="' + docEscapeHtml(dirPath) + '">'
                    + '<i class="fa fa-folder-open-o" style="color:#faad14;"></i>'
                    + '<span>' + docEscapeHtml(item.name) + '</span>'
                    + '</div>'
                    + '<div class="doc-dir-children" style="padding-left:18px;">' + renderDocTree(item.children || [], dirPath) + '</div>'
                    + '</li>';
            } else {
                var filePath = parentPath ? parentPath + '/' + item.name : item.name;
                html += '<li style="margin:2px 0;">'
                    + '<div style="display:flex;align-items:center;gap:6px;padding:6px 8px;border-radius:4px;cursor:pointer;" class="doc-file" data-path="' + docEscapeHtml(filePath) + '" data-name="' + docEscapeHtml(item.name) + '">'
                    + '<i class="fa fa-file-text-o" style="color:#1890ff;"></i>'
                    + '<span style="flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">' + docEscapeHtml(item.name) + '</span>'
                    + '</div>'
                    + '</li>';
            }
        });
        html += '</ul>';
        return html;
    }

    // 当前查看文档的应用 ID
    var currentDocAppId = '';

    // 打开文档查看弹层（宽90% 高90%，左侧文件树、右侧正文 + 文档目录TOC，支持最大化）
    function openDocViewer(path, name) {
        var content = '<div class="doc-viewer" style="display:flex;height:100%;">'
            // 左侧：应用 doc 文件树
            + '<div class="doc-viewer-side" style="width:220px;flex-shrink:0;border-right:1px solid #e8e8e8;overflow-y:auto;padding:10px;background:#fafafa;">'
            + '<div style="font-weight:600;color:#333;padding:6px 8px;margin-bottom:6px;"><i class="fa fa-list"></i> 应用文档</div>'
            + '<div id="docViewerTree">加载中...</div>'
            + '</div>'
            // 中间：正文
            + '<div class="doc-viewer-main" style="flex:1;display:flex;flex-direction:column;min-width:0;background:#fff;">'
            + '<div style="padding:10px 16px;border-bottom:1px solid #e8e8e8;display:flex;align-items:center;gap:10px;">'
            + '<span id="docViewerTitle" style="font-weight:600;color:#333;flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">' + docEscapeHtml(name) + '</span>'
            + '<a href="javascript:void(0);" id="docViewerDownload" class="layui-btn layui-btn-sm layui-btn-normal" style="margin:0;"><i class="fa fa-download"></i> 下载</a>'
            + '</div>'
            + '<div id="docViewerContent" class="doc-markdown-body" style="flex:1;overflow-y:auto;padding:20px 28px;line-height:1.8;font-size:14px;color:#333;"></div>'
            + '</div>'
            // 右侧：正文标题 TOC
            + '<div class="doc-viewer-toc" style="width:220px;flex-shrink:0;border-left:1px solid #e8e8e8;overflow-y:auto;padding:10px;background:#fafafa;">'
            + '<div style="font-weight:600;color:#333;padding:6px 8px;margin-bottom:6px;"><i class="fa fa-sitemap"></i> 文档目录</div>'
            + '<nav id="docViewerToc" style="font-size:13px;color:#666;"></nav>'
            + '</div>'
            + '</div>';

        var idx = layer.open({
            type: 1,
            title: '<i class="fa fa-book"></i> ' + docEscapeHtml(name.slice(0, 18)) + ' - 文档预览',
            area: ['100%', '100%'],
            maxmin: true,   // 支持最大化
            resize: true,
            content: content,
            btn: ['关闭'],
            success: function() {
                // 加载左侧文件树
                $.get('/api/admin/apps/' + currentDocAppId + '/docs', function(res) {
                    if (res.code === 0 && res.data && res.data.tree) {
                        $('#docViewerTree').html(renderDocTree(res.data.tree, ''));
                        bindDocViewerTreeEvents();
                        // 高亮当前文档
                        $('.doc-file[data-path="' + docEscapeHtml(path) + '"]').css('background', '#e6f7ff');
                    } else {
                        $('#docViewerTree').html('<div style="color:#999;padding:10px;">暂无文档</div>');
                    }
                });

                // 加载文档内容
                loadDocViewerContent(path, name);

                // 下载按钮
                $('#docViewerDownload').attr('href', '/api/admin/apps/' + currentDocAppId + '/docs/download?path=' + encodeURIComponent(path));
            }
        });

        window.docViewerLayerIdx = idx;
    }

    // 加载文档内容并渲染（参考 mddoc Home 渲染：markdown + 代码高亮 + 标题TOC）
    function loadDocViewerContent(path, name) {
        $('#docViewerContent').html('<div style="text-align:center;padding:60px 0;color:#999;">加载中...</div>');
        $('#docViewerTitle').text(name);
        $('#docViewerToc').html('');

        $.get('/api/admin/apps/' + currentDocAppId + '/docs/content', {path: path}, function(res) {
            if (res.code !== 0) {
                $('#docViewerContent').html('<div style="text-align:center;padding:60px 0;color:#f56c6c;">' + docEscapeHtml(res.message || '加载失败') + '</div>');
                return;
            }
            try {
                var html = marked.parse(res.data.content || '');
                var $content = $('#docViewerContent');
                $content.html(html);

                // 代码高亮
                $content.find('pre code').each(function(i, block) {
                    try {
                        // vue 等标记按 xml 高亮
                        if (/\blanguage-(vue|html|xml)\b/.test(block.className)) {
                            block.className = 'language-xml';
                        }
                        hljs.highlightElement(block);
                    } catch (e) {}
                });

                // 生成右侧正文标题 TOC
                renderDocViewerToc($content);

                // 高亮左侧文件树当前文档
                $('.doc-file').css('background', '');
                $('.doc-file[data-path="' + docEscapeHtml(path) + '"]').css('background', '#e6f7ff');
            } catch (e) {
                $('#docViewerContent').html('<div style="text-align:center;padding:60px 0;color:#f56c6c;">文档渲染失败</div>');
            }
        }).fail(function() {
            $('#docViewerContent').html('<div style="text-align:center;padding:60px 0;color:#f56c6c;">加载文档失败</div>');
        });
    }

    // 生成正文标题 TOC
    function renderDocViewerToc($content) {
        var headings = $content.find('h1, h2, h3, h4, h5, h6');
        var $toc = $('#docViewerToc');
        $toc.html('');

        if (headings.length === 0) {
            $toc.html('<div style="color:#999;padding:8px;">无目录</div>');
            return;
        }

        var html = '<ul style="list-style:none;margin:0;padding:0;">';
        headings.each(function(index, heading) {
            var id = 'doc-heading-' + index;
            heading.id = id;
            var tag = heading.tagName.toLowerCase();
            var level = parseInt(tag.substring(1), 10);
            var pad = (level - 1) * 14;
            html += '<li style="margin:2px 0;">'
                + '<a href="javascript:void(0);" data-target="' + id + '" title="' + docEscapeHtml(heading.textContent) + '" style="display:block;padding:4px 8px;color:#666;text-decoration:none;border-left:2px solid transparent;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;' + (level > 2 ? 'padding-left:' + (8 + pad) + 'px;' : '') + '">'
                + docEscapeHtml(heading.textContent) + '</a></li>';
        });
        html += '</ul>';
        $toc.html(html);

        // 绑定点击滚动
        $toc.find('a').off('click').on('click', function() {
            var target = document.getElementById($(this).data('target'));
            if (target) target.scrollIntoView({behavior: 'smooth', block: 'start'});
            $toc.find('a').removeClass('doc-toc-active');
            $(this).addClass('doc-toc-active');
        });

        // 正文滚动时联动高亮 TOC
        var $scroll = $('#docViewerContent');
        var $tocScroll = $toc.closest('.doc-viewer-toc');
        $scroll.off('scroll.docToc').on('scroll.docToc', function() {
            var scrollTop = $scroll.scrollTop();
            var currentId = null;
            headings.each(function(index, heading) {
                if (heading.offsetTop - 10 <= scrollTop) {
                    currentId = 'doc-heading-' + index;
                }
            });
            if (currentId) {
                $toc.find('a').removeClass('doc-toc-active');
                var $active = $toc.find('a[data-target="' + currentId + '"]').addClass('doc-toc-active');
                // 让 TOC 滚动到当前高亮项（保持可见）
                if ($tocScroll.length && $active.length) {
                    var tocTop = $tocScroll.scrollTop();
                    var itemTop = $active[0].offsetTop;
                    var itemHeight = $active.outerHeight();
                    if (itemTop < tocTop || itemTop + itemHeight > tocTop + $tocScroll.height()) {
                        $tocScroll.scrollTop(itemTop - $tocScroll.height() / 2 + itemHeight / 2);
                    }
                }
            }
        });
    }

    // 绑定查看弹层内目录树事件
    function bindDocViewerTreeEvents() {
        // 目录折叠
        $('.doc-dir').off('click').on('click', function() {
            var $children = $(this).next('.doc-dir-children');
            if ($children.is(':visible')) {
                $children.hide();
                $(this).find('.fa-folder-open-o').removeClass('fa-folder-open-o').addClass('fa-folder-o');
            } else {
                $children.show();
                $(this).find('.fa-folder-o').removeClass('fa-folder-o').addClass('fa-folder-open-o');
            }
        });

        // 点击文档切换内容
        $('.doc-file').off('click').on('click', function() {
            var path = $(this).data('path');
            var name = $(this).data('name');
            loadDocViewerContent(path, name);
            $('#docViewerDownload').attr('href', '/api/admin/apps/' + currentDocAppId + '/docs/download?path=' + encodeURIComponent(path));
        });
    }
});
</script>
</body>
</html>
