@extends('cmspro.forum::layouts.home')

@section('title', $topic->title . ' - ' . ($forumTitle ?? '社区论坛'))

@section('breadcrumb')
    <a href="{{ forum_url() }}">首页</a>
    <span>/</span>
    <a href="{{ forum_url('c/' . $topic->category->slug) }}">{{ $topic->category->name }}</a>
    <span>/</span>
    <a href="{{ forum_url('t/' . $topic->id) }}">{{ $topic->title }}</a>
@endsection

@section('content')
    <div class="forum-topic-detail">
        @if($topic->status != 1)
            <span class="forum-topic-pending-badge">审核中</span>
        @endif
        <div class="forum-topic-detail-header">
            <h1 class="forum-topic-detail-title">
                @if($topic->is_top == 2)
                    <span class="forum-badge forum-badge-top">全局置顶</span>
                @elseif($topic->is_top == 1)
                    <span class="forum-badge forum-badge-top">置顶</span>
                @endif
                @if($topic->is_essence)
                    <span class="forum-badge forum-badge-essence">精华</span>
                @endif
                @if($topic->is_hidden && $isForumAdmin)
                    <span class="forum-badge forum-badge-hidden">已隐藏</span>
                @endif
                {{ $topic->title }}
            </h1>
            <div class="forum-topic-detail-meta">
                <a href="{{ forum_url('u/' . $topic->user_id) }}" class="forum-topic-author">
                    @if($topic->user->avatar)
                        <img src="{{ $topic->user->avatar }}" alt="" class="forum-avatar-sm">
                    @else
                        <span class="forum-user-avatar forum-user-avatar-sm forum-user-avatar-default">{{ mb_substr($topic->user->nickname ?? $topic->user->username, 0, 1) }}</span>
                    @endif
                    {{ $topic->user->nickname ?? $topic->user->username }}
                </a>
                <span class="forum-topic-cat"><a href="{{ forum_url('c/' . $topic->category->slug) }}">{{ $topic->category->name }}</a></span>
                <span class="forum-topic-time">发布于 {{ $topic->create_time }}</span>
                @if($topic->ip_province)
                    <span class="forum-topic-ip" title="{{ forum_mask_ip($topic->ip_address) }}">{{ $topic->ip_province }}{{ $topic->ip_city ? '·' . $topic->ip_city : '' }}{{ $topic->ip_isp ? ' ' . $topic->ip_isp : '' }}</span>
                @endif
                <span class="forum-topic-stat">👁 {{ $topic->view_count }}</span>
                <span class="forum-topic-stat">💬 {{ $topic->reply_count }}</span>
                @if($topic->reward_points > 0)
                    <span class="forum-badge forum-badge-reward">悬赏 {{ $topic->reward_points }} 积分</span>
                @endif
            </div>
            @if($topic->tags->count() > 0)
                <div class="forum-topic-tags">
                    @foreach($topic->tags as $tag)
                        <a href="{{ forum_url('search') }}?tag_id={{ $tag->id }}" class="forum-badge forum-badge-tag">{{ $tag->name }}</a>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="forum-topic-detail-content forum-markdown-body">
            {!! $topic->content_html !!}
        </div>

        <div class="forum-topic-detail-actions">
            <button type="button" class="forum-action-btn{{ $isLiked ? ' active' : '' }}" data-action="like" data-type="topic" data-id="{{ $topic->id }}">
                👍 <span class="like-count">{{ $topic->like_count }}</span>
            </button>
            <button type="button" class="forum-action-btn{{ $isFavorited ? ' active' : '' }}" data-action="favorite" data-id="{{ $topic->id }}">
                ⭐ <span class="favorite-count">{{ $topic->favorite_count }}</span> 收藏
            </button>
            @if($topic->status == 1)
                <button type="button" class="forum-action-btn" onclick="document.getElementById('replyForm').scrollIntoView({behavior:'smooth'})">
                    💬 回复
                </button>
            @endif
            @auth('web')
                @if($topic->status == 1 && (Auth::guard('web')->id() == $topic->user_id || ($isForumAdmin ?? false)))
                    <a href="{{ forum_url('t/' . $topic->id . '/edit') }}" class="forum-action-btn">✏️ 编辑</a>
                @endif
                <button type="button" class="forum-action-btn" data-action="report" data-type="topic" data-id="{{ $topic->id }}">🚫 举报</button>
            @endauth
            @if($isForumAdmin ?? false)
                <div class="forum-admin-actions">
                    <span class="forum-admin-label">管理：</span>
                    <button type="button" class="forum-action-btn forum-action-admin" onclick="forumAdminDeleteTopic({{ $topic->id }})">🗑️ 删除</button>
                    <button type="button" class="forum-action-btn forum-action-admin" onclick="forumAdminMoveTopic({{ $topic->id }})">📦 移动</button>
                    <button type="button" class="forum-action-btn forum-action-admin" onclick="forumAdminToggleClose({{ $topic->id }}, {{ $topic->is_closed ? 0 : 1 }})">{{ $topic->is_closed ? '🔓 开启' : '🔒 关闭' }}</button>
                    <button type="button" class="forum-action-btn forum-action-admin" onclick="forumAdminToggleTop({{ $topic->id }}, {{ $topic->is_top ? 0 : 1 }})">{{ $topic->is_top ? '📌 取消置顶' : '📌 置顶' }}</button>
                    <button type="button" class="forum-action-btn forum-action-admin" onclick="forumAdminToggleEssence({{ $topic->id }}, {{ $topic->is_essence ? 0 : 1 }})">{{ $topic->is_essence ? '💎 取消加精' : '💎 加精' }}</button>
                    <button type="button" class="forum-action-btn forum-action-admin" onclick="forumAdminToggleHidden({{ $topic->id }}, {{ $topic->is_hidden ? 0 : 1 }})">{{ $topic->is_hidden ? '👁️ 取消隐藏' : '🙈 隐藏' }}</button>
                </div>
            @endif
        </div>
    </div>

    <div class="forum-replies-section">
        <div class="forum-section-header">
            <h2 class="forum-section-title">💬 回复 ({{ $topic->reply_count }})</h2>
        </div>

        @if($replies->count() > 0)
            <div class="forum-reply-list">
                @foreach($replies as $index => $reply)
                    <div class="forum-reply-item{{ $reply->is_best ? ' forum-reply-best' : '' }}{{ $reply->status != 1 ? ' forum-reply-pending' : '' }}" id="reply-{{ $reply->id }}">
                        @if($reply->is_best)
                            <span class="forum-best-icon">✔</span>
                        @endif
                        @if($reply->status != 1)
                            <span class="forum-pending-badge">审核中</span>
                        @endif
                        <div class="forum-reply-floor">
                            <span class="forum-floor-num">{{ $replies->firstItem() + $index }}</span>
                        </div>
                        <div class="forum-reply-avatar">
                            @if($reply->user->avatar)
                                <img src="{{ $reply->user->avatar }}" alt="" class="forum-avatar-md">
                            @else
                                <span class="forum-user-avatar forum-user-avatar-md forum-user-avatar-default">{{ mb_substr($reply->user->nickname ?? $reply->user->username, 0, 1) }}</span>
                            @endif
                        </div>
                        <div class="forum-reply-body">
                            <div class="forum-reply-header">
                                <a href="{{ forum_url('u/' . $reply->user_id) }}" class="forum-reply-author">{{ $reply->user->nickname ?? $reply->user->username }}</a>
                                <span class="forum-reply-time">{{ $reply->create_time }}</span>
                                @if($reply->ip_province)
                                    <span class="forum-reply-ip" title="{{ forum_mask_ip($reply->ip_address) }}">{{ $reply->ip_province }}{{ $reply->ip_city ? '·' . $reply->ip_city : '' }}</span>
                                @endif
                            </div>
                            <div class="forum-reply-content forum-markdown-body" data-raw="{{ $reply->content }}">
                                {!! $reply->content_html !!}
                            </div>
                            <div class="forum-reply-actions">
                                <button type="button" class="forum-reply-action-btn" data-action="like" data-type="reply" data-id="{{ $reply->id }}">
                                    👍 <span class="like-count">{{ $reply->like_count }}</span>
                                </button>
                                @auth('web')
                                    @if($topic->status == 1)
                                        @if($topic->is_closed)
                                            <button type="button" class="forum-reply-action-btn forum-btn-disabled" disabled>💬 回复</button>
                                        @else
                                            <button type="button" class="forum-reply-action-btn" onclick="showSubReplyForm({{ $reply->id }}, {{ $reply->user_id }})">💬 回复</button>
                                        @endif
                                    @endif
                                    <button type="button" class="forum-reply-action-btn" data-action="report" data-type="reply" data-id="{{ $reply->id }}">🚫 举报</button>
                                    @if($reply->status == 1 && Auth::guard('web')->id() == $reply->user_id)
                                        <button type="button" class="forum-reply-action-btn" data-action="edit-reply" data-id="{{ $reply->id }}">✏️ 编辑</button>
                                    @endif
                                @endauth
                                @auth('web')
                                    @if($topic->reward_points > 0 && Auth::guard('web')->id() == $topic->user_id && !$topic->replies()->where('is_best', 1)->exists())
                                        <button type="button" class="forum-reply-action-btn forum-btn-accept" onclick="forumAcceptBestReply({{ $topic->id }}, {{ $reply->id }})">✔ 采纳</button>
                                    @endif
                                @endauth
                            </div>

                            @if($reply->children && $reply->children->count() > 0)
                                <div class="forum-sub-replies" id="sub-replies-{{ $reply->id }}" data-parent-id="{{ $reply->id }}">
                                    <div class="forum-sub-reply-list">
                                    @foreach($reply->children as $subReply)
                                        <div class="forum-sub-reply-item" id="reply-{{ $subReply->id }}">
                                            <div class="forum-sub-reply-avatar">
                                                @if($subReply->user->avatar)
                                                    <img src="{{ $subReply->user->avatar }}" alt="" class="forum-avatar-sm">
                                                @else
                                                    <span class="forum-user-avatar forum-user-avatar-sm forum-user-avatar-default">{{ mb_substr($subReply->user->nickname ?? $subReply->user->username, 0, 1) }}</span>
                                                @endif
                                            </div>
                                            <div class="forum-sub-reply-body">
                                                @if($subReply->parent && $subReply->parent_id != 0)
                                                    <div class="forum-sub-reply-quote">
                                                        回复 <a href="{{ forum_url('u/' . $subReply->parent->user_id) }}" class="forum-sub-reply-quote-author">@ {{ $subReply->parent->user->nickname ?? $subReply->parent->user->username }}</a>：
                                                        <span class="forum-sub-reply-quote-content">{{ \Illuminate\Support\Str::limit(strip_tags($subReply->parent->content_html ?? ''), 80) }}</span>
                                                    </div>
                                                @endif
                                                <a href="{{ forum_url('u/' . $subReply->user_id) }}" class="forum-sub-reply-author">{{ $subReply->user->nickname ?? $subReply->user->username }}</a>
                                                <span class="forum-sub-reply-time">{{ $subReply->create_time }}</span>
                                                @if($subReply->ip_province)
                                                    <span class="forum-sub-reply-ip" title="{{ forum_mask_ip($subReply->ip_address) }}">{{ $subReply->ip_province }}</span>
                                                @endif
                                                <div class="forum-sub-reply-content forum-markdown-body">{!! $subReply->content_html !!}</div>
                                                <div class="forum-reply-actions">
                                                    <button type="button" class="forum-reply-action-btn" data-action="like" data-type="reply" data-id="{{ $subReply->id }}">
                                                        👍 <span class="like-count">{{ $subReply->like_count }}</span>
                                                    </button>
                                                    @auth('web')
                                                        @if($topic->status == 1)
                                                            @if($topic->is_closed)
                                                                <button type="button" class="forum-reply-action-btn forum-btn-disabled" disabled>💬 回复</button>
                                                            @else
                                                                <button type="button" class="forum-reply-action-btn" onclick="showSubReplyForm({{ $reply->id }}, {{ $subReply->user_id }})">💬 回复</button>
                                                            @endif
                                                        @endif
                                                    @endauth
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                    </div>
                                    @if($reply->children->count() > ($subRepliesPerPage ?? 10))
                                        <div class="forum-sub-reply-more">
                                            <a href="javascript:void(0)" onclick="Forum.loadSubReplies({{ $reply->id }}, 2)">查看更多回复</a>
                                        </div>
                                    @endif
                                </div>
                            @endif

                            <div class="forum-sub-reply-form-wrap" id="subReplyForm-{{ $reply->id }}" style="display:none">
                                <form action="/api/forum/topics/{{ $topic->id }}/replies" method="post" class="forum-sub-reply-form" onsubmit="return submitSubReply(event, this)">
                                    @csrf
                                    <input type="hidden" name="parent_id" value="{{ $reply->id }}">
                                    <textarea name="content" class="forum-reply-textarea forum-sub-reply-textarea" rows="2" placeholder="回复 {{ $reply->user->nickname ?? $reply->user->username }}..." required></textarea>
                                    <div class="forum-sub-reply-form-actions">
                                        <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('subReplyForm-{{ $reply->id }}').style.display='none'">取消</button>
                                        <button type="submit" class="btn btn-primary btn-sm">回复</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="forum-pagination">
                {{ $replies->withQueryString()->links('cmspro.forum::pagination.default') }}
            </div>
        @else
            <div class="forum-empty">暂无回复，快来发表第一个回复吧！</div>
        @endif
    </div>

    @auth('web')
        <div class="forum-reply-form-section" id="replyForm">
            <div class="forum-section-header">
                <h2 class="forum-section-title"> 发表回复</h2>
            </div>
            @if($topic->status != 1)
                <div class="forum-reply-closed">
                    <p>帖子审核中，暂不允许回复</p>
                </div>
            @elseif($topic->is_closed)
                <div class="forum-reply-closed">
                    <p>该帖子已关闭，暂不允许回复</p>
                </div>
            @else
            <form action="/api/forum/topics/{{ $topic->id }}/replies" method="post" class="forum-reply-form" onsubmit="return submitReply(event, this)">
                @csrf
                <input type="hidden" name="parent_id" value="0">
                <textarea name="content" id="replyContent" rows="5" placeholder="支持 Markdown 语法，写下你的回复..."></textarea>
                <div class="forum-reply-form-actions">
                    <button type="submit" class="btn btn-primary">发表回复</button>
                </div>
            </form>
            @endif
        </div>
    @else
        <div class="forum-reply-login">
            <p>请先 <a href="{{ forum_url('login') }}?redirect={{ urlencode(request()->fullUrl()) }}">登录</a> 后再回复</p>
        </div>
    @endauth
