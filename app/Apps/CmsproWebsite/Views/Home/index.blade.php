@extends('cmsprowebsite::layouts.home')

@section('title', $homeConfig['hero_title'] ?? ($companyInfo['name'] ?? '企业官网'))

@section('styles')
<style>
    /* Hero 区域 */
    .hero-section {
        background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 50%, var(--primary-light) 100%);
        color: #fff;
        padding: 100px 24px 80px;
        text-align: center;
        position: relative;
        overflow: hidden;
    }

    .hero-section::before {
        content: '';
        position: absolute;
        top: -50%;
        left: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle at 30% 50%, rgba(255,255,255,0.08) 0%, transparent 50%);
        pointer-events: none;
    }

    .hero-inner {
        max-width: var(--max-width);
        margin: 0 auto;
        position: relative;
        z-index: 1;
    }

    .hero-title {
        font-size: 42px;
        font-weight: 700;
        line-height: 1.3;
        margin-bottom: 20px;
        letter-spacing: -0.5px;
    }

    .hero-subtitle {
        font-size: 18px;
        line-height: 1.7;
        color: rgba(255, 255, 255, 0.8);
        max-width: 600px;
        margin: 0 auto 40px;
    }

    .hero-actions {
        display: flex;
        justify-content: center;
        gap: 16px;
        flex-wrap: wrap;
    }

    .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 12px 32px;
        font-size: 15px;
        font-weight: 500;
        border-radius: var(--radius);
        transition: all 0.2s;
        cursor: pointer;
        border: none;
    }

    .btn-primary {
        background: #fff;
        color: var(--primary);
    }

    .btn-primary:hover {
        background: rgba(255, 255, 255, 0.9);
        transform: translateY(-1px);
    }

    .btn-outline {
        background: transparent;
        color: #fff;
        border: 1.5px solid rgba(255, 255, 255, 0.5);
    }

    .btn-outline:hover {
        border-color: #fff;
        background: rgba(255, 255, 255, 0.1);
    }

    /* 产品服务区域 */
    .products-section {
        padding: 80px 24px;
        background: var(--bg);
    }

    .section-inner {
        max-width: var(--max-width);
        margin: 0 auto;
    }

    .section-header {
        text-align: center;
        margin-bottom: 48px;
    }

    .section-title {
        font-size: 32px;
        font-weight: 700;
        color: var(--text);
        margin-bottom: 12px;
    }

    .section-subtitle {
        font-size: 16px;
        color: var(--text-light);
    }

    .products-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 24px;
    }

    .product-card {
        background: var(--bg);
        border: 1px solid var(--border);
        border-radius: var(--radius);
        padding: 32px 28px;
        transition: transform 0.3s, box-shadow 0.3s;
    }

    .product-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 32px rgba(0, 0, 0, 0.08);
    }

    .product-icon {
        width: 48px;
        height: 48px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(30, 64, 175, 0.08);
        border-radius: var(--radius);
        margin-bottom: 20px;
        font-size: 24px;
    }

    .product-icon img {
        width: 28px;
        height: 28px;
        object-fit: contain;
    }

    .product-title {
        font-size: 18px;
        font-weight: 600;
        color: var(--text);
        margin-bottom: 4px;
    }

    .product-subtitle {
        font-size: 14px;
        color: var(--primary-light);
        margin-bottom: 12px;
    }

    .product-desc {
        font-size: 14px;
        color: var(--text-light);
        line-height: 1.7;
        margin-bottom: 20px;
    }

    .product-link {
        font-size: 14px;
        color: var(--primary);
        font-weight: 500;
        display: inline-flex;
            align-items: center;
        gap: 4px;
        transition: gap 0.2s;
    }

    .product-link:hover {
        gap: 8px;
    }

    /* 数据统计区域 */
    .stats-section {
        background: var(--bg-gray);
        padding: 48px 24px;
    }

    .stats-grid {
        max-width: var(--max-width);
        margin: 0 auto;
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 24px;
        text-align: center;
    }

    .stat-item {
        padding: 16px;
    }

    .stat-number {
        font-size: 36px;
        font-weight: 700;
        color: var(--primary);
        line-height: 1.2;
    }

    .stat-label {
        font-size: 14px;
        color: var(--text-light);
        margin-top: 8px;
    }

    /* 新闻动态区域 */
    .news-section {
        padding: 80px 24px;
        background: var(--bg);
    }

    .news-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 24px;
    }

    .news-card {
        background: var(--bg);
        border: 1px solid var(--border);
        border-radius: var(--radius);
        overflow: hidden;
        transition: transform 0.3s, box-shadow 0.3s;
    }

    .news-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 32px rgba(0, 0, 0, 0.08);
    }

    .news-cover {
        width: 100%;
        height: 200px;
        object-fit: cover;
        display: block;
        background: var(--bg-gray);
    }

    .news-body {
        padding: 20px;
    }

    .news-category {
        display: inline-block;
        padding: 2px 10px;
        font-size: 12px;
        color: var(--primary);
        background: rgba(30, 64, 175, 0.08);
        border-radius: 4px;
        margin-bottom: 10px;
    }

    .news-title {
        font-size: 16px;
        font-weight: 600;
        color: var(--text);
        margin-bottom: 8px;
        line-height: 1.5;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .news-summary {
        font-size: 14px;
        color: var(--text-light);
        line-height: 1.6;
        margin-bottom: 12px;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .news-time {
        font-size: 13px;
        color: var(--text-light);
    }

    .news-more {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-top: 32px;
        padding: 12px 32px;
        font-size: 15px;
        font-weight: 500;
        color: var(--primary);
        border: 1.5px solid var(--primary);
        border-radius: var(--radius);
        transition: all 0.2s;
    }

    .news-more:hover {
        background: var(--primary);
        color: #fff;
    }

    /* 友情链接区域 */
    .friendlinks-section {
        padding: 40px 24px;
        background: var(--bg-gray);
        border-top: 1px solid var(--border);
    }

    .friendlinks-inner {
        max-width: var(--max-width);
        margin: 0 auto;
    }

    .friendlinks-title {
        font-size: 16px;
        font-weight: 600;
        color: var(--text);
        margin-bottom: 16px;
    }

    .friendlink-group {
        margin-bottom: 12px;
    }

    .friendlink-group-name {
        font-size: 14px;
        font-weight: 500;
        color: var(--text);
        margin-bottom: 8px;
    }

    .friendlink-list {
        display: flex;
        flex-wrap: wrap;
        gap: 8px 20px;
    }

    .friendlink-list a {
        font-size: 13px;
        color: var(--text-light);
        transition: color 0.2s;
    }

    .friendlink-list a:hover {
        color: var(--primary);
    }

    /* 响应式 */
    @media (max-width: 1024px) {
        .products-grid {
            grid-template-columns: repeat(2, 1fr);
        }

        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 16px;
        }
    }

    @media (max-width: 768px) {
        .hero-section {
            padding: 72px 20px 60px;
        }

        .hero-title {
            font-size: 28px;
        }

        .hero-subtitle {
            font-size: 15px;
        }

        .products-section,
        .news-section {
            padding: 56px 20px;
        }

        .section-title {
            font-size: 24px;
        }

        .products-grid {
            grid-template-columns: 1fr;
        }

        .stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }

        .stat-number {
            font-size: 28px;
        }

        .news-grid {
            grid-template-columns: 1fr;
        }

        .news-cover {
            height: 160px;
        }
    }
