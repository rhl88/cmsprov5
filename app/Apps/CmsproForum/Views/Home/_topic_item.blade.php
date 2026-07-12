<div class="forum-topic-item{{ $topic->is_top ? ' forum-topic-top' : '' }}{{ $topic->is_essence ? ' forum-topic-essence' : '' }}{{ $topic->status != 1 ? ' forum-topic-pending' : '' }}">
    @if($topic->status != 1)
        <span class="forum-topic-pending-badge">审核中</span>
    @endif
    <!-- 用户头像 -->
    <div class="forum-topic-avatar">
        @if($topic->user && $topic->user->avatar)
            <img src="{{ $topic->user->avatar }}" alt="{{ $topic->user->nickname ?? $topic->user->username }}">
        @else
            <span class="forum-avatar-placeholder">{{ mb_substr($topic->user->nickname ?? $topic->user->username ?? '?', 0, 1) }}</span>
        @endif
    </div>

    <!-- 帖子信息 -->
    <div class="forum-topic-info">
        <!-- 标题行 -->
        <h3 class="forum-topic-title">
            @if($topic->is_top == 2)
                <span class="topic-title-icon">📌</span>
            @endif
            @if($topic->classification && isset($topic->category))
                <a href="{{ forum_url('c/' . $topic->category->slug) }}?classification_id={{ $topic->classification->id }}" class="forum-badge-classification">[{{ $topic->classification->name }}]</a>
            @endif
            <a href="{{ forum_url('t/' . $topic->id) }}">{{ $topic->title }}</a>
            @if($topic->is_hidden && ($isForumAdmin ?? false))
                <span class="forum-badge forum-badge-hidden">已隐藏</span>
            @endif
            @if($topic->is_top == 2)
                <span class="forum-badge forum-badge-top">全局置顶</span>
            @elseif($topic->is_top == 1)
                <span class="forum-badge forum-badge-top">置顶</span>
            @endif
            @if($topic->is_essence)
                <span class="forum-badge forum-badge-essence">精华</span>
            @endif
            @if($topic->reward_points > 0)
                <span class="forum-badge forum-badge-reward">💰</span>
            @endif
        </h3>

        <!-- 元数据行：图标 版块·作者·时间前·最新回复·回复人 -->
        <div class="forum-topic-meta">
            @if(!($hideCategory ?? false) && isset($topic->category))
                <span class="meta-cat">
                    <a href="{{ forum_url('c/' . $topic->category->slug) }}">{{ $topic->category->name }}</a>
                </span>
                <span class="meta-sep">·</span>
            @endif
            <a href="{{ forum_url('u/' . $topic->user_id) }}" class="meta-author">{{ $topic->user->nickname ?? $topic->user->username }}</a>
            <span class="meta-sep">·</span>
            <span class="meta-time">{{ forum_time_ago($topic->create_time) }}</span>
            @if($topic->ip_province)
                <span class="meta-ip" title="{{ forum_mask_ip($topic->ip_address) }}">{{ $topic->ip_province }}</span>
            @endif
            @if($topic->last_reply_time)
                <span class="meta-sep">·</span>
                <span class="meta-label">最新回复</span>
                <span class="meta-sep"></span>
                @if($topic->lastReplyUser)
                    <a href="{{ forum_url('u/' . $topic->lastReplyUser->id) }}" class="meta-reply-user">{{ $topic->lastReplyUser->nickname ?? $topic->lastReplyUser->username }}</a>
                @else
                    <span class="meta-reply-user">-</span>
                @endif
            @endif
        </div>
    </div>

    <!-- 回复数 -->
    <div class="forum-topic-stats">
        <span class="forum-stat-item" title="回复数"><em>💬</em> {{ $topic->reply_count }}</span>
    </div>
</div>