@endsection

@section('sidebar')
    <div class="forum-sidebar-block forum-sidebar-collapsed">
        <h3 class="forum-sidebar-title" onclick="Forum.toggleSidebarBlock(this)"> 帖子信息<span class="forum-sidebar-toggle">›</span></h3>
        <ul class="forum-sidebar-stats">
            <li><span>浏览</span><strong>{{ $topic->view_count }}</strong></li>
            <li><span>回复</span><strong>{{ $topic->reply_count }}</strong></li>
            <li><span>点赞</span><strong>{{ $topic->like_count }}</strong></li>
            <li><span>收藏</span><strong>{{ $topic->favorite_count }}</strong></li>
        </ul>
    </div>

    <div class="forum-sidebar-block" id="forumTocBlock">
        <h3 class="forum-sidebar-title" onclick="Forum.toggleSidebarBlock(this)"> 文章目录<span class="forum-sidebar-toggle">›</span></h3>
        <ul class="forum-toc-list" id="forumTocList"></ul>
    </div>

    @if($relatedTopics->count() > 0)
        <div class="forum-sidebar-block">
            <h3 class="forum-sidebar-title" onclick="Forum.toggleSidebarBlock(this)"> 相关帖子<span class="forum-sidebar-toggle">›</span></h3>
            <ul class="forum-sidebar-topics">
                @foreach($relatedTopics as $related)
                    <li>
                        <a href="{{ forum_url('t/' . $related->id) }}">{{ $related->title }}</a>
                        <span class="forum-sidebar-topic-stat">👁 {{ $related->view_count }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
@endsection

@section('script')
<script>
var forumBaseUrl = '{{ forum_url() }}';
// 初始化代码高亮
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.forum-markdown-body pre code').forEach(function(block) {
        hljs.highlightElement(block);
    });
});