</style>
@endsection

@section('content')
    <!-- Hero 区域 -->
    <section class="hero-section">
        <div class="hero-inner">
            <h1 class="hero-title">{{ $homeConfig['hero_title'] ?? '专业解决方案，助力企业数字化转型' }}</h1>
            @if(!empty($homeConfig['hero_subtitle']))
            <p class="hero-subtitle">{{ $homeConfig['hero_subtitle'] }}</p>
            @endif
            <div class="hero-actions">
                <a href="/about" class="btn btn-primary">了解更多</a>
                <a href="/contact" class="btn btn-outline">联系我们</a>
            </div>
        </div>
    </section>

    <!-- 核心产品/服务 -->
    <section class="products-section">
        <div class="section-inner">
            <div class="section-header">
                <h2 class="section-title">我们的产品与服务</h2>
            </div>
            <div class="products-grid">
                @foreach($featuredProducts as $product)
                <div class="product-card">
                    <div class="product-icon">
                        @if(!empty($product->image))
                        <img src="{{ $product->image }}" alt="{{ $product->title }}">
                        @else
                        <span>📦</span>
                        @endif
                    </div>
                    <h3 class="product-title">{{ $product->title }}</h3>
                    @if(!empty($product->summary))
                    <p class="product-desc">{{ $product->summary }}</p>
                    @endif
                    <a href="/products/{{ $product->id }}" class="product-link">了解详情 →</a>
                </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- 数据统计 -->
    <section class="stats-section">
        <div class="stats-grid">
            <div class="stat-item">
                <div class="stat-number">{{ $homeConfig['stats_years'] ?? '10+' }}</div>
                <div class="stat-label">年经验</div>
            </div>
            <div class="stat-item">
                <div class="stat-number">{{ $homeConfig['stats_clients'] ?? '500+' }}</div>
                <div class="stat-label">服务客户</div>
            </div>
            <div class="stat-item">
                <div class="stat-number">{{ $homeConfig['stats_projects'] ?? '1000+' }}</div>
                <div class="stat-label">成功项目</div>
            </div>
            <div class="stat-item">
                <div class="stat-number">{{ $homeConfig['stats_satisfaction'] ?? '99%' }}</div>
                <div class="stat-label">满意度</div>
            </div>
        </div>
    </section>

    <!-- 最新动态 -->
    <section class="news-section">
        <div class="section-inner">
            <div class="section-header">
                <h2 class="section-title">新闻动态</h2>
            </div>
            <div class="news-grid">
                @foreach($latestNews as $article)
                <a href="/news/{{ $article->id }}" class="news-card">
                    @if(!empty($article->image))
                    <img src="{{ $article->image }}" alt="{{ $article->title }}" class="news-cover">
                    @else
                    <div class="news-cover" style="display:flex;align-items:center;justify-content:center;color:var(--text-light);font-size:14px;">暂无封面</div>
                    @endif
                    <div class="news-body">
                        @if($article->category)
                        <span class="news-category">{{ $article->category->name ?? '' }}</span>
                        @endif
                        <h3 class="news-title">{{ $article->title }}</h3>
                        @if(!empty($article->summary))
                        <p class="news-summary">{{ $article->summary }}</p>
                        @endif
                        <span class="news-time">{{ $article->create_time }}</span>
                    </div>
                </a>
                @endforeach
            </div>
            <div style="text-align:center;">
                <a href="/news" class="news-more">查看更多</a>
            </div>
        </div>
    </section>

    <!-- 友情链接 -->
    @if(!empty($friendLinks) || !empty($friendLinkGroups))
    <section class="friendlinks-section">
        <div class="friendlinks-inner">
            <h3 class="friendlinks-title">友情链接</h3>

            @foreach($friendLinkGroups as $group)
            <div class="friendlink-group">
                <div class="friendlink-group-name">{{ $group['name'] ?? '' }}</div>
                <div class="friendlink-list">
                    @foreach($group['links'] ?? [] as $link)
                    <a href="{{ $link['url'] ?? '#' }}" target="_blank" rel="noopener noreferrer">{{ $link['title'] ?? '' }}</a>
                    @endforeach
                </div>
            </div>
            @endforeach

            @if(!empty($friendLinks) && empty($friendLinkGroups))
            <div class="friendlink-list">
                @foreach($friendLinks as $link)
                <a href="{{ $link['url'] ?? '#' }}" target="_blank" rel="noopener noreferrer">{{ $link['title'] ?? '' }}</a>
                @endforeach
            </div>
            @endif
        </div>
    </section>
    @endif
@endsection
