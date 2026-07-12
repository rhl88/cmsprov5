@extends('cmspro.forum::layouts.home')

@section('title', $forumTitle ?? '社区论坛')

@section('breadcrumb')
    <a href="{{ forum_url() }}">首页</a>
@endsection

@section('content')
    <div class="forum-section">
        <div class="forum-tabs">
            <a href="{{ forum_url('?sort=latest') }}" class="forum-tab{{ $sort === 'latest' ? ' active' : '' }}">最新</a>
            <a href="{{ forum_url('?sort=newest') }}" class="forum-tab{{ $sort === 'newest' ? ' active' : '' }}">新贴</a>
            <a href="{{ forum_url('?sort=hot') }}" class="forum-tab{{ $sort === 'hot' ? ' active' : '' }}">热门</a>
        </div>
        @if($latestTopics->count() > 0)
            <div class="forum-topic-list">
                @foreach($latestTopics as $topic)
                    @include('cmspro.forum::Home._topic_item', ['topic' => $topic, 'isForumAdmin' => $isForumAdmin ?? false])
                @endforeach
            </div>
            <div class="forum-pagination">
                {{ $latestTopics->withQueryString()->links('cmspro.forum::pagination.default') }}
            </div>
        @else
            <div class="forum-empty">暂无帖子，快来发表第一个帖子吧！</div>
        @endif
    </div>
@endsection

@section('sidebar')
    <div class="forum-sidebar-block">
        <h3 class="forum-sidebar-title"> 论坛统计</h3>
        @if(isset($overview) && $overview)
            <ul class="forum-sidebar-stats">
                <li><span>总帖数</span><strong>{{ $overview['total_topics'] ?? 0 }}</strong></li>
                <li><span>总回复</span><strong>{{ $overview['total_replies'] ?? 0 }}</strong></li>
                <li><span>今日新帖</span><strong>{{ $overview['today_topics'] ?? 0 }}</strong></li>
                <li><span>今日回复</span><strong>{{ $overview['today_replies'] ?? 0 }}</strong></li>
                <li><span>总用户</span><strong>{{ $overview['total_users'] ?? 0 }}</strong></li>
            </ul>
        @else
            <ul class="forum-sidebar-stats">
                <li><span>总帖数</span><strong>0</strong></li>
                <li><span>总回复</span><strong>0</strong></li>
                <li><span>今日新帖</span><strong>0</strong></li>
                <li><span>今日回复</span><strong>0</strong></li>
                <li><span>总用户</span><strong>0</strong></li>
            </ul>
        @endif
    </div>
@endsection