// 初始化回复编辑器
var replyEditor = null;
document.addEventListener('DOMContentLoaded', function() {
    var replyEl = document.getElementById('replyContent');
    if (replyEl) {
        replyEditor = new EasyMDE({
            element: replyEl,
            spellChecker: false,
            autosave: { enabled: false },
            minHeight: '100px',
            maxHeight: '150px',
            toolbar: [
                { name: 'bold', action: EasyMDE.toggleBold, className: 'fa fa-bold', title: '加粗' },
                { name: 'italic', action: EasyMDE.toggleItalic, className: 'fa fa-italic', title: '斜体' },
                { name: 'strikethrough', action: EasyMDE.toggleStrikethrough, className: 'fa fa-strikethrough', title: '删除线' },
                '|',
                { name: 'quote', action: EasyMDE.toggleBlockquote, className: 'fa fa-quote-left', title: '引用' },
                { name: 'unordered-list', action: EasyMDE.toggleUnorderedList, className: 'fa fa-list-ul', title: '无序列表' },
                { name: 'ordered-list', action: EasyMDE.toggleOrderedList, className: 'fa fa-list-ol', title: '有序列表' },
                '|',
                { name: 'link', action: EasyMDE.drawLink, className: 'fa fa-link', title: '插入链接' },
                { name: 'code', action: EasyMDE.toggleCodeBlock, className: 'fa fa-code', title: '插入代码' },
                '|',
                {
                    name: 'emoji',
                    action: function(editor) {
                        var btn = editor.element.parentElement.querySelector('.forum-emoji-trigger');
                        if (btn) ForumEmoji.toggle(btn, editor);
                    },
                    className: 'fa fa-smile-o forum-emoji-trigger',
                    title: '表情'
                },
                '|',
                { name: 'preview', action: EasyMDE.togglePreview, className: 'fa fa-eye no-disable', title: '预览模式' },
                { name: 'fullscreen', action: EasyMDE.toggleFullScreen, className: 'fa fa-arrows-alt no-disable no-mobile', title: '全屏模式' }
            ],
            status: false,
            placeholder: '支持 Markdown 语法，写下你的回复...',
            previewRender: function(plainText) {
                return EasyMDE.prototype.markdown(plainText);
            }
        });
    }
});

