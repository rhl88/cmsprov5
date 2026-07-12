@extends('petgarden::layouts.app')

@section('title', '学生端 - 家园共育宠物园')

@section('content')
<div class="ai-header">
    <div class="header-title">🐾 家园共育宠物园</div>
    <div class="header-user">
        <span>{{ $student ? $student->name : '同学' }}</span>
        <a href="/pet/logout" style="color:#fff;font-size:13px;">退出</a>
    </div>
</div>

<div class="ai-content">
    <div class="ai-card">
        <div class="ai-card-title">
            <span class="card-icon">👋</span> 你好，{{ $student ? $student->name : '同学' }}
        </div>
        <p style="color:var(--ai-text-light);font-size:14px;margin:0;">快来照顾你的小动物吧！</p>
    </div>

    <div class="ai-pet-card">
        <div class="ai-pet-avatar">🐶</div>
        <div class="ai-pet-name">我的宠物</div>
        <div class="ai-pet-level">Lv.1 小萌新</div>
        <div style="margin-top:16px;">
            <div style="display:flex;justify-content:space-between;font-size:13px;color:var(--ai-text-light);">
                <span>饱食度</span><span>80%</span>
            </div>
            <div class="ai-stat-bar">
                <div class="stat-fill hunger" style="width:80%;"></div>
            </div>
        </div>
        <div style="margin-top:12px;">
            <div style="display:flex;justify-content:space-between;font-size:13px;color:var(--ai-text-light);">
                <span>快乐值</span><span>60%</span>
            </div>
            <div class="ai-stat-bar">
                <div class="stat-fill happy" style="width:60%;"></div>
            </div>
        </div>
    </div>

    <div class="ai-card">
        <div class="ai-card-title">
            <span class="card-icon">⚡</span> 快捷操作
        </div>
        <div class="ai-quick-actions">
            <a class="ai-action-item" href="javascript:;">
                <div class="action-icon orange">🍖</div>
                <span class="action-name">喂食</span>
            </a>
            <a class="ai-action-item" href="javascript:;">
                <div class="action-icon teal">🎾</div>
                <span class="action-name">互动</span>
            </a>
            <a class="ai-action-item" href="javascript:;">
                <div class="action-icon red">🥚</div>
                <span class="action-name">找彩蛋</span>
            </a>
            <a class="ai-action-item" href="javascript:;">
                <div class="action-icon blue">🏅</div>
                <span class="action-name">勋章墙</span>
            </a>
        </div>
    </div>

    <div class="ai-card">
        <div class="ai-card-title">
            <span class="card-icon">🏅</span> 我的勋章
        </div>
        <p style="color:var(--ai-text-muted);font-size:14px;text-align:center;margin:20px 0;">
            {{ $student && $student->medals ? $student->medals . ' 枚' : '还没有获得勋章哦' }}
        </p>
    </div>
</div>

<div class="ai-footer">
    <div class="ai-tab-bar">
        <a class="ai-tab-item active" href="javascript:;">
            <span class="tab-icon">🏠</span>
            <span>首页</span>
        </a>
        <a class="ai-tab-item" href="javascript:;">
            <span class="tab-icon">🐾</span>
            <span>宠物</span>
        </a>
        <a class="ai-tab-item" href="javascript:;">
            <span class="tab-icon">🥚</span>
            <span>彩蛋</span>
        </a>
        <a class="ai-tab-item" href="javascript:;">
            <span class="tab-icon">👤</span>
            <span>我的</span>
        </a>
    </div>
</div>
@endsection
