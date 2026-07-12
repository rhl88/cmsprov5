@extends('cmspro.forum::layouts.home')

@section('title', ($user->nickname ?? $user->username) . '的个人主页 - ' . ($forumTitle ?? '社区论坛'))

@section('breadcrumb')
    <a href="{{ forum_url() }}">首页</a>
    <span>/</span>
    <a href="{{ forum_url('u/' . $user->id) }}">{{ $user->nickname ?? $user->username }}的主页</a>
@endsection

@section('content')
    <div class="forum-user-profile">
        <div class="forum-user-profile-body">
            <div class="forum-user-profile-left">
                <div class="forum-user-profile-avatar">
                    @if($user->avatar)
                        <img src="{{ $user->avatar }}" alt="{{ $user->nickname ?? $user->username }}">
                    @else
                        <span class="forum-user-avatar forum-user-avatar-xl forum-user-avatar-default">{{ mb_substr($user->nickname ?? $user->username, 0, 1) }}</span>
                    @endif
                </div>
                <div class="forum-user-profile-info">
                    <h1 class="forum-user-profile-name">{{ $user->nickname ?? $user->username }}</h1>
                    <p class="forum-user-profile-sig">{{ $user->signature ?? '这家伙很懒，什么都没留下' }}</p>
                    <p class="forum-user-profile-meta">
                        <span>注册时间：{{ $user->create_time }}</span>
                    </p>
                </div>
            </div>
            <div class="forum-user-profile-right">
                @auth
                    @if(auth()->id() != $user->id)
                        <button type="button" class="btn btn-outline btn-sm forum-follow-btn {{ $isFollowing ? 'active' : '' }}"
                                data-action="follow" data-type="user" data-id="{{ $user->id }}"><span class="follow-text">{{ $isFollowing ? '已关注' : '关注' }}</span></button>
                    @endif
                @endauth
                <div class="forum-user-profile-stats">
                    <div class="forum-user-stat">
                        <strong>{{ $topics->total() }}</strong>
                        <span>帖子</span>
                    </div>
                    <div class="forum-user-stat">
                        <strong>{{ $replyCount }}</strong>
                        <span>回复</span>
                    </div>
                    <div class="forum-user-stat">
                        <strong>{{ $totalLikeCount }}</strong>
                        <span>获赞</span>
                    </div>
                </div>
            </div>
        </div>

        @if(count($badges) > 0)
            <div class="forum-user-badges">
                <h3 class="forum-user-badges-title">🏅 勋章</h3>
                <div class="forum-user-badges-list">
                    @foreach($badges as $badge)
                        <span class="forum-badge forum-badge-user" title="{{ $badge->description ?? $badge->name }}">
                            {{ $badge->icon ?? '🏅' }} {{ $badge->name }}
                        </span>
                    @endforeach
                </div>
            </div>
        @endif

        @if($isBanned ?? false)
            <div class="forum-user-banned">
                <span class="forum-badge forum-badge-banned">🚫 已禁言</span>
                @if($banInfo ?? null)
                    <span class="forum-ban-reason">原因：{{ $banInfo->reason }}</span>
                    @if($banInfo->expired_at)
                        <span class="forum-ban-expire">到期：{{ $banInfo->expired_at }}</span>
                    @else
                        <span class="forum-ban-expire">永久禁言</span>
                    @endif
                @endif
            </div>
        @endif

        @if($isForumAdmin ?? false)
            <div class="forum-admin-user-actions">
                <span class="forum-admin-label">用户管理：</span>
                @if($isBanned ?? false)
                    <button type="button" class="forum-action-btn forum-action-admin" onclick="forumAdminUnbanUser({{ $user->id }})">🔓 解除禁言</button>
                @else
                    <button type="button" class="forum-action-btn forum-action-admin" onclick="forumAdminBanUser({{ $user->id }})">🚫 禁言</button>
                @endif
            </div>
        @endif
    </div>

    <div class="forum-section">
        <div class="forum-section-header">
            <h2 class="forum-section-title"> 帖子列表</h2>
        </div>

        @if($topics->count() > 0)
            <div class="forum-topic-list">
                @foreach($topics as $topic)
                    @include('cmspro.forum::Home._topic_item', ['topic' => $topic])
                @endforeach
            </div>
            <div class="forum-pagination">
                {{ $topics->withQueryString()->links('cmspro.forum::pagination.default') }}
            </div>
        @else
            <div class="forum-empty">该用户暂未发表帖子</div>
        @endif
    </div>
@endsection

@section('sidebar')
    <div class="forum-sidebar-block">
        <h3 class="forum-sidebar-title"> 用户统计</h3>
        <ul class="forum-sidebar-stats">
            <li><span>帖子数</span><strong>{{ $topics->total() }}</strong></li>
            <li><span>回复数</span><strong>{{ $replyCount }}</strong></li>
            <li><span>获赞数</span><strong>{{ $totalLikeCount }}</strong></li>
        </ul>
    </div>

    @if(count($badges) > 0)
        <div class="forum-sidebar-block">
            <h3 class="forum-sidebar-title">🏅 勋章墙</h3>
            <div class="forum-sidebar-badges">
                @foreach($badges as $badge)
                    <div class="forum-sidebar-badge-item" title="{{ $badge->description ?? $badge->name }}">
                        <span class="forum-sidebar-badge-icon">{{ $badge->icon ?? '🏅' }}</span>
                        <span class="forum-sidebar-badge-name">{{ $badge->name }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
@endsection
