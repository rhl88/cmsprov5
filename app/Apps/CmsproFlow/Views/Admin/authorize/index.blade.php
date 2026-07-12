<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>用户授权管理</title>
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
            <form class="layui-form" lay-filter="authorizeFilter">
                <div class="layui-form-item layui-inline-group">
                    <div class="layui-inline">
                        <label class="layui-form-label">关键字</label>
                        <div class="layui-input-inline" style="width:200px;">
                            <input type="text" name="keyword" placeholder="密钥/Win机器码/Linux机器码" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">状态</label>
                        <div class="layui-input-inline" style="width:120px;">
                            <select name="status">
                                <option value="">全部</option>
                                <option value="1">启用</option>
                                <option value="0">禁用</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <button class="layui-btn layui-btn-sm" lay-submit lay-filter="btnSearch"><i class="fa fa-search"></i> 查询</button>
                        <button type="reset" class="layui-btn layui-btn-sm layui-btn-primary"><i class="fa fa-refresh"></i> 重置</button>
                    </div>
                </div>
            </form>
            <div style="margin-bottom:10px;">
                <button class="layui-btn layui-btn-sm" id="btnAdd"><i class="fa fa-plus"></i> 新增授权</button>
            </div>
            <table id="authorizeTable" lay-filter="authorizeTable"></table>
        </div>
    </div>
</div>

<!-- 行操作按钮模板 -->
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
layui.use(['table', 'form', 'jquery', 'layer'], function(){
    var table = layui.table,
        form = layui.form,
        $ = layui.jquery,
        layer = layui.layer;

    // 统一 AJAX 配置：CSRF 令牌 + 登录超时跳转
    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: {
            401: function(){
                layer.msg('登录已过期，请重新登录', {icon:2, time:1500}, function(){
                    top.location.href = '/admin/login';
                });
            }
        }
    });

    // 定义刷新表格函数，供弹窗子页面调用
    window.loadAuthorizeData = function(){
        table.reload('authorizeTable');
    };

    // 表格列定义
    var cols = [[
        { title: 'ID', field: 'id', align: 'center', width: 70, sort: true },
        { title: '用户ID', field: 'user_id', align: 'center', width: 100 },
        { title: '密钥', field: 'secret_key', minWidth: 280, templet: function(d){
            // 显示截断到前16位，title 显示完整密钥
            var k = d.secret_key || '';
            var display = k.length > 16 ? k.substring(0, 16) + '...' : k;
            return '<span title="' + k + '" style="font-family:monospace;cursor:help;word-break:break-all;">' + display + '</span>';
        }},
        { title: '等级', field: 'level', align: 'center', width: 80 },
        { title: '到期时间', field: 'end_time', align: 'center', width: 170, templet: function(d){
            // 空值表示永久有效；已过期显示红色
            if (!d.end_time) {
                return '<span style="color:#999;">永久有效</span>';
            }
            var nowTs = Date.now();
            var endTs = new Date(String(d.end_time).replace(/-/g, '/')).getTime();
            if (endTs < nowTs) {
                return '<span style="color:#FF5722;" title="已过期">' + d.end_time + '</span>';
            }
            return d.end_time;
        }},
        { title: 'Win机器码', field: 'win_machine', width: 160, templet: function(d){
            return d.win_machine ? d.win_machine : '<span style="color:#999;">-</span>';
        }},
        { title: 'Linux机器码', field: 'linux_machine', width: 160, templet: function(d){
            return d.linux_machine ? d.linux_machine : '<span style="color:#999;">-</span>';
        }},
        { title: '状态', field: 'status', align: 'center', width: 80, templet: function(d){
            return d.status === 1
                ? '<span class="layui-badge layui-bg-green">启用</span>'
                : '<span class="layui-badge layui-bg-gray">禁用</span>';
        }},
        { title: '创建时间', field: 'create_time', align: 'center', width: 170 },
        { title: '操作', toolbar: '#toolbarTpl', align: 'center', width: 200, fixed: 'right' }
    ]];

    // 渲染表格
    table.render({
        elem: '#authorizeTable',
        url: '/admin/cmspro/flow/authorizes/list',
        method: 'get',
        page: { layout: ['count', 'prev', 'page', 'next', 'limit'], groups: 5, limit: 20, limits: [10, 20, 30, 50, 100] },
        cols: cols,
        skin: false,
        defaultToolbar: [{ title: '刷新', layEvent: 'refresh', icon: 'layui-icon-refresh' }, 'filter', 'print', 'exports'],
        // 后端使用 page_size 作为分页参数名
        request: { pageName: 'page', limitName: 'page_size' },
        // 适配后端响应结构：data.list / data.total
        parseData: function(res){
            return {
                code: res.code === 0 ? 0 : 1,
                msg: res.message || '',
                count: res.data ? res.data.total : 0,
                data: res.data ? res.data.list : []
            };
        }
    });

    // 查询提交
    form.on('submit(btnSearch)', function(data){
        table.reload('authorizeTable', { where: data.field, page: { curr: 1 } });
        return false;
    });

    // 新增授权
    $('#btnAdd').click(function(){
        layer.open({
            type: 2,
            title: '新增授权',
            shade: 0.1,
            area: ['600px', '560px'],
            content: '/admin/cmspro/flow/authorizes/form?id=0'
        });
    });

    // 表格行操作事件
    table.on('tool(authorizeTable)', function(obj){
        var data = obj.data;

        if (obj.event === 'toggle') {
            // 切换启用/禁用状态
            $.post('/admin/cmspro/flow/authorizes/toggle', { id: data.id }, function(res){
                if (res.code === 0) {
                    layer.msg(res.message, { icon: 1, time: 1000 });
                    loadAuthorizeData();
                } else {
                    layer.msg(res.message, { icon: 2 });
                }
            });
        } else if (obj.event === 'edit') {
            // 编辑授权
            layer.open({
                type: 2,
                title: '编辑授权',
                shade: 0.1,
                area: ['600px', '560px'],
                content: '/admin/cmspro/flow/authorizes/form?id=' + data.id
            });
        } else if (obj.event === 'delete') {
            // 删除授权
            layer.confirm('确定删除此授权记录？删除后不可恢复。', { icon: 3, title: '提示' }, function(idx){
                layer.close(idx);
                $.post('/admin/cmspro/flow/authorizes/delete', { id: data.id }, function(res){
                    if (res.code === 0) {
                        layer.msg('删除成功', { icon: 1, time: 1000 });
                        loadAuthorizeData();
                    } else {
                        layer.msg(res.message, { icon: 2 });
                    }
                });
            });
        }
    });

    // 顶部工具栏事件（刷新）
    table.on('toolbar(authorizeTable)', function(obj){
        if (obj.event === 'refresh') {
            loadAuthorizeData();
        }
    });
});
</script>
</body>
</html>
