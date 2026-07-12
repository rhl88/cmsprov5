@extends('cmspro.forum::layouts.home')

@section('title', '编辑帖子 - ' . ($forumTitle ?? '社区论坛'))

@section('breadcrumb')
    <a href="{{ forum_url() }}">首页</a>
    <span>/</span>
    <a href="{{ forum_url('t/' . $topic->id) }}">{{ $topic->title }}</a>
    <span>/</span>
    <a href="{{ forum_url('t/' . $topic->id . '/edit') }}">编辑</a>
@endsection

@section('content')
    <div class="forum-form-section">
        <div class="forum-section-header">
            <h2 class="forum-section-title">✏️ 编辑帖子</h2>
        </div>

        @if($errors->any())
            <div class="forum-alert forum-alert-error">
                @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
                <button type="button" class="forum-alert-close" onclick="this.parentElement.remove()">×</button>
            </div>
        @endif

        <form action="{{ forum_url('t/' . $topic->id) }}" method="post" class="forum-form" id="editTopicForm">
            @csrf
            @method('PUT')

            <input type="hidden" name="category_id" value="{{ $topic->category_id }}">

            <!-- 版块分类（动态加载，仅当版块有分类时显示，与标题同行） -->
            <div class="forum-form-group" id="classification-group" style="display: none;">
                <div class="forum-form-header">
                    <label class="forum-form-label">标题 <span class="forum-required">*</span></label>
                    <span class="forum-form-hint">不超过200字</span>
                </div>
                <div style="display: flex; gap: 12px; align-items: center;">
                    <select name="classification_id" id="classification_id" class="forum-form-select" style="width: 160px; flex-shrink: 0;">
                        <option value="">不选择分类</option>
                    </select>
                    <input type="text" name="title" id="title" class="forum-form-input" value="{{ old('title', $topic->title) }}" placeholder="请输入帖子标题" maxlength="200" disabled style="flex: 1; min-width: 0;">
                </div>
            </div>

            <!-- 无分类时标题单独一行 -->
            <div class="forum-form-group" id="title-group">
                <div class="forum-form-header">
                    <label class="forum-form-label" for="title">标题 <span class="forum-required">*</span></label>
                    <span class="forum-form-hint">不超过200字</span>
                </div>
                <input type="text" name="title" id="title-fallback" class="forum-form-input" value="{{ old('title', $topic->title) }}" placeholder="请输入帖子标题" maxlength="200" required>
            </div>

            <div class="forum-form-group">
                <label class="forum-form-label" for="content">内容 <span class="forum-required">*</span></label>
                <textarea name="content" id="content" rows="12" placeholder="支持 Markdown 语法，请输入帖子内容...">{{ old('content', $topic->content) }}</textarea>
            </div>

            <div class="forum-form-group">
                <div class="forum-form-header">
                    <label class="forum-form-label">标签</label>
                    <span class="forum-form-hint">回车添加，最多5个</span>
                </div>
                <div class="forum-tag-input-wrap" id="tagInputWrap">
                    <div class="forum-tag-input-box" id="tagInputBox">
                        <span class="forum-tag-input-tags" id="tagInputTags"></span>
                        <input type="text" class="forum-tag-input-field" id="tagInputField" placeholder="输入标签，回车添加" autocomplete="off">
                    </div>
                    <div class="forum-tag-input-dropdown" id="tagInputDropdown" style="display:none;"></div>
                </div>
                <input type="hidden" name="tag_names" id="tagNamesInput" value="{{ implode(',', old('tag_names', $selectedTagNames)) }}">
            </div>

            @if($allowReward)
            <div class="forum-form-group">
                <div class="forum-form-header">
                    <label class="forum-form-label" for="reward_points">悬赏积分</label>
                    <span class="forum-form-hint">0表示不悬赏</span>
                </div>
                <input type="number" name="reward_points" id="reward_points" class="forum-form-input forum-form-input-sm" value="{{ old('reward_points', $topic->reward_points) }}" min="0" placeholder="0">
            </div>
            @endif

            <div class="forum-form-actions">
                <button type="submit" class="btn btn-primary">保存修改</button>
                <a href="{{ forum_url('t/' . $topic->id) }}" class="btn btn-outline">取消</a>
            </div>
        </form>
    </div>
@endsection

@section('sidebar')
    <div class="forum-sidebar-block">
        <h3 class="forum-sidebar-title">📝 编辑须知</h3>
        <div class="forum-sidebar-tips">
            <ul>
                <li>编辑帖子后，内容将立即更新</li>
                <li>版块不可更改，如需移动版块请联系管理员</li>
                <li>修改标题和内容后请仔细检查</li>
            </ul>
        </div>
    </div>
@endsection

