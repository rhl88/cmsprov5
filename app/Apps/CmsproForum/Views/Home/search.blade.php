@extends('cmspro.forum::layouts.home')

@section('title', '搜索 - ' . ($forumTitle ?? '社区论坛'))

@section('breadcrumb')
    <a href="{{ forum_url() }}">首页</a>
    <span>/</span>
    <a href="{{ forum_url('search') }}">搜索</a>
@endsection

@section('content')
    <div class="forum-search-section">
        <div class="forum-search-bar">
            <form action="{{ forum_url('search') }}" method="get" class="forum-search-full">
                <div class="forum-search-input-group">
                    <input type="text" name="keyword" class="forum-search-full-input" placeholder="输入关键词搜索帖子..." value="{{ $keyword }}" required>
                    <button type="submit" class="btn btn-primary">搜索</button>
                </div>
                <div class="forum-search-filters">
                    <select name="category_id" class="forum-form-select forum-filter-select">
                        <option value="">全部版块</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}"{{ $categoryId == $cat->id ? ' selected' : '' }}>{{ $cat->name }}</option>
                            @if($cat->children && $cat->children->count() > 0)
                                @foreach($cat->children as $child)
                                    <option value="{{ $child->id }}"{{ $categoryId == $child->id ? ' selected' : '' }}>　└ {{ $child->name }}</option>
                                @endforeach
                            @endif
                        @endforeach
                    </select>
                    <select name="tag_id" class="forum-form-select forum-filter-select">
                        <option value="">全部标签</option>
                        @foreach($hotTags as $tag)
                            <option value="{{ $tag->id }}"{{ $tagId == $tag->id ? ' selected' : '' }}>{{ $tag->name }}</option>
                        @endforeach
                    </select>
                </div>
            </form>
        </div>

        @if($results !== null)
            <div class="forum-search-result-header">
                <h2 class="forum-section-title">
                    @if($keyword)
                        搜索 "{{ $keyword }}" 的结果
                    @elseif($tagName)
                        标签 "{{ $tagName }}" 筛选结果
                    @else
                        版块筛选结果
                    @endif
                </h2>
            </div>

            @if($results->count() > 0)
                <div class="forum-topic-list">
                    @foreach($results as $topic)
                        @include('cmspro.forum::Home._topic_item', ['topic' => $topic])
                    @endforeach
                </div>
                <div class="forum-pagination">
                    {{ $results->withQueryString()->links('cmspro.forum::pagination.default') }}
                </div>
            @else
                <div class="forum-empty">
                    <p>未找到相关帖子</p>
                    <p class="forum-empty-hint">试试其他关键词，或减少筛选条件</p>
                </div>
            @endif
        @else
            <div class="forum-search-hot">
                @if($hotTags->count() > 0)
                    <div class="forum-sidebar-block" style="border:none;padding:0">
                        <h3 class="forum-sidebar-title"> 热门标签</h3>
                        <div class="forum-tag-cloud">
                            @php
                                $maxCount = $hotTags->max('topic_count') ?: 1;
                                $minCount = $hotTags->min('topic_count') ?: 0;
                                $range = $maxCount - $minCount ?: 1;
                            @endphp
                            @foreach($hotTags as $tag)
                                @php
                                    $ratio = ($tag->topic_count - $minCount) / $range;
                                    $level = $ratio >= 0.8 ? 5 : ($ratio >= 0.6 ? 4 : ($ratio >= 0.4 ? 3 : ($ratio >= 0.2 ? 2 : 1)));
                                @endphp
                                <a href="{{ forum_url('search') }}?tag_id={{ $tag->id }}" class="forum-tag-cloud-item forum-tag-cloud-{{ $level }}" title="{{ $tag->name }} ({{ $tag->topic_count }}篇)">{{ $tag->name }}</a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @endif
    </div>
@endsection

@section('sidebar')
    <div class="forum-sidebar-block">
        <h3 class="forum-sidebar-title"> 热门标签</h3>
        <div class="forum-tag-cloud">
            @php
                $sbMaxCount = $hotTags->max('topic_count') ?: 1;
                $sbMinCount = $hotTags->min('topic_count') ?: 0;
                $sbRange = $sbMaxCount - $sbMinCount ?: 1;
            @endphp
            @foreach($hotTags as $tag)
                @php
                    $ratio = ($tag->topic_count - $sbMinCount) / $sbRange;
                    $level = $ratio >= 0.8 ? 5 : ($ratio >= 0.6 ? 4 : ($ratio >= 0.4 ? 3 : ($ratio >= 0.2 ? 2 : 1)));
                @endphp
                <a href="{{ forum_url('search') }}?tag_id={{ $tag->id }}" class="forum-tag-cloud-item forum-tag-cloud-{{ $level }}" title="{{ $tag->name }} ({{ $tag->topic_count }}篇)">{{ $tag->name }}</a>
            @endforeach
        </div>
    </div>

    <div class="forum-sidebar-block">
        <h3 class="forum-sidebar-title"> 搜索技巧</h3>
        <div class="forum-sidebar-tips">
            <ul>
                <li>使用关键词搜索帖子标题和内容</li>
                <li>可通过版块和标签筛选结果</li>
                <li>多个关键词用空格分隔</li>
            </ul>
        </div>
    </div>
@endsection
