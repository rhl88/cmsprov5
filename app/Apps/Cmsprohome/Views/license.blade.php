@extends('cmsprohome::layouts.home')

@section('title', '授权查询 - CMSPRO[思普科创]')

@section('content')
@php
    $wechatPayQr = \App\Models\ConfigItem::where('code', 'app_cmsprohome_pay_wechat_qr')->where('status', 1)->value('value') ?: '';
    $alipayQr = \App\Models\ConfigItem::where('code', 'app_cmsprohome_pay_alipay_qr')->where('status', 1)->value('value') ?: '';
@endphp
<div class="page-banner">
    <h1>商业授权</h1>
    <p>为保障您的合法权益，如需商业用途请购买商业授权</p>
</div>

<div class="breadcrumb">
    <a href="{{ url('/') }}">首页</a><span>/</span>授权查询
</div>

<div class="license-section">
    <div class="license-box">
        <h2 style="font-size: 22px; font-weight: 600; margin-bottom: 8px; text-align: center;">域名授权查询</h2>
        <p style="font-size: 14px; color: var(--text-secondary); text-align: center; margin-bottom: 24px;">输入您的域名，查询 CMSPRO 授权状态</p>
        <div class="license-form">
            <input type="text" class="license-input" id="licenseDomain" placeholder="请输入域名，如：www.example.com">
            <button class="btn btn-primary" id="licenseQueryBtn" onclick="queryLicense()">查询</button>
        </div>
        <div class="license-result" id="licenseResult"></div>
    </div>
</div>

<div class="section">
    <div class="section-inner">
        <h2 class="section-title">授权购买</h2>
        <p class="section-subtitle">选择适合您的授权方案</p>
        <div class="pricing-grid">
            <div class="pricing-card">
                <div class="pricing-name">个人免费版</div>
                <div class="pricing-desc">禁止商业用途</div>
                <div class="pricing-price free">免费</div>
                <div class="pricing-unit">&nbsp;</div>
                <ul class="pricing-features">
                    <li>免费更新</li>
                    <li>无需授权</li>
                    <li class="disabled">去除系统版权信息</li>
                    <li class="disabled">商业用途</li>
                    <li>快速构建</li>
                    <li>在线手册</li>
                    <li>社区交流</li>
                    <li class="disabled">高级支持</li>
                    <li class="disabled">安装指导</li>
                </ul>
                <a href="{{ url('/download') }}" class="btn btn-outline">立即下载</a>
            </div>
            <div class="pricing-card">
                <div class="pricing-name">商业基础版</div>
                <div class="pricing-desc">1个站点</div>
                <div class="pricing-price"><span class="currency">¥</span>99.9</div>
                <div class="pricing-unit">永久授权</div>
                <ul class="pricing-features">
                    <li><strong>永久</strong>免费更新</li>
                    <li>永久授权</li>
                    <li>允许去除系统版权信息</li>
                    <li>允许商业用途</li>
                    <li>快速构建</li>
                    <li>在线手册</li>
                    <li>社区交流</li>
                    <li>高级支持30天</li>
                    <li>首次安装指导</li>
                </ul>
                <a href="javascript:;" class="btn btn-primary" onclick="showPayModal('商业基础版', '¥99.9', '1个站点')">在线购买</a>
            </div>
            <div class="pricing-card recommended">
                <div class="pricing-name">商业高级版</div>
                <div class="pricing-desc">3个站点</div>
                <div class="pricing-price"><span class="currency">¥</span>269.9</div>
                <div class="pricing-unit">永久授权</div>
                <ul class="pricing-features">
                    <li><strong>永久</strong>免费更新</li>
                    <li>永久授权</li>
                    <li>允许去除系统版权信息</li>
                    <li>允许商业用途</li>
                    <li>快速构建</li>
                    <li>在线手册</li>
                    <li>社区交流</li>
                    <li>高级支持30天</li>
                    <li>首次安装指导</li>
                </ul>
                <a href="javascript:;" class="btn btn-primary" onclick="showPayModal('商业高级版', '¥269.9', '3个站点')">在线购买</a>
            </div>
            <div class="pricing-card">
                <div class="pricing-name">版本分发版</div>
                <div class="pricing-desc">不限站点，可二次分发</div>
                <div class="pricing-price"><span class="currency">¥</span>999.9</div>
                <div class="pricing-unit">永久授权</div>
                <ul class="pricing-features">
                    <li><strong>永久</strong>免费更新</li>
                    <li>永久授权</li>
                    <li>允许去除系统版权信息</li>
                    <li>允许商业用途</li>
                    <li>快速构建</li>
                    <li>在线手册</li>
                    <li>社区交流</li>
                    <li>高级支持30天</li>
                    <li>首次安装指导</li>
                </ul>
                <a href="javascript:;" class="btn btn-primary" onclick="showPayModal('版本分发版', '¥999.9', '不限站点')">在线购买</a>
            </div>
        </div>
    </div>
