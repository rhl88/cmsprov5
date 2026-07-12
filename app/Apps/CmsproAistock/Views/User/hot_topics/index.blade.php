<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>热点排名 - AI智能选股</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('User/css/user.css') }}">
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">
            <h3><i class="fa fa-fire"></i> 今日热点排名</h3>
        </div>
        <div class="layui-card-body">
            <form class="layui-form" lay-filter="hotTopicFilter">
                <div class="layui-form-item layui-inline-group">
                    <div class="layui-inline">
                        <label class="layui-form-label">概念</label>
                        <div class="layui-input-inline" style="width:140px;">
                            <input type="text" name="concept" placeholder="概念方向" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <button class="layui-btn layui-btn-sm" lay-submit lay-filter="btnSearch"><i class="fa fa-search"></i> 查询</button>
                    </div>
                </div>
            </form>
            <table id="hotTopic-table" lay-filter="hotTopic-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="hotTopic-rank-tpl">
@verbatim
{{# if(d.rank <= 3){ }}<span style="color:#FF5722;font-weight:bold;font-size:16px;">{{ d.rank }}</span>{{# } else { }}<span>{{ d.rank }}</span>{{# } }}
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

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery'], function(){
    var table = layui.table, form = layui.form, $ = layui.jquery;
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    table.render({
        elem: '#hotTopic-table',
        url: '/api/user/cmspro/aistock/hot-topics',
        page: { layout: ['count','prev','page','next','limit'], groups: 5, limit: 15, limits: [10,15,30] },
        cols: [[
            { title: '排名', field: 'rank', align: 'center', width: 80, templet: '#hotTopic-rank-tpl' },
            { title: '热点标题', field: 'title', minWidth: 200 },
            { title: '概念方向', field: 'concept', width: 120 },
            { title: '热度', field: 'heat_score', align: 'center', width: 100, templet: '#hotTopic-heat-tpl' },
            { title: '关联个股', field: 'stock_codes', minWidth: 200 },
            { title: '分析摘要', field: 'analysis_result', minWidth: 200 }
        ]],
        skin: false,
        parseData: function(res) {
            return { code: res.code === 0 ? 0 : 1, msg: res.message || '', count: res.count || 0, data: res.data || [] };
        }
    });

    form.on('submit(btnSearch)', function(data) {
        table.reload('hotTopic-table', { where: data.field, page: {curr:1} });
        return false;
    });
});
</script>
</body>
</html>
