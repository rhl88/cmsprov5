<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>我的工作流</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .flow-layout { display:flex; gap:10px; }
        .flow-tree { width:220px; flex-shrink:0; }
        .flow-tree .layui-card-body { padding:10px; min-height:400px; }
        .flow-main { flex:1; min-width:0; }
        .tree-node { padding:4px 6px; cursor:pointer; border-radius:3px; font-size:13px; }
        .tree-node:hover { background:#f0f7ff; }
        .tree-node.active { background:#1890ff; color:#fff; }
        .tree-node .tree-actions { float:right; font-size:11px; opacity:0; }
        .tree-node:hover .tree-actions { opacity:0.7; }
        .tree-children { padding-left:18px; }
        .tree-toggle { cursor:pointer; margin-right:3px; font-size:10px; width:12px; display:inline-block; text-align:center; user-select:none; }
        .tree-toggle:hover { font-weight:bold; }
        .tree-children.collapsed { display:none; }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="flow-layout">
        <div class="layui-card flow-tree">
            <div class="layui-card-header">
                <span>流程分类</span>
                <button type="button" class="layui-btn layui-btn-xs layui-btn-normal" id="btnAddCategory" style="float:right;margin-top:8px;"><i class="fa fa-plus"></i></button>
            </div>
            <div class="layui-card-body">
                <div id="categoryTree"></div>
            </div>
        </div>
        <div class="layui-card flow-main">
            <div class="layui-card-body">
                <div class="layui-form" style="margin-bottom:10px;">
                    <div class="layui-inline"><input type="text" id="searchName" placeholder="流程名称" class="layui-input" style="width:160px;"></div>
                    <div class="layui-inline">
                        <select id="searchRunMode">
                            <option value="">全部模式</option>
                            <option value="0">无</option>
                            <option value="1">在线执行</option>
                            <option value="2">Win客户端</option>
                            <option value="3">Linux客户端</option>
                        </select>
                    </div>
                    <div class="layui-inline">
                        <select id="searchStatus">
                            <option value="">全部状态</option>
                            <option value="1">启用</option>
                            <option value="0">禁用</option>
                        </select>
                    </div>
                    <button type="button" class="layui-btn layui-btn-sm" id="btnQuery"><i class="fa fa-search"></i> 查询</button>
                    <button type="button" class="layui-btn layui-btn-sm layui-btn-normal" id="btnAdd"><i class="fa fa-plus"></i> 新建流程</button>
                    <button type="button" class="layui-btn layui-btn-sm layui-btn-warm" id="btnHistory"><i class="fa fa-history"></i> 执行历史</button>
                    <button type="button" class="layui-btn layui-btn-sm" id="btnAiCreate" style="background:#5fb878;color:#fff;"><i class="fa fa-magic"></i> AI 创建工作流</button>
                </div>
                <table id="flowTable" lay-filter="flowTable"></table>
            </div>
        </div>
    </div>
</div>

<script type="text/html" id="runModeTpl">
@verbatim
{{# var map={0:'无',1:'在线执行',2:'Win客户端',3:'Linux客户端'}; var cls={0:'layui-bg-gray',1:'layui-bg-green',2:'layui-bg-blue',3:'layui-bg-orange'}; }}
<span class="layui-badge {{ cls[d.run_mode] }}">{{ map[d.run_mode] }}</span>
@endverbatim
</script>

<script type="text/html" id="statusTpl">
@verbatim
{{# if(d.status === 1){ }}
<span class="layui-badge layui-bg-green">启用</span>
{{# } else { }}
<span class="layui-badge layui-bg-gray">禁用</span>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="toolbarTpl">
@verbatim
<a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="edit"><i class="fa fa-edit"></i> 编辑</a>
{{# if(d.status === 1){ }}
<a class="layui-btn layui-btn-xs" lay-event="design"><i class="fa fa-pencil"></i> 设计</a>
<a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="run"><i class="fa fa-play"></i> 执行</a>
<a class="layui-btn layui-btn-xs layui-btn-warm" lay-event="toggle">禁用</a>
{{# } else { }}
<a class="layui-btn layui-btn-xs" lay-event="design"><i class="fa fa-pencil"></i> 设计</a>
<a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="toggle">启用</a>
{{# } }}
<a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="delete">删除</a>
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table','form','layer','jquery'], function(){
    var table = layui.table, form = layui.form, layer = layui.layer, $ = layui.jquery;
    var currentCategoryId = 0;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: { 401: function(){ layer.msg('登录已过期，请重新登录', {icon:2,time:1500}, function(){ top.location.href='/login'; }); } }
    });

    form.render('select');

    // ========== 分类树 ==========

    function loadCategories(){
        $.get('/user/api/cmspro/flow/flow/categories', function(res){
            if(res.code !== 0){ return; }
            renderTree(res.data);
        });
    }

    function renderTree(nodes){
        var html = '';
        function walk(items, depth){
            $.each(items, function(i, n){
                var hasChildren = n.children && n.children.length;
                var cls = (n.id === currentCategoryId) ? 'tree-node active' : 'tree-node';
                html += '<div class="' + cls + '" data-id="' + n.id + '">';
                if(hasChildren){
                    // 所有层级默认收起，统一显示 +
                    var toggleIcon = '+';
                    html += '<span class="tree-toggle" data-toggle="' + n.id + '">' + toggleIcon + '</span>';
                } else {
                    html += '<span class="tree-toggle" style="visibility:hidden;">+</span>';
                }
                html += '<i class="fa fa-folder-o" style="margin-right:4px;"></i>' + n.name;
                // parent_id=-1 为"全部流程"虚拟节点，不可编辑删除
                // user_id=0 为后台分类，不可编辑删除，也不可添加子分类
                if(n.parent_id != -1){
                    if(n.user_id === 0){
                        // 后台分类：不显示任何操作按钮
                    } else if(n.user_id != 0){
                        html += '<span class="tree-actions">';
                        html += '<i class="fa fa-plus" data-act="add" data-id="' + n.id + '" title="添加子分类"></i> ';
                        html += '<i class="fa fa-pencil" data-act="edit" data-id="' + n.id + '" title="编辑"></i> ';
                        html += '<i class="fa fa-trash" data-act="del" data-id="' + n.id + '" title="删除"></i>';
                        html += '</span>';
                    } else {
                        html += '<span class="tree-actions">';
                        html += '<i class="fa fa-plus" data-act="add" data-id="' + n.id + '" title="添加子分类"></i> ';
                        html += '</span>';
                    }
                }
                html += '</div>';
                if(hasChildren){
                    // 所有层级子节点默认收起
                    var collapsed = ' collapsed';
                    html += '<div class="tree-children' + collapsed + '" data-parent="' + n.id + '">';
                    walk(n.children, depth + 1);
                    html += '</div>';
                }
            });
        }
        walk(nodes, 0);
        $('#categoryTree').html(html);
    }

    // 分类点击
    $('#categoryTree').on('click', '.tree-node', function(e){
        if($(e.target).hasClass('tree-actions') || $(e.target).closest('.tree-actions').length){ return; }
        if($(e.target).hasClass('tree-toggle') || $(e.target).closest('.tree-toggle').length){ return; }
        currentCategoryId = parseInt($(this).data('id'));
        $('.tree-node').removeClass('active');
        $(this).addClass('active');
        // 点击当前分类时，若存在子分类则自动展开
        var $children = $('.tree-children[data-parent="' + currentCategoryId + '"]');
        if($children.length && $children.hasClass('collapsed')){
            $children.removeClass('collapsed');
            $(this).find('.tree-toggle[data-toggle="' + currentCategoryId + '"]').text('-');
        }
        loadData(1);
    });

    // 展开/收起子分类
    $('#categoryTree').on('click', '.tree-toggle', function(e){
        e.stopPropagation();
        var id = $(this).data('toggle');
        var $children = $('.tree-children[data-parent="' + id + '"]');
        if($children.hasClass('collapsed')){
            $children.removeClass('collapsed');
            $(this).text('-');
        } else {
            $children.addClass('collapsed');
            $(this).text('+');
        }
    });

    // 分类操作（添加/编辑/删除）
    $('#categoryTree').on('click', '.tree-actions i', function(e){
        e.stopPropagation();
        var act = $(this).data('act'), id = $(this).data('id');
        if(act === 'add' || act === 'edit'){
            layer.prompt({title: act==='add'?'输入分类名称':'修改分类名称', formType:0}, function(val, idx){
                layer.close(idx);
                $.post('/user/api/cmspro/flow/flow/category/save', {
                    id: act==='edit'?id:'',
                    parent_id: act==='add'?id:0,
                    name: val, sort:0, status:1
                }, function(res){
                    if(res.code === 0){ layer.msg('保存成功',{icon:1,time:1000}); loadCategories(); }
                    else { layer.msg(res.message,{icon:2}); }
                });
            });
        } else if(act === 'del'){
            layer.confirm('确认删除该分类？', function(idx){
                layer.close(idx);
                $.post('/user/api/cmspro/flow/flow/category/delete', {id:id}, function(res){
                    if(res.code === 0){ layer.msg('删除成功',{icon:1,time:1000}); loadCategories(); }
                    else { layer.msg(res.message,{icon:2}); }
                });
            });
        }
    });

    $('#btnAddCategory').click(function(){
        layer.prompt({title:'输入分类名称', formType:0}, function(val, idx){
            layer.close(idx);
            $.post('/user/api/cmspro/flow/flow/category/save', {id:'', parent_id:0, name:val, sort:0, status:1}, function(res){
                if(res.code === 0){ layer.msg('保存成功',{icon:1,time:1000}); loadCategories(); }
                else { layer.msg(res.message,{icon:2}); }
            });
        });
    });

    // ========== 流程列表 ==========

    function loadData(page){
        var params = {
            page: page||1, page_size:20,
            name: $('#searchName').val(),
            run_mode: $('#searchRunMode').val(),
            status: $('#searchStatus').val()
        };
        if(currentCategoryId > 0){ params.parent_id = currentCategoryId; }
        // 如果选中了根节点“全部流程”(currentCategoryId == 0)则不传 parent_id，即查询所有分类下的流程
        $.get('/user/api/cmspro/flow/flow/list', params, function(res){
            if(res.code !== 0){ return; }
            table.render({
                elem: '#flowTable', data: res.data.list,
                cols: [[
                    {field:'id', title:'ID', width:70},
                    {field:'category_name', title:'分类', width:120},
                    {field:'name', title:'流程名称', minWidth:200},
                    {field:'run_mode', title:'运行模式', width:120, templet:'#runModeTpl'},
                    {field:'status', title:'状态', width:80, templet:'#statusTpl'},
                    {field:'debug', title:'调试', width:80, templet: function(d){ return d.debug===1?'<span class="layui-badge layui-bg-orange">开</span>':'<span class="layui-badge layui-bg-gray">关</span>'; }},
                    {field:'create_time', title:'创建时间', width:170},
                    {title:'操作', width:330, align:'center', toolbar:'#toolbarTpl'}
                ]],
                page: {count:res.data.total, curr:res.data.page, limit:res.data.page_size},
                limit: res.data.page_size
            });
        });
    }

    table.on('page(flowTable)', function(obj){ loadData(obj.curr); });
    table.on('tool(flowTable)', function(obj){
        var d = obj.data;
        if(obj.event === 'edit'){
            goForm(d.id);
        } else if(obj.event === 'design'){
            if (window.top !== window.self) {
                window.parent.postMessage('switch-tab:designer:/user/cmspro/flow/designer/' + d.id, '*');
            } else {
                window.open('/user/cmspro/flow/designer/' + d.id, '_blank', 'width='+screen.width+',height='+screen.height+',menubar=no,toolbar=no,location=no,status=no');
            }
        } else if(obj.event === 'run'){
            if (window.top !== window.self) {
                window.parent.postMessage('switch-tab:execute:/user/cmspro/flow/execute/' + d.id, '*');
            } else {
                location.href = '/user/cmspro/flow/execute/' + d.id;
            }
        } else if(obj.event === 'toggle'){
            $.post('/user/api/cmspro/flow/flow/toggle', {id:d.id}, function(res){
                layer.msg(res.message,{icon:res.code===0?1:2,time:1000});
                loadData();
            });
        } else if(obj.event === 'delete'){
            layer.confirm('确认删除流程及其所有节点？', function(idx){
                layer.close(idx);
                $.post('/user/api/cmspro/flow/flow/delete', {id:d.id}, function(res){
                    layer.msg(res.message,{icon:res.code===0?1:2,time:1000});
                    loadData();
                });
            });
        }
    });

    function goForm(id){
        var winW = Math.min(900, $(window).width() - 40);
        var winH = Math.min(600, $(window).height() - 40);
        layer.open({
            type:2, title: id>0?'编辑流程':'新建流程',
            area:[winW+'px', winH+'px'],
            content: '/user/cmspro/flow/flow/form?id='+id,
            end: function(){ loadData(); }
        });
    }

    $('#btnQuery').click(function(){ loadData(1); });
    $('#btnAdd').click(function(){ goForm(0); });
    $('#btnHistory').click(function(){ location.href = '/user/cmspro/flow/history'; });

    // AI 创建工作流弹窗
    $('#btnAiCreate').click(function () {
        layer.open({
            type: 2,
            title: '<i class="fa fa-magic" style="color:#5fb878;"></i> AI 创建工作流',
            area: ['90%', '90%'],
            content: '{{ route("cmspro.flow.user.agent.create") }}',
            end: function(){ loadData(); }
        });
    });

    // 监听设计器全屏标签页关闭 → 刷新列表
    window.addEventListener('storage', function(e){
        if(e.key === 'flow_designer_closed'){
            loadData();
        }
    });

    // 暴露刷新函数供 iframe 表单保存后调用
    window.reloadFlowTable = function(){ loadData(); };

    loadCategories();
    loadData(1);
});
</script>
</body>
</html>
