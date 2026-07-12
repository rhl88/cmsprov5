@extends('cmspro.forum::layouts.home')

@section('title', $category->name . ' - ' . ($forumTitle ?? '社区论坛'))

@section('breadcrumb')
    <a href="{{ forum_url() }}">首页</a>
    <span>/</span>
    <a href="{{ forum_url('c/' . $category->slug) }}">{{ $category->name }}</a>
@endsection

@section('content')
    <div class="forum-category-header">
        <div class="forum-category-info">
            <h1 class="forum-category-name">{{ $category->name }}</h1>
            <p class="forum-category-desc">{{ $category->description }}</p>
        </div>
        <div class="forum-category-stats">
            <div class="forum-category-stat">
                <strong>{{ $category->topic_count ?? 0 }}</strong>
                <span>帖子</span>
            </div>
            <div class="forum-category-stat">
                <strong>{{ $category->reply_count ?? 0 }}</strong>
                <span>回复</span>
            </div>
        </div>
        <div class="forum-category-actions">
            @auth
            <button type="button" class="btn btn-outline btn-sm forum-follow-btn {{ $isFollowing ? 'active' : '' }}"
                    data-action="follow" data-type="category" data-id="{{ $category->id }}"><span class="follow-text">{{ $isFollowing ? '已关注' : '关注' }}</span></button>
            <a href="{{ forum_url('create') }}?category_id={{ $category->id }}" class="btn btn-primary btn-sm">发帖</a>
            @endauth
        </div>
    </div>

    @if($children->count() > 0)
        <div class="forum-sub-categories">
            <span class="forum-sub-label">子版块：</span>
            @foreach($children as $child)
                <a href="{{ forum_url('c/' . $child->slug) }}" class="forum-sub-link">{{ $child->name }}</a>
            @endforeach
        </div>
    @endif

    <div class="forum-section">
        <div class="forum-section-header">
        @if($classifications->count() > 0)
            <div class="forum-classification-tabs">
                <a href="{{ forum_url('c/' . $category->slug) }}?sort={{ $sort }}" class="forum-classification-tab{{ ! $classificationId ? ' active' : '' }}">全部</a>
                @foreach($classifications as $cls)
                    <a href="{{ forum_url('c/' . $category->slug) }}?sort={{ $sort }}&classification_id={{ $cls->id }}" class="forum-classification-tab{{ $classificationId == $cls->id ? ' active' : '' }}">{{ $cls->name }}</a>
                @endforeach
            </div>
        @else
            <h2 class="forum-section-title">帖子列表</h2>
        @endif
            <div class="forum-sort-options">
                <a href="{{ forum_url('c/' . $category->slug) }}?sort=latest{{ $classificationId ? '&classification_id=' . $classificationId : '' }}" class="forum-sort-link{{ $sort === 'latest' ? ' active' : '' }}">最新</a>
                <a href="{{ forum_url('c/' . $category->slug) }}?sort=hot{{ $classificationId ? '&classification_id=' . $classificationId : '' }}" class="forum-sort-link{{ $sort === 'hot' ? ' active' : '' }}">热门</a>
            </div>
        </div>

        @if($topTopics->count() > 0)
            <div class="forum-topic-list">
                @foreach($topTopics as $topic)
                    @include('cmspro.forum::Home._topic_item', ['topic' => $topic, 'hideCategory' => true, 'isForumAdmin' => $isForumAdmin ?? false])
                @endforeach
            </div>
        @endif

        @if($topics->count() > 0)
            <div class="forum-topic-list">
                @foreach($topics as $topic)
                    @include('cmspro.forum::Home._topic_item', ['topic' => $topic, 'hideCategory' => true, 'isForumAdmin' => $isForumAdmin ?? false])
                @endforeach
            </div>
            <div class="forum-pagination">
                {{ $topics->withQueryString()->links('cmspro.forum::pagination.default') }}
            </div>
        @elseif($topTopics->count() === 0)
            <div class="forum-empty">该版块暂无帖子，快来发表第一个帖子吧！</div>
        @endif
    </div>
@endsection

@section('sidebar')
    <div class="forum-sidebar-block">
        <h3 class="forum-sidebar-title"> 版块信息</h3>
        <div class="forum-sidebar-category-info">
            <p>{{ $category->description }}</p>
            <ul class="forum-sidebar-stats">
                <li><span>帖子数</span><strong>{{ $category->topic_count ?? 0 }}</strong></li>
                <li><span>回复数</span><strong>{{ $category->reply_count ?? 0 }}</strong></li>
            </ul>
        </div>
    </div>

    @if($children->count() > 0)
        <div class="forum-sidebar-block">
            <h3 class="forum-sidebar-title">📂 子版块</h3>
            <ul class="forum-sidebar-categories">
                @foreach($children as $child)
                    <li>
                        <a href="{{ forum_url('c/' . $child->slug) }}">{{ $child->name }}</a>
                        <span class="forum-sidebar-cat-count">{{ $child->topic_count ?? 0 }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
@endsection
