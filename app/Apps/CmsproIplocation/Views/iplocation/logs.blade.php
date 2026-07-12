<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>IP查询记录</title>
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
            <div class="layui-form" lay-filter="logFilter">
                <div class="layui-inline">
                    <label class="layui-form-label">关键词</label>
                    <div class="layui-input-inline" style="width:200px;">
                        <input type="text" name="keyword" id="keywordInput" placeholder="IP/省份/城市/运营商" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn" id="searchBtn"><i class="fa fa-search"></i> 搜索</button>
                    <button class="layui-btn layui-btn-danger" id="clearAllBtn"><i class="fa fa-trash"></i> 清空全部</button>
                </div>
            </div>

            <table id="logTable" lay-filter="logTable"></table>
        </div>
    </div>
</div>

<script type="text/html" id="versionTpl">
@verbatim
{{# if(d.version === 'IPv4'){ }}
<span class="layui-badge layui-bg-blue">IPv4</span>
{{# } else if(d.version === 'IPv6'){ }}
<span class="layui-badge layui-bg-green">IPv6</span>
{{# } else { }}
<span class="layui-badge">{{ d.version }}</span>
{{# } }}
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'layer', 'jquery'], function(){
    var table = layui.table;
    var layer = layui.layer;
    var $ = layui.jquery;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    var tableIns = table.render({
        elem: '#logTable',
        url: '/admin/cmspro/iplocation/api/logs',
        page: true,
        limit: 15,
        limits: [15, 30, 50, 100],
        cols: [[
            {type: 'checkbox', fixed: 'left'},
            {field: 'id', title: 'ID', sort: true},
            {field: 'ip', title: 'IP地址'},
            {field: 'version', title: '版本', templet: '#versionTpl'},
            {field: 'country', title: '国家'},
            {field: 'province', title: '省份'},
            {field: 'city', title: '城市'},
            {field: 'isp', title: '运营商'},
            {field: 'source', title: '来源'},
            {field: 'create_time', title: '查询时间', sort: true}
        ]]
    });

    // 搜索
    $('#searchBtn').on('click', function(){
        var keyword = $('#keywordInput').val().trim();
        tableIns.reload({
            where: {keyword: keyword},
            page: {curr: 1}
        });
    });

    // 清空全部
    $('#clearAllBtn').on('click', function(){
        layer.confirm('确定要清空所有查询记录吗？此操作不可恢复。', {icon: 3, title:'确认清空'}, function(index){
            $.post('/admin/cmspro/iplocation/api/logs/clear', function(res){
                if(res.code === 0){
                    layer.msg('清空成功', {icon: 1});
                    tableIns.reload({page: {curr: 1}});
                } else {
                    layer.msg(res.message || '清空失败', {icon: 2});
                }
            });
            layer.close(index);
        });
    });
});
</script>
</body>
</html>
