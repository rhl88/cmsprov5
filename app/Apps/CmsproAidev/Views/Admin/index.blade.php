<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>AI开发助手 - 对话开发</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <link rel="stylesheet" href="{{ asset('apps/cmspro.aidev/css/highlight-github.min.css') }}">
    <style>
        .aidev-container { display: flex; height: calc(100vh - 60px); }
        .aidev-sidebar { width: 260px; border-right: 1px solid var(--border, #ebeef5); background: var(--bg-gray, #f5f7fa); overflow-y: auto; flex-shrink: 0; }
        .aidev-main { flex: 1; display: flex; flex-direction: column; background: #fff; min-width: 0; }
        .aidev-header { padding: 15px 20px; border-bottom: 1px solid var(--border, #ebeef5); display: flex; justify-content: space-between; align-items: center; }
        .aidev-messages { flex: 1; overflow-y: auto; padding: 20px; }
        .aidev-input-area { padding: 15px 20px; border-top: 1px solid var(--border, #ebeef5); position: relative; }
        .aidev-input { padding: 8px 12px; line-height: 1.5; font-size: 14px; }
        /* 输入框容器 - textarea + 浮动按钮 */
        .input-wrap { position: relative; border: 1px solid #e6e6e6; border-radius: 8px; background: #fff; transition: border-color 0.2s; }
        .input-wrap:focus-within { border-color: var(--primary, #1890ff); box-shadow: 0 0 0 2px rgba(24,144,255,0.1); }
        .input-wrap textarea { display: block; width: 100%; border: none; outline: none; resize: none; padding: 10px 14px 44px; font-size: 14px; line-height: 1.6; min-height: 76px; max-height: 160px; background: transparent; box-sizing: border-box; }
        .input-wrap textarea::-webkit-scrollbar { width: 6px; }
        .input-wrap textarea::-webkit-scrollbar-thumb { background: #d9d9d9; border-radius: 3px; }
        .input-actions { position: absolute; right: 6px; bottom: 6px; display: flex; align-items: center; gap: 6px; z-index: 2; }
        .input-actions .action-btn { width: 30px; height: 30px; border: none; background: transparent; border-radius: 4px; cursor: pointer; display: flex; align-items: center; justify-content: center; color: #999; font-size: 14px; transition: all 0.2s; }
        .input-actions .action-btn:hover { color: var(--primary, #1890ff); background: #e6f7ff; }
        .input-actions .action-btn:disabled { cursor: not-allowed; opacity: 0.4; }
        .input-actions .action-btn:disabled:hover { color: #999; background: transparent; }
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

        /* 右侧文件树面板 */
        .aidev-filetree { width: 300px; border-left: 1px solid var(--border, #ebeef5); background: var(--bg-gray, #f5f7fa); display: flex; flex-direction: column; flex-shrink: 0; transition: width 0.2s ease; overflow: hidden; }
        .aidev-filetree.collapsed { width: 0; border-left: none; }
        .aidev-filetree-header { padding: 12px 15px; border-bottom: 1px solid var(--border, #ebeef5); display: flex; justify-content: space-between; align-items: center; white-space: nowrap; }
        .aidev-filetree-header h4 { margin: 0; font-size: 14px; overflow: hidden; text-overflow: ellipsis; }
        .aidev-filetree-body { flex: 1; overflow-y: auto; padding: 4px 0; }
        .aidev-filetree-empty { text-align: center; color: #999; padding: 30px 15px; font-size: 13px; }

        /* 文件树项 */
        .tree-item { display: flex; align-items: center; padding: 5px 12px; cursor: pointer; font-size: 13px; white-space: nowrap; position: relative; }
        .tree-item:hover { background: #e6f7ff; }
        .tree-item .tree-icon { width: 16px; text-align: center; margin-right: 6px; flex-shrink: 0; }
        .tree-item .tree-icon.fa-folder { color: #faad14; }
        .tree-item .tree-icon.fa-folder-open { color: #faad14; }
        .tree-item .tree-icon.fa-file-code-o { color: #1890ff; }
        .tree-item .tree-icon.fa-css3 { color: #1572b6; }
        .tree-item .tree-icon.fa-file-image-o { color: #52c41a; }
        .tree-item .tree-name { overflow: hidden; text-overflow: ellipsis; }
        .tree-item .tree-actions { display: none; margin-left: auto; padding-left: 8px; gap: 6px; flex-shrink: 0; }
        .tree-item .tree-actions i { font-size: 12px; padding: 2px; }
        .tree-item:hover .tree-actions { display: flex; }
        .tree-item .tree-actions .act-ref { color: var(--primary, #1890ff); }
        .tree-item .tree-actions .act-ref:hover { color: #096dd9; }
        .tree-item .tree-actions .act-edit { color: #faad14; }
        .tree-item .tree-actions .act-edit:hover { color: #d48806; }
        .tree-children { padding-left: 16px; }
        .tree-children.collapsed { display: none; }

        /* 消息 */
        .message { margin-bottom: 15px; max-width: 85%; position: relative; }
        .message-user { margin-left: auto; text-align: right; }
        .message-user .msg-role { text-align: right; }
        .message-user .msg-content { background: var(--primary, #1890ff); color: #fff; border-radius: 12px 12px 4px 12px; text-align: left; display: inline-block; }
        .message-ai { margin-right: auto; }
        .message-ai .msg-content { background: var(--bg-gray, #f5f7fa); border-radius: 12px 12px 12px 4px; }
        .msg-content { padding: 10px 14px; word-break: break-word; }
        .msg-role { font-size: 12px; color: #999; margin-bottom: 4px; }
        .msg-delete { position: absolute; top: 0; cursor: pointer; color: #fff; font-size: 14px; padding: 4px 6px; display: none; line-height: 1; }
        .message:hover .msg-delete { display: block; }
        .msg-delete:hover { color: #ff4d4f; }
        .message-user .msg-delete { top: 22px; right: 0px; }
        .message-ai .msg-delete { right: 0px; left: auto; top: 22px; color: #ccc; }
        .msg-files { margin-top: 8px; font-size: 12px; color: #666; }
        .msg-files .file-item { padding: 2px 0; }
        .msg-files .file-success { color: #52c41a; }
        .msg-files .file-error { color: #ff4d4f; }

        /* 项目列表 */
        .project-item { padding: 10px 15px; cursor: pointer; border-bottom: 1px solid #eee; position: relative; }
        .project-item:hover { background: #e6f7ff; }
        .project-item.active { background: #e6f7ff; border-left: 3px solid var(--primary, #1890ff); }
        .project-item .project-name { font-weight: 500; }
        .project-item .project-id { font-size: 12px; color: #999; }
        .project-item .project-actions { position: absolute; right: 10px; top: 50%; transform: translateY(-50%); display: none; gap: 8px; align-items: center; }
        .project-item:hover .project-actions { display: flex; }
        .project-item .project-actions .btn-edit { color: var(--primary, #1890ff); cursor: pointer; font-size: 14px; }
        .project-item .project-actions .btn-edit:hover { color: #096dd9; }
        .project-item .project-actions .btn-export { color: #52c41a; cursor: pointer; font-size: 14px; }
        .project-item .project-actions .btn-export:hover { color: #389e0d; }
        .project-item .project-actions .btn-del { color: #ff4d4f; cursor: pointer; font-size: 14px; }
        .project-item .project-actions .btn-del:hover { color: #cf1322; }
        .sidebar-header { padding: 15px; border-bottom: 1px solid var(--border, #ebeef5); }
        .sidebar-nav { padding: 10px 15px; border-top: 1px solid var(--border, #ebeef5); }
        .sidebar-nav-item { display: block; padding: 8px 12px; color: #666; text-decoration: none; border-radius: 6px; font-size: 13px; }
        .sidebar-nav-item:hover { background: var(--bg-gray, #f5f7fa); color: var(--primary, #1890ff); }
        .sidebar-nav-item i { margin-right: 6px; }
        .import-app-item { padding: 10px 12px; border: 1px solid #e8e8e8; border-radius: 6px; margin-bottom: 8px; cursor: pointer; transition: all 0.2s; }
        .import-app-item:hover { border-color: var(--primary, #1890ff); background: #e6f7ff; }
        .import-app-item .app-name { font-weight: 500; font-size: 14px; }
        .import-app-item .app-meta { font-size: 12px; color: #999; margin-top: 3px; }
        .import-app-item .app-desc { font-size: 12px; color: #666; margin-top: 4px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .btn-group { display: flex; gap: 8px; }
        .loading-dots:after { content: '...'; animation: dots 1.5s steps(4, end) infinite; }
        @keyframes dots { 0%, 20% { content: '.'; } 40% { content: '..'; } 60%, 100% { content: '...'; } }
        .new-project-form { padding: 20px 30px; }
        .new-project-form .layui-form-item { margin-bottom: 18px; }
        .new-project-form .layui-form-label { width: 80px; }
        .new-project-form .layui-input-block { margin-left: 100px; }
        .new-project-form .layui-input { width: 320px; }
        .new-project-form .layui-textarea { width: 320px; min-height: 80px; }

        /* Markdown 渲染样式 */
        .msg-markdown { line-height: 1.6; }
        .msg-markdown p { margin: 8px 0; }
        .msg-markdown p:first-child { margin-top: 0; }
        .msg-markdown p:last-child { margin-bottom: 0; }
        .msg-markdown pre { background: #f6f8fa; padding: 12px; border-radius: 6px; overflow-x: auto; margin: 8px 0; }
        .msg-markdown code { background: #f0f0f0; padding: 2px 4px; border-radius: 3px; font-size: 13px; font-family: Consolas, Monaco, 'Courier New', monospace; }
        .msg-markdown pre code { background: none; padding: 0; font-size: 13px; }
        /* 代码块折叠 */
        .code-block { position: relative; margin: 8px 0; border: 1px solid #e8e8e8; border-radius: 6px; overflow: hidden; }
        .code-block .code-block-header { display: flex; justify-content: space-between; align-items: center; padding: 6px 12px; background: #f0f2f5; border-bottom: 1px solid #e8e8e8; font-size: 12px; }
        .code-block .code-block-header .lang-tag { color: #666; font-family: Consolas, Monaco, monospace; }
        .code-block .code-block-header .btn-toggle { cursor: pointer; color: #1890ff; user-select: none; }
        .code-block .code-block-header .btn-toggle:hover { color: #096dd9; }
        .code-block.collapsed pre { max-height: 120px; overflow: hidden; position: relative; }
        .code-block.collapsed pre::after { content: ''; position: absolute; bottom: 0; left: 0; right: 0; height: 40px; background: linear-gradient(transparent, #f6f8fa); pointer-events: none; }
        .code-block pre { margin: 0; border-radius: 0; border: none; }
        /* Artisan 命令执行按钮样式 */
        .artisan-cmd-line { display: flex; justify-content: space-between; align-items: center; padding: 2px 0; }
        .artisan-cmd-line + .artisan-cmd-line { border-top: 1px dashed #eee; }
        .artisan-cmd-text { flex: 1; font-family: Consolas, Monaco, monospace; white-space: pre-wrap; word-break: break-all; }
        .artisan-run-btn { margin-left: 12px; padding: 2px 10px; border: 1px solid #52c41a; background: #f6ffed; color: #52c41a; border-radius: 3px; cursor: pointer; font-size: 12px; white-space: nowrap; transition: all 0.2s; }
        .artisan-run-btn:hover { background: #52c41a; color: #fff; }
        .artisan-run-btn:disabled { cursor: not-allowed; opacity: 0.6; }
        .artisan-result { margin: 4px 0 8px; padding: 8px 12px; border-radius: 4px; font-size: 13px; }
        .artisan-result.success { background: #f6ffed; border: 1px solid #b7eb8f; }
        .artisan-result.error { background: #fff2f0; border: 1px solid #ffccc7; }
        .artisan-result-header { font-weight: 600; margin-bottom: 4px; }
        .artisan-result.success .artisan-result-header { color: #52c41a; }
        .artisan-result.error .artisan-result-header { color: #ff4d4f; }
        .artisan-result-output { margin: 4px 0 0; padding: 8px; background: #fff; border-radius: 3px; font-family: Consolas, Monaco, monospace; font-size: 12px; max-height: 300px; overflow-y: auto; white-space: pre-wrap; word-break: break-all; }
        .msg-markdown ul, .msg-markdown ol { padding-left: 20px; margin: 8px 0; }
        .msg-markdown li { margin: 4px 0; }
        .msg-markdown blockquote { border-left: 4px solid #ddd; padding-left: 12px; color: #666; margin: 8px 0; }
        .msg-markdown h1, .msg-markdown h2, .msg-markdown h3, .msg-markdown h4 { margin: 12px 0 8px; font-weight: 600; }
        .msg-markdown h1 { font-size: 1.4em; }
        .msg-markdown h2 { font-size: 1.2em; }
        .msg-markdown h3 { font-size: 1.1em; }
        .msg-markdown table { border-collapse: collapse; margin: 8px 0; width: 100%; }
        .msg-markdown th, .msg-markdown td { border: 1px solid #ddd; padding: 6px 10px; text-align: left; }
        .msg-markdown th { background: #f6f8fa; font-weight: 600; }
        .msg-markdown a { color: var(--primary, #1890ff); text-decoration: none; }
        .msg-markdown a:hover { text-decoration: underline; }
        .msg-markdown hr { border: none; border-top: 1px solid #ddd; margin: 12px 0; }
        .msg-markdown strong { font-weight: 600; }
        /* 继续生成按钮 */
        .msg-continue { display: flex; align-items: center; gap: 10px; margin-top: 10px; padding-top: 10px; border-top: 1px dashed #e8e8e8; }
        .msg-continue .continue-hint { font-size: 12px; color: #999; }
        @media (max-width: 480px) { .msg-continue { flex-direction: column; align-items: flex-start; } }

        /* 思考过程面板（始终显示，可滚动） */
        /* 工具调用面板（蓝色，类似 thinking 面板） */
        .tool-call-panel { background: #e6f7ff; border: 1px solid #91d5ff; border-radius: 6px; margin-bottom: 6px; }
        .tool-call-header { padding: 6px 12px; font-size: 12px; color: #096dd9; display: flex; align-items: center; gap: 6px; cursor: pointer; }
        .tool-call-header .tool-call-args { color: #999; font-size: 11px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 200px; }
        .tool-call-header .tool-call-status { margin-left: auto; font-size: 11px; }
        .tool-call-header .tool-toggle { font-size: 10px; color: #096dd9; }
        .tool-call-body { padding: 8px 12px; border-top: 1px dashed #91d5ff; display: none; max-height: 320px; overflow-y: auto; font-size: 12px; }
        .tool-call-panel.expanded .tool-call-body { display: block; }
        .tool-call-panel.expanded .tool-toggle::before { content: '收起'; }
        .tool-call-panel .tool-toggle::before { content: '展开'; }
        .tool-call-body pre { margin: 0; white-space: pre-wrap; word-break: break-all; font-size: 12px; background: #fff; padding: 6px; border-radius: 4px; }
        .tool-calls-container { margin-bottom: 8px; }

        .thinking-panel { background: #f7f9fc; border-left: 2px solid #c5cdd9; border-radius: 3px; margin-bottom: 8px; }
        .thinking-panel-header { padding: 6px 12px 0; font-size: 11px; font-weight: 600; color: #9aa3b2; display: flex; align-items: center; gap: 6px; letter-spacing: 0.5px; }
        .thinking-panel-body { padding: 4px 8px 8px; font-size: 12px; color: #8a94a6; font-style: italic; max-height: 180px; overflow-y: auto; white-space: pre-wrap; word-break: break-word; line-height: 1.5; }

        /* 模型选择器 + 会话列表 */
        .header-toolbar { display: flex; align-items: center; gap: 10px; flex: 1; }
        .header-toolbar .model-selector-wrap { display: flex; align-items: center; gap: 6px; margin: 0; padding: 0; }
        .header-toolbar .model-selector-wrap label { font-size: 13px; color: #666; white-space: nowrap; margin: 0; }
        .header-toolbar .model-selector-wrap .layui-form-select { width: 300px; }
        .header-toolbar .search-box { display: flex; align-items: center; gap: 4px; margin-left: 12px; }
        .header-toolbar .search-box input { width: 180px; height: 32px; padding: 0 10px; border: 1px solid #d9d9d9; border-radius: 4px; font-size: 13px; }
        .header-toolbar .search-box button { height: 32px; }

        .session-section { border-top: 1px solid var(--border, #ebeef5); }
        .session-section-header { padding: 8px 15px; font-size: 12px; color: #999; display: flex; justify-content: space-between; align-items: center; background: var(--bg-gray, #f5f7fa); }
        .session-section-header .btn-new-session { color: var(--primary, #1890ff); cursor: pointer; font-size: 12px; }
        .session-list { max-height: 240px; overflow-y: auto; }
        .session-item { padding: 8px 12px; cursor: pointer; font-size: 13px; border-bottom: 1px solid #f0f0f0; position: relative; }
        .session-item:hover { background: #e6f7ff; }
        .session-item.active { background: #e6f7ff; border-left: 3px solid var(--primary, #1890ff); }
        .session-item .session-title { font-weight: 500; color: #333; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; padding-right: 50px; }
        .session-item .session-meta { font-size: 11px; color: #999; margin-top: 2px; }
        .session-item .session-actions { position: absolute; right: 8px; top: 50%; transform: translateY(-50%); display: none; gap: 6px; }
        .session-item:hover .session-actions { display: flex; }
        .session-item .session-actions i { font-size: 12px; padding: 2px; color: #999; cursor: pointer; }
        .session-item .session-actions i:hover { color: var(--primary, #1890ff); }

        /* 消息操作栏 + token 显示 */
        .msg-actions { font-size: 11px; color: #999; margin-top: 6px; display: flex; gap: 12px; align-items: center; flex-wrap: wrap; }
        .msg-actions .act-item { cursor: pointer; display: inline-flex; align-items: center; gap: 3px; }
        .msg-actions .act-item:hover { color: var(--primary, #1890ff); }
        .msg-actions .act-token { color: #bbb; }
        .msg-actions .act-model { color: #bbb; font-style: italic; }
        .message-user .msg-actions { justify-content: flex-end; }

        /* 图片预览 */
        .image-preview-list { display: flex; gap: 8px; margin-bottom: 8px; flex-wrap: wrap; }
        .image-preview-item { position: relative; width: 80px; height: 80px; border-radius: 4px; overflow: hidden; border: 1px solid #e8e8e8; }
        .image-preview-item img { width: 100%; height: 100%; object-fit: cover; }
        .image-preview-remove { position: absolute; top: 2px; right: 2px; background: rgba(0,0,0,0.6); color: #fff; border-radius: 50%; width: 18px; height: 18px; text-align: center; line-height: 18px; cursor: pointer; font-size: 11px; }
        .image-preview-remove:hover { background: rgba(0,0,0,0.85); }
        .image-thumb-list { display: flex; gap: 6px; margin-top: 6px; flex-wrap: wrap; }
        .image-thumb-list img { width: 60px; height: 60px; object-fit: cover; border-radius: 4px; border: 1px solid #e8e8e8; cursor: zoom-in; }

        /* 输入区工具按钮 */
        .input-toolbar { display: flex; gap: 6px; align-items: center; }
        .input-toolbar .tool-btn { width: 32px; height: 32px; border: 1px solid #d9d9d9; background: #fff; border-radius: 4px; cursor: pointer; display: flex; align-items: center; justify-content: center; color: #666; }
        .input-toolbar .tool-btn:hover { color: var(--primary, #1890ff); border-color: var(--primary, #1890ff); }
        .input-toolbar .tool-btn.active { color: var(--primary, #1890ff); border-color: var(--primary, #1890ff); }
        .input-wrap.dragover { border-color: var(--primary, #1890ff) !important; background: #e6f7ff; }

        /* @引用文件搜索弹窗 */
        .ref-dropdown { position: absolute; left: 20px; bottom: 100%; margin-bottom: 4px; max-height: 320px; overflow-y: auto; background: #fff; border: 1px solid #d9d9d9; border-radius: 8px; box-shadow: 0 6px 16px rgba(0,0,0,0.12); z-index: 1000; display: none; min-width: 360px; }
        .ref-dropdown.show { display: block; }
        .ref-dropdown .ref-item { padding: 8px 14px; cursor: pointer; font-size: 13px; display: flex; align-items: center; gap: 8px; }
        .ref-dropdown .ref-item:hover, .ref-dropdown .ref-item.active { background: #e6f7ff; }
        .ref-dropdown .ref-item .ref-icon { color: #1890ff; width: 16px; text-align: center; }
        .ref-dropdown .ref-empty { padding: 16px 14px; text-align: center; color: #999; font-size: 13px; }

        /* Diff 预览面板 */
        .diff-viewer { position: fixed; top: 0; right: 0; bottom: 0; width: 60%; background: #fff; box-shadow: -4px 0 16px rgba(0,0,0,0.1); z-index: 10000; display: none; }
        .diff-viewer.show { display: flex; flex-direction: column; }
        .diff-viewer-header { padding: 12px 20px; border-bottom: 1px solid #ebeef5; display: flex; justify-content: space-between; align-items: center; }
        .diff-viewer-body { flex: 1; overflow-y: auto; font-family: Consolas, Monaco, monospace; font-size: 12px; }
        .diff-stats { padding: 8px 20px; background: #f5f7fa; font-size: 12px; color: #666; border-bottom: 1px solid #ebeef5; }
        .diff-line { padding: 2px 12px; font-family: monospace; font-size: 12px; white-space: pre-wrap; word-break: break-all; }
        .diff-line.added { background: #f6ffed; color: #52c41a; }
        .diff-line.removed { background: #fff2f0; color: #ff4d4f; }
        .diff-line.context { color: #999; }
        .diff-line.meta { background: #f0f2f5; color: #666; font-weight: 600; }

        /* 搜索高亮 */
        .search-highlight { background: #fffacd; padding: 0 2px; border-radius: 2px; }
        .message.search-match { box-shadow: 0 0 0 2px #faad14; }
    </style>
    <style>
        /* ===== 沉浸模式样式 ===== */
        .aidev-immersive .pear-admin-nav,
        .aidev-immersive .pear-admin-sidebar-wrapper,
        .aidev-immersive .layui-side,
        .aidev-immersive .layui-nav-tree,
        .aidev-immersive .layui-body,
        .aidev-immersive .admin-header,
        .aidev-immersive .pear-admin-tab,
        .aidev-immersive .pear-admin-breadcrumb { display: none !important; }
        .aidev-immersive .pear-container { margin: 0 !important; padding: 0 !important; width: 100vw !important; height: 100vh !important; max-width: none !important; }
        .aidev-immersive .aidev-container { height: 100vh !important; }
        .aidev-immersive .layui-card,
        .aidev-immersive .layui-card-body { height: 100%; }
        .aidev-immersive .aidev-sidebar { height: 100vh; }
    </style>
</head>
<body>
<script>
    // 沉浸模式检测：URL 含 ?immersive=1 时隐藏 Pear Admin 布局
    (function() {
        if (window.location.search.indexOf('immersive=1') !== -1) {
            document.documentElement.classList.add('aidev-immersive');
            document.body.classList.add('aidev-immersive');
            // 自动进入浏览器全屏隐藏地址栏
            setTimeout(function(){
                var el = document.documentElement;
                if(el.requestFullscreen){
                    el.requestFullscreen().catch(function(err){
                        document.addEventListener('click', function tryFull(){
                            el.requestFullscreen().catch(function(){});
                            document.removeEventListener('click', tryFull);
                        });
                    });
                }
            }, 500);
            // 退出全屏时关闭窗口
            document.addEventListener('fullscreenchange', function onFs(){
                if(!document.fullscreenElement){
                    document.removeEventListener('fullscreenchange', onFs);
                    window.close();
                }
            });
        }
    })();
</script>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-body" style="padding: 0;">
            <div class="aidev-container">
                <!-- 侧边栏 -->
                <div class="aidev-sidebar">
                    <div class="sidebar-header">
                        <div class="btn-group" style="width: 100%;">
                            <button class="pear-btn pear-btn-primary" style="flex: 1;" onclick="aidev.openNewProjectDialog()">
                                <i class="fa fa-plus"></i> 新建项目
                            </button>
                            <button class="pear-btn pear-btn-normal" style="flex: 1;" onclick="aidev.openImportAppDialog()">
                                <i class="fa fa-download"></i> 导入应用
                            </button>
                        </div>
                    </div>
                <div id="projectList"></div>
                <div class="session-section" id="sessionSection" style="display:none;">
                    <div class="session-section-header">
                        <span>会话列表</span>
                        <span class="btn-new-session" onclick="aidev.createNewSession()"><i class="fa fa-plus"></i> 新建</span>
                    </div>
                    <div class="session-list" id="sessionList"></div>
                </div>
                <div class="sidebar-nav">
                    <a href="javascript:;" class="sidebar-nav-item" title="管理规则和技能" onclick="aidev.openManagePanel()">
                        <i class="fa fa-cog"></i> 规则与技能管理
                    </a>
                </div>
                </div>

                <!-- 主对话区域 -->
                <div class="aidev-main">
                    <div class="aidev-header">
                        <div class="header-toolbar">
                            <h3 id="currentProjectName">请选择或创建一个项目</h3>
                            <div class="model-selector-wrap layui-form">
                                <label>模型：</label>
                                <select id="modelSelector" lay-filter="modelSelector"></select>
                            </div>
                            <div class="search-box">
                                <input type="text" id="searchInput" placeholder="搜索当前会话..." class="layui-input">
                                <button class="pear-btn pear-btn-sm" id="searchBtn" title="搜索"><i class="fa fa-search"></i></button>
                                <button class="pear-btn pear-btn-sm" id="searchClearBtn" title="清除高亮" style="display:none;"><i class="fa fa-times"></i></button>
                            </div>
                        </div>
                        <div class="btn-group">
                            <button class="pear-btn pear-btn-sm pear-btn-default" onclick="aidev.openNewWindow()" title="新窗口打开（沉浸式）">
                                <i class="fa fa-external-link"></i>
                            </button>
                            <button class="pear-btn pear-btn-sm pear-btn-default" id="toggleFileTreeBtn" onclick="aidev.toggleFileTree()" title="文件树">
                                <i class="fa fa-folder"></i>
                            </button>
                        </div>
                    </div>
                    <div class="aidev-messages" id="messageList">
                        <div style="text-align: center; color: #999; margin-top: 100px;">
                            <i class="fa fa-magic" style="font-size: 48px; display: block; margin-bottom: 20px;"></i>
                            <p>在左侧选择项目，或创建新项目开始AI开发</p>
                        </div>
                    </div>
                    <div class="aidev-input-area">
                        <div class="image-preview-list" id="imagePreviewList" style="display:none;"></div>
                        <div class="input-wrap" id="inputDropzone">
                            <textarea id="messageInput" placeholder="描述你的需求，如：生成一个博客应用的骨架... 使用 @文件名 引用文件&#10;输入 / 选择规则或技能，拖拽/粘贴图片，Ctrl+Enter发送，Enter换行" disabled></textarea>
                            <div class="input-actions">
                                <button class="action-btn" id="uploadImageBtn" title="上传图片" disabled><i class="fa fa-image"></i></button>
                                <button class="action-btn" id="optimizePromptBtn" title="优化 prompt" disabled><i class="fa fa-magic"></i></button>
                                <button class="send-btn" id="sendBtn" onclick="aidev.sendMessage()" disabled><i class="fa fa-paper-plane"></i> 发送</button>
                            </div>
                            <input type="file" id="imageFileInput" accept="image/*" multiple style="display:none;">
                        </div>
                        <div class="slash-dropdown" id="slashDropdown"></div>
                        <div class="ref-dropdown" id="refDropdown"></div>
                    </div>
                </div>

                <!-- 右侧文件树面板 -->
                <div class="aidev-filetree collapsed" id="fileTreePanel">
                    <div class="aidev-filetree-header">
                        <h4 id="fileTreeTitle">文件浏览</h4>
                        <i class="fa fa-times" style="cursor: pointer; color: #999;" onclick="aidev.toggleFileTree()" title="关闭"></i>
                    </div>
                    <div class="aidev-filetree-body" id="fileTreeContent">
                        <div class="aidev-filetree-empty">选择项目后加载文件列表</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Diff 预览面板 -->
<div class="diff-viewer" id="diffViewer">
    <div class="diff-viewer-header">
        <h4 id="diffTitle" style="margin:0;">代码差异预览</h4>
        <button class="pear-btn pear-btn-sm" onclick="aidev.closeDiffViewer()"><i class="fa fa-times"></i> 关闭</button>
    </div>
    <div class="diff-stats" id="diffStats"></div>
    <div class="diff-viewer-body" id="diffBody"></div>
</div>

<!-- 新建项目弹窗 -->
<div id="newProjectDialog" style="display: none; padding: 0;">
    <form class="layui-form new-project-form" lay-filter="newProjectForm">
        <div class="layui-form-item">
            <label class="layui-form-label">项目名称</label>
            <div class="layui-input-block">
                <input type="text" name="name" required lay-verify="required" placeholder="如：博客应用开发" class="layui-input">
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">应用ID</label>
            <div class="layui-input-block">
                <input type="text" name="app_id" required lay-verify="required" placeholder="如：cmspro.blog" class="layui-input">
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">描述</label>
            <div class="layui-input-block">
                <textarea name="description" placeholder="应用功能描述" class="layui-textarea"></textarea>
            </div>
        </div>
        <div class="layui-form-item" style="text-align: right; padding-right: 30px;">
            <button class="pear-btn" type="button" onclick="aidev.closeNewProjectDialog()">取消</button>
            <button class="pear-btn pear-btn-primary" lay-submit lay-filter="createProject">创建</button>
        </div>
    </form>
</div>

<!-- 编辑项目弹窗 -->
<div id="editProjectDialog" style="display: none; padding: 0;">
    <form class="layui-form new-project-form" lay-filter="editProjectForm">
        <input type="hidden" name="id">
        <div class="layui-form-item">
            <label class="layui-form-label">项目名称</label>
            <div class="layui-input-block">
                <input type="text" name="name" required lay-verify="required" placeholder="如：博客应用开发" class="layui-input">
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">应用ID</label>
            <div class="layui-input-block">
                <input type="text" name="app_id" class="layui-input" disabled style="background: #f5f5f5; color: #999;">
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">描述</label>
            <div class="layui-input-block">
                <textarea name="description" placeholder="应用功能描述" class="layui-textarea"></textarea>
            </div>
        </div>
        <div class="layui-form-item" style="text-align: right; padding-right: 30px;">
            <button class="pear-btn" type="button" onclick="aidev.closeEditProjectDialog()">取消</button>
            <button class="pear-btn pear-btn-primary" lay-submit lay-filter="editProject">保存</button>
        </div>
    </form>
</div>

<!-- 导入应用弹窗 -->
<div id="importAppDialog" style="display: none; padding: 0;">
    <div style="padding: 15px 20px;">
        <div style="background: #fffbe6; border: 1px solid #ffe58f; border-radius: 4px; padding: 8px 12px; margin-bottom: 12px; font-size: 13px; color: #ad6800;">
            <i class="fa fa-exclamation-triangle"></i>
            导入已安装应用后，如通过AI修改代码，将导致本地应用与应用市场版本不一致，后续应用市场更新可能覆盖您的修改。
        </div>
        <div class="layui-form-item" style="margin-bottom: 10px;" lay-filter="importAppForm">
            <div class="layui-input-block" style="margin-left: 0;">
                <input type="text" id="importAppSearch" class="layui-input" placeholder="搜索应用名称..." lay-affix="search" style="height: 32px; font-size: 13px;">
            </div>
        </div>
        <div id="installedAppList" style="max-height: 260px; overflow-y: auto;">
            <div style="text-align: center; color: #999; padding: 20px;">加载中...</div>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script src="{{ asset('apps/cmspro.aidev/js/marked.min.js') }}"></script>
<script src="{{ asset('apps/cmspro.aidev/js/highlight.min.js') }}"></script>
<script>
layui.use(['jquery', 'form', 'layer', 'table', 'upload'], function(){
    var $ = layui.jquery;
    var form = layui.form;
    var layer = layui.layer;
    var table = layui.table;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    // 配置 marked
    if (typeof marked !== 'undefined') {
        marked.setOptions({
            breaks: true,
            gfm: true,
            highlight: function(code, lang) {
                if (typeof hljs !== 'undefined') {
                    if (lang && hljs.getLanguage(lang)) {
                        return hljs.highlight(code, { language: lang }).value;
                    }
                    return hljs.highlightAuto(code).value;
                }
                return code;
            }
        });
    }

    window.aidev = {
        currentProjectId: null,
        currentProjectName: '',
        currentSessionId: null,
        currentModelId: null,
        models: [],
        sessions: [],
        pendingImages: [],
        searchKeyword: '',
        searchMatchIds: [],
        searchMatchIndex: -1,
        isLoading: false,

        init: function() {
            this.loadProjects();
            this.loadModels();
            this.bindImageUpload();
            this.bindOptimizePrompt();
            this.bindSearchBox();
            this.bindThinkingPanelEvents();
            this.bindImagePaste();
            this.bindRefTrigger();
        },

        /**
         * 新窗口打开页面，沉浸式使用
         * 自动隐藏 Pear Admin 侧边栏，仅保留对话界面
         */
        openNewWindow: function() {
            var url = window.location.href.split('?')[0] + '?immersive=1';
            window.open(url, '_blank', 'width='+screen.width+',height='+screen.height+',menubar=no,toolbar=no,location=no,status=no');
        },

        loadProjects: function() {
            var self = this;
            $.get('/api/admin/cmspro/aidev/projects', function(res) {
                if (res.code === 0) {
                    var html = '';
                    $.each(res.data, function(i, item) {
                        html += '<div class="project-item" data-id="' + item.id + '" data-name="' + self.escapeAttr(item.name) + '">' +
                            '<div class="project-name">' + self.escapeHtml(item.name) + '</div>' +
                            '<div class="project-id">' + self.escapeHtml(item.app_id) + '</div>' +
                            '<div class="project-actions">' +
                            '<i class="fa fa-download btn-export" title="导出对话" onclick="event.stopPropagation(); aidev.exportProject(' + item.id + ', \'' + self.escapeAttr(item.name) + '\')"></i>' +
                            '<i class="fa fa-pencil btn-edit" title="编辑名称" onclick="event.stopPropagation(); aidev.editProjectName(' + item.id + ', this)"></i>' +
                            '<i class="fa fa-trash-o btn-del" title="删除项目" onclick="event.stopPropagation(); aidev.deleteProject(' + item.id + ', \'' + self.escapeAttr(item.name) + '\')"></i>' +
                            '</div>' +
                            '</div>';
                    });
                    $('#projectList').html(html);

                    $('.project-item').on('click', function(e) {
                            if ($(e.target).hasClass('btn-del') || $(e.target).hasClass('btn-export')) return;
                        $('.project-item').removeClass('active');
                        $(this).addClass('active');
                        var id = $(this).data('id');
                        var name = $(this).data('name');
                        aidev.selectProject(id, name);
                    });

                    // 恢复当前选中项
                    if (self.currentProjectId) {
                        $('.project-item[data-id="' + self.currentProjectId + '"]').addClass('active');
                    }
                }
            });
        },

        selectProject: function(id, name) {
            this.currentProjectId = id;
            this.currentProjectName = name || ('项目 #' + id);
            this.currentSessionId = null;
            $('#messageInput').prop('disabled', false);
            $('#sendBtn').prop('disabled', false);
            $('#uploadImageBtn').prop('disabled', false);
            $('#optimizePromptBtn').prop('disabled', false);
            $('#currentProjectName').text(this.currentProjectName);
            // 先显示加载中，等会话列表加载完成后再触发 loadHistory（按 session 维度）
            $('#messageList').html('<div style="text-align: center; color: #999; margin-top: 50px;">加载中...</div>');
            this.loadSessions(id);
            this.loadFileTree(id);
            this.loadSlashCommands(); // 预加载 / 命令列表
        },

        loadHistory: function(projectId) {
            var self = this;
            var list = $('#messageList');
            list.html('<div style="text-align: center; color: #999; margin-top: 50px;">加载中...</div>');
            // 优先按 session 加载；若没有 currentSessionId，回退到项目维度
            var url, params;
            if (self.currentSessionId) {
                url = '/api/admin/cmspro/aidev/sessions/' + self.currentSessionId + '/conversations';
                params = {};
            } else {
                url = '/api/admin/cmspro/aidev/projects/' + projectId + '/conversations';
                params = {};
            }
            $.get(url, params, function(res) {
                if (res.code === 0 && res.data.length > 0) {
                    var html = '';
                    $.each(res.data, function(i, item) {
                        html += self.renderMessage(item.role, item.content, item.generated_files, item.id, {
                            thinkingContent: item.thinking_content || '',
                            model: item.model || '',
                            tokensUsed: item.tokens_used || 0,
                            inputImages: item.input_images || [],
                            createTime: item.create_time || ''
                        });
                    });
                    list.html(html);
                    self.scrollToBottom();
                } else {
                    list.html('<div style="text-align: center; color: #999; margin-top: 50px;">开始新的对话...</div>');
                }
            });
        },

        /**
         * 渲染单条消息（支持思考面板、操作按钮、token 显示、图片缩略图）
         * @param {string} role - user / assistant
         * @param {string} content - 正文
         * @param {Array|string} files - 生成的文件列表
         * @param {number} id - 对话 ID
         * @param {Object} opts - { thinkingContent, model, tokensUsed, inputImages, createTime }
         */
        renderMessage: function(role, content, files, id, opts) {
            opts = opts || {};
            var isUser = role === 'user';
            var icon = isUser ? 'fa-user' : 'fa-robot';
            var roleName = isUser ? '我' : 'AI助手';
            var self = this;
            var filesHtml = '';

            if (files && files.length > 0) {
                filesHtml = '<div class="msg-files"><strong>生成文件：</strong>';
                $.each(files, function(i, file) {
                    if (typeof file === 'string') {
                        filesHtml += '<div class="file-item file-success"><i class="fa fa-check-circle"></i> ' + file + '</div>';
                    } else {
                        var status = file.status === 'success' ? 'file-success' : 'file-error';
                        var icon2 = file.status === 'success' ? 'fa-check-circle' : 'fa-times-circle';
                        filesHtml += '<div class="file-item ' + status + '"><i class="fa ' + icon2 + '"></i> ' + file.path + '</div>';
                    }
                });
                filesHtml += '</div>';
            }

            var contentHtml;
            if (isUser) {
                contentHtml = this.escapeHtml(content).replace(/\n/g, '<br>');
            } else {
                contentHtml = this.renderMarkdown(content);
            }

            // 思考过程面板（仅 AI 消息，且 thinkingContent 非空）
            var thinkingHtml = '';
            if (!isUser && opts.thinkingContent) {
                thinkingHtml = '<div class="thinking-panel" data-msg-id="' + (id || '') + '">' +
                    '<div class="thinking-panel-header"><i class="fa fa-lightbulb-o"></i> 思考过程</div>' +
                    '<div class="thinking-panel-body">' + self.escapeHtml(opts.thinkingContent) + '</div>' +
                    '</div>';
            }

            // 用户消息的图片缩略图
            var imagesHtml = '';
            if (isUser && opts.inputImages && opts.inputImages.length > 0) {
                imagesHtml = '<div class="image-thumb-list">';
                $.each(opts.inputImages, function(i, img) {
                    var src = (typeof img === 'string') ? img : (img.url || img.path || '');
                    if (src) {
                        imagesHtml += '<img src="' + self.escapeAttr(src) + '" onclick="aidev.previewImage(this.src)">';
                    }
                });
                imagesHtml += '</div>';
            }

            // 删除按钮（仅历史消息）
            var deleteBtn = '';
            if (id) {
                deleteBtn = '<i class="fa fa-times msg-delete" title="删除此对话" onclick="aidev.deleteConversation(' + id + ', event)"></i>';
            }

            // 操作栏
            var actionsHtml = self.renderMessageActions(role, id, opts);

            return '<div class="message message-' + (isUser ? 'user' : 'ai') + '" data-msg-id="' + (id || '') + '">' +
                '<div class="msg-role"><i class="fa ' + icon + '"></i> ' + roleName +
                (opts.createTime ? ' <span style="color:#bbb;font-size:11px;margin-left:8px;">' + self.escapeHtml(opts.createTime) + '</span>' : '') +
                '</div>' +
                thinkingHtml +
                '<div class="msg-content' + (isUser ? '' : ' msg-markdown') + '">' + contentHtml + '</div>' +
                imagesHtml +
                deleteBtn +
                filesHtml +
                actionsHtml +
                '</div>';
        },

        /**
         * 渲染消息底部操作栏：复制 / 重新生成（AI）/ 编辑（user）/ Fork（AI）+ token 显示
         */
        renderMessageActions: function(role, id, opts) {
            var isUser = role === 'user';
            var html = '<div class="msg-actions">';
            if (id) {
                html += '<span class="act-item" onclick="aidev.copyMessage(' + id + ')"><i class="fa fa-copy"></i> 复制</span>';
                if (isUser) {
                    html += '<span class="act-item" onclick="aidev.editMessage(' + id + ')"><i class="fa fa-pencil"></i> 编辑</span>';
                } else {
                    html += '<span class="act-item" onclick="aidev.regenerateMessage(' + id + ')"><i class="fa fa-refresh"></i> 重新生成</span>';
                    html += '<span class="act-item" onclick="aidev.forkFromMessage(' + id + ')"><i class="fa fa-code-fork"></i> Fork</span>';
                }
            }
            if (!isUser && opts.tokensUsed) {
                html += '<span class="act-token"><i class="fa fa-bolt"></i> ' + opts.tokensUsed + ' tokens</span>';
            }
            if (!isUser && opts.model) {
                html += '<span class="act-model">' + this.escapeHtml(opts.model) + '</span>';
            }
            html += '</div>';
            return html;
        },

        /**
         * 渲染思考过程面板的 HTML 片段（用于流式追加）
         */
        renderThinkingPanelHtml: function(streamId) {
            return '<div class="thinking-panel" id="thinking-' + streamId + '">' +
                '<div class="thinking-panel-header"><i class="fa fa-lightbulb-o"></i> 思考过程</div>' +
                '<div class="thinking-panel-body"></div>' +
                '</div>';
        },

        bindThinkingPanelEvents: function() {
            // 思考面板始终可见，无需折叠切换
        },

        previewImage: function(src) {
            layer.open({
                type: 1,
                title: false,
                shadeClose: true,
                area: ['80%', '80%'],
                content: '<img src="' + src + '" style="width:100%;height:100%;object-fit:contain;">'
            });
        },

        renderMarkdown: function(text) {
            var html;
            if (typeof marked !== 'undefined' && typeof marked.parse === 'function') {
                try {
                    html = marked.parse(text);
                } catch (e) {
                    // Markdown 解析失败时降级为纯文本
                    return this.escapeHtml(text).replace(/\n/g, '<br>');
                }
            } else {
                html = this.escapeHtml(text).replace(/\n/g, '<br>');
            }
            // 包裹代码块，默认折叠
            html = this.wrapCodeBlocks(html);
            // 增强 Artisan 命令代码块，添加"执行"按钮
            html = this.enhanceArtisanBlocks(html);
            return html;
        },

        /**
         * 将 <pre><code> 包裹为可折叠的代码块
         */
        wrapCodeBlocks: function(html) {
            // 匹配 <pre><code class="language-xxx">...</code></pre>
            return html.replace(/<pre><code(\s[^>]*)?>([\s\S]*?)<\/code><\/pre>/g, function(match, attrs, code) {
                var lang = 'code';
                if (attrs) {
                    var m = attrs.match(/class="[^"]*language-(\w+)/);
                    if (m) { lang = m[1]; }
                }
                return '<div class="code-block collapsed">' +
                    '<div class="code-block-header">' +
                    '<span class="lang-tag">' + lang + '</span>' +
                    '<span class="btn-toggle" data-action="code-toggle">展开</span>' +
                    '</div>' +
                    '<pre><code' + (attrs || '') + '>' + code + '</code></pre>' +
                    '</div>';
            });
        },

        /**
         * 增强 Artisan 命令代码块，添加"执行"按钮
         * 检测代码块中是否包含 php artisan 命令，如果是则为每条命令添加执行按钮
         */
        enhanceArtisanBlocks: function(html) {
            var self = this;
            // 查找包含 php artisan 的代码块
            return html.replace(/<div class="code-block[^"]*">([\s\S]*?)<\/div>/g, function(match, inner) {
                // 检测代码块内容是否包含 php artisan 命令
                if (inner.indexOf('php artisan') === -1 && inner.indexOf('php&nbsp;artisan') === -1) {
                    return match;
                }

                // 为每行 php artisan 命令添加执行按钮
                var enhanced = inner.replace(/<code>([\s\S]*?)<\/code>/g, function(codeMatch, codeContent) {
                    var lines = codeContent.split('\n');
                    var result = [];
                    for (var i = 0; i < lines.length; i++) {
                        var line = lines[i];
                        // 解码 HTML 实体
                        var decoded = line.replace(/&nbsp;/g, ' ').replace(/&amp;/g, '&').replace(/&lt;/g, '<').replace(/&gt;/g, '>').replace(/&quot;/g, '"');
                        // 匹配 php artisan 命令（可能带注释）
                        var cmdMatch = decoded.match(/^\s*(php\s+artisan\s+\S+(?:\s+[^\s#]*)*)\s*(?:#.*)?$/);
                        if (cmdMatch) {
                            var cmd = cmdMatch[1].trim();
                            var escapedCmd = self.escapeHtml(cmd);
                            result.push('<div class="artisan-cmd-line">' +
                                '<span class="artisan-cmd-text">' + line + '</span>' +
                                '<button class="artisan-run-btn" data-cmd="' + escapedCmd + '" onclick="aidev.runArtisanCmd(this)">' +
                                '<i class="fa fa-play"></i> 执行' +
                                '</button>' +
                                '</div>');
                        } else {
                            result.push(line);
                        }
                    }
                    return '<code>' + result.join('\n') + '</code>';
                });

                return enhanced;
            });
        },

        /**
         * 执行 Artisan 命令
         */
        runArtisanCmd: function(btn) {
            var cmd = btn.getAttribute('data-cmd');
            var $btn = $(btn);
            var $line = $btn.closest('.artisan-cmd-line');

            if (!cmd) return;

            // 防止重复点击
            if ($btn.prop('disabled')) return;

            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> 执行中...');

            $.ajax({
                url: '/api/admin/cmspro/aidev/artisan/run',
                type: 'POST',
                dataType: 'json',
                data: { command: cmd },
                success: function(res) {
                    $btn.prop('disabled', false).html('<i class="fa fa-play"></i> 执行');
                    if (res.code === 0 && res.data) {
                        var output = res.data.output || '(无输出)';
                        var success = res.data.success;
                        var exitCode = res.data.exit_code;
                        var html = '<div class="artisan-result ' + (success ? 'success' : 'error') + '">' +
                            '<div class="artisan-result-header">' +
                            '<i class="fa ' + (success ? 'fa-check-circle' : 'fa-times-circle') + '"></i> ' +
                            (success ? '执行成功' : '执行失败') + ' (退出码: ' + exitCode + ')' +
                            '</div>' +
                            '<pre class="artisan-result-output">' + aidev.escapeHtml(output) + '</pre>' +
                            '</div>';
                        // 移除旧结果，添加新结果
                        $line.next('.artisan-result').remove();
                        $line.after(html);
                    } else {
                        layer.msg(res.message || '执行失败', { icon: 2 });
                    }
                },
                error: function() {
                    $btn.prop('disabled', false).html('<i class="fa fa-play"></i> 执行');
                    layer.msg('请求失败', { icon: 2 });
                }
            });
        },

        // ========== 文件树相关方法 ==========

        toggleFileTree: function() {
            var $panel = $('#fileTreePanel');
            $panel.toggleClass('collapsed');
        },

        toggleToolPanel: function(el) {
            $(el).closest('.tool-call-panel').toggleClass('expanded');
        },

        loadFileTree: function(projectId) {
            var self = this;
            var $content = $('#fileTreeContent');
            $content.html('<div class="aidev-filetree-empty">加载中...</div>');

            // 自动展开面板
            $('#fileTreePanel').removeClass('collapsed');

            $.get('/api/admin/cmspro/aidev/file-tree', { project_id: projectId }, function(res) {
                if (res.code !== 0 || !res.data || res.data.length === 0) {
                    $content.html('<div class="aidev-filetree-empty">该应用目录为空</div>');
                    return;
                }
                var html = self.renderFileTree(res.data, '');
                $content.html(html);
                self.bindFileTreeEvents();

                // 更新标题
                $('#fileTreeTitle').text(self.currentProjectName + ' - 文件');
            });
        },

        renderFileTree: function(items) {
            var self = this;
            var html = '';
            $.each(items, function(i, item) {
                if (item.type === 'directory') {
                    html += '<div class="tree-item tree-dir" data-path="' + self.escapeAttr(item.path) + '">';
                    html += '<i class="fa fa-folder tree-icon"></i>';
                    html += '<span class="tree-name">' + self.escapeHtml(item.name) + '</span>';
                    html += '<span class="tree-actions">';
                    html += '<i class="fa fa-commenting-o act-ref" title="引用目录到对话" data-action="reference"></i>';
                    html += '</span>';
                    html += '</div>';
                    html += '<div class="tree-children collapsed" data-parent="' + self.escapeAttr(item.path) + '">';
                    if (item.children && item.children.length > 0) {
                        html += self.renderFileTree(item.children);
                    }
                    html += '</div>';
                } else {
                    var icon = self.getFileIcon(item.name);
                    html += '<div class="tree-item tree-file" data-path="' + self.escapeAttr(item.path) + '">';
                    html += '<i class="fa ' + icon + ' tree-icon"></i>';
                    html += '<span class="tree-name">' + self.escapeHtml(item.name) + '</span>';
                    html += '<span class="tree-actions">';
                    html += '<i class="fa fa-commenting-o act-ref" title="引用到对话" data-action="reference"></i>';
                    html += '<i class="fa fa-pencil act-edit" title="编辑文件" data-action="edit"></i>';
                    html += '</span>';
                    html += '</div>';
                }
            });
            return html;
        },

        getFileIcon: function(fileName) {
            if (fileName.endsWith('.blade.php')) return 'fa-file-code-o';
            var ext = fileName.split('.').pop().toLowerCase();
            var iconMap = {
                'php': 'fa-file-code-o', 'css': 'fa-css3', 'js': 'fa-file-code-o',
                'json': 'fa-file-o', 'svg': 'fa-file-image-o', 'png': 'fa-file-image-o',
                'jpg': 'fa-file-image-o', 'gif': 'fa-file-image-o', 'sql': 'fa-database',
                'md': 'fa-file-text-o', 'xml': 'fa-file-code-o', 'env': 'fa-cog',
                'txt': 'fa-file-text-o', 'lock': 'fa-lock'
            };
            return iconMap[ext] || 'fa-file-o';
        },

        bindFileTreeEvents: function() {
            var self = this;

            // 目录展开/折叠
            $('#fileTreeContent').off('click.treeDir').on('click.treeDir', '.tree-dir', function() {
                var $children = $(this).next('.tree-children');
                $children.toggleClass('collapsed');
                var $icon = $(this).find('.tree-icon');
                if ($children.hasClass('collapsed')) {
                    $icon.removeClass('fa-folder-open').addClass('fa-folder');
                } else {
                    $icon.removeClass('fa-folder').addClass('fa-folder-open');
                }
            });

            // 文件操作按钮
            $('#fileTreeContent').off('click.treeAction').on('click.treeAction', '.tree-actions i', function(e) {
                e.stopPropagation();
                var action = $(this).data('action');
                var path = $(this).closest('.tree-item').data('path');
                if (action === 'reference') {
                    self.referenceFile(path);
                } else if (action === 'edit') {
                    self.editFile(path);
                }
            });
        },

        referenceFile: function(path) {
            var input = $('#messageInput');
            var currentVal = input.val().trim();
            var refTag = '@' + path;

            if (currentVal) {
                input.val(currentVal + '\n' + refTag);
            } else {
                input.val(refTag);
            }
            input.focus();
            layer.msg('已引用：' + path, { icon: 1, time: 1000 });
        },

        editFile: function(path) {
            var self = this;
            var loading = layer.load();

            $.get('/api/admin/cmspro/aidev/file-read', {
                project_id: self.currentProjectId,
                path: path
            }, function(res) {
                layer.close(loading);
                if (res.code !== 0) {
                    layer.msg(res.message || '读取文件失败', { icon: 2 });
                    return;
                }

                var content = res.data.content;
                var filePath = res.data.path;

                layer.open({
                    type: 1,
                    title: '<i class="fa fa-file-code-o"></i> ' + self.escapeHtml(filePath),
                    area: ['90%', '90%'],
                    shadeClose: false,
                    content: '<div style="height:100%;display:flex;flex-direction:column;">' +
                        '<div style="padding:8px 15px;border-bottom:1px solid #eee;display:flex;justify-content:flex-end;gap:8px;">' +
                        '<button class="pear-btn pear-btn-primary" id="btn-save-file"><i class="fa fa-save"></i> 保存</button>' +
                        '<button class="pear-btn" id="btn-close-editor">关闭</button>' +
                        '</div>' +
                        '<textarea id="code-editor" style="flex:1;width:100%;border:none;padding:12px;font-family:Consolas,Monaco,\'Courier New\',monospace;font-size:13px;line-height:1.6;resize:none;outline:none;tab-size:4;">' +
                        self.escapeHtml(content) +
                        '</textarea>' +
                        '</div>',
                    success: function(layero) {
                        // Tab 键支持
                        layero.find('#code-editor').on('keydown', function(e) {
                            if (e.keyCode === 9) {
                                e.preventDefault();
                                var start = this.selectionStart;
                                var end = this.selectionEnd;
                                var val = $(this).val();
                                $(this).val(val.substring(0, start) + '    ' + val.substring(end));
                                this.selectionStart = this.selectionEnd = start + 4;
                            }
                        });

                        // 保存按钮
                        layero.find('#btn-save-file').on('click', function() {
                            var newContent = layero.find('#code-editor').val();
                            var saveLoading = layer.load();
                            $.post('/api/admin/cmspro/aidev/file-save', {
                                project_id: self.currentProjectId,
                                path: path,
                                content: newContent
                            }, function(saveRes) {
                                layer.close(saveLoading);
                                if (saveRes.code === 0) {
                                    layer.msg('保存成功', { icon: 1, time: 1500 });
                                } else {
                                    layer.msg(saveRes.message || '保存失败', { icon: 2 });
                                }
                            }).fail(function() {
                                layer.close(saveLoading);
                                layer.msg('保存请求失败', { icon: 2 });
                            });
                        });

                        layero.find('#btn-close-editor').on('click', function() {
                            layer.closeAll('page');
                        });
                    }
                });
            }).fail(function() {
                layer.close(loading);
                layer.msg('读取文件请求失败', { icon: 2 });
            });
        },

        // ========== 消息发送 ==========

        currentXhr: null,

        sendMessage: function() {
            var input = $('#messageInput');
            var message = $.trim(input.val());

            if (!message || this.isLoading) return;

            var self = this;

            // 确保有会话：未选中会话但有项目时，自动创建一个
            var ensureSession = function(cb) {
                if (!self.currentSessionId && self.currentProjectId) {
                    var title = message.substring(0, 20) || '新会话';
                    $.post('/api/admin/cmspro/aidev/sessions', {
                        project_id: self.currentProjectId,
                        title: title
                    }, function(res) {
                        if (res.code === 0 && res.data) {
                            self.currentSessionId = res.data.id;
                            self.loadSessions(self.currentProjectId);
                        }
                        cb();
                    }).fail(function() { cb(); });
                } else {
                    cb();
                }
            };

            ensureSession(function() {
            self.isLoading = true;
            $('#sendBtn').prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> 发送中');

            // 解析 @path 引用，获取文件内容
            self.resolveReferences(message, function(resolvedMessage) {
                // 显示用户消息（含图片缩略图）
                var userImages = self.pendingImages.slice();
                var userHtml = self.renderMessage('user', message, [], null, {
                    inputImages: userImages
                });
                $('#messageList').append(userHtml);
                self.scrollToBottom();
                input.val('');
                input.css('height', 'auto');

                // 切换为停止按钮
                $('#sendBtn').prop('disabled', false).html('<i class="fa fa-stop"></i> 停止').off('click').on('click', function() {
                    self.stopStream();
                });

                // 创建 AI 消息气泡（包含思考面板占位）
                var streamId = 'stream-' + Date.now();
                var streamHtml = '<div class="message message-ai" id="' + streamId + '">' +
                    '<div class="msg-role"><i class="fa fa-robot"></i> AI助手</div>' +
                    '<div class="msg-content msg-markdown"><span class="stream-text"><span class="loading-dots"></span></span></div>' +
                    '</div>';
                $('#messageList').append(streamHtml);
                self.scrollToBottom();

                // 流式请求 — 使用 XHR + onprogress，缓冲不完整行
                var fullContent = '';
                var fullThinking = '';
                var lastOffset = 0;
                var pendingLine = '';
                var totalTokens = 0;
                var thinkingPanelCreated = false;

                // 处理 typed 事件
                var handleEvent = function(evt) {
                    if (!evt) return;
                    if (evt.type === 'error') {
                        $('#' + streamId + ' .stream-text').html(
                            '<span style="color: #ff4d4f;">' + self.escapeHtml(evt.message || 'AI服务错误') + '</span>'
                        );
                        self.finishLoading();
                        return;
                    }
                    if (evt.type === 'thinking') {
                        if (!thinkingPanelCreated) {
                            $('#' + streamId).prepend(self.renderThinkingPanelHtml(streamId));
                            thinkingPanelCreated = true;
                            // 流式期间，如果正文区只有占位，清掉占位文字
                            var $streamText = $('#' + streamId + ' .stream-text');
                            if ($streamText.find('.loading-dots').length && !$streamText.text().trim().replace('...', '').length) {
                                $streamText.html('');
                            }
                        }
                        fullThinking += evt.content;
                        var $thinkingBody = $('#thinking-' + streamId + ' .thinking-panel-body');
                        $thinkingBody.text(fullThinking);
                        $thinkingBody.scrollTop($thinkingBody[0].scrollHeight);
                        self.scrollToBottom();
                        return;
                    }
                    if (evt.type === 'content') {
                        // 第一次收到正文时，清掉占位符
                        var $streamText2 = $('#' + streamId + ' .stream-text');
                        $streamText2.find('.loading-dots').remove();
                        fullContent += evt.content;
                        var rendered = self.renderMarkdown(fullContent);
                        $streamText2.html(rendered);
                        self.scrollToBottom();
                        return;
                    }
                    if (evt.type === 'usage') {
                        totalTokens = evt.tokens || 0;
                    }

                    // 工具调用
                    if (evt.type === 'tool_call') {
                        var $msgEl = $('#' + streamId);
                        if (!$msgEl.find('.tool-calls-container').length) {
                            $msgEl.find('.msg-content').before('<div class="tool-calls-container" id="tool-calls-' + streamId + '"></div>');
                        }
                        var argsStr = '';
                        try { argsStr = JSON.stringify(evt.arguments, null, 2); } catch(e) { argsStr = String(evt.arguments); }
                        var callHtml = '<div class="tool-call-panel" data-call-id="' + evt.call_id + '">' +
                            '<div class="tool-call-header" onclick="aidev.toggleToolPanel(this)">' +
                            '<i class="fa fa-wrench"></i> ' + self.escapeHtml(evt.name) +
                            '<span class="tool-call-args">' + self.escapeHtml(argsStr.substring(0, 80)) + '</span>' +
                            '<span class="tool-call-status"><i class="fa fa-spinner fa-spin"></i> 执行中</span>' +
                            '<span class="tool-toggle"></span>' +
                            '</div>' +
                            '<div class="tool-call-body">' +
                            '<div><strong>参数：</strong><pre>' + self.escapeHtml(argsStr) + '</pre></div>' +
                            '<div class="tool-call-result"><em>等待结果...</em></div>' +
                            '</div>' +
                            '</div>';
                        $('#tool-calls-' + streamId).append(callHtml);
                        self.scrollToBottom();
                        return;
                    }

                    // 工具结果
                    if (evt.type === 'tool_result') {
                        var $panel = $('#' + streamId + ' .tool-call-panel[data-call-id="' + evt.call_id + '"]');
                        if ($panel.length) {
                            $panel.find('.tool-call-status').html(
                                evt.success
                                    ? '<i class="fa fa-check-circle" style="color:#52c41a;"></i> 完成'
                                    : '<i class="fa fa-times-circle" style="color:#ff4d4f;"></i> 失败'
                            );
                            var resultText = '';
                            if (evt.success && evt.result) {
                                try { resultText = JSON.stringify(evt.result, null, 2); } catch(e) { resultText = String(evt.result); }
                                if (resultText.length > 2000) { resultText = resultText.substring(0, 2000) + '\n... (已截断)'; }
                            } else {
                                resultText = '错误：' + (evt.error || '执行失败');
                            }
                            $panel.find('.tool-call-result').html('<pre>' + self.escapeHtml(resultText) + '</pre>');
                        }
                        self.scrollToBottom();
                        return;
                    }
                };

                var xhr = new XMLHttpRequest();
                self.currentXhr = xhr;
                xhr.open('POST', '/api/admin/cmspro/aidev/chat/stream', true);
                xhr.setRequestHeader('Content-Type', 'application/json');
                xhr.setRequestHeader('X-CSRF-TOKEN', '{{ csrf_token() }}');
                xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

                xhr.onprogress = function() {
                    if (!xhr.responseText) return;

                    var newData = xhr.responseText.substring(lastOffset);
                    lastOffset = xhr.responseText.length;

                    if (!newData) return;

                    // 拼接上次残留的不完整行
                    newData = pendingLine + newData;
                    pendingLine = '';

                    var lines = newData.split('\n');
                    pendingLine = lines.pop() || '';

                    self.parseSSELines(lines, streamId, handleEvent);
                };

                xhr.onload = function() {
                    // 非 200 响应（如 401 未认证），降级到非流式请求
                    if (xhr.status !== 200) {
                        console.error('[AIDEV] Stream request failed with status:', xhr.status);
                        $('#' + streamId).remove();
                        self.fallbackChat(resolvedMessage, streamId);
                        return;
                    }

                    // 兜底：如果 onprogress 未正确处理（服务器缓冲），解析全部 responseText
                    if (!fullContent && !fullThinking && xhr.responseText) {
                        var allLines = xhr.responseText.split('\n');
                        self.parseSSELines(allLines, streamId, handleEvent);
                        if (fullContent) {
                            var rendered = self.renderMarkdown(fullContent);
                            $('#' + streamId + ' .stream-text').html(rendered);
                            self.scrollToBottom();
                        }
                    } else if (pendingLine) {
                        // 处理最后残留的不完整行
                        var remaining = [pendingLine];
                        pendingLine = '';
                        self.parseSSELines(remaining, streamId, handleEvent);
                    }
                    self.finalizeStream(streamId, fullContent, null, {
                        thinkingContent: fullThinking,
                        tokensUsed: totalTokens,
                        model: self.getCurrentModelName()
                    });
                };

                xhr.onerror = function() {
                    console.error('流式请求失败');
                    $('#' + streamId).remove();
                    self.fallbackChat(resolvedMessage, streamId);
                };

                // 复制一份图片用于请求体（pendingImages 会在请求发出后清空）
                var imagesPayload = self.pendingImages.length > 0 ? self.pendingImages.slice() : undefined;
                xhr.send(JSON.stringify({
                    message: resolvedMessage,
                    project_id: self.currentProjectId,
                    session_id: self.currentSessionId || null,
                    model_id: self.currentModelId || null,
                    images: imagesPayload
                }));
                // 请求已发出，安全清空待上传图片预览
                self.clearImagePreviews();
            });
            }); // ensureSession 回调闭合
        },

        stopStream: function() {
            if (this.currentXhr) {
                this.currentXhr.abort();
                this.currentXhr = null;
            }
            this.finishLoading();
        },

        /**
         * 解析 SSE 行数组（后端 typed 格式）
         * 后端输出格式：
         *   data: {"type":"content","content":"..."}
         *   data: {"type":"thinking","content":"..."}
         *   data: {"type":"usage","tokens":123}
         *   data: {"type":"error","message":"..."}
         *   data: [DONE]
         * @param {Array} lines - SSE 行数组
         * @param {string} streamId - 流元素 ID（未使用，保留兼容）
         * @param {Function} callback - 回调 callback(evt)，evt 为 {type, content, tokens, message}
         */
        parseSSELines: function(lines, streamId, callback) {
            for (var i = 0; i < lines.length; i++) {
                var line = lines[i].trim();
                if (!line) continue;

                if (line === 'data: [DONE]') continue;
                if (line.indexOf('data: ') !== 0) continue;

                var data = line.slice(6).trim();
                try {
                    var json = JSON.parse(data);
                    // 兼容旧上游格式（理论上后端已转换，但保留兜底）
                    if (json.choices && json.choices[0] && !json.type) {
                        var choice = json.choices[0];
                        var delta = choice.delta || {};
                        if (typeof delta.reasoning_content === 'string' && delta.reasoning_content) {
                            callback({ type: 'thinking', content: delta.reasoning_content });
                        }
                        if (typeof delta.content === 'string' && delta.content) {
                            callback({ type: 'content', content: delta.content });
                        }
                        if (json.error && json.error.message) {
                            callback({ type: 'error', message: json.error.message });
                        }
                        continue;
                    }
                    // 新 typed 格式
                    if (json.type === 'content' && typeof json.content === 'string') {
                        callback({ type: 'content', content: json.content });
                    } else if (json.type === 'thinking' && typeof json.content === 'string') {
                        callback({ type: 'thinking', content: json.content });
                    } else if (json.type === 'usage') {
                        callback({ type: 'usage', tokens: json.tokens || 0 });
                    } else if (json.type === 'tool_call') {
                        callback({ type: 'tool_call', name: json.name, arguments: json.arguments, call_id: json.call_id });
                    } else if (json.type === 'tool_result') {
                        callback({ type: 'tool_result', call_id: json.call_id, name: json.name, result: json.result, error: json.error, success: json.success });
                    } else if (json.type === 'error') {
                        callback({ type: 'error', message: json.message || 'AI服务错误' });
                    }
                } catch (e) {
                    console.warn('[AIDEV] JSON parse failed for line:', data.substring(0, 100));
                }
            }
        },

        /**
         * 解析消息中的 @path 引用，替换为文件内容
         */
        resolveReferences: function(message, callback) {
            var refs = message.match(/@[\w\/\.\-]+/g);
            if (!refs || refs.length === 0 || !this.currentProjectId) {
                callback(message);
                return;
            }

            var self = this;
            var resolved = message;
            var pending = refs.length;

            $.each(refs, function(i, ref) {
                var path = ref.substring(1); // 去掉 @
                $.get('/api/admin/cmspro/aidev/file-read', {
                    project_id: self.currentProjectId,
                    path: path
                }, function(res) {
                    pending--;
                    if (res.code === 0 && res.data && res.data.content) {
                        // 将 @path 替换为文件内容块
                        var fileBlock = '\n\n---\n文件 `' + path + '` 内容：\n```\n' + res.data.content + '\n```\n---\n\n';
                        resolved = resolved.replace(ref, fileBlock);
                    }
                    if (pending === 0) {
                        callback(resolved);
                    }
                }).fail(function() {
                    pending--;
                    if (pending === 0) {
                        callback(resolved);
                    }
                });
            });
        },

        finalizeStream: function(streamId, fullContent, finishReason, opts) {
            opts = opts || {};
            var self = this;

            // 最终渲染 Markdown
            var rendered = self.renderMarkdown(fullContent);
            $('#' + streamId + ' .stream-text').html(rendered);

            // 思考面板：更新最终内容（面板始终可见，无状态切换）
            var $thinkingPanel = $('#thinking-' + streamId);
            if ($thinkingPanel.length) {
                if (opts.thinkingContent) {
                    $thinkingPanel.find('.thinking-panel-body').text(opts.thinkingContent);
                } else {
                    $thinkingPanel.remove();
                }
            }

            // 如果因长度限制截断，显示继续按钮
            if (finishReason === 'length') {
                $('#' + streamId).append(
                    '<div class="msg-continue">' +
                    '<button class="pear-btn pear-btn-sm pear-btn-primary btn-continue" onclick="aidev.continueGeneration()">' +
                    '<i class="fa fa-forward"></i> 继续生成</button>' +
                    '<span class="continue-hint">内容因长度限制被截断</span>' +
                    '</div>'
                );
            }

            // 追加操作栏（实时消息无 id，仅显示 token/model 信息，刷新历史后会出现完整操作）
            var existingActions = $('#' + streamId + ' .msg-actions').length;
            if (!existingActions) {
                var actionsHtml = self.renderMessageActions('assistant', null, {
                    tokensUsed: opts.tokensUsed || 0,
                    model: opts.model || ''
                });
                $('#' + streamId).append(actionsHtml);
            }

            self.finishLoading();

            // 后端在流结束后会保存对话和生成文件，延迟刷新文件树和会话列表
            setTimeout(function() {
                if (self.currentProjectId) {
                    self.loadFileTree(self.currentProjectId);
                    // 刷新当前会话列表（更新 token 累计、最新会话时间）
                    self.loadSessions(self.currentProjectId);
                    // 重新加载当前会话历史以获得消息 id（启用完整操作栏）
                    if (self.currentSessionId) {
                        self.loadHistory(self.currentProjectId);
                    }
                }
            }, 600);
        },

        finishLoading: function() {
            this.isLoading = false;
            this.currentXhr = null;
            $('#sendBtn').prop('disabled', false).html('<i class="fa fa-paper-plane"></i> 发送').off('click').on('click', function() {
                aidev.sendMessage();
            });
        },

        /**
         * 继续生成：因长度限制截断时，快捷发起继续请求
         */
        continueGeneration: function() {
            if (this.isLoading) return;
            // 移除所有继续按钮
            $('.msg-continue').remove();
            $('#messageInput').val('请继续完成未完成的内容');
            this.sendMessage();
        },

        fallbackChat: function(message, failedStreamId) {
            // 非流式降级方案
            var self = this;
            $('#' + failedStreamId).remove();

            var loadingId = 'loading-' + Date.now();
            var loadingHtml = '<div class="message message-ai" id="' + loadingId + '">' +
                '<div class="msg-role"><i class="fa fa-robot"></i> AI助手</div>' +
                '<div class="msg-content msg-markdown">思考中<span class="loading-dots"></span></div>' +
                '</div>';
            $('#messageList').append(loadingHtml);
            self.scrollToBottom();

            $.post('/api/admin/cmspro/aidev/chat', {
                message: message,
                project_id: self.currentProjectId
            }, function(res) {
                $('#' + loadingId).remove();
                if (res.code === 0) {
                    var aiHtml = self.renderMessage('assistant', res.data.content, res.data.files);
                    $('#messageList').append(aiHtml);
                } else {
                    var errorHtml = '<div class="message message-ai">' +
                        '<div class="msg-role"><i class="fa fa-robot"></i> AI助手</div>' +
                        '<div class="msg-content" style="background: #fff2f0; color: #ff4d4f;">' + self.escapeHtml(res.message) + '</div>' +
                        '</div>';
                    $('#messageList').append(errorHtml);
                }
                self.scrollToBottom();
            }).always(function() {
                self.finishLoading();
                // 刷新文件树
                if (self.currentProjectId) {
                    setTimeout(function() {
                        self.loadFileTree(self.currentProjectId);
                    }, 500);
                }
            });
        },

        deleteConversation: function(id, event) {
            if (event) {
                event.stopPropagation();
            }
            var self = this;
            layer.confirm('确定要删除此对话吗？<br>删除用户消息会同时删除对应的AI回复。', {
                title: '删除确认',
                btn: ['确定删除', '取消'],
                icon: 3
            }, function(index) {
                layer.close(index);
                $.ajax({
                    url: '/api/admin/cmspro/aidev/conversations/' + id,
                    type: 'DELETE',
                    success: function(res) {
                        if (res.code === 0) {
                            // 重新加载当前对话
                            if (self.currentProjectId) {
                                self.loadHistory(self.currentProjectId);
                            }
                        } else {
                            layer.msg(res.message || '删除失败', { icon: 2 });
                        }
                    },
                    error: function() {
                        layer.msg('请求失败', { icon: 2 });
                    }
                });
            });
        },

        // ========== 任务 B：多模型切换 + 多会话管理 ==========

        /**
         * 加载启用的模型列表到 #modelSelector
         */
        loadModels: function() {
            var self = this;
            $.get('/api/admin/cmspro/aidev/models', function(res) {
                if (res.code !== 0 || !res.data) return;
                self.models = res.data;
                var html = '';
                $.each(res.data, function(i, m) {
                    var selected = m.is_default ? 'selected' : '';
                    html += '<option value="' + m.id + '" ' + selected + '>' +
                        self.escapeHtml(m.name) + ' (' + self.escapeHtml(m.provider) + '/' + self.escapeHtml(m.model) + ')' +
                        '</option>';
                });
                $('#modelSelector').html(html);
                form.render('select');
                // 设置当前选中
                var $sel = $('#modelSelector');
                var defaultId = $sel.val();
                if (defaultId) {
                    self.currentModelId = parseInt(defaultId);
                }
            });
        },

        /**
         * 获取当前模型显示名
         */
        getCurrentModelName: function() {
            var self = this;
            if (!self.currentModelId) return '';
            var m = null;
            $.each(self.models, function(i, item) {
                if (parseInt(item.id) === parseInt(self.currentModelId)) { m = item; return false; }
            });
            return m ? m.model : '';
        },

        /**
         * 加载项目的会话列表
         */
        loadSessions: function(projectId) {
            var self = this;
            if (!projectId) {
                $('#sessionSection').hide();
                return;
            }
            $.get('/api/admin/cmspro/aidev/sessions', { project_id: projectId }, function(res) {
                if (res.code !== 0 || !res.data || res.data.length === 0) {
                    $('#sessionSection').show();
                    $('#sessionList').html('<div style="padding: 12px; color: #999; font-size: 12px; text-align:center;">暂无会话，点击右上角新建</div>');
                    self.sessions = [];
                    // 无会话时清空消息区，提示开始新对话
                    $('#messageList').html('<div style="text-align: center; color: #999; margin-top: 50px;">开始新的对话...</div>');
                    return;
                }
                self.sessions = res.data;
                var html = '';
                $.each(res.data, function(i, s) {
                    var active = (s.id === self.currentSessionId) ? 'active' : '';
                    var tokens = s.total_tokens || 0;
                    var time = (s.update_time || s.create_time || '').substring(0, 16);
                    html += '<div class="session-item ' + active + '" data-id="' + s.id + '">' +
                        '<div class="session-title">' + self.escapeHtml(s.title || ('会话 #' + s.id)) + '</div>' +
                        '<div class="session-meta">' + (tokens ? tokens + ' tokens · ' : '') + time + '</div>' +
                        '<div class="session-actions">' +
                        '<i class="fa fa-download" title="导出" onclick="event.stopPropagation(); aidev.exportSession(' + s.id + ')"></i>' +
                        '<i class="fa fa-pencil" title="重命名" onclick="event.stopPropagation(); aidev.renameSession(' + s.id + ')"></i>' +
                        '<i class="fa fa-trash-o" title="删除" onclick="event.stopPropagation(); aidev.deleteSession(' + s.id + ')"></i>' +
                        '</div>' +
                        '</div>';
                });
                $('#sessionList').html(html);
                $('#sessionSection').show();

                // 绑定点击事件
                $('#sessionList .session-item').off('click.session').on('click.session', function() {
                    var sid = $(this).data('id');
                    aidev.selectSession(sid);
                });

                // 若当前没有选中会话，自动选中第一个（会触发 loadHistory 按 session 维度加载）
                if (!self.currentSessionId && res.data.length > 0) {
                    self.selectSession(res.data[0].id);
                }
            });
        },

        /**
         * 选择会话
         */
        selectSession: function(sessionId) {
            this.currentSessionId = sessionId;
            $('#sessionList .session-item').removeClass('active');
            $('#sessionList .session-item[data-id="' + sessionId + '"]').addClass('active');
            this.loadHistory(this.currentProjectId);
        },

        /**
         * 新建会话
         */
        createNewSession: function() {
            var self = this;
            if (!self.currentProjectId) {
                layer.msg('请先选择项目', { icon: 2 });
                return;
            }
            layer.prompt({ title: '新建会话标题', value: '新会话 ' + new Date().toLocaleString().replace(/[/\s:]/g, '-').substring(0, 19) }, function(val, index) {
                layer.close(index);
                $.post('/api/admin/cmspro/aidev/sessions', {
                    project_id: self.currentProjectId,
                    title: val || '新会话',
                    model_id: self.currentModelId || null
                }, function(res) {
                    if (res.code === 0) {
                        layer.msg('会话已创建', { icon: 1, time: 1000 });
                        self.loadSessions(self.currentProjectId);
                        self.selectSession(res.data.id);
                    } else {
                        layer.msg(res.message || '创建失败', { icon: 2 });
                    }
                });
            });
        },

        /**
         * 重命名会话
         */
        renameSession: function(sessionId) {
            var self = this;
            var session = null;
            $.each(self.sessions, function(i, s) { if (s.id === sessionId) { session = s; return false; } });
            if (!session) return;
            layer.prompt({ title: '重命名会话', value: session.title || '' }, function(val, index) {
                layer.close(index);
                $.ajax({
                    url: '/api/admin/cmspro/aidev/sessions/' + sessionId,
                    type: 'PUT',
                    data: { title: val },
                    success: function(res) {
                        if (res.code === 0) {
                            layer.msg('已重命名', { icon: 1, time: 1000 });
                            self.loadSessions(self.currentProjectId);
                        } else {
                            layer.msg(res.message || '重命名失败', { icon: 2 });
                        }
                    }
                });
            });
        },

        /**
         * 导出会话为 Markdown
         */
        exportSession: function(sessionId) {
            window.open('/api/admin/cmspro/aidev/sessions/' + sessionId + '/export', '_blank');
        },

        /**
         * 删除会话
         */
        deleteSession: function(sessionId) {
            var self = this;
            layer.confirm('确定删除此会话及其全部对话吗？', { title: '删除确认', btn: ['确定', '取消'], icon: 3 }, function(index) {
                layer.close(index);
                $.ajax({
                    url: '/api/admin/cmspro/aidev/sessions/' + sessionId,
                    type: 'DELETE',
                    success: function(res) {
                        if (res.code === 0) {
                            layer.msg('已删除', { icon: 1, time: 1000 });
                            if (self.currentSessionId === sessionId) {
                                self.currentSessionId = null;
                            }
                            self.loadSessions(self.currentProjectId);
                            self.loadHistory(self.currentProjectId);
                        } else {
                            layer.msg(res.message || '删除失败', { icon: 2 });
                        }
                    }
                });
            });
        },

        // ========== 任务 C：消息操作（复制 / 重新生成 / 编辑 / Fork） ==========

        copyMessage: function(id) {
            var $msg = $('.message[data-msg-id="' + id + '"]');
            if (!$msg.length) return;
            var text = $msg.find('.msg-content').text();
            var input = document.createElement('textarea');
            input.value = text;
            document.body.appendChild(input);
            input.select();
            try {
                document.execCommand('copy');
                layer.msg('已复制', { icon: 1, time: 1000 });
            } catch (e) {
                layer.msg('复制失败', { icon: 2 });
            }
            document.body.removeChild(input);
        },

        /**
         * 编辑用户消息（调用 editMessage API 后重新加载历史）
         */
        editMessage: function(id) {
            var self = this;
            var $msg = $('.message[data-msg-id="' + id + '"]');
            var currentText = $msg.find('.msg-content').text();
            layer.prompt({ title: '编辑消息', value: currentText, formType: 2, area: ['600px', '200px'] }, function(val, index) {
                layer.close(index);
                $.ajax({
                    url: '/api/admin/cmspro/aidev/conversations/' + id + '/edit',
                    type: 'PUT',
                    data: { content: val },
                    success: function(res) {
                        if (res.code === 0) {
                            layer.msg('已保存', { icon: 1, time: 1000 });
                            self.loadHistory(self.currentProjectId);
                        } else {
                            layer.msg(res.message || '保存失败', { icon: 2 });
                        }
                    }
                });
            });
        },

        /**
         * 重新生成 AI 回复（基于指定的对话 id）
         */
        regenerateMessage: function(id) {
            var self = this;
            if (self.isLoading) {
                layer.msg('正在生成中，请稍候', { icon: 0 });
                return;
            }
            $.post('/api/admin/cmspro/aidev/conversations/' + id + '/regenerate', {
                session_id: self.currentSessionId || null,
                model_id: self.currentModelId || null
            }, function(res) {
                if (res.code !== 0) {
                    layer.msg(res.message || '重新生成失败', { icon: 2 });
                    return;
                }
                // 后端返回最终内容（非流式），直接刷新历史
                self.loadHistory(self.currentProjectId);
            }).fail(function() {
                layer.msg('请求失败', { icon: 2 });
            });
        },

        /**
         * 从指定 AI 消息 Fork 出新会话
         */
        forkFromMessage: function(id) {
            var self = this;
            if (!self.currentSessionId) {
                layer.msg('当前未选中会话', { icon: 2 });
                return;
            }
            layer.confirm('从此处分叉出新会话？<br>新会话将包含到此为止的全部对话。', { title: 'Fork 确认', btn: ['确认 Fork', '取消'], icon: 0 }, function(index) {
                layer.close(index);
                $.post('/api/admin/cmspro/aidev/sessions/' + self.currentSessionId + '/fork', {
                    from_message_id: id
                }, function(res) {
                    if (res.code === 0) {
                        layer.msg('已 Fork 出新会话', { icon: 1, time: 1000 });
                        self.loadSessions(self.currentProjectId);
                        self.selectSession(res.data.id || res.data.session_id);
                    } else {
                        layer.msg(res.message || 'Fork 失败', { icon: 2 });
                    }
                });
            });
        },

        // ========== 任务 D：图片输入 + 优化 prompt ==========

        bindImageUpload: function() {
            var self = this;
            // 点击按钮触发文件选择
            $('#uploadImageBtn').on('click', function() {
                if ($(this).prop('disabled')) return;
                $('#imageFileInput').click();
            });

            // 文件选择
            $('#imageFileInput').on('change', function() {
                var files = this.files;
                if (!files || files.length === 0) return;
                for (var i = 0; i < files.length; i++) {
                    self.uploadImageFile(files[i]);
                }
                this.value = '';
            });

            // 拖拽上传
            var $drop = $('#inputDropzone');
            $drop.on('dragover', function(e) {
                e.preventDefault();
                e.stopPropagation();
                $drop.addClass('dragover');
            }).on('dragleave', function(e) {
                e.preventDefault();
                e.stopPropagation();
                $drop.removeClass('dragover');
            }).on('drop', function(e) {
                e.preventDefault();
                e.stopPropagation();
                $drop.removeClass('dragover');
                var files = e.originalEvent.dataTransfer.files;
                if (!files || files.length === 0) return;
                for (var i = 0; i < files.length; i++) {
                    if (files[i].type.indexOf('image/') === 0) {
                        self.uploadImageFile(files[i]);
                    }
                }
            });
        },

        /**
         * 粘贴图片：监听 paste 事件
         */
        bindImagePaste: function() {
            var self = this;
            $('#messageInput').on('paste', function(e) {
                var items = (e.originalEvent.clipboardData || e.clipboardData).items;
                if (!items) return;
                for (var i = 0; i < items.length; i++) {
                    if (items[i].type.indexOf('image/') === 0) {
                        var file = items[i].getAsFile();
                        if (file) {
                            self.uploadImageFile(file);
                            e.preventDefault();
                        }
                    }
                }
            });
        },

        /**
         * 上传单个图片文件
         */
        uploadImageFile: function(file) {
            var self = this;
            if (!self.currentProjectId) {
                layer.msg('请先选择项目', { icon: 2 });
                return;
            }
            var formData = new FormData();
            formData.append('image', file);
            formData.append('session_id', self.currentSessionId || '');

            var loading = layer.load();
            $.ajax({
                url: '/api/admin/cmspro/aidev/upload-image',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(res) {
                    layer.close(loading);
                    if (res.code === 0 && res.data) {
                        self.pendingImages.push(res.data.url);
                        self.renderImagePreviews();
                        layer.msg('图片已添加', { icon: 1, time: 800 });
                    } else {
                        layer.msg(res.message || '上传失败', { icon: 2 });
                    }
                },
                error: function() {
                    layer.close(loading);
                    layer.msg('上传请求失败', { icon: 2 });
                }
            });
        },

        /**
         * 渲染待上传图片缩略图
         */
        renderImagePreviews: function() {
            var self = this;
            var $list = $('#imagePreviewList');
            if (self.pendingImages.length === 0) {
                $list.hide().empty();
                return;
            }
            var html = '';
            $.each(self.pendingImages, function(i, url) {
                html += '<div class="image-preview-item">' +
                    '<img src="' + self.escapeAttr(url) + '">' +
                    '<span class="image-preview-remove" data-index="' + i + '">&times;</span>' +
                    '</div>';
            });
            $list.html(html).show();
            $list.find('.image-preview-remove').off('click').on('click', function() {
                var idx = parseInt($(this).data('index'));
                self.pendingImages.splice(idx, 1);
                self.renderImagePreviews();
            });
        },

        clearImagePreviews: function() {
            this.pendingImages = [];
            this.renderImagePreviews();
        },

        /**
         * 优化 prompt
         */
        bindOptimizePrompt: function() {
            var self = this;
            $('#optimizePromptBtn').on('click', function() {
                if ($(this).prop('disabled')) return;
                var text = $.trim($('#messageInput').val());
                if (!text) {
                    layer.msg('请先输入要优化的内容', { icon: 0 });
                    return;
                }
                var loading = layer.load();
                $.post('/api/admin/cmspro/aidev/optimize-prompt', {
                    text: text,
                    model_id: self.currentModelId || null
                }, function(res) {
                    layer.close(loading);
                    if (res.code === 0 && res.data && res.data.optimized) {
                        $('#messageInput').val(res.data.optimized).trigger('input');
                        layer.msg('已优化', { icon: 1, time: 1000 });
                    } else {
                        layer.msg(res.message || '优化失败', { icon: 2 });
                    }
                }).fail(function() {
                    layer.close(loading);
                    layer.msg('请求失败', { icon: 2 });
                });
            });
        },

        // ========== 任务 D：@引用增强（输入 @ 触发文件模糊搜索） ==========

        refActiveIndex: -1,

        bindRefTrigger: function() {
            var self = this;
            $('#messageInput').on('input', function() {
                self.checkRefTrigger(this);
            }).on('keydown', function(e) {
                var $dd = $('#refDropdown');
                if (!$dd.hasClass('show')) return;
                if (e.keyCode === 38) { e.preventDefault(); self.navigateRefDropdown('up'); return; }
                if (e.keyCode === 40) { e.preventDefault(); self.navigateRefDropdown('down'); return; }
                if (e.keyCode === 13 && !e.shiftKey) {
                    e.preventDefault();
                    self.selectRefItem();
                    return;
                }
                if (e.keyCode === 27) {
                    e.preventDefault();
                    self.hideRefDropdown();
                }
            });

            // 点击外部关闭
            $(document).on('mousedown', function(e) {
                var $dd = $('#refDropdown');
                if ($dd.hasClass('show') && !$(e.target).closest('#refDropdown').length && !$(e.target).is('#messageInput')) {
                    self.hideRefDropdown();
                }
            });
        },

        checkRefTrigger: function(input) {
            var val = input.value;
            var cursorPos = input.selectionStart;

            // 找到光标前最近的 @（必须在行首或空格后）
            var atPos = -1;
            for (var i = cursorPos - 1; i >= 0; i--) {
                if (val[i] === '@') {
                    if (i === 0 || val[i - 1] === ' ' || val[i - 1] === '\n') {
                        atPos = i;
                    }
                    break;
                }
                if (val[i] === ' ' || val[i] === '\n') break;
            }

            if (atPos < 0) {
                this.hideRefDropdown();
                return;
            }

            var keyword = val.substring(atPos + 1, cursorPos);
            // 仅当 keyword 不含空格或换行时才搜索
            if (/[\s\n]/.test(keyword)) {
                this.hideRefDropdown();
                return;
            }
            this.showRefDropdown(keyword);
        },

        showRefDropdown: function(keyword) {
            var self = this;
            var $dd = $('#refDropdown');
            $dd.width($('#messageInput').outerWidth());

            if (!self.currentProjectId) {
                self.hideRefDropdown();
                return;
            }

            // 防抖
            if (self._refSearchTimer) clearTimeout(self._refSearchTimer);
            self._refSearchTimer = setTimeout(function() {
                $.get('/api/admin/cmspro/aidev/file-search', {
                    q: keyword,
                    project_id: self.currentProjectId
                }, function(res) {
                    if (res.code !== 0 || !res.data || res.data.length === 0) {
                        $dd.html('<div class="ref-empty">未找到匹配的文件</div>');
                        self.refActiveIndex = -1;
                        $dd.addClass('show');
                        return;
                    }
                    var html = '';
                    $.each(res.data, function(i, item) {
                        var icon = item.is_dir ? 'fa-folder' : 'fa-file-code-o';
                        html += '<div class="ref-item" data-path="' + self.escapeAttr(item.path) + '">' +
                            '<i class="fa ' + icon + ' ref-icon"></i>' +
                            '<span>' + self.escapeHtml(item.path) + '</span>' +
                            '</div>';
                    });
                    $dd.html(html);
                    self.refActiveIndex = 0;
                    self.updateRefActive();
                    $dd.addClass('show');

                    $dd.find('.ref-item').on('mousedown', function(e) {
                        e.preventDefault();
                        self.insertRef($(this).data('path'));
                    });
                });
            }, 200);
        },

        hideRefDropdown: function() {
            $('#refDropdown').removeClass('show').empty();
            this.refActiveIndex = -1;
        },

        navigateRefDropdown: function(direction) {
            var $items = $('#refDropdown .ref-item');
            if ($items.length === 0) return;
            if (direction === 'up') {
                this.refActiveIndex = this.refActiveIndex <= 0 ? $items.length - 1 : this.refActiveIndex - 1;
            } else {
                this.refActiveIndex = this.refActiveIndex >= $items.length - 1 ? 0 : this.refActiveIndex + 1;
            }
            this.updateRefActive();
            var $active = $items.eq(this.refActiveIndex);
            if ($active.length) $active[0].scrollIntoView({ block: 'nearest' });
        },

        updateRefActive: function() {
            $('#refDropdown .ref-item').removeClass('active').eq(this.refActiveIndex).addClass('active');
        },

        selectRefItem: function() {
            var $active = $('#refDropdown .ref-item.active');
            if ($active.length) {
                this.insertRef($active.data('path'));
            }
        },

        insertRef: function(path) {
            var input = $('#messageInput')[0];
            var val = input.value;
            var cursorPos = input.selectionStart;
            var atPos = cursorPos;
            while (atPos > 0 && val[atPos - 1] !== '@') {
                atPos--;
                if (val[atPos] === ' ' || val[atPos] === '\n') break;
            }
            if (atPos > 0 && val[atPos - 1] === '@') atPos--;
            var before = val.substring(0, atPos);
            var after = val.substring(cursorPos);
            var newVal = before + '@' + path + ' ' + after;
            $(input).val(newVal);
            input.focus();
            var newPos = before.length + path.length + 2;
            input.setSelectionRange(newPos, newPos);
            $(input).trigger('input');
            this.hideRefDropdown();
        },

        // ========== 任务 E：对话搜索 ==========

        bindSearchBox: function() {
            var self = this;
            $('#searchBtn').on('click', function() {
                self.searchConversations();
            });
            $('#searchInput').on('keydown', function(e) {
                if (e.keyCode === 13) {
                    e.preventDefault();
                    self.searchConversations();
                }
            });
            $('#searchClearBtn').on('click', function() {
                self.clearSearchHighlight();
            });
        },

        searchConversations: function() {
            var self = this;
            var keyword = $.trim($('#searchInput').val());
            if (!keyword) {
                layer.msg('请输入搜索关键词', { icon: 0 });
                return;
            }
            if (!self.currentSessionId) {
                layer.msg('请先选择会话', { icon: 0 });
                return;
            }
            $.post('/api/admin/cmspro/aidev/sessions/' + self.currentSessionId + '/search', {
                keyword: keyword
            }, function(res) {
                if (res.code !== 0) {
                    layer.msg(res.message || '搜索失败', { icon: 2 });
                    return;
                }
                var matches = res.data || [];
                if (matches.length === 0) {
                    layer.msg('未找到匹配消息', { icon: 0 });
                    self.clearSearchHighlight();
                    return;
                }
                self.searchKeyword = keyword;
                self.searchMatchIds = matches.map(function(m) { return m.id; });
                self.searchMatchIndex = 0;
                $('#searchClearBtn').show();
                self.highlightSearchMatches();
                self.jumpToMatch();
                layer.msg('找到 ' + matches.length + ' 条匹配', { icon: 1, time: 1500 });
            });
        },

        highlightSearchMatches: function() {
            var self = this;
            $('.message').removeClass('search-match');
            $('.msg-content .search-highlight').each(function() {
                var $p = $(this).parent();
                $(this).replaceWith($(this).text());
            });
            if (!self.searchKeyword) return;
            $.each(self.searchMatchIds, function(i, mid) {
                var $msg = $('.message[data-msg-id="' + mid + '"]');
                if ($msg.length === 0) return;
                $msg.addClass('search-match');
                var $content = $msg.find('.msg-content');
                var html = $content.html();
                // 在文本节点中高亮关键词（避免破坏标签）
                var re = new RegExp('(' + self.escapeRegex(self.searchKeyword) + ')', 'gi');
                // 仅对纯文本部分替换：粗暴方式是替换 text() 后再渲染
                var text = $content.text();
                $content.html('<span>' + self.escapeHtml(text).replace(re, '<span class="search-highlight">$1</span>') + '</span>');
            });
        },

        jumpToMatch: function() {
            var self = this;
            if (self.searchMatchIds.length === 0) return;
            if (self.searchMatchIndex >= self.searchMatchIds.length) self.searchMatchIndex = 0;
            var id = self.searchMatchIds[self.searchMatchIndex];
            var $msg = $('.message[data-msg-id="' + id + '"]');
            if ($msg.length) {
                $msg[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        },

        clearSearchHighlight: function() {
            this.searchKeyword = '';
            this.searchMatchIds = [];
            this.searchMatchIndex = -1;
            $('#searchInput').val('');
            $('#searchClearBtn').hide();
            // 重新加载历史以清除高亮
            if (this.currentProjectId) {
                this.loadHistory(this.currentProjectId);
            }
        },

        escapeRegex: function(str) {
            return String(str).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        },

        // ========== Diff 预览 ==========

        closeDiffViewer: function() {
            $('#diffViewer').removeClass('show');
        },

        /**
         * 显示 Diff 预览
         * @param {string} filePath
         * @param {string} newContent
         */
        showDiffPreview: function(filePath, newContent) {
            var self = this;
            $.post('/api/admin/cmspro/aidev/diff-preview', {
                file_path: filePath,
                new_content: newContent
            }, function(res) {
                if (res.code !== 0) {
                    layer.msg(res.message || 'Diff 生成失败', { icon: 2 });
                    return;
                }
                var data = res.data || {};
                $('#diffTitle').text('代码差异：' + filePath);
                var stats = data.stats || {};
                $('#diffStats').html('新增 <span style="color:#52c41a;">' + (stats.added || 0) + '</span> 行 · ' +
                    '删除 <span style="color:#ff4d4f;">' + (stats.removed || 0) + '</span> 行');
                var html = '';
                $.each((data.diff || []), function(i, line) {
                    var cls = 'context';
                    if (line.type === 'added') cls = 'added';
                    else if (line.type === 'removed') cls = 'removed';
                    else if (line.type === 'meta') cls = 'meta';
                    html += '<div class="diff-line ' + cls + '">' + self.escapeHtml(line.content || '') + '</div>';
                });
                $('#diffBody').html(html);
                $('#diffViewer').addClass('show');
            });
        },

        editProjectName: function(id, btnEl) {
            var $item = $(btnEl).closest('.project-item');
            var name = $item.data('name');
            var appId = $item.find('.project-id').text();

            // 获取完整项目信息（含description）
            $.get('/api/admin/cmspro/aidev/projects', function(res) {
                if (res.code !== 0) return;
                var project = null;
                $.each(res.data, function(i, item) {
                    if (item.id === id) { project = item; return false; }
                });
                if (!project) return;

                layer.open({
                    type: 1,
                    title: '编辑项目',
                    area: ['520px', '340px'],
                    shade: 0.3,
                    shadeClose: true,
                    content: $('#editProjectDialog').html(),
                    success: function(layero, index) {
                        layero.find('input[name="id"]').val(project.id);
                        layero.find('input[name="name"]').val(project.name);
                        layero.find('input[name="app_id"]').val(project.app_id);
                        layero.find('textarea[name="description"]').val(project.description || '');
                        form.render();
                    }
                });
            });
        },

        closeEditProjectDialog: function() {
            layer.closeAll('page');
        },

        openImportAppDialog: function() {
            var self = this;
            layer.open({
                type: 1,
                title: '导入已安装应用',
                area: ['500px', '480px'],
                shade: 0.3,
                shadeClose: true,
                content: $('#importAppDialog').html(),
                success: function(layero, index) {
                    form.render(null, 'importAppForm');
                    self.loadInstalledApps(layero);
                }
            });
        },

        loadInstalledApps: function(layero) {
            var self = this;
            var $list = layero.find('#installedAppList');
            var $search = layero.find('#importAppSearch');
            var allApps = [];
            $list.html('<div style="text-align: center; color: #999; padding: 20px;">加载中...</div>');

            function renderApps(filter) {
                filter = (filter || '').toLowerCase();
                var filtered = allApps;
                if (filter) {
                    filtered = $.grep(allApps, function(app) {
                        return app.name.toLowerCase().indexOf(filter) >= 0 || app.app_id.toLowerCase().indexOf(filter) >= 0;
                    });
                }
                if (filtered.length === 0) {
                    $list.html('<div style="text-align: center; color: #999; padding: 20px;">' + (filter ? '未找到匹配的应用' : '未找到已安装的应用') + '</div>');
                    return;
                }
                var html = '';
                $.each(filtered, function(i, app) {
                    html += '<div class="import-app-item" data-app-id="' + self.escapeAttr(app.app_id) + '" data-name="' + self.escapeAttr(app.name) + '" data-desc="' + self.escapeAttr(app.description) + '">' +
                        '<div class="app-name">' + self.escapeHtml(app.name) +
                        ' <span style="font-size: 11px; color: #999; font-weight: normal;">v' + self.escapeHtml(app.version) + '</span></div>' +
                        '<div class="app-meta">' + self.escapeHtml(app.app_id) + '</div>' +
                        (app.description ? '<div class="app-desc">' + self.escapeHtml(app.description) + '</div>' : '') +
                        '</div>';
                });
                $list.html(html);

                // 点击选择应用
                $list.find('.import-app-item').on('click', function() {
                    var appId = $(this).data('app-id');
                    var appName = $(this).data('name');
                    var appDesc = $(this).data('desc');

                    layer.confirm(
                        '导入应用「' + self.escapeHtml(appName) + '」后，AI 对话中将可查看和修改该应用的代码。<br><br>' +
                        '<span style="color: #ad6800;"><i class="fa fa-exclamation-triangle"></i> 注意：修改后的应用与应用市场版本将不一致，后续更新可能覆盖您的修改。</span>',
                        {
                            title: '确认导入',
                            btn: ['确认导入', '取消'],
                            icon: 0
                        },
                        function(confirmIndex) {
                            layer.close(confirmIndex);
                            $.post('/api/admin/cmspro/aidev/projects', {
                                name: appName,
                                app_id: appId,
                                description: appDesc || '导入已安装应用：' + appName
                            }, function(projectRes) {
                                if (projectRes.code === 0) {
                                    layer.closeAll('page');
                                    self.loadProjects();
                                    self.selectProject(projectRes.data.id, projectRes.data.name);
                                    layer.msg('导入成功', { icon: 1, time: 1500 });
                                } else {
                                    layer.msg(projectRes.message || '创建项目失败', { icon: 2 });
                                }
                            });
                        }
                    );
                });
            }

            $.get('/api/admin/cmspro/aidev/installed-apps', function(res) {
                if (res.code !== 0 || !res.data || res.data.length === 0) {
                    $list.html('<div style="text-align: center; color: #999; padding: 20px;">未找到已安装的应用</div>');
                    return;
                }
                allApps = res.data;
                renderApps('');
            });

            // 搜索输入事件
            $search.off('input').on('input', function() {
                renderApps($(this).val());
            });
        },

        saveEditProject: function(data) {
            var self = this;
            $.ajax({
                url: '/api/admin/cmspro/aidev/projects/' + data.id,
                type: 'PUT',
                data: { name: data.name, description: data.description || '' },
                success: function(res) {
                    if (res.code === 0) {
                        self.closeEditProjectDialog();
                        self.loadProjects();
                        // 更新当前选中项目标题
                        if (self.currentProjectId === parseInt(data.id)) {
                            self.currentProjectName = data.name;
                            $('#currentProjectName').text(data.name);
                        }
                    } else {
                        layer.msg(res.message || '修改失败', { icon: 2 });
                    }
                },
                error: function() {
                    layer.msg('请求失败', { icon: 2 });
                }
            });
        },

        exportProject: function(id, name) {
            window.open('/api/admin/cmspro/aidev/projects/' + id + '/export', '_blank');
        },

        deleteProject: function(id, name) {
            var self = this;
            layer.confirm('确定要删除项目"' + name + '"吗？<br>删除后对话记录将不可恢复。', {
                title: '删除确认',
                btn: ['确定删除', '取消'],
                icon: 3
            }, function(index) {
                layer.close(index);
                $.ajax({
                    url: '/api/admin/cmspro/aidev/projects/' + id,
                    type: 'DELETE',
                    success: function(res) {
                        if (res.code === 0) {
                            layer.msg('已删除', { icon: 1, time: 1500 });
                            // 如果删除的是当前项目，清空对话区
                            if (self.currentProjectId === id) {
                                self.currentProjectId = null;
                                self.currentProjectName = '';
                                $('#currentProjectName').text('请选择或创建一个项目');
                                $('#messageInput').prop('disabled', true);
                                $('#sendBtn').prop('disabled', true);
                                $('#messageList').html(
                                    '<div style="text-align: center; color: #999; margin-top: 100px;">' +
                                    '<i class="fa fa-magic" style="font-size: 48px; display: block; margin-bottom: 20px;"></i>' +
                                    '<p>在左侧选择项目，或创建新项目开始AI开发</p></div>'
                                );
                            }
                            self.loadProjects();
                        } else {
                            layer.msg(res.message || '删除失败', { icon: 2 });
                        }
                    },
                    error: function() {
                        layer.msg('请求失败', { icon: 2 });
                    }
                });
            });
        },

        openManagePanel: function() {
            layer.open({
                type: 2,
                title: '规则与技能管理',
                area: ['100%', '100%'],
                shade: 0.3,
                shadeClose: false,
                maxmin: true,
                content: '/admin/cmspro/aidev/manage'
            });
        },

        openNewProjectDialog: function() {
            layer.open({
                type: 1,
                title: '新建项目',
                area: ['520px', '340px'],
                shade: 0.3,
                shadeClose: true,
                content: $('#newProjectDialog').html(),
                success: function() {
                    form.render();
                }
            });
        },

        closeNewProjectDialog: function() {
            layer.closeAll('page');
        },

        createProject: function(data) {
            var self = this;
            $.post('/api/admin/cmspro/aidev/projects', {
                name: data.name,
                app_id: data.app_id,
                description: data.description || ''
            }, function(res) {
                if (res.code === 0) {
                    self.closeNewProjectDialog();
                    self.loadProjects();
                    self.selectProject(res.data.id, res.data.name);
                } else {
                    layer.msg(res.message || '创建失败', { icon: 2 });
                }
            });
        },

        scrollToBottom: function() {
            var list = $('#messageList')[0];
            list.scrollTop = list.scrollHeight;
        },

        escapeHtml: function(text) {
            var div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        },

        escapeAttr: function(text) {
            return String(text).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/'/g, '&#39;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        },

        // ========== / 命令下拉框 ==========
        slashItems: [],
        slashActiveIndex: -1,
        slashLoading: false,

        loadSlashCommands: function(callback) {
            var self = this;
            if (self.slashItems.length > 0) {
                if (callback) callback();
                return;
            }
            if (self.slashLoading) {
                // 正在加载中，轮询等待
                var check = setInterval(function() {
                    if (!self.slashLoading) {
                        clearInterval(check);
                        if (callback) callback();
                    }
                }, 50);
                return;
            }
            self.slashLoading = true;
            $.when(
                $.get('/api/admin/cmspro/aidev/rules'),
                $.get('/api/admin/cmspro/aidev/skills')
            ).done(function(rulesRes, skillsRes) {
                var items = [];
                if (rulesRes[0].code === 0) {
                    $.each(rulesRes[0].data, function(i, r) {
                        if (r.enabled) {
                            items.push({ type: 'rule', name: r.name, desc: r.source || '', id: r.id });
                        }
                    });
                }
                if (skillsRes[0].code === 0) {
                    $.each(skillsRes[0].data, function(i, s) {
                        if (s.enabled) {
                            items.push({ type: 'skill', name: s.name, desc: s.description || s.trigger_condition || '', id: s.id });
                        }
                    });
                }
                self.slashItems = items;
                self.slashLoading = false;
                if (callback) callback();
            });
        },

        showSlashDropdown: function(filter) {
            var self = this;
            var $dd = $('#slashDropdown');
            filter = (filter || '').toLowerCase();

            // 宽度跟随输入框
            $dd.width($('#messageInput').outerWidth());

            var filtered = self.slashItems;
            if (filter) {
                filtered = $.grep(self.slashItems, function(item) {
                    return item.name.toLowerCase().indexOf(filter) >= 0 || item.desc.toLowerCase().indexOf(filter) >= 0;
                });
            }

            if (filtered.length === 0) {
                $dd.html('<div class="slash-empty">未找到匹配的规则或技能</div>');
            } else {
                // 分组
                var rulesHtml = '';
                var skillsHtml = '';
                $.each(filtered, function(i, item) {
                    var li = '<div class="slash-item" data-index="' + i + '" data-type="' + item.type + '" data-name="' + self.escapeAttr(item.name) + '">' +
                        '<span class="slash-icon">' + (item.type === 'rule' ? '📋' : '🛠️') + '</span>' +
                        '<span class="slash-name">' + self.escapeHtml(item.name) + '</span>' +
                        (item.desc ? '<span class="slash-desc">' + self.escapeHtml(item.desc) + '</span>' : '') +
                        '</div>';
                    if (item.type === 'rule') rulesHtml += li;
                    else skillsHtml += li;
                });
                var html = '';
                if (rulesHtml) html += '<div class="slash-group"><div class="slash-group-title">规则</div>' + rulesHtml + '</div>';
                if (skillsHtml) html += '<div class="slash-group"><div class="slash-group-title">技能</div>' + skillsHtml + '</div>';
                $dd.html(html);

                // 点击选中
                $dd.find('.slash-item').on('mousedown', function(e) {
                    e.preventDefault();
                    var name = $(this).data('name');
                    self.insertSlashCommand(name);
                });
            }

            self.slashActiveIndex = filtered.length > 0 ? 0 : -1;
            self.updateSlashActive();
            $dd.addClass('show');
        },

        hideSlashDropdown: function() {
            $('#slashDropdown').removeClass('show').empty();
            this.slashActiveIndex = -1;
        },

        navigateSlashDropdown: function(direction) {
            var $items = $('#slashDropdown .slash-item');
            if ($items.length === 0) return;
            if (direction === 'up') {
                this.slashActiveIndex = this.slashActiveIndex <= 0 ? $items.length - 1 : this.slashActiveIndex - 1;
            } else {
                this.slashActiveIndex = this.slashActiveIndex >= $items.length - 1 ? 0 : this.slashActiveIndex + 1;
            }
            this.updateSlashActive();
            // 滚动到可见区域
            var $active = $items.eq(this.slashActiveIndex);
            if ($active.length) {
                $active[0].scrollIntoView({ block: 'nearest' });
            }
        },

        updateSlashActive: function() {
            $('#slashDropdown .slash-item').removeClass('active').eq(this.slashActiveIndex).addClass('active');
        },

        selectSlashItem: function() {
            var $active = $('#slashDropdown .slash-item.active');
            if ($active.length) {
                this.insertSlashCommand($active.data('name'));
            }
        },

        insertSlashCommand: function(name) {
            var input = $('#messageInput')[0];
            var val = input.value;
            var cursorPos = input.selectionStart;

            // 找到 / 的起始位置（光标前最近的 /）
            var slashStart = cursorPos;
            while (slashStart > 0 && val[slashStart - 1] !== '/') {
                slashStart--;
            }
            if (slashStart > 0 && val[slashStart - 1] === '/') {
                slashStart--;
            }

            // 替换 / 及其后面的文本为选中名称
            var before = val.substring(0, slashStart);
            var after = val.substring(cursorPos);
            var newVal = before + name + ' ' + after;
            $(input).val(newVal);
            input.focus();
            // 光标定位到插入名称后面
            var newPos = before.length + name.length + 1;
            input.setSelectionRange(newPos, newPos);
            // 触发 input 事件更新高度
            $(input).trigger('input');

            this.hideSlashDropdown();
        },

        // 检查输入框中的 / 触发
        checkSlashTrigger: function(input) {
            var val = input.value;
            var cursorPos = input.selectionStart;

            // 找到光标前最近的 /
            var slashPos = -1;
            for (var i = cursorPos - 1; i >= 0; i--) {
                if (val[i] === '/') {
                    // / 必须在一行的开头或空格后面
                    if (i === 0 || val[i - 1] === ' ' || val[i - 1] === '\n') {
                        slashPos = i;
                    }
                    break;
                }
                if (val[i] === ' ' || val[i] === '\n') break;
            }

            if (slashPos >= 0) {
                var filter = val.substring(slashPos + 1, cursorPos);
                var self = this;
                // 如果尚未加载，显示加载中
                if (self.slashItems.length === 0 && !self.slashLoading) {
                    $('#slashDropdown').html('<div class="slash-empty">加载中...</div>').addClass('show');
                }
                self.loadSlashCommands(function() {
                    self.showSlashDropdown(filter);
                });
            } else {
                this.hideSlashDropdown();
            }
        }
    };

    // Ctrl+Enter发送，Enter换行；/ 下拉框、@ 引用下拉框导航
    $('#messageInput').on('keydown', function(e) {
        var $dd = $('#slashDropdown');
        var $ref = $('#refDropdown');
        if ($dd.hasClass('show')) {
            if (e.keyCode === 38) { // 上箭头
                e.preventDefault();
                aidev.navigateSlashDropdown('up');
                return;
            }
            if (e.keyCode === 40) { // 下箭头
                e.preventDefault();
                aidev.navigateSlashDropdown('down');
                return;
            }
            if (e.keyCode === 13 && !e.shiftKey) { // Enter 选中
                e.preventDefault();
                aidev.selectSlashItem();
                return;
            }
            if (e.keyCode === 27) { // Escape 关闭
                e.preventDefault();
                aidev.hideSlashDropdown();
                return;
            }
        }
        // @ 引用下拉框显示时，Enter/方向键交给引用逻辑处理
        if ($ref.hasClass('show') && (e.keyCode === 13 || e.keyCode === 38 || e.keyCode === 40 || e.keyCode === 27)) {
            return;
        }
        // Ctrl/Cmd+Enter 发送，Enter 默认换行
        if (e.keyCode === 13 && (e.ctrlKey || e.metaKey)) {
            e.preventDefault();
            aidev.sendMessage();
        }
    });

    // textarea 自适应高度 + / 触发检测
    $('#messageInput').on('input', function() {
        this.style.height = 'auto';
        this.style.height = Math.min(this.scrollHeight, 160) + 'px';
        aidev.checkSlashTrigger(this);
    });

    // 点击外部关闭 / 下拉框
    $(document).on('mousedown', function(e) {
        var $dd = $('#slashDropdown');
        if ($dd.hasClass('show') && !$(e.target).closest('#slashDropdown').length && !$(e.target).is('#messageInput')) {
            aidev.hideSlashDropdown();
        }
    });

    // 新建项目表单提交
    form.on('submit(createProject)', function(data) {
        aidev.createProject(data.field);
        return false;
    });

    // 编辑项目表单提交
    form.on('submit(editProject)', function(data) {
        aidev.saveEditProject(data.field);
        return false;
    });

    // 模型选择器切换
    form.on('select(modelSelector)', function(data) {
        if (data.value) {
            aidev.currentModelId = parseInt(data.value);
        }
    });

    // 代码块展开/折叠（事件委托）
    $('#messageList').on('click', '.btn-toggle', function() {
        var $block = $(this).closest('.code-block');
        var $btn = $(this);
        if ($block.hasClass('collapsed')) {
            $block.removeClass('collapsed');
            $btn.text('收起');
        } else {
            $block.addClass('collapsed');
            $btn.text('展开');
        }
    });

    aidev.init();
});
</script>
</body>
</html>
