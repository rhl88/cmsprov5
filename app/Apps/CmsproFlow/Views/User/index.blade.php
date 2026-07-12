<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>工作流</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html, body { height: 100%; overflow: hidden; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; background: #f5f7fa; }
        .top-nav {
            height: 48px; background: #1a1a2e; display: flex; align-items: center;
            padding: 0 16px; flex-shrink: 0;
        }
        .tab-bar { display: flex; flex: 1; height: 100%; }
        .tab-item {
            padding: 0 18px; display: flex; align-items: center;
            font-size: 13px; color: #8899aa; cursor: pointer;
            border-bottom: 2px solid transparent; transition: all 0.2s;
            white-space: nowrap; user-select: none;
        }
        .tab-item:hover { color: #c0d0e0; background: rgba(255,255,255,0.05); }
        .tab-item.active { color: #1890ff; border-bottom-color: #1890ff; background: rgba(24,144,255,0.08); }
        .main-wrap { height: calc(100vh - 48px); display: flex; flex-direction: column; }
        .tab-panel { display: none; flex: 1; }
        .tab-panel.active { display: flex; }
        .tab-panel iframe { flex: 1; border: none; width: 100%; height: 100%; }
        .designer-wrap { flex: 1; display: flex; flex-direction: column; }
        .designer-empty {
            flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center;
            color: #999; font-size: 14px; background: #fafafa;
        }
        .designer-empty .icon { font-size: 48px; margin-bottom: 12px; opacity: 0.4; }
        .designer-empty .tip { margin-bottom: 16px; }
        .designer-empty .btn { padding: 6px 20px; background: #1890ff; color: #fff; border: none; border-radius: 4px; cursor: pointer; font-size: 13px; }
        .designer-empty .btn:hover { background: #40a9ff; }
        .designer-content { flex: 1; display: none; flex-direction: column; }
        .designer-content.active { display: flex; }
        .layui-btn { margin-left: 8px; }
    </style>
</head>
<body>
<div class="top-nav">
    <div class="tab-bar">
        <div class="tab-item active" data-tab="flows">我的工作流</div>
        <div class="tab-item" data-tab="designer">设计器</div>
        <div class="tab-item" data-tab="execute">执行</div>
        <div class="tab-item" data-tab="agent">Agent</div>
        <div class="tab-item" data-tab="agent-mgr">Agent 管理</div>
        <span style="flex:1;"></span>
        <div class="tab-item" data-tab="models">模型管理</div>
    </div>
</div>
<div class="main-wrap">
    <div class="tab-panel active" id="panel-flows">
        <iframe src="{{ route('cmspro.flow.user.flow.index') }}" title="我的工作流"></iframe>
    </div>
    <div class="tab-panel" id="panel-designer">
        <div class="designer-wrap" id="designerPanel">
            <div class="designer-empty" id="designerEmpty">
                <div class="icon">⚙️</div>
                <div class="tip">请先在「我的工作流」中选择一个流程进行设计</div>
                <button class="btn" id="btnGoFlows">去我的工作流</button>
            </div>
            <div class="designer-content" id="designerContent">
                <iframe src="about:blank" title="流程设计器" id="designerIframe"></iframe>
            </div>
        </div>
    </div>
    <div class="tab-panel" id="panel-execute">
        <div class="designer-empty" id="executeEmpty" style="display:none;">
            <div class="icon">▶️</div>
            <div class="tip">请先在「我的工作流」中选择一个流程进行执行</div>
            <button class="btn" id="btnGoFlowsFromExecute">去我的工作流</button>
        </div>
        <iframe src="about:blank" title="执行" id="executeIframe" style="display:none;"></iframe>
    </div>
    <div class="tab-panel" id="panel-agent">
        <iframe src="{{ route('cmspro.flow.user.agent.run') }}" title="Agent"></iframe>
    </div>
    <div class="tab-panel" id="panel-agent-mgr">
        <iframe src="{{ route('cmspro.flow.user.agent.defs') }}" title="Agent 管理"></iframe>
    </div>
    <div class="tab-panel" id="panel-models">
        <iframe src="{{ route('cmspro.flow.user.model.index') }}" title="模型管理"></iframe>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script>
layui.use(['layer', 'jquery'], function(){
    var layer = layui.layer, $ = layui.jquery;
    var currentTab = 'flows';

    function switchTab(tabId, url) {
        if (tabId === currentTab) return;
        $('.tab-item').removeClass('active');
        $('.tab-item[data-tab="' + tabId + '"]').addClass('active');
        $('.tab-panel').removeClass('active');
        $('#panel-' + tabId).addClass('active');
        currentTab = tabId;

        if (tabId === 'designer' && url) {
            $('#designerIframe').attr('src', url);
            $('#designerEmpty').hide();
            $('#designerContent').addClass('active');
            $('#designerIframe').show();
        }
        if (tabId === 'execute' && url) {
            $('#executeIframe').attr('src', url);
            $('#executeEmpty').hide();
            $('#executeIframe').show();
        }
        // 点击设计器/执行 Tab 但无 URL 时保持空状态
        if (tabId === 'designer' && !url) {
            var src = $('#designerIframe').attr('src');
            if (!src || src === 'about:blank') {
                $('#designerEmpty').show();
                $('#designerContent').removeClass('active');
                $('#designerIframe').hide();
            }
        }
        if (tabId === 'execute' && !url) {
            var src = $('#executeIframe').attr('src');
            if (!src || src === 'about:blank') {
                $('#executeEmpty').show();
                $('#executeIframe').hide();
            }
        }
    }

    $('.tab-item').on('click', function(){
        switchTab($(this).data('tab'));
    });

    // 空状态「去我的工作流」按钮
    $('#btnGoFlows, #btnGoFlowsFromExecute').on('click', function(){
        switchTab('flows');
    });

    // 监听 iframe postMessage
    window.addEventListener('message', function(e) {
        if (typeof e.data !== 'string') return;

        // 设计器全屏/退出全屏（来自 iframe）
        if (e.data === 'designer:fullscreen-on') {
            // 隐藏设计器 iframe，显示"全屏设计中"遮罩
            $('#designerIframe').hide();
            if ($('#designerFullscreenTip').length === 0) {
                $('.designer-wrap').append(
                    '<div id="designerFullscreenTip" style="display:flex;align-items:center;justify-content:center;flex-direction:column;flex:1 1 100%;gap:12px;color:#666;">' +
                    '<div style="font-size:40px;">⚙️</div>' +
                    '<div style="font-size:16px;font-weight:bold;color:#333;">全屏设计中</div>' +
                    '<div style="font-size:13px;color:#999;">设计器已在独立全屏窗口中打开，关闭后自动刷新</div>' +
                    '</div>'
                );
            } else {
                $('#designerFullscreenTip').show();
            }
            return;
        }
        if (e.data === 'designer:fullscreen-off') {
            // 隐藏遮罩
            $('#designerFullscreenTip').hide();
            // 重新加载 iframe
            var iframe = $('#designerIframe')[0];
            if (iframe) {
                var src = iframe.src;
                iframe.src = 'about:blank';
                setTimeout(function(){ iframe.src = src; }, 100);
            }
            $('#designerIframe').show();
            return;
        }

        var parts = e.data.split(':');
        if (parts[0] === 'switch-tab') {
            var tabId = parts[1];
            var url = parts.slice(2).join(':');
            switchTab(tabId, url || undefined);
        }
    });

    // 监听设计器关闭事件（兼容独立全屏窗口）
    window.addEventListener('storage', function(e) {
        if (e.key === 'flow_designer_closed') {
            var iframe = $('#panel-flows iframe')[0];
            if (iframe) iframe.contentWindow.location.reload();
        }
    });
});
</script>
</body>
</html>
