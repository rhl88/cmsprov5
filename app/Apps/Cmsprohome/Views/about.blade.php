@extends('cmsprohome::layouts.home')

@section('title', '系统介绍 - CMSPRO[思普科创]')

@section('content')
@php
    $ecosystemApps = [];
    try {
        $ecosystemApps = \App\Apps\Appstore\Models\MarketApp::where('status', 1)
            ->where('review_status', 'approved')
            ->with('category')
            ->orderBy('downloads', 'desc')
            ->take(8)
            ->get();
    } catch (\Exception $e) {
        $ecosystemApps = [];
    }
@endphp

<div class="page-banner">
    <h1>系统介绍</h1>
    <p>了解 CMSPRO 的核心能力与技术优势</p>
</div>

<div class="about-section">
    <div class="section-inner">
        <div class="about-grid">
            <div class="about-content">
                <h2>关于 CMSPRO</h2>
                <p>CMSPRO 是一款基于 Laravel 框架开发的专业内容管理系统，致力于为企业和个人提供高效、安全、易用的 CMS 解决方案。系统采用应用化架构设计，核心功能与扩展功能完全分离，实现了真正的按需安装、灵活扩展。</p>
                <p>经过多年技术积累和持续迭代，CMSPRO 已形成完善的产品体系，涵盖内容管理、用户管理、权限控制、应用市场等核心模块，同时支持丰富的第三方应用扩展。</p>
            </div>
            <div class="about-image"><img src="{{ asset('apps/cmsprohome/img/admin.png') }}" alt="CMS"></div>
        </div>
    </div>
</div>

<div class="section" style="background: var(--bg-gray);">
    <div class="section-inner">
        <h2 class="section-title">架构设计</h2>
        <p class="section-subtitle">应用化架构，让每个功能独立运行、按需组合</p>
        <div class="highlights-grid">
            <div class="highlight-card">
                <div class="highlight-icon"><img src="{{ asset('apps/cmsprohome/img/icons/icon-architecture.svg') }}" alt="应用化架构"></div>
                <h3>应用化架构</h3>
                <p>每个功能模块作为独立应用运行，通过 manifest.json 声明元信息、菜单、权限和依赖关系。支持安装、启用、禁用、卸载全生命周期管理，应用间互不干扰，系统核心保持精简。</p>
            </div>
            <div class="highlight-card">
                <div class="highlight-icon"><img src="{{ asset('apps/cmsprohome/img/icons/icon-hook.svg') }}" alt="钩子扩展机制"></div>
                <h3>钩子扩展机制</h3>
                <p>内置 Action 和 Filter 两种钩子类型，应用间可松耦合交互扩展。系统在应用安装、启用、禁用、卸载等关键节点自动触发生命周期事件，无需修改核心代码即可实现功能增强。</p>
            </div>
            <div class="highlight-card">
                <div class="highlight-icon"><img src="{{ asset('apps/cmsprohome/img/icons/icon-dependency.svg') }}" alt="依赖管理"></div>
                <h3>依赖管理</h3>
                <p>应用可声明依赖关系，安装时自动校验依赖是否满足。支持路由冲突检测，防止多个应用抢占同一前台路径，确保系统稳定运行。</p>
            </div>
        </div>
    </div>
</div>

<div class="section">
    <div class="section-inner">
        <h2 class="section-title">产品特性</h2>
        <p class="section-subtitle">全面的功能覆盖，满足多样化需求</p>
        <div class="feature-list">
            <div class="feature-list-item">
                <div class="feature-list-icon"><img src="{{ asset('apps/cmsprohome/img/icons/icon-content-model.svg') }}" alt="内容模型引擎"></div>
                <div class="feature-list-text">
                    <h4>内容模型引擎</h4>
                    <p>可视化内容模型设计，自定义字段类型，灵活构建新闻、产品、案例等多种内容类型，无需编码</p>
                </div>
            </div>
            <div class="feature-list-item">
                <div class="feature-list-icon"><img src="{{ asset('apps/cmsprohome/img/icons/icon-role.svg') }}" alt="多角色权限"></div>
                <div class="feature-list-text">
                    <h4>多角色权限</h4>
                    <p>基于 RBAC 的精细权限控制，支持角色管理、菜单权限分配、数据权限隔离，满足企业级管理需求</p>
                </div>
            </div>
            <div class="feature-list-item">
                <div class="feature-list-icon"><img src="{{ asset('apps/cmsprohome/img/icons/icon-upgrade.svg') }}" alt="在线升级"></div>
                <div class="feature-list-text">
                    <h4>在线升级</h4>
                    <p>内置版本管理系统，支持在线升级、增量更新、自动备份与回滚，确保系统始终运行在最新稳定版本</p>
                </div>
            </div>
            <div class="feature-list-item">
                <div class="feature-list-icon"><img src="{{ asset('apps/cmsprohome/img/icons/icon-shield.svg') }}" alt="安全防护"></div>
                <div class="feature-list-text">
                    <h4>安全防护</h4>
                    <p>SQL注入防御、XSS过滤、CSRF保护、暴力破解防护、操作日志审计，全方位保障系统安全</p>
                </div>
            </div>
            <div class="feature-list-item">
                <div class="feature-list-icon"><img src="{{ asset('apps/cmsprohome/img/icons/icon-market.svg') }}" alt="应用市场"></div>
                <div class="feature-list-text">
                    <h4>应用市场</h4>
                    <p>丰富的应用市场生态，一键安装升级，开发者可提交应用，构建完整的 CMS 生态体系</p>
                </div>
            </div>
            <div class="feature-list-item">
                <div class="feature-list-icon"><img src="{{ asset('apps/cmsprohome/img/icons/icon-globe.svg') }}" alt="双访问模式"></div>
                <div class="feature-list-text">
                    <h4>双访问模式</h4>
                    <p>支持路径前缀和子域名绑定两种前台访问模式，灵活适配不同部署场景，路由自动冲突检测</p>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="section" style="background: var(--bg-gray);">
    <div class="section-inner">
        <h2 class="section-title">应用生态</h2>
        <p class="section-subtitle">丰富的官方应用，开箱即用</p>
        @if(count($ecosystemApps) > 0)
        <div class="hot-apps-grid">
            @foreach($ecosystemApps as $app)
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
        <div style="text-align:center;margin-top:24px;">
            <a href="{{ url('/apps') }}" class="btn btn-outline">查看全部应用</a>
        </div>
        @else
        <div class="empty-state" style="padding:40px 24px;">
            <div class="empty-icon"><img src="{{ asset('apps/cmsprohome/img/icons/icon-package.svg') }}" alt="暂无应用"></div>
            <p>暂无应用</p>
        </div>
        @endif
    </div>
