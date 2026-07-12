/**
 * CmsPro 评论组件
 *
 * 使用方式：
 * CmsproComment.init({
 *     container: '#comment-container',
 *     targetType: 'Content',
 *     targetId: 123,
 *     apiBase: '/api/comment'
 * });
 */
var CmsproComment = (function () {
    'use strict';

    var defaultOptions = {
        container: '#cmspro-comment',
        targetType: '',
        targetId: null,
        apiBase: '/api/comment',
        perPage: 20,
        maxDepth: 3,
        enableLike: true,
        enableDislike: false,
        enableAnonymous: false,
        needReview: true,
        loginUrl: '/user/login',
        maxLength: 5000
    };

    var options = {};
    var currentPage = 1;
    var totalPages = 1;
    var totalCount = 0;
    var isLoading = false;
    var replyForms = {};
    var isLoggedIn = false;

    // ============ Emoji 表情选择器 ============
    var EmojiPicker = {
        categories: [
            { name: '常用', emojis: ['😀','😂','🤣','😊','😍','🥰','😘','😜','😝','🤗','🤔','😎','🥳','😏','😢','😭','😤','😡','🤯','😱','🤮','🥴','😴','🤤','😈','👿','💀','👻','👽','🤖'] },
            { name: '手势', emojis: ['👍','👎','👌','✌️','🤞','🤟','🤘','🤙','👋','🤚','✋','🖖','👏','🙌','🤝','🙏','💪','🤛','🤜','🖕'] },
            { name: '爱心', emojis: ['❤️','🧡','💛','💚','💙','💜','🖤','🤍','🤎','💔','❣️','💕','💞','💓','💗','💖','💘','💝','💟','♥️'] },
            { name: '自然', emojis: ['☀️','🌙','⭐','🌟','💫','🔥','💧','🌊','🌈','🌸','🌺','🌻','🌹','🍀','🍁','🍂','🍃','🌵','🎄','🌲'] },
            { name: '物品', emojis: ['🎉','🎊','🎁','🎈','🎀','🏆','🥇','🏅','🎯','🎮','🎲','🎵','🎶','🎸','🎹','🎺','🎻','🎬','📷','💻'] }
        ],
        panel: null,
        _currentTextarea: null,
        _outsideClickHandler: null,

        /**
         * 切换表情面板
         */
        toggle: function (triggerBtn, textareaId) {
            if (this.panel && this.panel.style.display === 'block') {
                this.hide();
                return;
            }
            this._currentTextarea = document.getElementById(textareaId);
            this.show(triggerBtn);
        },

        /**
         * 显示表情面板
         */
        show: function (triggerEl) {
            if (!this.panel) {
                this.createPanel();
            }
            var rect = triggerEl.getBoundingClientRect();
            this.panel.style.top = (rect.bottom + window.scrollY + 4) + 'px';
            this.panel.style.left = (rect.left + window.scrollX) + 'px';
            this.panel.style.display = 'block';

            var self = this;
            setTimeout(function () {
                self._outsideClickHandler = function (e) {
                    if (self.panel && !self.panel.contains(e.target) && e.target !== triggerEl) {
                        self.hide();
                    }
                };
                document.addEventListener('click', self._outsideClickHandler);
            }, 0);
        },

        /**
         * 隐藏表情面板
         */
        hide: function () {
            if (this.panel) {
                this.panel.style.display = 'none';
            }
            if (this._outsideClickHandler) {
                document.removeEventListener('click', this._outsideClickHandler);
                this._outsideClickHandler = null;
            }
        },

        /**
         * 创建表情面板 DOM
         */
        createPanel: function () {
            var panel = document.createElement('div');
            panel.className = 'cmspro-emoji-panel';

            // 标签栏
            var tabs = document.createElement('div');
            tabs.className = 'cmspro-emoji-tabs';
            var self = this;
            this.categories.forEach(function (cat, idx) {
                var tab = document.createElement('span');
                tab.className = 'cmspro-emoji-tab' + (idx === 0 ? ' active' : '');
                tab.textContent = cat.name;
                tab.addEventListener('click', function () {
                    tabs.querySelectorAll('.cmspro-emoji-tab').forEach(function (t) { t.classList.remove('active'); });
                    tab.classList.add('active');
                    self.renderEmojis(content, cat.emojis);
                });
                tabs.appendChild(tab);
            });
            panel.appendChild(tabs);

            // 内容区
            var content = document.createElement('div');
            content.className = 'cmspro-emoji-content';
            this.renderEmojis(content, this.categories[0].emojis);
            panel.appendChild(content);

            document.body.appendChild(panel);
            this.panel = panel;
        },

        /**
         * 渲染表情列表
         */
        renderEmojis: function (container, emojis) {
            container.innerHTML = '';
            var self = this;
            emojis.forEach(function (emoji) {
                var item = document.createElement('span');
                item.className = 'cmspro-emoji-item';
                item.textContent = emoji;
                item.addEventListener('click', function () {
                    self.insertEmoji(emoji);
                });
                container.appendChild(item);
            });
        },

        /**
         * 插入表情到文本框
         */
        insertEmoji: function (emoji) {
            var textarea = this._currentTextarea;
            if (!textarea) return;

            var start = textarea.selectionStart;
            var end = textarea.selectionEnd;
            var value = textarea.value;

            textarea.value = value.substring(0, start) + emoji + value.substring(end);
            textarea.selectionStart = textarea.selectionEnd = start + emoji.length;
            textarea.focus();

            // 触发 input 事件以更新字数统计
            textarea.dispatchEvent(new Event('input'));

            this.hide();
        }
    };

    /**
     * 初始化评论组件
     */
    function init(userOptions) {
        options = Object.assign({}, defaultOptions, userOptions);

        if (!options.targetType || !options.targetId) {
            console.error('CmsproComment: targetType 和 targetId 为必填项');
            return;
        }

        // 先拉取服务端配置，再渲染
        loadConfig(function () {
            renderContainer();
            loadComments();
        });
    }

    /**
     * 从服务端拉取前端配置
     */
    function loadConfig(callback) {
        httpGet(options.apiBase + '/config', function (res) {
            if (res.code === 0 && res.data) {
                // 保存登录状态
                isLoggedIn = !!res.data.is_logged_in;

                // 服务端配置覆盖前端默认值（前端 data 属性优先级更高，不覆盖）
                if (options.enableAnonymous === defaultOptions.enableAnonymous) {
                    options.enableAnonymous = res.data.enable_anonymous;
                }
                if (options.enableLike === defaultOptions.enableLike) {
                    options.enableLike = res.data.enable_like;
                }
                if (options.enableDislike === defaultOptions.enableDislike) {
                    options.enableDislike = res.data.enable_dislike;
                }
                if (options.needReview === defaultOptions.needReview) {
                    options.needReview = res.data.need_review;
                }
                if (options.maxDepth === defaultOptions.maxDepth) {
                    options.maxDepth = res.data.max_depth;
                }
                if (options.perPage === defaultOptions.perPage) {
                    options.perPage = res.data.per_page;
                }
            }
            if (callback) callback();
        }, function () {
            // 配置拉取失败，使用默认配置继续
            if (callback) callback();
        });
    }

    /**
     * 渲染评论容器结构
     */
    function renderContainer() {
        var container = document.querySelector(options.container);
        if (!container) {
            console.error('CmsproComment: 容器元素不存在 - ' + options.container);
            return;
        }

        container.classList.add('cmspro-comment');
        container.innerHTML = '';

        // 评论表单
        var formHtml = '<div class="cmspro-comment-form" id="cmspro-comment-form">';
        formHtml += '<div class="cmspro-comment-form-header">发表评论</div>';
        formHtml += '<div class="cmspro-comment-textarea-wrap">';
        formHtml += '<textarea id="cmspro-comment-input" placeholder="写下你的评论..." maxlength="' + options.maxLength + '"></textarea>';
        formHtml += '<button type="button" class="cmspro-emoji-trigger" id="cmspro-emoji-btn" title="表情">😊</button>';
        formHtml += '</div>';
        formHtml += '<div class="cmspro-comment-char-count"><span id="cmspro-comment-char-current">0</span>/' + options.maxLength + '</div>';
        formHtml += '<div class="cmspro-comment-form-footer">';

        // 匿名字段（仅未登录且开启匿名评论时显示）
        if (options.enableAnonymous && !isLoggedIn) {
            formHtml += '<div class="cmspro-comment-form-anonymous">';
            formHtml += '<input type="text" id="cmspro-comment-nickname" placeholder="昵称" maxlength="50">';
            formHtml += '<input type="email" id="cmspro-comment-email" placeholder="邮箱（选填）" maxlength="100">';
            formHtml += '<input type="url" id="cmspro-comment-website" placeholder="网址（选填）" maxlength="200">';
            formHtml += '</div>';
        }

        formHtml += '<button class="cmspro-comment-submit" id="cmspro-comment-submit">提交评论</button>';
        formHtml += '</div></div>';

        // 评论数标题
        formHtml += '<div class="cmspro-comment-title">评论 <span class="cmspro-comment-title-count" id="cmspro-comment-total">0</span></div>';

        // 评论列表
        formHtml += '<ul class="cmspro-comment-list" id="cmspro-comment-list"></ul>';

        // 分页
        formHtml += '<div class="cmspro-comment-pagination" id="cmspro-comment-pagination"></div>';

        container.innerHTML = formHtml;

        // 绑定事件
        bindEvents();

        // 恢复匿名信息缓存
        restoreAnonymousCache();
    }

    /**
     * 绑定事件
     */
    function bindEvents() {
        // 提交评论
        var submitBtn = document.getElementById('cmspro-comment-submit');
        if (submitBtn) {
            submitBtn.addEventListener('click', submitComment);
        }

        // 表情按钮
        var emojiBtn = document.getElementById('cmspro-emoji-btn');
        if (emojiBtn) {
            emojiBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                EmojiPicker.toggle(this, 'cmspro-comment-input');
            });
        }

        // 字数统计
        var input = document.getElementById('cmspro-comment-input');
        if (input) {
            input.addEventListener('input', function () {
                var count = this.value.length;
                var countEl = document.getElementById('cmspro-comment-char-current');
                if (countEl) {
                    countEl.textContent = count;
                    countEl.parentElement.classList.toggle('over', count > options.maxLength);
                }
            });
        }

        // 匿名信息输入时自动缓存
        ['cmspro-comment-nickname', 'cmspro-comment-email', 'cmspro-comment-website'].forEach(function (id) {
            var el = document.getElementById(id);
            if (el) {
                el.addEventListener('input', function () {
                    saveAnonymousCache();
                });
            }
        });
    }

    /**
     * 加载评论列表
     */
    function loadComments(page) {
        if (isLoading) return;
        isLoading = true;
        page = page || 1;

        var listEl = document.getElementById('cmspro-comment-list');
        if (listEl) {
            listEl.innerHTML = '<div class="cmspro-comment-loading">加载中...</div>';
        }

        var params = 'target_type=' + encodeURIComponent(options.targetType)
            + '&target_id=' + options.targetId
            + '&per_page=' + options.perPage
            + '&page=' + page;

        httpGet(options.apiBase + '/comments?' + params, function (res) {
            isLoading = false;

            if (res.code !== 0 || !res.data) {
                if (listEl) {
                    listEl.innerHTML = '<div class="cmspro-comment-empty">暂无评论</div>';
                }
                return;
            }

            var items = res.data.items || [];
            var pagination = res.data.pagination || {};
            currentPage = pagination.current_page || page;
            totalPages = pagination.total_pages || 1;
            totalCount = pagination.total || 0;

            // 更新评论总数
            var totalEl = document.getElementById('cmspro-comment-total');
            if (totalEl) {
                totalEl.textContent = totalCount;
            }

            if (items.length === 0) {
                if (listEl) {
                    listEl.innerHTML = '<div class="cmspro-comment-empty">暂无评论，快来发表第一条评论吧！</div>';
                }
                renderPagination();
                return;
            }

            // API 已返回嵌套结构，直接渲染
            var html = renderTree(items, 0);
            if (listEl) {
                listEl.innerHTML = html;
            }

            renderPagination();
            bindCommentEvents();
        }, function () {
            isLoading = false;
            if (listEl) {
                listEl.innerHTML = '<div class="cmspro-comment-empty">加载失败，请刷新重试</div>';
            }
        });
    }

    /**
     * 渲染评论树
     */
    function renderTree(tree, depth) {
        var html = '';
        tree.forEach(function (item) {
            html += renderCommentItem(item, depth);
        });
        return html;
    }

    /**
     * 渲染单条评论
     */
    function renderCommentItem(item, depth) {
        var authorName = item.author_name || item.nickname || '匿名';
        var avatarLetter = authorName.charAt(0).toUpperCase();

        var html = '<li class="cmspro-comment-item" data-id="' + item.id + '">';
        html += '<div class="cmspro-comment-header">';
        html += '<div class="cmspro-comment-avatar">' + avatarLetter + '</div>';
        html += '<div class="cmspro-comment-meta">';

        // 昵称：有网址则渲染为链接
        if (item.author_website) {
            html += '<a class="cmspro-comment-author cmspro-comment-author-link" href="' + escapeHtml(item.author_website) + '" target="_blank" rel="nofollow noopener">' + escapeHtml(authorName) + '</a>';
        } else {
            html += '<span class="cmspro-comment-author">' + escapeHtml(authorName) + '</span>';
        }

        // 回复目标
        if (item.reply_to_user_id && item.reply_to_user_name) {
            html += '<span class="cmspro-comment-reply-to">回复 ' + escapeHtml(item.reply_to_user_name) + '</span>';
        }

        html += '<span class="cmspro-comment-time">' + (item.create_time || '') + '</span>';

        // 标记
        if (item.is_top == 1) {
            html += '<span class="cmspro-comment-badge cmspro-comment-badge-top">置顶</span>';
        }
        if (item.is_pinned == 1) {
            html += '<span class="cmspro-comment-badge cmspro-comment-badge-pinned">精选</span>';
        }

        html += '</div></div>';
        html += '<div class="cmspro-comment-content">' + escapeHtml(item.content) + '</div>';

        // 操作栏
        html += '<div class="cmspro-comment-actions">';
        if (options.enableLike) {
            html += '<button class="cmspro-comment-action cmspro-comment-like" data-id="' + item.id + '" data-type="like">';
            html += '<span class="cmspro-comment-action-icon">👍</span> <span class="cmspro-comment-action-count">' + (item.like_count || 0) + '</span>';
            html += '</button>';
        }
        if (options.enableDislike) {
            html += '<button class="cmspro-comment-action cmspro-comment-dislike" data-id="' + item.id + '" data-type="dislike">';
            html += '<span class="cmspro-comment-action-icon">👍</span> <span class="cmspro-comment-action-count">' + (item.dislike_count || 0) + '</span>';
            html += '</button>';
        }
        html += '<button class="cmspro-comment-action cmspro-comment-reply-btn" data-id="' + item.id + '" data-author="' + escapeHtml(authorName) + '">';
        html += '<span class="cmspro-comment-action-icon">💬</span> 回复';
        html += '</button>';
        html += '</div>';

        // 回复表单占位
        html += '<div class="cmspro-comment-reply-form-wrapper" id="reply-form-' + item.id + '"></div>';

        // 子评论
        if (item.children && item.children.length > 0 && depth < options.maxDepth - 1) {
            html += '<ul class="cmspro-comment-children">';
            html += renderTree(item.children, depth + 1);
            html += '</ul>';
        } else if (item.children && item.children.length > 0 && depth >= options.maxDepth - 1) {
            // 超过最大深度，平铺显示
            html += '<ul class="cmspro-comment-children">';
            html += renderTreeFlat(item.children);
            html += '</ul>';
        }

        html += '</li>';
        return html;
    }

    /**
     * 平铺渲染子评论（超过最大嵌套深度时使用）
     */
    function renderTreeFlat(items) {
        var html = '';
        var flatList = flattenComments(items);
        flatList.forEach(function (item) {
            html += renderCommentItem(item, options.maxDepth - 1);
        });
        return html;
    }

    /**
     * 递归展平评论
     */
    function flattenComments(items) {
        var result = [];
        items.forEach(function (item) {
            result.push(item);
            if (item.children && item.children.length > 0) {
                result = result.concat(flattenComments(item.children));
            }
        });
        return result;
    }

    /**
     * 渲染分页
     */
    function renderPagination() {
        var paginationEl = document.getElementById('cmspro-comment-pagination');
        if (!paginationEl) return;

        if (totalPages <= 1) {
            paginationEl.innerHTML = '';
            return;
        }

        var html = '';
        html += '<button ' + (currentPage <= 1 ? 'disabled' : '') + ' data-page="' + (currentPage - 1) + '">上一页</button>';

        // 页码按钮
        var startPage = Math.max(1, currentPage - 2);
        var endPage = Math.min(totalPages, currentPage + 2);

        for (var i = startPage; i <= endPage; i++) {
            html += '<button data-page="' + i + '"' + (i === currentPage ? ' style="border-color:#1890ff;color:#1890ff;"' : '') + '>' + i + '</button>';
        }

        html += '<button ' + (currentPage >= totalPages ? 'disabled' : '') + ' data-page="' + (currentPage + 1) + '">下一页</button>';
        html += '<span class="cmspro-comment-page-info">共 ' + totalCount + ' 条</span>';

        paginationEl.innerHTML = html;

        // 绑定分页事件
        paginationEl.querySelectorAll('button[data-page]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var page = parseInt(this.getAttribute('data-page'));
                if (page >= 1 && page <= totalPages) {
                    loadComments(page);
                    // 滚动到评论列表顶部
                    var listEl = document.getElementById('cmspro-comment-list');
                    if (listEl) {
                        listEl.scrollIntoView({ behavior: 'smooth' });
                    }
                }
            });
        });
    }

    /**
     * 绑定评论操作事件
     */
    function bindCommentEvents() {
        // 点赞/点踩
        document.querySelectorAll('.cmspro-comment-like, .cmspro-comment-dislike').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var commentId = this.getAttribute('data-id');
                var type = this.getAttribute('data-type');
                toggleReaction(commentId, type, this);
            });
        });

        // 回复按钮
        document.querySelectorAll('.cmspro-comment-reply-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var commentId = this.getAttribute('data-id');
                var authorName = this.getAttribute('data-author');
                showReplyForm(commentId, authorName);
            });
        });
    }

    /**
     * 提交评论
     */
    function submitComment() {
        var input = document.getElementById('cmspro-comment-input');
        if (!input) return;

        var content = input.value.trim();
        if (!content) {
            showMessage('请输入评论内容', 'warning');
            return;
        }

        if (content.length > options.maxLength) {
            showMessage('评论内容超出字数限制', 'warning');
            return;
        }

        var data = {
            target_type: options.targetType,
            target_id: options.targetId,
            content: content,
            parent_id: 0
        };

        var submitBtn = document.getElementById('cmspro-comment-submit');
        if (submitBtn) submitBtn.disabled = true;

        // 先尝试登录用户接口，401 则降级到匿名接口
        httpPost(options.apiBase + '/comments', data, function (res) {
            if (submitBtn) submitBtn.disabled = false;
            if (res.code === 0) {
                clearInput();
                if (options.needReview) {
                    showMessage('评论已提交，等待审核', 'success');
                } else {
                    showMessage('评论发表成功', 'success');
                    loadComments(currentPage);
                }
            } else {
                showMessage(res.message || '评论失败', 'error');
            }
        }, function (status) {
            if (submitBtn) submitBtn.disabled = false;

            // 401 未登录，尝试匿名评论
            if (status === 401) {
                isLoggedIn = false;
                if (options.enableAnonymous) {
                    // 确保匿名字段已渲染
                    ensureAnonymousFields();
                    submitAnonymousComment(data);
                } else {
                    showMessage('请先登录', 'warning');
                    if (options.loginUrl) {
                        setTimeout(function () {
                            window.location.href = options.loginUrl + '?redirect=' + encodeURIComponent(window.location.href);
                        }, 1500);
                    }
                }
            } else {
                showMessage('请求失败，请重试', 'error');
            }
        });
    }

    /**
     * 匿名用户提交评论
     */
    function submitAnonymousComment(data) {
        var nickname = document.getElementById('cmspro-comment-nickname');
        var email = document.getElementById('cmspro-comment-email');
        var website = document.getElementById('cmspro-comment-website');
        if (!nickname || !nickname.value.trim()) {
            showMessage('请输入昵称', 'warning');
            return;
        }
        data.nickname = nickname.value.trim();
        data.email = email ? email.value.trim() : '';
        data.website = website ? website.value.trim() : '';

        var submitBtn = document.getElementById('cmspro-comment-submit');
        if (submitBtn) submitBtn.disabled = true;

        httpPost(options.apiBase + '/comments/anonymous', data, function (res) {
            if (submitBtn) submitBtn.disabled = false;
            if (res.code === 0) {
                clearInput();
                if (options.needReview) {
                    showMessage('评论已提交，等待审核', 'success');
                } else {
                    showMessage('评论发表成功', 'success');
                    loadComments(currentPage);
                }
            } else {
                showMessage(res.message || '评论失败', 'error');
            }
        }, function () {
            if (submitBtn) submitBtn.disabled = false;
            showMessage('请求失败，请重试', 'error');
        });
    }

    /**
     * 清空输入框
     */
    function clearInput() {
        var input = document.getElementById('cmspro-comment-input');
        if (input) input.value = '';
        updateCharCount();
    }

    /**
     * 确保匿名字段已渲染（401降级时动态插入）
     */
    function ensureAnonymousFields() {
        if (document.getElementById('cmspro-comment-nickname')) return;

        var footer = document.querySelector('.cmspro-comment-form-footer');
        if (!footer) return;

        var div = document.createElement('div');
        div.className = 'cmspro-comment-form-anonymous';
        div.innerHTML = '<input type="text" id="cmspro-comment-nickname" placeholder="昵称" maxlength="50">'
            + '<input type="email" id="cmspro-comment-email" placeholder="邮箱（选填）" maxlength="100">'
            + '<input type="url" id="cmspro-comment-website" placeholder="网址（选填）" maxlength="200">';

        var submitBtn = document.getElementById('cmspro-comment-submit');
        if (submitBtn) {
            footer.insertBefore(div, submitBtn);
        } else {
            footer.appendChild(div);
        }
    }

    /**
     * 显示回复表单
     */
    function showReplyForm(commentId, authorName) {
        var wrapper = document.getElementById('reply-form-' + commentId);
        if (!wrapper) return;

        // 切换显示/隐藏
        if (replyForms[commentId]) {
            wrapper.innerHTML = '';
            replyForms[commentId] = false;
            return;
        }

        // 关闭其他回复表单
        Object.keys(replyForms).forEach(function (id) {
            if (replyForms[id]) {
                var otherWrapper = document.getElementById('reply-form-' + id);
                if (otherWrapper) otherWrapper.innerHTML = '';
                replyForms[id] = false;
            }
        });

        var html = '<div class="cmspro-comment-reply-form">';
        html += '<div class="cmspro-comment-textarea-wrap">';
        html += '<textarea id="reply-input-' + commentId + '" placeholder="回复 ' + escapeHtml(authorName) + '..." maxlength="' + options.maxLength + '"></textarea>';
        html += '<button type="button" class="cmspro-emoji-trigger" id="reply-emoji-btn-' + commentId + '" title="表情">😊</button>';
        html += '</div>';
        html += '<div class="cmspro-comment-reply-actions">';
        html += '<button class="cmspro-comment-reply-cancel" onclick="CmsproComment.closeReply(' + commentId + ')">取消</button>';
        html += '<button class="cmspro-comment-reply-submit" onclick="CmsproComment.submitReply(' + commentId + ')">回复</button>';
        html += '</div>';
        html += '</div>';

        wrapper.innerHTML = html;
        replyForms[commentId] = true;

        var replyInput = document.getElementById('reply-input-' + commentId);
        if (replyInput) replyInput.focus();

        // 绑定回复表情按钮
        var replyEmojiBtn = document.getElementById('reply-emoji-btn-' + commentId);
        if (replyEmojiBtn) {
            replyEmojiBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                EmojiPicker.toggle(this, 'reply-input-' + commentId);
            });
        }
    }

    /**
     * 提交回复
     */
    function submitReply(parentId) {
        var input = document.getElementById('reply-input-' + parentId);
        if (!input) return;

        var content = input.value.trim();
        if (!content) {
            showMessage('请输入回复内容', 'warning');
            return;
        }

        var data = {
            target_type: options.targetType,
            target_id: options.targetId,
            content: content,
            parent_id: parentId
        };

        // 先尝试登录用户接口，401 则降级到匿名接口
        httpPost(options.apiBase + '/comments', data, function (res) {
            if (res.code === 0) {
                closeReplyForm(parentId);
                if (options.needReview) {
                    showMessage('回复已提交，等待审核', 'success');
                } else {
                    showMessage('回复成功', 'success');
                    loadComments(currentPage);
                }
            } else {
                showMessage(res.message || '回复失败', 'error');
            }
        }, function (status) {
            // 401 未登录，尝试匿名回复
            if (status === 401) {
                isLoggedIn = false;
                if (options.enableAnonymous) {
                    ensureAnonymousFields();
                    submitAnonymousReply(parentId, data);
                } else {
                    showMessage('请先登录', 'warning');
                    if (options.loginUrl) {
                        setTimeout(function () {
                            window.location.href = options.loginUrl + '?redirect=' + encodeURIComponent(window.location.href);
                        }, 1500);
                    }
                }
            } else {
                showMessage('请求失败，请重试', 'error');
            }
        });
    }

    /**
     * 关闭回复表单
     */
    function closeReplyForm(commentId) {
        var wrapper = document.getElementById('reply-form-' + commentId);
        if (wrapper) wrapper.innerHTML = '';
        replyForms[commentId] = false;
    }

    /**
     * 匿名用户提交回复
     */
    function submitAnonymousReply(parentId, data) {
        var nicknameEl = document.getElementById('cmspro-comment-nickname');
        var emailEl = document.getElementById('cmspro-comment-email');
        var websiteEl = document.getElementById('cmspro-comment-website');
        if (nicknameEl && !nicknameEl.value.trim()) {
            showMessage('请先在上方填写昵称', 'warning');
            return;
        }
        data.nickname = nicknameEl ? nicknameEl.value.trim() : '';
        data.email = emailEl ? emailEl.value.trim() : '';
        data.website = websiteEl ? websiteEl.value.trim() : '';

        httpPost(options.apiBase + '/comments/anonymous', data, function (res) {
            if (res.code === 0) {
                closeReplyForm(parentId);
                if (options.needReview) {
                    showMessage('回复已提交，等待审核', 'success');
                } else {
                    showMessage('回复成功', 'success');
                    loadComments(currentPage);
                }
            } else {
                showMessage(res.message || '回复失败', 'error');
            }
        }, function () {
            showMessage('请求失败，请重试', 'error');
        });
    }

    /**
     * 切换点赞/点踩
     */
    function toggleReaction(commentId, type, btnEl) {
        httpPost(options.apiBase + '/comments/' + commentId + '/react', { type: type }, function (res) {
            if (res.code === 0) {
                // 更新计数
                var data = res.data || {};
                var countSpan = btnEl.querySelector('.cmspro-comment-action-count');
                if (countSpan) {
                    if (type === 'like') {
                        countSpan.textContent = data.like_count !== undefined ? data.like_count : countSpan.textContent;
                    } else {
                        countSpan.textContent = data.dislike_count !== undefined ? data.dislike_count : countSpan.textContent;
                    }
                }
                btnEl.classList.toggle('active');
            } else {
                showMessage(res.message || '操作失败', 'error');
            }
        }, function (status) {
            if (status === 401) {
                showMessage('请先登录', 'warning');
                if (options.loginUrl) {
                    setTimeout(function () {
                        window.location.href = options.loginUrl + '?redirect=' + encodeURIComponent(window.location.href);
                    }, 1500);
                }
            } else {
                showMessage('请求失败', 'error');
            }
        });
    }

    /**
     * 保存匿名信息到 localStorage
     */
    function saveAnonymousCache() {
        try {
            var data = {};
            var nickname = document.getElementById('cmspro-comment-nickname');
            var email = document.getElementById('cmspro-comment-email');
            var website = document.getElementById('cmspro-comment-website');
            if (nickname) data.nickname = nickname.value;
            if (email) data.email = email.value;
            if (website) data.website = website.value;
            localStorage.setItem('cmspro_comment_anonymous', JSON.stringify(data));
        } catch (e) {
            // localStorage 不可用时静默忽略
        }
    }

    /**
     * 从 localStorage 恢复匿名信息
     */
    function restoreAnonymousCache() {
        try {
            var raw = localStorage.getItem('cmspro_comment_anonymous');
            if (!raw) return;
            var data = JSON.parse(raw);
            if (data.nickname) {
                var nickname = document.getElementById('cmspro-comment-nickname');
                if (nickname) nickname.value = data.nickname;
            }
            if (data.email) {
                var email = document.getElementById('cmspro-comment-email');
                if (email) email.value = data.email;
            }
            if (data.website) {
                var website = document.getElementById('cmspro-comment-website');
                if (website) website.value = data.website;
            }
        } catch (e) {
            // 解析失败时静默忽略
        }
    }

    /**
     * 更新字数统计
     */
    function updateCharCount() {
        var input = document.getElementById('cmspro-comment-input');
        var countEl = document.getElementById('cmspro-comment-char-current');
        if (input && countEl) {
            countEl.textContent = input.value.length;
        }
    }

    /**
     * 显示消息提示
     */
    function showMessage(text, type) {
        type = type || 'success';
        var msgEl = document.createElement('div');
        msgEl.className = 'cmspro-comment-message cmspro-comment-message-' + type;
        msgEl.textContent = text;
        document.body.appendChild(msgEl);

        setTimeout(function () { msgEl.classList.add('show'); }, 10);
        setTimeout(function () {
            msgEl.classList.remove('show');
            setTimeout(function () { msgEl.remove(); }, 300);
        }, 2500);
    }

    /**
     * GET 请求
     */
    function httpGet(url, onSuccess, onError) {
        var xhr = new XMLHttpRequest();
        xhr.open('GET', url, true);
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        var token = getCsrfToken();
        if (token) {
            xhr.setRequestHeader('X-CSRF-TOKEN', token);
        }
        xhr.onreadystatechange = function () {
            if (xhr.readyState === 4) {
                if (xhr.status === 200) {
                    try {
                        var res = JSON.parse(xhr.responseText);
                        onSuccess(res);
                    } catch (e) {
                        if (onError) onError();
                    }
                } else {
                    if (onError) onError();
                }
            }
        };
        xhr.send();
    }

    /**
     * POST 请求
     */
    function httpPost(url, data, onSuccess, onError) {
        var xhr = new XMLHttpRequest();
        xhr.open('POST', url, true);
        xhr.setRequestHeader('Content-Type', 'application/json');
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        var token = getCsrfToken();
        if (token) {
            xhr.setRequestHeader('X-CSRF-TOKEN', token);
        }
        xhr.onreadystatechange = function () {
            if (xhr.readyState === 4) {
                if (xhr.status === 200 || xhr.status === 201) {
                    try {
                        var res = JSON.parse(xhr.responseText);
                        onSuccess(res);
                    } catch (e) {
                        if (onError) onError(xhr.status);
                    }
                } else {
                    if (onError) onError(xhr.status);
                }
            }
        };
        xhr.send(JSON.stringify(data));
    }

    /**
     * 获取 CSRF Token
     */
    function getCsrfToken() {
        var metaTag = document.querySelector('meta[name="csrf-token"]');
        return metaTag ? metaTag.getAttribute('content') : '';
    }

    /**
     * HTML 转义
     */
    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    // 公开接口
    return {
        init: init,
        submitReply: submitReply,
        closeReply: closeReplyForm,
        reload: function () { loadComments(currentPage); }
    };
})();
