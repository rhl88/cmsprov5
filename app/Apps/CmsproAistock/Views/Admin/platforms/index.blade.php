<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>采集平台管理</title>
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
            <form class="layui-form" lay-filter="platformFilter">
                <div class="layui-form-item layui-inline-group">
                    <div class="layui-inline">
                        <label class="layui-form-label">平台名称</label>
                        <div class="layui-input-inline" style="width:160px;">
                            <input type="text" name="name" placeholder="平台名称" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">编码</label>
                        <div class="layui-input-inline" style="width:140px;">
                            <input type="text" name="code" placeholder="平台编码" class="layui-input">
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
            <table id="platform-table" lay-filter="platform-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="platform-toolbar">
    <button class="layui-btn layui-btn-sm" lay-event="add"><i class="fa fa-plus"></i> 新增平台</button>
    <button class="layui-btn layui-btn-sm layui-btn-danger" lay-event="batchDel"><i class="fa fa-trash"></i> 批量删除</button>
</script>

<script type="text/html" id="platform-type-tpl">
@verbatim
{{# if(d.type == 1){ }}<span class="layui-badge layui-bg-blue">财经API</span>{{# } }}
{{# if(d.type == 2){ }}<span class="layui-badge layui-bg-orange">社交媒体</span>{{# } }}
{{# if(d.type == 3){ }}<span class="layui-badge layui-bg-green">新闻资讯</span>{{# } }}
{{# if(d.type == 4){ }}<span class="layui-badge layui-bg-gray">其他</span>{{# } }}
@endverbatim
</script>

<script type="text/html" id="platform-status-tpl">
@verbatim
{{# if(d.status == 1){ }}
<input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="启用|禁用" lay-filter="platform-status" {{ d.status == 1 ? 'checked' : '' }} />
{{# } else { }}
<input type="checkbox" name="status" value="{{ d.id }}" lay-skin="switch" lay-text="启用|禁用" lay-filter="platform-status" {{ d.status == 1 ? 'checked' : '' }} />
{{# } }}
@endverbatim
</script>

<script type="text/html" id="platform-bar">
@verbatim
<a class="layui-btn layui-btn-xs" lay-event="edit">编辑</a>
<a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="test">测试</a>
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
        elem: '#platform-table',
        url: '/api/admin/cmspro/aistock/platforms',
        page: { layout: ['count','prev','page','next','limit'], groups: 5, limit: 15, limits: [10,15,30,50] },
        cols: [[
            { type: 'checkbox', width: 50, align: 'center' },
            { title: 'ID', field: 'id', align: 'center', width: 70, sort: true },
            { title: '平台名称', field: 'name', minWidth: 120 },
            { title: '编码', field: 'code', width: 120 },
            { title: '类型', field: 'type', align: 'center', width: 100, templet: '#platform-type-tpl' },
            { title: 'API地址', field: 'api_url', minWidth: 200 },
            { title: '采集频率(分)', field: 'crawl_interval', align: 'center', width: 110 },
            { title: '最后采集', field: 'last_crawled_at', align: 'center', width: 170 },
            { title: '状态', field: 'status', align: 'center', width: 110, templet: '#platform-status-tpl' },
            { title: '操作', toolbar: '#platform-bar', align: 'center', width: 180, fixed: 'right' }
        ]],
        skin: false,
        toolbar: '#platform-toolbar',
        defaultToolbar: [{ title:'刷新', layEvent:'refresh', icon:'layui-icon-refresh' }, 'filter', 'print', 'exports'],
        parseData: function(res) {
            return { code: res.code === 0 ? 0 : 1, msg: res.message || '', count: res.count || 0, data: res.data || [] };
        }
    });

    form.on('submit(btnSearch)', function(data) {
        table.reload('platform-table', { where: data.field, page: {curr:1} });
        return false;
    });

    table.on('toolbar(platform-table)', function(obj) {
        if (obj.event === 'add') {
            openForm('新增采集平台', '');
        } else if (obj.event === 'refresh') {
            table.reload('platform-table');
        } else if (obj.event === 'batchDel') {
            var checkStatus = table.checkStatus('platform-table');
            if (checkStatus.data.length === 0) {
                layer.msg('请先选择要删除的平台', {icon: 0});
                return;
            }
            var ids = checkStatus.data.map(function(row) { return row.id; });
            layer.confirm('确定删除选中的 ' + ids.length + ' 个平台？', {icon: 3}, function(idx) {
                layer.close(idx);
                var loadIdx = layer.load(1, {shade:[0.3,'#000']});
                $.ajax({
                    url: '/api/admin/cmspro/aistock/platforms/batch-destroy',
                    type: 'POST',
                    contentType: 'application/json',
                    data: JSON.stringify({ ids: ids }),
                    dataType: 'json',
                    success: function(res) {
                        layer.close(loadIdx);
                        if (res.code === 0) {
                            layer.msg(res.message, {icon: 1}, function() { table.reload('platform-table'); });
                        } else {
                            layer.msg(res.message, {icon: 2});
                        }
                    },
                    error: function() {
                        layer.close(loadIdx);
                        layer.msg('批量删除请求失败', {icon: 2});
                    }
                });
            });
        }
    });

    table.on('tool(platform-table)', function(obj) {
        if (obj.event === 'edit') {
            openForm('编辑采集平台', obj.data.id);
        } else if (obj.event === 'test') {
            var loadIdx = layer.load();
            $.ajax({
                url: '/api/admin/cmspro/aistock/platforms/' + obj.data.id + '/test',
                type: 'POST',
                dataType: 'json',
                success: function(res) {
                    layer.close(loadIdx);
                    layer.msg(res.message, { icon: res.code === 0 ? 1 : 2 });
                },
                error: function() { layer.close(loadIdx); layer.msg('请求失败', {icon:2}); }
            });
        } else if (obj.event === 'del') {
            layer.confirm('确定删除此平台？', {icon:3}, function(idx) {
                layer.close(idx);
                $.ajax({
                    url: '/api/admin/cmspro/aistock/platforms/' + obj.data.id,
                    type: 'DELETE',
                    dataType: 'json',
                    success: function(res) {
                        if (res.code === 0) { layer.msg('删除成功', {icon:1}, function(){ table.reload('platform-table'); }); }
                        else { layer.msg(res.message, {icon:2}); }
                    }
                });
            });
        }
    });

    form.on('switch(platform-status)', function(obj) {
        $.ajax({
            url: '/api/admin/cmspro/aistock/platforms/' + this.value,
            type: 'PUT',
            contentType: 'application/json',
            data: JSON.stringify({ status: obj.elem.checked ? 1 : 0 }),
            success: function(res) {
                if (res.code === 0) { layer.msg('状态更新成功', {icon:1}); }
                else { layer.msg(res.message, {icon:2}); $(obj.elem).prop('checked', !obj.elem.checked); form.render(); }
            }
        });
    });

    function openForm(title, id) {
        var html = '<form class="layui-form" style="padding:20px;" id="platformForm" lay-filter="platformForm">';
        html += '<input type="hidden" name="id" value="' + id + '">';
        html += '<div class="layui-form-item"><label class="layui-form-label">平台名称</label><div class="layui-input-block"><input type="text" name="name" required class="layui-input" placeholder="如：东方财富"></div></div>';
        html += '<div class="layui-form-item"><label class="layui-form-label">平台编码</label><div class="layui-input-block"><input type="text" name="code" required class="layui-input" placeholder="如：eastmoney"></div></div>';
        html += '<div class="layui-form-item"><label class="layui-form-label">平台类型</label><div class="layui-input-block"><select name="type"><option value="1">财经API</option><option value="2">社交媒体</option><option value="3">新闻资讯</option><option value="4">其他</option></select></div></div>';
        html += '<div class="layui-form-item"><label class="layui-form-label">API地址</label><div class="layui-input-block"><input type="text" name="api_url" class="layui-input" placeholder="https://..."></div></div>';
        html += '<div class="layui-form-item"><label class="layui-form-label">请求方法</label><div class="layui-input-block"><select name="api_method"><option value="GET">GET</option><option value="POST">POST</option></select></div></div>';
        html += '<div class="layui-form-item" style="margin-bottom:5px;"><label class="layui-form-label">请求头JSON</label><div class="layui-input-block"><textarea name="api_headers" class="layui-textarea" style="height:60px;" placeholder=\'{"Authorization":"Bearer xxx"}\'></textarea></div></div>';
        html += '<div class="layui-form-item" style="margin-bottom:5px;"><label class="layui-form-label">请求参数JSON</label><div class="layui-input-block"><textarea name="api_params" class="layui-textarea" style="height:60px;" placeholder=\'{"keyword":"{keyword}"}\'></textarea></div></div>';
        html += '<div class="layui-form-item" style="margin-bottom:5px;"><label class="layui-form-label">解析规则JSON</label><div class="layui-input-block"><textarea name="parse_rule" class="layui-textarea" style="height:80px;" placeholder=\'先粘贴API返回的JSON数据，点击下方"AI生成"自动解析，或手动填写 {"data_path":"data.list","fields":{"title":"title","content":"content"}}\'></textarea></div></div>';
        html += '<div class="layui-form-item"><label class="layui-form-label"></label><div class="layui-input-block"><button type="button" class="layui-btn layui-btn-warm layui-btn-sm" id="aiGenConfigBtn"><i class="fa fa-magic"></i> AI生成</button><span class="layui-word-aux" style="margin-left:10px;">先在上方粘贴API返回的JSON数据，点击AI生成解析规则</span></div></div>';
        html += '<div class="layui-form-item"><label class="layui-form-label">采集频率(分)</label><div class="layui-input-inline" style="width:120px;"><input type="number" name="crawl_interval" required value="30" class="layui-input"></div><div class="layui-form-mid layui-word-aux">分钟</div></div>';
        html += '<div class="layui-form-item"><div class="layui-input-block"><button type="button" class="layui-btn" id="savePlatformBtn">保存</button><button type="reset" class="layui-btn layui-btn-primary">重置</button></div></div>';
        html += '</form>';

        layer.open({
            type: 1, title: title, area: ['700px', '650px'], content: html,
            success: function(layero, index) {
                form.render();
                if (id) {
                    $.get('/api/admin/cmspro/aistock/platforms/' + id, function(res) {
                        if (res.code === 0 && res.data) {
                            var d = res.data;
                            layero.find('input[name="name"]').val(d.name || '');
                            layero.find('input[name="code"]').val(d.code || '');
                            layero.find('select[name="type"]').val(d.type || '1');
                            layero.find('input[name="api_url"]').val(d.api_url || '');
                            layero.find('select[name="api_method"]').val(d.api_method || 'GET');
                            layero.find('textarea[name="api_headers"]').val(d.api_headers || '');
                            layero.find('textarea[name="api_params"]').val(d.api_params || '');
                            layero.find('textarea[name="parse_rule"]').val(d.parse_rule || '');
                            layero.find('input[name="crawl_interval"]').val(d.crawl_interval || 30);
                            form.render('select');
                        }
                    });
                }
                // AI生成解析规则
                layero.find('#aiGenConfigBtn').on('click', function(){
                    var sampleJson = layero.find('textarea[name="parse_rule"]').val();
                    if (!sampleJson || sampleJson.trim() === '') { layer.msg('请先在"解析规则JSON"中粘贴API返回的JSON数据', {icon:0}); return; }
                    // 校验是否为有效JSON
                    try { JSON.parse(sampleJson); } catch(e) { layer.msg('粘贴的内容不是有效的JSON格式', {icon:0}); return; }
                    var loadIdx = layer.load(1, {shade:[0.3,'#000']});
                    $.ajax({
                        url: '/api/admin/cmspro/aistock/platforms/ai-generate-config',
                        type: 'POST',
                        contentType: 'application/json',
                        data: JSON.stringify({ sample_json: sampleJson }),
                        dataType: 'json',
                        success: function(res) {
                            layer.close(loadIdx);
                            if (res.code === 0 && res.data) {
                                layero.find('textarea[name="parse_rule"]').val(JSON.stringify(res.data, null, 2));
                                layer.msg('解析规则生成成功', {icon:1});
                            } else {
                                layer.msg(res.message || 'AI解析失败', {icon:2});
                            }
                        },
                        error: function() { layer.close(loadIdx); layer.msg('AI解析请求失败', {icon:2}); }
                    });
                });
                layero.find('#savePlatformBtn').on('click', function(){
                    var formData = layero.find('#platformForm').serialize();
                    var formId = layero.find('input[name="id"]').val();
                    var url = '/api/admin/cmspro/aistock/platforms';
                    var method = 'POST';
                    if (formId) {
                        url = '/api/admin/cmspro/aistock/platforms/' + formId;
                        method = 'PUT';
                    }
                    $.ajax({
                        url: url, type: method, data: formData, dataType: 'json',
                        success: function(res) {
                            if (res.code === 0) { layer.msg('保存成功', {icon:1}, function(){ layer.close(index); table.reload('platform-table'); }); }
                            else { layer.msg(res.message, {icon:2}); }
                        }
                    });
                });
            }
        });
    }
});
</script>
</body>
</html>
