<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>执行日志 - CmsproFlow</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div class="pear-container">
    <!-- 查询条件 -->
    <div class="layui-card">
        <div class="layui-card-body">
            <form class="layui-form" action="">
                <div class="layui-form-item">
                    <div class="layui-inline">
                        <label class="layui-form-label">流程ID</label>
                        <div class="layui-input-inline">
                            <input type="number" name="flow_id" id="searchFlowId" placeholder="流程ID" class="layui-input" autocomplete="off">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">状态</label>
                        <div class="layui-input-inline">
                            <select name="status" id="searchStatus">
                                <option value="">全部</option>
                                <option value="0">失败</option>
                                <option value="1">成功</option>
                                <option value="2">执行中</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">运行模式</label>
                        <div class="layui-input-inline">
                            <select name="run_mode" id="searchRunMode">
                                <option value="">全部</option>
                                <option value="1">在线</option>
                                <option value="2">Win</option>
                                <option value="3">Linux</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="layui-form-item">
                    <div class="layui-inline">
                        <label class="layui-form-label">开始日期</label>
                        <div class="layui-input-inline">
                            <input type="text" name="start_date" id="startDate" placeholder="开始日期" class="layui-input" readonly autocomplete="off">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">结束日期</label>
                        <div class="layui-input-inline">
                            <input type="text" name="end_date" id="endDate" placeholder="结束日期" class="layui-input" readonly autocomplete="off">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <button type="button" class="layui-btn" id="btnSearch"><i class="fa fa-search"></i> 查询</button>
                        <button type="reset" class="layui-btn layui-btn-primary">重置</button>
                        <button type="button" class="layui-btn layui-btn-warm" id="btnClear"><i class="fa fa-trash-o"></i> 清空全部</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- 日志表格 -->
    <div class="layui-card">
        <div class="layui-card-body">
            <table id="logTable" lay-filter="logTable"></table>
        </div>
    </div>
</div>