function showSubReplyForm(parentId, toUserId) {
    var wrap = document.getElementById('subReplyForm-' + parentId);
    if (wrap) {
        wrap.style.display = wrap.style.display === 'none' ? 'block' : 'none';
        if (wrap.style.display === 'block') {
            wrap.querySelector('textarea').focus();
        }
    }
}

function submitReply(event, form) {
    event.preventDefault();
    var btn = form.querySelector('button[type="submit"]');
    btn.disabled = true;
    btn.textContent = '提交中...';

    // 从 EasyMDE 编辑器获取内容
    var content = replyEditor ? replyEditor.value() : form.querySelector('[name="content"]').value;

    fetch(form.action, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            content: content,
            parent_id: 0
        })
    }).then(function(res) {
        if (res.status === 401) {
            Forum.showToast('请先登录后再回复', 'warning');
            var baseUrl = (window.FORUM_CONFIG && window.FORUM_CONFIG.baseUrl) || '/forum';
            var currentUrl = window.location.pathname + window.location.search;
            setTimeout(function() {
                window.location.href = baseUrl + '/login?redirect=' + encodeURIComponent(currentUrl);
            }, 1500);
            throw new Error('unauthorized');
        }
        return res.json();
    }).then(function(data) {
        if (data.code === 0) {
            window.location.reload();
        } else {
            Forum.showToast(data.message || '回复失败', 'danger');
            btn.disabled = false;
            btn.textContent = '发表回复';
        }
    }).catch(function(e) {
        if (e.message !== 'unauthorized') {
            Forum.showToast('网络错误，请重试', 'danger');
        }
        btn.disabled = false;
        btn.textContent = '发表回复';
    });
    return false;
}