</div>

<div class="section" style="background: var(--bg-gray);">
    <div class="section-inner">
        <h2 class="section-title">常见问题</h2>
        <p class="section-subtitle">关于授权的常见疑问解答</p>
        <div class="faq-list">
            <div class="faq-item">
                <button class="faq-question" onclick="toggleFaq(this)">
                    我该如何选择收费授权版本？
                    <span class="faq-arrow">▼</span>
                </button>
                <div class="faq-answer">
                    <p><strong>商业基础版：</strong>一套系统仅部署一个实例，且仅对应一个站点（允许关联多个域名）。例如：一套人事管理系统部署到 www.a.com，这算一个独立授权。如果该站点绑定了多个域名，只要这些域名指向的是同一个部署实例，则无需另外购买授权。</p>
                    <p style="margin-top:12px;"><strong>商业高级版：</strong>一套系统可以部署多个实例，分发给不同客户，无需另外购买授权。例如：一套人事管理系统，复制多份并部署到不同站点，给不同的客户，全部属一个授权。</p>
                    <p style="margin-top:12px;"><strong>版本分发版：</strong>不限站点数量，允许二次分发，适合开发者为客户定制部署的场景。</p>
                </div>
            </div>
            <div class="faq-item">
                <button class="faq-question" onclick="toggleFaq(this)">
                    CMSPRO 是开源免费的吗？
                    <span class="faq-arrow">▼</span>
                </button>
                <div class="faq-answer">
                    <p>CMSPRO 是一款开源软件，但有免费版和收费版。免费版只能用于个人学习和非商业用途，收费版可用于商业用途。</p>
                </div>
            </div>
            <div class="faq-item">
                <button class="faq-question" onclick="toggleFaq(this)">
                    可以修改 CMSPRO 源码吗？
                    <span class="faq-arrow">▼</span>
                </button>
                <div class="faq-answer">
                    <p>您可以在协议规定的约束和限制范围内修改 CMSPRO 以适应您的网站要求，但免费版必须保留软件版本信息的正常显示及相关链接。我们不负责因擅自修改源码而导致的一系列问题和损失。</p>
                </div>
            </div>
            <div class="faq-item">
                <button class="faq-question" onclick="toggleFaq(this)">
                    可以先用免费版开发项目，上线后再购买授权吗？
                    <span class="faq-arrow">▼</span>
                </button>
                <div class="faq-answer">
                    <p>可以。您可以先用免费版进行开发和测试，等项目正式上线需要商业用途时再购买商业授权。</p>
                </div>
            </div>
            <div class="faq-item">
                <button class="faq-question" onclick="toggleFaq(this)">
                    购买授权后可以获取发票吗？
                    <span class="faq-arrow">▼</span>
                </button>
                <div class="faq-answer">
                    <p>可以。购买商业授权后，可联系客服开具增值税普通发票或增值税专用发票。</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 授权购买支付弹窗 -->
<div class="pay-modal-overlay" id="payModalOverlay" onclick="closePayModal()">
    <div class="pay-modal" onclick="event.stopPropagation()">
        <button class="pay-modal-close" onclick="closePayModal()">&times;</button>
        <h3 class="pay-modal-title" id="payModalTitle">购买授权</h3>
        <div class="pay-modal-info">
            <span class="pay-modal-product" id="payModalProduct"></span>
            <span class="pay-modal-price" id="payModalPrice"></span>
        </div>
        <div class="pay-modal-qrcode">
            @if($wechatPayQr || $alipayQr)
                <div class="pay-qr-tabs">
                    @if($wechatPayQr)<button class="pay-qr-tab active" onclick="switchPayTab('wechat', this)">微信支付</button>@endif
                    @if($alipayQr)<button class="pay-qr-tab{{ !$wechatPayQr ? ' active' : '' }}" onclick="switchPayTab('alipay', this)">支付宝</button>@endif
                </div>
                <div class="pay-qr-content">
                    @if($wechatPayQr)<div class="pay-qr-panel active" id="payQrWechat">
                        <img src="{{ $wechatPayQr }}" alt="微信收款码">
                    </div>@endif
                    @if($alipayQr)<div class="pay-qr-panel" id="payQrAlipay">
                        <img src="{{ $alipayQr }}" alt="支付宝收款码">
                    </div>@endif
                </div>
                <p class="pay-qr-tip">请使用手机扫码完成支付</p>
            @else
                <div class="pay-qr-empty">
                    <p>请联系客服购买授权</p>
                    <p style="margin-top:8px;font-size:13px;color:var(--text-secondary);">微信：715287 &nbsp; QQ：715287</p>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@section('script')
