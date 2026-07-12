@extends('cmsprowebsite::layouts.home')

@section('title', '产品服务')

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

/* 产品网格 */
.product-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 30px;
}
.product-card {
    background: #fff;
    border-radius: var(--radius, 8px);
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    transition: transform 0.3s, box-shadow 0.3s;
}
.product-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 24px rgba(0,0,0,0.12);
}
.product-card-image {
    height: 200px;
    background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}
.product-card-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.product-card-icon {
    font-size: 48px;
    color: var(--primary, #1e40af);
}
.product-card-body {
    padding: 24px;
}
.product-card-body h3 {
    font-size: 18px;
    font-weight: 600;
    color: var(--text, #1e293b);
    margin-bottom: 8px;
}
.product-card-body .subtitle {
    font-size: 14px;
    color: var(--primary, #1e40af);
    margin-bottom: 10px;
}
.product-card-body .desc {
    font-size: 14px;
    line-height: 1.6;
    color: #64748b;
    margin-bottom: 16px;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.product-card-link {
    display: inline-flex;
    align-items: center;
    font-size: 14px;
    color: var(--primary, #1e40af);
    text-decoration: none;
    font-weight: 500;
    transition: color 0.3s;
}
.product-card-link:hover {
    color: var(--primary-light, #3b82f6);
}
.product-card-link svg {
    margin-left: 4px;
    transition: transform 0.3s;
}
.product-card-link:hover svg {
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
    .product-grid {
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
        <h1>产品与服务</h1>
        <div class="breadcrumb">
            <a href="{{ url('/') }}">首页</a>
            <span>›</span>
            产品与服务
        </div>
    </div>
</div>

<!-- 产品列表 -->
<div class="section">
    <div class="container">
        <!-- 分类筛选 -->
        <div class="filter-bar">
            <a href="{{ url('/products') }}" class="filter-tag{{ !request('category_id') ? ' active' : '' }}">全部</a>
            @foreach($categories as $category)
                <a href="{{ url('/products') }}?category_id={{ $category->id }}" class="filter-tag{{ request('category_id') == $category->id ? ' active' : '' }}">{{ $category->name }}</a>
            @endforeach
        </div>

        @if($products->count() > 0)
            <div class="product-grid">
                @foreach($products as $product)
                    <div class="product-card">
                        <div class="product-card-image">
                            @if($product->image)
                                <img src="{{ $product->image }}" alt="{{ $product->title }}">
                            @else
                                <svg class="product-card-icon" xmlns="http://www.w3.org/2000/svg" width="48" height="48" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                                </svg>
                            @endif
                        </div>
                        <div class="product-card-body">
                            <h3>{{ $product->title }}</h3>
                            @if($product->summary)
                                <div class="desc">{{ $product->summary }}</div>
                            @endif
                            <a href="{{ url('/products/' . $product->id) }}" class="product-card-link">
                                了解详情
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3"/>
                                </svg>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- 分页 --}}
            @if($products->hasPages())
                <div class="pagination">
                    {{ $products->links() }}
                </div>
            @endif
        @else
            <div class="empty-state">
                <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                </svg>
                <p>暂无产品信息</p>
            </div>
        @endif
    </div>
</div>
@endsection