function submitSubReply(event, form) {
    event.preventDefault();
    var btn = form.querySelector('button[type="submit"]');
    btn.disabled = true;
    btn.textContent = '提交中...';

    var formData = new FormData(form);
    var data = {};
    formData.forEach(function(value, key) { data[key] = value; });

    fetch(form.action, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        },
        body: JSON.stringify(data)
    }).then(function(res) {
        if (res.status === 401) {
            Forum.showToast('请先登录后再回复', 'warning');
            var baseUrl = (window.FORUM_CONFIG && window.FORUM_CONFIG.baseUrl) || '/forum';
            var currentUrl = window.location.pathname + window.location.search;
            setTimeout(function() {
                window.location.href = baseUrl + '/login?redirect=' + encodeURIComponent(currentUrl);
            }, 1500);
            throw new Error('unauthorized');
        }
        return res.json();
    })
    .then(function(data) {
        if (data.code === 0) {
            window.location.reload();
        } else {
            Forum.showToast(data.message || '回复失败', 'danger');
            btn.disabled = false;
            btn.textContent = '回复';
        }
    }).catch(function(e) {
        if (e.message !== 'unauthorized') {
            Forum.showToast('网络错误，请重试', 'danger');
        }
        btn.disabled = false;
        btn.textContent = '回复';
    });
    return false;
}

