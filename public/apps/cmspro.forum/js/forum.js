/**
 * CmsPro 论坛前端脚本
 */
(function() {
    'use strict';

    var Forum = {
        /**
         * 初始化
         */
        init: function() {
            this.bindEvents();
            this.initLazyComponents();
        },

        /**
         * 检查登录状态，未登录时提示并跳转登录页
         * @returns {boolean} 是否已登录
         */
        requireAuth: function() {
            if (!window.FORUM_CONFIG || !window.FORUM_CONFIG.isLoggedIn) {
                Forum.showToast('请先登录后再操作', 'warning');
                var baseUrl = (window.FORUM_CONFIG && window.FORUM_CONFIG.baseUrl) || '/forum';
                var currentUrl = window.location.pathname + window.location.search;
                setTimeout(function() {
                    window.location.href = baseUrl + '/login?redirect=' + encodeURIComponent(currentUrl);
                }, 1500);
                return false;
            }
            return true;
        },

        /**
         * 绑定事件
         */
        bindEvents: function() {
            // 点赞
            document.querySelectorAll('[data-action="like"]').forEach(function(btn) {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    Forum.toggleLike(this.dataset.type, this.dataset.id);
                });
            });

            // 收藏
            document.querySelectorAll('[data-action="favorite"]').forEach(function(btn) {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    Forum.toggleFavorite(this.dataset.id);
                });
            });

            // 关注
            document.querySelectorAll('[data-action="follow"]').forEach(function(btn) {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    Forum.toggleFollow(this.dataset.type, this.dataset.id);
                });
            });

            // 回复引用
            document.querySelectorAll('[data-action="reply"]').forEach(function(btn) {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    Forum.quoteReply(this.dataset.id, this.dataset.author);
                });
            });

            // 举报
            document.querySelectorAll('[data-action="report"]').forEach(function(btn) {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    Forum.showReport(this.dataset.type, this.dataset.id);
                });
            });

            // 删除
            document.querySelectorAll('[data-action="delete"]').forEach(function(btn) {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    Forum.confirmDelete(this.dataset.type, this.dataset.id, this.dataset.url);
                });
            });

            // 编辑回复
            document.querySelectorAll('[data-action="edit-reply"]').forEach(function(btn) {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    Forum.editReply(this.dataset.id);
                });
            });

            // 版块折叠
            document.querySelectorAll('.category-header').forEach(function(header) {
                header.addEventListener('click', function() {
                    Forum.toggleCategory(this);
                });
            });

            // 帖子列表排序切换
            document.querySelectorAll('.topic-list-tab').forEach(function(tab) {
                tab.addEventListener('click', function(e) {
                    e.preventDefault();
                    Forum.switchTab(this);
                });
            });

            // 搜索表单
            var searchForm = document.querySelector('.search-box');
            if (searchForm) {
                var searchInput = searchForm.querySelector('input');
                if (searchInput) {
                    searchInput.addEventListener('keydown', function(e) {
                        if (e.key === 'Enter') {
                            e.preventDefault();
                            Forum.doSearch(this.value.trim());
                        }
                    });
                }
                var searchBtn = searchForm.querySelector('.search-btn');
                if (searchBtn) {
                    searchBtn.addEventListener('click', function(e) {
                        e.preventDefault();
                        var input = searchForm.querySelector('input');
                        if (input) {
                            Forum.doSearch(input.value.trim());
                        }
                    });
                }
            }
        },

        /**
         * 初始化延迟加载组件
         */
        initLazyComponents: function() {
            // 图片懒加载
            var lazyImages = document.querySelectorAll('img[data-src]');
            if (lazyImages.length > 0 && 'IntersectionObserver' in window) {
                var observer = new IntersectionObserver(function(entries) {
                    entries.forEach(function(entry) {
                        if (entry.isIntersecting) {
                            var img = entry.target;
                            img.src = img.dataset.src;
                            img.removeAttribute('data-src');
                            observer.unobserve(img);
                        }
                    });
                }, { rootMargin: '100px' });
                lazyImages.forEach(function(img) {
                    observer.observe(img);
                });
            } else {
                lazyImages.forEach(function(img) {
                    img.src = img.dataset.src;
                    img.removeAttribute('data-src');
                });
            }

            // 文章目录
            this.initToc();

            // 代码块复制按钮
            this.initCodeCopy();

            // 签到状态
            this.loadSigninStatus();
        },

        /**
         * 初始化代码块复制按钮
         * 为所有 .forum-markdown-body 和 .topic-body 中的 pre 代码块添加右上角复制按钮
         */
        initCodeCopy: function() {
            var codeBlocks = document.querySelectorAll('.forum-markdown-body pre, .topic-body pre');
            codeBlocks.forEach(function(pre) {
                // 避免重复添加
                if (pre.querySelector('.forum-code-copy-btn')) return;

                // 添加代码语言标签
                var code = pre.querySelector('code');
                if (code) {
                    var langClass = '';
                    var classes = code.className.split(/\s+/);
                    for (var i = 0; i < classes.length; i++) {
                        if (classes[i].indexOf('language-') === 0 || classes[i].indexOf('hljs-') === 0) {
                            langClass = classes[i];
                            break;
                        }
                    }
                    // hljs 高亮后可能将 language-xxx 改为 hljs language-xxx
                    var lang = '';
                    if (langClass) {
                        lang = langClass.replace(/^(hljs\s+)?language-/, '');
                    }
                    // 兼容 hljs 自动检测：从 data-highlighted 属性或 result.language 获取
                    if (!lang && code.getAttribute('data-lang')) {
                        lang = code.getAttribute('data-lang');
                    }
                    if (lang) {
                        var langLabel = document.createElement('span');
                        langLabel.className = 'forum-code-lang';
                        langLabel.textContent = lang;
                        pre.appendChild(langLabel);
                    }
                }

                var btn = document.createElement('button');
                btn.className = 'forum-code-copy-btn';
                btn.textContent = '复制';
                btn.type = 'button';

                btn.addEventListener('click', function() {
                    var code = pre.querySelector('code');
                    var text = code ? code.textContent : pre.textContent;

                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(text).then(function() {
                            Forum.onCodeCopied(btn);
                        }).catch(function() {
                            Forum.fallbackCopy(text, btn);
                        });
                    } else {
                        Forum.fallbackCopy(text, btn);
                    }
                });

                pre.appendChild(btn);
            });
        },

        /**
         * 代码复制成功反馈
         */
        onCodeCopied: function(btn) {
            btn.textContent = '已复制';
            btn.classList.add('copied');
            setTimeout(function() {
                btn.textContent = '复制';
                btn.classList.remove('copied');
            }, 2000);
        },

        /**
         * 兼容性复制方案（降级到 execCommand）
         */
        fallbackCopy: function(text, btn) {
            var textarea = document.createElement('textarea');
            textarea.value = text;
            textarea.style.position = 'fixed';
            textarea.style.opacity = '0';
            document.body.appendChild(textarea);
            textarea.select();
            try {
                document.execCommand('copy');
                Forum.onCodeCopied(btn);
            } catch (e) {
                Forum.showToast('复制失败，请手动复制', 'danger');
            }
            document.body.removeChild(textarea);
        },

        /**
         * 生成文章目录（TOC）
         * 扫描帖子内容区的 h1-h4 标题，生成侧边栏目录导航
         */
        initToc: function() {
            var tocBlock = document.getElementById('forumTocBlock');
            var tocList = document.getElementById('forumTocList');
            var contentEl = document.querySelector('.forum-topic-detail-content');

            if (!tocBlock || !tocList || !contentEl) return;

            // 收集所有 h1-h4 标题
            var headings = contentEl.querySelectorAll('h1, h2, h3, h4');
            if (headings.length === 0) return;

            // 为没有 id 的标题生成唯一 id
            var idMap = {};
            headings.forEach(function(heading) {
                if (!heading.id) {
                    var text = heading.textContent.trim();
                    var baseId = 'toc-' + text.toLowerCase()
                        .replace(/[\s\W]+/g, '-')
                        .replace(/^-|-$/g, '')
                        .substring(0, 50);
                    // 处理重复 id
                    idMap[baseId] = (idMap[baseId] || 0) + 1;
                    heading.id = baseId + (idMap[baseId] > 1 ? '-' + (idMap[baseId] - 1) : '');
                }
            });

            // 构建目录 HTML
            var html = '';
            headings.forEach(function(heading) {
                var level = parseInt(heading.tagName.charAt(1));
                var levelClass = 'forum-toc-h' + level;
                html += '<li class="forum-toc-item ' + levelClass + '">'
                    + '<a class="forum-toc-link" href="#' + heading.id + '" data-target="' + heading.id + '">'
                    + Forum.escapeHtml(heading.textContent.trim())
                    + '</a></li>';
            });
            tocList.innerHTML = html;

            // 显示目录区块（默认文档流，滚动到位置后切换 fixed）
            tocBlock.classList.add('forum-toc-visible');
            // 记录目录块在文档流中的原始位置
            this.tocOriginalTop = tocBlock.offsetTop;
            // 初始化时检查是否需要固定
            this.updateTocPosition(tocBlock);

            // 绑定点击事件：平滑滚动到对应标题
            tocList.querySelectorAll('.forum-toc-link').forEach(function(link) {
                link.addEventListener('click', function(e) {
                    e.preventDefault();
                    var targetId = this.dataset.target;
                    var targetEl = document.getElementById(targetId);
                    if (targetEl) {
                        var offsetTop = targetEl.getBoundingClientRect().top + window.scrollY - 20;
                        window.scrollTo({ top: offsetTop, behavior: 'smooth' });
                    }
                });
            });

            // 滚动监听：高亮当前可见的标题对应目录项 + 更新 fixed 位置
            this.bindTocScrollSpy(headings, tocList, tocBlock);
        },

        /**
         * 更新目录块位置
         * 滚动到目录原位置之前：static（文档流）
         * 滚过原位置之后：fixed（浮动跟随）
         */
        updateTocPosition: function(tocBlock) {
            var sidebar = document.querySelector('.forum-sidebar');
            if (!sidebar || !tocBlock) return;

            var scrollTop = window.scrollY;
            var headerHeight = (document.getElementById('forumHeader') || {}).offsetHeight || 60;
            // 目录在文档流中的原始 top 值
            var originalTop = this.tocOriginalTop || tocBlock.offsetTop;
            // 触发固定的阈值：当滚动到目录顶部到达 header 下方时
            var fixThreshold = originalTop - headerHeight - 10;
            var sidebarRect = sidebar.getBoundingClientRect();

            if (scrollTop >= fixThreshold) {
                // 已滚过阈值 → 切换为 fixed 浮动
                var fixedTop = headerHeight + 10;
                var availableHeight = window.innerHeight - fixedTop - 20;
                tocBlock.style.position = 'fixed';
                tocBlock.style.top = fixedTop + 'px';
                tocBlock.style.left = sidebarRect.left + 'px';
                tocBlock.style.width = '268px';
                tocBlock.style.maxHeight = availableHeight + 'px';
            } else {
                // 未到阈值 → 恢复文档流
                tocBlock.style.position = '';
                tocBlock.style.top = '';
                tocBlock.style.left = '';
                tocBlock.style.width = '';
                tocBlock.style.maxHeight = '';
            }
        },

        /**
         * 目录滚动高亮（Scroll Spy）
         * 根据当前滚动位置，自动高亮对应的目录项
         */
        bindTocScrollSpy: function(headings, tocList, tocBlock) {
            // 节流定时器
            var scrollTimer = null;
            var self = this;

            function updateActive() {
                var scrollTop = window.scrollY;

                // 更新目录块定位（static/fixed 切换）
                if (tocBlock && tocBlock.classList.contains('forum-toc-visible')) {
                    self.updateTocPosition(tocBlock);
                }

                var contentEl = document.querySelector('.forum-topic-detail-content');
                if (!contentEl) return;

                var contentTop = contentEl.offsetTop;
                var activeHeading = null;

                // 从后往前找，找到最后一个在视口上方或刚进入视口的标题
                for (var i = headings.length - 1; i >= 0; i--) {
                    if (headings[i].offsetTop - 60 <= scrollTop) {
                        activeHeading = headings[i];
                        break;
                    }
                }

                // 更新目录项高亮状态
                tocList.querySelectorAll('.forum-toc-link').forEach(function(link) {
                    link.classList.toggle('active', activeHeading && link.dataset.target === activeHeading.id);
                });
            }

            window.addEventListener('scroll', function() {
                if (scrollTimer) return;
                scrollTimer = setTimeout(function() {
                    updateActive();
                    scrollTimer = null;
                }, 100);
            }, { passive: true });

            // 初始执行一次
            updateActive();
        },

        /**
         * HTML 特殊字符转义
         */
        escapeHtml: function(text) {
            var div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        },

        /**
         * 点赞/取消
         */
        toggleLike: function(type, id) {
            if (!Forum.requireAuth()) return;
            var plural = type === 'reply' ? 'replies' : type + 's';
            var url = '/api/forum/' + plural + '/' + id + '/like';
            Forum.post(url, {}, function(res) {
                if (res.code === 0) {
                    Forum.updateLikeUI(type, id, res.data);
                } else if (res.message) {
                    Forum.showToast(res.message, 'warning');
                }
            });
        },

        /**
         * 收藏/取消
         */
        toggleFavorite: function(id) {
            if (!Forum.requireAuth()) return;
            Forum.post('/api/forum/topics/' + id + '/favorite', {}, function(res) {
                if (res.code === 0) {
                    Forum.updateFavoriteUI(id, res.data);
                } else if (res.message) {
                    Forum.showToast(res.message, 'warning');
                }
            });
        },

        /**
         * 关注/取消
         */
        toggleFollow: function(type, id) {
            if (!Forum.requireAuth()) return;
            Forum.post('/api/forum/follow/' + type + '/' + id, {}, function(res) {
                if (res.code === 0) {
                    Forum.updateFollowUI(type, id, res.data);
                } else if (res.message) {
                    Forum.showToast(res.message, 'warning');
                }
            });
        },

        /**
         * 引用回复
         */
        quoteReply: function(id, author) {
            var textarea = document.querySelector('#reply-content, .forum-form textarea');
            if (!textarea) {
                Forum.showToast('回复框未找到', 'danger');
                return;
            }
            var quoteText = '@' + author + ' ';
            var currentVal = textarea.value;
            if (currentVal && !currentVal.endsWith('\n')) {
                quoteText = '\n' + quoteText;
            }
            textarea.value = currentVal + quoteText;
            textarea.focus();
            textarea.scrollTop = textarea.scrollHeight;
        },

        /**
         * 举报弹窗
         */
        showReport: function(type, id) {
            if (!Forum.requireAuth()) return;
            var reasons = [
                '垃圾广告', '违法违规', '色情低俗', '人身攻击',
                '侵权抄袭', '不实信息', '其他原因'
            ];
            var html = '<div class="forum-modal" id="reportModal">';
            html += '<div class="forum-modal-overlay"></div>';
            html += '<div class="forum-modal-content forum-modal-sm">';
            html += '<div class="forum-modal-header"><h3>举报</h3><button class="forum-modal-close" data-action="close-report">&times;</button></div>';
            html += '<div class="forum-modal-body">';
            html += '<div class="form-group"><label>举报原因</label>';
            html += '<select id="reportReason" class="forum-form-select">';
            reasons.forEach(function(reason) {
                html += '<option value="' + reason + '">' + reason + '</option>';
            });
            html += '</select></div>';
            html += '<div class="form-group"><label>补充说明</label>';
            html += '<textarea id="reportDetail" class="forum-modal-textarea" rows="3" placeholder="请详细描述举报原因（选填）" style="width:100%;min-height:80px;padding:10px 12px;font-size:13px;font-family:inherit;color:#334155;background:#f8fafc;border:1px solid #e2e8f0;border-radius:6px;outline:none;resize:vertical;line-height:1.6;box-sizing:border-box"></textarea></div>';
            html += '</div>';
            html += '<div class="forum-modal-footer">';
            html += '<button class="forum-btn forum-btn-secondary" data-action="close-report">取消</button>';
            html += '<button class="forum-btn forum-btn-primary" data-action="submit-report" data-type="' + type + '" data-id="' + id + '">提交</button>';
            html += '</div></div></div>';

            var container = document.createElement('div');
            container.innerHTML = html;
            document.body.appendChild(container.firstElementChild);

            // 绑定关闭事件
            document.querySelectorAll('[data-action="close-report"]').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    Forum.closeReport();
                });
            });
            document.querySelector('#reportModal .forum-modal-overlay').addEventListener('click', function() {
                Forum.closeReport();
            });

            // 绑定提交事件
            document.querySelector('[data-action="submit-report"]').addEventListener('click', function() {
                var reason = document.getElementById('reportReason').value;
                var detail = document.getElementById('reportDetail').value;
                Forum.submitReport(this.dataset.type, this.dataset.id, reason, detail);
            });
        },

        /**
         * 提交举报
         */
        submitReport: function(type, id, reason, detail) {
            Forum.post('/api/forum/report', {
                type: type,
                id: id,
                reason: reason,
                description: detail
            }, function(res) {
                if (res.code === 0) {
                    Forum.showToast('举报已提交，感谢您的反馈', 'success');
                    Forum.closeReport();
                } else {
                    Forum.showToast(res.message || '提交失败，请稍后重试', 'danger');
                }
            });
        },

        /**
         * 关闭举报弹窗
         */
        closeReport: function() {
            var modal = document.getElementById('reportModal');
            if (modal) {
                modal.parentNode.removeChild(modal);
            }
        },

        /**
         * 加载楼中楼更多回复（Ajax 分页）
         */
        loadSubReplies: function(parentId, page) {
            var url = '/api/forum/replies/' + parentId + '/children?page=' + page;
            var moreEl = document.querySelector('#sub-replies-' + parentId + ' .forum-sub-reply-more');
            if (moreEl) moreEl.innerHTML = '<span style="color:#94a3b8;font-size:12px;">加载中...</span>';

            var xhr = new XMLHttpRequest();
            xhr.open('GET', url, true);
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.onload = function() {
                if (xhr.status === 200) {
                    try {
                        var res = JSON.parse(xhr.responseText);
                        if (res.code === 0 && res.data) {
                            Forum.renderSubReplies(parentId, res.data, page);
                        } else {
                            Forum.showToast(res.message || '加载失败', 'danger');
                            if (moreEl) moreEl.innerHTML = '';
                        }
                    } catch (e) {
                        Forum.showToast('加载失败', 'danger');
                    }
                }
            };
            xhr.onerror = function() { Forum.showToast('网络错误', 'danger'); };
            xhr.send();
        },

        /**
         * 渲染楼中楼回复列表
         */
        renderSubReplies: function(parentId, data, currentPage) {
            var container = document.querySelector('#sub-replies-' + parentId);
            if (!container) return;

            var listEl = container.querySelector('.forum-sub-reply-list');
            var html = '';
            (data.items || data.data || []).forEach(function(item) {
                html += '<div class="forum-sub-reply-item" id="reply-' + item.id + '">';
                html += '<div class="forum-sub-reply-avatar">';
                if (item.user && item.user.avatar) {
                    html += '<img src="' + Forum.escapeHtml(item.user.avatar) + '" alt="" class="forum-avatar-sm">';
                } else {
                    var name = item.user ? (item.user.nickname || item.user.username || '') : '';
                    html += '<span class="forum-user-avatar forum-user-avatar-sm forum-user-avatar-default">' + name.charAt(0) + '</span>';
                }
                html += '</div>';
                html += '<div class="forum-sub-reply-body">';
                // 引用显示
                if (item.parent && item.parent.id != 0 && item.parent.user) {
                    html += '<div class="forum-sub-reply-quote">';
                    html += '回复 <a class="forum-sub-reply-quote-author">@' + Forum.escapeHtml(item.parent.user.nickname || item.parent.user.username) + '</a>：';
                    var quoteContent = item.parent.content_html ? item.parent.content_html.replace(/<[^>]*>/g, '') : '';
                    if (quoteContent.length > 80) quoteContent = quoteContent.substring(0, 80) + '...';
                    html += '<span class="forum-sub-reply-quote-content">' + Forum.escapeHtml(quoteContent) + '</span>';
                    html += '</div>';
                }
                var authorName = item.user ? (item.user.nickname || item.user.username) : '';
                var authorUrl = item.user ? ('/forum/u/' + item.user_id) : '#';
                html += '<a href="' + authorUrl + '" class="forum-sub-reply-author">' + Forum.escapeHtml(authorName) + '</a>';
                html += '<span class="forum-sub-reply-time">' + (item.create_time || '') + '</span>';
                html += '<div class="forum-sub-reply-content forum-markdown-body">' + (item.content_html || '') + '</div>';
                html += '<div class="forum-reply-actions">';
                html += '<button type="button" class="forum-reply-action-btn" data-action="like" data-type="reply" data-id="' + item.id + '">👍 <span class="like-count">' + (item.like_count || 0) + '</span></button>';
                html += '</div>';
                html += '</div></div>';
            });
            listEl.innerHTML = html;

            // 重新绑定点赞事件
            listEl.querySelectorAll('[data-action="like"]').forEach(function(btn) {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    Forum.toggleLike(this.dataset.type, this.dataset.id);
                });
            });

            // 更新分页控件
            var moreEl = container.querySelector('.forum-sub-reply-more');
            var pagination = data.pagination || {};
            var totalPages = pagination.last_page || 1;
            var page = currentPage || pagination.current_page || 1;

            if (totalPages > 1) {
                var pageHtml = '<div class="forum-sub-reply-pages">';
                for (var i = 1; i <= totalPages; i++) {
                    if (i === page) {
                        pageHtml += '<span class="forum-sub-reply-page current">' + i + '</span>';
                    } else {
                        pageHtml += '<a href="javascript:void(0)" class="forum-sub-reply-page" onclick="Forum.loadSubReplies(' + parentId + ', ' + i + ')">' + i + '</a>';
                    }
                }
                pageHtml += '</div>';
                if (moreEl) {
                    moreEl.innerHTML = pageHtml;
                } else {
                    var div = document.createElement('div');
                    div.className = 'forum-sub-reply-more';
                    div.innerHTML = pageHtml;
                    container.appendChild(div);
                }
            } else {
                if (moreEl) moreEl.innerHTML = '';
            }

            // 滚动到楼中楼区域，使用户看到回复列表
            var target = document.getElementById('sub-replies-' + parentId);
            if (target) {
                var headerHeight = 60;
                var rect = target.getBoundingClientRect();
                var isVisible = rect.top >= 0 && rect.bottom <= window.innerHeight;
                if (!isVisible) {
                    window.scrollTo({
                        top: target.offsetTop - headerHeight,
                        behavior: 'smooth'
                    });
                }
            }
        },

        /**
         * UI 确认弹窗（替代浏览器 confirm）
         */
        showConfirm: function(options) {
            var title = options.title || '确认操作';
            var message = options.message || '';
            var confirmText = options.confirmText || '确定';
            var cancelText = options.cancelText || '取消';
            var danger = options.danger || false;
            var onConfirm = options.onConfirm || function() {};
            var onCancel = options.onCancel || function() {};

            var html = '<div class="forum-modal" id="forumConfirmModal">';
            html += '<div class="forum-modal-overlay"></div>';
            html += '<div class="forum-modal-content forum-modal-sm">';
            html += '<div class="forum-modal-header"><h3>' + Forum.escapeHtml(title) + '</h3><button class="forum-modal-close" data-action="close-modal">&times;</button></div>';
            html += '<div class="forum-modal-body"><p>' + Forum.escapeHtml(message) + '</p></div>';
            html += '<div class="forum-modal-footer">';
            html += '<button class="forum-btn forum-btn-secondary" data-action="cancel-modal">' + Forum.escapeHtml(cancelText) + '</button>';
            html += '<button class="forum-btn ' + (danger ? 'forum-btn-danger' : 'forum-btn-primary') + '" data-action="confirm-modal">' + Forum.escapeHtml(confirmText) + '</button>';
            html += '</div></div></div>';

            var container = document.createElement('div');
            container.innerHTML = html;
            document.body.appendChild(container.firstElementChild);

            var modal = document.getElementById('forumConfirmModal');

            modal.querySelector('[data-action="close-modal"]').addEventListener('click', function() { Forum.closeModal('forumConfirmModal'); onCancel(); });
            modal.querySelector('[data-action="cancel-modal"]').addEventListener('click', function() { Forum.closeModal('forumConfirmModal'); onCancel(); });
            modal.querySelector('[data-action="confirm-modal"]').addEventListener('click', function() { Forum.closeModal('forumConfirmModal'); onConfirm(); });
            modal.querySelector('.forum-modal-overlay').addEventListener('click', function() { Forum.closeModal('forumConfirmModal'); onCancel(); });
        },

        /**
         * 关闭弹窗
         */
        closeModal: function(id) {
            var modal = document.getElementById(id);
            if (modal) modal.parentNode.removeChild(modal);
        },

        /**
         * 确认删除
         */
        confirmDelete: function(type, id, url) {
            var typeLabel = type === 'topic' ? '帖子' : '回复';
            Forum.showConfirm({
                title: '确认删除',
                message: '确定要删除该' + typeLabel + '吗？此操作不可恢复。',
                confirmText: '删除',
                danger: true,
                onConfirm: function() {
                    Forum.post(url || ('/api/forum/' + type + 's/' + id), {
                        _method: 'DELETE'
                    }, function(res) {
                        if (res.code === 0) {
                            Forum.showToast('删除成功', 'success');
                            if (type === 'topic') {
                                window.location.href = res.data.redirect || (window.FORUM_CONFIG && window.FORUM_CONFIG.baseUrl) || '/forum';
                            } else {
                                var el = document.querySelector('[data-reply-id="' + id + '"]');
                                if (el) {
                                    el.style.opacity = '0';
                                    el.style.transition = 'opacity 0.3s';
                                    setTimeout(function() {
                                        el.parentNode.removeChild(el);
                                    }, 300);
                                } else {
                                    window.location.reload();
                                }
                            }
                        } else {
                            Forum.showToast(res.message || '删除失败', 'danger');
                        }
                    });
                }
            });
        },

        /**
         * 编辑回复（内联编辑模式）
         */
        editReply: function(replyId) {
            var replyEl = document.getElementById('reply-' + replyId);
            if (!replyEl || replyEl.classList.contains('forum-reply-editing')) return;

            var contentEl = replyEl.querySelector('.forum-reply-content');
            if (!contentEl) return;

            var rawContent = contentEl.getAttribute('data-raw') || '';
            var originalHtml = contentEl.innerHTML;
            var actionsEl = replyEl.querySelector('.forum-reply-actions');

            // 标记编辑状态
            replyEl.classList.add('forum-reply-editing');

            // 隐藏操作按钮
            if (actionsEl) actionsEl.style.display = 'none';

            // 保存原始HTML，用于取消时恢复
            contentEl._originalHtml = originalHtml;

            // 替换内容区为编辑器
            contentEl.classList.remove('forum-markdown-body');
            contentEl.innerHTML = '<textarea id="forum-edit-reply-' + replyId + '" class="forum-edit-textarea">' + Forum.escapeHtml(rawContent) + '</textarea>';

            // 创建工具栏和按钮区域
            var toolbarWrap = document.createElement('div');
            toolbarWrap.className = 'forum-edit-toolbar';
            toolbarWrap.innerHTML =
                '<div class="forum-edit-btns">'
                + '<button type="button" class="btn btn-primary btn-sm" id="forum-save-reply-' + replyId + '">保存</button>'
                + '<button type="button" class="btn btn-outline btn-sm" id="forum-cancel-reply-' + replyId + '">取消</button>'
                + '</div>';
            contentEl.parentNode.insertBefore(toolbarWrap, contentEl.nextSibling);

            // 初始化 EasyMDE 编辑器
            var editor = new EasyMDE({
                element: document.getElementById('forum-edit-reply-' + replyId),
                spellChecker: false,
                autosave: { enabled: false },
                minHeight: '80px',
                maxHeight: '300px',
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
                        action: function(ed) {
                            var btn = ed.element.parentElement.querySelector('.forum-emoji-trigger');
                            if (btn) ForumEmoji.toggle(btn, ed);
                        },
                        className: 'fa fa-smile-o forum-emoji-trigger',
                        title: '表情'
                    }
                ],
                status: false,
                placeholder: '请输入回复内容...',
                previewRender: function(plainText) {
                    return EasyMDE.prototype.markdown(plainText);
                }
            });

            // 聚焦编辑器
            editor.codemirror.focus();

            // 保存
            document.getElementById('forum-save-reply-' + replyId).addEventListener('click', function() {
                var newContent = editor.value().trim();
                if (!newContent) {
                    Forum.showToast('回复内容不能为空', 'warning');
                    return;
                }

                this.disabled = true;
                this.textContent = '保存中...';

                Forum.post('/api/forum/replies/' + replyId, {
                    _method: 'PUT',
                    content: newContent
                }, function(res) {
                    if (res.code === 0) {
                        Forum.showToast('编辑成功', 'success');
                        window.location.reload();
                    } else {
                        Forum.showToast(res.message || '编辑失败', 'danger');
                        this.disabled = false;
                        this.textContent = '保存';
                    }
                }.bind(this));
            });

            // 取消：恢复原始内容
            document.getElementById('forum-cancel-reply-' + replyId).addEventListener('click', function() {
                // 销毁编辑器
                editor.toTextArea();

                // 恢复原始内容
                contentEl.innerHTML = originalHtml;
                contentEl.classList.add('forum-markdown-body');

                // 移除工具栏
                toolbarWrap.remove();

                // 显示操作按钮
                if (actionsEl) actionsEl.style.display = '';

                // 清除编辑状态
                replyEl.classList.remove('forum-reply-editing');
            });
        },

        /**
         * 输入弹窗（用于编辑回复等场景）
         */
        showPrompt: function(options) {
            var title = options.title || '请输入';
            var value = options.value || '';
            var placeholder = options.placeholder || '';
            var onConfirm = options.onConfirm || function() {};
            var onCancel = options.onCancel || function() {};

            var html = '<div class="forum-modal" id="forumPromptModal">';
            html += '<div class="forum-modal-overlay"></div>';
            html += '<div class="forum-modal-content forum-modal-sm">';
            html += '<div class="forum-modal-header"><h3>' + Forum.escapeHtml(title) + '</h3><button class="forum-modal-close" data-action="close-prompt">&times;</button></div>';
            html += '<div class="forum-modal-body">';
            html += '<textarea id="forumPromptInput" rows="5" class="forum-form-textarea" placeholder="' + Forum.escapeHtml(placeholder) + '">' + Forum.escapeHtml(value) + '</textarea>';
            html += '</div>';
            html += '<div class="forum-modal-footer">';
            html += '<button class="forum-btn forum-btn-secondary" data-action="cancel-prompt">取消</button>';
            html += '<button class="forum-btn forum-btn-primary" data-action="confirm-prompt">确定</button>';
            html += '</div></div></div>';

            var container = document.createElement('div');
            container.innerHTML = html;
            document.body.appendChild(container.firstElementChild);

            var modal = document.getElementById('forumPromptModal');
            var input = document.getElementById('forumPromptInput');

            if (input) input.focus();

            modal.querySelector('[data-action="close-prompt"]').addEventListener('click', function() { Forum.closeModal('forumPromptModal'); onCancel(); });
            modal.querySelector('[data-action="cancel-prompt"]').addEventListener('click', function() { Forum.closeModal('forumPromptModal'); onCancel(); });
            modal.querySelector('[data-action="confirm-prompt"]').addEventListener('click', function() {
                var val = input ? input.value : '';
                Forum.closeModal('forumPromptModal');
                onConfirm(val);
            });
            modal.querySelector('.forum-modal-overlay').addEventListener('click', function() { Forum.closeModal('forumPromptModal'); onCancel(); });
        },

        /**
         * 切换版块折叠
         */
        toggleCategory: function(header) {
            var body = header.nextElementSibling;
            var icon = header.querySelector('.toggle-icon');
            if (body) {
                if (body.style.display === 'none') {
                    body.style.display = '';
                    if (icon) icon.textContent = '▼';
                    header.classList.remove('collapsed');
                } else {
                    body.style.display = 'none';
                    if (icon) icon.textContent = '▶';
                    header.classList.add('collapsed');
                }
            }
        },

        /**
         * 切换侧边栏区块收起/展开
         */
        toggleSidebarBlock: function(titleEl) {
            var block = titleEl.parentElement;
            var toggle = titleEl.querySelector('.forum-sidebar-toggle');
            var isCollapsed = block.classList.contains('forum-sidebar-collapsed');

            if (isCollapsed) {
                // 展开
                block.classList.remove('forum-sidebar-collapsed');
                if (toggle) toggle.style.transform = 'rotate(90deg)';
                // 恢复标题底部间距
                titleEl.style.marginBottom = '';
            } else {
                // 收起
                block.classList.add('forum-sidebar-collapsed');
                if (toggle) toggle.style.transform = '';
                titleEl.style.marginBottom = '0';
            }
        },

        /**
         * 切换排序标签
         */
        switchTab: function(tab) {
            var tabs = tab.parentNode.querySelectorAll('.topic-list-tab');
            tabs.forEach(function(t) {
                t.classList.remove('active');
            });
            tab.classList.add('active');

            var sort = tab.dataset.sort || 'latest';
            var url = tab.dataset.url;
            if (url) {
                window.location.href = url + (url.indexOf('?') > -1 ? '&' : '?') + 'sort=' + sort;
            }
        },

        /**
         * 执行搜索
         */
        doSearch: function(keyword) {
            if (!keyword) {
                Forum.showToast('请输入搜索关键词', 'warning');
                return;
            }
            var searchUrl = window.location.pathname;
            var baseUrl = searchUrl.replace(/\/search.*/, '');
            window.location.href = baseUrl + '/search?q=' + encodeURIComponent(keyword);
        },

        /**
         * 更新点赞UI
         */
        updateLikeUI: function(type, id, data) {
            var btn = document.querySelector('[data-action="like"][data-type="' + type + '"][data-id="' + id + '"]');
            if (btn) {
                var countEl = btn.querySelector('.like-count');
                if (countEl) countEl.textContent = data.count;
                btn.classList.toggle('active', data.liked);
            }
        },

        /**
         * 更新收藏UI
         */
        updateFavoriteUI: function(id, data) {
            var btn = document.querySelector('[data-action="favorite"][data-id="' + id + '"]');
            if (btn) {
                btn.classList.toggle('active', data.favorited);
                var countEl = btn.querySelector('.favorite-count');
                if (countEl) countEl.textContent = data.count;
            }
        },

        /**
         * 更新关注UI
         */
        updateFollowUI: function(type, id, data) {
            var btn = document.querySelector('[data-action="follow"][data-type="' + type + '"][data-id="' + id + '"]');
            if (btn) {
                btn.classList.toggle('active', data.followed);
                var textEl = btn.querySelector('.follow-text');
                if (textEl) {
                    textEl.textContent = data.followed ? '已关注' : '关注';
                }
            }
        },

        /**
         * 显示提示消息
         */
        showToast: function(message, type) {
            type = type || 'info';
            var existing = document.querySelector('.forum-toast');
            if (existing) {
                existing.parentNode.removeChild(existing);
            }

            var toast = document.createElement('div');
            toast.className = 'forum-toast forum-toast-' + type;
            toast.textContent = message;

            var style = document.createElement('style');
            style.textContent = '.forum-toast{position:fixed;top:20px;left:50%;transform:translateX(-50%);padding:10px 24px;border-radius:8px;font-size:14px;z-index:10000;animation:forumToastIn 0.3s ease;box-shadow:0 4px 12px rgba(0,0,0,0.15)}'
                + '.forum-toast-info{background:#dbeafe;color:#1e40af}'
                + '.forum-toast-success{background:#dcfce7;color:#166534}'
                + '.forum-toast-warning{background:#fef3c7;color:#92400e}'
                + '.forum-toast-danger{background:#fee2e2;color:#991b1b}'
                + '@keyframes forumToastIn{from{opacity:0;transform:translateX(-50%) translateY(-10px)}to{opacity:1;transform:translateX(-50%) translateY(0)}}';

            if (!document.querySelector('#forum-toast-style')) {
                style.id = 'forum-toast-style';
                document.head.appendChild(style);
            }

            document.body.appendChild(toast);

            setTimeout(function() {
                toast.style.opacity = '0';
                toast.style.transition = 'opacity 0.3s';
                setTimeout(function() {
                    if (toast.parentNode) {
                        toast.parentNode.removeChild(toast);
                    }
                }, 300);
            }, 2500);
        },

        /**
         * AJAX POST 请求
         */
        post: function(url, data, callback) {
            var csrfToken = document.querySelector('meta[name="csrf-token"]');
            var token = csrfToken ? csrfToken.getAttribute('content') : '';

            var xhr = new XMLHttpRequest();
            xhr.open('POST', url, true);
            xhr.setRequestHeader('Content-Type', 'application/json');
            xhr.setRequestHeader('X-CSRF-TOKEN', token);
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.onload = function() {
                if (xhr.status === 200) {
                    try {
                        callback(JSON.parse(xhr.responseText));
                    } catch (e) {
                        Forum.showToast('响应解析失败', 'danger');
                    }
                } else if (xhr.status === 401) {
                    Forum.showToast('请先登录', 'warning');
                    setTimeout(function() {
                        var baseUrl = (window.FORUM_CONFIG && window.FORUM_CONFIG.baseUrl) || '/forum';
                        var currentUrl = window.location.pathname + window.location.search;
                        window.location.href = baseUrl + '/login?redirect=' + encodeURIComponent(currentUrl);
                    }, 1500);
                } else if (xhr.status === 422) {
                    try {
                        var res = JSON.parse(xhr.responseText);
                        var msg = res.message || '参数验证失败';
                        Forum.showToast(msg, 'warning');
                    } catch (e) {
                        Forum.showToast('请求参数错误', 'danger');
                    }
                } else if (xhr.status === 429) {
                    Forum.showToast('操作过于频繁，请稍后再试', 'warning');
                } else {
                    Forum.showToast('请求失败，请稍后重试', 'danger');
                }
            };
            xhr.onerror = function() {
                Forum.showToast('网络错误，请检查网络连接', 'danger');
            };
            xhr.send(JSON.stringify(data));
        },

        /**
         * 应用签到状态到 UI
         * @param {Object} data 签到状态数据 { signed_today, total_points, continuous_days, ... }
         */
        applySigninStatus: function(data) {
            if (!data) return;
            var pointsEl = document.getElementById('forumPointsValue');
            if (pointsEl && data.total_points !== undefined) {
                pointsEl.textContent = data.total_points;
            }
            var btn = document.getElementById('forumSigninBtn');
            if (btn && data.signed_today) {
                btn.classList.add('signed');
                btn.querySelector('.signin-btn-text').textContent = '已签到';
                btn.onclick = null;
            }
        },

        /**
         * 加载签到状态
         * 首次加载优先使用服务端注入的数据（避免不必要的 AJAX 请求），
         * 后续（如关闭签到弹窗后）通过 AJAX 向主域名查询最新状态。
         */
        loadSigninStatus: function() {
            var bar = document.getElementById('forumSigninBar');
            if (!bar) return;

            // 首次加载使用服务端注入的签到状态，避免页面加载时额外的 AJAX 请求
            if (window.forumSigninStatus) {
                Forum.applySigninStatus(window.forumSigninStatus);
                // 清除服务端数据，后续调用走 AJAX 获取最新状态
                window.forumSigninStatus = null;
                return;
            }

            // 向主域名请求签到状态（子域名模式下相对路径会被 catch-all 拦截）
            var mainUrl = (window.FORUM_CONFIG && window.FORUM_CONFIG.mainUrl) || '';
            mainUrl = mainUrl.replace(/\/$/, '');
            var xhr = new XMLHttpRequest();
            xhr.open('GET', mainUrl + '/api/user/cmspro/signin/status', true);
            xhr.withCredentials = true; // 跨域时携带 session cookie
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.onload = function() {
                if (xhr.status === 200) {
                    try {
                        var res = JSON.parse(xhr.responseText);
                        if (res.code === 0 && res.data) {
                            Forum.applySigninStatus(res.data);
                        }
                    } catch (e) {
                        // 静默处理解析错误
                    }
                }
            };
            xhr.onerror = function() { /* 静默处理 */ };
            xhr.send();
        },

        /**
         * 打开签到弹窗（iframe）
         * 弹出层加载用户中心签到页面
         */
        openSigninModal: function() {
            // 防止重复打开
            if (document.getElementById('forumSigninModal')) return;

            // 创建遮罩层
            var overlay = document.createElement('div');
            overlay.id = 'forumSigninModal';
            overlay.className = 'forum-signin-modal-overlay';
            overlay.onclick = function(e) {
                if (e.target === overlay) Forum.closeSigninModal();
            };

            // 创建弹窗容器
            var modal = document.createElement('div');
            modal.className = 'forum-signin-modal';

            // 标题栏
            var header = document.createElement('div');
            header.className = 'forum-signin-modal-header';
            header.innerHTML = '<span>每日签到</span><button type="button" class="forum-signin-modal-close" onclick="Forum.closeSigninModal()">&times;</button>';

            // iframe 容器
            var iframeWrap = document.createElement('div');
            iframeWrap.className = 'forum-signin-modal-body';
            var iframe = document.createElement('iframe');
            // 子域名模式下需指向主站签到页（iframe 属顶层导航，SameSite=Lax 允许携带 cookie）
            var mainUrl = (window.FORUM_CONFIG && window.FORUM_CONFIG.mainUrl) || '';
            mainUrl = mainUrl.replace(/\/$/, '');
            iframe.src = mainUrl + '/user/cmspro/signin';
            iframe.frameBorder = '0';
            iframe.setAttribute('allowtransparency', 'true');
            iframeWrap.appendChild(iframe);

            modal.appendChild(header);
            modal.appendChild(iframeWrap);
            overlay.appendChild(modal);
            document.body.appendChild(overlay);

            // 禁止背景滚动
            document.body.style.overflow = 'hidden';

            // 显示动画
            requestAnimationFrame(function() {
                overlay.classList.add('show');
            });
        },

        /**
         * 关闭签到弹窗
         */
        closeSigninModal: function() {
            var overlay = document.getElementById('forumSigninModal');
            if (!overlay) return;
            overlay.classList.remove('show');
            setTimeout(function() {
                overlay.remove();
                document.body.style.overflow = '';
                // 关闭后刷新签到状态
                Forum.loadSigninStatus();
            }, 300);
        }
    };

    // DOM 加载完成后初始化
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', Forum.init.bind(Forum));
    } else {
        Forum.init();
    }

    // 暴露到全局，供页面内联脚本调用
    window.Forum = Forum;

    /**
     * 表情选择器组件
     * 提供常用表情面板，点击后插入到指定编辑器
     */
    window.ForumEmoji = {
        // 常用表情分类
        categories: [
            {
                name: '常用',
                emojis: ['😀','😂','🤣','😊','😍','🥰','😘','😜','😝','🤗','🤔','😎','🥳','😏','😢','😭','😤','😡','🤯','😱','🤮','🥴','😴','🤤','😈','👿','💀','👻','👽','🤖']
            },
            {
                name: '手势',
                emojis: ['👍','👎','👌','✌️','🤞','🤟','🤘','🤙','👋','🤚','✋','🖖','👏','🙌','🤝','🙏','💪','🤛','🤜','🖕']
            },
            {
                name: '爱心',
                emojis: ['❤️','🧡','💛','💚','💙','💜','🖤','🤍','🤎','💔','❣️','💕','💞','💓','💗','💖','💘','💝','💟','♥️']
            },
            {
                name: '自然',
                emojis: ['☀️','🌙','⭐','🌟','💫','🔥','💧','🌊','🌈','🌸','🌺','🌻','🌹','🍀','🍁','🍂','🍃','🌵','🎄','🌲']
            },
            {
                name: '物品',
                emojis: ['🎉','🎊','🎁','🎈','🎀','🏆','🥇','🏅','🎯','🎮','🎲','🎵','🎶','🎸','🎹','🎺','🎻','🎬','📷','💻']
            }
        ],

        // 当前显示的面板DOM
        panel: null,

        // 当前关联的编辑器实例
        currentEditor: null,

        /**
         * 切换表情面板显示
         * @param {HTMLElement} triggerEl 触发按钮元素
         * @param {Object} editor EasyMDE编辑器实例，或null表示普通textarea
         * @param {HTMLElement} textarea 关联的textarea元素（非EasyMDE时使用）
         */
        toggle: function(triggerEl, editor, textarea) {
            if (this.panel && this.panel.style.display !== 'none') {
                this.hide();
                return;
            }

            this.currentEditor = editor || null;
            this._currentTextarea = textarea || null;
            this.show(triggerEl);
        },

        /**
         * 显示表情面板
         */
        show: function(triggerEl) {
            if (!this.panel) {
                this.createPanel();
            }

            // 定位面板到按钮下方
            var rect = triggerEl.getBoundingClientRect();
            this.panel.style.top = (rect.bottom + window.scrollY + 4) + 'px';
            this.panel.style.left = rect.left + 'px';
            this.panel.style.display = 'block';

            // 点击外部关闭
            var self = this;
            setTimeout(function() {
                document.addEventListener('click', self._outsideClickHandler);
            }, 0);
        },

        /**
         * 隐藏表情面板
         */
        hide: function() {
            if (this.panel) {
                this.panel.style.display = 'none';
            }
            document.removeEventListener('click', this._outsideClickHandler);
        },

        /**
         * 外部点击关闭处理
         */
        _outsideClickHandler: function(e) {
            var panel = window.ForumEmoji.panel;
            if (panel && !panel.contains(e.target) && !e.target.closest('.forum-emoji-trigger')) {
                window.ForumEmoji.hide();
            }
        },

        /**
         * 创建表情面板DOM
         */
        createPanel: function() {
            var panel = document.createElement('div');
            panel.className = 'forum-emoji-panel';

            // 分类标签栏
            var tabs = document.createElement('div');
            tabs.className = 'forum-emoji-tabs';
            var self = this;

            this.categories.forEach(function(cat, index) {
                var tab = document.createElement('span');
                tab.className = 'forum-emoji-tab' + (index === 0 ? ' active' : '');
                tab.textContent = cat.name;
                tab.dataset.index = index;
                tab.addEventListener('click', function(e) {
                    e.stopPropagation();
                    // 切换分类
                    tabs.querySelectorAll('.forum-emoji-tab').forEach(function(t) { t.classList.remove('active'); });
                    this.classList.add('active');
                    contentArea.innerHTML = '';
                    self.renderEmojis(contentArea, cat.emojis);
                });
                tabs.appendChild(tab);
            });
            panel.appendChild(tabs);

            // 表情内容区
            var contentArea = document.createElement('div');
            contentArea.className = 'forum-emoji-content';
            this.renderEmojis(contentArea, this.categories[0].emojis);
            panel.appendChild(contentArea);

            document.body.appendChild(panel);
            this.panel = panel;
        },

        /**
         * 渲染表情列表
         */
        renderEmojis: function(container, emojis) {
            var self = this;
            emojis.forEach(function(emoji) {
                var span = document.createElement('span');
                span.className = 'forum-emoji-item';
                span.textContent = emoji;
                span.title = emoji;
                span.addEventListener('click', function(e) {
                    e.stopPropagation();
                    self.insertEmoji(emoji);
                });
                container.appendChild(span);
            });
        },

        /**
         * 插入表情到编辑器
         */
        insertEmoji: function(emoji) {
            if (this.currentEditor) {
                // EasyMDE编辑器
                var cm = this.currentEditor.codemirror;
                var cursor = cm.getCursor();
                cm.replaceRange(emoji, cursor);
                cm.focus();
            } else if (this._currentTextarea) {
                // 普通textarea
                var ta = this._currentTextarea;
                var start = ta.selectionStart;
                var end = ta.selectionEnd;
                var val = ta.value;
                ta.value = val.substring(0, start) + emoji + val.substring(end);
                ta.selectionStart = ta.selectionEnd = start + emoji.length;
                ta.focus();
            }
            this.hide();
        }
    };
})();
