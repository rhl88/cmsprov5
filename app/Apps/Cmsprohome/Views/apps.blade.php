@extends('cmsprohome::layouts.home')

@section('title', '应用展示 - CMSPRO[思普科创]')

@section('content')
<div class="page-banner">
    <h1>应用展示</h1>
    <p>丰富的应用生态，满足您的多样化需求</p>
</div>

<div class="breadcrumb">
    <a href="{{ url('/') }}">首页</a><span>/</span>应用展示
</div>

<div class="section" style="padding-top: 0;">
    <div class="section-inner">
        <div class="app-filter-bar">
            @if($categories->count() > 0)
            <div class="app-filter-tags">
                <a href="{{ url('/apps' . ($keyword ? '?keyword=' . urlencode($keyword) : '')) }}" class="btn btn-sm @if(!$categoryId) btn-primary @else btn-outline @endif">全部</a>
                @foreach($categories as $cat)
                <a href="{{ url('/apps?category_id=' . $cat->id . ($keyword ? '&keyword=' . urlencode($keyword) : '')) }}" class="btn btn-sm @if($categoryId == $cat->id) btn-primary @else btn-outline @endif">{{ $cat->name }}</a>
                @endforeach
            </div>
            @endif
            <form class="app-search-form" method="GET" action="{{ url('/apps') }}">
                @if($categoryId)<input type="hidden" name="category_id" value="{{ $categoryId }}">@endif
                <input type="text" name="keyword" class="app-search-input" placeholder="搜索应用名称或标识（如 cmspro.xx）..." value="{{ $keyword }}">
                <button type="submit" class="btn btn-primary btn-sm">搜索</button>
            </form>
        </div>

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

        @if($apps->hasMorePages() || $apps->currentPage() > 1)
        <div class="pagination">
            @if($apps->previousPageUrl())
            <a href="{{ $apps->previousPageUrl() }}">上一页</a>
            @else
            <span class="disabled">上一页</span>
            @endif

            @for($i = 1; $i <= $apps->lastPage(); $i++)
                @if($i == $apps->currentPage())
                <span class="active">{{ $i }}</span>
                @else
                <a href="{{ $apps->url($i) }}">{{ $i }}</a>
                @endif
            @endfor

            @if($apps->nextPageUrl())
            <a href="{{ $apps->nextPageUrl() }}">下一页</a>
            @else
            <span class="disabled">下一页</span>
            @endif
        </div>
        @endif
        @else
        <div class="empty-state">
            <div class="empty-icon">📦</div>
            <p>暂无应用</p>
        </div>
        @endif
    </div>
</div>
@endsection
