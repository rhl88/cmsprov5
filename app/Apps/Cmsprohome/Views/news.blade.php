@extends('cmsprohome::layouts.home')

@section('title', '新闻中心 - CMSPRO[思普科创]')

@section('content')
<div class="page-banner">
    <h1>新闻中心</h1>
    <p>了解 CMSPRO 最新动态与行业资讯</p>
</div>

<div class="breadcrumb">
    <a href="{{ url('/') }}">首页</a><span>/</span>新闻中心
</div>

@if($subCategories->count() > 0)
<div class="sub-categories" style="max-width: 1200px; margin: 0 auto; padding: 20px 24px; border-bottom: 1px solid var(--border-color, #eee);">
    <div style="display: flex; gap: 16px; flex-wrap: wrap; align-items: center;">
        <span style="font-weight: 600; color: var(--text-color, #333);">分类：</span>
        @foreach($subCategories as $category)
        <a href="{{ url('/news?category_id=' . $category->id) }}"
           style="padding: 6px 16px; border-radius: 4px; background: {{ $categoryId == $category->id ? '#1890ff' : 'var(--bg-light, #f5f5f5)' }}; color: {{ $categoryId == $category->id ? '#fff' : 'var(--text-color, #333)' }}; text-decoration: none; transition: all 0.2s;"
           onmouseover="this.style.background='{{ $categoryId == $category->id ? '#1890ff' : '#1890ff' }}';this.style.color='#fff'"
           onmouseout="this.style.background='{{ $categoryId == $category->id ? '#1890ff' : 'var(--bg-light, #f5f5f5)' }}';this.style.color='{{ $categoryId == $category->id ? '#fff' : 'var(--text-color, #333)' }}">
            {{ $category->name }}
        </a>
        @endforeach
        @if($categoryId)
        <a href="{{ url('/news') }}"
           style="padding: 6px 16px; border-radius: 4px; background: var(--bg-light, #f5f5f5); color: var(--text-color, #333); text-decoration: none; transition: all 0.2s;"
           onmouseover="this.style.background='#1890ff';this.style.color='#fff'"
           onmouseout="this.style.background='var(--bg-light, #f5f5f5)';this.style.color='var(--text-color, #333)'">
            重置筛选
        </a>
        @endif
    </div>
</div>
@endif

<div class="section" style="padding-top: 0;">
    <div class="section-inner">
        @if($contents->count() > 0)
        <div class="content-grid">
            @foreach($contents as $item)
            <div class="content-card">
                @if($item->image)
                <a href="{{ ($item->extension->gourl ?? '') ?: url('/news/' . $item->id) }}" @if($item->extension->gourl ?? null)target="_blank"@endif><img class="content-card-image" src="{{ $item->image }}" alt="{{ $item->title }}"></a>
                @else
                <a href="{{ ($item->extension->gourl ?? '') ?: url('/news/' . $item->id) }}" @if($item->extension->gourl ?? null)target="_blank"@endif><div class="content-card-image" style="display:flex;align-items:center;justify-content:center;color:var(--text-light);font-size:32px;">📰</div></a>
                @endif
                <div class="content-card-body">
                    <h3><a href="{{ ($item->extension->gourl ?? '') ?: url('/news/' . $item->id) }}" @if($item->extension->gourl ?? null)target="_blank"@endif>{{ $item->title }}</a></h3>
                    <p class="summary">{{ $item->summary ?? '' }}</p>
                    <div class="content-card-meta">
                        <span>{{ $item->create_time }}</span>
                        @if($item->category)
                        <span>{{ $item->category->name }}</span>
                        @endif
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        @if($contents->hasMorePages())
        <div class="pagination">
            @php
                $pageParam = $categoryId ? '?category_id=' . $categoryId . '&page=' : '?page=';
            @endphp
            @if($contents->currentPage() > 1)
            <a href="{{ url('/news' . $pageParam . ($contents->currentPage() - 1)) }}">上一页</a>
            @else
            <span class="disabled">上一页</span>
            @endif

            @for($i = 1; $i <= $contents->lastPage(); $i++)
                @if($i == $contents->currentPage())
                <span class="active">{{ $i }}</span>
                @else
                <a href="{{ url('/news' . $pageParam . $i) }}">{{ $i }}</a>
                @endif
            @endfor

            @if($contents->currentPage() < $contents->lastPage())
            <a href="{{ url('/news' . $pageParam . ($contents->currentPage() + 1)) }}">下一页</a>
            @else
            <span class="disabled">下一页</span>
            @endif
        </div>
        @endif
        @else
        <div class="empty-state">
            <div class="empty-icon">📰</div>
            <p>暂无新闻内容</p>
        </div>
        @endif
    </div>
</div>
@endsection
