@php
    $icons = asset('apps/cmspro.webos/images/webos-mobile-icons.svg');
    /* 外壳运行时版本取文件 mtime：外壳修复后所有已适配应用立即拿到新脚本，不被浏览器缓存挡住 */
    $wmAsset = (string) (@filemtime(base_path('public/apps/cmspro.webos/js/webos-mobile.js')) ?: '2.3.85');
@endphp
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#f4f7fa">
    <meta name="format-detection" content="telephone=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('pageTitle', '版本管理')</title>
    {{-- 外壳主题参数优先：CSS 前应用主题色与浅/深色，避免 iframe 首屏闪烁 --}}
    <script src="{{ asset('apps/cmspro.webos/js/webos-theme-init.js') }}?v={{ $wmAsset }}"></script>
    <link rel="stylesheet" href="{{ asset('apps/cmspro.webos/css/webos-mobile.css') }}?v={{ $wmAsset }}">
    <style>
        html,body{margin:0;padding:0;min-height:100%;background:#f4f7fa}
        [hidden]{display:none !important}
        /* 版本管理 · 移动端页面样式（只使用 wm-* 组件能力，不污染组件库） */
        .vmg-body{padding:14px 16px calc(var(--wm-safe-b) + 28px)}
        @media (min-width:768px){
            .vmg-body{max-width:820px;margin:0 auto;padding:20px 24px calc(var(--wm-safe-b) + 32px)}
        }
        .vmg-eyebrow{font-size:9.5px;letter-spacing:.18em;text-transform:uppercase;color:var(--wm-muted)}

        /* 版本 Hero */
        .vmg-hero{
            position:relative;overflow:hidden;border-radius:20px;padding:17px 18px 16px;
            background:
                radial-gradient(120% 120% at 100% 0%,rgba(var(--wm-primary-rgb),.30),transparent 55%),
                linear-gradient(155deg,#102a43 0%,#0b1c2e 58%,#081624 100%);
            color:#e8f1fb;box-shadow:0 18px 36px -24px rgba(8,22,36,.85),inset 0 1px 0 rgba(255,255,255,.08);
        }
        .vmg-hero__glow{position:absolute;right:-54px;top:-64px;width:190px;height:190px;border-radius:50%;
            background:radial-gradient(circle,rgba(var(--wm-primary-rgb),.34),rgba(var(--wm-primary-rgb),0) 68%);pointer-events:none}
        .vmg-hero__grid{position:absolute;inset:0;opacity:.16;pointer-events:none;
            background-image:linear-gradient(rgba(255,255,255,.10) 1px,transparent 1px),linear-gradient(90deg,rgba(255,255,255,.10) 1px,transparent 1px);
            background-size:26px 26px;mask-image:linear-gradient(180deg,rgba(0,0,0,.7),transparent 78%)}
        .vmg-hero__top{position:relative;display:flex;align-items:center;justify-content:space-between;gap:10px}
        .vmg-hero__brand{display:flex;align-items:center;gap:7px;font-size:10.5px;letter-spacing:.12em;color:rgba(226,240,255,.55)}
        .vmg-hero__brand svg{width:15px;height:15px;color:var(--wm-primary-soft)}
        .vmg-hero__ver{position:relative;display:flex;align-items:baseline;gap:2px;margin-top:15px;line-height:1;letter-spacing:-.035em}
        .vmg-hero__ver em{font-style:normal;font-size:15px;font-weight:500;color:var(--wm-primary-soft);margin-right:2px;transform:translateY(-8px)}
        .vmg-hero__ver b{font-size:46px;font-weight:650;font-variant-numeric:tabular-nums}
        .vmg-hero__meta{position:relative;margin-top:9px;font-size:11px;color:rgba(214,232,248,.58);font-variant-numeric:tabular-nums}
        .vmg-hero__meta span+span::before{content:"·";margin:0 6px;opacity:.55}
        .vmg-hero__actions{position:relative;display:flex;gap:8px;margin-top:16px}
        .vmg-hero__actions .wm-btn{height:38px;padding:0 14px;font-size:12.5px;border-radius:10px}
        .vmg-btn-glass{background:rgba(255,255,255,.10);color:#eaf5ff;border:1px solid rgba(255,255,255,.16);
            box-shadow:inset 0 1px 0 rgba(255,255,255,.10);backdrop-filter:blur(8px);-webkit-backdrop-filter:blur(8px)}
        .vmg-btn-glass:active{background:rgba(255,255,255,.16)}
        .vmg-pill-dark{background:rgba(94,234,212,.14);color:#7ff0dd;border:1px solid rgba(94,234,212,.20)}
        .vmg-pill-dark.is-warn{background:rgba(251,146,60,.14);color:#fdba74;border-color:rgba(251,146,60,.22)}

        /* 新版本卡片 */
        .vmg-update{margin-top:12px;padding:14px;border:1px solid #fbe3c6;border-radius:16px;
            background:linear-gradient(180deg,#fffaf4,#fff 46%);box-shadow:0 10px 24px -22px rgba(154,84,10,.55)}
        .vmg-update__top{display:flex;align-items:center;gap:9px}
        .vmg-update__badge{width:30px;height:30px;border-radius:10px;display:flex;align-items:center;justify-content:center;
            background:#fff1e2;color:#ea7c1c;flex:none}
        .vmg-update__badge svg{width:17px;height:17px}
        .vmg-update__head{flex:1;min-width:0}
        .vmg-update__head b{display:block;font-size:15px;letter-spacing:-.01em}
        .vmg-update__head span{display:block;margin-top:2px;font-size:10.5px;color:var(--wm-muted)}
        .vmg-update__path{display:flex;align-items:center;gap:7px;margin-top:11px;padding:8px 10px;border-radius:9px;
            background:#f8fafc;font-size:11px;color:var(--wm-ink-3);font-variant-numeric:tabular-nums}
        .vmg-update__path b{color:var(--wm-ink);font-weight:600}
        .vmg-update__path svg{width:13px;height:13px;color:#94a3b8;flex:none}
        .vmg-update__log{margin-top:10px}
        .vmg-update__actions{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:12px}
        .vmg-update__actions .wm-btn{height:40px;font-size:13px}
        .vmg-update__warn{margin-top:9px;font-size:10.5px;color:#b45309;display:flex;gap:5px;align-items:flex-start}
        .vmg-update__warn svg{width:13px;height:13px;flex:none;margin-top:1px}

        /* 更新日志 */
        .vmg-md{position:relative;font-size:12px;line-height:1.72;color:var(--wm-ink-2);max-height:66px;overflow:hidden}
        .vmg-md.is-open{max-height:none}
        .vmg-md::after{content:"";position:absolute;left:0;right:0;bottom:0;height:26px;
            background:linear-gradient(180deg,rgba(255,255,255,0),#fff);pointer-events:none}
        .vmg-md.is-open::after{display:none}
        .vmg-md h1,.vmg-md h2,.vmg-md h3{font-size:12.5px;margin:8px 0 4px;color:var(--wm-ink)}
        .vmg-md p{margin:4px 0}
        .vmg-md ul,.vmg-md ol{margin:4px 0;padding-left:18px}
        .vmg-md li{margin:2px 0}
        .vmg-md code{padding:1px 5px;border-radius:4px;background:#f4f6f9;font-size:11px}
        .vmg-md a{color:var(--wm-primary-ink)}
        .vmg-md img{max-width:100%;border-radius:8px}
        .vmg-more{margin-top:4px;border:0;background:transparent;padding:0;color:var(--wm-primary-ink);
            font-family:var(--wm-font);font-size:11.5px;cursor:pointer}

        /* 分区标题 */
        .vmg-section{display:flex;align-items:flex-end;justify-content:space-between;gap:10px;padding:18px 3px 8px}
        .vmg-section b{font-size:13.5px;font-weight:600;letter-spacing:-.005em}
        .vmg-section span,.vmg-section a{font-size:10.5px;color:var(--wm-muted);text-decoration:none}
        .vmg-section a{color:var(--wm-primary-ink)}

        /* 快捷入口图标配色 */
        .vmg-ico-blue{background:#eff6ff;color:#2563eb}
        .vmg-ico-amber{background:#fff7ed;color:#c2410c}
        .vmg-ico-teal{background:var(--wm-primary-soft);color:var(--wm-primary-ink)}
        .vmg-ico-red{background:var(--wm-danger-soft);color:#dc2626}
        .vmg-ico-violet{background:#f5f3ff;color:#6d28d9}

        /* 最近升级 */
        .vmg-activity{display:flex;gap:11px;padding:11px 2px;position:relative}
        .vmg-activity+.vmg-activity{border-top:1px solid var(--wm-line-2)}
        .vmg-activity__dot{width:9px;height:9px;border-radius:50%;margin-top:5px;flex:none;background:#10b981;
            box-shadow:0 0 0 3px #ecfdf5}
        .vmg-activity__dot.is-fail{background:#ef4444;box-shadow:0 0 0 3px #fef2f2}
        .vmg-activity__body{flex:1;min-width:0}
        .vmg-activity__line{display:flex;align-items:center;gap:7px}
        .vmg-activity__line b{font-size:12.5px;font-weight:600;font-variant-numeric:tabular-nums}
        .vmg-activity__meta{margin-top:3px;font-size:10.5px;color:var(--wm-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}

        /* 升级包卡片 */
        .vmg-pkg{margin-top:10px;padding:13px 14px;border:1px solid var(--wm-line);border-radius:14px;background:#fff;
            box-shadow:var(--wm-shadow-1);transition:transform .16s var(--wm-ease),border-color .16s}
        .vmg-pkg:active{transform:scale(.995);border-color:#dbe4ee}
        .vmg-pkg__top{display:flex;align-items:flex-start;gap:10px}
        .vmg-pkg__ver{flex:1;min-width:0}
        .vmg-pkg__ver b{font-size:17px;font-weight:650;letter-spacing:-.02em;font-variant-numeric:tabular-nums}
        .vmg-pkg__ver span{display:block;margin-top:2px;font-size:10.5px;color:var(--wm-muted);font-variant-numeric:tabular-nums}
        .vmg-pkg__meta{display:flex;flex-wrap:wrap;gap:5px 9px;margin-top:9px;font-size:10.5px;color:var(--wm-ink-3)}
        .vmg-pkg__log{margin-top:9px;font-size:11px;color:var(--wm-ink-3);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .vmg-pkg__foot{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-top:10px;padding-top:9px;border-top:1px solid #f3f6f9}
        .vmg-pkg__foot .wm-pill{height:20px}
        .vmg-pkg__btns{display:flex;gap:6px}
        .vmg-pkg__btns .wm-btn{height:30px;padding:0 10px;font-size:11.5px;border-radius:8px}

        /* 升级历史 */
        .vmg-hist{position:relative;padding-left:20px}
        .vmg-hist::before{content:"";position:absolute;left:5px;top:9px;bottom:9px;width:1px;background:var(--wm-line)}
        .vmg-hist__item{position:relative;padding-bottom:15px}
        .vmg-hist__item:last-child{padding-bottom:0}
        .vmg-hist__dot{position:absolute;left:-20px;top:5px;width:11px;height:11px;border-radius:50%;
            background:#10b981;box-shadow:0 0 0 3px #ecfdf5}
        .vmg-hist__dot.is-fail{background:#ef4444;box-shadow:0 0 0 3px #fef2f2}
        .vmg-hist__card{padding:12px 13px;border:1px solid var(--wm-line);border-radius:13px;background:#fff;box-shadow:var(--wm-shadow-1)}
        .vmg-hist__top{display:flex;align-items:center;gap:8px}
        .vmg-hist__top b{font-size:14px;font-weight:650;font-variant-numeric:tabular-nums}
        .vmg-hist__top .wm-pill{margin-left:auto}
        .vmg-hist__meta{margin-top:5px;font-size:10.5px;color:var(--wm-muted);font-variant-numeric:tabular-nums}
        .vmg-hist__err{margin-top:7px;padding:7px 8px;border-radius:8px;background:var(--wm-danger-soft);
            font-size:10.5px;line-height:1.5;color:#b91c1c;word-break:break-all}

        /* 修复页 */
        .vmg-note{display:flex;gap:10px;padding:13px 14px;border:1px solid #fde8c9;border-radius:13px;
            background:#fffaf3;font-size:11.5px;line-height:1.65;color:#92400e}
        .vmg-note svg{width:17px;height:17px;flex:none;margin-top:1px;color:#d97706}
        .vmg-steps{margin:0;padding:0;list-style:none;counter-reset:vmgstep}
        .vmg-steps li{position:relative;padding:0 0 15px 34px;counter-increment:vmgstep;font-size:12px;color:var(--wm-ink-2);line-height:1.6}
        .vmg-steps li:last-child{padding-bottom:0}
        .vmg-steps li::before{content:counter(vmgstep);position:absolute;left:0;top:0;width:22px;height:22px;border-radius:7px;
            background:var(--wm-primary-soft);color:var(--wm-primary-ink);font-size:10.5px;font-weight:600;
            display:flex;align-items:center;justify-content:center}
        .vmg-steps li::after{content:"";position:absolute;left:10.5px;top:25px;bottom:4px;width:1px;background:var(--wm-line)}
        .vmg-steps li:last-child::after{display:none}
        .vmg-steps b{display:block;font-size:12.5px;color:var(--wm-ink);margin-bottom:1px}

        /* 上传面板 */
        .vmg-drop{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:7px;
            padding:22px 14px;border:1.5px dashed #cfdbe8;border-radius:13px;background:#f8fbfd;text-align:center;cursor:pointer}
        .vmg-drop.has-file{border-style:solid;border-color:var(--wm-primary);background:var(--wm-primary-soft)}
        .vmg-drop svg{width:26px;height:26px;color:#94a3b8}
        .vmg-drop.has-file svg{color:var(--wm-primary-ink)}
        .vmg-drop b{font-size:13px;font-weight:600}
        .vmg-drop span{font-size:10.5px;color:var(--wm-muted)}
        .vmg-file{display:none;margin-top:9px;padding:9px 11px;border-radius:9px;background:#f8fafc;
            font-size:11px;color:var(--wm-ink-2);word-break:break-all}
        .vmg-file.show{display:block}

        /* 升级进度遮罩 */
        .vmg-progress{position:fixed;inset:0;z-index:150;display:flex;align-items:center;justify-content:center;padding:24px;
            background:rgba(5,14,24,.76);backdrop-filter:blur(7px);-webkit-backdrop-filter:blur(7px);
            opacity:0;visibility:hidden;transition:opacity .24s var(--wm-ease),visibility .24s}
        .vmg-progress.is-open{opacity:1;visibility:visible}
        .vmg-progress__card{width:100%;max-width:332px;padding:22px 20px 18px;border-radius:20px;background:#fff;
            box-shadow:0 30px 60px -30px rgba(0,0,0,.55);text-align:center}
        .vmg-progress__ring{width:54px;height:54px;margin:0 auto 13px;border-radius:50%;display:flex;align-items:center;justify-content:center;
            background:var(--wm-primary-soft);color:var(--wm-primary-ink);position:relative}
        .vmg-progress__ring svg{width:26px;height:26px}
        .vmg-progress__ring::after{content:"";position:absolute;inset:-5px;border-radius:50%;
            border:2px solid rgba(22,186,170,.18);border-top-color:var(--wm-primary);animation:vmg-spin 1s linear infinite}
        @keyframes vmg-spin{to{transform:rotate(360deg)}}
        .vmg-progress__title{font-size:15px;font-weight:600}
        .vmg-progress__sub{margin-top:4px;font-size:11px;color:var(--wm-muted);min-height:16px}
        .vmg-bar{height:7px;margin-top:15px;border-radius:99px;background:#eef2f6;overflow:hidden}
        .vmg-bar i{display:block;height:100%;width:0;border-radius:99px;background:linear-gradient(90deg,#1cc7b5,#0d9f93);transition:width .5s var(--wm-ease)}
        .vmg-progress__pct{margin-top:7px;font-size:10.5px;color:var(--wm-muted);font-variant-numeric:tabular-nums}
        .vmg-progress__step{margin-top:11px;padding:8px 10px;border-radius:9px;background:#f8fafc;
            font-size:10.5px;line-height:1.55;color:var(--wm-ink-3);text-align:left;max-height:74px;overflow:auto;word-break:break-all}
        .vmg-progress__tip{margin-top:10px;font-size:10px;color:#b45309;line-height:1.5}
        .vmg-progress.is-fail .vmg-progress__ring{background:var(--wm-danger-soft);color:#dc2626}
        .vmg-progress.is-fail .vmg-progress__ring::after{display:none}
        .vmg-progress.is-ok .vmg-progress__ring{background:var(--wm-ok-soft);color:#047857}
        .vmg-progress.is-ok .vmg-progress__ring::after{display:none}

        /* 底部说明 */
        .vmg-foot{margin-top:22px;text-align:center;font-size:10px;color:#b6c2d1;line-height:1.7}
        .vmg-foot a{color:#94a3b8;text-decoration:none}
        .vmg-skeleton{height:64px;margin-top:10px;border-radius:14px;
            background:linear-gradient(90deg,#eef2f7 25%,#f8fbfd 37%,#eef2f7 63%);background-size:400% 100%;animation:wm-shimmer 1.4s ease infinite}

        /* 深色：跟随 WebOS 外壳（webos-theme-init.js 写入 data-wm-scheme） */
        html[data-wm-scheme="dark"],html[data-wm-scheme="dark"] body{background:var(--wm-canvas);color:var(--wm-ink)}
        html[data-wm-scheme="dark"] .vmg-update{background:linear-gradient(180deg,#1d2432,#101a2a);border-color:#3b2c1d}
        html[data-wm-scheme="dark"] .vmg-pkg,
        html[data-wm-scheme="dark"] .vmg-hist__card,
        html[data-wm-scheme="dark"] .vmg-progress__card{background:var(--wm-paper);border-color:var(--wm-line);color:var(--wm-ink)}
        html[data-wm-scheme="dark"] .vmg-update__path,
        html[data-wm-scheme="dark"] .vmg-file,
        html[data-wm-scheme="dark"] .vmg-progress__step,
        html[data-wm-scheme="dark"] .vmg-md code{background:var(--wm-line-2);border-color:var(--wm-line);color:var(--wm-ink-2)}
        html[data-wm-scheme="dark"] .vmg-drop{background:var(--wm-line-2);border-color:var(--wm-line);color:var(--wm-ink-2)}
        html[data-wm-scheme="dark"] .vmg-note{background:#2a2116;border-color:#4a351d;color:#fcd34d}
        html[data-wm-scheme="dark"] .vmg-update__warn{color:#fbbf24}
        html[data-wm-scheme="dark"] .vmg-md::after{background:linear-gradient(180deg,rgba(16,26,42,0),var(--wm-paper))}
        html[data-wm-scheme="dark"] .vmg-pkg__foot{border-top-color:var(--wm-line-2)}
        html[data-wm-scheme="dark"] .vmg-bar{background:var(--wm-line-2)}
        html[data-wm-scheme="dark"] .vmg-skeleton{background:linear-gradient(90deg,#182235 25%,#223049 37%,#182235 63%);background-size:400% 100%}
        html[data-wm-scheme="dark"] .vmg-foot{color:var(--wm-muted)}
        html[data-wm-scheme="dark"] .vmg-foot a{color:var(--wm-ink-3)}
    </style>
    @yield('head')
</head>
<body class="vmg-body-root" data-app-title="@yield('appTitle', '版本管理')">
<div class="wm-page">
    @hasSection('navbar')
        <div class="wm-navbar">@yield('navbar')</div>
    @endif
    <div class="wm-page__body vmg-body">
        @yield('content')
    </div>
</div>

<script>window.WM_ASSETS = { icons: @json($icons) };</script>
<script src="{{ asset('apps/cmspro.webos/js/webos-mobile.js') }}?v={{ $wmAsset }}"></script>
<script>
/* 版本管理移动端公共运行时：只依赖 WM 基础能力，接口复用应用现有 /api/* */
(function () {
    var API = '/admin/versionmgr/api';
    var meta = document.querySelector('meta[name="csrf-token"]');
    var token = meta ? meta.getAttribute('content') : '';

    function request(path, options) {
        options = options || {};
        var headers = Object.assign({
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': token
        }, options.headers || {});
        var body = options.body;
        if (options.json !== undefined) {
            headers['Content-Type'] = 'application/json';
            body = JSON.stringify(options.json);
        }
        return fetch(API + path, {
            method: options.method || 'GET',
            headers: headers,
            body: body,
            credentials: 'same-origin',
            cache: 'no-store'
        }).then(function (response) {
            if (response.status === 419 || response.status === 401) {
                var authError = new Error('登录状态已失效，请刷新页面后重试');
                authError.fatal = true;
                throw authError;
            }
            return response.json().catch(function () {
                throw new Error('服务返回异常（HTTP ' + response.status + '）');
            });
        }).then(function (res) {
            if (!res || typeof res !== 'object') { throw new Error('服务返回异常'); }
            if (res.code !== 0) {
                var apiError = new Error(res.message || '操作失败');
                apiError.apiCode = res.code;
                throw apiError;
            }
            return res;
        });
    }

    function fmtSize(bytes) {
        bytes = Number(bytes) || 0;
        if (bytes < 1024) { return bytes + ' B'; }
        if (bytes < 1048576) { return (bytes / 1024).toFixed(1) + ' KB'; }
        return (bytes / 1048576).toFixed(1) + ' MB';
    }

    function fmtTime(value) {
        if (!value) { return '-'; }
        return String(value).replace('T', ' ').replace(/\.\d+Z?$/, '').slice(0, 16);
    }

    var STATUS = {
        idle: '空闲', pending: '等待中', running: '升级中', success: '升级成功',
        failed: '升级失败', rolling_back: '回滚中', rolled_back: '已回滚', rollback_failed: '回滚失败'
    };

    function markdown(text) {
        text = String(text || '').trim();
        if (!text) { return ''; }
        if (window.marked && typeof window.marked.parse === 'function') {
            try { return window.marked.parse(text); } catch (e) { /* 降级为纯文本 */ }
        }
        return '<p>' + WM.esc(text).replace(/\n/g, '<br>') + '</p>';
    }

    function clampLog(node, html) {
        if (!node) { return; }
        node.innerHTML = html || '<p class="wm-muted">暂无更新日志</p>';
        node.classList.remove('is-open');
        var more = node.parentNode.querySelector('.vmg-more');
        if (more) { more.remove(); }
        window.setTimeout(function () {
            if (node.scrollHeight > node.clientHeight + 2) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'vmg-more';
                btn.textContent = '查看全部更新内容';
                btn.addEventListener('click', function () {
                    node.classList.add('is-open');
                    btn.remove();
                });
                node.insertAdjacentElement('afterend', btn);
            }
        }, 30);
    }

    function confirmSheet(options) {
        return new Promise(function (resolve) {
            var danger = options.danger === true;
            WM.sheet({
                head: '<div class="wm-sheet__head"><div class="wm-sheet__head-text"><b>' +
                    WM.esc(options.title || '请确认') + '</b><span>' + WM.esc(options.subtitle || '') + '</span></div>' +
                    '<button class="wm-sheet__close" data-sheet-close>' + WM.icon('x') + '</button></div>',
                body: '<div style="padding:14px 18px;font-size:13px;line-height:1.7;color:#475569">' +
                    WM.esc(options.text || '') + '</div>',
                foot: '<div class="wm-sheet__foot wm-row" style="gap:8px">' +
                    '<button type="button" class="wm-btn wm-btn--ghost" style="flex:1" data-sheet-close>取消</button>' +
                    '<button type="button" class="wm-btn ' + (danger ? 'wm-btn--danger' : 'wm-btn--primary') +
                    '" style="flex:1.4" data-confirm>' + WM.esc(options.confirmText || '确定') + '</button></div>',
                onClose: function () { resolve(false); }
            }).addEventListener('click', function (event) {
                if (event.target.closest('[data-confirm]')) {
                    var panel = event.target.closest('.wm-sheet');
                    if (panel) { panel.__wmResolved = true; }
                    resolve(true);
                    WM.closeSheet();
                }
            });
        });
    }

    function progressOverlay(title, subtitle) {
        var node = document.createElement('div');
        node.className = 'vmg-progress is-open';
        node.innerHTML = '<div class="vmg-progress__card">' +
            '<div class="vmg-progress__ring">' + WM.icon('cloud') + '</div>' +
            '<div class="vmg-progress__title">' + WM.esc(title || '正在升级') + '</div>' +
            '<div class="vmg-progress__sub">' + WM.esc(subtitle || '请保持页面打开，不要锁屏') + '</div>' +
            '<div class="vmg-bar"><i></i></div>' +
            '<div class="vmg-progress__pct">0%</div>' +
            '<div class="vmg-progress__step">正在创建升级任务…</div>' +
            '<div class="vmg-progress__tip">升级期间系统可能短暂不可用，完成前请不要关闭页面。</div>' +
            '</div>';
        document.body.appendChild(node);
        var bar = node.querySelector('.vmg-bar i');
        var pct = node.querySelector('.vmg-progress__pct');
        var step = node.querySelector('.vmg-progress__step');
        var sub = node.querySelector('.vmg-progress__sub');
        var ring = node.querySelector('.vmg-progress__ring');

        return {
            node: node,
            update: function (data) {
                data = data || {};
                var p = Math.max(0, Math.min(100, Number(data.progress) || 0));
                bar.style.width = p + '%';
                pct.textContent = p + '% · ' + (STATUS[data.status] || data.status || '处理中');
                var lines = [];
                if (data.current_step) { lines.push(WM.esc(data.current_step)); }
                if (data.completed_steps && data.completed_steps.length) {
                    lines.push('已完成：v' + data.completed_steps.map(WM.esc).join('、v'));
                }
                if (data.message) { lines.push(WM.esc(data.message)); }
                if (data.error_message) { lines.push('<span style="color:#dc2626">' + WM.esc(data.error_message) + '</span>'); }
                if (lines.length) { step.innerHTML = lines.join('<br>'); }
                if (data.status === 'running') { sub.textContent = '正在执行升级步骤，请保持页面打开'; }
            },
            note: function (text) { sub.textContent = text; },
            finish: function (ok, data) {
                node.classList.add(ok ? 'is-ok' : 'is-fail');
                ring.innerHTML = WM.icon(ok ? 'check' : 'alert');
                node.querySelector('.vmg-progress__title').textContent = ok ? '升级完成' : '升级未完成';
                node.querySelector('.vmg-progress__tip').textContent = ok ? '即将刷新页面…' : '请查看错误信息后重试。';
                bar.style.width = '100%';
                pct.textContent = ok ? '100%' : (Number(data && data.progress) || 0) + '%';
                if (!ok) {
                    var box = node.querySelector('.vmg-progress__step');
                    box.innerHTML = WM.esc((data && data.error_message) || '升级失败，请稍后重试') +
                        '<br><button type="button" class="wm-btn wm-btn--ghost wm-btn--sm" style="margin-top:8px" data-close-progress>关闭</button>';
                    box.querySelector('[data-close-progress]').addEventListener('click', function () { node.remove(); });
                }
            }
        };
    }

    function runUpgrade(options) {
        var overlay = progressOverlay(options.title, options.subtitle);
        var finished = false;
        var pollTimer = null;
        var failures = 0;

        function poll() {
            request('/upgrade/status').then(function (res) {
                failures = 0;
                var data = res.data || {};
                overlay.update(data);
                if (data.status === 'success') { done(true, data); }
                else if (['failed', 'rolled_back', 'rollback_failed'].indexOf(data.status) !== -1) { done(false, data); }
            }).catch(function () {
                failures++;
                overlay.note('连接暂时中断，正在等待服务恢复…');
                if (failures > 40) { done(false, { error_message: '长时间无法获取升级状态，请刷新页面后到升级历史查看结果' }); }
            });
        }

        function done(ok, data) {
            if (finished) { return; }
            finished = true;
            window.clearInterval(pollTimer);
            overlay.finish(ok, data);
            if (ok) {
                WM.toast('升级成功，页面即将刷新');
                window.setTimeout(function () { window.location.reload(); }, 1500);
            } else {
                WM.toast((data && data.error_message) || '升级失败');
            }
        }

        pollTimer = window.setInterval(poll, 2500);
        window.setTimeout(poll, 700);

        options.request().then(function (res) {
            var data = res.data || {};
            overlay.update(data);
            if (data.status === 'success') { done(true, data); }
            else if (['failed', 'rolled_back', 'rollback_failed'].indexOf(data.status) !== -1) { done(false, data); }
            else { poll(); }
        }).catch(function (error) {
            // 业务错误（如版本前置校验失败、已有任务）直接展示；
            // 仅网络/服务重启导致的请求中断才继续轮询状态
            if (error && (error.apiCode || error.fatal)) {
                done(false, { error_message: error.message });
                return;
            }
            overlay.note('请求已中断，正在读取升级状态…');
            poll();
        });
    }

    window.VMG = {
        api: request,
        esc: WM.esc,
        icon: WM.icon,
        fmtSize: fmtSize,
        fmtTime: fmtTime,
        status: STATUS,
        markdown: markdown,
        clampLog: clampLog,
        confirm: confirmSheet,
        runUpgrade: runUpgrade,
        toast: WM.toast,
        // 根页退出：外壳内关闭应用，独立访问回移动桌面
        exit: function (url) {
            url = url || '/admin/cmspro/webos/mobile';
            if (WM.shell) { WM.shell.exit(url); return; }
            window.location.href = url;
        }
    };

    // 在 WebOS 应用壳内声明本页自带导航：外壳隐藏重复标题栏，标题以页面 wm-navbar 为准
    (function () {
        if (!WM.shell || !WM.shell.active()) { return; }
        var navTitle = document.querySelector('.wm-navbar__title');
        var title = ((navTitle && navTitle.textContent) || document.body.getAttribute('data-app-title') || document.title)
            .replace(/\s+/g, ' ').trim();
        WM.shell.navbar(true, title);
        if (navTitle && window.MutationObserver) {
            new MutationObserver(function () {
                var next = navTitle.textContent.replace(/\s+/g, ' ').trim();
                if (next) { WM.shell.title(next); }
            }).observe(navTitle, { childList: true, characterData: true, subtree: true });
        }
    })();
})();
</script>
@yield('scripts')
</body>
</html>
