@extends('cmspro.forum::layouts.home')

@section('title', '发帖 - ' . ($forumTitle ?? '社区论坛'))

@section('breadcrumb')
    <a href="{{ forum_url() }}">首页</a>
    <span>/</span>
    @if($selectedCategory)
        <a href="{{ forum_url('c/' . $selectedCategory->slug) }}">{{ $selectedCategory->name }}</a>
        <span>/</span>
    @endif
    <a href="{{ forum_url('create') }}">发帖</a>
@endsection

@section('content')
    <div class="forum-form-section">
        <div class="forum-section-header">
            <h2 class="forum-section-title"> 发表新帖</h2>
        </div>

        @if($errors->any())
            <div class="forum-alert forum-alert-error">
                @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
                <button type="button" class="forum-alert-close" onclick="this.parentElement.remove()">×</button>
            </div>
        @endif

        <form action="{{ forum_url('create') }}" method="post" class="forum-form" id="createTopicForm">
            @csrf

            @if(!$selectedCategory)
            <div class="forum-form-group">
                <label class="forum-form-label" for="category_id">版块 <span class="forum-required">*</span></label>
                <select name="category_id" id="category_id" class="forum-form-select" required>
                    <option value="">请选择版块</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}"{{ old('category_id', request('category_id')) == $cat->id ? ' selected' : '' }}>{{ $cat->name }}</option>
                        @if($cat->children && $cat->children->count() > 0)
                            @foreach($cat->children as $child)
                                <option value="{{ $child->id }}"{{ old('category_id', request('category_id')) == $child->id ? ' selected' : '' }}>　└ {{ $child->name }}</option>
                            @endforeach
                        @endif
                    @endforeach
                </select>
            </div>
            @else
            <input type="hidden" name="category_id" value="{{ $selectedCategory->id }}">
            @endif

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
                    <input type="text" name="title" id="title" class="forum-form-input" value="{{ old('title') }}" placeholder="请输入帖子标题" maxlength="200" disabled style="flex: 1; min-width: 0;">
                </div>
            </div>

            <!-- 无分类时标题单独一行 -->
            <div class="forum-form-group" id="title-group">
                <div class="forum-form-header">
                    <label class="forum-form-label" for="title">标题 <span class="forum-required">*</span></label>
                    <span class="forum-form-hint">不超过200字</span>
                </div>
                <input type="text" name="title" id="title-fallback" class="forum-form-input" value="{{ old('title') }}" placeholder="请输入帖子标题" maxlength="200" required>
            </div>

            <div class="forum-form-group">
                <label class="forum-form-label" for="content">内容 <span class="forum-required">*</span></label>
                <textarea name="content" id="content" rows="12" placeholder="支持 Markdown 语法，请输入帖子内容...">{{ old('content') }}</textarea>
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
                <input type="hidden" name="tag_names" id="tagNamesInput" value="">
            </div>

            @if($allowReward)
            <div class="forum-form-group">
                <div class="forum-form-header">
                    <label class="forum-form-label" for="reward_points">悬赏积分</label>
                    <span class="forum-form-hint">0表示不悬赏</span>
                </div>
                <input type="number" name="reward_points" id="reward_points" class="forum-form-input forum-form-input-sm" value="{{ old('reward_points', 0) }}" min="0" placeholder="0">
            </div>
            @endif

            <div class="forum-form-actions">
                <button type="submit" class="btn btn-primary">发表帖子</button>
                <button type="button" class="btn btn-outline" onclick="history.back()">取消</button>
            </div>
        </form>
    </div>
@endsection

@section('sidebar')
    <div class="forum-sidebar-block">
        <h3 class="forum-sidebar-title">📝 发帖须知</h3>
        <div class="forum-sidebar-tips">
            <ul>
                <li>请选择正确的版块发帖</li>
                <li>标题应简明扼要，概括帖子内容</li>
                <li>内容应详细描述问题或观点</li>
                <li>禁止发布广告、违法、灌水内容</li>
                <li>合理使用标签方便他人检索</li>
            </ul>
        </div>
    </div>
@endsection

@section('script')
<script>
// 版块切换时动态加载分类
function loadClassifications(categoryId) {
    var $classGroup = document.getElementById('classification-group');
    var $titleGroup = document.getElementById('title-group');
    var $select = document.getElementById('classification_id');

    if (!categoryId) {
        $classGroup.style.display = 'none';
        $titleGroup.style.display = '';
        // 隐藏分组时禁用 title、启用 title-fallback，避免提交空值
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
                // 清空并重建选项
                $select.innerHTML = '<option value="">不选择分类</option>';
                res.data.forEach(function(item) {
                    var opt = document.createElement('option');
                    opt.value = item.id;
                    opt.textContent = item.name;
                    $select.appendChild(opt);
                });
                // 有分类：显示同行布局，隐藏独立标题
                $classGroup.style.display = '';
                $titleGroup.style.display = 'none';
                // 同步标题值和 required/disabled 状态
                document.getElementById('title').value = document.getElementById('title-fallback').value;
                document.getElementById('title').disabled = false;
                document.getElementById('title').setAttribute('required', 'required');
                document.getElementById('title-fallback').disabled = true;
                document.getElementById('title-fallback').removeAttribute('required');
            } else {
                // 无分类：显示独立标题，隐藏同行
                $classGroup.style.display = 'none';
                $titleGroup.style.display = '';
                // 同步标题值和 required/disabled 状态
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
        loadClassifications(this.value);
    });
}

// 页面加载时，如果已选中版块则自动加载分类
@if($selectedCategory)
loadClassifications({{ $selectedCategory->id }});
@else
(function() {
    var selectedCategoryId = $categorySelect ? $categorySelect.value : '';
    if (selectedCategoryId) {
        loadClassifications(selectedCategoryId);
    }
})();
@endif

// 标签输入组件
(function() {
    var selectedTags = [];
    var maxTags = 5;
    var tagField = document.getElementById('tagInputField');
    var tagContainer = document.getElementById('tagInputTags');
    var dropdown = document.getElementById('tagInputDropdown');
    var hiddenInput = document.getElementById('tagNamesInput');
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
        // 去重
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

    // 点击删除标签
    tagContainer.addEventListener('click', function(e) {
        if (e.target.classList.contains('forum-tag-input-remove')) {
            removeTag(parseInt(e.target.dataset.idx));
        }
    });

    // 回车添加标签
    tagField.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            // 如果下拉框有高亮项，使用高亮项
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

    // 输入时搜索标签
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

    // 键盘导航下拉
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

    // 点击外部关闭下拉
    document.addEventListener('click', function(e) {
        if (!document.getElementById('tagInputWrap').contains(e.target)) {
            dropdown.style.display = 'none';
        }
    });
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
document.getElementById('createTopicForm').addEventListener('submit', function() {
    document.getElementById('content').value = contentEditor.value();
});
</script>
@endsection
