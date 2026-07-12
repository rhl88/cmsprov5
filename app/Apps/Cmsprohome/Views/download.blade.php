@extends('cmsprohome::layouts.home')

@section('title', '下载 - CMSPRO[思普科创]')

@section('content')
<div class="download-hero">
    <h1>极速 · 安全 · 专业</h1>
    <p>下载 CMSPRO，开启您的高效建站之旅</p>
    <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap;">
        <a href="{{ $latestVersion ? url('/api/versionsvr/program/' . $latestVersion->to_version) : 'javascript:;' }}" class="btn btn-primary" style="background:#fff;color:var(--primary);border-color:#fff;">下载最新版</a>
        <a href="{{ url('/about') }}" class="btn btn-outline" style="color:#fff;border-color:rgba(255,255,255,0.4);">了解更多</a>
    </div>
</div>

<div class="download-info">
    @if($latestVersion)
    <div class="download-latest">
        <div class="download-latest-icon">📦</div>
        <div class="download-latest-info">
            <h2>CMSPRO V{{ $latestVersion->to_version }}</h2>
            <div class="download-latest-meta">
                <span>更新日期：{{ $latestVersion->create_time }}</span>
                @if($latestVersion->require_php)
                <span>PHP 要求：{{ $latestVersion->require_php }}+</span>
                @endif
            </div>
        </div>
        <a href="{{ url('/api/versionsvr/download/' . $latestVersion->from_version . '/to/' . $latestVersion->to_version) }}" class="btn btn-primary">下载最新补丁</a>
    </div>
    @else
    <div class="download-latest">
        <div class="download-latest-icon">📦</div>
        <div class="download-latest-info">
            <h2>CMSPRO</h2>
            <div class="download-latest-meta">
                <span>暂无已发布版本</span>
            </div>
        </div>
    </div>
    @endif

    @if($versions->count() > 0)
    <div class="version-history">
        <h2>更新信息</h2>
        @foreach($versions as $version)
        <div class="version-item">
            <div class="version-header">
                <h3>V{{ $version->to_version }}</h3>
                <span class="version-date">{{ $version->create_time }}</span>
            </div>
            @if($version->changelog)
            <div class="version-changelog">{!! (new \Parsedown())->setBreaksEnabled(true)->text($version->changelog) !!}</div>
            @endif
        </div>
        @endforeach
    </div>
    @endif

    @if($patches->count() > 0)
    <div class="patch-section">
        <h2>升级补丁</h2>
        @foreach($patches as $patch)
        <div class="patch-item">
            <div>
                <span class="patch-from-to">V{{ $patch->from_version }} 升级至 V{{ $patch->to_version }}</span>
            </div>
            <div style="display:flex;align-items:center;gap:16px;">
                <span class="patch-date">{{ $patch->create_time }}</span>
                <a href="{{ url('/api/versionsvr/download/' . $patch->from_version . '/to/' . $patch->to_version) }}" class="btn btn-sm btn-outline">下载补丁</a>
            </div>
        </div>
        @endforeach
    </div>
    @endif
</div>
@endsection
