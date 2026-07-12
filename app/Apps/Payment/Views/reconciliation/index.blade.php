<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>对账列表</title>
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
            <form class="layui-form" lay-filter="reconFilter">
                <div class="layui-form-item layui-inline-group">
                    <div class="layui-inline">
                        <label class="layui-form-label">项目</label>
                        <div class="layui-input-inline" style="width:140px;">
                            <select name="project_id" id="filterProject">
                                <option value="">全部项目</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">渠道</label>
                        <div class="layui-input-inline" style="width:140px;">
                            <select name="channel_id" id="filterChannel">
                                <option value="">全部渠道</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">日期范围</label>
                        <div class="layui-input-inline" style="width:220px;">
                            <input type="text" name="date_range" id="dateRange" placeholder="开始日期 - 结束日期" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">状态</label>
                        <div class="layui-input-inline" style="width:130px;">
                            <select name="status">
                                <option value="">全部状态</option>
                                <option value="0">处理中</option>
                                <option value="1">完成</option>
                                <option value="2">有差异</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <button class="layui-btn layui-btn-sm" lay-submit lay-filter="btnSearch"><i class="fa fa-search"></i> 查询</button>
                        <button type="reset" class="layui-btn layui-btn-sm layui-btn-primary"><i class="fa fa-refresh"></i> 重置</button>
                    </div>
                </div>
            </form>
            <table id="recon-table" lay-filter="recon-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="recon-toolbar">
    <button class="layui-btn layui-btn-sm" lay-event="create"><i class="fa fa-plus"></i> 创建对账</button>
</script>

<script type="text/html" id="recon-status-tpl">
@verbatim
{{# if(d.status == 0){ }}
    <span class="layui-badge layui-bg-blue">处理中</span>
{{# } else if(d.status == 1){ }}
    <span class="layui-badge layui-bg-green">完成</span>
{{# } else if(d.status == 2){ }}
    <span class="layui-badge layui-bg-orange">有差异</span>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="recon-bar">
@verbatim
    <a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="detail">详情</a>
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery', 'layer', 'laydate'], function(){
    var table = layui.table,
        form = layui.form,
        $ = layui.jquery,
        layer = layui.layer,
        laydate = layui.laydate;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    laydate.render({ elem: '#dateRange', range: true, format: 'yyyy-MM-dd' });

    $.get('/admin/payment/api/projects/simple', function(res) {
        if (res.code === 0) {
            (res.data || []).forEach(function(p) {
                $('#filterProject').append('<option value="'+p.id+'">'+p.name+'</option>');
            });
            form.render('select');
        }
    });

    $.get('/admin/payment/api/channels/simple', function(res) {
        if (res.code === 0) {
            (res.data || []).forEach(function(c) {
                $('#filterChannel').append('<option value="'+c.id+'">'+c.name+'</option>');
            });
            form.render('select');
        }
    });

    var cols = [[
        { type: 'checkbox', fixed: 'left' },
        { title: 'ID', field: 'id', align: 'center', width: 70, sort: true },
        { title: '批次号', field: 'batch_no', width: 180 },
        { title: '项目', field: 'project_name', width: 120 },
        { title: '渠道', field: 'channel_name', width: 120 },
        { title: '对账日期', field: 'recon_date', width: 120 },
        { title: '总笔数', field: 'total_count', align: 'center', width: 90 },
        { title: '匹配', field: 'match_count', align: 'center', width: 80 },
        { title: '差异', field: 'diff_count', align: 'center', width: 80 },
        { title: '金额', field: 'total_amount', align: 'center', width: 110 },
        { title: '状态', field: 'status', align: 'center', width: 100, templet: '#recon-status-tpl' },
        { title: '操作', toolbar: '#recon-bar', align: 'center', width: 100, fixed: 'right' }
    ]];

    table.render({
        elem: '#recon-table',
        url: '/admin/payment/api/reconciliation',
        page: { layout: ['count','prev','page','next','limit'], groups: 5, limit: 15, limits: [10,15,30,50] },
        cols: cols,
        skin: false,
        toolbar: '#recon-toolbar',
        defaultToolbar: [{ title:'刷新', layEvent:'refresh', icon:'layui-icon-refresh' }, 'filter', 'print', 'exports'],
        parseData: function(res) {
            return {
                code: res.code === 0 ? 0 : 1,
                msg: res.message || '',
                count: res.data && res.data.pagination ? res.data.pagination.total : 0,
                data: res.data ? res.data.items : []
            };
        }
    });

    form.on('submit(btnSearch)', function(data) {
        table.reload('recon-table', { where: data.field, page: {curr:1} });
        return false;
    });

    table.on('toolbar(recon-table)', function(obj) {
        if (obj.event === 'create') {
            layer.open({
                type: 1, title: '创建对账', area: ['450px', '320px'],
                content: '<div style="padding:20px;">'
                    + '<form class="layui-form" lay-filter="createReconForm">'
                    + '<div class="layui-form-item"><label class="layui-form-label">项目</label><div class="layui-input-block"><select name="project_id" id="createProject" lay-verify="required"><option value="">请选择</option></select></div></div>'
                    + '<div class="layui-form-item"><label class="layui-form-label">渠道</label><div class="layui-input-block"><select name="channel_id" id="createChannel" lay-verify="required"><option value="">请选择</option></select></div></div>'
                    + '<div class="layui-form-item"><label class="layui-form-label">对账日期</label><div class="layui-input-block"><input type="text" name="date" id="createDate" placeholder="选择日期" class="layui-input" lay-verify="required"></div></div>'
                    + '<div class="layui-form-item" style="text-align:center;margin-top:15px;"><button class="layui-btn" lay-submit lay-filter="btnCreateRecon">创建</button></div>'
                    + '</form></div>',
                success: function(layero) {
                    laydate.render({ elem: '#createDate', format: 'yyyy-MM-dd' });
                    $.get('/admin/payment/api/projects/simple', function(res) {
                        if (res.code === 0) {
                            (res.data || []).forEach(function(p) {
                                $('#createProject').append('<option value="'+p.id+'">'+p.name+'</option>');
                            });
                            form.render('select');
                        }
                    });
                    $.get('/admin/payment/api/channels/simple', function(res) {
                        if (res.code === 0) {
                            (res.data || []).forEach(function(c) {
                                $('#createChannel').append('<option value="'+c.id+'">'+c.name+'</option>');
                            });
                            form.render('select');
                        }
                    });
                    form.on('submit(btnCreateRecon)', function(formData) {
                        $.ajax({
                            url: '/admin/payment/api/reconciliation/create', type: 'POST',
                            contentType: 'application/json', data: JSON.stringify(formData.field),
                            success: function(res) {
                                if (res.code === 0) {
                                    layer.msg('创建成功', {icon:1}, function() { layer.closeAll(); table.reload('recon-table'); });
                                } else { layer.msg(res.message || '创建失败', {icon:2}); }
                            },
                            error: function() { layer.msg('请求失败', {icon:2}); }
                        });
                        return false;
                    });
                }
            });
        } else if (obj.event === 'refresh') {
            table.reload('recon-table');
        }
    });

    table.on('tool(recon-table)', function(obj) {
        if (obj.event === 'detail') {
            layer.open({ type:2, title:'对账详情', shade:0.1, area:['900px','600px'], content:'/admin/payment/reconciliation/'+obj.data.id });
        }
    });
});
</script>
</body>
</html>
