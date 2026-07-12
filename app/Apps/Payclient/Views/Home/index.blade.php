@extends('payclient::layouts.home')

@section('title', '聚合支付解决方案 - CMSPRO')

@section('content')
<div class="hero-section">
    <div class="hero-content">
        <h1 class="hero-title">聚合支付解决方案</h1>
        <p class="hero-desc">一站式接入，多渠道覆盖</p>
        <div class="hero-actions">
            <a href="{{ url('/payclient/guide') }}" class="btn btn-primary">立即接入</a>
        </div>
    </div>
</div>

<div class="section">
    <div class="section-inner">
        <h2 class="section-title">产品特性</h2>
        <p class="section-subtitle">为您的业务提供安全、便捷的支付能力</p>
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">💳</div>
                <h3>多渠道支持</h3>
                <p>微信、支付宝、银联等主流支付方式，一个接口覆盖全部渠道</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">📋</div>
                <h3>在线申请</h3>
                <p>快速申请接入，审核通过即可使用，无需繁琐对接流程</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">🔒</div>
                <h3>安全可靠</h3>
                <p>HMAC-SHA256 签名验证，数据加密传输，保障交易安全</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">🔔</div>
                <h3>实时通知</h3>
                <p>支付/退款/关闭状态实时推送，确保业务及时响应</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">📊</div>
                <h3>订单管理</h3>
                <p>完整的订单生命周期管理，支持查询、关闭、退款等操作</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">🛠️</div>
                <h3>简单易用</h3>
                <p>标准化 RESTful API，清晰的文档指引，快速完成对接</p>
            </div>
        </div>
    </div>
</div>

<div class="section" style="background: var(--bg-gray);">
    <div class="section-inner">
        <h2 class="section-title">接入流程</h2>
        <p class="section-subtitle">四步完成接入，快速上线使用</p>
        <div class="steps-grid">
            <div class="step-card">
                <div class="step-number">1</div>
                <h3>申请接入</h3>
                <p>提交项目信息，发起接入申请</p>
            </div>
            <div class="step-card">
                <div class="step-number">2</div>
                <h3>审核通过</h3>
                <p>管理员审核通过后获取API凭证</p>
            </div>
            <div class="step-card">
                <div class="step-number">3</div>
                <h3>API对接</h3>
                <p>按照文档完成接口对接与签名验证</p>
            </div>
            <div class="step-card">
                <div class="step-number">4</div>
                <h3>上线使用</h3>
                <p>测试通过后正式上线，开始收款</p>
            </div>
        </div>
    </div>
</div>

<div class="section">
    <div class="section-inner" style="text-align: center;">
        <h2 class="section-title">开始使用</h2>
        <p class="section-subtitle">立即接入聚合支付，为您的业务赋能</p>
        <a href="{{ url('/payclient/guide') }}" class="btn btn-primary" style="padding: 12px 32px; font-size: 16px;">立即接入</a>
    </div>
</div>

<style>
.steps-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 24px;
}

.step-card {
    background: var(--bg);
    border: 1px solid var(--border);
    border-radius: var(--radius-lg);
    padding: 32px 24px;
    text-align: center;
    transition: all 0.3s;
}

.step-card:hover {
    box-shadow: var(--shadow-lg);
    transform: translateY(-2px);
    border-color: var(--primary-light);
}

.step-number {
    width: 48px;
    height: 48px;
    background: var(--primary);
    color: #fff;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    font-weight: 700;
    margin-bottom: 16px;
}

.step-card h3 {
    font-size: 18px;
    font-weight: 600;
    margin-bottom: 8px;
}

.step-card p {
    font-size: 14px;
    color: var(--text-secondary);
    line-height: 1.7;
}

@media screen and (max-width: 768px) {
    .steps-grid { grid-template-columns: repeat(2, 1fr); }
}

@media screen and (max-width: 480px) {
    .steps-grid { grid-template-columns: 1fr; }
}
</style>
@endsection
