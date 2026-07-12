@extends('cmsprohome::layouts.home')

@section('title', 'CMSPRO[思普科创] - 专业内容管理系统开发厂商')

@section('content')
@php
    $latestVersion = null;
    try {
        $latestVersion = \App\Apps\Versionsvr\Models\SystemVersion::getLatestPublished();
    } catch (\Exception $e) {
        $latestVersion = null;
    }

    $hotApps = [];
    try {
        $hotApps = \App\Apps\Appstore\Models\MarketApp::where('status', 1)
            ->where('review_status', 'approved')
            ->with('category')
            ->orderBy('downloads', 'desc')
            ->take(8)
            ->get();
    } catch (\Exception $e) {
        $hotApps = [];
    }

    $appCount = 0;
    try {
        $appCount = \App\Apps\Appstore\Models\MarketApp::where('status', 1)
            ->where('review_status', 'approved')
            ->count();
    } catch (\Exception $e) {
        $appCount = 0;
    }

    $wechatPayQr = \App\Models\ConfigItem::where('code', 'app_cmsprohome_pay_wechat_qr')->where('status', 1)->value('value') ?: '';
    $alipayQr = \App\Models\ConfigItem::where('code', 'app_cmsprohome_pay_alipay_qr')->where('status', 1)->value('value') ?: '';
@endphp

<div class="hero-section" style="background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 50%, #1e40af 100%); min-height: 520px;">
    <div class="hero-content">
        <h1 class="hero-title">CMSPRO</h1>
        <p class="hero-desc">专业的内容管理系统开发厂商，为企业和个人提供高效、安全、易用的CMS解决方案</p>
        <div class="hero-actions">
            <a href="{{ url('/download') }}" class="btn btn-primary" style="background:#fff;color:var(--primary);border-color:#fff;">免费下载</a>
            <a href="{{ url('/about') }}" class="btn btn-outline" style="color:#fff;border-color:rgba(255,255,255,0.4);">了解更多</a>
        </div>
        @if($latestVersion)
        <div class="hero-version">
            最新版本：V{{ $latestVersion->to_version }}<span>|</span>更新日期：{{ $latestVersion->create_time }}
        </div>
        @endif
    </div>
</div>

<div class="section" style="background: var(--bg-gray);">
    <div class="section-inner">
        <h2 class="section-title">核心亮点</h2>
        <p class="section-subtitle">极简、极速、极致的开发体验</p>
        <div class="highlights-grid">
            <div class="highlight-card">
                <div class="highlight-icon"><img src="{{ asset('apps/cmsprohome/img/icons/icon-architecture.svg') }}" alt="应用化架构"></div>
                <h3>应用化架构</h3>
                <p>每个功能模块作为独立应用运行，支持安装、卸载、启用、禁用，互不干扰。应用间通过钩子机制松耦合交互，系统核心保持精简。</p>
            </div>
            <div class="highlight-card">
                <div class="highlight-icon"><img src="{{ asset('apps/cmsprohome/img/icons/icon-content-model.svg') }}" alt="内容模型引擎"></div>
                <h3>内容模型引擎</h3>
                <p>可视化内容模型设计，自定义字段类型，灵活构建新闻、产品、案例等多种内容类型，无需编码即可创建复杂的数据结构。</p>
            </div>
            <div class="highlight-card">
                <div class="highlight-icon"><img src="{{ asset('apps/cmsprohome/img/icons/icon-upgrade.svg') }}" alt="在线升级"></div>
                <h3>在线升级</h3>
                <p>内置版本管理系统，支持在线升级、增量更新、自动备份，确保系统始终运行在最新稳定版本，升级过程安全可靠。</p>
            </div>
        </div>
    </div>
</div>

