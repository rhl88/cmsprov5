@php
    $icons = asset('apps/cmspro.webos/images/webos-mobile-icons.svg');
@endphp
@extends('versionmgr::mobile.layout')

@section('pageTitle', '升级包 · 版本管理')
@section('appTitle', '升级包')

@section('navbar')
    <a class="wm-navbar__btn" href="{{ url('/admin/versionmgr/mobile') }}" aria-label="返回版本总览">
        <svg class="wm-ico" aria-hidden="true"><use href="{{ $icons }}#wm-i-back"/></svg>
    </a>
    <div class="wm-navbar__title">升级包</div>
    <button type="button" class="wm-navbar__btn" id="btnUpload" aria-label="上传升级包">
        <svg class="wm-ico" aria-hidden="true"><use href="{{ $icons }}#wm-i-plus"/></svg>
    </button>
@endsection

@section('content')
    <div class="wm-row wm-row--between" style="padding:0 2px 10px">
        <div>
            <div class="vmg-eyebrow">PACKAGES</div>
            <div class="wm-title" style="margin-top:3px">已安装 <span id="pkgTotal">-</span> 个升级包</div>
        </div>
        <span class="wm-pill wm-pill--gray">当前 v{{ $currentVersion ?: '-' }}</span>
    </div>

    <div class="wm-chips" style="margin-bottom:4px" id="filterChips">
        <button type="button" class="wm-chip is-active" data-filter="all">全部</button>
        <button type="button" class="wm-chip" data-filter="local">本地上传</button>
        <button type="button" class="wm-chip" data-filter="remote">远程下载</button>
    </div>

    <div id="pkgList">
        <div class="vmg-skeleton"></div>
        <div class="vmg-skeleton"></div>
        <div class="vmg-skeleton"></div>
    </div>

    <button type="button" class="wm-btn wm-btn--outline wm-btn--block" id="btnMore" style="margin-top:14px" hidden>加载更多</button>

    <p class="vmg-foot">
        升级包来源：远程版本服务自动下载 / 管理员本地上传 zip 包<br>
        <a href="{{ url('/admin/versionmgr/packages') }}">在桌面版打开升级管理</a>
    </p>
@endsection

