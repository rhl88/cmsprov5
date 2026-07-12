<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>DeepSeek2API - 模型列表</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">
            <div class="layui-row">
                <div class="layui-col-md8"><i class="fa fa-list"></i> 模型列表</div>
                <div class="layui-col-md4" style="text-align:right;">
                    <button class="layui-btn layui-btn-sm layui-btn-normal" id="refreshBtn"><i class="fa fa-refresh"></i> 刷新模型</button>
                </div>
            </div>
        </div>
        <div class="layui-card-body">
            <table class="layui-table" id="models-table" lay-filter="modelsTable"></table>
        </div>
    </div>
</div>

<script type="text/html" id="typeTpl">
@verbatim
{{# if(d.type === 'image'){ }}
<span class="layui-badge layui-bg-orange">图片</span>
{{# } else { }}
<span class="layui-badge layui-bg-blue">对话</span>
{{# } }}
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'layer', 'jquery'], function() {
    var table = layui.table,
        layer = layui.layer,
        $ = layui.jquery;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    table.render({
        elem: '#models-table',
        url: '/admin/cmspro/deepseek2api/api/models',
        page: false,
        cols: [[
            { field: 'id', title: '模型ID', width: 220 },
            { field: 'name', title: '模型名称', width: 200 },
            { field: 'type', title: '类型', width: 100, align: 'center', templet: '#typeTpl' },
            { field: 'description', title: '描述', minWidth: 300 },
        ]],
        parseData: function (res) {
            return {
                code: res.code === 0 ? 0 : res.code,
                msg: res.message || '',
                count: res.data && res.data.models ? res.data.models.length : 0,
                data: res.data && res.data.models ? res.data.models : []
            };
        },
        done: function(res) {
            if (res.code !== 0) {
                layer.msg(res.msg || '加载失败', { icon: 2 });
            }
        }
    });

    $('#refreshBtn').click(function() {
        var btn = $(this);
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> 刷新中...');
        $.post('/admin/cmspro/deepseek2api/api/refresh-models', function(r) {
            btn.prop('disabled', false).html('<i class="fa fa-refresh"></i> 刷新模型');
            if (r.code === 0) {
                table.reload('models-table');
                layer.msg('刷新成功，共 ' + (r.data.models ? r.data.models.length : 0) + ' 个模型', { icon: 1 });
            } else {
                layer.msg(r.message || '刷新失败', { icon: 2 });
            }
        }).fail(function() {
            btn.prop('disabled', false).html('<i class="fa fa-refresh"></i> 刷新模型');
            layer.msg('请求失败', { icon: 2 });
        });
    });
});
</script>
</body>
</html>
