@extends('bangfan::layouts.home')

@section('content')
<div id="top" class="bf-page">
    <div class="bf-bg" aria-hidden="true">
        <div class="bf-bg-grid"></div>
        <div class="bf-bg-glow bf-bg-glow-1"></div>
        <div class="bf-bg-glow bf-bg-glow-2"></div>
    </div>
    <header class="bf-header">
        <div class="bf-header-inner">
            <a href="/bangfan" class="bf-brand">
                <span class="bf-brand-icon">
                    <span class="bf-brand-char">邦</span>
                    <span class="bf-brand-sub">藩</span>
                </span>
                <span class="bf-brand-text">
                    <span class="bf-brand-name">邦.藩</span>
                    <span class="bf-brand-domain">bang.fan</span>
                </span>
            </a>
        </div>
    </header>
    <main class="bf-main">
        <section class="bf-section bf-section-about" style="padding-top:60px;">
            <div class="bf-section-header">
                <span class="bf-section-index">02</span>
                <h2 class="bf-section-title">关于邦藩</h2>
            </div>
            <div class="bf-about-card">
                <div class="bf-about-content">
                    <div class="bf-about-text">
                        <p class="bf-about-quote">
                            「邦」者，域也；「藩」者，屏也。<br>
                            以 bang.fan 为根，藩下分立<span class="bf-brand-color"> 各邦 </span>，各以「X.邦」为名，次第而来。
                        </p>
                        <p class="bf-about-detail">
                            邦.藩（bang.fan）是一个个人项目集合主页，旗下子项目遵循「X.邦」命名约定，
                            以独立子域名运营，各司其职，互联互通。此页为藩下诸邦之门户，
                            一览全域，皆可通达。
                        </p>
                    </div>
                    <div class="bf-about-features">
                        <div class="bf-feature-item">
                            <span class="bf-feature-icon">✦</span>
                            <div>
                                <div class="bf-feature-title">纯净分享</div>
                                <div class="bf-feature-desc">无广告、无捆绑，专注于内容本身</div>
                            </div>
                        </div>
                        <div class="bf-feature-item">
                            <span class="bf-feature-icon">📦</span>
                            <div>
                                <div class="bf-feature-title">全域覆盖</div>
                                <div class="bf-feature-desc">PC · 移动 · Web，一处汇聚</div>
                            </div>
                        </div>
                        <div class="bf-feature-item">
                            <span class="bf-feature-icon">🌐</span>
                            <div>
                                <div class="bf-feature-title">独立域名</div>
                                <div class="bf-feature-desc">各子项目独立子域名，互联互通</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>
    <footer class="bf-footer">
        <div class="bf-footer-inner">
            <div class="bf-footer-copy" style="text-align:center;width:100%;">© {{ date('Y') }} 邦.藩 · bang.fan</div>
        </div>
    </footer>
</div>
@endsection
