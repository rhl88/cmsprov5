<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>热点排名</title>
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
            <form class="layui-form" lay-filter="hotTopicFilter">
                <div class="layui-form-item layui-inline-group">
                    <div class="layui-inline">
                        <label class="layui-form-label">分析日期</label>
                        <div class="layui-input-inline" style="width:160px;">
                            <input type="text" name="analysis_date" id="analysisDate" placeholder="分析日期" class="layui-input" value="{{ date('Y-m-d') }}">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">概念</label>
                        <div class="layui-input-inline" style="width:140px;">
                            <input type="text" name="concept" placeholder="概念方向" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <button class="layui-btn layui-btn-sm" lay-submit lay-filter="btnSearch"><i class="fa fa-search"></i> 查询</button>
                        <button type="reset" class="layui-btn layui-btn-sm layui-btn-primary"><i class="fa fa-refresh"></i> 重置</button>
                        <button type="button" class="layui-btn layui-btn-sm layui-btn-normal" id="btnAnalyze"><i class="fa fa-magic"></i> 手动分析</button>
                    </div>
                </div>
            </form>
            <table id="hotTopic-table" lay-filter="hotTopic-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="hotTopic-rank-tpl">
@verbatim
{{# if(d.rank <= 3){ }}
<span style="color:#FF5722;font-weight:bold;font-size:16px;">{{ d.rank }}</span>
{{# } else { }}
<span>{{ d.rank }}</span>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="hotTopic-heat-tpl">
@verbatim
{{# if(d.heat_score >= 80){ }}<span class="layui-badge layui-bg-red">{{ d.heat_score }}</span>{{# } }}
{{# if(d.heat_score >= 60 && d.heat_score < 80){ }}<span class="layui-badge layui-bg-orange">{{ d.heat_score }}</span>{{# } }}
{{# if(d.heat_score >= 40 && d.heat_score < 60){ }}<span class="layui-badge layui-bg-blue">{{ d.heat_score }}</span>{{# } }}
{{# if(d.heat_score < 40){ }}<span class="layui-badge layui-bg-gray">{{ d.heat_score }}</span>{{# } }}
@endverbatim
</script>

<script type="text/html" id="hotTopic-bar">
@verbatim
{{# if(d.status == 1){ }}
<a class="layui-btn layui-btn-xs layui-btn-warm" lay-event="hide">隐藏</a>
{{# } else { }}
<a class="layui-btn layui-btn-xs" lay-event="show">显示</a>
{{# } }}
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery', 'layer', 'laydate'], function(){
    var table = layui.table, form = layui.form, $ = layui.jquery, layer = layui.layer, laydate = layui.laydate;
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    laydate.render({ elem: '#analysisDate', type: 'date' });

    table.render({
        elem: '#hotTopic-table',
        url: '/api/admin/cmspro/aistock/hot-topics',
        page: { layout: ['count','prev','page','next','limit'], groups: 5, limit: 15, limits: [10,15,30,50] },
        cols: [[
            { title: '排名', field: 'rank', align: 'center', width: 80, templet: '#hotTopic-rank-tpl' },
            { title: '热点标题', field: 'title', minWidth: 200 },
            { title: '概念方向', field: 'concept', width: 120 },
            { title: '热度', field: 'heat_score', align: 'center', width: 100, templet: '#hotTopic-heat-tpl' },
            { title: '关联个股', field: 'stock_codes', minWidth: 200 },
            { title: '来源数', field: 'source_count', align: 'center', width: 90 },
            { title: '分析摘要', field: 'analysis_result', minWidth: 200 },
            { title: '操作', toolbar: '#hotTopic-bar', align: 'center', width: 100, fixed: 'right' }
        ]],
        skin: false,
        defaultToolbar: [{ title:'刷新', layEvent:'refresh', icon:'layui-icon-refresh' }, 'filter', 'print', 'exports'],
        parseData: function(res) {
            return { code: res.code === 0 ? 0 : 1, msg: res.message || '', count: res.count || 0, data: res.data || [] };
        }
    });

    form.on('submit(btnSearch)', function(data) {
        table.reload('hotTopic-table', { where: data.field, page: {curr:1} });
        return false;
    });

    $('#btnAnalyze').on('click', function() {
        layer.confirm('确定手动触发热点分析？', {icon:3}, function(idx) {
            layer.close(idx);
            var loadIdx = layer.load();
            $.ajax({
                url: '/api/admin/cmspro/aistock/hot-topics/analyze', type: 'POST', dataType: 'json',
                success: function(res) {
                    layer.close(loadIdx);
                    layer.msg(res.message, { icon: res.code === 0 ? 1 : 2 });
                    table.reload('hotTopic-table');
                },
                error: function() { layer.close(loadIdx); layer.msg('请求失败', {icon:2}); }
            });
        });
    });

    table.on('tool(hotTopic-table)', function(obj) {
        var status = obj.event === 'hide' ? 0 : 1;
        $.ajax({
            url: '/api/admin/cmspro/aistock/hot-topics/' + obj.data.id + '/status',
            type: 'PUT', contentType: 'application/json',
            data: JSON.stringify({ status: status }),
            success: function(res) {
                if (res.code === 0) { layer.msg('更新成功', {icon:1}, function(){ table.reload('hotTopic-table'); }); }
                else { layer.msg(res.message, {icon:2}); }
            }
        });
    });
});
</script>
</body>
</html>