// ========== 前台管理员操作 ==========

function forumAdminDeleteTopic(topicId) {
    Forum.showConfirm({
        title: '确认删除',
        message: '确定删除此帖子？此操作不可恢复。',
        confirmText: '删除',
        danger: true,
        onConfirm: function() {
            fetch('/api/forum/admin/topics/' + topicId, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                }
            }).then(function(res) { return res.json(); })
            .then(function(data) {
                if (data.code === 0) { window.location.href = forumBaseUrl; }
                else { Forum.showToast(data.message || '删除失败', 'danger'); }
            }).catch(function() { Forum.showToast('网络错误，请重试', 'danger'); });
        }
    });
}

function forumAdminMoveTopic(topicId) {
    // 从页面获取版块列表（含 parent_id 用于构建树结构）
    @php
        $moveCategories = \App\Apps\CmsproForum\Models\Category::where('status', 1)->orderBy('sort')->get(['id', 'name', 'parent_id']);
    @endphp
    var categories = @json($forumCategories ?? $moveCategories);
    var currentCategoryId = {{ $topic->category_id ?? 0 }};

    // 构建树形结构
    var catMap = {};
    var roots = [];
    categories.forEach(function(cat) { catMap[cat.id] = cat; cat.children = []; });
    categories.forEach(function(cat) {
        if (cat.parent_id && catMap[cat.parent_id]) {
            catMap[cat.parent_id].children.push(cat);
        } else {
            roots.push(cat);
        }
    });

    // 渲染树形选项
    function renderOptions(nodes, depth) {
        var result = '';
        nodes.forEach(function(cat) {
            var prefix = '';
            for (var i = 0; i < depth; i++) prefix += '\u3000'; // 全角空格缩进
            if (depth > 0) prefix += '└ ';
            var disabled = (cat.id === currentCategoryId) ? ' disabled' : '';
            result += '<option value="' + cat.id + '"' + disabled + '>' + prefix + Forum.escapeHtml(cat.name) + '</option>';
            if (cat.children.length > 0) {
                result += renderOptions(cat.children, depth + 1);
            }
        });
        return result;
    }

    var html = '<div class="forum-modal" id="forumMoveModal">';
    html += '<div class="forum-modal-overlay"></div>';
    html += '<div class="forum-modal-content forum-modal-sm">';
    html += '<div class="forum-modal-header"><h3>移动帖子</h3><button class="forum-modal-close" onclick="Forum.closeModal(\'forumMoveModal\')">&times;</button></div>';
    html += '<div class="forum-modal-body">';
    html += '<div class="form-group"><label>选择目标版块</label>';
    html += '<select id="moveTargetCategory" class="forum-form-select">';
    html += renderOptions(roots, 0);
    html += '</select></div>';
    html += '</div>';
    html += '<div class="forum-modal-footer">';
    html += '<button class="forum-btn forum-btn-secondary" onclick="Forum.closeModal(\'forumMoveModal\')">取消</button>';
    html += '<button class="forum-btn forum-btn-primary" onclick="forumAdminDoMove(' + topicId + ')">确定移动</button>';
    html += '</div></div></div>';

    var container = document.createElement('div');
    container.innerHTML = html;
    document.body.appendChild(container.firstElementChild);

    document.querySelector('#forumMoveModal .forum-modal-overlay').addEventListener('click', function() {
        Forum.closeModal('forumMoveModal');
    });
}

