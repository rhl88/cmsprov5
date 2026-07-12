<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>博主管理</title>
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
            <form class="layui-form" lay-filter="bloggerFilter">
                <div class="layui-form-item layui-inline-group">
                    <div class="layui-inline">
                        <label class="layui-form-label">平台</label>
                        <div class="layui-input-inline" style="width:120px;">
                            <select name="platform">
                                <option value="">全部</option>
                                <option value="douyin">抖音</option>
                                <option value="kuaishou">快手</option>
                                <option value="bilibili">B站</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">昵称</label>
                        <div class="layui-input-inline" style="width:160px;">
                            <input type="text" name="nickname" placeholder="博主昵称" class="layui-input">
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
            <table id="blogger-table" lay-filter="blogger-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="blogger-toolbar">
    <button class="layui-btn layui-btn-sm" lay-event="add"><i class="fa fa-plus"></i> 新增博主</button>
</script>

<script type="text/html" id="blogger-platform-tpl">
@verbatim
{{# if(d.platform == 'douyin'){ }}<span class="layui-badge layui-bg-blue">抖音</span>{{# } }}
{{# if(d.platform == 'kuaishou'){ }}<span class="layui-badge layui-bg-orange">快手</span>{{# } }}
{{# if(d.platform == 'bilibili'){ }}<span class="layui-badge layui-bg-pink">B站</span>{{# } }}
@endverbatim
</script>

<script type="text/html" id="blogger-status-tpl">
@verbatim
<input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="启用|禁用" lay-filter="blogger-status" {{ d.status == 1 ? 'checked' : '' }} />
@endverbatim
</script>

<script type="text/html" id="blogger-bar">
@verbatim
<a class="layui-btn layui-btn-xs" lay-event="edit">编辑</a>
<a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="crawl">采集</a>
<a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="del">删除</a>
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery', 'layer'], function(){
    var table = layui.table, form = layui.form, $ = layui.jquery, layer = layui.layer;
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    table.render({
        elem: '#blogger-table',
        url: '/api/admin/cmspro/videoanalysis/bloggers',
        page: { layout: ['count','prev','page','next','limit'], groups: 5, limit: 15, limits: [10,15,30,50] },
        cols: [[
            { title: 'ID', field: 'id', align: 'center', width: 70, sort: true },
            { title: '昵称', field: 'nickname', minWidth: 120 },
            { title: '平台', field: 'platform', align: 'center', width: 100, templet: '#blogger-platform-tpl' },
            { title: '粉丝数', field: 'fans_count', align: 'center', width: 100 },
            { title: '视频数', field: 'video_count', align: 'center', width: 90 },
            { title: '最后采集时间', field: 'last_crawled_at', align: 'center', width: 170 },
            { title: '状态', field: 'status', align: 'center', width: 110, templet: '#blogger-status-tpl' },
            { title: '操作', toolbar: '#blogger-bar', align: 'center', width: 200, fixed: 'right' }
        ]],
        skin: false,
        toolbar: '#blogger-toolbar',
        defaultToolbar: [{ title:'刷新', layEvent:'refresh', icon:'layui-icon-refresh' }, 'filter', 'print', 'exports'],
        parseData: function(res) {
            return { code: res.code === 0 ? 0 : 1, msg: res.message || '', count: res.count || 0, data: res.data || [] };
        }
    });

    // 搜索
    form.on('submit(btnSearch)', function(data) {
        table.reload('blogger-table', { where: data.field, page: {curr:1} });
        return false;
    });

    // 工具栏事件
    table.on('toolbar(blogger-table)', function(obj) {
        if (obj.event === 'add') {
            openAddForm();
        } else if (obj.event === 'refresh') {
            table.reload('blogger-table');
        }
    });

    // 行操作事件
    table.on('tool(blogger-table)', function(obj) {
        if (obj.event === 'edit') {
            openEditForm(obj.data);
        } else if (obj.event === 'crawl') {
            triggerCrawl(obj.data);
        } else if (obj.event === 'del') {
            deleteBlogger(obj.data);
        }
    });

    // 状态切换
    form.on('switch(blogger-status)', function(obj) {
        $.ajax({
            url: '/api/admin/cmspro/videoanalysis/bloggers/' + this.value,
            type: 'PUT',
            contentType: 'application/json',
            data: JSON.stringify({ status: obj.elem.checked ? 1 : 0 }),
            success: function(res) {
                if (res.code === 0) { layer.msg('状态更新成功', {icon:1}); }
                else { layer.msg(res.message, {icon:2}); $(obj.elem).prop('checked', !obj.elem.checked); form.render(); }
            }
        });
    });

    // 新增博主弹出层
    function openAddForm() {
        var html = '<form class="layui-form" style="padding:20px;" id="bloggerAddForm" lay-filter="bloggerAddForm">';
        html += '<div class="layui-form-item"><label class="layui-form-label">博主URL</label><div class="layui-input-block"><input type="text" name="url" required lay-verify="required" lay-reqtext="请输入博主主页URL" class="layui-input" placeholder="请输入博主主页链接"></div></div>';
        html += '<div class="layui-form-item"><label class="layui-form-label">平台</label><div class="layui-input-block"><select name="platform" lay-verify="required" lay-reqtext="请选择平台"><option value="">请选择平台</option><option value="douyin">抖音</option><option value="kuaishou">快手</option><option value="bilibili">B站</option></select></div></div>';
        html += '<div class="layui-form-item"><div class="layui-input-block"><button type="button" class="layui-btn" id="saveAddBtn">保存</button><button type="reset" class="layui-btn layui-btn-primary">重置</button></div></div>';
        html += '</form>';

        layer.open({
            type: 1, title: '新增博主', area: ['500px', '280px'], content: html,
            success: function(layero, index) {
                form.render();
                layero.find('#saveAddBtn').on('click', function(){
                    var url = layero.find('input[name="url"]').val();
                    var platform = layero.find('select[name="platform"]').val();
                    if (!url) { layer.msg('请输入博主URL', {icon:0}); return; }
                    if (!platform) { layer.msg('请选择平台', {icon:0}); return; }
                    $.ajax({
                        url: '/api/admin/cmspro/videoanalysis/bloggers',
                        type: 'POST',
                        contentType: 'application/json',
                        data: JSON.stringify({ blogger_url: url, platform: platform }),
                        dataType: 'json',
                        success: function(res) {
                            if (res.code === 0) { layer.msg('新增成功', {icon:1}, function(){ layer.close(index); table.reload('blogger-table'); }); }
                            else { layer.msg(res.message, {icon:2}); }
                        }
                    });
                });
            }
        });
    }

    // 编辑博主弹出层
    function openEditForm(data) {
        var html = '<form class="layui-form" style="padding:20px;" id="bloggerEditForm" lay-filter="bloggerEditForm">';
        html += '<input type="hidden" name="id" value="' + data.id + '">';
        html += '<div class="layui-form-item"><label class="layui-form-label">昵称</label><div class="layui-input-block"><input type="text" name="nickname" class="layui-input" placeholder="博主昵称"></div></div>';
        html += '<div class="layui-form-item"><label class="layui-form-label">状态</label><div class="layui-input-block"><select name="status"><option value="1">启用</option><option value="0">禁用</option></select></div></div>';
        html += '<div class="layui-form-item"><div class="layui-input-block"><button type="button" class="layui-btn" id="saveEditBtn">保存</button></div></div>';
        html += '</form>';

        layer.open({
            type: 1, title: '编辑博主', area: ['500px', '260px'], content: html,
            success: function(layero, index) {
                form.render();
                // 填充当前数据
                layero.find('input[name="nickname"]').val(data.nickname || '');
                layero.find('select[name="status"]').val(data.status !== undefined ? data.status : '1');
                form.render('select');

                layero.find('#saveEditBtn').on('click', function(){
                    var nickname = layero.find('input[name="nickname"]').val();
                    var status = layero.find('select[name="status"]').val();
                    $.ajax({
                        url: '/api/admin/cmspro/videoanalysis/bloggers/' + data.id,
                        type: 'PUT',
                        contentType: 'application/json',
                        data: JSON.stringify({ nickname: nickname, status: parseInt(status) }),
                        dataType: 'json',
                        success: function(res) {
                            if (res.code === 0) { layer.msg('保存成功', {icon:1}, function(){ layer.close(index); table.reload('blogger-table'); }); }
                            else { layer.msg(res.message, {icon:2}); }
                        }
                    });
                });
            }
        });
    }

    // 采集博主视频
    function triggerCrawl(data) {
        var loadIdx = layer.load(1, {shade:[0.3,'#000']});
        $.ajax({
            url: '/api/admin/cmspro/videoanalysis/bloggers/' + data.id + '/crawl',
            type: 'POST',
            dataType: 'json',
            success: function(res) {
                layer.close(loadIdx);
                if (res.code === 0) {
                    layer.msg('采集任务已触发', {icon:1}, function(){ table.reload('blogger-table'); });
                } else {
                    layer.msg(res.message || '采集失败', {icon:2});
                }
            },
            error: function() {
                layer.close(loadIdx);
                layer.msg('请求失败', {icon:2});
            }
        });
    }

    // 删除博主
    function deleteBlogger(data) {
        layer.confirm('确定删除此博主？删除后关联的视频数据也将清除。', {icon:3}, function(idx) {
            layer.close(idx);
            $.ajax({
                url: '/api/admin/cmspro/videoanalysis/bloggers/' + data.id,
                type: 'DELETE',
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0) { layer.msg('删除成功', {icon:1}, function(){ table.reload('blogger-table'); }); }
                    else { layer.msg(res.message, {icon:2}); }
                }
            });
        });
    }
});
</script>
</body>
</html>
