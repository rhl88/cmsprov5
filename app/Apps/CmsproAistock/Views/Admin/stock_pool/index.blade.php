<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>个股池</title>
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
            <form class="layui-form" lay-filter="stockPoolFilter">
                <div class="layui-form-item layui-inline-group">
                    <div class="layui-inline">
                        <label class="layui-form-label">股票</label>
                        <div class="layui-input-inline" style="width:160px;">
                            <input type="text" name="keyword" placeholder="代码/名称" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">概念</label>
                        <div class="layui-input-inline" style="width:140px;">
                            <input type="text" name="concept" placeholder="概念方向" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">来源</label>
                        <div class="layui-input-inline" style="width:120px;">
                            <select name="source">
                                <option value="">全部</option>
                                <option value="ai">AI筛选</option>
                                <option value="manual">手动添加</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <button class="layui-btn layui-btn-sm" lay-submit lay-filter="btnSearch"><i class="fa fa-search"></i> 查询</button>
                        <button type="reset" class="layui-btn layui-btn-sm layui-btn-primary"><i class="fa fa-refresh"></i> 重置</button>
                        <button type="button" class="layui-btn layui-btn-sm layui-btn-normal" id="btnAdd"><i class="fa fa-plus"></i> 添加个股</button>
                        <button type="button" class="layui-btn layui-btn-sm layui-btn-warm" id="btnRefresh"><i class="fa fa-magic"></i> AI刷新</button>
                    </div>
                </div>
            </form>
            <table id="stockPool-table" lay-filter="stockPool-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="stockPool-source-tpl">