</div>

<div class="section">
    <div class="section-inner">
        <h2 class="section-title">技术栈</h2>
        <p class="section-subtitle">成熟稳定的技术选型，保障系统可靠性</p>
        <div class="features-grid">
            <div class="feature-card" style="text-align: center;">
                <div class="feature-icon" style="margin: 0 auto 16px;"><img src="{{ asset('apps/cmsprohome/img/icons/icon-php.svg') }}" alt="PHP"></div>
                <h3>PHP 8.3+</h3>
                <p>利用最新 PHP 特性，类型系统更严格，性能更优异</p>
            </div>
            <div class="feature-card" style="text-align: center;">
                <div class="feature-icon" style="margin: 0 auto 16px;"><img src="{{ asset('apps/cmsprohome/img/icons/icon-laravel.svg') }}" alt="Laravel"></div>
                <h3>Laravel 11</h3>
                <p>优雅的 PHP 框架，丰富的生态，高效的开发体验</p>
            </div>
            <div class="feature-card" style="text-align: center;">
                <div class="feature-icon" style="margin: 0 auto 16px;"><img src="{{ asset('apps/cmsprohome/img/icons/icon-mysql.svg') }}" alt="MySQL"></div>
                <h3>MySQL</h3>
                <p>企业级关系型数据库，稳定可靠，性能优异</p>
            </div>
        </div>
    </div>
</div>

<div class="section" style="background: var(--bg-gray);">
    <div class="section-inner">
        <h2 class="section-title">为什么选择 CMSPRO</h2>
        <p class="section-subtitle">与同类产品相比的核心优势</p>
        <div class="feature-list">
            <div class="feature-list-item">
                <div class="feature-list-icon"><img src="{{ asset('apps/cmsprohome/img/icons/icon-target.svg') }}" alt="真正的应用化"></div>
                <div class="feature-list-text">
                    <h4>真正的应用化</h4>
                    <p>不同于简单的插件机制，CMSPRO 的每个应用拥有独立的控制器、模型、视图、迁移和路由，可独立安装卸载，互不干扰</p>
                </div>
            </div>
            <div class="feature-list-item">
                <div class="feature-list-icon"><img src="{{ asset('apps/cmsprohome/img/icons/icon-package.svg') }}" alt="一键安装升级"></div>
                <div class="feature-list-text">
                    <h4>一键安装升级</h4>
                    <p>应用市场一键安装，版本管理系统支持在线升级和增量更新，自动备份与回滚机制确保升级安全无忧</p>
                </div>
            </div>
            <div class="feature-list-item">
                <div class="feature-list-icon"><img src="{{ asset('apps/cmsprohome/img/icons/icon-developer.svg') }}" alt="开发者友好"></div>
                <div class="feature-list-text">
                    <h4>开发者友好</h4>
                    <p>标准化的应用开发规范，manifest.json 声明式配置，钩子系统松耦合扩展，开发者可快速构建和发布自己的应用</p>
                </div>
            </div>
            <div class="feature-list-item">
                <div class="feature-list-icon"><img src="{{ asset('apps/cmsprohome/img/icons/icon-enterprise.svg') }}" alt="企业级安全"></div>
                <div class="feature-list-text">
                    <h4>企业级安全</h4>
                    <p>RBAC 精细权限控制、操作日志审计、SQL注入/XSS/CSRF 防护、暴力破解防御，满足企业安全合规要求</p>
                </div>
            </div>
            <div class="feature-list-item">
                <div class="feature-list-icon"><img src="{{ asset('apps/cmsprohome/img/icons/icon-rocket.svg') }}" alt="持续迭代"></div>
                <div class="feature-list-text">
                    <h4>持续迭代</h4>
                    <p>十年技术积累，持续迭代优化，活跃的开发者社区，确保系统功能不断完善、性能持续提升</p>
                </div>
            </div>
            <div class="feature-list-item">
                <div class="feature-list-icon"><img src="{{ asset('apps/cmsprohome/img/icons/icon-crossplatform.svg') }}" alt="跨平台兼容"></div>
                <div class="feature-list-text">
                    <h4>跨平台兼容</h4>
                    <p>完整支持 Linux 和 Windows 部署环境，针对 Windows 下符号链接等兼容性问题提供降级方案，开箱即用</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
