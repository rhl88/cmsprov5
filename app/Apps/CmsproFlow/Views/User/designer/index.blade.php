<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>流程设计器 - {{ $flow->name }}</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <link rel="stylesheet" href="{{ asset('apps/cmspro.flow/drawflow/drawflow.min.css') }}">
    <style>
        :root { --border-color: #cacaca; }
        html, body { height: 100%; margin: 0; overflow: hidden; }
        .designer-wrap { display: flex; flex-direction: column; height: 100vh; }
        .designer-header { display: flex; justify-content: space-between; align-items: center; padding: 8px 16px; background: #fff; border-bottom: 1px solid #e6e6e6; flex-shrink: 0; }
        .designer-header h2 { font-size: 16px; margin: 0; }
        .designer-header .actions .layui-btn { margin-left: 6px; }
        .designer-body { display: flex; flex: 1; min-height: 0; }
        .node-panel { width: 180px; flex-shrink: 0; background: #fff; border-right: 1px solid #e6e6e6; overflow-y: auto; }
        .node-panel .panel-title { padding: 10px 12px; font-weight: bold; border-bottom: 1px solid #f0f0f0; background: #fafafa; }
        .node-class { border-bottom: 1px solid #f0f0f0; }
        .node-class .class-name { padding: 7px 12px; font-size: 13px; color: #666; background: #fafafa; cursor: pointer; user-select: none; }
        .node-class .class-name:hover { background: #f0f0f0; }
        .node-class .class-name .tree-icon { width: 14px; display: inline-block; color: #999; font-size: 12px; }
        .node-item { padding: 6px 12px 6px 20px; cursor: grab; font-size: 12px; border-left: 3px solid transparent; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .node-item:hover { background: #e6f7ff; border-left-color: #1890ff; }
        .node-item:active { cursor: grabbing; }
        .node-item i { margin-right: 4px; color: #1890ff; }
        .canvas-wrap { flex: 1; min-width: 0; position: relative; overflow: hidden; }
        /* 网格背景 */
        #drawflow { width: 100%; height: 100%; background-size: 25px 25px; background-image: linear-gradient(to right, #f1f1f1 1px, transparent 1px), linear-gradient(to bottom, #f1f1f1 1px, transparent 1px); }
        .property-panel { width: 340px; flex-shrink: 0; background: #fff; border-left: 1px solid #e6e6e6; display: flex; flex-direction: column; }
        .property-panel .panel-title { padding: 10px 12px; font-weight: bold; border-bottom: 1px solid #f0f0f0; background: #fafafa; }
        .property-panel .property-title { display: flex; justify-content: space-between; align-items: center; }
        .property-panel .node-search { display: flex; align-items: center; background: #fff; border: 1px solid #d9d9d9; border-radius: 4px; padding: 0 6px; height: 26px; }
        .property-panel .node-search input { border: none; outline: none; width: 96px; font-size: 12px; font-weight: normal; background: transparent; }
        .property-panel .node-search i { color: #999; cursor: pointer; font-size: 13px; }
        .property-panel .node-search i:hover { color: #1890ff; }
        .property-tabs { display: flex; border-bottom: 1px solid #e6e6e6; }
        .property-tabs .tab { flex: 1; text-align: center; padding: 8px; cursor: pointer; font-size: 13px; }
        .property-tabs .tab.active { color: #1890ff; border-bottom: 2px solid #1890ff; }
        .property-content { flex: 1; overflow-y: auto; padding: 12px; }
        .property-content .layui-form-label { text-align: unset; padding: 9px 0px; }
        .property-empty { text-align: center; color: #999; padding: 40px 0; font-size: 13px; }
        .code-editor-wrap { position: absolute; top: 0; left: 0; right: 0; bottom: 0; display: none; z-index: 10; background: #fff; }
        .code-editor-wrap .editor-toolbar { padding: 6px 10px; background: #f0f0f0; border-bottom: 1px solid #ddd; display: flex; justify-content: space-between; align-items: center; }
        #codeEditor { position: absolute; top: 38px; left: 0; right: 0; bottom: 0; }
        /* 节点样式 */
        .drawflow .drawflow-node { background: #fff; border: 1px solid var(--border-color); -webkit-box-shadow: 0 2px 15px 2px var(--border-color); box-shadow: 0 2px 15px 2px var(--border-color); padding: 0; width: 50px; height: 50px; }
        .drawflow .drawflow-node.selected { background: #fff !important; border: 2px solid #4ea9ff; -webkit-box-shadow: 0 2px 20px 2px #4ea9ff; box-shadow: 0 2px 20px 2px #4ea9ff; }
        /* 节点内容：图标居中，名称显示在节点框下方 */
        .drawflow-node .node-icon { text-align: center; font-size: 22px; line-height: 48px; height: 48px; }
        .drawflow-node .node-name-caption {
            position: absolute;
            top: 55px;
            left: 50%;
            transform: translateX(-50%);
            text-align: center;
            font-size: 12px;
            color: #000;
            line-height: 1.3;
            white-space: nowrap;
            pointer-events: none;
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            text-shadow: -1px -1px 0 #fff, 1px -1px 0 #fff, -1px 1px 0 #fff, 1px 1px 0 #fff, 0 0 3px #fff;
        }
        .drawflow-node.has-code .node-name-caption::after { content: " ◇"; color: #fa8c16; font-size: 9px; white-space: nowrap; }
        /* 连线样式 */
        .drawflow .connection .main-path { stroke: #a5a5a5; stroke-width: 3px; fill: none; }
        .drawflow .connection .main-path:hover { stroke: #757575; }
        .drawflow .connection.has-code .main-path { stroke: #fa8c16; stroke-width: 3px; fill: none; }
        .drawflow .connection.has-code .main-path:hover { stroke: #d46b08; }
        .drawflow .connection .point { stroke: var(--border-color); stroke-width: 2; fill: white; }
        .drawflow .connection .point.selected, .drawflow .connection .point:hover { fill: #4ea9ff; }
        /* 连线标签 */
        .connection-label { font-size: 11px; fill: #333; text-anchor: middle; dominant-baseline: central; pointer-events: none; stroke: #fff; stroke-width: 3px; stroke-linejoin: round; paint-order: stroke; }
        /* 输入输出点 - 隐藏，连线从节点中心(25,25)位置出发 */
        .drawflow .drawflow-node .output {
            position: absolute !important;
            left: 25px !important;
            top: 25px !important;
            width: 2px !important;
            height: 2px !important;
            opacity: 0 !important;
            z-index: -1 !important;
            margin: 0 !important;
            border-radius: 0 !important;
            background: transparent !important;
            border: none !important;
        }
        .drawflow .drawflow-node .input {
            position: absolute !important;
            left: 25px !important;
            top: 25px !important;
            width: 2px !important;
            height: 2px !important;
            opacity: 0 !important;
            z-index: -1 !important;
            margin: 0 !important;
            border-radius: 0 !important;
            background: transparent !important;
            border: none !important;
        }
        .drawflow .drawflow-node .input:hover, .drawflow .drawflow-node .output:hover { background: #4ea9ff; }
        /* 双击连线激活模式 - 输出/输入点覆盖整个节点区域 */
        .drawflow .drawflow-node.dblclick-line .output,
        .drawflow .drawflow-node.dblclick-line .input.dblclick-input-active {
            position: absolute !important;
            left: 0px !important;
            top: 0px !important;
            width: 50px !important;
            height: 50px !important;
            opacity: 0 !important;
            z-index: 999 !important;
            margin: 0 !important;
            border-radius: 0 !important;
            background: transparent !important;
            border: none !important;
        }
        /* 删除按钮重定位 */
        .drawflow .drawflow-delete { width: 18px; height: 18px; line-height: 16px; border: 2px solid #4ea9ff; background: white; color: #4ea9ff; -webkit-box-shadow: 0 2px 20px 2px #4ea9ff; box-shadow: 0 2px 20px 2px #4ea9ff; }
        .parent-node .drawflow-delete { right: -10px; top: -10px; }
        /* 画布控制栏 */
        .canvas-controls { position: absolute; bottom: 15px; right: 15px; z-index: 5; display: flex; align-items: center; gap: 6px; background: #555; border-radius: 4px; padding: 4px 8px; }
        .canvas-controls .ctrl-btn { color: #fff; font-size: 18px; cursor: pointer; padding: 2px 4px; transition: color 0.2s; }
        .canvas-controls .ctrl-btn:hover { color: #4ea9ff; }
        .canvas-controls .ctrl-sep { width: 1px; height: 18px; background: #777; }
        /* header 中央 Tab */
        .header-tabs { display: flex; align-items: center; gap: 4px; }
        .header-tabs .htab { padding: 6px 18px; cursor: pointer; font-size: 14px; color: #666; border-radius: 4px; }
        .header-tabs .htab:hover { color: #1890ff; }
        .header-tabs .htab.active { color: #fff; background: #1890ff; }
        /* 运行日志 / 运行调试 视图 */
        .run-view { display: none; flex: 1; min-height: 0; }
        .run-view.active { display: flex; }
        .run-left { width: 240px; flex-shrink: 0; background: #fff; border-right: 1px solid #e6e6e6; overflow-y: auto; }
        .run-left .panel-title { padding: 10px 12px; font-weight: bold; border-bottom: 1px solid #f0f0f0; background: #fafafa; }
        .run-left .run-item { padding: 10px 12px; cursor: pointer; font-size: 13px; border-bottom: 1px solid #f5f5f5; border-left: 3px solid transparent; }
        .run-left .run-item:hover { background: #e6f7ff; }
        .run-left .run-item.active { background: #e6f7ff; border-left-color: #1890ff; }
        .run-left .run-item .meta { color: #999; font-size: 12px; margin-top: 3px; }
        .run-left .run-empty { text-align: center; color: #999; padding: 30px 0; font-size: 13px; }
        .run-right { flex: 1; min-width: 0; overflow-y: auto; background: #fafafa; padding: 12px; }
        .run-right .log-card { background: #fff; border: 1px solid #e6e6e6; border-radius: 4px; padding: 10px 12px; margin-bottom: 10px; }
        .run-right .log-card .log-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px; }
        .run-right .log-card pre { white-space: pre-wrap; word-break: break-all; margin: 0; font-size: 12px; color: #333; max-height: 220px; overflow-y: auto; background: #f7f7f7; padding: 8px; border-radius: 3px; }
        .run-right .log-card .log-err { color: #f5222d; }
        .run-right .run-empty { text-align: center; color: #999; padding: 40px 0; font-size: 13px; }
        .badge-s0 { color:#fff;background:#f5222d;padding:1px 6px;border-radius:3px;font-size:12px; }
        .badge-s1 { color:#fff;background:#52c41a;padding:1px 6px;border-radius:3px;font-size:12px; }
        .badge-s2 { color:#fff;background:#faad14;padding:1px 6px;border-radius:3px;font-size:12px; }
        /* 运行调试：画布绿色高亮 */
        #debugFlow { width: 100%; height: 100%; background-size: 25px 25px; background-image: linear-gradient(to right, #f1f1f1 1px, transparent 1px), linear-gradient(to bottom, #f1f1f1 1px, transparent 1px); }
        #debugFlow .drawflow-node.trace-active { border: 2px solid #52c41a !important; box-shadow: 0 2px 20px 2px #52c41a !important; }
        #debugFlow .drawflow-node.has-trace { cursor: pointer; }
        #debugFlow .connection.trace-active .main-path { stroke: #52c41a !important; stroke-width: 4px !important; }
        .debug-canvas-wrap { flex: 1; min-width: 0; position: relative; overflow: hidden; }
        .debug-tip { position: absolute; top: 10px; left: 50%; transform: translateX(-50%); background: rgba(0,0,0,0.6); color: #fff; padding: 5px 14px; border-radius: 4px; font-size: 12px; z-index: 5; display: none; }
        /* 选框（box select） */
        .box-select-overlay { position: absolute; top: 0; left: 0; right: 0; bottom: 0; z-index: 500; display: none; cursor: crosshair; }
        .box-select-overlay.active { display: block; }
        .box-select-rect { position: absolute; border: 1px dashed #1890ff; background: rgba(24,144,255,0.1); pointer-events: none; z-index: 501; }
        .drawflow .drawflow-node.multi-selected { outline: 2px solid #1890ff; outline-offset: 2px; background: #e6f7ff !important; }
        .multi-drag-ghost { display: none; position: absolute; left: 0; top: 0; pointer-events: none; z-index: 10000; font-size: 12px; background: #1890ff; color: #fff; padding: 2px 10px; border-radius: 4px; white-space: nowrap; }
    </style>
</head>
<body>
<div class="designer-wrap">
    <div class="designer-header">
        <h2><i class="fa fa-sitemap"></i> {{ $flow->name }} <span style="font-size:12px;color:#999;font-weight:normal;">设计器</span></h2>
        <div class="header-tabs">
            <div class="htab active" data-view="flow">流程视图</div>
            <div class="htab" data-view="runlog">运行日志</div>
            <div class="htab" data-view="debug">运行调试</div>
        </div>
        <div class="actions">
            <select id="aiModelSelect" title="AI 模型" style="height:30px;border:1px solid #d9d9d9;border-radius:2px;padding:0 6px;margin-right:6px;max-width:180px;vertical-align:middle;">
                <option value="">默认模型</option>
            </select>
            <button type="button" class="layui-btn layui-btn-sm" id="btnAiRefine" style="background:#ff5722;"><i class="fa fa-comments"></i> AI 完善工作流</button>
            <button type="button" class="layui-btn layui-btn-sm" id="btnAiSuggest" style="background:#722ed1;"><i class="fa fa-magic"></i> AI 补充节点</button>
            <button type="button" class="layui-btn layui-btn-sm layui-btn-normal" id="btnSave"><i class="fa fa-save"></i> 保存</button>
            <button type="button" class="layui-btn layui-btn-sm layui-btn-primary" id="btnFullscreen"><i class="fa fa-expand"></i> 全屏沉浸</button>
            <button type="button" class="layui-btn layui-btn-sm layui-btn-primary" id="btnCloseFullscreen" style="display:none;"><i class="fa fa-compress"></i> 关闭</button>
        </div>
    </div>
    <div class="designer-body" id="viewFlow">
        <div class="node-panel">
            <div class="panel-title"><i class="fa fa-cubes"></i> 节点应用库</div>
            <div id="nodeList"></div>
        </div>
        <div class="canvas-wrap" id="canvasWrap">
            <div id="drawflow"></div>
            <div class="box-select-overlay" id="boxSelectOverlay">
                <div class="box-select-rect" id="boxSelectRect"></div>
            </div>
            <div class="multi-drag-ghost" id="multiDragGhost">0 个节点</div>
            <!-- 画布控制栏 -->
            <div class="canvas-controls">
                <i class="ctrl-btn fa fa-lock" id="btnLockNode" title="锁定节点（不可移动）"></i>
                <i class="ctrl-btn fa fa-unlock" id="btnUnlockNode" title="解锁节点" style="display:none;"></i>
                <span class="ctrl-sep"></span>
                <i class="ctrl-btn fa fa-lock" id="btnLockCanvas" title="锁定画布（不可拖拽）"></i>
                <i class="ctrl-btn fa fa-unlock" id="btnUnlockCanvas" title="解锁画布" style="display:none;"></i>
                <span class="ctrl-sep"></span>
                <i class="ctrl-btn fa fa-home" id="btnResetPos" title="恢复画布位置（Alt+R）"></i>
                <span class="ctrl-sep"></span>
                <i class="ctrl-btn fa fa-search-minus" id="btnZoomOut" title="缩小（Ctrl+滚轮↓）"></i>
                <i class="ctrl-btn fa fa-search" id="btnZoomReset" title="恢复缩放（Ctrl+中键）"></i>
                <i class="ctrl-btn fa fa-search-plus" id="btnZoomIn" title="放大（Ctrl+滚轮↑）"></i>
            </div>
            <div class="code-editor-wrap" id="codeEditorWrap">
                <div class="editor-toolbar">
                    <span id="codeEditorTitle">代码编辑</span>
                    <div>
                        <button type="button" class="layui-btn layui-btn-xs layui-btn-normal" id="btnSaveCode"><i class="fa fa-save"></i> 保存代码</button>
                        <button type="button" class="layui-btn layui-btn-xs layui-btn-primary" id="btnCloseCode"><i class="fa fa-close"></i> 关闭</button>
                    </div>
                </div>
                <div id="codeEditor"></div>
            </div>
        </div>
        <div class="property-panel">
            <div class="panel-title property-title">
                <span><i class="fa fa-cog"></i> 属性配置</span>
                <div class="node-search">
                    <input type="text" id="nodeSearchInput" placeholder="输入节点ID定位" autocomplete="off">
                    <i class="fa fa-search" id="nodeSearchBtn" title="定位节点"></i>
                </div>
            </div>
            <div class="property-content" id="propertyContent">
                <div class="property-empty">请选择一个节点查看配置</div>
            </div>
        </div>
    </div>

    <!-- 运行日志视图 -->
    <div class="run-view" id="viewRunlog">
        <div class="run-left">
            <div class="panel-title"><i class="fa fa-calendar"></i> 运行日期</div>
            <div id="runLogDateList"><div class="run-empty">加载中...</div></div>
        </div>
        <div class="run-right" id="runLogDetail">
            <div class="run-empty">选择左侧日期查看当日日志；未选择时显示最新运行动态（自动刷新）</div>
        </div>
    </div>

    <!-- 运行调试视图 -->
    <div class="run-view" id="viewDebug">
        <div class="run-left">
            <div class="panel-title"><i class="fa fa-bug"></i> 运行实例</div>
            <div id="debugInstanceList"><div class="run-empty">加载中...</div></div>
        </div>
        <div class="debug-canvas-wrap">
            <div id="debugFlow"></div>
            <div class="debug-tip" id="debugTip"></div>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('apps/cmspro.flow/drawflow/drawflow.min.js') }}"></script>
<script src="{{ asset('apps/cmspro.flow/ace/ace.js') }}"></script>
<script>
layui.use(['form', 'layer', 'jquery'], function(){
    var form = layui.form, layer = layui.layer, $ = layui.jquery;
    var flowId = parseInt('{{ $flow->id }}');
    var editor = null;
    var aceEditor = null;
    var nodeAppsMap = {};  // alias -> app
    var currentSelectedNode = null;  // Drawflow 节点 ID
    var currentConnectionInfo = null; // {input_id, output_id} 当前选中连线
    var connectionDataMap = {};      // "inputId-outputId" -> {name}
    var currentCodeContext = null;   // {type:'node'|'line', node_id, input_id?, output_id?}
    var saveTimer = null;
    var isImporting = false;  // 批量导入标记，防止 nodeCreated 期间触发 selectNode
    var cachedFlowData = null; // 缓存流程数据，供运行调试画布复用
    var debugEditor = null;    // 运行调试只读画布 Drawflow 实例
    var runLogTimer = null;    // 运行日志实时动态轮询定时器
    var currentRunView = 'flow'; // 当前视图：flow | runlog | debug
    var debugTraceMap = {};    // 运行调试：node_no → 该节点轨迹步骤（供双击查看返回信息）
    var debugDblbound = false; // 运行调试画布双击事件是否已绑定

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: { 401: function(){ layer.msg('登录已过期，请重新登录', {icon:2,time:1500}, function(){ top.location.href='/login'; }); } }
    });

    // ========== Ctrl+框选多选节点 ==========
    var selectedNodes = [];  // drawflow 节点 id（字符串数组）
    var boxSelectStart = null;  // {x, y} 选区起点

    function getNodePositions(){
        // 获取 drawflow 画布中所有节点相对于画布的位置
        var nodes = document.querySelectorAll('#drawflow .drawflow-node');
        var positions = {};
        nodes.forEach(function(el){
            var id = el.id.replace('node-', '');
            // 获取 transform: translate(Xpx, Ypx)
            var transform = el.style.transform;
            var match = transform && transform.match(/translate\(([-\d.]+)px,\s*([-\d.]+)px\)/);
            if (match) {
                positions[id] = { x: parseFloat(match[1]), y: parseFloat(match[2]) };
            }
        });
        return positions;
    }

    function clearSelection(){
        document.querySelectorAll('#drawflow .drawflow-node.multi-selected').forEach(function(el){
            el.classList.remove('multi-selected');
        });
        selectedNodes = [];
        updateGhost();
    }

    function updateGhost(){
        var ghost = document.getElementById('multiDragGhost');
        if (selectedNodes.length > 0) {
            ghost.textContent = '已选 ' + selectedNodes.length + ' 个节点（按住 Ctrl 框选）';
            ghost.style.display = 'block';
        } else {
            ghost.style.display = 'none';
        }
    }

    // ========== Ctrl+框选多选节点 ==========
    var selectedNodes = [];  // drawflow 节点 id
    var overlay = document.getElementById('boxSelectOverlay');
    var rectEl = document.getElementById('boxSelectRect');
    var isBoxSelecting = false;
    var boxSelectStart = null;

    function clearSelection(){
        document.querySelectorAll('#drawflow .drawflow-node.multi-selected').forEach(function(el){
            el.classList.remove('multi-selected');
        });
        selectedNodes = [];
        var ghost = document.getElementById('multiDragGhost');
        ghost.style.display = 'none';
    }

    // 在 canvas-wrap 上拦截 Ctrl+左键（捕获阶段阻止 drawflow 接收事件）
    document.getElementById('canvasWrap').addEventListener('mousedown', function(e){
        // Ctrl+左键启动框选
        if ((e.ctrlKey || e.metaKey) && e.button === 0 && !e.target.closest('.canvas-controls')) {
            e.stopPropagation();
            var wrapRect = this.getBoundingClientRect();
            boxSelectStart = {
                x: e.clientX - wrapRect.left,
                y: e.clientY - wrapRect.top
            };
            isBoxSelecting = true;
            overlay.classList.add('active');
            rectEl.style.left = boxSelectStart.x + 'px';
            rectEl.style.top = boxSelectStart.y + 'px';
            rectEl.style.width = '0px';
            rectEl.style.height = '0px';
            return;
        }

        // 如果点击的不是多选节点，清除多选状态
        if (selectedNodes.length > 0) {
            var nodeEl = e.target.closest('.drawflow-node');
            if (!nodeEl || selectedNodes.indexOf(nodeEl.id.replace('node-', '')) === -1) {
                clearSelection();
            }
        }
    }, true);  // 捕获阶段

    document.addEventListener('mousemove', function(e){
        if (!isBoxSelecting) return;
        var wrapRect = document.getElementById('canvasWrap').getBoundingClientRect();
        var cx = e.clientX - wrapRect.left;
        var cy = e.clientY - wrapRect.top;
        var x = Math.min(boxSelectStart.x, cx);
        var y = Math.min(boxSelectStart.y, cy);
        var w = Math.abs(cx - boxSelectStart.x);
        var h = Math.abs(cy - boxSelectStart.y);
        rectEl.style.left = x + 'px';
        rectEl.style.top = y + 'px';
        rectEl.style.width = w + 'px';
        rectEl.style.height = h + 'px';
    });

    document.addEventListener('mouseup', function(e){
        if (!isBoxSelecting) return;
        isBoxSelecting = false;
        overlay.classList.remove('active');
        rectEl.style.width = '0px';
        rectEl.style.height = '0px';

        // 选区太小视为误触
        if (Math.abs(e.clientX - (boxSelectStart ? (document.getElementById('canvasWrap').getBoundingClientRect().left + boxSelectStart.x) : 0)) < 5 &&
            Math.abs(e.clientY - (boxSelectStart ? (document.getElementById('canvasWrap').getBoundingClientRect().top + boxSelectStart.y) : 0)) < 5) {
            if (selectedNodes.length > 0) clearSelection();
            boxSelectStart = null;
            return;
        }

        // 计算选区在视口坐标系中的边界
        var wrapRect = document.getElementById('canvasWrap').getBoundingClientRect();
        var selVpLeft   = wrapRect.left + Math.min(boxSelectStart.x, e.clientX - wrapRect.left);
        var selVpTop    = wrapRect.top  + Math.min(boxSelectStart.y, e.clientY - wrapRect.top);
        var selVpRight  = wrapRect.left + Math.max(boxSelectStart.x, e.clientX - wrapRect.left);
        var selVpBottom = wrapRect.top  + Math.max(boxSelectStart.y, e.clientY - wrapRect.top);
        boxSelectStart = null;

        // 矩形相交判断
        var hitIds = [];
        document.querySelectorAll('#drawflow .drawflow-node').forEach(function(el){
            var r = el.getBoundingClientRect();
            if (r.left < selVpRight && r.right > selVpLeft && r.top < selVpBottom && r.bottom > selVpTop) {
                var id = el.id.replace('node-', '');
                hitIds.push(id);
                el.classList.add('multi-selected');
            } else {
                el.classList.remove('multi-selected');
            }
        });

        if (hitIds.length > 0) {
            selectedNodes = hitIds;
            document.getElementById('multiDragGhost').textContent = '已选 ' + selectedNodes.length + ' 个节点';
            document.getElementById('multiDragGhost').style.display = 'block';
        } else {
            clearSelection();
        }
    });

    // Ctrl+A 全选
    document.addEventListener('keydown', function(e){
        if ((e.ctrlKey || e.metaKey) && e.key === 'a' && e.target.closest('#canvasWrap') && !e.target.closest('input,textarea')) {
            e.preventDefault();
            document.querySelectorAll('#drawflow .drawflow-node').forEach(function(el){
                selectedNodes.push(el.id.replace('node-', ''));
                el.classList.add('multi-selected');
            });
            document.getElementById('multiDragGhost').textContent = '已选 ' + selectedNodes.length + ' 个节点';
            document.getElementById('multiDragGhost').style.display = 'block';
        }
        // Delete 批量删除
        if ((e.key === 'Delete' || e.key === 'Backspace') && selectedNodes.length > 0 && !e.target.closest('input,textarea')) {
            e.preventDefault();
            layer.confirm('确认删除已选中的 ' + selectedNodes.length + ' 个节点？', function(idx){
                layer.close(idx);
                var ids = selectedNodes.slice();
                clearSelection();
                ids.forEach(function(id){ editor.removeNodeId(parseInt(id)); });
                isDirty = true;
            });
        }
    });

    // ========== 多选节点同步位移 ==========
    var multiDragStartPositions = {};

    // 直接访问 drawflow 内部数据（非深拷贝，写入生效）
    function getDrawflowLiveData(){
        if (!editor || !editor.drawflow || !editor.drawflow.drawflow) return null;
        var keys = Object.keys(editor.drawflow.drawflow);
        if (!keys.length) return null;
        return editor.drawflow.drawflow[keys[0]].data;
    }

    // 从节点获取位置（drawflow 用 offsetLeft/offsetTop 定位节点）
    function getNodeTranslate(id){
        var el = document.getElementById('node-' + id);
        if (!el) return null;
        return {x: el.offsetLeft, y: el.offsetTop};
    }

    // 在 drawflow 的节点 mousedown 冒泡阶段记录起始位置
    document.getElementById('drawflow').addEventListener('mousedown', function(e){
        if (e.button !== 0 || selectedNodes.length === 0) return;
        var nodeEl = e.target.closest('.drawflow-node');
        if (!nodeEl) return;
        var nodeId = nodeEl.id.replace('node-', '');
        if (selectedNodes.indexOf(nodeId) === -1) return;
        multiDragStartPositions = {};
        selectedNodes.forEach(function(id){
            var pos = getNodeTranslate(id);
            if (pos) multiDragStartPositions[id] = {x: pos.x, y: pos.y};
        });
        // 启动实时同步
        startRafSync();
    });

    function syncMultiSelectedPositions(movedId){
        var movedPos = getNodeTranslate(movedId);
        if (!movedPos || !multiDragStartPositions[movedId]) return;
        var dx = movedPos.x - multiDragStartPositions[movedId].x;
        var dy = movedPos.y - multiDragStartPositions[movedId].y;
        if (dx === 0 && dy === 0) return;
        selectedNodes.forEach(function(id){
            if (id === movedId || !multiDragStartPositions[id]) return;
            var newX = multiDragStartPositions[id].x + dx;
            var newY = multiDragStartPositions[id].y + dy;
            var el = document.getElementById('node-' + id);
            if (el) { el.style.left = newX + 'px'; el.style.top = newY + 'px'; }
            // 同步更新 drawflow 内部坐标
            var data = getDrawflowLiveData();
            if (data && data[id]) { data[id].pos_x = newX; data[id].pos_y = newY; }
        });
        // 更新所有受影响的连线（一次批量更新）
        if (editor) {
            selectedNodes.forEach(function(id){
                if (id !== movedId) editor.updateConnectionNodes('node-' + id);
            });
        }
        // 更新基准位置
        selectedNodes.forEach(function(id){
            var pos = getNodeTranslate(id);
            if (pos) multiDragStartPositions[id] = {x: pos.x, y: pos.y};
        });
        scheduleSave();
    }

    // ========== 实时同步拖拽（requestAnimationFrame 轮询） ==========
    var rafSyncId = null;

    function startRafSync(){
        if (rafSyncId) return;
        function tick(){
            if (selectedNodes.length === 0 || !multiDragStartPositions || Object.keys(multiDragStartPositions).length === 0) {
                rafSyncId = null; return;
            }
            rafSyncId = requestAnimationFrame(tick);

            // 获取 drawflow 当前选中的节点（拖拽时 node_selected 就是被拖拽的）
            var draggedId = null;
            if (editor && editor.node_selected) {
                draggedId = editor.node_selected.id.replace('node-', '');
            }
            if (!draggedId || selectedNodes.indexOf(draggedId) === -1) return;
            if (!multiDragStartPositions[draggedId]) return;

            // 检查是否真的发生了位移
            var draggedPos = getNodeTranslate(draggedId);
            if (!draggedPos) return;
            var dx = draggedPos.x - multiDragStartPositions[draggedId].x;
            var dy = draggedPos.y - multiDragStartPositions[draggedId].y;
            if (dx === 0 && dy === 0) return;

            // 同步其他选中节点
            selectedNodes.forEach(function(id){
                if (id === draggedId || !multiDragStartPositions[id]) return;
                var newX = multiDragStartPositions[id].x + dx;
                var newY = multiDragStartPositions[id].y + dy;
                var el = document.getElementById('node-' + id);
                if (el) { el.style.left = newX + 'px'; el.style.top = newY + 'px'; }
                var data = getDrawflowLiveData();
                if (data && data[id]) { data[id].pos_x = newX; data[id].pos_y = newY; }
            });
            // 更新连线（只在拖拽节点变化时更新一次）
            if (editor) {
                selectedNodes.forEach(function(id){
                    if (id !== draggedId) editor.updateConnectionNodes('node-' + id);
                });
            }
        }
        tick();
    }

    // ========== 带箭头的直线连线（旧版 DeFlow 兼容） ==========
    function drawLineArrow(x1, y1, x2, y2){
        var Par = 10.0;
        var slopy = Math.atan2((y1 - y2), (x1 - x2));
        var cosy = Math.cos(slopy);
        var siny = Math.sin(slopy);
        var path = "M" + x1 + "," + y1 + " L" + x2 + "," + y2;
        var x3 = (Number(x1) + Number(x2)) / 2;
        var y3 = (Number(y1) + Number(y2)) / 2;
        path += " M" + x3 + "," + y3;
        path += " L" + (Number(x3) + Number(Par * cosy - (Par / 1.5 * siny))) + "," + (Number(y3) + Number(Par * siny + (Par / 1.5 * cosy)));
        path += " M" + (Number(x3) + Number(Par * cosy + Par / 1.5 * siny) + "," + (Number(y3) - Number(Par / 1.5 * cosy - Par * siny)));
        path += " L" + x3 + "," + y3;
        return path;
    }

    // ========== 获取当前模块节点数据（兼容不同 Drawflow 导出结构） ==========
    function getDrawflowData(exportData){
        var source = exportData || editor.export();
        if(source.drawflow && source.drawflow.drawflow){
            return source.drawflow.drawflow[editor.module || 'Home'].data || {};
        }
        if(source.drawflow && source.drawflow.Home){
            return source.drawflow.Home.data || {};
        }
        return {};
    }

    // ========== 画布位置恢复（先重置 zoom 再设置 translate） ==========
    function translateTo(x, y){
        editor.canvas_x = x;
        editor.canvas_y = y;
        var storedZoom = editor.zoom;
        editor.zoom = 1;
        editor.precanvas.style.transform = "translate(" + editor.canvas_x + "px, " + editor.canvas_y + "px) scale(" + editor.zoom + ")";
        editor.zoom = storedZoom;
        editor.zoom_last_value = 1;
        editor.zoom_refresh();
    }

    // ========== 初始化 Drawflow ==========
    function initDrawflow(){
        editor = new Drawflow(document.getElementById('drawflow'));
        editor.reroute = true;
        editor.reroute_fix_curvature = true;
        editor.force_first_input = false;
        editor.start();

        // 重写连线渲染为带箭头的直线（旧版 DeFlow 兼容）
        editor.createCurvature = function(start_pos_x, start_pos_y, end_pos_x, end_pos_y, curvature_value, type){
            return drawLineArrow(start_pos_x, start_pos_y, end_pos_x, end_pos_y);
        };

        // 节点创建事件
        editor.on('nodeCreated', function(id){
            // 创建并插入节点名称到 drawflow_content_node 下方
            (function(){
                var nodeEl = document.getElementById('node-' + id);
                if(!nodeEl) return;
                var nodeData = editor.getNodeFromId(id);
                var alias = nodeData ? nodeData.class : '';
                var app = nodeAppsMap[alias] || { name: alias };
                // 优先使用自定义名称
                var displayName = (nodeData && nodeData.data && nodeData.data._node_name) || app.name;
                // 移除已有的 name 元素（导入重建时）
                var oldName = nodeEl.querySelector('.node-name-caption');
                if(oldName) oldName.remove();
                var nameEl = document.createElement('div');
                nameEl.className = 'node-name-caption';
                nameEl.textContent = displayName + '(' + id + ')';
                var outputs = nodeEl.querySelector('.outputs');
                if(outputs){
                    nodeEl.insertBefore(nameEl, outputs);
                }
            })();
            if(isImporting){ return; }
            setTimeout(function(){ selectNode(id); }, 50);
        });

        // 节点选中事件
        editor.on('nodeSelected', function(id){
            currentConnectionInfo = null;  // 清除连线选中
            selectNode(id);
        });

        // 自定义双击连线：双击节点后，按下鼠标拖拽到目标节点自动创建连线
        (function(){
            var lineFromId = null; // drawflow 节点 ID
            var tempLine = null; // 临时连线元素

            // 保存原始的 editor_mode 以便恢复

            $(document).on('dblclick', '.drawflow-node', function(e){
                var nodeId = $(this).attr('id').replace('node-', '');
                if(!nodeId) return;

                // 清除旧的连线模式
                $('.drawflow-node').removeClass('dblclick-line');
                $('.input').removeClass('dblclick-input-active');

                // 激活当前节点
                $(this).addClass('dblclick-line');
                $('.input').addClass('dblclick-input-active');
            });

            // 在 drawflow 元素上监听 mousedown（阻止 Drawflow 原生节点拖动）
            $('#drawflow').on('mousedown', '.drawflow-node.dblclick-line', function(e){
                e.stopPropagation();

                lineFromId = $(this).attr('id').replace('node-', '');

                // 创建临时连线
                var svg = document.querySelector('#drawflow svg');
                if(!svg) return;
                tempLine = document.createElementNS('http://www.w3.org/2000/svg', 'path');
                tempLine.setAttribute('stroke', '#a5a5a5');
                tempLine.setAttribute('stroke-width', '2');
                tempLine.setAttribute('fill', 'none');
                tempLine.setAttribute('stroke-dasharray', '5,5');
                tempLine.style.pointerEvents = 'none';
                svg.appendChild(tempLine);
            });

            $(document).on('mousemove', function(e){
                if(!lineFromId || !tempLine) return;
                var fromNode = document.getElementById('node-' + lineFromId);
                if(!fromNode) return;
                var fromRect = fromNode.getBoundingClientRect();
                var svg = document.querySelector('#drawflow svg');
                if(!svg) return;
                var svgRect = svg.getBoundingClientRect();
                var x1 = fromRect.left + fromRect.width/2 - svgRect.left;
                var y1 = fromRect.top + fromRect.height/2 - svgRect.top;
                var x2 = e.clientX - svgRect.left;
                var y2 = e.clientY - svgRect.top;
                tempLine.setAttribute('d', 'M' + x1 + ',' + y1 + ' L' + x2 + ',' + y2);
            });

            $(document).on('mouseup', function(e){
                if(!lineFromId) return;

                if(tempLine) { tempLine.remove(); tempLine = null; }

                var targetEl = document.elementFromPoint(e.clientX, e.clientY);
                var targetNode = $(targetEl).closest('.drawflow-node');
                if(!targetNode.length) {
                    targetNode = $(targetEl).parents('.drawflow-node');
                }

                if(targetNode.length) {
                    var toId = targetNode.attr('id').replace('node-', '');
                    if(toId && toId !== lineFromId) {
                        var exportData = editor.export();
                        var nodesData = getDrawflowData(exportData);
                        var fromData = nodesData[lineFromId];
                        var alreadyConnected = false;
                        if(fromData && fromData.outputs){
                            for(var ok in fromData.outputs){
                                var conns = fromData.outputs[ok].connections || [];
                                for(var ci = 0; ci < conns.length; ci++){
                                    if(String(conns[ci].node) === String(toId)){
                                        alreadyConnected = true;
                                        break;
                                    }
                                }
                                if(alreadyConnected) break;
                            }
                        }
                        if(!alreadyConnected) {
                            editor.addConnection(parseInt(lineFromId), parseInt(toId), 'output_1', 'input_1');
                        }
                    }
                }

                $('.drawflow-node').removeClass('dblclick-line');
                $('.input').removeClass('dblclick-input-active');
                lineFromId = null;
            });
        })();

        // 节点移动时更新连线标签位置（使用 requestAnimationFrame 实现实时跟随）
        (function(){
            var moveTimer = null;
            var labelsUpdating = false;

            function updateLabels() {
                labelsUpdating = false;
                // 只更新已有标签的位置，不重建
                var labelEls = document.querySelectorAll('text.connection-label');
                for(var li = 0; li < labelEls.length; li++){
                    var label = labelEls[li];
                    // 查找同 group 下的 main-path
                    var parent = label.parentNode;
                    if(!parent) continue;
                    var path = parent.querySelector('.main-path');
                    if(!path) continue;
                    var d = path.getAttribute('d') || '';
                    var coords = d.match(/M\s*([\d.]+)\s*,\s*([\d.]+).*L\s*([\d.]+)\s*,\s*([\d.]+)/);
                    if(coords && coords.length === 5){
                        var sx = parseFloat(coords[1]), sy = parseFloat(coords[2]);
                        var ex = parseFloat(coords[3]), ey = parseFloat(coords[4]);
                        var midX = (sx + ex) / 2, midY = (sy + ey) / 2;
                        // 向终点方向偏移
                        var dx = ex - sx, dy = ey - sy;
                        var len = Math.sqrt(dx*dx + dy*dy) || 1;
                        midX += (dx / len) * 12;
                        midY += (dy / len) * 12;
                        var hRatio = Math.abs(dx) / len;
                        if (hRatio > 0.7) { midY += 14; }
                        label.setAttribute('x', midX);
                        label.setAttribute('y', midY);
                    }
                }
            }

            function updateLabelPositions() {
                labelsUpdating = false;
                var labelEls = document.querySelectorAll('text.connection-label');
                for(var li = 0; li < labelEls.length; li++){
                    var label = labelEls[li];
                    var parent = label.parentNode;
                    if(!parent) continue;
                    var path = parent.querySelector('.main-path');
                    if(!path) continue;
                    var d = path.getAttribute('d') || '';
                    // 匹配 M sx sy C cx1 cy1 cx2 cy2 ex ey
                    var coords = d.match(/M\s*([-\d.]+)\s*[, ]\s*([-\d.]+).*?[LC]\s*([-\d.]+)\s*[, ]\s*([-\d.]+)/);
                    if(coords && coords.length === 5){
                        var sx = parseFloat(coords[1]), sy = parseFloat(coords[2]);
                        var ex = parseFloat(coords[3]), ey = parseFloat(coords[4]);
                        var midX = (sx + ex) / 2, midY = (sy + ey) / 2;
                        // 向终点方向偏移 12px，让文字在箭头前面
                        var dx = ex - sx, dy = ey - sy;
                        var len = Math.sqrt(dx*dx + dy*dy) || 1;
                        midX += (dx / len) * 12;
                        midY += (dy / len) * 12;
                        // 水平连线向下偏移 14px
                        var hRatio = Math.abs(dx) / len;
                        if (hRatio > 0.7) { midY += 14; }
                        label.setAttribute('x', midX);
                        label.setAttribute('y', midY);
                    }
                }
            }

            // 节点选中时开始跟踪移动（Drawflow 的 position 方法在 mousemove 中调用）
            editor.on('nodeSelected', function(id){
                // 在全局 mousemove 中实时更新标签位置
                $(document).off('.connLabelMove').on('mousemove.connLabelMove', function(){
                    if(!labelsUpdating){
                        labelsUpdating = true;
                        requestAnimationFrame(updateLabelPositions);
                    }
                });
            });

            editor.on('nodeUnselected', function(id){
                // 停止跟踪
                $(document).off('.connLabelMove');
                // 最后更新一次确保位置正确
                updateLabelPositions();
            });
        })();

        // 节点取消选中
        editor.on('nodeUnselected', function(id){
            // 无操作
        });

        // 节点移除事件
        editor.on('nodeRemoved', function(id){
            if(currentSelectedNode == id){
                currentSelectedNode = null;
                renderPropertyEmpty();
            }
            scheduleSave();
        });

        // 节点拖动事件：位置改动同样需要自动保存并标记未保存
        editor.on('nodeMoved', function(id){
            // 停止实时同步
            if (rafSyncId) { cancelAnimationFrame(rafSyncId); rafSyncId = null; }
            // 多选节点同步位移
            if (selectedNodes.length > 0 && selectedNodes.indexOf(String(id)) !== -1) {
                syncMultiSelectedPositions(String(id));
            }
            // 即时保存（300ms 防抖）
            isDirty = true;
            if(saveTimer){ clearTimeout(saveTimer); }
            saveTimer = setTimeout(function(){ autoSave(); }, 300);
        });

        // 连线创建事件
        editor.on('connectionCreated', function(info){
            // 恢复 I/O 点样式和双击连线模式
            $('.drawflow-node').removeClass('dblclick-line');
            $('.input').removeClass('dblclick-input-active');
            $('.drawflow .drawflow-node .output').css({left: '', top: '', width: '', height: '', opacity: '', zIndex: ''});
            // 显示标签（如果有名称）
            var key = String(info.output_id) + '-' + String(info.input_id);
            var data = connectionDataMap[key];
            if(data && data.name){
                updateConnectionLabel(key, data.name);
            }
            scheduleSave();
        });

        // 连线移除事件
        editor.on('connectionRemoved', function(info){
            scheduleSave();
        });

        // 点击画布空白取消连线模式
        editor.on('click', function(e){
            if(e.target && (e.target.id === 'drawflow' || e.target.classList.contains('drawflow'))){
                $('.drawflow-node').removeClass('dblclick-line');
                $('.input').removeClass('dblclick-input-active');
            }
        });

        // 连线选中
        editor.on('connectionSelected', function(info){
            currentSelectedNode = null;
            currentConnectionInfo = {
                input_id: String(info.output_id),
                output_id: String(info.input_id)
            };
            // 初始化连线数据
            var key = currentConnectionInfo.input_id + '-' + currentConnectionInfo.output_id;
            if(!connectionDataMap[key]){
                connectionDataMap[key] = { name: '' };
            }
            renderConnectionPanel(currentConnectionInfo);
        });

        // 拖拽连线开始
        editor.on('connectionStart', function(output_id, output_class){
            var inputStyle = 'left: 0px; top: 0px; width: 50px; height: 50px; opacity: 0; z-index: 999;';
            $(".input").attr("style", inputStyle);
        });

        // 拖拽连线取消
        editor.on('connectionCancel', function(){
            $(".input, .output").attr("style", "");
        });
    }

    // ========== 锁定/解锁节点 ==========
    function lockNodes(locked){
        if(locked){
            editor.editor_mode = 'fixed';
            $('#btnLockNode').hide();
            $('#btnUnlockNode').show();
        } else {
            editor.editor_mode = 'edit';
            $('#btnLockNode').show();
            $('#btnUnlockNode').hide();
        }
    }

    // ========== 锁定/解锁画布拖拽 ==========
    var dragCanvasEnabled = true;
    function lockCanvas(locked){
        dragCanvasEnabled = !locked;
        if(locked){
            $('#btnLockCanvas').hide();
            $('#btnUnlockCanvas').show();
        } else {
            $('#btnLockCanvas').show();
            $('#btnUnlockCanvas').hide();
        }
    }

    // ========== 加载节点应用库 ==========
    // 传入 flow_id，后端按流程运行模式(run_mode)筛选节点应用的处理器支持
    // 文件夹树形显示：默认收起，点击标题展开/收起
    function loadNodeApps(){
        $.get('/user/api/cmspro/flow/designer/node-apps', { flow_id: flowId }, function(res){
            if(res.code !== 0){ return; }
            var list = res.data || [];
            // 构建树：parent_id=0 为顶级，其余按 parent_id 归组
            var childrenMap = {};
            var roots = [];
            $.each(list, function(i, cls){
                if(cls.parent_id > 0){
                    if(!childrenMap[cls.parent_id]){ childrenMap[cls.parent_id] = []; }
                    childrenMap[cls.parent_id].push(cls);
                } else {
                    roots.push(cls);
                }
            });

            // 递归渲染分类（支持任意层级嵌套）
            function renderClass(cls, level){
                var apps = cls.apps || [];
                var children = childrenMap[cls.id] || [];
                // 判断是否有可显示内容
                var hasContent = apps.length > 0;
                if(!hasContent){
                    $.each(children, function(j, c){
                        if(c.apps && c.apps.length > 0){ hasContent = true; return false; }
                    });
                }
                if(!hasContent){ return ''; }

                var pad = 12 + level * 10;
                var folderIcon = level > 0 ? 'fa fa-folder-open-o' : 'fa fa-folder-o';
                var html = '<div class="node-class">';
                html += '<div class="class-name tree-toggle" style="padding-left:'+pad+'px;">';
                html += '<i class="fa fa-plus-square-o tree-icon"></i> ';
                html += '<i class="'+folderIcon+'"></i> '+cls.name;
                html += '</div>';
                html += '<div class="class-children" style="display:none;">';
                // 先渲染子分类（递归）
                $.each(children, function(j, child){
                    html += renderClass(child, level + 1);
                });
                // 再渲染自身节点应用
                $.each(apps, function(j, app){
                    nodeAppsMap[app.alias] = app;
                    var icon = getAppIcon(app);
                    html += '<div class="node-item" draggable="true" data-alias="'+app.alias+'" style="padding-left:'+(pad+10)+'px;">';
                    html += '<i class="'+icon+'"></i> '+app.name;
                    html += '</div>';
                });
                html += '</div>';
                html += '</div>';
                return html;
            }

            var html = '';
            $.each(roots, function(i, root){
                html += renderClass(root, 0);
            });
            $('#nodeList').html(html);
        });
    }

    // ========== 节点应用库树形折叠/展开 + 拖拽（事件委托，仅绑定一次） ==========
    $('#nodeList').on('click', '.tree-toggle', function(e){
        e.stopPropagation();
        var $this = $(this);
        var $children = $this.next('.class-children');
        var $icon = $this.find('.tree-icon');
        if($children.is(':visible')){
            $children.hide();
            $icon.removeClass('fa-minus-square-o').addClass('fa-plus-square-o');
        } else {
            $children.show();
            $icon.removeClass('fa-plus-square-o').addClass('fa-minus-square-o');
        }
    });
    $('#nodeList').on('dragstart', '.node-item', function(e){
        var alias = $(this).data('alias');
        e.originalEvent.dataTransfer.setData('alias', alias);
    });

    // ========== 节点图标映射 ==========
    // 优先使用后台配置的图标（完整 class，如 "fa fa-play" 或 "layui-icon layui-icon-export"）；
    // 无配置时按 alias 回退到内置映射，保证旧数据/缺省场景仍有图标。
    function getAppIcon(app){
        if(app && typeof app === 'object' && app.icon){
            return app.icon;
        }
        var alias = (app && typeof app === 'object') ? app.alias : app;
        var map = {
            'flow_start': 'fa fa-play',
            'flow_end': 'fa fa-stop',
            'flow_relay': 'fa fa-exchange',
            'http': 'fa fa-globe',
            'database': 'fa fa-database',
            'api_interface': 'fa fa-plug',
            'app_call': 'fa fa-cubes',
            'code': 'fa fa-code',
            'timer': 'fa fa-clock-o',
            'file': 'fa fa-file',
            'variable': 'fa fa-superscript'
        };
        return map[alias] || 'fa fa-cube';
    }

    // ========== 画布接收拖拽 ==========
    $('#drawflow').on('drop', function(e){
        e.preventDefault();
        var alias = e.originalEvent.dataTransfer.getData('alias');
        if(!alias || !nodeAppsMap[alias]){ return; }

        var app = nodeAppsMap[alias];
        var config = app.config || {};
        var inputs = config.inputs || 1;
        var outputs = config.outputs || 1;

        // 计算落点坐标：需考虑画布平移(pan)与缩放(zoom)，以 precanvas 实际位置换算，
        // 保证节点落在鼠标停留处，而非画布初始可视区域
        var zoom = editor.zoom || 1;
        var precanvasRect = editor.precanvas.getBoundingClientRect();
        var x = (e.originalEvent.clientX - precanvasRect.left) / zoom - 60;
        var y = (e.originalEvent.clientY - precanvasRect.top) / zoom - 30;

        var nodeId = editor.addNode(alias, inputs, outputs, x, y, alias, {}, buildNodeHtml(app));
        updateNodeStyle(nodeId, app);
        scheduleSave();  // 拖入新节点后自动保存并标记未保存
    }).on('dragover', function(e){
        e.preventDefault();
    });

    // ========== 构建节点内容 HTML ==========
    function buildNodeHtml(app){
        // 只返回图标 HTML，名称由 nodeCreated 事件插入到 drawflow_content_node 下方
        return '<div class="node-icon"><i class="' + getAppIcon(app) + '"></i></div>';
    }

    // ========== 应用节点样式（边框颜色，旧版 DeFlow 兼容） ==========
    function updateNodeStyle(nodeId, app){
        var nodeEl = editor.precanvas.querySelector('#node-'+nodeId);
        if(nodeEl && app.config && app.config.node_type){
            var typeColor = { 'In': '#1e9fff', 'Out': '#009688' };
            var color = typeColor[app.config.node_type] || '';
            if(color){ nodeEl.style.border = '2px solid ' + color; }
        }
    }

    // ========== 加载流程数据 ==========
    function loadFlow(){
        $.get('/user/api/cmspro/flow/designer/flow/'+flowId, function(res){
            if(res.code !== 0){ return; }
            cachedFlowData = res.data;
            importFlowData(res.data);
        });
    }

    // ========== 导入流程数据到 Drawflow ==========
    function importFlowData(data){
        if(!data.nodes || data.nodes.length === 0){ return; }
        isImporting = true;

        var nodeMap = {};
        $.each(data.nodes, function(i, n){
            nodeMap[n.node_no] = n;
        });

        $.each(data.nodes, function(i, n){
            var app = nodeAppsMap[n.app_alias] || { config: { inputs: 1, outputs: 1 } };
            var config = app.config || {};
            var inputs = config.inputs || 1;
            var outputs = config.outputs || 1;

            var nodeId = editor.addNode(
                n.app_alias,
                inputs, outputs,
                n.position_x, n.position_y,
                n.app_alias,
                n.form_data || {},
                buildNodeHtml(app)
            );

            var nodeEl = editor.precanvas.querySelector('#node-'+nodeId);
            if(nodeEl){
                nodeEl.setAttribute('data-node-no', n.node_no);
                if(n.is_code === 1){ nodeEl.classList.add('has-code'); }
                updateNodeStyle(nodeId, app);
                // 恢复自定义节点名称（不依赖 nodeCreated 的执行时序）
                var savedName = (n.form_data && n.form_data._node_name) || app.name;
                updateNodeCaption(nodeId, savedName);
            }
        });

        var nodeNoToDrawflowId = {};
        var nodes = getDrawflowData();
        for(var id in nodes){
            var nodeEl = editor.precanvas.querySelector('#node-'+id);
            if(nodeEl){
                var nodeNo = nodeEl.getAttribute('data-node-no');
                if(nodeNo){ nodeNoToDrawflowId[nodeNo] = parseInt(id); }
            }
        }

        $.each(data.lines, function(i, line){
            var fromId = nodeNoToDrawflowId[line.input_id];
            var toId = nodeNoToDrawflowId[line.output_id];
            if(fromId && toId){
                editor.addConnection(fromId, toId, 'output_1', 'input_1');
                // 恢复连线名称（用 Drawflow 节点 ID 作为 key）
                var lineKey = fromId + '-' + toId;
                var lineFormData = line.form_data || {};
                connectionDataMap[lineKey] = { name: lineFormData.name || '' };
                // 如果名称不为空，显示标签
                if(lineFormData.name){
                    setTimeout(function(){
                        updateConnectionLabel(lineKey, lineFormData.name);
                    }, 100);
                }
            }
        });

        if(data.codes){
            $.each(data.codes, function(i, code){
                if(code.type === 'node'){
                    var nodeNo = null;
                    $.each(data.nodes, function(j, n){
                        // code.node_id 存的是 Drawflow 节点 ID（即 node_no），用 node_no 匹配
                        if(String(n.node_no) === String(code.node_id)){ nodeNo = n.node_no; return false; }
                    });
                    if(nodeNo && nodeNoToDrawflowId[nodeNo]){
                        var nodeEl = editor.precanvas.querySelector('#node-'+nodeNoToDrawflowId[nodeNo]);
                        if(nodeEl){ nodeEl.classList.add('has-code'); }
                    }
                } else if(code.type === 'line'){
                    // 标记连线有代码
                    var fromId = nodeNoToDrawflowId[code.input_id];
                    var toId = nodeNoToDrawflowId[code.output_id];
                    if(fromId && toId){
                        var lineKey = fromId + '-' + toId;
                        if(!connectionDataMap[lineKey]){ connectionDataMap[lineKey] = {}; }
                        connectionDataMap[lineKey].hasCode = true;
                    }
                }
            });
        }

        isImporting = false;

        // 刷新连线标签和颜色
        setTimeout(function(){ refreshAllConnectionLabels(); }, 300);

        // 兜底：延时后用保存的自定义名称强制刷新节点标题，
        // 避免异步触发的 nodeCreated 用应用默认名覆盖了自定义名称
        setTimeout(function(){
            $.each(data.nodes, function(i, n){
                var app = nodeAppsMap[n.app_alias] || { name: n.app_alias };
                var nodeId = nodeNoToDrawflowId[n.node_no];
                if(!nodeId){ return; }
                var savedName = (n.form_data && n.form_data._node_name) ? n.form_data._node_name : app.name;
                updateNodeCaption(nodeId, savedName);
            });
        }, 350);
    }

    // ========== 选中节点 ==========
    function selectNode(id){
        currentSelectedNode = id;
        var nodeEl = editor.precanvas.querySelector('#node-'+id);
        if(!nodeEl){ return; }

        var classes = nodeEl.getAttribute('class') || '';
        var alias = '';
        $.each(classes.split(' '), function(i, c){
            if(c.indexOf('node-') === 0 && c !== 'selected' && !c.match(/^(drawflow-node|parent-node|has-code)$/)){
                alias = c.replace('node-', '');
                return false;
            }
        });
        if(!alias){ alias = classes.split(' ').pop() || ''; }
        var app = nodeAppsMap[alias];

        var exportData = editor.export();
        var nodeData = getDrawflowData(exportData)[id];
        if(!nodeData){
            renderPropertyEmpty();
            return;
        }
        var formData = nodeData.data || {};

        renderPropertyPanel(app, formData, id, nodeEl);
    }

    // ========== 渲染属性面板 ==========
    function renderPropertyPanel(app, formData, nodeId, nodeEl){
        if(!app){
            renderPropertyEmpty();
            return;
        }

        // 节点显示名称：优先使用自定义名称，其次取应用默认名称
        var nodeDisplayName = formData._node_name || app.name;

        var nodeNo = nodeEl.getAttribute('data-node-no') || '';
        var html = '<div class="layui-form" lay-filter="propertyForm">';
        html += '<div style="margin-bottom:10px;padding:8px;background:#f0f7ff;border-radius:3px;display:flex;align-items:center;justify-content:space-between;">';
        html += '<div><b>'+app.name+'</b><br><span style="font-size:11px;color:#999;">'+app.alias+' (节点ID: '+nodeId+')</span></div>';
        html += '<button type="button" class="layui-btn layui-btn-sm layui-btn-danger" id="btnDeleteNode" style="flex-shrink:0;margin-left:8px;"><i class="fa fa-trash"></i> 删除节点</button>';
        html += '</div>';

        // 节点名称编辑
        html += '<div class="layui-form-item">';
        html += '<label class="layui-form-label">节点名称</label>';
        html += '<div class="layui-input-block">';
        html += '<input type="text" name="_node_name" value="'+escapeHtml(nodeDisplayName)+'" placeholder="自定义节点名称" class="layui-input">';
        html += '</div></div>';

        var config = app.config || {};
        var fields = config.fields || [];

        if(fields.length === 0){
            html += '<div class="property-empty">该节点无可配置项</div>';
        } else {
            $.each(fields, function(i, field){
                // 字段标题：优先 field.title，兼容 field.label
                var fieldTitle = field.title || field.label || field.name;
                var val = formData[field.name] || field.default || '';

                html += '<div class="layui-form-item">';
                html += '<label class="layui-form-label">'+fieldTitle+'</label>';
                html += '<div class="layui-input-block">';

                if(field.type === 'select'){
                    html += '<select name="'+field.name+'">';
                    $.each(field.options || [], function(j, opt){
                        var ov = typeof opt === 'object' ? opt.value : opt;
                        var ol = typeof opt === 'object' ? opt.label : opt;
                        html += '<option value="'+ov+'"'+(String(val)===String(ov)?' selected':'')+'>'+ol+'</option>';
                    });
                    html += '</select>';

                } else if(field.type === 'textarea'){
                    html += '<textarea name="'+field.name+'" class="layui-textarea" placeholder="'+(field.placeholder||'')+'" style="height:80px;">'+escapeHtml(val)+'</textarea>';

                } else if(field.type === 'code'){
                    // 代码编辑字段：预览与编辑按钮同行，编辑按钮置于最右（代码存在 code 表中，异步加载预览）
                    html += '<div class="code-field-wrap" style="display:flex;align-items:center;">';
                    html += '<div class="code-field-preview" style="flex:1;padding:6px 10px;background:#f5f5f5;border:1px solid #e6e6e6;border-radius:3px;font-size:12px;color:#666;cursor:pointer;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" data-field="'+field.name+'" onclick="openCodeFieldEditor(\''+field.name+'\')">(加载中...)</div>';
                    html += '<button type="button" class="layui-btn layui-btn-xs layui-btn-primary" style="margin-left:6px;flex-shrink:0;" onclick="openCodeFieldEditor(\''+field.name+'\')"><i class="fa fa-code"></i> 编辑代码</button>';
                    html += '</div>';

                } else if(field.type === 'app_select'){
                    // 应用选择字段：异步加载应用列表
                    var currentVal = val;
                    html += '<select name="'+field.name+'" class="app-select-field" data-selected="'+escapeHtml(currentVal)+'">';
                    html += '<option value="">请选择应用</option>';
                    html += '</select>';

                } else if(field.type === 'api_select'){
                    // API 端点选择字段：依赖上级 app_select 的选择值
                    var currentVal = val;
                    html += '<select name="'+field.name+'" class="api-select-field" data-selected="'+escapeHtml(currentVal)+'">';
                    html += '<option value="">请先选择应用</option>';
                    html += '</select>';

                } else if(field.type === 'number'){
                    html += '<input type="number" name="'+field.name+'" value="'+escapeHtml(val)+'" placeholder="'+(field.placeholder||'')+'" class="layui-input" step="any">';

                } else if(field.type === 'switch'){
                    var swVal = val === true || val === 'true' || val === 1 || val === '1';
                    html += '<input type="checkbox" name="'+field.name+'" lay-skin="switch" lay-text="开|关"'+(swVal?' checked':'')+'>';

                } else {
                    // 默认 text 类型
                    html += '<input type="text" name="'+field.name+'" value="'+escapeHtml(val)+'" placeholder="'+(field.placeholder||'')+'" class="layui-input">';
                }

                html += '</div></div>';
            });
        }

        // AI 节点（ai_model）额外的工具调用配置区（Agent Runtime · 工具调用）
        var isAiNode = (app.alias === 'ai_model');
        if(isAiNode){
            var toolsEnabled = formData.enable_tools === true || formData.enable_tools === 'true' || formData.enable_tools === 1 || formData.enable_tools === '1';
            html += '<div class="layui-form-item" style="margin-top:10px;border-top:1px dashed #e6e6e6;padding-top:10px;">';
            html += '<label class="layui-form-label">启用工具</label>';
            html += '<div class="layui-input-block">';
            html += '<input type="checkbox" name="enable_tools" lay-skin="switch" lay-text="开|关" lay-filter="aiEnableTools"'+(toolsEnabled?' checked':'')+'>';
            html += '</div></div>';
            html += '<div class="layui-form-item ai-tools-wrap" style="'+(toolsEnabled?'':'display:none;')+'">';
            html += '<label class="layui-form-label">可用工具</label>';
            html += '<div class="layui-input-block" id="aiToolsBox"><span style="font-size:12px;color:#999;">加载中...</span></div>';
            html += '</div>';
        }

        html += '<div class="layui-form-item" style="margin-top:15px;display:flex;justify-content:flex-end;">';
        html += '<button type="button" class="layui-btn layui-btn-sm layui-btn-normal" id="btnSaveNodeForm"><i class="fa fa-save"></i> 保存</button>';
        html += '</div>';
        html += '</div>';

        $('#propertyContent').html(html);
        form.render(null, 'propertyForm');

        // AI 节点：加载工具列表并绑定工具配置交互
        if(isAiNode){
            renderAiToolsConfig(formData);
        }

        // code 字段：异步加载节点代码预览
        if(html.indexOf('code-field-preview') > -1){
            $.get('/user/api/cmspro/flow/designer/get-code', {
                flow_id: flowId,
                node_id: parseInt(nodeId),
                type: 'node'
            }, function(res){
                if(res.code === 0 && res.data){
                    var content = res.data.content || '';
                } else {
                    var content = '';
                }
                var preview = content ? (String(content).substring(0, 40).replace(/\n/g, ' ') + (String(content).length > 40 ? '...' : '')) : '(未设置)';
                $('.code-field-preview').text(preview);
            });
        }

        // 字段变更事件绑定（委托）
        $('#propertyContent').off('change input', 'input,select,textarea').on('change input', 'input,select,textarea', function(){
            var field = $(this);
            var name = field.attr('name');
            // AI 工具控件（enable_tools / tools）由 renderAiToolsConfig 单独处理，跳过通用逻辑
            if(name === 'enable_tools' || name === 'tools'){
                return;
            }
            // checkbox（switch）类型取 checked 属性
            if(field.attr('type') === 'checkbox'){
                updateNodeData(currentSelectedNode, name, field.prop('checked'));
                scheduleSave();
                return;
            }
            var val = field.val();
            updateNodeData(currentSelectedNode, name, val);
            // 节点名称变更时同步更新画布中的名称显示
            if(name === '_node_name'){
                updateNodeCaption(currentSelectedNode, val || app.name);
            }
            scheduleSave();
        });

        // 异步加载 app_select 字段
        $('#propertyContent .app-select-field').each(function(){
            var sel = $(this);
            var selected = sel.data('selected') || '';
            $.get('/user/api/cmspro/flow/app-call/apps', function(res){
                if(res.code !== 0){ return; }
                var opts = '<option value="">请选择应用</option>';
                $.each(res.data, function(i, a){
                    var aid = a.app_id || a.id || '';
                    var aname = a.name || a.app_id || '';
                    opts += '<option value="'+aid+'"'+(selected===String(aid)?' selected':'')+'>'+aname+'</option>';
                });
                sel.html(opts);
                form.render('select');
                // 如果有关联的 api_select，加载端点
                if(selected){
                    loadApiEndpoints(sel, selected);
                }
            });
        });

        // app_select 改变时联动加载 api_select
        form.on('select', function(data){
            var el = $(data.elem);
            if(el.hasClass('app-select-field')){
                var appId = data.value;
                updateNodeData(currentSelectedNode, el.attr('name'), appId);
                loadApiEndpoints(el, appId);
                scheduleSave();
            } else if(el.hasClass('api-select-field')){
                updateNodeData(currentSelectedNode, el.attr('name'), data.value);
                scheduleSave();
            }
        });

        // 辅助：加载 api_select 端点
        function loadApiEndpoints(appSelectEl, appId){
            var formWrap = appSelectEl.closest('.layui-form');
            var apiSelect = formWrap.find('.api-select-field');
            if(!apiSelect.length) return;
            if(!appId){
                apiSelect.html('<option value="">请先选择应用</option>');
                form.render('select');
                return;
            }
            var selected = apiSelect.data('selected') || '';
            $.get('/user/api/cmspro/flow/app-call/apis', {app_id: appId}, function(res){
                if(res.code !== 0){ return; }
                var opts = '<option value="">请选择 API 端点</option>';
                $.each(res.data, function(i, api){
                    var uri = api.uri || '';
                    var desc = api.description || (api.method + ' ' + uri);
                    opts += '<option value="'+uri+'"'+(selected===String(uri)?' selected':'')+'>'+desc+'</option>';
                });
                apiSelect.html(opts);
                form.render('select');
            });
        }

        form.on('submit()', function(){ return false; });

        $('#btnDeleteNode').click(function(){
            layer.confirm('确认删除该节点？', function(idx){
                layer.close(idx);
                editor.removeNodeId('node-'+currentSelectedNode);
            });
        });

        // 仅保存当前选中节点的表单
        $('#btnSaveNodeForm').click(function(){
            if(!currentSelectedNode){ return; }
            // 收集当前面板字段并同步到 Drawflow 内部 data，直接拿到 form_data
            var formData = syncPropertyFormToNode();

            var nodeId = currentSelectedNode;
            var nodeEl = editor.precanvas.querySelector('#node-'+nodeId);
            var nodeNo = nodeEl ? (nodeEl.getAttribute('data-node-no') || String(nodeId)) : String(nodeId);
            var isCode = (nodeEl && nodeEl.classList.contains('has-code')) ? 1 : 0;

            var payload = {
                flow_id: flowId,
                node_no: nodeNo,
                // form_data 以 JSON 字符串发送，避免 jQuery 对空对象/嵌套对象序列化丢失
                form_data: JSON.stringify(formData || {}),
                is_code: isCode
            };

            var btn = $(this);
            btn.attr('disabled', true);
            // 仅保存当前节点表单
            $.post('/user/api/cmspro/flow/designer/save-node', payload, function(res){
                btn.attr('disabled', false);
                layer.msg(res.code === 0 ? '保存成功' : '保存失败：'+res.message, {icon: res.code===0?1:2, time:1000});
            }).fail(function(){
                btn.attr('disabled', false);
                layer.msg('保存失败，请检查网络', {icon:2});
            });
        });
    }

    // ========== 打开代码字段编辑器（code 类型字段） ==========
    window.openCodeFieldEditor = function(fieldName){
        if(!currentSelectedNode){ return; }
        currentCodeContext = { type: 'node', node_id: parseInt(currentSelectedNode) };
        showCodeEditor('编辑代码 - '+fieldName);
        loadCodeContent();
    };

    // ========== 渲染连线配置面板 ==========
    function renderConnectionPanel(connInfo){
        if(!connInfo){ renderPropertyEmpty(); return; }
        var key = connInfo.input_id + '-' + connInfo.output_id;
        var data = connectionDataMap[key] || { name: '' };

        var html = '<div class="layui-form" lay-filter="propertyForm">';
        html += '<div style="margin-bottom:10px;padding:8px;background:#fff7e6;border-radius:3px;">';
        html += '<b><i class="fa fa-exchange"></i> 连线配置</b><br>';
        html += '<span style="font-size:11px;color:#999;">节点 '+connInfo.input_id+' → 节点 '+connInfo.output_id+'</span>';
        html += '</div>';

        html += '<div class="layui-form-item">';
        html += '<label class="layui-form-label">连线名称</label>';
        html += '<div class="layui-input-block">';
        html += '<input type="text" name="conn_name" value="'+escapeHtml(data.name)+'" placeholder="可为连线设置一个名称" class="layui-input">';
        html += '</div></div>';

        html += '<div class="layui-form-item" style="margin-top:10px;">';
        html += '<button type="button" class="layui-btn layui-btn-xs layui-btn-primary" id="btnEditLineCode"><i class="fa fa-code"></i> 编辑连线代码</button>';
        html += '</div>';

        html += '</div>';

        $('#propertyContent').html(html);
        form.render(null, 'propertyForm');

        // 直接绑定到具体元素，避免事件委托残留导致多连线名称串改
        $('#propertyContent input[name="conn_name"]').on('change input', function(){
            connectionDataMap[key] = connectionDataMap[key] || {};
            connectionDataMap[key].name = $(this).val();
            // 更新连线标签
            updateConnectionLabel(key, $(this).val());
            scheduleSave();
        });

        $('#btnEditLineCode').click(function(){
            currentCodeContext = {
                type: 'line',
                node_id: 0,
                input_id: connInfo.input_id,
                output_id: connInfo.output_id
            };
            showCodeEditor('连线代码（'+connInfo.input_id+' → '+connInfo.output_id+'）');
            loadCodeContent();
        });
    }

    // ========== HTML 转义 ==========
    function escapeHtml(str){
        if(!str) return '';
        return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    // ========== 更新连线标签（在连线中间显示名称） ==========
    function updateConnectionLabel(key, name){
        var parts = key.split('-');
        var fromId = parts[0], toId = parts[1];
        if(!editor || !editor.precanvas) return;
        var labelId = 'conn-label-' + key.replace('-', '_');
        var oldLabel = document.getElementById(labelId);
        if(oldLabel) oldLabel.remove();

        if(!name || !name.trim()) return;

        // 根据 Drawflow 生成的 class 定位连线：node_out_node-{fromId} node_in_node-{toId}
        var connClass = 'node_out_node-' + fromId;
        var connClass2 = 'node_in_node-' + toId;
        var connections = editor.precanvas.querySelectorAll('svg.connection');
        for(var ci = 0; ci < connections.length; ci++){
            var g = connections[ci];
            if(g.classList.contains(connClass) && g.classList.contains(connClass2)){
                var path = g.querySelector('.main-path');
                if(!path) continue;
                var d = path.getAttribute('d') || '';
                // 贝塞尔曲线：M sx sy C cx1 cy1 cx2 cy2 ex ey
                var coords = d.match(/M\s*([-\d.]+)\s*[, ]\s*([-\d.]+).*?[LC]\s*([-\d.]+)\s*[, ]\s*([-\d.]+)/);
                if(coords && coords.length === 5){
                    var sx = parseFloat(coords[1]), sy = parseFloat(coords[2]);
                    var ex = parseFloat(coords[3]), ey = parseFloat(coords[4]);
                    var midX = (sx + ex) / 2;
                    var midY = (sy + ey) / 2;
                    // 向终点方向偏移 12px，让文字在箭头前面
                    var dx = ex - sx, dy = ey - sy;
                    var len = Math.sqrt(dx*dx + dy*dy) || 1;
                    midX += (dx / len) * 12;
                    midY += (dy / len) * 12;
                    // 水平连线（|dx|/len > 0.7）向下偏移 14px，避免文字盖住箭头
                    var hRatio = Math.abs(dx) / len;
                    if (hRatio > 0.7) { midY += 14; }
                    var text = document.createElementNS('http://www.w3.org/2000/svg', 'text');
                    text.setAttribute('id', labelId);
                    text.setAttribute('class', 'connection-label');
                    text.setAttribute('x', midX);
                    text.setAttribute('y', midY);
                    text.textContent = name.trim();
                    g.appendChild(text);
                }
                break;
            }
        }
    }

    // ========== 刷新所有连线标签和颜色（导入后调用） ==========
    function refreshAllConnectionLabels(){
        for(var key in connectionDataMap){
            var data = connectionDataMap[key];
            if(data && data.name){
                updateConnectionLabel(key, data.name);
            }
            // 更新连线颜色：有代码的橙色，无代码的灰色
            var parts = key.split('-');
            if(parts.length === 2){
                if(data && data.hasCode){
                    markConnectionHasCode(parts[0], parts[1]);
                } else {
                    unmarkConnectionHasCode(parts[0], parts[1]);
                }
            }
        }
    }

    // 标记连线有代码（变色）
    function markConnectionHasCode(fromId, toId){
        var connClass = 'node_out_node-' + fromId;
        var connClass2 = 'node_in_node-' + toId;
        var connections = editor.precanvas.querySelectorAll('svg.connection');
        for(var ci = 0; ci < connections.length; ci++){
            var g = connections[ci];
            if(g.classList.contains(connClass) && g.classList.contains(connClass2)){
                g.classList.add('has-code');
                break;
            }
        }
    }

    // 取消连线代码标记（恢复灰色）
    function unmarkConnectionHasCode(fromId, toId){
        var connClass = 'node_out_node-' + fromId;
        var connClass2 = 'node_in_node-' + toId;
        var connections = editor.precanvas.querySelectorAll('svg.connection');
        for(var ci = 0; ci < connections.length; ci++){
            var g = connections[ci];
            if(g.classList.contains(connClass) && g.classList.contains(connClass2)){
                g.classList.remove('has-code');
                break;
            }
        }
    }

    // 通过 node_no 查找 drawflow 节点 ID
    function findDrawflowIdByNodeNo(nodeNo){
        var el = editor.precanvas.querySelector('[data-node-no="' + nodeNo + '"]');
        if(el && el.id){
            return parseInt(el.id.replace('node-', ''));
        }
        return null;
    }

    // ========== 按节点ID定位并选中节点（等效于点击该节点） ==========
    function locateNodeById(rawId){
        var nodeId = String(rawId).trim();
        if(!nodeId){ return; }

        var nodeEl = editor.precanvas.querySelector('#node-' + nodeId);
        // 兼容：输入的是业务 node_no 时按 data-node-no 反查
        if(!nodeEl){
            var byNo = findDrawflowIdByNodeNo(nodeId);
            if(byNo){ nodeId = String(byNo); nodeEl = editor.precanvas.querySelector('#node-' + nodeId); }
        }
        if(!nodeEl){
            layer.msg('未找到节点 ' + rawId, {icon: 2, time: 1500});
            return;
        }

        // 将节点滚动到画布可视区域中央
        centerNodeInCanvas(nodeEl);

        // 定位后模拟真实点击：派发鼠标事件交由 Drawflow 原生逻辑选中，
        // 从而正常触发 nodeSelected 事件并渲染属性面板（与手动点击一致）
        setTimeout(function(){
            var box = nodeEl.getBoundingClientRect();
            var cx = box.left + box.width / 2;
            var cy = box.top + box.height / 2;
            var opts = { bubbles: true, cancelable: true, view: window, clientX: cx, clientY: cy, button: 0 };
            nodeEl.dispatchEvent(new MouseEvent('mousedown', opts));
            nodeEl.dispatchEvent(new MouseEvent('mouseup', opts));
            nodeEl.dispatchEvent(new MouseEvent('click', opts));
        }, 60);
    }

    // 平移画布使指定节点居中显示
    function centerNodeInCanvas(nodeEl){
        var canvas = document.getElementById('drawflow');
        var rect = canvas.getBoundingClientRect();
        var zoom = editor.zoom || 1;
        // 节点在画布坐标系中的位置（未缩放）
        var nodeX = parseFloat(nodeEl.style.left) || 0;
        var nodeY = parseFloat(nodeEl.style.top) || 0;
        var nodeW = nodeEl.offsetWidth || 50;
        var nodeH = nodeEl.offsetHeight || 50;
        // 目标：节点中心对齐画布中心
        var targetX = rect.width / 2 - (nodeX + nodeW / 2) * zoom;
        var targetY = rect.height / 2 - (nodeY + nodeH / 2) * zoom;
        editor.canvas_x = targetX;
        editor.canvas_y = targetY;
        editor.precanvas.style.transform = "translate(" + targetX + "px, " + targetY + "px) scale(" + zoom + ")";
        editor.zoom_last_value = zoom;
    }

    // 搜索框事件：点击图标或回车定位
    $('#nodeSearchBtn').on('click', function(){
        locateNodeById($('#nodeSearchInput').val());
    });
    $('#nodeSearchInput').on('keydown', function(e){
        if(e.keyCode === 13){
            e.preventDefault();
            locateNodeById($(this).val());
        }
    });
    function updateNodeCaption(nodeId, name){
        var nodeEl = editor.precanvas.querySelector('#node-'+nodeId);
        if(!nodeEl) return;
        var caption = nodeEl.querySelector('.node-name-caption');
        // caption 可能尚未被 nodeCreated 插入（时序竞争），不存在则主动创建
        if(!caption){
            caption = document.createElement('div');
            caption.className = 'node-name-caption';
            var outputs = nodeEl.querySelector('.outputs');
            var contentEl = nodeEl.querySelector('.drawflow_content_node') || nodeEl;
            if(outputs){
                contentEl.insertBefore(caption, outputs);
            } else {
                contentEl.appendChild(caption);
            }
        }
        caption.textContent = name + '(' + nodeId + ')';
    }

    // ========== 更新节点数据（写入 Drawflow 内部 data） ==========
    function updateNodeData(nodeId, key, value){
        var exportData = editor.export();
        var nodeData = getDrawflowData(exportData)[nodeId];
        if(!nodeData) return;
        nodeData.data = nodeData.data || {};
        nodeData.data[key] = value;
        // 通过 Drawflow API 写回内部数据（export 是深拷贝，不能直接修改）
        editor.updateNodeDataFromId(parseInt(nodeId), nodeData.data);
    }

    // ========== 将当前属性面板中的字段值强制同步回当前选中节点的 Drawflow 内部 data ==========
    // 兜底机制：防止改动后未触发 change/input 事件（如直接点击保存）导致数据未写入
    // 返回：合并后的当前节点 form_data 对象（供保存时直接使用）
    function syncPropertyFormToNode(){
        if(!currentSelectedNode){ return {}; }
        // 以 Drawflow 内部现有 data 为基础（保留 AI 工具等非面板直接维护的字段）
        var existing = (getDrawflowData()[currentSelectedNode] || {}).data || {};
        var formData = $.extend({}, existing);

        var $form = $('#propertyContent');
        if(!$form.length){ return formData; }
        $form.find('input,select,textarea').each(function(){
            var field = $(this);
            var name = field.attr('name');
            if(!name){ return; }
            // AI 工具控件由 renderAiToolsConfig 单独维护，跳过
            if(name === 'enable_tools' || name === 'tools'){ return; }
            var value = (field.attr('type') === 'checkbox') ? field.prop('checked') : field.val();
            formData[name] = value;
            updateNodeData(currentSelectedNode, name, value);
        });
        return formData;
    }

    function renderPropertyEmpty(){
        $('#propertyContent').html('<div class="property-empty">请选择一个节点查看配置</div>');
        currentSelectedNode = null;
    }

    // ========== AI 节点工具调用配置（Agent Runtime · 工具调用） ==========
    var aiToolsCache = null; // 工具列表缓存，避免重复请求

    function renderAiToolsConfig(formData){
        var nodeId = currentSelectedNode;
        // 当前节点已选工具（数组）
        var selected = formData.tools;
        if(!Array.isArray(selected)){ selected = []; }

        // 启用工具开关联动：切换时写入 enable_tools 并显隐工具多选区
        form.on('switch(aiEnableTools)', function(data){
            if(currentSelectedNode !== nodeId){ return; }
            var checked = data.elem.checked;
            updateNodeData(nodeId, 'enable_tools', checked);
            if(checked){
                $('#propertyContent .ai-tools-wrap').show();
            } else {
                $('#propertyContent .ai-tools-wrap').hide();
            }
            scheduleSave();
        });

        var box = $('#aiToolsBox');
        if(!box.length){ return; }

        var buildCheckboxes = function(tools){
            if(!tools || tools.length === 0){
                box.html('<span style="font-size:12px;color:#999;">暂无可用工具</span>');
                return;
            }
            var h = '';
            $.each(tools, function(i, t){
                var checked = selected.indexOf(t.name) !== -1 ? ' checked' : '';
                h += '<input type="checkbox" name="tools" value="'+t.name+'" title="'+escapeHtml(t.label)+'" lay-filter="aiToolItem"'+checked+'>';
            });
            box.html(h);
            form.render('checkbox');

            // 工具勾选联动：收集所有勾选项写回 tools 数组
            form.on('checkbox(aiToolItem)', function(){
                if(currentSelectedNode !== nodeId){ return; }
                var picked = [];
                box.find('input[name="tools"]:checked').each(function(){
                    picked.push($(this).val());
                });
                updateNodeData(nodeId, 'tools', picked);
                scheduleSave();
            });
        };

        if(aiToolsCache){
            buildCheckboxes(aiToolsCache);
        } else {
            $.get('/user/api/cmspro/flow/designer/tools', function(res){
                if(res.code !== 0){
                    box.html('<span style="font-size:12px;color:#f56c6c;">工具列表加载失败</span>');
                    return;
                }
                aiToolsCache = res.data || [];
                buildCheckboxes(aiToolsCache);
            }).fail(function(){
                box.html('<span style="font-size:12px;color:#f56c6c;">工具列表加载失败</span>');
            });
        }
    }

    // ========== 代码编辑器 ==========
    function showCodeEditor(title){
        $('#codeEditorTitle').text(title);
        $('#codeEditorWrap').show();

        if(!aceEditor){
            aceEditor = ace.edit('codeEditor');
            aceEditor.setTheme('ace/theme/monokai');
            aceEditor.session.setMode('ace/mode/php');
            aceEditor.setFontSize(13);
        }
        setTimeout(function(){ aceEditor.resize(); aceEditor.focus(); }, 100);
    }

    function hideCodeEditor(){
        $('#codeEditorWrap').hide();
        currentCodeContext = null;
    }

    function loadCodeContent(){
        if(!currentCodeContext){ return; }
        var params = {
            flow_id: flowId,
            node_id: currentCodeContext.node_id,
            type: currentCodeContext.type
        };
        if(currentCodeContext.type === 'line'){
            params.input_id = currentCodeContext.input_id;
            params.output_id = currentCodeContext.output_id;
        }
        $.get('/user/api/cmspro/flow/designer/get-code', params, function(res){
            if(res.code === 0 && res.data){
                aceEditor.setValue(res.data.content || '', -1);
            } else {
                aceEditor.setValue('', -1);
            }
        });
    }

    // ========== 代码保存事件 ==========
    $('#btnSaveCode').click(function(){
        if(!currentCodeContext){ return; }

        var payload = {
            flow_id: flowId,
            node_id: currentCodeContext.node_id,
            type: currentCodeContext.type,
            content: aceEditor.getValue()
        };
        if(currentCodeContext.type === 'line'){
            payload.input_id = currentCodeContext.input_id;
            payload.output_id = currentCodeContext.output_id;
        }
        $.post('/user/api/cmspro/flow/designer/save-code', payload, function(res){
            layer.msg(res.message, {icon: res.code===0?1:2, time:1000});
            if(res.code === 0){
                var content = aceEditor.getValue();
                if(currentCodeContext.type === 'node'){
                    var nodeEl = editor.precanvas.querySelector('#node-'+currentCodeContext.node_id);
                    if(nodeEl){ nodeEl.classList.add('has-code'); }
                    // 更新 code 字段预览
                    var preview = content ? (String(content).substring(0, 40).replace(/\n/g, ' ') + (String(content).length > 40 ? '...' : '')) : '(未设置)';
                    $('.code-field-preview').text(preview);
                } else if(currentCodeContext.type === 'line'){
                    // 更新连线颜色标记
                    var fromId = findDrawflowIdByNodeNo(currentCodeContext.input_id);
                    var toId = findDrawflowIdByNodeNo(currentCodeContext.output_id);
                    if(fromId && toId){
                        var lineKey = fromId + '-' + toId;
                        if(!connectionDataMap[lineKey]){ connectionDataMap[lineKey] = {}; }
                        if(content && content.trim()){
                            connectionDataMap[lineKey].hasCode = true;
                            markConnectionHasCode(fromId, toId);
                        } else {
                            connectionDataMap[lineKey].hasCode = false;
                            unmarkConnectionHasCode(fromId, toId);
                        }
                    }
                }
            }
        });
    });

    $('#btnCloseCode').click(function(){ hideCodeEditor(); });

    // ========== 保存 ==========
    // isDirty：存在已改动但尚未成功保存到服务端的画布数据。
    // 虽然有 2 秒防抖自动保存，但用户可能在防抖窗口内、或保存失败后离开页面，
    // 故用 isDirty 标记 + beforeunload 提醒，避免结构/位置改动静默丢失。
    var isDirty = false;

    function scheduleSave(){
        if(isImporting){ return; }  // 导入/重载画布期间的变更不算用户改动
        isDirty = true;
        if(saveTimer){ clearTimeout(saveTimer); }
        saveTimer = setTimeout(function(){ autoSave(); }, 2000);
    }

    function autoSave(){
        var data = collectFlowData();
        $.post('/user/api/cmspro/flow/designer/save-nodes', data, function(res){
            if(res.code !== 0){
                layer.msg('自动保存失败：'+res.message, {icon:2});
                return;
            }
            isDirty = false;  // 保存成功后清除未保存标记
        }).fail(function(){
            layer.msg('自动保存失败，请检查网络', {icon:2});
        });
    }

    function collectFlowData(){
        // 收集前先把当前属性面板中的字段值强制同步到 Drawflow 内部 data，
        // 避免用户改动后未触发 change/input 事件（如直接点保存按钮）导致数据丢失
        syncPropertyFormToNode();

        var exportData = editor.export();
        var nodesData = getDrawflowData(exportData);

        var nodes = [];
        var lines = [];
        var drawflowIdToNodeNo = {};

        for(var id in nodesData){
            var n = nodesData[id];
            var nodeNo = String(id);
            drawflowIdToNodeNo[id] = nodeNo;

            var app = nodeAppsMap[n.name] || {};
            var nodeEl = editor.precanvas.querySelector('#node-'+id);
            var isCode = nodeEl && nodeEl.classList.contains('has-code') ? 1 : 0;

            nodes.push({
                node_no: nodeNo,
                app_alias: n.name,
                app_id: app.id || 0,
                form_data: n.data || {},
                position_x: Math.round(n.pos_x),
                position_y: Math.round(n.pos_y),
                is_code: isCode
            });
        }

        for(var id in nodesData){
            var n = nodesData[id];
            if(n.outputs){
                for(var outputKey in n.outputs){
                    var conns = n.outputs[outputKey].connections || [];
                    $.each(conns, function(i, conn){
                        var fromNodeNo = drawflowIdToNodeNo[id];
                        var toNodeNo = drawflowIdToNodeNo[conn.node];
                        if(fromNodeNo && toNodeNo){
                            var lineKey = fromNodeNo + '-' + toNodeNo;
                            var lineData = connectionDataMap[lineKey] || {};
                            lines.push({
                                input_id: fromNodeNo,
                                output_id: toNodeNo,
                                is_code: lineData.hasCode ? 1 : 0,
                                form_data: { name: lineData.name || '' }
                            });
                        }
                    });
                }
            }
        }

        return { flow_id: flowId, nodes: nodes, lines: lines };
    }

    $('#btnSave').click(function(){
        var data = collectFlowData();
        var btn = $(this);
        btn.attr('disabled', true);
        $.post('/user/api/cmspro/flow/designer/save-nodes', data, function(res){
            btn.attr('disabled', false);
            if(res.code === 0){ isDirty = false; }
            layer.msg(res.message, {icon: res.code===0?1:2, time:1000});
        }).fail(function(){
            btn.attr('disabled', false);
            layer.msg('保存失败，请检查网络', {icon:2});
        });
    });

    $('#btnRun').click(function(){
        var data = collectFlowData();
        $.post('/user/api/cmspro/flow/designer/save-nodes', data, function(res){
            if(res.code === 0){
                isDirty = false;
                location.href = '/user/cmspro/flow/execute/'+flowId;
            } else {
                layer.msg('保存失败：'+res.message, {icon:2});
            }
        });
    });

    // 全屏沉浸：弹出新窗口，通知父容器
    var fullscreenWindow = null;
    var isInFullscreen = window.location.search.indexOf('fullscreen=1') !== -1;

    // 如果 URL 带 fullscreen=1，初始隐藏"全屏沉浸"显示"关闭"
    if (isInFullscreen) {
        $('#btnFullscreen').hide();
        $('#btnCloseFullscreen').show();
    }

    $('#btnFullscreen').click(function(){
        var url = window.location.href;
        var sep = url.indexOf('?') === -1 ? '?' : '&';
        fullscreenWindow = window.open(url + sep + 'fullscreen=1', '_blank', 'width='+screen.width+',height='+screen.height+',menubar=no,toolbar=no,location=no,status=no');
        $(this).hide();
        $('#btnCloseFullscreen').show();
        // 通知父容器进入全屏模式
        if (window.top !== window.self) {
            window.parent.postMessage('designer:fullscreen-on', '*');
        }
    });

    $('#btnCloseFullscreen').click(function(){
        if (isInFullscreen) {
            // 全屏窗口中：关闭自身
            window.close();
            return;
        }
        if (fullscreenWindow && !fullscreenWindow.closed) {
            fullscreenWindow.close();
        }
        fullscreenWindow = null;
        $('#btnFullscreen').show();
        // 通知父容器退出全屏
        if (window.top !== window.self) {
            window.parent.postMessage('designer:fullscreen-off', '*');
        }
    });

    // 轮询检测全屏窗口是否被用户手动关闭（仅在嵌入模式下执行）
    if (!isInFullscreen) {
        setInterval(function(){
            if (fullscreenWindow && fullscreenWindow.closed) {
                fullscreenWindow = null;
                $('#btnCloseFullscreen').hide();
                $('#btnFullscreen').show();
                if (window.top !== window.self) {
                    window.parent.postMessage('designer:fullscreen-off', '*');
                }
            }
        }, 1000);
    }

    // 监听父容器发来的全屏状态变更（保留兼容）
    window.addEventListener('message', function(e) {
        if (e.data === 'designer:fullscreen:on' || e.data === 'designer:fullscreen-on') {
            $('.designer-header').hide();
            $('.canvas-controls').hide();
            $('#btnFullscreen').hide();
            $('#btnCloseFullscreen').show();
        } else if (e.data === 'designer:fullscreen:off' || e.data === 'designer:fullscreen-off') {
            $('.designer-header').show();
            $('.canvas-controls').show();
            if (!isInFullscreen) {
                $('#btnFullscreen').show();
                $('#btnCloseFullscreen').hide();
            }
        }
    });

    // ========== 离开页面前拦截：有未保存改动时提醒 ==========
    window.addEventListener('beforeunload', function(e){
        if(isDirty){
            e.preventDefault();
            e.returnValue = '';  // 触发浏览器原生"离开此网站？"确认框
            return '';
        }
    });

    // ========== AI 补充节点 ==========
    // 加载当前用户可用的 AI 模型（系统模型 + 我的模型）填充下拉
    function loadAiModels(){
        $.get('/user/api/cmspro/flow/models/options', function(res){
            if(res.code !== 0 || !res.data){ return; }
            var $sel = $('#aiModelSelect');
            var html = '<option value="">默认模型</option>';
            $.each(res.data, function(i, m){
                var label = m.name + '（' + m.scope_label + '）';
                var selected = m.is_default === 1 ? ' selected' : '';
                html += '<option value="' + m.id + '"' + selected + '>' + label + '</option>';
            });
            $sel.html(html);
        });
    }

    // 取当前选中的 AI 模型 ID（空表示交由后端按默认解析）
    function getSelectedModelId(){
        var v = $('#aiModelSelect').val();
        return v ? parseInt(v, 10) : null;
    }

    $('#btnAiSuggest').click(function(){
        if(!currentSelectedNode){
            layer.msg('请先在画布中选中一个节点，AI 将为其补充下游节点', {icon:0});
            return;
        }
        // 统一走 AI 对话页（agent/create）：以 suggest 模式打开，
        // 通过 __flowDesignerBridge 读取画布并回写建议节点，避免重复维护交互。
        openAiDialog('suggest', String(currentSelectedNode));
    });

    // 将 AI 返回的建议节点插入画布并连线
    // 临时 node_no（如 ai_new_1）→ 新建的 drawflow id 映射
    function insertSuggestedNodes(fromNodeNo, suggestNodes, suggestEdges){
        var tempNoToDrawflowId = {};
        // 选中节点作为起点基准位置
        var baseNode = getDrawflowData()[fromNodeNo];
        var baseX = baseNode ? baseNode.pos_x : 100;
        var baseY = baseNode ? baseNode.pos_y : 100;

        // 插入建议节点，向右下方错位排布
        $.each(suggestNodes, function(i, sn){
            var alias = sn.app_alias || 'flow_relay';
            var app = nodeAppsMap[alias] || { name: sn.name || alias, config: { inputs:1, outputs:1 }, alias: alias };
            var config = app.config || {};
            var inputs = config.inputs || 1;
            var outputs = config.outputs || 1;

            var posX = baseX + 200 * (i + 1);
            var posY = baseY + 80 * (i % 2 === 0 ? 1 : -1);

            var formData = sn.params || {};
            if(sn.name){ formData._node_name = sn.name; }

            var nodeId = editor.addNode(alias, inputs, outputs, posX, posY, alias, formData, buildNodeHtml(app));
            updateNodeStyle(nodeId, app);
            tempNoToDrawflowId[String(sn.node_no)] = nodeId;
        });

        // 建立连线：from 可能是已有节点的 node_no（=drawflow id）或临时编号
        $.each(suggestEdges, function(i, edge){
            var fromId = tempNoToDrawflowId[String(edge.from)];
            if(fromId === undefined){
                // from 指向已有节点（其 node_no 即 drawflow id）
                fromId = parseInt(edge.from);
            }
            var toId = tempNoToDrawflowId[String(edge.to)];
            if(toId === undefined){ toId = parseInt(edge.to); }
            if(fromId && toId && !isNaN(fromId) && !isNaN(toId)){
                try {
                    editor.addConnection(parseInt(fromId), parseInt(toId), 'output_1', 'input_1');
                } catch(err){ /* 忽略重复或非法连线 */ }
            }
        });

        scheduleSave();
    }

    // ========== AI 对话完善整个工作流 ==========
    $('#btnAiRefine').click(function(){
        // 统一走 AI 对话页（agent/create）：以 refine 模式打开，
        // 完成后通过 __flowDesignerBridge.reloadCanvas 刷新画布。
        openAiDialog('refine', '');
    });

    // 以 iframe 弹窗方式打开 AI 对话页，mode 决定 完善/补充 行为
    function openAiDialog(mode, fromNode){
        var title = mode === 'refine'
            ? '<i class="fa fa-comments" style="color:#ff5722;"></i> AI 完善工作流'
            : '<i class="fa fa-magic" style="color:#722ed1;"></i> AI 补充节点';
        var url = '/user/cmspro/flow/agent/create?mode=' + mode + '&flow_id=' + flowId;
        if(fromNode){ url += '&from_node=' + encodeURIComponent(fromNode); }
        layer.open({
            type: 2,
            title: title,
            area: ['720px', '80%'],
            shadeClose: false,
            content: url
        });
    }

    // ========== 供 AI 对话页（子 iframe）调用的桥接接口 ==========
    // 子页读取实时画布上下文、回写完善/补充结果，均通过此对象完成。
    window.__flowDesignerBridge = {
        collectFlowData: function(){ return collectFlowData(); },
        reloadCanvas: function(){ reloadCanvas(); },
        insertSuggestedNodes: function(fromNodeNo, nodes, edges){ insertSuggestedNodes(fromNodeNo, nodes, edges); },
        getSelectedModelId: function(){ return getSelectedModelId(); }
    };

    // 清空画布并重新加载最新流程数据
    function reloadCanvas(){
        currentSelectedNode = null;
        connectionDataMap = {};
        editor.clear();
        setTimeout(function(){ loadFlow(); }, 100);
    }

    // ========== 画布控制栏事件绑定 ==========
    $('#btnZoomIn').click(function(){ editor.zoom_in(); });
    $('#btnZoomOut').click(function(){ editor.zoom_out(); });
    $('#btnZoomReset').click(function(){ editor.zoom_reset(); });
    $('#btnResetPos').click(function(){ translateTo(0, 0); });
    $('#btnLockNode').click(function(){ lockNodes(true); });
    $('#btnUnlockNode').click(function(){ lockNodes(false); });
    $('#btnLockCanvas').click(function(){ lockCanvas(true); });
    $('#btnUnlockCanvas').click(function(){ lockCanvas(false); });

    // ========== 键盘快捷键 ==========
    document.addEventListener('keydown', function(e){
        // Alt+R 恢复画布位置
        if(e.altKey && e.key === 'r'){
            e.preventDefault();
            translateTo(0, 0);
        }
    });

    // ========== 新窗口打开（沉浸式，与 Aidev 一致） ==========
    function openNewWindow(){
        var url = window.location.href.split('?')[0] + '?immersive=1';
        window.open(url, '_blank', 'width='+screen.width+',height='+screen.height+',menubar=no,toolbar=no,location=no,status=no');
    }

    // ========== 检测沉浸式模式 → 自动进入浏览器全屏隐藏地址栏 ==========
    (function(){
        if(location.search.indexOf('immersive=1') === -1) return;
        // 延时等待页面渲染完成
        setTimeout(function(){
            var el = document.documentElement;
            if(el.requestFullscreen){
                el.requestFullscreen().catch(function(err){
                    // 用户未交互时可能被浏览器拦截，监听一次点击后重试
                    document.addEventListener('click', function tryFull(){
                        el.requestFullscreen().catch(function(){});
                        document.removeEventListener('click', tryFull);
                    });
                });
            }
        }, 500);
        // 退出全屏时关闭窗口（用户按 Esc 或 F11）
        document.addEventListener('fullscreenchange', function onFs(){
            if(!document.fullscreenElement){
                document.removeEventListener('fullscreenchange', onFs);
                window.close();
            }
        });
    })();

    // ========================================================================
    // 运行日志 / 运行调试（Tab 视图）
    // ========================================================================
    var runApiBase = '/user/api/cmspro/flow/designer/';

    function statusBadge(status, text){
        return '<span class="badge-s' + status + '">' + text + '</span>';
    }

    // -------- Tab 切换 --------
    $('.header-tabs .htab').on('click', function(){
        var view = $(this).data('view');
        if(view === currentRunView){ return; }
        $('.header-tabs .htab').removeClass('active');
        $(this).addClass('active');
        switchRunView(view);
    });

    function switchRunView(view){
        currentRunView = view;
        // 切走时停止轮询
        stopRunLogPolling();

        $('#viewFlow').css('display', view === 'flow' ? 'flex' : 'none');
        $('#viewRunlog').toggleClass('active', view === 'runlog');
        $('#viewDebug').toggleClass('active', view === 'debug');

        if(view === 'runlog'){ initRunLogView(); }
        else if(view === 'debug'){ initDebugView(); }
    }

    // -------- 运行日志视图 --------
    function initRunLogView(){
        loadRunLogDates();
        // 默认无日期：展示最新实时动态并开启轮询
        loadRealtimeLogs();
        startRunLogPolling();
    }

    function loadRunLogDates(){
        $.get(runApiBase + 'run-log-dates/' + flowId, function(res){
            if(res.code !== 0){ return; }
            var html = '<div class="run-item" data-date="">最新动态（实时）</div>';
            if(!res.data || res.data.length === 0){
                html += '<div class="run-empty">暂无运行记录</div>';
            } else {
                $.each(res.data, function(i, d){
                    html += '<div class="run-item" data-date="' + d.date + '">'
                        + '<div>' + d.date + '</div>'
                        + '<div class="meta">运行 ' + d.total + ' 次</div>'
                        + '</div>';
                });
            }
            $('#runLogDateList').html(html);
            $('#runLogDateList .run-item[data-date=""]').addClass('active');
        });
    }

    $('#runLogDateList').on('click', '.run-item', function(){
        $('#runLogDateList .run-item').removeClass('active');
        $(this).addClass('active');
        var date = $(this).data('date');
        if(date){
            stopRunLogPolling();
            loadLogsByDate(date);
        } else {
            loadRealtimeLogs();
            startRunLogPolling();
        }
    });

    function loadLogsByDate(date){
        $.get(runApiBase + 'run-logs/' + flowId, { date: date }, function(res){
            if(res.code !== 0){ return; }
            renderLogCards(res.data, false);
        });
    }

    function loadRealtimeLogs(){
        $.get(runApiBase + 'run-logs/' + flowId, function(res){
            if(res.code !== 0){ return; }
            renderLogCards(res.data, true);
        });
    }

    function renderLogCards(logs, realtime){
        if(!logs || logs.length === 0){
            $('#runLogDetail').html('<div class="run-empty">' + (realtime ? '暂无运行动态' : '当日无运行日志') + '</div>');
            return;
        }
        var html = '';
        if(realtime){ html += '<div style="color:#999;font-size:12px;margin-bottom:8px;">实时动态（每 3 秒自动刷新，显示最近 50 条）</div>'; }
        $.each(logs, function(i, log){
            html += '<div class="log-card">';
            html += '<div class="log-head"><span>' + statusBadge(log.status, log.status_name) + ' <b>#' + log.id + '</b> ' + log.run_mode_name + '</span>'
                + '<span style="color:#999;font-size:12px;">' + log.start_at + ' · ' + log.duration + 'ms</span></div>';
            if(log.output){ html += '<pre>' + escapeHtml(log.output) + '</pre>'; }
            if(log.error){ html += '<pre class="log-err">' + escapeHtml(log.error) + '</pre>'; }
            html += '</div>';
        });
        $('#runLogDetail').html(html);
    }

    function startRunLogPolling(){
        stopRunLogPolling();
        runLogTimer = setInterval(function(){
            if(currentRunView !== 'runlog'){ stopRunLogPolling(); return; }
            loadRealtimeLogs();
        }, 3000);
    }

    function stopRunLogPolling(){
        if(runLogTimer){ clearInterval(runLogTimer); runLogTimer = null; }
    }

    function escapeHtml(str){
        return String(str).replace(/[&<>"']/g, function(c){
            return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
        });
    }

    // -------- 运行调试视图 --------
    function initDebugView(){
        buildDebugCanvas();
        loadDebugInstances();
    }

    // 构建只读调试画布（复用已缓存的流程数据）
    function buildDebugCanvas(){
        if(debugEditor || !cachedFlowData){ return; }
        debugEditor = new Drawflow(document.getElementById('debugFlow'));
        debugEditor.reroute = true;
        debugEditor.reroute_fix_curvature = true;
        debugEditor.force_first_input = false;
        debugEditor.editor_mode = 'fixed'; // 只读
        debugEditor.start();

        // 与流程视图一致：重写连线渲染为带箭头的直线
        debugEditor.createCurvature = function(start_pos_x, start_pos_y, end_pos_x, end_pos_y, curvature_value, type){
            return drawLineArrow(start_pos_x, start_pos_y, end_pos_x, end_pos_y);
        };

        var data = cachedFlowData;
        if(!data.nodes || data.nodes.length === 0){ return; }

        var noToId = {};
        $.each(data.nodes, function(i, n){
            var app = nodeAppsMap[n.app_alias] || { config: { inputs: 1, outputs: 1 } };
            var config = app.config || {};
            var nodeId = debugEditor.addNode(
                n.app_alias,
                config.inputs || 1, config.outputs || 1,
                n.position_x, n.position_y,
                n.app_alias, n.form_data || {},
                '<div class="node-icon"><i class="' + getAppIcon(app) + '"></i></div>'
            );
            noToId[n.node_no] = nodeId;
            // 插入节点名称
            var nodeEl = debugEditor.precanvas.querySelector('#node-' + nodeId);
            if(nodeEl){
                nodeEl.setAttribute('data-node-no', n.node_no);
                var contentEl = nodeEl.querySelector('.drawflow_content_node');
                if(contentEl){
                    var caption = document.createElement('div');
                    caption.className = 'node-name-caption';
                    caption.textContent = (app.name || n.app_alias) + '(' + n.node_no + ')';
                    contentEl.appendChild(caption);
                }
            }
        });

        $.each(data.lines, function(i, line){
            var fromId = noToId[line.input_id];
            var toId = noToId[line.output_id];
            if(fromId && toId){
                debugEditor.addConnection(fromId, toId, 'output_1', 'input_1');
                // 与流程视图一致：显示连线名称
                var lineName = (line.form_data || {}).name || '';
                if(lineName){
                    (function(f, t, name){
                        setTimeout(function(){ updateDebugConnectionLabel(f, t, name); }, 100);
                    })(fromId, toId, lineName);
                }
            }
        });

        debugEditor._noToId = noToId;
    }

    // 在运行调试画布上为连线绘制名称标签（针对 debugEditor，逻辑与 updateConnectionLabel 一致）
    function updateDebugConnectionLabel(fromId, toId, name){
        if(!debugEditor || !debugEditor.precanvas) return;
        if(!name || !name.trim()) return;
        var labelId = 'debug-conn-label-' + fromId + '_' + toId;
        var oldLabel = document.getElementById(labelId);
        if(oldLabel) oldLabel.remove();

        var connClass = 'node_out_node-' + fromId;
        var connClass2 = 'node_in_node-' + toId;
        var connections = debugEditor.precanvas.querySelectorAll('svg.connection');
        for(var ci = 0; ci < connections.length; ci++){
            var g = connections[ci];
            if(g.classList.contains(connClass) && g.classList.contains(connClass2)){
                var path = g.querySelector('.main-path');
                if(!path) continue;
                var d = path.getAttribute('d') || '';
                var coords = d.match(/M\s*([-\d.]+)\s*[, ]\s*([-\d.]+).*?[LC]\s*([-\d.]+)\s*[, ]\s*([-\d.]+)/);
                if(coords && coords.length === 5){
                    var sx = parseFloat(coords[1]), sy = parseFloat(coords[2]);
                    var ex = parseFloat(coords[3]), ey = parseFloat(coords[4]);
                    var midX = (sx + ex) / 2;
                    var midY = (sy + ey) / 2;
                    var dx = ex - sx, dy = ey - sy;
                    var len = Math.sqrt(dx*dx + dy*dy) || 1;
                    midX += (dx / len) * 12;
                    midY += (dy / len) * 12;
                    var text = document.createElementNS('http://www.w3.org/2000/svg', 'text');
                    text.setAttribute('id', labelId);
                    text.setAttribute('class', 'connection-label');
                    text.setAttribute('x', midX);
                    text.setAttribute('y', midY);
                    text.textContent = name.trim();
                    g.appendChild(text);
                }
                break;
            }
        }
    }

    function loadDebugInstances(){
        $.get(runApiBase + 'debug-instances/' + flowId, function(res){
            if(res.code !== 0){ return; }
            if(!res.data || res.data.length === 0){
                $('#debugInstanceList').html('<div class="run-empty">暂无运行实例</div>');
                return;
            }
            var html = '';
            $.each(res.data, function(i, ins){
                html += '<div class="run-item" data-log="' + ins.log_id + '">'
                    + '<div>' + statusBadge(ins.status, ins.status_name) + ' 实例 #' + ins.log_id + '</div>'
                    + '<div class="meta">' + ins.start_at + ' · ' + ins.duration + 'ms</div>'
                    + '</div>';
            });
            $('#debugInstanceList').html(html);
        });
    }

    $('#debugInstanceList').on('click', '.run-item', function(){
        $('#debugInstanceList .run-item').removeClass('active');
        $(this).addClass('active');
        var logId = $(this).data('log');
        loadTraceAndReplay(logId);
    });

    function loadTraceAndReplay(logId){
        $.get(runApiBase + 'trace-detail/' + flowId, { log_id: logId }, function(res){
            if(res.code !== 0){ return; }
            replayTrace(res.data);
        });
    }

    // 在只读画布上绿色高亮走过的节点与连线
    function replayTrace(steps){
        if(!debugEditor){ return; }
        // 清除旧高亮与旧数据
        $('#debugFlow .drawflow-node').removeClass('trace-active has-trace');
        $('#debugFlow .connection').removeClass('trace-active');
        debugTraceMap = {};

        if(!steps || steps.length === 0){
            $('#debugTip').text('该实例无轨迹数据').fadeIn().delay(2000).fadeOut();
            return;
        }

        var noToId = debugEditor._noToId || {};
        var nodeCount = 0, lineCount = 0;

        $.each(steps, function(i, step){
            if(step.kind === 'node'){
                // 缓存该节点轨迹（同节点多次执行时保留最后一次结果）
                debugTraceMap[step.node_no] = step;
                var id = noToId[step.node_no];
                if(id){
                    var el = debugEditor.precanvas.querySelector('#node-' + id);
                    if(el){ el.classList.add('trace-active', 'has-trace'); nodeCount++; }
                }
            } else if(step.kind === 'line'){
                var fromId = noToId[step.from_node_no];
                var toId = noToId[step.to_node_no];
                if(fromId && toId){
                    var conn = debugEditor.precanvas.querySelector(
                        '.connection.node_in_node-' + toId + '.node_out_node-' + fromId
                    );
                    if(conn){ conn.classList.add('trace-active'); lineCount++; }
                }
            }
        });

        bindDebugNodeDblclick();
        $('#debugTip').text('已高亮走过的 ' + nodeCount + ' 个节点、' + lineCount + ' 条连线，双击节点查看返回信息').fadeIn().delay(3000).fadeOut();
    }

    // 绑定运行调试画布节点双击事件（事件委托，仅绑定一次）
    function bindDebugNodeDblclick(){
        if(debugDblbound){ return; }
        debugDblbound = true;
        $('#debugFlow').on('dblclick', '.drawflow-node', function(){
            var nodeNo = this.getAttribute('data-node-no');
            if(!nodeNo){ return; }
            showDebugNodeResult(nodeNo);
        });
    }

    // 弹出节点返回信息
    function showDebugNodeResult(nodeNo){
        var step = debugTraceMap[nodeNo];
        if(!step){
            layer.msg('该节点在此实例中无执行记录', {icon: 0, time: 1500});
            return;
        }
        var statusName = step.status === 1 ? '成功' : (step.status === 2 ? '跳过' : '失败');
        var dataHtml;
        if(step.result_data){
            var pretty = step.result_data;
            try { pretty = JSON.stringify(JSON.parse(step.result_data), null, 2); } catch(e) {}
            dataHtml = '<pre style="white-space:pre-wrap;word-break:break-all;margin:0;font-size:12px;background:#f7f7f7;padding:8px;border-radius:3px;max-height:300px;overflow:auto;">' + escapeHtml(pretty) + '</pre>';
        } else {
            dataHtml = '<div style="color:#999;">（该节点无返回数据）</div>';
        }
        var html = '<div style="padding:14px 16px;font-size:13px;">'
            + '<div style="margin-bottom:8px;"><b>节点：</b>' + escapeHtml(step.app_alias) + '(' + nodeNo + ')</div>'
            + '<div style="margin-bottom:8px;"><b>状态：</b>' + statusBadge(step.status, statusName) + ' <span style="color:#999;margin-left:8px;">耗时 ' + step.duration + 'ms</span></div>'
            + '<div style="margin-bottom:8px;"><b>执行信息：</b>' + escapeHtml(step.message || '') + '</div>'
            + '<div style="margin-bottom:6px;"><b>返回数据：</b></div>'
            + dataHtml
            + '</div>';
        layer.open({
            type: 1,
            title: '节点返回信息',
            area: ['520px', '440px'],
            shadeClose: true,
            content: html
        });
    }

    // ========== 初始化 ==========
    initDrawflow();
    loadNodeApps();
    loadAiModels();
    setTimeout(function(){ loadFlow(); }, 500);
});
</script>
</body>
</html>