function forumAdminDoMove(topicId) {
    var categoryId = document.getElementById('moveTargetCategory').value;
    if (!categoryId) { Forum.showToast('请选择目标版块', 'warning'); return; }

    Forum.closeModal('forumMoveModal');
    fetch('/api/forum/admin/topics/' + topicId + '/move', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        },
        body: JSON.stringify({ category_id: parseInt(categoryId) })
    }).then(function(res) { return res.json(); })
    .then(function(data) {
        if (data.code === 0) { window.location.reload(); }
        else { Forum.showToast(data.message || '移动失败', 'danger'); }
    }).catch(function() { Forum.showToast('网络错误，请重试', 'danger'); });
}

function forumAdminToggleClose(topicId) {
    fetch('/api/forum/admin/topics/' + topicId + '/close', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        }
    }).then(function(res) { return res.json(); })
    .then(function(data) {
        if (data.code === 0) { window.location.reload(); }
        else { Forum.showToast(data.message || '操作失败', 'danger'); }
    }).catch(function() { Forum.showToast('网络错误，请重试', 'danger'); });
}

function forumAdminToggleTop(topicId, level) {
    fetch('/api/forum/admin/topics/' + topicId + '/top', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        },
        body: JSON.stringify({ level: level })
    }).then(function(res) { return res.json(); })
    .then(function(data) {
        if (data.code === 0) { window.location.reload(); }
        else { Forum.showToast(data.message || '操作失败', 'danger'); }
    }).catch(function() { Forum.showToast('网络错误，请重试', 'danger'); });
}

function forumAdminToggleEssence(topicId) {
    fetch('/api/forum/admin/topics/' + topicId + '/essence', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        }
    }).then(function(res) { return res.json(); })
    .then(function(data) {
        if (data.code === 0) { window.location.reload(); }
        else { Forum.showToast(data.message || '操作失败', 'danger'); }
    }).catch(function() { Forum.showToast('网络错误，请重试', 'danger'); });
}