<!-- 状态列模板 -->
<script type="text/html" id="statusTpl">
@verbatim
{{# if(d.status === 1){ }}
<span class="layui-badge layui-bg-green">成功</span>
{{# } else if(d.status === 2){ }}
<span class="layui-badge layui-bg-blue">执行中</span>
{{# } else { }}
<span class="layui-badge layui-bg-red">失败</span>
{{# } }}
@endverbatim
</script>

<!-- 运行模式列模板 -->
<script type="text/html" id="runModeTpl">
@verbatim
{{# var map={1:'在线执行',2:'Win客户端',3:'Linux客户端'}; var cls={1:'layui-bg-green',2:'layui-bg-blue',3:'layui-bg-orange'}; }}
<span class="layui-badge {{ cls[d.run_mode] }}">{{ map[d.run_mode] }}</span>
@endverbatim
</script>

<!-- 行工具栏模板 -->
<script type="text/html" id="toolbarTpl">
@verbatim
<a class="layui-btn layui-btn-xs" lay-event="detail">详情</a>
<a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="delete">删除</a>
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
    // 全局AJAX设置：CSRF令牌 + 登录超时自动跳转
    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: {
            401: function(){
                layer.msg('登录已过期，请重新登录', {icon:2,time:1500}, function(){
                    top.location.href='/admin/login';
                });
            }
        }
    });

    layui.use(['table', 'layer', 'laydate', 'form'], function(){
        var table = layui.table;
        var layer = layui.layer;
        var form = layui.form;
        var laydate = layui.laydate;

        // 渲染下拉框
        form.render();

        // 日期范围选择器
        laydate.render({ elem: '#startDate', type: 'date' });
        laydate.render({ elem: '#endDate', type: 'date' });

        // 当前页码（用于刷新当前页）
        var currentPage = 1;

        // 加载日志列表数据
        function loadData(page){
            currentPage = page || 1;
            var params = {
                page: currentPage,
                page_size: 20,
                flow_id: $('#searchFlowId').val(),
                status: $('#searchStatus').val(),
                run_mode: $('#searchRunMode').val(),
                start_date: $('#startDate').val(),
                end_date: $('#endDate').val()
            };
            $.get('/admin/cmspro/flow/logs/list', params, function(res){
                if(res.code === 0){
                    table.render({
                        elem: '#logTable',
                        data: res.data.list,
                        cols: [[
                            {field:'id', title:'ID', width:70},
                            {field:'flow', title:'流程名称', minWidth:150, templet: function(d){ return d.flow ? d.flow.name : '-'; }},
                            {field:'run_mode', title:'运行模式', width:120, templet: '#runModeTpl'},
                            {field:'status', title:'状态', width:90, templet: '#statusTpl'},
                            {field:'duration', title:'耗时', width:100, templet: function(d){ return (d.duration||0) + ' ms'; }},
                            {field:'start_at', title:'开始时间', width:170},
                            {field:'end_at', title:'结束时间', width:170},
                            {title:'操作', width:150, toolbar: '#toolbarTpl', fixed:'right'}
                        ]],
                        page: {
                            count: res.data.total,
                            curr: res.data.page,
                            limit: res.data.page_size
                        }
                    });
                } else {
                    layer.msg(res.message || res.msg || '加载失败', {icon:2});
                }
            });
        }

        // 查询按钮
        $('#btnSearch').click(function(){
            loadData(1);
        });

        // 清空全部日志
        $('#btnClear').click(function(){
            layer.confirm('确认清空全部日志？', {icon:3, title:'确认操作'}, function(index){
                $.post('/admin/cmspro/flow/logs/clear', function(res){
                    layer.msg(res.message || res.msg || '清空成功', {icon: res.code===0?1:2});
                    if(res.code === 0){
                        loadData(1);
                    }
                });
                layer.close(index);
            });
        });

        // 行工具栏事件：详情 / 删除
        table.on('tool(logTable)', function(obj){
            var data = obj.data;
            if(obj.event === 'detail'){
                // 查看日志详情
                $.get('/admin/cmspro/flow/logs/detail', {id: data.id}, function(res){
                    if(res.code === 0){
                        var d = res.data;
                        var modeMap = {1:'在线执行', 2:'Win客户端', 3:'Linux客户端'};
                        var statusHtml = d.status === 1
                            ? '<span class="layui-badge layui-bg-green">成功</span>'
                            : (d.status === 2
                                ? '<span class="layui-badge layui-bg-blue">执行中</span>'
                                : '<span class="layui-badge layui-bg-red">失败</span>');
                        var html = '<div style="padding:15px;">'
                            + '<table class="layui-table" lay-size="sm" style="margin:0;">'
                            + '<tr><td style="width:120px;">流程名称</td><td>' + (d.flow ? d.flow.name : '-') + '</td></tr>'
                            + '<tr><td>运行模式</td><td>' + (modeMap[d.run_mode] || '-') + '</td></tr>'
                            + '<tr><td>状态</td><td>' + statusHtml + '</td></tr>'
                            + '<tr><td>开始时间</td><td>' + (d.start_at || '-') + '</td></tr>'
                            + '<tr><td>结束时间</td><td>' + (d.end_at || '-') + '</td></tr>'
                            + '<tr><td>耗时</td><td>' + (d.duration || 0) + ' ms</td></tr>'
                            + '<tr><td>输出</td><td><pre style="max-height:200px;overflow:auto;background:#f5f5f5;padding:8px;margin:0;border-radius:2px;">' + escapeHtml(d.output || '无') + '</pre></td></tr>'
                            + '<tr><td>错误信息</td><td><pre style="max-height:200px;overflow:auto;background:#fff2f0;color:#c00;padding:8px;margin:0;border-radius:2px;">' + escapeHtml(d.error || '无') + '</pre></td></tr>'
                            + '</table>'
                            + '</div>';
                        layer.open({
                            type: 1,
                            title: '执行日志详情 #' + d.id,
                            area: ['720px', '560px'],
                            maxmin: true,
                            content: html
                        });
                    } else {
                        layer.msg(res.message || res.msg || '加载失败', {icon:2});
                    }
                });
            } else if(obj.event === 'delete'){
                // 删除单条日志
                layer.confirm('确认删除该日志记录？', {icon:3, title:'确认删除'}, function(index){
                    $.post('/admin/cmspro/flow/logs/delete', {id: data.id}, function(res){
                        layer.msg(res.message || res.msg || '删除成功', {icon: res.code===0?1:2});
                        if(res.code === 0){
                            loadData(currentPage);
                        }
                    });
                    layer.close(index);
                });
            }
        });

        // 分页事件
        table.on('page(logTable)', function(obj){
            loadData(obj.curr);
        });

        // HTML 转义，防止详情中输出内容破坏页面
        function escapeHtml(str){
            if(str === null || str === undefined) return '';
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        // 初始加载第一页
        loadData(1);
    });
</script>
</body>
</html>
