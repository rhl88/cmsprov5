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
                        <label class="layui-form-label">解析状态</label>
                        <div class="layui-input-inline" style="width:130px;">
                            <select name="resolve_status">
                                <option value="">全部</option>
                                <option value="0">待解析</option>
                                <option value="1">解析中</option>
                                <option value="2">成功</option>
                                <option value="3">失败</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">下载状态</label>
                        <div class="layui-input-inline" style="width:130px;">
                            <select name="download_status">
                                <option value="">全部</option>
                                <option value="0">未下载</option>
                                <option value="1">已下载</option>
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
                        <button type="button" class="layui-btn layui-btn-sm layui-btn-danger" id="btnBatchDelete"><i class="fa fa-trash"></i> 批量删除</button>
                    </div>
                </div>
            </form>
            <table id="video-table" lay-filter="video-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="video-status-tpl">
@verbatim
{{# if(d.resolve_status == 0){ }}<span class="layui-badge layui-bg-gray">待解析</span>{{# } }}
{{# if(d.resolve_status == 1){ }}<span class="layui-badge layui-bg-blue">解析中</span>{{# } }}
{{# if(d.resolve_status == 2){ }}<span class="layui-badge layui-bg-green">成功</span>{{# } }}
{{# if(d.resolve_status == 3){ }}<span class="layui-badge layui-bg-red">失败</span>{{# } }}
@endverbatim
</script>

<script type="text/html" id="download-status-tpl">
@verbatim
{{# if(d.download_status == 1){ }}
    <span class="layui-badge layui-bg-green"><i class="fa fa-check"></i> 已下载</span>
{{# } else { }}
    <span class="layui-badge layui-bg-gray"><i class="fa fa-download"></i> 未下载</span>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="video-bar">
@verbatim
<a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="resolve">解析</a>
<a class="layui-btn layui-btn-xs layui-btn-warm" lay-event="download"><i class="fa fa-download"></i> 下载</a>
<a class="layui-btn layui-btn-xs" lay-event="copy">复制直链</a>
<a class="layui-btn layui-btn-xs layui-btn-primary" lay-event="open">打开</a>
<a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="delete">删除</a>
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery', 'layer'], function(){
    var table = layui.table, form = layui.form, $ = layui.jquery, layer = layui.layer;
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    // 动态加载博主列表
    $.get('/api/admin/cmspro/douyindown/bloggers', { page:1, limit:100 }, function(res) {
        if (res.code === 0 && res.data) {
            var opts = '<option value="">全部</option>';
            res.data.forEach(function(b) { opts += '<option value="'+b.id+'">'+(b.nickname||'博主#'+b.id)+'</option>'; });
            $('select[name="blogger_id"]').html(opts);
            // 从URL参数预选博主
            var urlParams = new URLSearchParams(window.location.search);
            var presetBloggerId = urlParams.get('blogger_id');
            if (presetBloggerId) {
                $('select[name="blogger_id"]').val(presetBloggerId);
            }
            form.render('select');
            table.reload('video-table', { where: { blogger_id: presetBloggerId || '' }, page: {curr:1} });
        }
    });

    table.render({
        elem: '#video-table',
        url: '/api/admin/cmspro/douyindown/videos',
        page: { layout: ['count','prev','page','next','limit'], groups: 5, limit: 15, limits: [10,15,30,50] },
        cols: [[
            { type: 'checkbox', width: 50, align: 'center' },
            { title: 'ID', field: 'id', align: 'center', width: 70, sort: true },
            { title: '标题', field: 'title', minWidth: 200 },
            { title: '博主', field: 'blogger_nickname', width: 130 },
            { title: '点赞', field: 'like_count', align: 'center', width: 90 },
            { title: '发布时间', field: 'published_at', align: 'center', width: 170 },
            { title: '解析状态', field: 'resolve_status', align: 'center', width: 100, templet: '#video-status-tpl' },
            { title: '下载状态', field: 'download_status', align: 'center', width: 100, templet: '#download-status-tpl' },
            { title: '过期时间', field: 'direct_url_expires_at', align: 'center', width: 170 },
            { title: '操作', toolbar: '#video-bar', align: 'center', width: 340, fixed: 'right' }
        ]],
        skin: false,
        defaultToolbar: [
            { title:'刷新', layEvent:'refresh', icon:'layui-icon-refresh' },
            'filter', 'print', 'exports'
        ],
        parseData: function(res) {
            return { code: res.code === 0 ? 0 : 1, msg: res.message || '', count: res.count || 0, data: res.data || [] };
        }
    });

    form.on('submit(btnSearch)', function(data) {
        table.reload('video-table', { where: data.field, page: {curr:1} });
        return false;
    });

    table.on('toolbar(video-table)', function(obj) {
        if (obj.event === 'refresh') {
            table.reload('video-table');
        }
    });

    // 批量删除按钮
    $('#btnBatchDelete').on('click', function() {
        batchDeleteVideos();
    });

    table.on('tool(video-table)', function(obj) {
        if (obj.event === 'resolve') {
            resolveVideo(obj.data);
        } else if (obj.event === 'download') {
            downloadVideo(obj.data);
        } else if (obj.event === 'copy') {
            copyDirectUrl(obj.data);
        } else if (obj.event === 'open') {
            openDirectUrl(obj.data);
        } else if (obj.event === 'delete') {
            deleteSingleVideo(obj.data);
        }
    });

    // ========================================
    //  删除单个视频
    // ========================================
    function deleteSingleVideo(data) {
        layer.confirm('确定要删除视频「' + (data.title || '#' + data.id) + '」吗？', {
            icon: 3, title: '删除确认'
        }, function(confirmIdx) {
            var loadIdx = layer.load(1, {shade:[0.3,'#000']});
            $.ajax({
                url: '/api/admin/cmspro/douyindown/videos/' + data.id,
                type: 'DELETE',
                dataType: 'json',
                success: function(res) {
                    layer.close(loadIdx);
                    layer.close(confirmIdx);
                    if (res.code === 0) {
                        layer.msg('删除成功', {icon:1}, function(){ table.reload('video-table'); });
                    } else {
                        layer.msg(res.message || '删除失败', {icon:2});
                    }
                },
                error: function() {
                    layer.close(loadIdx);
                    layer.msg('请求失败', {icon:2});
                }
            });
        });
    }

    // ========================================
    //  批量删除视频
    // ========================================
    function batchDeleteVideos() {
        var checkStatus = table.checkStatus('video-table');
        var selected = checkStatus.data;

        if (!selected || selected.length === 0) {
            layer.msg('请先勾选要删除的视频', {icon:2});
            return;
        }

        var ids = selected.map(function(row) { return row.id; });
        layer.confirm('确定要删除选中的 ' + ids.length + ' 个视频吗？', {
            icon: 3, title: '批量删除确认'
        }, function(confirmIdx) {
            var loadIdx = layer.load(1, {shade:[0.3,'#000']});
            $.ajax({
                url: '/api/admin/cmspro/douyindown/videos/batch-delete',
                type: 'POST',
                dataType: 'json',
                data: { video_ids: ids },
                success: function(res) {
                    layer.close(loadIdx);
                    layer.close(confirmIdx);
                    if (res.code === 0) {
                        layer.msg(res.message || '批量删除成功', {icon:1}, function(){ table.reload('video-table'); });
                    } else {
                        layer.msg(res.message || '批量删除失败', {icon:2});
                    }
                },
                error: function() {
                    layer.close(loadIdx);
                    layer.msg('请求失败', {icon:2});
                }
            });
        });
    }

    // ========================================
    //  下载单个视频
    // ========================================
    function downloadVideo(data) {
        var loadIdx = layer.load(1, {shade:[0.3,'#000']});
        $.ajax({
            url: '/api/admin/cmspro/douyindown/videos/' + data.id + '/download',
            type: 'POST',
            dataType: 'json',
            success: function(res) {
                layer.close(loadIdx);
                if (res.code === 0) {
                    layer.msg(res.message || '下载成功', {icon:1}, function(){ table.reload('video-table'); });
                } else {
                    layer.msg(res.message || '下载失败', {icon:2});
                }
            },
            error: function() {
                layer.close(loadIdx);
                layer.msg('请求失败', {icon:2});
            }
        });
    }

    function resolveVideo(data) {
        var loadIdx = layer.load(1, {shade:[0.3,'#000']});
        $.ajax({
            url: '/api/admin/cmspro/douyindown/videos/' + data.id + '/resolve',
            type: 'POST',
            dataType: 'json',
            success: function(res) {
                layer.close(loadIdx);
                if (res.code === 0) {
                    layer.msg('解析成功', {icon:1}, function(){ table.reload('video-table'); });
                } else {
                    layer.msg(res.message || '解析失败', {icon:2});
                }
            },
            error: function() {
                layer.close(loadIdx);
                layer.msg('请求失败', {icon:2});
            }
        });
    }

    function copyDirectUrl(data) {
        var loadIdx = layer.load(1, {shade:[0.3,'#000']});
        $.ajax({
            url: '/api/admin/cmspro/douyindown/videos/' + data.id + '/direct-url',
            type: 'POST',
            dataType: 'json',
            success: function(res) {
                layer.close(loadIdx);
                if (res.code === 0 && res.data && res.data.direct_url) {
                    var input = document.createElement('input');
                    input.value = res.data.direct_url;
                    document.body.appendChild(input);
                    input.select();
                    try {
                        document.execCommand('copy');
                        layer.msg('直链已复制到剪贴板', {icon:1});
                    } catch (e) {
                        layer.msg('复制失败，请手动复制：' + res.data.direct_url, {icon:0});
                    }
                    document.body.removeChild(input);
                } else {
                    layer.msg(res.message || '获取直链失败', {icon:2});
                }
            },
            error: function() {
                layer.close(loadIdx);
                layer.msg('请求失败', {icon:2});
            }
        });
    }

    function openDirectUrl(data) {
        var loadIdx = layer.load(1, {shade:[0.3,'#000']});
        $.ajax({
            url: '/api/admin/cmspro/douyindown/videos/' + data.id + '/direct-url',
            type: 'POST',
            dataType: 'json',
            success: function(res) {
                layer.close(loadIdx);
                if (res.code === 0 && res.data && res.data.direct_url) {
                    window.open(res.data.direct_url, '_blank');
                } else {
                    layer.msg(res.message || '获取直链失败', {icon:2});
                }
            },
            error: function() {
                layer.close(loadIdx);
                layer.msg('请求失败', {icon:2});
            }
        });
    }
});
</script>
</body>
</html>
