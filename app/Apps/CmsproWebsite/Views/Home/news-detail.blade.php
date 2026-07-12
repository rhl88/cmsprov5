@extends('cmsprowebsite::layouts.home')

@section('title', $article->title ?? '新闻详情')

@section('styles')
<style>
.section {
    padding: 60px 0;
}
.container {
    max-width: var(--max-width, 1200px);
    margin: 0 auto;
    padding: 0 20px;
}

/* 面包屑 */
.breadcrumb-nav {
    padding: 20px 0;
    font-size: 14px;
    color: #94a3b8;
}
.breadcrumb-nav a {
    color: #64748b;
    text-decoration: none;
    transition: color 0.3s;
}
.breadcrumb-nav a:hover {
    color: var(--primary, #1e40af);
}
.breadcrumb-nav span {
    margin: 0 8px;
    color: #cbd5e1;
}
.breadcrumb-nav .current {
    color: var(--text, #1e293b);
}

/* 文章头部 */
.article-header {
    margin-bottom: 40px;
}
.article-header h1 {
    font-size: 32px;
    font-weight: 700;
    color: var(--text, #1e293b);
    margin-bottom: 16px;
    line-height: 1.4;
}
.article-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
    font-size: 14px;
    color: #94a3b8;
}
.article-meta-item {
    display: flex;
    align-items: center;
    gap: 6px;
}
.article-meta-item svg {
    width: 16px;
    height: 16px;
}
.article-category-tag {
    display: inline-block;
    padding: 2px 10px;
    background: #dbeafe;
    color: var(--primary, #1e40af);
    border-radius: 12px;
    font-size: 12px;
    font-weight: 500;
}

/* 内容布局 */
.detail-layout {
    display: flex;
    gap: 40px;
}
.detail-main {
    flex: 1;
    min-width: 0;
}
.detail-sidebar {
    flex: 0 0 280px;
}

/* 富文本内容 */
.rich-content {
    font-size: 16px;
    line-height: 1.8;
    color: #374151;
}
.rich-content h1, .rich-content h2, .rich-content h3,
.rich-content h4, .rich-content h5, .rich-content h6 {
    color: var(--text, #1e293b);
    margin-top: 24px;
    margin-bottom: 12px;
    font-weight: 600;
}
.rich-content h2 { font-size: 24px; }
.rich-content h3 { font-size: 20px; }
.rich-content p {
    margin-bottom: 16px;
}
.rich-content ul, .rich-content ol {
    padding-left: 24px;
    margin-bottom: 16px;
}
.rich-content li {
    margin-bottom: 8px;
}
.rich-content img {
    max-width: 100%;
    height: auto;
    border-radius: var(--radius, 8px);
    margin: 16px 0;
}
.rich-content a {
    color: var(--primary, #1e40af);
    text-decoration: underline;
}
.rich-content blockquote {
    border-left: 4px solid var(--primary, #1e40af);
    padding: 12px 20px;
    margin: 16px 0;
    background: #f8fafc;
    border-radius: 0 var(--radius, 8px) var(--radius, 8px) 0;
    color: #64748b;
}
.rich-content table {
    width: 100%;
    border-collapse: collapse;
    margin: 16px 0;
}
.rich-content th, .rich-content td {
    border: 1px solid var(--border, #e2e8f0);
    padding: 10px 14px;
    text-align: left;
}
.rich-content th {
    background: #f8fafc;
    font-weight: 600;
}

/* 侧边栏 */
.sidebar-card {
    background: #fff;
    border-radius: var(--radius, 8px);
    padding: 24px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    margin-bottom: 24px;
}
.sidebar-card h3 {
    font-size: 16px;
    font-weight: 600;
    color: var(--text, #1e293b);
    margin-bottom: 16px;
    padding-bottom: 12px;
    border-bottom: 2px solid #dbeafe;
}
.category-list {
    list-style: none;
    padding: 0;
    margin: 0;
}
.category-list li {
    margin-bottom: 8px;
}
.category-list li:last-child {
    margin-bottom: 0;
}
.category-list a {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 8px 12px;
    border-radius: 6px;
    font-size: 14px;
    color: #64748b;
    text-decoration: none;
    transition: all 0.3s;
}
.category-list a:hover,
.category-list a.active {
    background: #eff6ff;
    color: var(--primary, #1e40af);
}
.category-list a.active {
    font-weight: 500;
}

.contact-item {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    margin-bottom: 16px;
}
.contact-item:last-child {
    margin-bottom: 0;
}
.contact-item-icon {
    flex-shrink: 0;
    width: 36px;
    height: 36px;
    background: #dbeafe;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--primary, #1e40af);
}
.contact-item-text {
    font-size: 14px;
    color: #64748b;
    line-height: 1.5;
}
.contact-item-text strong {
    display: block;
    color: var(--text, #1e293b);
    margin-bottom: 2px;
    font-size: 14px;
}
.sidebar-cta {
    display: block;
    width: 100%;
    padding: 12px;
    background: var(--primary, #1e40af);
    color: #fff;
    text-align: center;
    border-radius: var(--radius, 8px);
    text-decoration: none;
    font-size: 15px;
    font-weight: 500;
    margin-top: 16px;
    transition: background 0.3s;
}
.sidebar-cta:hover {
    background: var(--primary-light, #3b82f6);
}

@media (max-width: 768px) {
    .detail-layout {
        flex-direction: column;
    }
    .detail-sidebar {
        flex: none;
        width: 100%;
    }
    .article-header h1 {
        font-size: 24px;
    }
    .article-meta {
        gap: 12px;
    }
}
</style>
@endsection

@section('content')
<div class="section">
    <div class="container">
        <!-- 面包屑 -->
        <div class="breadcrumb-nav">
            <a href="{{ url('/') }}">首页</a>
            <span>›</span>
            <a href="{{ url('/news') }}">新闻动态</a>
            <span>›</span>
            <span class="current">{{ $article->title }}</span>
        </div>

        <!-- 内容布局 -->
        <div class="detail-layout">
            <div class="detail-main">
                <!-- 文章头部 -->
                <div class="article-header">
                    <h1>{{ $article->title }}</h1>
                    <div class="article-meta">
                        @if($article->category)
                            <span class="article-meta-item">
                                <span class="article-category-tag">{{ $article->category->name }}</span>
                            </span>
                        @endif
                        @if($article->author)
                            <span class="article-meta-item">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>
                                </svg>
                                {{ $article->author }}
                            </span>
                        @endif
                        <span class="article-meta-item">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/>
                            </svg>
                            {{ $article->create_time }}
                        </span>
                        <span class="article-meta-item">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            {{ $article->pv }} 次浏览
                        </span>
                    </div>
                </div>

                <!-- 文章正文 -->
                <div class="rich-content">
                    {!! $article->content !!}
                </div>
            </div>

            <!-- 侧边栏 -->
            <div class="detail-sidebar">
                <!-- 分类列表 -->
                @if($categories->count() > 0)
                    <div class="sidebar-card">
                        <h3>新闻分类</h3>
                        <ul class="category-list">
                            @foreach($categories as $category)
                                <li>
                                    <a href="{{ url('/news') }}?category_id={{ $category->id }}" class="{{ request('category_id') == $category->id ? 'active' : '' }}">
                                        {{ $category->name }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- 联系信息 -->
                <div class="sidebar-card">
                    <h3>联系我们</h3>
                    @if(isset($contactInfo['phone']) && $contactInfo['phone'])
                        <div class="contact-item">
                            <div class="contact-item-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z"/>
                                </svg>
                            </div>
                            <div class="contact-item-text">
                                <strong>联系电话</strong>
                                {{ $contactInfo['phone'] }}
                            </div>
                        </div>
                    @endif
                    @if(isset($contactInfo['email']) && $contactInfo['email'])
                        <div class="contact-item">
                            <div class="contact-item-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75"/>
                                </svg>
                            </div>
                            <div class="contact-item-text">
                                <strong>电子邮箱</strong>
                                {{ $contactInfo['email'] }}
                            </div>
                        </div>
                    @endif
                    <a href="{{ url('/contact') }}" class="sidebar-cta">在线咨询</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection