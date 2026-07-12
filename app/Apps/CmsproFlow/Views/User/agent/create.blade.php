<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>AI 创建工作流</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        html, body { height: 100%; margin: 0; }
        .agent-main { display: flex; flex-direction: column; height: 100vh; background: #fff; }
        .agent-messages { flex: 1; overflow-y: auto; padding: 20px; }
        .agent-empty { text-align: center; color: #999; margin-top: 80px; }
        .agent-empty i { font-size: 48px; display: block; margin-bottom: 20px; }
        .agent-empty .tip { font-size: 13px; margin-top: 8px; color: #bbb; }

        /* 消息气泡 */
        .message { margin-bottom: 15px; max-width: 85%; position: relative; }
        .message-user { margin-left: auto; text-align: right; }
        .message-user .msg-role { text-align: right; }
        .message-user .msg-content { background: var(--primary, #1890ff); color: #fff; border-radius: 12px 12px 4px 12px; text-align: left; display: inline-block; }
        .message-ai { margin-right: auto; }
        .message-ai .msg-content { background: var(--bg-gray, #f5f7fa); border-radius: 12px 12px 12px 4px; }
        .msg-content { padding: 10px 14px; word-break: break-word; display: inline-block; }
        .msg-role { font-size: 12px; color: #999; margin-bottom: 4px; }
        .msg-content .result-actions { margin-top: 10px; }
        .msg-content .result-actions .layui-btn { margin-right: 6px; }

        /* 输入区 */
        .agent-input-area { padding: 12px 20px 16px; border-top: 1px solid var(--border, #ebeef5); position: relative; }
        .agent-toolbar { display: flex; align-items: center; gap: 14px; margin-bottom: 8px; }
        .agent-toolbar .tb-item { display: flex; align-items: center; gap: 6px; font-size: 13px; color: #666; }
        .agent-toolbar .tb-item select { height: 28px; line-height: 28px; padding: 0 24px 0 8px; border: 1px solid #e6e6e6; border-radius: 4px; background: #fff; font-size: 13px; color: #333; cursor: pointer; }
        .agent-toolbar .tb-item select.cat-select { min-width: 120px; }
        .agent-toolbar .tb-hint { margin-left: auto; font-size: 12px; color: #bbb; }

        /* 输入框容器 - textarea + 浮动按钮 */
        .input-wrap { position: relative; border: 1px solid #e6e6e6; border-radius: 8px; background: #fff; transition: border-color 0.2s; }
        .input-wrap:focus-within { border-color: var(--primary, #1890ff); box-shadow: 0 0 0 2px rgba(24,144,255,0.1); }
        .input-wrap textarea { display: block; width: 100%; border: none; outline: none; resize: none; padding: 10px 14px 44px; font-size: 14px; line-height: 1.6; min-height: 76px; max-height: 160px; background: transparent; box-sizing: border-box; }
        .input-wrap textarea::-webkit-scrollbar { width: 6px; }
        .input-wrap textarea::-webkit-scrollbar-thumb { background: #d9d9d9; border-radius: 3px; }
        .input-actions { position: absolute; right: 6px; bottom: 6px; display: flex; align-items: center; gap: 6px; z-index: 2; }
        .input-actions .action-btn { height: 30px; padding: 0 12px; border: 1px solid #e6e6e6; background: #fff; border-radius: 4px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 4px; color: #666; font-size: 13px; transition: all 0.2s; }
        .input-actions .action-btn:hover { color: var(--primary, #1890ff); border-color: var(--primary, #1890ff); background: #e6f7ff; }
        .input-actions .action-btn:disabled { cursor: not-allowed; opacity: 0.5; color: #999; border-color: #e6e6e6; background: #fff; }
        .input-actions .send-btn { width: auto; padding: 0 16px; height: 30px; background: var(--primary, #1890ff); color: #fff; border: none; border-radius: 4px; font-size: 13px; cursor: pointer; display: flex; align-items: center; gap: 4px; transition: all 0.2s; }
        .input-actions .send-btn:hover { background: #40a9ff; }
        .input-actions .send-btn:disabled { background: #d9d9d9; cursor: not-allowed; }

        /* / 命令下拉框 */
        .slash-dropdown { position: absolute; left: 20px; bottom: 100%; margin-bottom: 4px; max-height: 320px; overflow-y: auto; background: #fff; border: 1px solid #d9d9d9; border-radius: 8px; box-shadow: 0 6px 16px rgba(0,0,0,0.12); z-index: 1000; display: none; }
        .slash-dropdown.show { display: block; }
        .slash-dropdown .slash-group { padding: 4px 0; }
        .slash-dropdown .slash-group-title { padding: 6px 14px; font-size: 11px; color: #999; text-transform: uppercase; letter-spacing: 0.5px; }
        .slash-dropdown .slash-item { padding: 8px 14px; cursor: pointer; display: flex; align-items: center; gap: 8px; font-size: 13px; transition: background 0.15s; }
        .slash-dropdown .slash-item:hover, .slash-dropdown .slash-item.active { background: #e6f7ff; }
        .slash-dropdown .slash-item .slash-icon { width: 24px; text-align: center; font-size: 14px; flex-shrink: 0; }
        .slash-dropdown .slash-item .slash-name { font-weight: 500; color: #333; white-space: nowrap; }
        .slash-dropdown .slash-item .slash-desc { color: #999; font-size: 12px; margin-left: 4px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .slash-dropdown .slash-empty { padding: 16px 14px; text-align: center; color: #999; font-size: 13px; }
    </style>
</head>
<body>
<div class="agent-main">
    <div class="agent-messages" id="messageList">
        <div class="agent-empty" id="agentEmpty">
            <i class="fa fa-magic"></i>
            <p id="agentEmptyTitle">用一句话描述你想让 AI 自动完成的任务</p>
            <p class="tip">输入 <b>/</b> 可选择推荐模板，Ctrl+Enter 发送</p>
        </div>
    </div>

    <div class="agent-input-area">
        <div class="agent-toolbar">
            <div class="tb-item" id="runModeItem">
                <i class="fa fa-play-circle" style="color:#5fb878;"></i>
                <span>运行模式</span>
                <select id="agentRunMode">
                    <option value="1">在线执行</option>
                    <option value="2">Win客户端</option>
                    <option value="3">Linux客户端</option>
                </select>
            </div>
            <div class="tb-item" id="categoryItem">
                <i class="fa fa-folder-o" style="color:#faad14;"></i>
                <span>分类</span>
                <select id="agentCategoryId" class="cat-select">
                    <option value="0">无分类</option>
                </select>
            </div>
            <div class="tb-item">
                <i class="fa fa-cube" style="color:#1890ff;"></i>
                <span>AI 模型</span>
                <select id="agentModel">
                    <option value="">默认模型</option>
                </select>
            </div>
            <span class="tb-hint" id="toolbarHint">输入 / 选择推荐模板</span>
        </div>

        <div class="input-wrap" id="inputWrap">
            <textarea id="agentPrompt" placeholder="用一句话描述你想让 AI 自动完成的任务；示例：每天凌晨 3 点抓取论坛热门帖子，用 AI 生成摘要发布到首页&#10;输入 / 选择推荐模板，Ctrl+Enter 发送，Enter 换行"></textarea>
            <div class="input-actions">
                <button class="action-btn" id="agentOptimizeBtn" title="AI 优化提示词"><i class="fa fa-magic"></i> 优化</button>
                <button class="send-btn" id="agentCreateBtn"><i class="fa fa-paper-plane"></i> 生成工作流</button>
            </div>
        </div>
        <div class="slash-dropdown" id="slashDropdown"></div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['layer', 'jquery', 'form'], function () {
    var layer = layui.layer, $ = layui.jquery, form = layui.form;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: {
            401: function () {
                layer.msg('登录已过期，请重新登录', { icon: 2, time: 1500 }, function () {
                    top.location.href = '/login';
                });
            }
        }
    });

    form.render('select');

    // ===== 运行模式解析：create（新建）/ refine（完善）/ suggest（补充节点）=====
    // refine、suggest 由设计器以 iframe 方式打开并通过 URL 传参，
    // 通过父页暴露的 window.__flowDesignerBridge 读取画布上下文并回写结果，
    // 三种模式共用同一套对话式 UI，避免设计器与本页重复维护交互逻辑。
    function getQuery(name) {
        var m = new RegExp('[?&]' + name + '=([^&]*)').exec(location.search);
        return m ? decodeURIComponent(m[1]) : '';
    }
    var pageMode = getQuery('mode') || 'create';
    if (pageMode !== 'refine' && pageMode !== 'suggest') { pageMode = 'create'; }
    var pageFlowId = parseInt(getQuery('flow_id'), 10) || 0;
    var pageFromNode = getQuery('from_node') || '';
    // 父页桥接对象（仅 refine/suggest 需要）
    var bridge = null;
    try { bridge = window.parent && window.parent.__flowDesignerBridge ? window.parent.__flowDesignerBridge : null; } catch (e) { bridge = null; }

    var agent = {
        slashItems: [],
        slashLoaded: false,
        slashLoading: false,
        slashActiveIndex: -1,
        sending: false,
        optimizing: false,

        escapeHtml: function (str) {
            return String(str == null ? '' : str)
                .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        },
        escapeAttr: function (str) {
            return this.escapeHtml(str).replace(/"/g, '&quot;');
        },

        // 加载推荐模板作为 / 命令项
        loadSlashCommands: function (callback) {
            var self = this;
            if (self.slashLoaded) { if (callback) callback(); return; }
            if (self.slashLoading) {
                var check = setInterval(function () {
                    if (self.slashLoaded) { clearInterval(check); if (callback) callback(); }
                }, 50);
                return;
            }
            self.slashLoading = true;
            $.get('{{ route("cmspro.flow.user_api.agent.templates") }}', function (res) {
                var items = [];
                if (res.code === 0 && res.data) {
                    $.each(res.data, function (i, group) {
                        $.each(group.templates || [], function (j, tpl) {
                            items.push({
                                name: tpl.name,
                                desc: tpl.description || '',
                                icon: tpl.icon || 'fa fa-file-o',
                                group: group.label || '推荐模板',
                                hint: tpl.prompt_hint || ('用 ' + tpl.name + ' 模板创建一个工作流')
                            });
                        });
                    });
                }
                self.slashItems = items;
                self.slashLoaded = true;
                self.slashLoading = false;
                if (callback) callback();
            });
        },

        showSlashDropdown: function (filter) {
            var self = this;
            var $dd = $('#slashDropdown');
            filter = (filter || '').toLowerCase();

            $dd.width($('#agentPrompt').outerWidth());

            var filtered = self.slashItems;
            if (filter) {
                filtered = $.grep(self.slashItems, function (item) {
                    return item.name.toLowerCase().indexOf(filter) >= 0 || item.desc.toLowerCase().indexOf(filter) >= 0;
                });
            }

            if (filtered.length === 0) {
                $dd.html('<div class="slash-empty">未找到匹配的推荐模板</div>');
            } else {
                // 按 group 分组
                var groups = {};
                var order = [];
                $.each(filtered, function (i, item) {
                    if (!groups[item.group]) { groups[item.group] = []; order.push(item.group); }
                    groups[item.group].push(item);
                });
                var html = '';
                $.each(order, function (gi, gname) {
                    html += '<div class="slash-group"><div class="slash-group-title">' + self.escapeHtml(gname) + '</div>';
                    $.each(groups[gname], function (ii, item) {
                        html += '<div class="slash-item" data-name="' + self.escapeAttr(item.name) + '" data-hint="' + self.escapeAttr(item.hint) + '">' +
                            '<span class="slash-icon"><i class="' + self.escapeAttr(item.icon) + '"></i></span>' +
                            '<span class="slash-name">' + self.escapeHtml(item.name) + '</span>' +
                            (item.desc ? '<span class="slash-desc">' + self.escapeHtml(item.desc) + '</span>' : '') +
                            '</div>';
                    });
                    html += '</div>';
                });
                $dd.html(html);

                $dd.find('.slash-item').on('mousedown', function (e) {
                    e.preventDefault();
                    self.insertSlashCommand($(this).data('hint'));
                });
            }

            self.slashActiveIndex = filtered.length > 0 ? 0 : -1;
            self.updateSlashActive();
            $dd.addClass('show');
        },

        hideSlashDropdown: function () {
            $('#slashDropdown').removeClass('show').empty();
            this.slashActiveIndex = -1;
        },

        navigateSlashDropdown: function (direction) {
            var $items = $('#slashDropdown .slash-item');
            if ($items.length === 0) return;
            if (direction === 'up') {
                this.slashActiveIndex = this.slashActiveIndex <= 0 ? $items.length - 1 : this.slashActiveIndex - 1;
            } else {
                this.slashActiveIndex = this.slashActiveIndex >= $items.length - 1 ? 0 : this.slashActiveIndex + 1;
            }
            this.updateSlashActive();
            var $active = $items.eq(this.slashActiveIndex);
            if ($active.length) { $active[0].scrollIntoView({ block: 'nearest' }); }
        },

        updateSlashActive: function () {
            $('#slashDropdown .slash-item').removeClass('active').eq(this.slashActiveIndex).addClass('active');
        },

        selectSlashItem: function () {
            var $active = $('#slashDropdown .slash-item.active');
            if ($active.length) { this.insertSlashCommand($active.data('hint')); }
        },

        // 用选中模板的 prompt_hint 替换光标前的 /xxx
        insertSlashCommand: function (hint) {
            var input = $('#agentPrompt')[0];
            var val = input.value;
            var cursorPos = input.selectionStart;

            var slashStart = cursorPos;
            while (slashStart > 0 && val[slashStart - 1] !== '/') { slashStart--; }
            if (slashStart > 0 && val[slashStart - 1] === '/') { slashStart--; }

            var before = val.substring(0, slashStart);
            var after = val.substring(cursorPos);
            var newVal = before + hint + after;
            $(input).val(newVal);
            input.focus();
            var newPos = before.length + hint.length;
            input.setSelectionRange(newPos, newPos);
            $(input).trigger('input');

            this.hideSlashDropdown();
        },

        checkSlashTrigger: function (input) {
            var val = input.value;
            var cursorPos = input.selectionStart;

            var slashPos = -1;
            for (var i = cursorPos - 1; i >= 0; i--) {
                if (val[i] === '/') {
                    if (i === 0 || val[i - 1] === ' ' || val[i - 1] === '\n') { slashPos = i; }
                    break;
                }
                if (val[i] === ' ' || val[i] === '\n') break;
            }

            if (slashPos >= 0) {
                var filter = val.substring(slashPos + 1, cursorPos);
                var self = this;
                if (!self.slashLoaded && !self.slashLoading) {
                    $('#slashDropdown').html('<div class="slash-empty">加载中...</div>').addClass('show');
                }
                self.loadSlashCommands(function () { self.showSlashDropdown(filter); });
            } else {
                this.hideSlashDropdown();
            }
        },

        appendMessage: function (role, html) {
            $('#agentEmpty').remove();
            var cls = role === 'user' ? 'message-user' : 'message-ai';
            var roleName = role === 'user' ? '我' : 'AI 助手';
            var $msg = $('<div class="message ' + cls + '"><div class="msg-role">' + roleName + '</div><div class="msg-content">' + html + '</div></div>');
            $('#messageList').append($msg);
            var $box = $('#messageList');
            $box.scrollTop($box[0].scrollHeight);
            return $msg;
        },

        sendMessage: function () {
            var self = this;
            if (self.sending) return;
            var prompt = $('#agentPrompt').val().trim();
            if (!prompt) {
                layer.msg(pageMode === 'create' ? '请先描述任务' : '请先描述你的要求', { icon: 2 });
                return;
            }

            self.appendMessage('user', self.escapeHtml(prompt).replace(/\n/g, '<br>'));
            $('#agentPrompt').val('');
            $('#agentPrompt')[0].style.height = 'auto';

            if (pageMode === 'refine') { self.sendRefine(prompt); return; }
            if (pageMode === 'suggest') { self.sendSuggest(prompt); return; }
            self.sendCreate(prompt);
        },

        // 新建工作流
        sendCreate: function (prompt) {
            var self = this;
            var $thinking = self.appendMessage('ai', '<i class="fa fa-spinner fa-spin"></i> AI 正在分析并生成工作流...');
            self.sending = true;
            $('#agentCreateBtn').prop('disabled', true);

            $.ajax({
                type: 'POST',
                url: '{{ route("cmspro.flow.user_api.agent.create") }}',
                data: {
                    prompt: prompt,
                    run_mode: $('#agentRunMode').val(),
                    model_id: $('#agentModel').val() || null,
                    parent_id: parseInt($('#agentCategoryId').val()) || 0
                },
                success: function (res) {
                    if (res.code === 0) {
                        var html = '<i class="fa fa-check-circle" style="color:#5fb878;"></i> ' + self.escapeHtml(res.message || '工作流创建成功');
                        html += '<div class="result-actions">';
                        html += '<a href="{{ url("user/cmspro/flow/designer") }}/' + res.data.flow_id + '" class="layui-btn layui-btn-sm" target="_blank">打开设计器</a>';
                        html += '<a href="{{ url("user/cmspro/flow/execute") }}/' + res.data.flow_id + '" class="layui-btn layui-btn-sm layui-btn-normal" target="_blank">执行流程</a>';
                        html += '</div>';
                        $thinking.find('.msg-content').html(html);
                    } else {
                        $thinking.find('.msg-content').html('<i class="fa fa-times-circle" style="color:#FF5722;"></i> ' + self.escapeHtml(res.message || '创建失败'));
                    }
                },
                error: function () {
                    $thinking.find('.msg-content').html('<i class="fa fa-times-circle" style="color:#FF5722;"></i> 网络错误，请检查网络后重试');
                },
                complete: function () { self.afterSend(); }
            });
        },

        // 完善整个工作流（覆盖当前画布）
        sendRefine: function (instruction) {
            var self = this;
            if (!bridge || !pageFlowId) {
                self.appendMessage('ai', '<i class="fa fa-times-circle" style="color:#FF5722;"></i> 无法读取设计器画布，请从设计器打开');
                return;
            }
            var context = bridge.collectFlowData();
            var $thinking = self.appendMessage('ai', '<i class="fa fa-spinner fa-spin"></i> AI 正在结合现有节点完善工作流...');
            self.sending = true;
            $('#agentCreateBtn').prop('disabled', true);

            $.ajax({
                type: 'POST',
                url: '{{ route("cmspro.flow.user_api.agent.refine") }}',
                contentType: 'application/json',
                data: JSON.stringify({
                    flow_id: pageFlowId,
                    instruction: instruction,
                    model_id: $('#agentModel').val() || null,
                    context: { nodes: context.nodes, lines: context.lines }
                }),
                success: function (res) {
                    if (res.code === 0) {
                        $thinking.find('.msg-content').html('<i class="fa fa-check-circle" style="color:#5fb878;"></i> ' + self.escapeHtml(res.message || 'AI 已完善工作流，画布已刷新'));
                        try { bridge.reloadCanvas(); } catch (e) {}
                    } else {
                        $thinking.find('.msg-content').html('<i class="fa fa-times-circle" style="color:#FF5722;"></i> ' + self.escapeHtml(res.message || 'AI 完善失败'));
                    }
                },
                error: function () {
                    $thinking.find('.msg-content').html('<i class="fa fa-times-circle" style="color:#FF5722;"></i> 请求失败，请检查网络或 AI 模型配置');
                },
                complete: function () { self.afterSend(); }
            });
        },

        // 为选中节点补充下游节点（增量插入当前画布）
        sendSuggest: function (hint) {
            var self = this;
            if (!bridge || !pageFlowId || !pageFromNode) {
                self.appendMessage('ai', '<i class="fa fa-times-circle" style="color:#FF5722;"></i> 无法读取设计器画布或未选中节点，请从设计器打开');
                return;
            }
            var context = bridge.collectFlowData();
            var $thinking = self.appendMessage('ai', '<i class="fa fa-spinner fa-spin"></i> AI 正在为选中节点补充下游节点...');
            self.sending = true;
            $('#agentCreateBtn').prop('disabled', true);

            $.ajax({
                type: 'POST',
                url: '{{ route("cmspro.flow.user_api.agent.suggest") }}',
                contentType: 'application/json',
                data: JSON.stringify({
                    flow_id: pageFlowId,
                    from_node_no: pageFromNode,
                    hint: hint,
                    model_id: $('#agentModel').val() || null,
                    context: { nodes: context.nodes, lines: context.lines }
                }),
                success: function (res) {
                    if (res.code !== 0) {
                        $thinking.find('.msg-content').html('<i class="fa fa-times-circle" style="color:#FF5722;"></i> ' + self.escapeHtml(res.message || 'AI 补充失败'));
                        return;
                    }
                    var data = res.data || {};
                    if (!data.nodes || data.nodes.length === 0) {
                        $thinking.find('.msg-content').html('<i class="fa fa-exclamation-circle" style="color:#FF9800;"></i> AI 未返回可用的建议节点');
                        return;
                    }
                    try {
                        bridge.insertSuggestedNodes(pageFromNode, data.nodes, data.edges || []);
                        $thinking.find('.msg-content').html('<i class="fa fa-check-circle" style="color:#5fb878;"></i> 已向画布插入 ' + data.nodes.length + ' 个 AI 建议节点');
                    } catch (e) {
                        $thinking.find('.msg-content').html('<i class="fa fa-times-circle" style="color:#FF5722;"></i> 插入节点失败：' + self.escapeHtml(e.message || ''));
                    }
                },
                error: function () {
                    $thinking.find('.msg-content').html('<i class="fa fa-times-circle" style="color:#FF5722;"></i> 请求失败，请检查网络或 AI 模型配置');
                },
                complete: function () { self.afterSend(); }
            });
        },

        afterSend: function () {
            this.sending = false;
            $('#agentCreateBtn').prop('disabled', false);
            var $box = $('#messageList');
            $box.scrollTop($box[0].scrollHeight);
        },

        // AI 优化提示词：把当前输入框内容改写得更清晰后回填
        optimizePrompt: function () {
            var self = this;
            if (self.optimizing) return;
            var text = $('#agentPrompt').val().trim();
            if (!text) {
                layer.msg('请先输入要优化的内容', { icon: 2 });
                return;
            }

            self.optimizing = true;
            var $btn = $('#agentOptimizeBtn');
            $btn.prop('disabled', true);
            var loading = layer.load(1, { shade: 0.1 });

            $.ajax({
                type: 'POST',
                url: '{{ route("cmspro.flow.user_api.agent.optimize") }}',
                data: {
                    text: text,
                    model_id: $('#agentModel').val() || null
                },
                success: function (res) {
                    if (res.code === 0 && res.data && res.data.optimized) {
                        $('#agentPrompt').val(res.data.optimized).trigger('input');
                        layer.msg('已优化', { icon: 1, time: 1000 });
                    } else {
                        layer.msg(res.message || '优化失败', { icon: 2 });
                    }
                },
                error: function () {
                    layer.msg('请求失败，请检查网络后重试', { icon: 2 });
                },
                complete: function () {
                    self.optimizing = false;
                    $btn.prop('disabled', false);
                    layer.close(loading);
                }
            });
        }
    };

    // 加载用户可用模型列表
    $.get('{{ route("cmspro.flow.user_api.model.options") }}', function (res) {
        if (res.code === 0 && res.data) {
            var opts = '<option value="">默认模型</option>';
            res.data.forEach(function (m) {
                var tag = m.is_default ? '（默认）' : '';
                opts += '<option value="' + m.id + '">' + m.name + ' (' + m.model + ')' + tag + '</option>';
            });
            $('#agentModel').html(opts);
            // refine/suggest 模式：默认选中父页设计器已选的模型，保持一致
            if (pageMode !== 'create' && bridge && typeof bridge.getSelectedModelId === 'function') {
                var pid = bridge.getSelectedModelId();
                if (pid) { $('#agentModel').val(String(pid)); }
            }
            form.render('select');
        }
    });

    // 按运行模式调整界面文案（refine=完善，suggest=补充节点）
    (function applyMode() {
        if (pageMode === 'create') { return; }
        // 完善/补充无需选择运行模式和分类（沿用当前流程的），隐藏这些选择器
        $('#runModeItem').hide();
        $('#categoryItem').hide();
        $('#toolbarHint').hide();
        if (pageMode === 'refine') {
            $('#agentEmptyTitle').text('用一句话描述你希望如何完善当前工作流');
            $('#agentPrompt').attr('placeholder', '例如：在数据抓取后增加一个 AI 摘要节点，再增加邮件通知，最后归档\n完善会结合现有节点重新生成并覆盖当前画布，Ctrl+Enter 发送');
            $('#agentCreateBtn').html('<i class="fa fa-comments"></i> 开始完善');
        } else if (pageMode === 'suggest') {
            $('#agentEmptyTitle').text('描述希望为选中节点补充的下游节点（可选）');
            $('#agentPrompt').attr('placeholder', '例如：补充一个发送邮件通知的节点\n留空则由 AI 自动判断，Ctrl+Enter 发送');
            $('#agentCreateBtn').html('<i class="fa fa-magic"></i> 补充节点');
        }
    })();

    // 键盘：/ 下拉导航 + Ctrl+Enter 发送
    $('#agentPrompt').on('keydown', function (e) {
        var $dd = $('#slashDropdown');
        if ($dd.hasClass('show')) {
            if (e.keyCode === 38) { e.preventDefault(); agent.navigateSlashDropdown('up'); return; }
            if (e.keyCode === 40) { e.preventDefault(); agent.navigateSlashDropdown('down'); return; }
            if (e.keyCode === 13 && !e.shiftKey) { e.preventDefault(); agent.selectSlashItem(); return; }
            if (e.keyCode === 27) { e.preventDefault(); agent.hideSlashDropdown(); return; }
        }
        if (e.keyCode === 13 && (e.ctrlKey || e.metaKey)) {
            e.preventDefault();
            agent.sendMessage();
        }
    });

    // textarea 自适应高度 + / 触发检测
    $('#agentPrompt').on('input', function () {
        this.style.height = 'auto';
        this.style.height = Math.min(this.scrollHeight, 160) + 'px';
        agent.checkSlashTrigger(this);
    });

    // 点击外部关闭 / 下拉框
    $(document).on('mousedown', function (e) {
        var $dd = $('#slashDropdown');
        if ($dd.hasClass('show') && !$(e.target).closest('#slashDropdown').length && !$(e.target).is('#agentPrompt')) {
            agent.hideSlashDropdown();
        }
    });

    $('#agentCreateBtn').on('click', function () {
        agent.sendMessage();
    });

    $('#agentOptimizeBtn').on('click', function () {
        agent.optimizePrompt();
    });

    // 加载流程分类（仅用户自己的分类，树结构）
    $.get('{{ route("cmspro.flow.user_api.flow.categories", ["only_user" => 1]) }}', function(res){
        if(res.code === 0 && res.data && res.data.length){
            var $sel = $('#agentCategoryId');
            function walk(items, depth){
                $.each(items, function(i, n){
                    var prefix = '';
                    for(var d=0; d<depth; d++){ prefix += '— '; }
                    $sel.append('<option value="'+n.id+'">'+prefix+$('<div></div>').text(n.name).html()+'</option>');
                    if(n.children && n.children.length){
                        walk(n.children, depth+1);
                    }
                });
            }
            walk(res.data, 0);
        }
    });
});
</script>
</body>
</html>
