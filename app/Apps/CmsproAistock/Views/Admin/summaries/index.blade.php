<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>午盘总结</title>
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
            <form class="layui-form" lay-filter="summaryFilter">
                <div class="layui-form-item layui-inline-group">
                    <div class="layui-inline">
                        <label class="layui-form-label">日期</label>
                        <div class="layui-input-inline" style="width:160px;">
                            <input type="text" name="summary_date" id="summaryDate" placeholder="日期" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">状态</label>
                        <div class="layui-input-inline" style="width:120px;">
                            <select name="status">
                                <option value="">全部</option>
                                <option value="0">草稿</option>
                                <option value="1">已发布</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <button class="layui-btn layui-btn-sm" lay-submit lay-filter="btnSearch"><i class="fa fa-search"></i> 查询</button>
                        <button type="reset" class="layui-btn layui-btn-sm layui-btn-primary"><i class="fa fa-refresh"></i> 重置</button>
                        <button type="button" class="layui-btn layui-btn-sm layui-btn-warm" id="btnGenerate"><i class="fa fa-magic"></i> AI生成</button>
                    </div>
                </div>
            </form>
            <table id="summary-table" lay-filter="summary-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="summary-status-tpl">
@verbatim
{{# if(d.status == 1){ }}<span class="layui-badge layui-bg-green">已发布</span>{{# } else { }}<span class="layui-badge layui-bg-gray">草稿</span>{{# } }}
@endverbatim
</script>

<script type="text/html" id="summary-bar">
@verbatim
<a class="layui-btn layui-btn-xs" lay-event="edit">编辑</a>
{{# if(d.status == 0){ }}<a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="publish">发布</a>{{# } }}
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery', 'layer', 'laydate'], function(){
    var table = layui.table, form = layui.form, $ = layui.jquery, layer = layui.layer, laydate = layui.laydate;
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    laydate.render({ elem: '#summaryDate', type: 'date' });

    table.render({
        elem: '#summary-table',
        url: '/api/admin/cmspro/aistock/summaries',
        page: { layout: ['count','prev','page','next','limit'], groups: 5, limit: 15, limits: [10,15,30,50] },
        cols: [[
            { title: 'ID', field: 'id', align: 'center', width: 70, sort: true },
            { title: '日期', field: 'summary_date', width: 120 },
            { title: '大盘方向', field: 'market_direction', width: 120 },
            { title: '热门概念', field: 'hot_concepts', minWidth: 200 },
            { title: 'AI分析', field: 'ai_analysis', minWidth: 200 },
            { title: '人工点评', field: 'human_comment', minWidth: 200 },
            { title: '状态', field: 'status', align: 'center', width: 100, templet: '#summary-status-tpl' },
            { title: '操作', toolbar: '#summary-bar', align: 'center', width: 150, fixed: 'right' }
        ]],
        skin: false,
        defaultToolbar: [{ title:'刷新', layEvent:'refresh', icon:'layui-icon-refresh' }, 'filter', 'print', 'exports'],
        parseData: function(res) {
            return { code: res.code === 0 ? 0 : 1, msg: res.message || '', count: res.count || 0, data: res.data || [] };
        }
    });

    form.on('submit(btnSearch)', function(data) {
        table.reload('summary-table', { where: data.field, page: {curr:1} });
        return false;
    });

    $('#btnGenerate').on('click', function() {
        layer.confirm('确定AI生成今日午盘总结？将根据当日热点和异动数据生成分析报告。', {icon:3}, function(idx) {
            layer.close(idx);
            var loadIdx = layer.load();
            $.ajax({
                url: '/api/admin/cmspro/aistock/summaries/generate', type: 'POST', dataType: 'json',
                success: function(res) {
                    layer.close(loadIdx);
                    layer.msg(res.message, { icon: res.code === 0 ? 1 : 2 });
                    table.reload('summary-table');
                },
                error: function() { layer.close(loadIdx); layer.msg('请求失败', {icon:2}); }
            });
        });
    });

    table.on('tool(summary-table)', function(obj) {
        if (obj.event === 'edit') {
            location.href = '/admin/cmspro/aistock/summaries/edit?id=' + obj.data.id;
        } else if (obj.event === 'publish') {
            layer.confirm('确定发布此午盘总结？', {icon:3}, function(idx) {
                layer.close(idx);
                $.ajax({
                    url: '/api/admin/cmspro/aistock/summaries/' + obj.data.id + '/publish', type: 'PUT', dataType: 'json',
                    success: function(res) {
                        if (res.code === 0) { layer.msg('发布成功', {icon:1}, function(){ table.reload('summary-table'); }); }
                        else { layer.msg(res.message, {icon:2}); }
                    }
                });
            });
        }
    });
});
</script>
</body>
</html>