@section('script')
<script>
// 版块切换时动态加载分类
function loadClassifications(categoryId, selectedId) {
    var $classGroup = document.getElementById('classification-group');
    var $titleGroup = document.getElementById('title-group');
    var $select = document.getElementById('classification_id');

    if (!categoryId) {
        $classGroup.style.display = 'none';
        $titleGroup.style.display = '';
        document.getElementById('title').disabled = true;
        document.getElementById('title').removeAttribute('required');
        document.getElementById('title-fallback').disabled = false;
        document.getElementById('title-fallback').setAttribute('required', 'required');
        return;
    }

    fetch('{{ url('api/forum/classifications') }}?category_id=' + categoryId)
        .then(function(res) { return res.json(); })
        .then(function(res) {
            if (res.code === 0 && res.data && res.data.length > 0) {
                $select.innerHTML = '<option value="">不选择分类</option>';
                res.data.forEach(function(item) {
                    var opt = document.createElement('option');
                    opt.value = item.id;
                    opt.textContent = item.name;
                    if (item.id == selectedId) opt.selected = true;
                    $select.appendChild(opt);
                });
                // 有分类：显示同行布局，隐藏独立标题
                $classGroup.style.display = '';
                $titleGroup.style.display = 'none';
                document.getElementById('title').value = document.getElementById('title-fallback').value;
                document.getElementById('title').disabled = false;
                document.getElementById('title').setAttribute('required', 'required');
                document.getElementById('title-fallback').disabled = true;
                document.getElementById('title-fallback').removeAttribute('required');
            } else {
                // 无分类：显示独立标题，隐藏同行
                $classGroup.style.display = 'none';
                $titleGroup.style.display = '';
                document.getElementById('title-fallback').value = document.getElementById('title').value;
                document.getElementById('title').disabled = true;
                document.getElementById('title').removeAttribute('required');
                document.getElementById('title-fallback').disabled = false;
                document.getElementById('title-fallback').setAttribute('required', 'required');
            }
        })
        .catch(function() {
            $classGroup.style.display = 'none';
            $titleGroup.style.display = '';
            document.getElementById('title').disabled = true;
            document.getElementById('title').removeAttribute('required');
            document.getElementById('title-fallback').disabled = false;
            document.getElementById('title-fallback').setAttribute('required', 'required');
        });
}

// 监听版块选择变化（仅当版块选择框存在时）
var $categorySelect = document.getElementById('category_id');
if ($categorySelect) {
    $categorySelect.addEventListener('change', function() {
        loadClassifications(this.value, null);
    });
}

// 页面加载时自动加载分类并回选
(function() {
    var categoryId = {{ $topic->category_id }};
    var currentClassificationId = {{ $topic->classification_id ?? 'null' }};
    if (categoryId) {
        loadClassifications(categoryId, currentClassificationId);
    }
})();

// 标签输入组件
(function() {
    // 初始化已有标签
    var hiddenInput = document.getElementById('tagNamesInput');
    var initialTags = hiddenInput.value ? hiddenInput.value.split(',') : [];
    var selectedTags = initialTags.filter(function(t) { return t.trim(); });
    var maxTags = 5;
    var tagField = document.getElementById('tagInputField');
    var tagContainer = document.getElementById('tagInputTags');
    var dropdown = document.getElementById('tagInputDropdown');
    var debounceTimer = null;

    function syncHidden() {
        hiddenInput.value = selectedTags.join(',');
    }

    function renderTags() {
        tagContainer.innerHTML = '';
        selectedTags.forEach(function(name, idx) {
            var span = document.createElement('span');
            span.className = 'forum-tag-input-item';
            span.innerHTML = name + '<span class="forum-tag-input-remove" data-idx="' + idx + '">&times;</span>';
            tagContainer.appendChild(span);
        });
        syncHidden();
    }

    function addTag(name) {
        name = name.trim();
        if (!name || name.length > 20) return;
        if (selectedTags.length >= maxTags) return;
        if (selectedTags.indexOf(name) !== -1) return;
        selectedTags.push(name);
        renderTags();
        tagField.value = '';
        dropdown.style.display = 'none';
    }

    function removeTag(idx) {
        selectedTags.splice(idx, 1);
        renderTags();
    }

    tagContainer.addEventListener('click', function(e) {
        if (e.target.classList.contains('forum-tag-input-remove')) {
            removeTag(parseInt(e.target.dataset.idx));
        }
    });

    tagField.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            var activeItem = dropdown.querySelector('.forum-tag-input-item-active');
            if (activeItem) {
                addTag(activeItem.textContent);
            } else {
                addTag(tagField.value);
            }
        } else if (e.key === 'Backspace' && !tagField.value && selectedTags.length > 0) {
            removeTag(selectedTags.length - 1);
        } else if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            e.preventDefault();
            navigateDropdown(e.key === 'ArrowDown' ? 1 : -1);
        }
    });

    tagField.addEventListener('input', function() {
        clearTimeout(debounceTimer);
        var val = this.value.trim();
        if (!val) {
            dropdown.style.display = 'none';
            return;
        }
        debounceTimer = setTimeout(function() {
            fetch('{{ url("api/forum/tags/search") }}?keyword=' + encodeURIComponent(val))
                .then(function(res) { return res.json(); })
                .then(function(res) {
                    if (res.code === 0 && res.data.length > 0) {
                        dropdown.innerHTML = '';
                        res.data.forEach(function(tag) {
                            var div = document.createElement('div');
                            div.className = 'forum-tag-input-option';
                            div.textContent = tag.name;
                            div.addEventListener('click', function() {
                                addTag(tag.name);
                            });
                            dropdown.appendChild(div);
                        });
                        dropdown.style.display = '';
                    } else {
                        dropdown.style.display = 'none';
                    }
                });
        }, 200);
    });

    function navigateDropdown(direction) {
        var items = dropdown.querySelectorAll('.forum-tag-input-option');
        if (!items.length) return;
        var activeIdx = -1;
        items.forEach(function(item, i) {
            if (item.classList.contains('forum-tag-input-item-active')) activeIdx = i;
            item.classList.remove('forum-tag-input-item-active');
        });
        activeIdx += direction;
        if (activeIdx < 0) activeIdx = 0;
        if (activeIdx >= items.length) activeIdx = items.length - 1;
        items[activeIdx].classList.add('forum-tag-input-item-active');
    }

    document.addEventListener('click', function(e) {
        if (!document.getElementById('tagInputWrap').contains(e.target)) {
            dropdown.style.display = 'none';
        }
    });

    // 渲染初始标签
    renderTags();
})();

