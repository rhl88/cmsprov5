@extends('cmsprohome::layouts.home')

@section('title', ($developer->company ?: $developer->username) . ' - 开发者主页 - CMSPRO[思普科创]')

@section('content')
<div class="page-banner" style="padding: 60px 24px 40px;">
    <div style="display:flex;align-items:center;gap:20px;max-width:var(--max-width);margin:0 auto;">
        @if($developer->avatar)
        <img src="{{ $developer->avatar }}" alt="{{ $developer->real_name ?? $developer->username }}" style="width:80px;height:80px;border-radius:50%;object-fit:cover;border:3px solid rgba(255,255,255,0.3);box-shadow:0 2px 12px rgba(0,0,0,0.1);">
        @else
        <div style="width:80px;height:80px;border-radius:50%;background:rgba(255,255,255,0.2);color:#fff;display:flex;align-items:center;justify-content:center;font-size:32px;font-weight:600;">{{ mb_substr($developer->company ?: $developer->username, 0, 1) }}</div>
        @endif
        <div>
            <h1 style="font-size:28px;margin-bottom:4px;">{{ $developer->company ?: $developer->username }}</h1>
            @if($developer->url)
            <p style="font-size:14px;opacity:0.8;"><a href="{{ $developer->url }}" target="_blank" rel="noopener noreferrer" style="color:inherit;text-decoration:none;" onmouseover="this.style.opacity='1'" onmouseout="this.style.opacity='0.8'">{{ $developer->url }}</a></p>
            @endif
        </div>
    </div>
</div>

<div class="breadcrumb">
    <a href="{{ url('/') }}">首页</a><span>/</span><a href="{{ url('/apps') }}">应用展示</a><span>/</span>{{ $developer->company ?: $developer->username }}
</div>

<div class="section" style="padding-top: 0;">
    <div class="section-inner">
        <!-- 统计数据 -->
        <div class="developer-stats" style="display:flex;gap:24px;padding:20px 24px;background:var(--bg-gray);border-radius:var(--radius);margin-bottom:32px;flex-wrap:wrap;">
            <div style="text-align:center;min-width:80px;">
                <div style="font-size:24px;font-weight:700;color:var(--primary);">{{ $stats['app_count'] }}</div>
                <div style="font-size:13px;color:var(--text-light);margin-top:2px;">应用数量</div>
            </div>
            <div style="text-align:center;min-width:80px;">
                <div style="font-size:24px;font-weight:700;color:var(--primary);">{{ number_format($stats['total_downloads']) }}</div>
                <div style="font-size:13px;color:var(--text-light);margin-top:2px;">累计安装</div>
            </div>
            <div style="text-align:center;min-width:80px;">
                <div style="font-size:24px;font-weight:700;color:var(--primary);">{{ $stats['avg_rating'] }}</div>
                <div style="font-size:13px;color:var(--text-light);margin-top:2px;">平均评分</div>
            </div>
        </div>

        <!-- 应用列表 -->
        <h2 style="font-size:18px;margin-bottom:16px;">发布的应用</h2>

        @if($apps->count() > 0)
        <div class="app-grid">
            @foreach($apps as $app)
            <a href="{{ url('/apps/' . $app->app_id) }}" class="app-card">
                <div class="app-card-header">
                    <div class="app-card-icon">
                        @if($app->icon)
                        <img src="{{ $app->icon }}" alt="{{ $app->name }}">
                        @else
                        📦
                        @endif
                    </div>
                    <div class="app-card-info">
                        <h3>{{ $app->name }}</h3>
                        <span class="version">v{{ $app->latest_version ?? '1.0.0' }}</span>
                    </div>
                </div>
                <p class="app-card-desc">{{ $app->description }}</p>
                <div class="app-card-footer">
                    <span class="app-price">{{ $app->price == '0' || $app->price == '0.00' ? '免费' : '¥' . $app->price }}</span>
                    <span>{{ $app->downloads ?? 0 }}次安装</span>
                    <span style="color:#f59e0b;" title="评分">★ {{ $app->rating ? number_format($app->rating, 1) : '5.0' }}</span>
                </div>
            </a>
            @endforeach
        </div>

        @if($apps->hasMorePages())
        <div class="pagination">
            @if($apps->currentPage() > 1)
            <a href="{{ url('/developer/' . $developer->username . '?page=' . ($apps->currentPage() - 1)) }}">上一页</a>
            @else
            <span class="disabled">上一页</span>
            @endif

            @for($i = 1; $i <= $apps->lastPage(); $i++)
                @if($i == $apps->currentPage())
                <span class="active">{{ $i }}</span>
                @else
                <a href="{{ url('/developer/' . $developer->username . '?page=' . $i) }}">{{ $i }}</a>
                @endif
            @endfor

            @if($apps->currentPage() < $apps->lastPage())
            <a href="{{ url('/developer/' . $developer->username . '?page=' . ($apps->currentPage() + 1)) }}">下一页</a>
            @else
            <span class="disabled">下一页</span>
            @endif
        </div>
        @endif
        @else
        <div class="empty-state">
            <div class="empty-icon">📦</div>
            <p>该开发者暂未发布应用</p>
        </div>
        @endif
    </div>
</div>
@endsection
