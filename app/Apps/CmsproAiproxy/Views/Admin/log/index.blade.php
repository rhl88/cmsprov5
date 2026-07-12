<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>调用日志</title>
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
            <form class="layui-form" lay-filter="logFilter">
                <div class="layui-form-item layui-inline-group">
                    <div class="layui-inline">
                        <label class="layui-form-label">模型名</label>
                        <div class="layui-input-inline" style="width:160px;">
                            <input type="text" name="model" placeholder="请求模型名称" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">模型类型</label>
                        <div class="layui-input-inline" style="width:130px;">
                            <select name="model_type">
                                <option value="">全部</option>
                                <option value="text">文本</option>
                                <option value="vision">视觉</option>
                                <option value="video">视频</option>
                                <option value="audio">音频</option>
                                <option value="multimodal">多模态</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">状态</label>
                        <div class="layui-input-inline" style="width:120px;">
                            <select name="status">
                                <option value="">全部</option>
                                <option value="1">成功</option>
                                <option value="0">失败</option>
                                <option value="2">降级</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">密钥</label>
                        <div class="layui-input-inline" style="width:130px;">
                            <select name="api_key_id" id="filter_api_key_id">
                                <option value="">全部</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">时间范围</label>
                        <div class="layui-input-inline" style="width:160px;">
                            <input type="text" name="start_time" id="start_time" placeholder="开始时间" class="layui-input" autocomplete="off">
                        </div>
                        <div class="layui-form-mid">-</div>
                        <div class="layui-input-inline" style="width:160px;">
                            <input type="text" name="end_time" id="end_time" placeholder="结束时间" class="layui-input" autocomplete="off">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <button class="layui-btn layui-btn-sm" lay-submit lay-filter="btnSearch"><i class="fa fa-search"></i> 查询</button>
                        <button type="reset" class="layui-btn layui-btn-sm layui-btn-primary"><i class="fa fa-refresh"></i> 重置</button>
                    </div>
                </div>
            </form>
            <table id="log-table" lay-filter="log-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="status-tpl">
@verbatim
{{# if(d.status === 1){ }}<span class="layui-badge layui-bg-green">成功</span>{{# } }}
{{# if(d.status === 0){ }}<span class="layui-badge">失败</span>{{# } }}
{{# if(d.status === 2){ }}<span class="layui-badge layui-bg-orange">降级</span>{{# } }}
@endverbatim
</script>

<script type="text/html" id="stream-tpl">
@verbatim
{{# if(d.is_stream === 1){ }}<span class="layui-badge layui-bg-blue">是</span>{{# } else { }}<span class="layui-badge layui-bg-gray">否</span>{{# } }}
@endverbatim
</script>

<script type="text/html" id="token-tpl">
@verbatim
{{# if(d.total_tokens > 0){ }}<span title="输入: {{ d.prompt_tokens || 0 }} / 输出: {{ d.completion_tokens || 0 }}">{{ d.total_tokens }}</span>{{# } else { }}<span>-</span>{{# } }}
@endverbatim
</script>

<script type="text/html" id="error-tpl">
@verbatim
{{# if(d.error_message){ }}<span title="{{ d.error_message }}">{{ d.error_message.length > 30 ? d.error_message.substring(0, 30) + '...' : d.error_message }}</span>{{# } else { }}-{{# } }}
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery', 'laydate'], function() {
    var table = layui.table;
    var form = layui.form;
    var $ = layui.jquery;
    var laydate = layui.laydate;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    laydate.render({ elem: '#start_time', type: 'datetime' });
    laydate.render({ elem: '#end_time', type: 'datetime' });

    // 加载密钥列表用于筛选
    $.ajax({
        url: '/admin/cmspro/aiproxy/api/apikeys?per_page=100',
        type: 'GET', dataType: 'json',
        success: function(res) {
            if (res.code === 0 && res.data) {
                var items = res.data.items || [];
                var html = '<option value="">全部</option>';
                for (var i = 0; i < items.length; i++) {
                    html += '<option value="' + items[i].id + '">' + items[i].name + '</option>';
                }
                $('#filter_api_key_id').html(html);
                form.render('select');
            }
        }
    });

    table.render({
        elem: '#log-table',
        url: '/admin/cmspro/aiproxy/api/logs',
        page: { layout: ['count', 'prev', 'page', 'next', 'limit'], groups: 5, limit: 15, limits: [10, 15, 30, 50] },
        cols: [[
            { title: 'ID', field: 'id', align: 'center', width: 70, sort: true },
            { title: '请求ID', field: 'request_id', width: 140 },
            { title: '渠道名称', field: 'channel_name', width: 200 },
            { title: '密钥', field: 'api_key_name', width: 100 },
            { title: '请求模型', field: 'model', width: 140 },
            { title: '模型类型', field: 'model_type', align: 'center', width: 90 },
            { title: '实际模型', field: 'actual_model', width: 140 },
            { title: '流式', field: 'is_stream', align: 'center', width: 70, templet: '#stream-tpl' },
            { title: 'Token数', field: 'total_tokens', align: 'center', width: 98, sort: true, templet: '#token-tpl' },
            { title: '耗时(ms)', field: 'duration_ms', align: 'center', width: 100, sort: true },
            { title: '状态', field: 'status', align: 'center', width: 80, templet: '#status-tpl' },
            { title: '错误信息', field: 'error_message', minWidth: 160, templet: '#error-tpl' },
            { title: '客户端IP', field: 'client_ip', width: 130 },
            { title: '创建时间', field: 'create_time', align: 'center', width: 170, sort: true }
        ]],
        skin: false,
        defaultToolbar: [{ title: '刷新', layEvent: 'refresh', icon: 'layui-icon-refresh' }, 'filter', 'print', 'exports'],
        parseData: function(res) {
            return {
                code: res.code === 0 ? 0 : 1,
                msg: res.message || '',
                count: (res.data && res.data.pagination) ? res.data.pagination.total : 0,
                data: (res.data && res.data.items) ? res.data.items : []
            };
        }
    });

    form.on('submit(btnSearch)', function(data) {
        table.reload('log-table', { where: data.field, page: { curr: 1 } });
        return false;
    });
});
</script>
</body>
</html>
