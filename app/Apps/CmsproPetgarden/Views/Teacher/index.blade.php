@extends('petgarden::layouts.app')

@section('title', '老师端 - 家园共育宠物园')

@section('content')
<div class="ai-header">
    <div class="header-title">🐾 家园共育宠物园</div>
    <div class="header-user">
        <span>{{ $teacher ? $teacher->name : '老师' }}</span>
        <a href="/pet/logout" style="color:#fff;font-size:13px;">退出</a>
    </div>
</div>

<div class="ai-content">
    <div class="ai-card">
        <div class="ai-card-title">
            <span class="card-icon">👋</span> 欢迎回来，{{ $teacher ? $teacher->name : '老师' }}
        </div>
        <p style="color:var(--ai-text-light);font-size:14px;margin:0;">今天也要和小朋友们一起照顾小动物哦！</p>
    </div>

    <div class="ai-card">
        <div class="ai-card-title">
            <span class="card-icon">⚡</span> 快捷操作
        </div>
        <div class="ai-quick-actions">
            <a class="ai-action-item" href="javascript:;">
                <div class="action-icon orange">📋</div>
                <span class="action-name">班级管理</span>
            </a>
            <a class="ai-action-item" href="javascript:;">
                <div class="action-icon teal">🐾</div>
                <span class="action-name">宠物管理</span>
            </a>
            <a class="ai-action-item" href="javascript:;">
                <div class="action-icon red">🥚</div>
                <span class="action-name">彩蛋管理</span>
            </a>
            <a class="ai-action-item" href="javascript:;">
                <div class="action-icon blue">📊</div>
                <span class="action-name">数据统计</span>
            </a>
        </div>
    </div>

    <div class="ai-card">
        <div class="ai-card-title">
            <span class="card-icon">📢</span> 班级动态
        </div>
        <p style="color:var(--ai-text-muted);font-size:14px;text-align:center;margin:20px 0;">暂无动态</p>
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
            <span class="tab-icon">💬</span>
            <span>消息</span>
        </a>
        <a class="ai-tab-item" href="javascript:;">
            <span class="tab-icon">👤</span>
            <span>我的</span>
        </a>
    </div>
</div>
@endsection
