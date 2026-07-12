<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>工作流 - 节点应用库</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-body">
            <div class="layui-form" style="margin-bottom:10px;">
                <div class="layui-inline"><input type="text" id="searchName" placeholder="名称" class="layui-input" style="width:160px;"></div>
                <div class="layui-inline">
                    <select id="searchClassId">
                        <option value="">全部分类</option>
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
                <button type="button" class="layui-btn layui-btn-sm layui-btn-normal" id="btnAdd"><i class="fa fa-plus"></i> 新建节点</button>
            </div>
            <table id="nodeAppTable" lay-filter="nodeAppTable"></table>
        </div>
    </div>
</div>

<script type="text/html" id="portTypeTpl">
@verbatim
{{# var map={in:'仅输入',out:'仅输出',all:'输入输出'}; }}
<span class="layui-badge layui-bg-blue">{{ map[d.port_type] || d.port_type }}</span>
@endverbatim
</script>

<script type="text/html" id="iconTpl">
@verbatim
{{# if(d.icon){ }}
<i class="{{ d.icon }}" style="font-size:18px;color:#1e9fff;"></i>
{{# } else { }}
<span style="color:#999;">-</span>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="handlerTpl">
@verbatim
{{#
  var handlerList = d.handler;
  if(typeof handlerList === 'string'){ try{ handlerList = JSON.parse(handlerList); }catch(e){ handlerList=[]; } }
  if(!Array.isArray(handlerList)){ handlerList=[]; }
  var badgeMap = { 'online': 'layui-bg-green', 'windows': 'layui-bg-blue', 'linux': 'layui-bg-orange' };
  var labelMap = { 'online': '在线', 'windows': 'Win', 'linux': 'Linux' };
}}
{{# if(handlerList.length > 0){ }}
{{#  for(var i=0;i<handlerList.length;i++){ }}
{{#   var h=handlerList[i]; }}
<span class="layui-badge {{ badgeMap[h] || 'layui-bg-gray' }}">{{ labelMap[h] || h }}</span>
{{#  } }}
{{# } else { }}
<span class="layui-badge layui-bg-gray">仅桌面端</span>
{{# } }}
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
{{# if(d.status === 1){ }}
<a class="layui-btn layui-btn-xs layui-btn-warm" lay-event="toggle">禁用</a>
{{# } else { }}
<a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="toggle">启用</a>
{{# } }}
<a class="layui-btn layui-btn-xs" lay-event="edit">编辑</a>
<a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="delete">删除</a>
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'layer', 'jquery'], function () {
    var table = layui.table, form = layui.form, layer = layui.layer, $ = layui.jquery;

    // 全局 AJAX 配置：CSRF 令牌 + 登录超时跳转
    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: {
            401: function () {
                layer.msg('登录已过期，请重新登录', { icon: 2, time: 1500 }, function () {
                    top.location.href = '/admin/login';
                });
            }
        }
    });

    form.render('select');

    // 加载分类筛选下拉（子分类缩进显示）
    $.get('/admin/cmspro/flow/node-apps/classes', function (res) {
        if (res.code === 0) {
            var opts = '<option value="">全部分类</option>';
            $.each(res.data, function (i, c) {
                var prefix = c.parent_id > 0 ? '　└ ' : '';
                opts += '<option value="' + c.id + '">' + prefix + c.name + '</option>';
            });
            $('#searchClassId').html(opts);
            form.render('select');
        }
    });

    // 表格渲染（采用 url 模式，配合 parseData 适配接口响应结构，table.reload 可原生刷新）
    table.render({
        elem: '#nodeAppTable',
        url: '/admin/cmspro/flow/node-apps/list',
        method: 'get',
        page: true,
        limit: 20,
        limits: [20, 50, 100],
        parseData: function (res) {
            return {
                code: res.code,
                msg: res.message,
                count: res.data ? res.data.total : 0,
                data: res.data ? res.data.list : []
            };
        },
        cols: [[
            { field: 'id', title: 'ID', width: 70 },
            { field: 'icon', title: '图标', width: 80, align: 'center', templet: '#iconTpl' },
            { field: 'name', title: '名称', minWidth: 120 },
            { field: 'alias', title: '别名', width: 140 },
            { field: 'class_id', title: '分类', width: 120, templet: function (d) { return d.class ? d.class.name : '<span style="color:#999;">-</span>'; } },
            { field: 'port_type', title: '端口类型', width: 100, templet: '#portTypeTpl' },
            { field: 'handler', title: '处理器', width: 160, templet: '#handlerTpl' },
            { field: 'status', title: '状态', width: 80, templet: '#statusTpl' },
            { field: 'sort', title: '排序', width: 80 },
            { title: '操作', width: 200, align: 'center', toolbar: '#toolbarTpl' }
        ]]
    });

    // 行操作
    table.on('tool(nodeAppTable)', function (obj) {
        var d = obj.data;
        if (obj.event === 'edit') {
            goForm(d.id);
        } else if (obj.event === 'toggle') {
            $.post('/admin/cmspro/flow/node-apps/toggle', { id: d.id }, function (res) {
                layer.msg(res.message, { icon: res.code === 0 ? 1 : 2, time: 1000 });
                if (res.code === 0) { table.reload('nodeAppTable'); }
            });
        } else if (obj.event === 'delete') {
            layer.confirm('确认删除该节点应用？', function (idx) {
                layer.close(idx);
                $.post('/admin/cmspro/flow/node-apps/delete', { id: d.id }, function (res) {
                    layer.msg(res.message, { icon: res.code === 0 ? 1 : 2, time: 1000 });
                    if (res.code === 0) { table.reload('nodeAppTable'); }
                });
            });
        }
    });

    // 打开表单弹窗
    function goForm(id) {
        layer.open({
            type: 2,
            title: id > 0 ? '编辑节点应用' : '新建节点应用',
            area: ['720px', '720px'],
            content: '/admin/cmspro/flow/node-apps/form?id=' + id
        });
    }

    // 查询
    $('#btnQuery').click(function () {
        table.reload('nodeAppTable', {
            where: {
                name: $('#searchName').val(),
                class_id: $('#searchClassId').val(),
                status: $('#searchStatus').val()
            },
            page: { curr: 1 }
        });
    });

    $('#btnAdd').click(function () { goForm(0); });
});
</script>
</body>
</html>
