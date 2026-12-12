@php
    $icons = asset('apps/cmspro.webos/images/webos-mobile-icons.svg');
@endphp
@extends('versionmgr::mobile.layout')

@section('pageTitle', '版本修复 · 版本管理')
@section('appTitle', '版本修复')

@section('navbar')
    <a class="wm-navbar__btn" href="{{ url('/admin/versionmgr/mobile') }}" aria-label="返回版本总览">
        <svg class="wm-ico" aria-hidden="true"><use href="{{ $icons }}#wm-i-back"/></svg>
    </a>
    <div class="wm-navbar__title">版本修复</div>
    <a class="wm-navbar__btn" href="{{ url('/admin/versionmgr/repair') }}" target="_blank" aria-label="桌面版">
        <svg class="wm-ico" aria-hidden="true"><use href="{{ $icons }}#wm-i-monitor"/></svg>
    </a>
@endsection

@section('content')
    <div class="wm-card" style="padding:15px 16px">
        <div class="wm-row" style="gap:11px">
            <span class="wm-avatar" style="--c1:#f59e0b;--c2:#b45309">
                <svg class="wm-ico" aria-hidden="true"><use href="{{ $icons }}#wm-i-tool"/></svg>
            </span>
            <div class="wm-grow">
                <div class="wm-title">修复系统文件差异</div>
                <p class="wm-sub" style="margin-top:3px">对比官方完整包，补齐缺失或损坏的文件</p>
            </div>
            <span class="wm-pill wm-pill--gray">v{{ $currentVersion ?: '-' }}</span>
        </div>
        <div class="wm-divider"></div>
        <div class="wm-row wm-row--between">
            <span class="wm-sub">当前 Build</span>
            <span class="wm-sub wm-num">{{ $currentBuild ?: '-' }}</span>
        </div>
    </div>

    <div class="vmg-note" style="margin-top:12px">
        <svg class="wm-ico" aria-hidden="true"><use href="{{ $icons }}#wm-i-alert"/></svg>
        <span>版本修复需要逐项勾选差异文件，移动端暂不开放执行入口，避免误操作覆盖系统文件。可以先在手机上检查官方最新版本，再回到电脑完成修复。</span>
    </div>

    <div class="vmg-section">
        <b>远程版本检查</b>
        <button type="button" class="wm-btn wm-btn--link" id="btnCheckLatest" style="height:auto">检查</button>
    </div>

    <div class="wm-card" id="latestCard">
        <div class="wm-row" style="gap:10px">
            <span class="wm-cell__icon vmg-ico-teal">
                <svg class="wm-ico" aria-hidden="true"><use href="{{ $icons }}#wm-i-cloud"/></svg>
            </span>
            <div class="wm-grow">
                <div class="wm-title" id="latestTitle">尚未检查</div>
                <p class="wm-sub" id="latestMeta" style="margin-top:3px">点击右上角「检查」获取官方最新版本</p>
            </div>
            <span class="wm-pill wm-pill--gray" id="latestPill">未检查</span>
        </div>
        <div id="latestLogBox" hidden style="margin-top:11px;padding-top:10px;border-top:1px solid #f3f6f9">
            <div class="vmg-md" id="latestLog"></div>
        </div>
    </div>

    <div class="vmg-section">
        <b>桌面端修复流程</b>
        <span>4 STEPS</span>
    </div>

    <div class="wm-card" style="padding:14px 15px">
        <ol class="vmg-steps">
            <li><b>检查远程最新版本</b>确认当前版本与官方发布版本是否一致。</li>
            <li><b>下载完整程序包</b>系统会自动下载并解压官方完整包，建立对比基准。</li>
            <li><b>勾选差异文件</b>逐项查看缺失、被修改的文件，按需选择修复范围。</li>
            <li><b>执行修复并复核</b>修复完成后重新检查版本与关键功能。</li>
        </ol>
    </div>

    <div class="wm-col" style="gap:9px;margin-top:16px">
        <a class="wm-btn wm-btn--primary wm-btn--block" href="{{ url('/admin/versionmgr/repair') }}" target="_blank">
            <svg class="wm-ico" aria-hidden="true"><use href="{{ $icons }}#wm-i-monitor"/></svg>
            在桌面端打开版本修复
        </a>
        <a class="wm-btn wm-btn--ghost wm-btn--block" href="{{ url('/admin/versionmgr/mobile') }}">返回版本总览</a>
    </div>

    <p class="vmg-foot">版本修复会写入系统文件，执行前请确认已完成数据库与文件备份。</p>
@endsection

@section('scripts')
    <script src="{{ asset('CmsProUi/component/marked/marked.min.js') }}"></script>
    <script>
    (function () {
        var btn = document.getElementById('btnCheckLatest');
        var title = document.getElementById('latestTitle');
        var meta = document.getElementById('latestMeta');
        var pill = document.getElementById('latestPill');
        var logBox = document.getElementById('latestLogBox');

        btn.addEventListener('click', function () {
            btn.disabled = true;
            btn.textContent = '检查中…';
            pill.className = 'wm-pill wm-pill--gray';
            pill.innerHTML = '<i></i>检查中';
            VMG.api('/repair/check').then(function (res) {
                var data = res.data || {};
                title.textContent = '官方最新 v' + (data.latest_version || '-');
                meta.textContent = 'Build ' + (data.latest_build || '-') +
                    (data.release_date ? ' · 发布 ' + data.release_date : '');
                if (data.has_update) {
                    pill.className = 'wm-pill wm-pill--warn';
                    pill.innerHTML = '<i></i>有新版本';
                } else {
                    pill.className = 'wm-pill wm-pill--ok';
                    pill.innerHTML = '<i></i>已是最新';
                }
                if (data.changelog) {
                    logBox.hidden = false;
                    VMG.clampLog(document.getElementById('latestLog'), VMG.markdown(data.changelog));
                }
                VMG.toast(data.has_update ? '发现新版本 v' + data.latest_version : '当前已是最新版本');
            }).catch(function (error) {
                title.textContent = '检查失败';
                meta.textContent = error.message;
                pill.className = 'wm-pill wm-pill--danger';
                pill.innerHTML = '<i></i>失败';
                VMG.toast(error.message);
            }).then(function () {
                btn.disabled = false;
                btn.textContent = '检查';
            });
        });
    })();
    </script>
@endsection
