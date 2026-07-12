@extends('cmsprohome::layouts.home')

@section('title', $content->title . ' - 新闻中心 - CMSPRO[思普科创]')

@section('content')
<div class="page-banner" style="padding: 80px 24px 40px;">
    <h1 style="font-size: 28px;">{{ $content->title }}</h1>
</div>

<div class="breadcrumb">
    <a href="{{ url('/') }}">首页</a><span>/</span><a href="{{ url('/news') }}">新闻中心</a><span>/</span>正文
</div>

<div class="news-detail-wrapper" style="display: flex; gap: 30px; max-width: 1200px; margin: 0 auto; padding: 30px 24px;">
    @if($subCategories->count() > 0)
    <aside class="news-sidebar" style="flex-shrink: 0; width: 220px;">
        <div style="background: #fff; border: 1px solid #e8e8e8; border-radius: 8px; padding: 20px;">
            <h3 style="font-size: 16px; font-weight: 600; color: #333; margin: 0 0 16px 0; padding-bottom: 12px; border-bottom: 2px solid #1890ff;">新闻分类</h3>
            <nav>
                <ul style="list-style: none; padding: 0; margin: 0;">
                    <li style="margin-bottom: 8px;">
                        <a href="{{ url('/news') }}"
                           class="category-link {{ !$content->category || $content->category->parent_id == 1 ? 'active' : '' }}"
                           style="display: block; padding: 10px 14px; border-radius: 4px; color: #333; text-decoration: none; transition: all 0.2s; {{ !$content->category || $content->category->parent_id == 1 ? ' ' : 'background: transparent;' }}">
                            全部
                        </a>
                    </li>
                    @foreach($subCategories as $category)
                    <li style="margin-bottom: 8px;">
                        <a href="{{ url('/news?category_id=' . $category->id) }}"
                           class="category-link {{ $content->category && $content->category->id == $category->id ? 'active' : '' }}"
                           style="display: block; padding: 10px 14px; border-radius: 4px; color: #333; text-decoration: none; transition: all 0.2s; {{ $content->category && $content->category->id == $category->id ? 'background: #1890ff; color: #fff;' : 'background: transparent;' }}">
                            {{ $category->name }}
                        </a>
                    </li>
                    @endforeach
                </ul>
            </nav>
        </div>
    </aside>
    @endif

    <main class="news-main" style="flex: 1; min-width: 0;">
        <div class="article-detail">
            <h1>{{ $content->title }}</h1>
            <div class="article-meta">
                <span>{{ $content->create_time }}</span>
                @if($content->category)
                <span>{{ $content->category->name }}</span>
                @endif
                @if($content->author)
                <span>{{ $content->author }}</span>
                @endif
                <span>阅读 {{ $content->pv ?? 0 }}</span>
            </div>
            <div class="article-content">
                {!! $content->content !!}
            </div>
        </div>
    </main>
</div>

<style>
.news-sidebar .category-link:hover {
    background: #1890ff !important;
    color: #fff !important;
}
</style>
@endsection