<div class="section">
    <div class="section-inner">
        <h2 class="section-title">功能特性</h2>
        <p class="section-subtitle">全面的功能覆盖，满足多样化需求</p>
        <div class="feature-list">
            <div class="feature-list-item">
                <div class="feature-list-icon"><img src="{{ asset('apps/cmsprohome/img/icons/icon-performance.svg') }}" alt="高性能架构"></div>
                <div class="feature-list-text">
                    <h4>高性能架构</h4>
                    <p>基于 Laravel 框架构建，缓存优化、数据库索引优化，高并发场景稳定运行</p>
                </div>
            </div>
            <div class="feature-list-item">
                <div class="feature-list-icon"><img src="{{ asset('apps/cmsprohome/img/icons/icon-module.svg') }}" alt="模块化设计"></div>
                <div class="feature-list-text">
                    <h4>模块化设计</h4>
                    <p>应用化架构，功能模块独立运行、按需安装，互不干扰</p>
                </div>
            </div>
            <div class="feature-list-item">
                <div class="feature-list-icon"><img src="{{ asset('apps/cmsprohome/img/icons/icon-security.svg') }}" alt="安全可靠"></div>
                <div class="feature-list-text">
                    <h4>安全可靠</h4>
                    <p>SQL注入防御、XSS过滤、CSRF保护、权限精细管控</p>
                </div>
            </div>
            <div class="feature-list-item">
                <div class="feature-list-icon"><img src="{{ asset('apps/cmsprohome/img/icons/icon-responsive.svg') }}" alt="多端适配"></div>
                <div class="feature-list-text">
                    <h4>多端适配</h4>
                    <p>响应式设计，完美适配PC端、平板、手机等多种终端</p>
                </div>
            </div>
            <div class="feature-list-item">
                <div class="feature-list-icon"><img src="{{ asset('apps/cmsprohome/img/icons/icon-role.svg') }}" alt="多角色权限"></div>
                <div class="feature-list-text">
                    <h4>多角色权限</h4>
                    <p>基于 RBAC 的精细权限控制，角色管理、数据权限隔离</p>
                </div>
            </div>
            <div class="feature-list-item">
                <div class="feature-list-icon"><img src="{{ asset('apps/cmsprohome/img/icons/icon-hook.svg') }}" alt="钩子系统"></div>
                <div class="feature-list-text">
                    <h4>钩子系统</h4>
                    <p>内置 Action 和 Filter 钩子，应用间松耦合交互扩展</p>
                </div>
            </div>
        </div>
    </div>
</div>

@if(count($hotApps) > 0)
<div class="section" style="background: var(--bg-gray);">
    <div class="section-inner">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:32px;">
            <div>
                <h2 class="section-title" style="text-align:left;margin-bottom:4px;">热门应用</h2>
                <p class="section-subtitle" style="text-align:left;margin-bottom:0;margin-left:0;">丰富的应用生态，满足您的多样化需求</p>
            </div>
            <a href="{{ url('/apps') }}" class="btn btn-outline">查看更多</a>
        </div>
        <div class="hot-apps-grid">
            @foreach($hotApps as $app)
            <a href="{{ url('/apps/' . $app->app_id) }}" class="hot-app-card">
                <div class="app-card-icon">
                    @if($app->icon)
                    <img src="{{ $app->icon }}" alt="{{ $app->name }}">
                    @else
                    📦
                    @endif
                </div>
                <div class="hot-app-info">
                    <h4>{{ $app->name }}</h4>
                    <div class="hot-app-meta">
                        <span class="app-price">{{ $app->price == '0' || $app->price == '0.00' ? '免费' : '¥' . $app->price }}</span>
                        <span>{{ $app->downloads ?? 0 }}次安装</span>
                    </div>
                </div>
            </a>
            @endforeach
        </div>
    </div>
</div>
@endif

<div class="section">
    <div class="section-inner">
        <h2 class="section-title">授权购买</h2>
        <p class="section-subtitle">为保障您的合法权益，如需商业用途请购买商业授权</p>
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
        <h2 class="section-title">数据一览</h2>
        <p class="section-subtitle">持续为用户创造价值</p>
        <div class="stats-row">
            <div class="stat-card">
                <div class="stat-number">10+</div>
                <div class="stat-label">年技术积累</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">5000+</div>
                <div class="stat-label">服务用户</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">{{ $appCount }}+</div>
                <div class="stat-label">扩展应用</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">99.9%</div>
                <div class="stat-label">系统稳定性</div>
            </div>
        </div>
    </div>
</div>

{{-- 友情链接 --}}
@php
    $friendLinks = [];
    try {
        $friendLinks = \App\Apps\Friendlink\Models\FriendLink::where('status', 1)
            ->orderBy('sort', 'asc')
            ->orderBy('id', 'desc')
            ->take(10)
            ->get()
            ->toArray();
    } catch (\Exception $e) {
        $friendLinks = [];
    }
@endphp
@if(count($friendLinks) > 0)
<div class="section" style="background: var(--bg-gray); padding: 30px 0;">
    <div class="section-inner">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h3 class="section-title" style="margin: 0; font-size: 18px;">友情链接</h3>
            <a href="{{ url('/friendlinks') }}" class="more-link" style="color: var(--primary); text-decoration: none; font-size: 14px;">更多 >></a>
        </div>
        <div style="display: flex; flex-wrap: wrap; gap: 12px 24px;">
            @foreach($friendLinks as $link)
                <a href="{{ $link['url'] }}" target="_blank" rel="noopener noreferrer"
                   style="color: #666; text-decoration: none; font-size: 14px; transition: color 0.3s;"
                   onmouseover="this.style.color='var(--primary)'"
                   onmouseout="this.style.color='#666'">{{ $link['title'] }}</a>
            @endforeach
        </div>
    </div>
</div>
@endif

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
                    @if($wechatPayQr)<div class="pay-qr-panel{{ $alipayQr ? ' active' : ' active' }}" id="payQrWechat">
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
