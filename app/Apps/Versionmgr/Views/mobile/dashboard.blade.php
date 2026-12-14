@php
    $icons = asset('apps/cmspro.webos/images/webos-mobile-icons.svg');
@endphp
@extends('versionmgr::mobile.layout')

@section('pageTitle', '版本管理 · CmsPro')
@section('appTitle', '版本管理')

@section('navbar')
    <button type="button" class="wm-navbar__btn" data-vmg-exit aria-label="返回桌面">
        <svg class="wm-ico" aria-hidden="true"><use href="{{ $icons }}#wm-i-back"/></svg>
    </button>
    <div class="wm-navbar__title">版本管理</div>
    <a class="wm-navbar__btn" href="{{ url('/admin/versionmgr') }}" target="_blank" rel="noopener" aria-label="桌面版">
        <svg class="wm-ico" aria-hidden="true"><use href="{{ $icons }}#wm-i-monitor"/></svg>
    </a>
@endsection

@section('content')
    <section class="vmg-hero" aria-label="当前版本">
        <div class="vmg-hero__glow"></div>
        <div class="vmg-hero__grid"></div>
        <div class="vmg-hero__top">
            <span class="vmg-hero__brand">
                <svg class="wm-ico" aria-hidden="true"><use href="{{ $icons }}#wm-i-package"/></svg>
                CMS PRO · VERSION CONTROL
            </span>
            <span class="wm-pill vmg-pill-dark" id="statusPill"><i></i>正在检查</span>
        </div>
        <div class="vmg-hero__ver">
            <em>v</em><b>{{ $currentVersion['version'] ?? '5.0.1' }}</b>
        </div>
        <div class="vmg-hero__meta">
            <span>Build {{ ($currentVersion['build'] ?? '') ?: '-' }}</span>
            <span>{{ !empty($currentVersion['install_time']) ? '安装于 ' . $currentVersion['install_time'] : '当前运行版本' }}</span>
        </div>
        <div class="vmg-hero__actions">
            <button type="button" class="wm-btn vmg-btn-glass" id="btnCheck">
                <svg class="wm-ico" aria-hidden="true"><use href="{{ $icons }}#wm-i-refresh"/></svg>
                <span>检查更新</span>
            </button>
            <a class="wm-btn vmg-btn-glass" href="{{ url('/admin/versionmgr/mobile/history') }}">
                <svg class="wm-ico" aria-hidden="true"><use href="{{ $icons }}#wm-i-history"/></svg>
                <span>升级历史</span>
            </a>
        </div>
    </section>

    <section class="vmg-update" id="updateCard" hidden aria-live="polite">
        <div class="vmg-update__top">
            <span class="vmg-update__badge">
                <svg class="wm-ico" aria-hidden="true"><use href="{{ $icons }}#wm-i-arrow-up"/></svg>
            </span>
            <div class="vmg-update__head">
                <b>发现新版本 <span id="latestVersion">-</span></b>
                <span id="latestBuild">Build -</span>
            </div>
            <span class="wm-pill wm-pill--warn"><i></i>可升级</span>
        </div>
        <div class="vmg-update__path">
            <b id="pathFrom">v-</b>
            <svg class="wm-ico" aria-hidden="true"><use href="{{ $icons }}#wm-i-arrow-up"/></svg>
            <b id="pathTo">v-</b>
            <span id="pathSteps" style="margin-left:auto"></span>
        </div>
        <div class="vmg-update__log" id="updateLogBox">
            <div class="vmg-md" id="updateLog"></div>
        </div>
        <div class="vmg-update__warn" id="packagesWarn" hidden>
            <svg class="wm-ico" aria-hidden="true"><use href="{{ $icons }}#wm-i-alert"/></svg>
            <span>部分升级包尚未就绪，升级可能无法完成，请先到升级管理中补齐。</span>
        </div>
        <div class="vmg-update__actions">
            <button type="button" class="wm-btn wm-btn--primary" id="btnUpgrade">立即升级</button>
            <button type="button" class="wm-btn wm-btn--ghost" id="btnSkip">跳过此版本</button>
        </div>
    </section>

    <div class="vmg-section">
        <b>快捷管理</b>
        <span>VERSION OPS</span>
    </div>

    <div class="wm-list">
        <a class="wm-cell" href="{{ url('/admin/versionmgr/mobile/packages') }}">
            <span class="wm-cell__icon vmg-ico-blue">
                <svg class="wm-ico" aria-hidden="true"><use href="{{ $icons }}#wm-i-package"/></svg>
            </span>
            <span class="wm-cell__body">
                <span class="wm-cell__title">升级管理</span>
                <span class="wm-cell__desc">上传升级包、执行指定版本升级</span>
            </span>
            <span class="wm-cell__value" id="pkgCount">-</span>
            <svg class="wm-cell__arrow" aria-hidden="true"><use href="{{ $icons }}#wm-i-chev"/></svg>
        </a>
        <a class="wm-cell" href="{{ url('/admin/versionmgr/mobile/history') }}">
            <span class="wm-cell__icon vmg-ico-teal">
                <svg class="wm-ico" aria-hidden="true"><use href="{{ $icons }}#wm-i-history"/></svg>
            </span>
            <span class="wm-cell__body">
                <span class="wm-cell__title">升级历史</span>
                <span class="wm-cell__desc">查看版本变更、结果与操作人</span>
            </span>
            <span class="wm-cell__value" id="historyCount">-</span>
            <svg class="wm-cell__arrow" aria-hidden="true"><use href="{{ $icons }}#wm-i-chev"/></svg>
        </a>
        <a class="wm-cell" href="{{ url('/admin/versionmgr/mobile/repair') }}">
            <span class="wm-cell__icon vmg-ico-amber">
                <svg class="wm-ico" aria-hidden="true"><use href="{{ $icons }}#wm-i-tool"/></svg>
            </span>
            <span class="wm-cell__body">
                <span class="wm-cell__title">版本修复</span>
                <span class="wm-cell__desc">检查官方版本，修复缺失或损坏文件</span>
            </span>
            <span class="wm-pill wm-pill--gray">建议桌面端</span>
            <svg class="wm-cell__arrow" aria-hidden="true"><use href="{{ $icons }}#wm-i-chev"/></svg>
        </a>
    </div>

    <div class="vmg-section">
        <b>最近升级</b>
        <a href="{{ url('/admin/versionmgr/mobile/history') }}">全部记录</a>
    </div>

    <div class="wm-card" id="recentBox" style="padding:4px 13px">
        <div class="vmg-skeleton" style="margin:10px 0"></div>
    </div>

    <p class="vmg-foot">
        CmsPro Version Manager · 移动端<br>
        <a href="{{ url('/admin/versionmgr') }}">在桌面版打开版本管理</a>
    </p>