@verbatim
{{# if(d.source == 'ai'){ }}<span class="layui-badge layui-bg-blue">AI筛选</span>{{# } else { }}<span class="layui-badge layui-bg-green">手动添加</span>{{# } }}
@endverbatim
</script>

<script type="text/html" id="stockPool-monitoring-tpl">
@verbatim
{{# if(d.is_monitoring == 1){ }}
<input type="checkbox" name="is_monitoring" value="{{ d.id }}" lay-skin="switch" lay-text="监控|关闭" lay-filter="stockPool-monitoring" checked />
{{# } else { }}
<input type="checkbox" name="is_monitoring" value="{{ d.id }}" lay-skin="switch" lay-text="监控|关闭" lay-filter="stockPool-monitoring" />
{{# } }}
@endverbatim
</script>

<script type="text/html" id="stockPool-bar">
@verbatim
<a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="remove">移出</a>
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery', 'layer'], function(){
    var table = layui.table, form = layui.form, $ = layui.jquery, layer = layui.layer;
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    table.render({
        elem: '#stockPool-table',
        url: '/api/admin/cmspro/aistock/stock-pool',
        page: { layout: ['count','prev','page','next','limit'], groups: 5, limit: 15, limits: [10,15,30,50] },
        cols: [[
            { title: 'ID', field: 'id', align: 'center', width: 70, sort: true },
            { title: '股票代码', field: 'stock_code', width: 100 },
            { title: '股票名称', field: 'stock_name', width: 120 },
            { title: '概念', field: 'concept', width: 120 },
            { title: '热度', field: 'heat_score', align: 'center', width: 80, sort: true },
            { title: '来源', field: 'source', align: 'center', width: 100, templet: '#stockPool-source-tpl' },
            { title: 'AI推荐理由', field: 'ai_reason', minWidth: 200 },
            { title: '监控', field: 'is_monitoring', align: 'center', width: 110, templet: '#stockPool-monitoring-tpl' },
            { title: '入池日期', field: 'in_pool_date', align: 'center', width: 120 },
            { title: '操作', toolbar: '#stockPool-bar', align: 'center', width: 100, fixed: 'right' }
        ]],
        skin: false,
        defaultToolbar: [{ title:'刷新', layEvent:'refresh', icon:'layui-icon-refresh' }, 'filter', 'print', 'exports'],
        parseData: function(res) {
            return { code: res.code === 0 ? 0 : 1, msg: res.message || '', count: res.count || 0, data: res.data || [] };
        }
    });

    form.on('submit(btnSearch)', function(data) {
        table.reload('stockPool-table', { where: data.field, page: {curr:1} });
        return false;
    });

    $('#btnAdd').on('click', function() {
        var html = '<form class="layui-form" style="padding:20px;" id="addStockForm" lay-filter="addStockFilter">';
        html += '<div class="layui-form-item"><label class="layui-form-label">股票代码</label><div class="layui-input-block"><input type="text" name="stock_code" required lay-verify="required" class="layui-input" placeholder="如：000001"></div></div>';
        html += '<div class="layui-form-item"><label class="layui-form-label">股票名称</label><div class="layui-input-block"><input type="text" name="stock_name" required lay-verify="required" class="layui-input" placeholder="如：平安银行"></div></div>';
        html += '<div class="layui-form-item"><label class="layui-form-label">概念</label><div class="layui-input-block"><input type="text" name="concept" class="layui-input" placeholder="概念方向"></div></div>';
        html += '<div class="layui-form-item"><label class="layui-form-label">推荐理由</label><div class="layui-input-block"><textarea name="ai_reason" class="layui-textarea"></textarea></div></div>';
        html += '<div class="layui-form-item"><div class="layui-input-block"><button type="button" class="layui-btn" id="saveStockBtn">保存</button></div></div>';
        html += '</form>';

        layer.open({ type: 1, title: '添加个股', area: ['500px', '380px'], content: html, success: function(layero, index){
            form.render(null, 'addStockFilter');
            layero.find('#saveStockBtn').on('click', function(){
                var stockCode = layero.find('input[name="stock_code"]').val();
                var stockName = layero.find('input[name="stock_name"]').val();
                if (!stockCode || !stockName) {
                    layer.msg('请填写股票代码和名称', {icon:0});
                    return;
                }
                $.ajax({
                    url: '/api/admin/cmspro/aistock/stock-pool/add',
                    type: 'POST',
                    data: layero.find('#addStockForm').serialize(),
                    dataType: 'json',
                    success: function(res) {
                        if (res.code === 0) { layer.msg('添加成功', {icon:1}, function(){ layer.close(index); table.reload('stockPool-table'); }); }
                        else { layer.msg(res.message || '添加失败', {icon:2}); }
                    },
                    error: function(xhr) {
                        var res = xhr.responseJSON || {};
                        layer.msg(res.message || '请求失败', {icon:2});
                    }
                });
            });
        }});
    });

    $('#btnRefresh').on('click', function() {
        layer.confirm('确定AI刷新个股池？将根据最新热点重新筛选。', {icon:3}, function(idx) {
            layer.close(idx);
            var loadIdx = layer.load();
            $.ajax({
                url: '/api/admin/cmspro/aistock/stock-pool/refresh', type: 'POST', dataType: 'json',
                success: function(res) {
                    layer.close(loadIdx);
                    layer.msg(res.message, { icon: res.code === 0 ? 1 : 2 });
                    table.reload('stockPool-table');
                },
                error: function() { layer.close(loadIdx); layer.msg('请求失败', {icon:2}); }
            });
        });
    });

    table.on('tool(stockPool-table)', function(obj) {
        if (obj.event === 'remove') {
            layer.confirm('确定将此个股移出池？', {icon:3}, function(idx) {
                layer.close(idx);
                $.ajax({
                    url: '/api/admin/cmspro/aistock/stock-pool/' + obj.data.id, type: 'DELETE', dataType: 'json',
                    success: function(res) {
                        if (res.code === 0) { layer.msg('移出成功', {icon:1}, function(){ table.reload('stockPool-table'); }); }
                        else { layer.msg(res.message, {icon:2}); }
                    }
                });
            });
        }
    });

    form.on('switch(stockPool-monitoring)', function(obj) {
        $.ajax({
            url: '/api/admin/cmspro/aistock/stock-pool/' + this.value + '/monitoring',
            type: 'PUT', contentType: 'application/json',
            data: JSON.stringify({}),
            success: function(res) {
                if (res.code === 0) { layer.msg('更新成功', {icon:1}); }
                else { layer.msg(res.message, {icon:2}); $(obj.elem).prop('checked', !obj.elem.checked); form.render(); }
            }
        });
    });
});
</script>
</body>
</html>
