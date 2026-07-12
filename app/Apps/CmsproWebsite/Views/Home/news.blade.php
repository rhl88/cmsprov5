@extends('cmsprowebsite::layouts.home')

@section('title', '新闻动态')

@section('styles')
<style>
.page-banner {
    background: linear-gradient(135deg, #1e3a5f 0%, #1e40af 100%);
    padding: 80px 0 60px;
    text-align: center;
    color: #fff;
}
.page-banner h1 {
    font-size: 36px;
    font-weight: 700;
    margin-bottom: 16px;
}
.page-banner .breadcrumb {
    font-size: 14px;
    opacity: 0.8;
}
.page-banner .breadcrumb a {
    color: rgba(255,255,255,0.8);
    text-decoration: none;
}
.page-banner .breadcrumb a:hover {
    color: #fff;
}
.page-banner .breadcrumb span {
    margin: 0 8px;
    opacity: 0.6;
}

.section {
    padding: 60px 0;
}
.container {
    max-width: var(--max-width, 1200px);
    margin: 0 auto;
    padding: 0 20px;
}

/* 分类筛选 */
.filter-bar {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 40px;
    justify-content: center;
}
.filter-tag {
    display: inline-block;
    padding: 8px 24px;
    border: 1px solid var(--border, #e2e8f0);
    border-radius: 24px;
    font-size: 14px;
    color: #64748b;
    text-decoration: none;
    transition: all 0.3s;
    background: #fff;
}
.filter-tag:hover {
    border-color: var(--primary, #1e40af);
    color: var(--primary, #1e40af);
}
.filter-tag.active {
    background: var(--primary, #1e40af);
    border-color: var(--primary, #1e40af);
    color: #fff;
}

/* 新闻列表 */
.news-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 30px;
}
.news-card {
    background: #fff;
    border-radius: var(--radius, 8px);
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    transition: transform 0.3s, box-shadow 0.3s;
    display: flex;
    flex-direction: column;
}
.news-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 24px rgba(0,0,0,0.12);
}
.news-card-cover {
    height: 200px;
    background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
    overflow: hidden;
}
.news-card-cover img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.3s;
}
.news-card:hover .news-card-cover img {
    transform: scale(1.05);
}
.news-card-body {
    padding: 24px;
    flex: 1;
    display: flex;
    flex-direction: column;
}
.news-card-category {
    display: inline-block;
    padding: 2px 10px;
    background: #dbeafe;
    color: var(--primary, #1e40af);
    border-radius: 12px;
    font-size: 12px;
    font-weight: 500;
    margin-bottom: 10px;
    align-self: flex-start;
}
.news-card-body h3 {
    font-size: 18px;
    font-weight: 600;
    color: var(--text, #1e293b);
    margin-bottom: 10px;
    line-height: 1.5;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.news-card-body .summary {
    font-size: 14px;
    line-height: 1.6;
    color: #64748b;
    margin-bottom: 16px;
    flex: 1;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.news-card-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.news-card-meta {
    font-size: 13px;
    color: #94a3b8;
}
.news-card-link {
    display: inline-flex;
    align-items: center;
    font-size: 14px;
    color: var(--primary, #1e40af);
    text-decoration: none;
    font-weight: 500;
    transition: color 0.3s;
}
.news-card-link:hover {
    color: var(--primary-light, #3b82f6);
}
.news-card-link svg {
    margin-left: 4px;
    transition: transform 0.3s;
}
.news-card-link:hover svg {
    transform: translateX(4px);
}

/* 空状态 */
.empty-state {
    text-align: center;
    padding: 80px 20px;
    color: #94a3b8;
}
.empty-state svg {
    margin-bottom: 16px;
}
.empty-state p {
    font-size: 16px;
}

/* 分页 */
.pagination {
    display: flex;
    justify-content: center;
    gap: 8px;
    margin-top: 50px;
    flex-wrap: wrap;
}
.pagination a, .pagination span {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 36px;
    height: 36px;
    padding: 0 12px;
    border: 1px solid var(--border, #e2e8f0);
    border-radius: var(--radius, 8px);
    font-size: 14px;
    color: #64748b;
    text-decoration: none;
    transition: all 0.3s;
}
.pagination a:hover {
    border-color: var(--primary, #1e40af);
    color: var(--primary, #1e40af);
}
.pagination .active {
    background: var(--primary, #1e40af);
    border-color: var(--primary, #1e40af);
    color: #fff;
}
.pagination .disabled {
    opacity: 0.4;
    cursor: not-allowed;
}

@media (max-width: 768px) {
    .news-grid {
        grid-template-columns: 1fr;
    }
    .filter-bar {
        gap: 8px;
    }
    .filter-tag {
        padding: 6px 16px;
        font-size: 13px;
    }
}
</style>
@endsection

@section('content')
<!-- 页面横幅 -->
<div class="page-banner">
    <div class="container">
        <h1>新闻动态</h1>
        <div class="breadcrumb">
            <a href="{{ url('/') }}">首页</a>
            <span>›</span>
            新闻动态
        </div>
    </div>
</div>

<!-- 新闻列表 -->
<div class="section">
    <div class="container">
        <!-- 分类筛选 -->
        <div class="filter-bar">
            <a href="{{ url('/news') }}" class="filter-tag{{ !request('category_id') ? ' active' : '' }}">全部</a>
            @foreach($categories as $category)
                <a href="{{ url('/news') }}?category_id={{ $category->id }}" class="filter-tag{{ request('category_id') == $category->id ? ' active' : '' }}">{{ $category->name }}</a>
            @endforeach
        </div>

        @if($articles->count() > 0)
            <div class="news-grid">
                @foreach($articles as $article)
                    <div class="news-card">
                        <div class="news-card-cover">
                            @if($article->image)
                                <img src="{{ $article->image }}" alt="{{ $article->title }}">
                            @else
                                <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1" style="color:#93c5fd;">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 7.5h1.5m-1.5 3h1.5m-7.5 3h7.5m-7.5 3h7.5m3-9h3.375c.621 0 1.125.504 1.125 1.125V18a2.25 2.25 0 01-2.25 2.25M16.5 7.5V18a2.25 2.25 0 002.25 2.25M16.5 7.5V4.875c0-.621-.504-1.125-1.125-1.125H4.125C3.504 3.75 3 4.254 3 4.875V18a2.25 2.25 0 002.25 2.25h13.5M6 7.5h3v3H6v-3z"/>
                                    </svg>
                                </div>
                            @endif
                        </div>
                        <div class="news-card-body">
                            @if($article->category)
                                <span class="news-card-category">{{ $article->category->name }}</span>
                            @endif
                            <h3>{{ $article->title }}</h3>
                            @if($article->summary)
                                <div class="summary">{{ $article->summary }}</div>
                            @endif
                            <div class="news-card-footer">
                                <span class="news-card-meta">{{ $article->create_time }}</span>
                                <a href="{{ url('/news/' . $article->id) }}" class="news-card-link">
                                    阅读详情
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/>
                                    </svg>
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- 分页 --}}
            @if($articles->hasPages())
                <div class="pagination">
                    {{ $articles->links() }}
                </div>
            @endif
        @else
            <div class="empty-state">
                <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 7.5h1.5m-1.5 3h1.5m-7.5 3h7.5m-7.5 3h7.5m3-9h3.375c.621 0 1.125.504 1.125 1.125V18a2.25 2.25 0 01-2.25 2.25M16.5 7.5V18a2.25 2.25 0 002.25 2.25M16.5 7.5V4.875c0-.621-.504-1.125-1.125-1.125H4.125C3.504 3.75 3 4.254 3 4.875V18a2.25 2.25 0 002.25 2.25h13.5M6 7.5h3v3H6v-3z"/>
                </svg>
                <p>暂无新闻动态</p>
            </div>
        @endif
    </div>
</div>
@endsection