@endsection

@section('scripts')
    <script src="{{ asset('CmsProUi/component/marked/marked.min.js') }}"></script>
    <script>
    (function () {
        var exitBtn = document.querySelector('[data-vmg-exit]');
        if (exitBtn) {
            exitBtn.addEventListener('click', function () { VMG.exit(); });
        }

        var statusPill = document.getElementById('statusPill');
        var updateCard = document.getElementById('updateCard');
        var btnCheck = document.getElementById('btnCheck');
        var btnUpgrade = document.getElementById('btnUpgrade');
        var btnSkip = document.getElementById('btnSkip');
        var lastCheck = null;

        function setStatus(text, tone) {
            statusPill.className = 'wm-pill vmg-pill-dark' + (tone === 'warn' ? ' is-warn' : '');
            statusPill.innerHTML = '<i></i>' + VMG.esc(text);
        }

        function renderUpdate(data) {
            lastCheck = data;
            document.getElementById('latestVersion').textContent = 'v' + data.latest_version;
            document.getElementById('latestBuild').textContent = 'Build ' + (data.latest_build || '-');
            document.getElementById('pathFrom').textContent = 'v' + (data.current_version || '-');
            document.getElementById('pathTo').textContent = 'v' + (data.latest_version || '-');
            var steps = data.upgrade_path || [];
            document.getElementById('pathSteps').textContent = steps.length > 1 ? steps.length + ' 个步骤' : '单步升级';
            document.getElementById('packagesWarn').hidden = data.packages_ready !== false;
            VMG.clampLog(document.getElementById('updateLog'), VMG.markdown(data.changelog));
            updateCard.hidden = false;
            setStatus('v' + data.latest_version + ' 可升级', 'warn');
        }

        function clearUpdate() {
            updateCard.hidden = true;
            lastCheck = null;
        }

        // 主屏「新」角标同步（2.3.81）：外壳以版本检查结果为准，页内检查/跳过/升级后即时同步，
        // 避免主屏仍挂着过期的「新」提示
        function syncShellBadge(hasUpdate) {
            if (window.WM && WM.shell && typeof WM.shell.post === 'function') {
                WM.shell.post('webos:version-badge', { hasUpdate: !!hasUpdate });
            }
        }

        function check(silent) {
            if (!silent) {
                btnCheck.disabled = true;
                btnCheck.querySelector('span').textContent = '检查中…';
            }
            return VMG.api('/check').then(function (res) {
                var data = res.data || {};
                if (data.has_update && !data.is_skipped) {
                    renderUpdate(data);
                    syncShellBadge(true);
                    if (!silent) { VMG.toast('发现新版本 v' + data.latest_version); }
                } else if (data.has_update && data.is_skipped) {
                    clearUpdate();
                    syncShellBadge(false);
                    setStatus('已跳过 v' + data.latest_version);
                    if (!silent) { VMG.toast('该版本已跳过，可到升级管理手动升级'); }
                } else {
                    clearUpdate();
                    syncShellBadge(false);
                    setStatus('已是最新版本');
                    if (!silent) { VMG.toast('当前已是最新版本'); }
                }
            }).catch(function (error) {
                setStatus('检查失败');
                if (!silent) { VMG.toast(error.message); }
            }).then(function () {
                btnCheck.disabled = false;
                btnCheck.querySelector('span').textContent = '检查更新';
            });
        }

        function loadStats() {
            VMG.api('/packages?per_page=1').then(function (res) {
                var page = (res.data || {}).pagination || {};
                document.getElementById('pkgCount').textContent = page.total || 0;
            }).catch(function () {});
            VMG.api('/history?per_page=3').then(function (res) {
                var data = res.data || {};
                var page = data.pagination || {};
                document.getElementById('historyCount').textContent = page.total || 0;
                renderRecent(data.items || []);
            }).catch(function () {
                renderRecent([]);
            });
        }

        function renderRecent(items) {
            var box = document.getElementById('recentBox');
            if (!items.length) {
                box.innerHTML = '<div class="wm-empty" style="padding:26px 10px">' +
                    '<div class="wm-empty__icon">' + VMG.icon('history') + '</div>' +
                    '<b>还没有升级记录</b><p>首次执行升级后会在此显示。</p></div>';
                return;
            }
            box.innerHTML = items.map(function (item) {
                var ok = Number(item.upgrade_result) === 1;
                return '<div class="vmg-activity">' +
                    '<span class="vmg-activity__dot' + (ok ? '' : ' is-fail') + '"></span>' +
                    '<div class="vmg-activity__body">' +
                        '<div class="vmg-activity__line"><b>v' + VMG.esc(item.version || '-') + '</b>' +
                        '<span class="wm-pill ' + (ok ? 'wm-pill--ok' : 'wm-pill--danger') + '"><i></i>' + (ok ? '成功' : '失败') + '</span></div>' +
                        '<div class="vmg-activity__meta">' + VMG.esc(item.upgrade_type || '升级') + ' · Build ' +
                        VMG.esc(item.build || '-') + ' · ' + VMG.esc(VMG.fmtTime(item.create_time)) + '</div>' +
                    '</div></div>';
            }).join('');
        }

        btnCheck.addEventListener('click', function () { check(false); });

        btnUpgrade.addEventListener('click', function () {
            if (!lastCheck || !lastCheck.has_update) { VMG.toast('请先检查更新'); return; }
            var target = lastCheck.latest_version;
            VMG.confirm({
                title: '升级到 v' + target,
                subtitle: '系统版本升级',
                text: '将从 v' + lastCheck.current_version + ' 升级到 v' + target +
                    '。升级期间系统会短暂不可用，建议使用稳定的网络，并保持本页面打开。',
                confirmText: '开始升级'
            }).then(function (ok) {
                if (!ok) { return; }
                VMG.runUpgrade({
                    title: '正在升级到 v' + target,
                    subtitle: '请保持页面打开，不要锁屏',
                    request: function () {
                        return VMG.api('/upgrade', { method: 'POST', json: { target_version: target } });
                    }
                });
            });
        });

        btnSkip.addEventListener('click', function () {
            if (!lastCheck || !lastCheck.has_update) { return; }
            var version = lastCheck.latest_version;
            var build = lastCheck.latest_build || '';
            VMG.confirm({
                title: '跳过 v' + version,
                subtitle: '不再提示该版本',
                text: '跳过后将不再自动提示此版本，你仍可在「升级管理」中手动选择升级。',
                confirmText: '跳过此版本'
            }).then(function (ok) {
                if (!ok) { return; }
                VMG.api('/skip', { method: 'POST', json: { version: version, build: build } }).then(function () {
                    clearUpdate();
                    syncShellBadge(false);
                    setStatus('已跳过 v' + version);
                    VMG.toast('已跳过 v' + version);
                }).catch(function (error) { VMG.toast(error.message); });
            });
        });

        check(true);
        loadStats();
    })();
    </script>
@endsection
