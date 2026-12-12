@php
    $icons = asset('apps/cmspro.webos/images/webos-mobile-icons.svg');
@endphp
@extends('versionmgr::mobile.layout')

@section('pageTitle', '升级历史 · 版本管理')
@section('appTitle', '升级历史')

@section('navbar')
    <a class="wm-navbar__btn" href="{{ url('/admin/versionmgr/mobile') }}" aria-label="返回版本总览">
        <svg class="wm-ico" aria-hidden="true"><use href="{{ $icons }}#wm-i-back"/></svg>
    </a>
    <div class="wm-navbar__title">升级历史</div>
    <button type="button" class="wm-navbar__btn" id="btnRefresh" aria-label="刷新">
        <svg class="wm-ico" aria-hidden="true"><use href="{{ $icons }}#wm-i-refresh"/></svg>
    </button>
@endsection

@section('content')
    <div class="wm-row wm-row--between" style="padding:0 2px 10px">
        <div>
            <div class="vmg-eyebrow">HISTORY</div>
            <div class="wm-title" style="margin-top:3px">共 <span id="histTotal">-</span> 条升级记录</div>
        </div>
        <span class="wm-pill wm-pill--gray">按时间倒序</span>
    </div>

    <div class="wm-chips" style="margin-bottom:4px" id="histChips">
        <button type="button" class="wm-chip is-active" data-filter="all">全部</button>
        <button type="button" class="wm-chip" data-filter="1">成功</button>
        <button type="button" class="wm-chip" data-filter="0">失败</button>
    </div>

    <div id="histList">
        <div class="vmg-skeleton"></div>
        <div class="vmg-skeleton"></div>
        <div class="vmg-skeleton"></div>
    </div>

    <button type="button" class="wm-btn wm-btn--outline wm-btn--block" id="btnMore" style="margin-top:14px" hidden>加载更多</button>

    <p class="vmg-foot">
        升级记录来自系统版本库，包含初始安装与每次升级结果<br>
        <a href="{{ url('/admin/versionmgr/history') }}">在桌面版打开升级历史</a>
    </p>
@endsection

@section('scripts')
    <script>
    (function () {
        var listNode = document.getElementById('histList');
        var moreBtn = document.getElementById('btnMore');
        var totalNode = document.getElementById('histTotal');
        var state = { page: 1, lastPage: 1, filter: 'all', items: [], loading: false };

        function render() {
            if (!state.items.length) {
                listNode.innerHTML = '<div class="wm-empty"><div class="wm-empty__icon">' + VMG.icon('history') +
                    '</div><b>没有匹配的升级记录</b><p>换个筛选条件，或稍后再试。</p></div>';
                moreBtn.hidden = true;
                return;
            }
            listNode.innerHTML = '<div class="vmg-hist">' + state.items.map(function (item) {
                var ok = Number(item.upgrade_result) === 1;
                var operator = item.operator && (item.operator.username || item.operator.name);
                var isCurrent = Number(item.status) === 1;
                var meta = [
                    'Build ' + (item.build || '-'),
                    item.upgrade_type || '升级',
                    operator ? '操作人 ' + operator : '',
                    VMG.fmtTime(item.create_time).slice(5)
                ].filter(Boolean).join(' · ');
                return '<div class="vmg-hist__item">' +
                    '<span class="vmg-hist__dot' + (ok ? '' : ' is-fail') + '"></span>' +
                    '<div class="vmg-hist__card">' +
                        '<div class="vmg-hist__top"><b>v' + VMG.esc(item.version || '-') + '</b>' +
                        (isCurrent ? '<span class="wm-pill wm-pill--gray"><i></i>当前版本</span>' : '') +
                        '<span class="wm-pill ' + (ok ? 'wm-pill--ok' : 'wm-pill--danger') + '"><i></i>' +
                        (ok ? '成功' : '失败') + '</span></div>' +
                        '<div class="vmg-hist__meta">' + VMG.esc(meta) + '</div>' +
                        (item.error_message ? '<div class="vmg-hist__err">' + VMG.esc(item.error_message) + '</div>' : '') +
                    '</div></div>';
            }).join('') + '</div>';
            moreBtn.hidden = state.page >= state.lastPage;
            moreBtn.textContent = state.page >= state.lastPage ? '没有更多了' : '加载更多';
        }

        function load(reset) {
            if (state.loading) { return; }
            state.loading = true;
            if (reset) { state.page = 1; state.items = []; }
            var query = '/history?per_page=20&page=' + state.page;
            if (state.filter !== 'all') { query += '&upgrade_result=' + state.filter; }
            VMG.api(query).then(function (res) {
                var data = res.data || {};
                var page = data.pagination || {};
                state.items = state.items.concat(data.items || []);
                state.lastPage = page.last_page || 1;
                totalNode.textContent = page.total || state.items.length;
                render();
            }).catch(function (error) {
                listNode.innerHTML = '<div class="wm-empty"><div class="wm-empty__icon">' + VMG.icon('alert') +
                    '</div><b>加载失败</b><p>' + VMG.esc(error.message) + '</p></div>';
            }).then(function () {
                state.loading = false;
            });
        }

        document.getElementById('histChips').addEventListener('click', function (event) {
            var chip = event.target.closest('[data-filter]');
            if (!chip) { return; }
            state.filter = chip.getAttribute('data-filter');
            Array.prototype.forEach.call(this.querySelectorAll('.wm-chip'), function (item) {
                item.classList.toggle('is-active', item === chip);
            });
            listNode.innerHTML = '<div class="vmg-skeleton"></div><div class="vmg-skeleton"></div>';
            load(true);
        });

        document.getElementById('btnRefresh').addEventListener('click', function () {
            listNode.innerHTML = '<div class="vmg-skeleton"></div><div class="vmg-skeleton"></div>';
            load(true);
        });

        moreBtn.addEventListener('click', function () {
            if (state.page >= state.lastPage) { return; }
            state.page++;
            load(false);
        });

        load(true);
    })();
    </script>
@endsection