@section('scripts')
    <script src="{{ asset('CmsProUi/component/marked/marked.min.js') }}"></script>
    <script>
    (function () {
        var currentVersion = @json((string) $currentVersion);
        var listNode = document.getElementById('pkgList');
        var moreBtn = document.getElementById('btnMore');
        var totalNode = document.getElementById('pkgTotal');
        var state = { page: 1, lastPage: 1, filter: 'all', items: [], loading: false };

        function compareVersion(a, b) {
            var pa = String(a || '').split('.'), pb = String(b || '').split('.');
            var len = Math.max(pa.length, pb.length);
            for (var i = 0; i < len; i++) {
                var na = parseInt(pa[i], 10) || 0, nb = parseInt(pb[i], 10) || 0;
                if (na > nb) { return 1; }
                if (na < nb) { return -1; }
            }
            return 0;
        }

        function upgradeState(item) {
            var cmp = compareVersion(item.to_version, currentVersion);
            if (cmp < 0) { return { can: false, label: '不可降级', tip: '目标版本低于当前系统版本' }; }
            if (cmp === 0) { return { can: true, label: '重新执行', tip: '当前已是该版本，可重新执行覆盖' }; }
            return { can: true, label: '升级', tip: '' };
        }

        function sourcePill(source) {
            return source === 'local'
                ? '<span class="wm-pill wm-pill--info"><i></i>本地上传</span>'
                : '<span class="wm-pill wm-pill--ok"><i></i>远程下载</span>';
        }

        function logLine(text) {
            var line = String(text || '').replace(/[#*`>\-]/g, ' ').replace(/\s+/g, ' ').trim();
            return line || '暂无更新日志';
        }

        function render(reset) {
            if (reset) { listNode.innerHTML = ''; }
            if (!state.items.length) {
                listNode.innerHTML = '<div class="wm-empty"><div class="wm-empty__icon">' + VMG.icon('package') +
                    '</div><b>暂无升级包</b><p>可上传本地 zip 包，或到版本总览检查更新。</p></div>';
                moreBtn.hidden = true;
                return;
            }
            listNode.innerHTML = state.items.map(function (item, index) {
                var st = upgradeState(item);
                var status = Number(item.status) === 1
                    ? '<span class="wm-pill wm-pill--ok"><i></i>可用</span>'
                    : '<span class="wm-pill wm-pill--gray"><i></i>禁用</span>';
                return '<article class="vmg-pkg" data-index="' + index + '">' +
                    '<div class="vmg-pkg__top">' +
                        '<div class="vmg-pkg__ver"><b>v' + VMG.esc(item.to_version || '-') + '</b>' +
                        '<span>来自 v' + VMG.esc(item.from_version || '-') + ' · Build ' + VMG.esc(item.build || '-') + '</span></div>' +
                        sourcePill(item.source) +
                    '</div>' +
                    '<div class="vmg-pkg__meta"><span>' + VMG.fmtSize(item.package_size) + '</span>' + status +
                        '<span>' + VMG.esc(st.tip || '可执行升级') + '</span></div>' +
                    '<div class="vmg-pkg__log">' + VMG.esc(logLine(item.changelog)) + '</div>' +
                    '<div class="vmg-pkg__foot">' +
                        '<span class="wm-pill ' + (st.can ? 'wm-pill--ok' : 'wm-pill--gray') + '"><i></i>' +
                        (st.can ? (st.label === '重新执行' ? '可重新执行' : '可升级') : '低于当前版本') + '</span>' +
                        '<div class="vmg-pkg__btns">' +
                            '<button type="button" class="wm-btn wm-btn--outline" data-detail="' + index + '">详情</button>' +
                            '<button type="button" class="wm-btn ' + (st.can ? 'wm-btn--soft' : 'wm-btn--ghost') +
                            '" data-upgrade="' + index + '"' + (st.can ? '' : ' disabled') + '>' + st.label + '</button>' +
                        '</div>' +
                    '</div>' +
                '</article>';
            }).join('');
            moreBtn.hidden = state.page >= state.lastPage;
            moreBtn.textContent = state.page >= state.lastPage ? '没有更多了' : '加载更多';
        }

        function load(reset) {
            if (state.loading) { return; }
            state.loading = true;
            if (reset) { state.page = 1; state.items = []; }
            var query = '/packages?per_page=20&page=' + state.page;
            if (state.filter !== 'all') { query += '&source=' + encodeURIComponent(state.filter); }
            VMG.api(query).then(function (res) {
                var data = res.data || {};
                var page = data.pagination || {};
                state.items = state.items.concat(data.items || []);
                state.lastPage = page.last_page || 1;
                totalNode.textContent = page.total || state.items.length;
                render(reset);
            }).catch(function (error) {
                listNode.innerHTML = '<div class="wm-empty"><div class="wm-empty__icon">' + VMG.icon('alert') +
                    '</div><b>加载失败</b><p>' + VMG.esc(error.message) + '</p></div>';
            }).then(function () {
                state.loading = false;
            });
        }

        function sheetHead(item) {
            return '<div class="wm-sheet__head">' +
                '<span class="wm-avatar" style="--c1:#3b82f6;--c2:#1d4ed8">' + VMG.icon('package') + '</span>' +
                '<div class="wm-sheet__head-text"><b>v' + VMG.esc(item.to_version || '-') + '</b>' +
                '<span>v' + VMG.esc(item.from_version || '-') + ' → v' + VMG.esc(item.to_version || '-') +
                ' · Build ' + VMG.esc(item.build || '-') + '</span></div>' +
                '<button type="button" class="wm-sheet__close" data-sheet-close>' + VMG.icon('x') + '</button></div>';
        }

        function openDetail(item) {
            var st = upgradeState(item);
            var rows = [
                ['来源', item.source === 'local' ? '本地上传' : '远程下载'],
                ['文件大小', VMG.fmtSize(item.package_size)],
                ['状态', Number(item.status) === 1 ? '可用' : '禁用'],
                ['创建时间', VMG.fmtTime(item.create_time)]
            ];
            var body = '<div style="padding:4px 0 0">' +
                '<div class="wm-sheet__group">' + rows.map(function (row) {
                    return '<div class="wm-sheet__row" style="cursor:default"><span class="wm-sheet__row-text" style="color:#64748b">' +
                        row[0] + '</span><span class="wm-sheet__row-hint">' + VMG.esc(row[1]) + '</span></div>';
                }).join('') + '</div>' +
                '<div style="padding:14px 18px 6px;font-size:11px;letter-spacing:.08em;color:#94a3b8">更新内容</div>' +
                '<div style="padding:0 18px 16px"><div class="vmg-md is-open" style="max-height:42vh;overflow:auto">' +
                VMG.markdown(item.changelog) + '</div></div></div>';

            var foot = '<div class="wm-sheet__foot"><div class="wm-row" style="gap:8px">' +
                '<button type="button" class="wm-btn wm-btn--danger" data-act="delete" style="flex:0 0 auto">删除</button>' +
                '<button type="button" class="wm-btn ' + (st.can ? 'wm-btn--primary' : 'wm-btn--ghost') +
                '" data-act="upgrade" style="flex:1"' + (st.can ? '' : ' disabled') + '>' +
                (st.can ? st.label : '不可升级') + '</button></div></div>';

            var panel = WM.sheet({ head: sheetHead(item), body: body, foot: foot });
            panel.addEventListener('click', function (event) {
                var upgradeBtn = event.target.closest('[data-act="upgrade"]');
                var deleteBtn = event.target.closest('[data-act="delete"]');
                if (upgradeBtn && !upgradeBtn.disabled) {
                    VMG.closeSheet();
                    window.setTimeout(function () { confirmUpgrade(item); }, 220);
                }
                if (deleteBtn) {
                    VMG.closeSheet();
                    window.setTimeout(function () { confirmDelete(item); }, 220);
                }
            });
        }

        function confirmUpgrade(item) {
            var st = upgradeState(item);
            if (!st.can) { VMG.toast(st.tip); return; }
            var re = st.label === '重新执行';
            VMG.confirm({
                title: re ? '重新执行 v' + item.to_version : '升级到 v' + item.to_version,
                subtitle: '使用升级包 v' + item.from_version + ' → v' + item.to_version,
                text: re
                    ? '当前系统已是该版本，重新执行会覆盖系统文件并重新创建备份，执行期间系统暂时不可用。'
                    : '将使用此升级包执行升级，执行期间系统暂时不可用。请使用稳定网络并保持页面打开。',
                confirmText: re ? '重新执行' : '开始升级'
            }).then(function (ok) {
                if (!ok) { return; }
                VMG.runUpgrade({
                    title: re ? '正在重新执行 v' + item.to_version : '正在升级到 v' + item.to_version,
                    subtitle: '请保持页面打开，不要锁屏',
                    request: function () {
                        return VMG.api('/packages/' + item.id + '/upgrade', { method: 'POST' });
                    }
                });
            });
        }

        function confirmDelete(item) {
            VMG.confirm({
                title: '删除升级包',
                subtitle: 'v' + item.from_version + ' → v' + item.to_version,
                text: '删除后需要重新下载或上传该升级包，确定删除吗？',
                confirmText: '删除',
                danger: true
            }).then(function (ok) {
                if (!ok) { return; }
                VMG.api('/packages/' + item.id, { method: 'DELETE' }).then(function () {
                    VMG.toast('已删除');
                    load(true);
                }).catch(function (error) { VMG.toast(error.message); });
            });
        }

        function openUpload() {
            var panel = WM.sheet({
                head: '<div class="wm-sheet__head"><div class="wm-sheet__head-text"><b>上传升级包</b>' +
                    '<span>支持 .zip，最大 100 MB</span></div><button type="button" class="wm-sheet__close" data-sheet-close>' +
                    VMG.icon('x') + '</button></div>',
                body: '<div style="padding:14px 16px 18px">' +
                    '<label class="vmg-drop" id="dropZone">' + VMG.icon('upload') +
                    '<b>选择升级包文件</b><span>点击从手机或平板文件中选择</span>' +
                    '<input type="file" id="pkgFile" accept=".zip,application/zip,application/x-zip-compressed" hidden></label>' +
                    '<div class="vmg-file" id="fileInfo"></div>' +
                    '<p style="margin:12px 2px 0;font-size:10.5px;line-height:1.6;color:#94a3b8">' +
                    '上传的包会进入升级包列表，不会自动执行升级。上传完成后可单独选择执行。</p></div>',
                foot: '<div class="wm-sheet__foot"><button type="button" class="wm-btn wm-btn--primary wm-btn--block" id="doUpload" disabled>上传升级包</button></div>'
            });

            var input = panel.querySelector('#pkgFile');
            var drop = panel.querySelector('#dropZone');
            var info = panel.querySelector('#fileInfo');
            var button = panel.querySelector('#doUpload');
            var file = null;

            input.addEventListener('change', function () {
                file = input.files && input.files[0] ? input.files[0] : null;
                if (!file) {
                    drop.classList.remove('has-file');
                    info.classList.remove('show');
                    button.disabled = true;
                    return;
                }
                if (!/\.zip$/i.test(file.name)) {
                    VMG.toast('请选择 zip 格式的升级包');
                    file = null;
                    button.disabled = true;
                    return;
                }
                drop.classList.add('has-file');
                info.classList.add('show');
                info.textContent = file.name + ' · ' + VMG.fmtSize(file.size);
                button.disabled = false;
            });

            button.addEventListener('click', function () {
                if (!file) { return; }
                var form = new FormData();
                form.append('package', file);
                button.disabled = true;
                button.textContent = '上传中…';
                VMG.api('/packages/upload', { method: 'POST', body: form }).then(function () {
                    WM.closeSheet();
                    VMG.toast('上传成功');
                    load(true);
                }).catch(function (error) {
                    button.disabled = false;
                    button.textContent = '上传升级包';
                    VMG.toast(error.message);
                });
            });
        }

        document.getElementById('btnUpload').addEventListener('click', openUpload);

        document.getElementById('filterChips').addEventListener('click', function (event) {
            var chip = event.target.closest('[data-filter]');
            if (!chip) { return; }
            state.filter = chip.getAttribute('data-filter');
            Array.prototype.forEach.call(this.querySelectorAll('.wm-chip'), function (item) {
                item.classList.toggle('is-active', item === chip);
            });
            listNode.innerHTML = '<div class="vmg-skeleton"></div><div class="vmg-skeleton"></div>';
            load(true);
        });

        listNode.addEventListener('click', function (event) {
            var detail = event.target.closest('[data-detail]');
            var upgrade = event.target.closest('[data-upgrade]');
            var card = event.target.closest('.vmg-pkg');
            if (detail) {
                openDetail(state.items[Number(detail.getAttribute('data-detail'))]);
                return;
            }
            if (upgrade) {
                var item = state.items[Number(upgrade.getAttribute('data-upgrade'))];
                if (item) { confirmUpgrade(item); }
                return;
            }
            if (card) {
                var data = state.items[Number(card.getAttribute('data-index'))];
                if (data) { openDetail(data); }
            }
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