function forumAdminToggleHidden(topicId) {
    fetch('/api/forum/admin/topics/' + topicId + '/hide', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        }
    }).then(function(res) { return res.json(); })
    .then(function(data) {
        if (data.code === 0) { window.location.reload(); }
        else { Forum.showToast(data.message || '操作失败', 'danger'); }
    }).catch(function() { Forum.showToast('网络错误，请重试', 'danger'); });
}

function forumAdminBanUser(userId) {
    var html = '<div class="forum-modal" id="forumBanModal">';
    html += '<div class="forum-modal-overlay"></div>';
    html += '<div class="forum-modal-content forum-modal-sm">';
    html += '<div class="forum-modal-header"><h3>禁言用户</h3><button class="forum-modal-close" onclick="Forum.closeModal(\'forumBanModal\')">&times;</button></div>';
    html += '<div class="forum-modal-body">';
    html += '<div class="form-group"><label>禁言原因</label>';
    html += '<input type="text" id="banReason" class="forum-form-input" placeholder="请输入禁言原因" maxlength="500"></div>';
    html += '<div class="form-group"><label>禁言天数</label>';
    html += '<input type="number" id="banDays" class="forum-form-input" placeholder="留空表示永久" min="1"></div>';
    html += '</div>';
    html += '<div class="forum-modal-footer">';
    html += '<button class="forum-btn forum-btn-secondary" onclick="Forum.closeModal(\'forumBanModal\')">取消</button>';
    html += '<button class="forum-btn forum-btn-danger" onclick="forumAdminDoBan(' + userId + ')">确定禁言</button>';
    html += '</div></div></div>';

    var container = document.createElement('div');
    container.innerHTML = html;
    document.body.appendChild(container.firstElementChild);

    document.querySelector('#forumBanModal .forum-modal-overlay').addEventListener('click', function() {
        Forum.closeModal('forumBanModal');
    });
}

function forumAdminDoBan(userId) {
    var reason = document.getElementById('banReason').value.trim();
    if (!reason) { Forum.showToast('请输入禁言原因', 'warning'); return; }
    var days = document.getElementById('banDays').value;
    var body = { reason: reason };
    if (days && parseInt(days) > 0) {
        var expiredAt = new Date();
        expiredAt.setDate(expiredAt.getDate() + parseInt(days));
        body.expired_at = expiredAt.toISOString();
    }
    Forum.closeModal('forumBanModal');
    fetch('/api/forum/admin/users/' + userId + '/ban', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Accept': 'application/json'
        },
        body: JSON.stringify(body)
    }).then(function(res) { return res.json(); })
    .then(function(data) {
        if (data.code === 0) { window.location.reload(); }
        else { Forum.showToast(data.message || '禁言失败', 'danger'); }
    }).catch(function() { Forum.showToast('网络错误，请重试', 'danger'); });
}

function forumAdminUnbanUser(userId) {
    Forum.showConfirm({
        title: '解除禁言',
        message: '确定解除此用户的禁言？',
        confirmText: '解除禁言',
        onConfirm: function() {
            fetch('/api/forum/admin/users/' + userId + '/unban', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                }
            }).then(function(res) { return res.json(); })
            .then(function(data) {
                if (data.code === 0) { window.location.reload(); }
                else { Forum.showToast(data.message || '解除禁言失败', 'danger'); }
            }).catch(function() { Forum.showToast('网络错误，请重试', 'danger'); });
        }
    });
}

function forumAcceptBestReply(topicId, replyId) {
    Forum.showConfirm({
        title: '采纳最佳回复',
        message: '确定采纳此回复为最佳回复？',
        confirmText: '采纳',
        onConfirm: function() {
            fetch('/api/forum/topics/' + topicId + '/best-reply/' + replyId, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                }
            }).then(function(res) { return res.json(); })
            .then(function(data) {
                if (data.code === 0) { window.location.reload(); }
                else { Forum.showToast(data.message || '操作失败', 'danger'); }
            }).catch(function() { Forum.showToast('网络错误，请重试', 'danger'); });
        }
    });
}
</script>
@endsection