// 初始化 EasyMDE 编辑器
var contentEditor = new EasyMDE({
    element: document.getElementById('content'),
    spellChecker: false,
    autosave: { enabled: false },
    maxHeight: '320px',
    uploadImage: true,
    imageUploadFunction: function(file, onSuccess, onError) {
        var formData = new FormData();
        formData.append('image', file);
        $.ajax({
            url: '/api/forum/upload/image',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}' },
            success: function(res) {
                if (res.code === 0 && res.data && res.data.url) {
                    onSuccess(res.data.url);
                } else {
                    onError(res.message || '上传失败');
                }
            },
            error: function() {
                onError('上传失败');
            }
        });
    },
    toolbar: [
        { name: 'bold', action: EasyMDE.toggleBold, className: 'fa fa-bold', title: '加粗' },
        { name: 'italic', action: EasyMDE.toggleItalic, className: 'fa fa-italic', title: '斜体' },
        { name: 'strikethrough', action: EasyMDE.toggleStrikethrough, className: 'fa fa-strikethrough', title: '删除线' },
        { name: 'heading', action: EasyMDE.toggleHeadingSmaller, className: 'fa fa-header', title: '标题' },
        '|',
        { name: 'quote', action: EasyMDE.toggleBlockquote, className: 'fa fa-quote-left', title: '引用' },
        { name: 'unordered-list', action: EasyMDE.toggleUnorderedList, className: 'fa fa-list-ul', title: '无序列表' },
        { name: 'ordered-list', action: EasyMDE.toggleOrderedList, className: 'fa fa-list-ol', title: '有序列表' },
        '|',
        { name: 'link', action: EasyMDE.drawLink, className: 'fa fa-link', title: '插入链接' },
        { name: 'image', action: EasyMDE.drawImage, className: 'fa fa-picture-o', title: '插入图片' },
        { name: 'code', action: EasyMDE.toggleCodeBlock, className: 'fa fa-code', title: '插入代码' },
        { name: 'table', action: EasyMDE.drawTable, className: 'fa fa-table', title: '插入表格' },
        { name: 'horizontal-rule', action: EasyMDE.drawHorizontalRule, className: 'fa fa-minus', title: '插入分隔线' },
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
    status: [
        {
            className: 'forum-status-lines',
            defaultValue: function(el) {
                el.innerHTML = '<span>行数</span>: 0';
            },
            onUpdate: function(el) {
                var lines = contentEditor.value().split('\n').length;
                el.innerHTML = '<span>行数</span>: ' + lines;
            }
        },
        {
            className: 'forum-status-words',
            defaultValue: function(el) {
                el.innerHTML = '<span>字数</span>: 0';
            },
            onUpdate: function(el) {
                var text = contentEditor.value().replace(/\s+/g, '');
                el.innerHTML = '<span>字数</span>: ' + text.length;
            }
        }
    ],
    placeholder: '支持 Markdown 语法，请输入帖子内容...',
    previewRender: function(plainText) {
        return EasyMDE.prototype.markdown(plainText);
    }
});

// 表单提交时同步编辑器内容
document.getElementById('editTopicForm').addEventListener('submit', function() {
    document.getElementById('content').value = contentEditor.value();
});
</script>
@endsection
