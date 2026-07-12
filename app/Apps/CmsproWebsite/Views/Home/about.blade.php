@extends('cmsprowebsite::layouts.home')

@section('title', '关于我们')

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
    padding: 80px 0;
}
.section-gray {
    background: var(--bg-gray, #f8fafc);
}
.container {
    max-width: var(--max-width, 1200px);
    margin: 0 auto;
    padding: 0 20px;
}

/* 公司简介 */
.about-intro {
    display: flex;
    gap: 60px;
    align-items: center;
}
.about-intro-text {
    flex: 1;
}
.about-intro-text h2 {
    font-size: 28px;
    font-weight: 700;
    color: var(--text, #1e293b);
    margin-bottom: 20px;
}
.about-intro-text p {
    font-size: 16px;
    line-height: 1.8;
    color: #64748b;
    margin-bottom: 16px;
}
.about-intro-image {
    flex: 0 0 400px;
    height: 300px;
    background: linear-gradient(135deg, #e0e7ff 0%, #c7d2fe 100%);
    border-radius: var(--radius, 8px);
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--primary, #1e40af);
    font-size: 48px;
}

/* 数据统计 */
.stats-bar {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 30px;
    text-align: center;
}
.stat-item h3 {
    font-size: 42px;
    font-weight: 700;
    color: var(--primary, #1e40af);
    margin-bottom: 8px;
}
.stat-item p {
    font-size: 15px;
    color: #64748b;
}

/* 企业文化 */
.culture-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 30px;
}
.culture-card {
    background: #fff;
    border-radius: var(--radius, 8px);
    padding: 40px 30px;
    text-align: center;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    transition: transform 0.3s, box-shadow 0.3s;
}
.culture-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 24px rgba(0,0,0,0.12);
}
.culture-icon {
    width: 64px;
    height: 64px;
    margin: 0 auto 20px;
    background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
    color: var(--primary, #1e40af);
}
.culture-card h3 {
    font-size: 20px;
    font-weight: 600;
    color: var(--text, #1e293b);
    margin-bottom: 12px;
}
.culture-card p {
    font-size: 15px;
    line-height: 1.7;
    color: #64748b;
}

/* CTA */
.cta-section {
    background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
    padding: 60px 0;
    text-align: center;
    color: #fff;
}
.cta-section h2 {
    font-size: 28px;
    font-weight: 700;
    margin-bottom: 16px;
}
.cta-section p {
    font-size: 16px;
    opacity: 0.8;
    margin-bottom: 30px;
}
.cta-btn {
    display: inline-block;
    padding: 14px 36px;
    background: var(--primary, #1e40af);
    color: #fff;
    border-radius: var(--radius, 8px);
    text-decoration: none;
    font-size: 16px;
    font-weight: 500;
    transition: background 0.3s;
}
.cta-btn:hover {
    background: var(--primary-light, #3b82f6);
}

@media (max-width: 768px) {
    .about-intro {
        flex-direction: column;
        gap: 30px;
    }
    .about-intro-image {
        flex: none;
        width: 100%;
        height: 200px;
    }
    .stats-bar {
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
    }
    .culture-grid {
        grid-template-columns: 1fr;
    }
    .stat-item h3 {
        font-size: 32px;
    }
}
</style>
@endsection

@section('content')
<!-- 页面横幅 -->
<div class="page-banner">
    <div class="container">
        <h1>关于我们</h1>
        <div class="breadcrumb">
            <a href="{{ url('/') }}">首页</a>
            <span>›</span>
            关于我们
        </div>
    </div>
</div>

<!-- 公司简介 -->
<div class="section">
    <div class="container">
        <div class="about-intro">
            <div class="about-intro-text">
                <h2>{{ $companyInfo['name'] ?? '企业简介' }}</h2>
                <p>{{ $companyInfo['description'] ?? '我们是一家致力于为企业提供专业解决方案的科技公司，凭借多年的行业经验和专业技术团队，为客户创造持续价值。' }}</p>
            </div>
            <div class="about-intro-image">
                <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 21h19.5m-18-18v18m10.5-18v18m6-13.5V21M6.75 6.75h.75m-.75 3h.75m-.75 3h.75m3-6h.75m-.75 3h.75m-.75 3h.75M6.75 21v-3.375c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21M3 3h12m-.75 4.5H21m-3.75 0h.008v.008h-.008V7.5z"/>
                </svg>
            </div>
        </div>
    </div>
</div>

<!-- 数据统计 -->
<div class="section section-gray">
    <div class="container">
        <div class="stats-bar">
            <div class="stat-item">
                <h3>{{ $homeConfig['stats_years'] ?? '10+' }}</h3>
                <p>年行业经验</p>
            </div>
            <div class="stat-item">
                <h3>{{ $homeConfig['stats_clients'] ?? '500+' }}</h3>
                <p>服务客户</p>
            </div>
            <div class="stat-item">
                <h3>{{ $homeConfig['stats_projects'] ?? '1000+' }}</h3>
                <p>成功案例</p>
            </div>
            <div class="stat-item">
                <h3>{{ $homeConfig['stats_satisfaction'] ?? '99%' }}</h3>
                <p>满意度</p>
            </div>
        </div>
    </div>
</div>

<!-- 企业文化 -->
<div class="section">
    <div class="container">
        <div class="culture-grid">
            <div class="culture-card">
                <div class="culture-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </div>
                <h3>企业愿景</h3>
                <p>成为行业领先的技术服务提供商，用科技驱动企业数字化转型。</p>
            </div>
            <div class="culture-card">
                <div class="culture-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.59 14.37a6 6 0 01-5.84 7.38v-4.8m5.84-2.58a14.98 14.98 0 006.16-12.12A14.98 14.98 0 009.631 8.41m5.96 5.96a14.926 14.926 0 01-5.841 2.58m-.119-8.54a6 6 0 00-7.381 5.84h4.8m2.581-5.84a14.927 14.927 0 00-2.58 5.84m2.699 2.7c-.103.021-.207.041-.311.06a15.09 15.09 0 01-2.448-2.448 14.9 14.9 0 01.06-.312m-2.24 2.39a4.493 4.493 0 00-1.757 4.306 4.493 4.493 0 004.306-1.758M16.5 9a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0z"/>
                    </svg>
                </div>
                <h3>企业使命</h3>
                <p>以客户为中心，提供卓越的产品与服务，助力客户实现商业价值最大化。</p>
            </div>
            <div class="culture-card">
                <div class="culture-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/>
                    </svg>
                </div>
                <h3>核心价值观</h3>
                <p>诚信、创新、协作、共赢，以专业精神追求卓越品质。</p>
            </div>
        </div>
    </div>
</div>

<!-- 联系我们 CTA -->
<div class="cta-section">
    <div class="container">
        <h2>联系我们获取更多信息</h2>
        <p>我们的专业团队随时为您提供咨询与服务</p>
        @if(isset($contactInfo['phone']) && $contactInfo['phone'])
            <a href="tel:{{ $contactInfo['phone'] }}" class="cta-btn">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="vertical-align: middle; margin-right: 6px;">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z"/>
                </svg>
                {{ $contactInfo['phone'] }}
            </a>
        @else
            <a href="{{ url('/contact') }}" class="cta-btn">立即联系</a>
        @endif
    </div>
</div>
@endsection