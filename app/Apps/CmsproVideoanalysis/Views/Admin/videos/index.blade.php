<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>视频列表</title>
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
            <form class="layui-form" lay-filter="videoFilter">
                <div class="layui-form-item layui-inline-group">
                    <div class="layui-inline">
                        <label class="layui-form-label">博主</label>
                        <div class="layui-input-inline" style="width:160px;">
                            <select name="blogger_id">
                                <option value="">全部</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">分析状态</label>
                        <div class="layui-input-inline" style="width:130px;">
                            <select name="analysis_status">
                                <option value="">全部</option>
                                <option value="0">待分析</option>
                                <option value="1">分析中</option>
                                <option value="2">已完成</option>
                                <option value="3">失败</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">关键词</label>
                        <div class="layui-input-inline" style="width:160px;">
                            <input type="text" name="keyword" placeholder="视频标题关键词" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <button class="layui-btn layui-btn-sm" lay-submit lay-filter="btnSearch"><i class="fa fa-search"></i> 查询</button>
                        <button type="reset" class="layui-btn layui-btn-sm layui-btn-primary"><i class="fa fa-refresh"></i> 重置</button>
                    </div>
                </div>
            </form>
            <table id="video-table" lay-filter="video-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="video-status-tpl">
@verbatim
{{# if(d.analysis_status == 0){ }}<span class="layui-badge layui-bg-gray">待分析</span>{{# } }}
{{# if(d.analysis_status == 1){ }}<span class="layui-badge layui-bg-blue">分析中</span>{{# } }}
{{# if(d.analysis_status == 2){ }}<span class="layui-badge layui-bg-green">已完成</span>{{# } }}
{{# if(d.analysis_status == 3){ }}<span class="layui-badge layui-bg-red">失败</span>{{# } }}
@endverbatim
</script>

<script type="text/html" id="video-bar">
@verbatim
<a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="view">查看详情</a>
{{# if(d.analysis_status == 3){ }}
<a class="layui-btn layui-btn-xs layui-btn-warm" lay-event="analyze">重新分析</a>
{{# } }}
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery', 'layer'], function(){
    var table = layui.table, form = layui.form, $ = layui.jquery, layer = layui.layer;
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    // 动态加载博主列表
    $.get('/api/admin/cmspro/videoanalysis/bloggers', { page:1, limit:100 }, function(res) {
        if (res.code === 0 && res.data) {
            var opts = '<option value="">全部</option>';
            res.data.forEach(function(b) { opts += '<option value="'+b.id+'">'+(b.nickname||'博主#'+b.id)+'</option>'; });
            $('select[name="blogger_id"]').html(opts);
            form.render('select');
        }
    });

    table.render({
        elem: '#video-table',
        url: '/api/admin/cmspro/videoanalysis/videos',
        page: { layout: ['count','prev','page','next','limit'], groups: 5, limit: 15, limits: [10,15,30,50] },
        cols: [[
            { title: 'ID', field: 'id', align: 'center', width: 70, sort: true },
            { title: '标题', field: 'title', minWidth: 180 },
            { title: '博主昵称', field: 'blogger_nickname', width: 120 },
            { title: '播放量', field: 'play_count', align: 'center', width: 100 },
            { title: '点赞数', field: 'like_count', align: 'center', width: 90 },
            { title: '发布时间', field: 'published_at', align: 'center', width: 170 },
            { title: '分析状态', field: 'analysis_status', align: 'center', width: 100, templet: '#video-status-tpl' },
            { title: '操作', toolbar: '#video-bar', align: 'center', width: 180, fixed: 'right' }
        ]],
        skin: false,
        defaultToolbar: [{ title:'刷新', layEvent:'refresh', icon:'layui-icon-refresh' }, 'filter', 'print', 'exports'],
        parseData: function(res) {
            return { code: res.code === 0 ? 0 : 1, msg: res.message || '', count: res.count || 0, data: res.data || [] };
        }
    });

    // 搜索
    form.on('submit(btnSearch)', function(data) {
        table.reload('video-table', { where: data.field, page: {curr:1} });
        return false;
    });

    // 刷新按钮
    table.on('toolbar(video-table)', function(obj) {
        if (obj.event === 'refresh') {
            table.reload('video-table');
        }
    });

    // 行操作事件
    table.on('tool(video-table)', function(obj) {
        if (obj.event === 'view') {
            window.open('/admin/cmspro/videoanalysis/videos/' + obj.data.id);
        } else if (obj.event === 'analyze') {
            reanalyze(obj.data);
        }
    });

    // 重新分析
    function reanalyze(data) {
        layer.confirm('确定重新分析此视频？', {icon:3}, function(idx) {
            layer.close(idx);
            var loadIdx = layer.load(1, {shade:[0.3,'#000']});
            $.ajax({
                url: '/api/admin/cmspro/videoanalysis/videos/' + data.id + '/analyze',
                type: 'POST',
                dataType: 'json',
                success: function(res) {
                    layer.close(loadIdx);
                    if (res.code === 0) {
                        layer.msg('分析任务已触发', {icon:1}, function(){ table.reload('video-table'); });
                    } else {
                        layer.msg(res.message || '操作失败', {icon:2});
                    }
                },
                error: function() {
                    layer.close(loadIdx);
                    layer.msg('请求失败', {icon:2});
                }
            });
        });
    }
});
</script>
</body>
</html>
