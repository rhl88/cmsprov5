@extends('cmsprowebsite::layouts.home')

@section('title', $product->title ?? '产品详情')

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

/* 产品头部 */
.product-header {
    margin-bottom: 40px;
}
.product-header h1 {
    font-size: 32px;
    font-weight: 700;
    color: var(--text, #1e293b);
    margin-bottom: 12px;
}
.product-header .subtitle {
    font-size: 18px;
    color: #64748b;
    margin-bottom: 16px;
}
.product-category-tag {
    display: inline-block;
    padding: 4px 14px;
    background: #dbeafe;
    color: var(--primary, #1e40af);
    border-radius: 20px;
    font-size: 13px;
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
    flex: 0 0 300px;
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

/* 侧边栏卡片 */
.sidebar-card {
    background: #fff;
    border-radius: var(--radius, 8px);
    padding: 28px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    margin-bottom: 24px;
}
.sidebar-card h3 {
    font-size: 18px;
    font-weight: 600;
    color: var(--text, #1e293b);
    margin-bottom: 20px;
    padding-bottom: 12px;
    border-bottom: 2px solid #dbeafe;
}
.contact-item {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    margin-bottom: 18px;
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
    margin-top: 20px;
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
    .product-header h1 {
        font-size: 24px;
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
            <a href="{{ url('/products') }}">产品服务</a>
            <span>›</span>
            <span class="current">{{ $product->title }}</span>
        </div>

        <!-- 产品头部 -->
        <div class="product-header">
            <h1>{{ $product->title }}</h1>
            @if($product->summary)
                <div class="subtitle">{{ $product->summary }}</div>
            @endif
            @if($product->category)
                <span class="product-category-tag">{{ $product->category->name }}</span>
            @endif
        </div>

        <!-- 内容布局 -->
        <div class="detail-layout">
            <div class="detail-main">
                <div class="rich-content">
                    {!! $product->content !!}
                </div>
            </div>

            <div class="detail-sidebar">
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
                    @if(isset($contactInfo['address']) && $contactInfo['address'])
                        <div class="contact-item">
                            <div class="contact-item-icon">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/>
                                </svg>
                            </div>
                            <div class="contact-item-text">
                                <strong>公司地址</strong>
                                {{ $contactInfo['address'] }}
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