<script>
/**
 * 平滑滚动到授权查询结果区域
 */
function scrollToResult() {
    var section = document.querySelector('.license-section');
    if (section) {
        section.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

function queryLicense() {
    var domain = document.getElementById('licenseDomain').value.trim();
    if (!domain) {
        alert('请输入域名');
        return;
    }

    var btn = document.getElementById('licenseQueryBtn');
    btn.disabled = true;
    btn.textContent = '查询中...';

    var xhr = new XMLHttpRequest();
    xhr.open('POST', '/api/home/license/query', true);
    xhr.setRequestHeader('Content-Type', 'application/json');
    xhr.setRequestHeader('X-CSRF-TOKEN', document.querySelector('meta[name="csrf-token"]') ? document.querySelector('meta[name="csrf-token"]').content : '');
    xhr.onreadystatechange = function() {
        btn.disabled = false;
        btn.textContent = '查询';
        if (xhr.readyState === 4) {
            var resultEl = document.getElementById('licenseResult');
            try {
                var res = JSON.parse(xhr.responseText);
                if (res.code === 0 && res.data) {
                    var data = res.data;
                    if (data.authorized) {
                        resultEl.className = 'license-result show authorized';
                        resultEl.innerHTML = '<h4>✅ 授权有效</h4>' +
                            '<dl class="license-detail">' +
                            '<dt>授权域名</dt><dd>' + data.domain + '</dd>' +
                            '<dt>授权类型</dt><dd>' + data.license_type + '</dd>' +
                            '<dt>客户名称</dt><dd>' + (data.customer_name || '-') + '</dd>' +
                            '<dt>授权时间</dt><dd>' + data.authorized_at + '</dd>' +
                            '<dt>到期时间</dt><dd>' + data.expires_at + '</dd>' +
                            '</dl>' +
                            '<div class="license-certificate">' +
                            '<h5>授权证书</h5>' +
                            '<div class="cert-domain">' + data.domain + '</div>' +
                            '<div class="cert-info">' + data.license_type + ' | 有效期至 ' + data.expires_at + '</div>' +
                            '</div>';
                        scrollToResult();
                    } else {
                        resultEl.className = 'license-result show unauthorized';
                        resultEl.innerHTML = '<h4>❌ 未授权</h4>' +
                            '<dl class="license-detail">' +
                            '<dt>查询域名</dt><dd>' + data.domain + '</dd>' +
                            '<dt>查询结果</dt><dd>' + data.message + '</dd>' +
                            '</dl>';
                        scrollToResult();
                    }
                } else {
                    resultEl.className = 'license-result show unauthorized';
                    resultEl.innerHTML = '<h4>❌ 查询失败</h4><p>' + (res.message || '请稍后重试') + '</p>';
                }
            } catch(e) {
                resultEl.className = 'license-result show unauthorized';
                resultEl.innerHTML = '<h4>❌ 查询失败</h4><p>请求异常，请稍后重试</p>';
            }
        }
    };
    xhr.send(JSON.stringify({ domain: domain }));
}

document.getElementById('licenseDomain').addEventListener('keydown', function(e) {
    if (e.key === 'Enter') queryLicense();
});

function toggleFaq(btn) {
    var item = btn.parentElement;
    var wasOpen = item.classList.contains('open');
    document.querySelectorAll('.faq-item').forEach(function(el) {
        el.classList.remove('open');
    });
    if (!wasOpen) {
        item.classList.add('open');
    }
}

function showPayModal(name, price, desc) {
    document.getElementById('payModalTitle').textContent = '购买授权 - ' + name;
    document.getElementById('payModalProduct').textContent = name + '（' + desc + '）';
    document.getElementById('payModalPrice').textContent = price;
    document.getElementById('payModalOverlay').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closePayModal() {
    document.getElementById('payModalOverlay').classList.remove('active');
    document.body.style.overflow = '';
}

function switchPayTab(type, btn) {
    document.querySelectorAll('.pay-qr-tab').forEach(function(t) { t.classList.remove('active'); });
    document.querySelectorAll('.pay-qr-panel').forEach(function(p) { p.classList.remove('active'); });
    btn.classList.add('active');
    var panel = type === 'wechat' ? document.getElementById('payQrWechat') : document.getElementById('payQrAlipay');
    if (panel) panel.classList.add('active');
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closePayModal();
});
</script>
@endsection
