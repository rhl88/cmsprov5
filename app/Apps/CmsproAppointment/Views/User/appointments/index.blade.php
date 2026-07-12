<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>我的预约</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">我的预约</div>
        <div class="layui-card-body">
            <form class="layui-form" lay-filter="searchForm">
                <div class="layui-row layui-col-space10">
                    <div class="layui-col-md3">
                        <select name="status" lay-filter="status">
                            <option value="">全部状态</option>
                            <option value="0">待确认</option>
                            <option value="1">已确认</option>
                            <option value="2">已到诊</option>
                            <option value="3">就诊中</option>
                            <option value="4">已完成</option>
                            <option value="5">已过期</option>
                            <option value="6">爽约</option>
                            <option value="7">已取消</option>
                        </select>
                    </div>
                    <div class="layui-col-md2">
                        <button class="layui-btn" lay-submit lay-filter="search"><i class="fa fa-search"></i> 筛选</button>
                        <button type="reset" class="layui-btn layui-btn-primary"><i class="fa fa-refresh"></i> 重置</button>
                    </div>
                </div>
            </form>
            <table id="appointmentTable" lay-filter="appointmentTable"></table>
        </div>
    </div>
</div>

<script type="text/html" id="statusTpl">
@verbatim
{{# if(d.status === 0){ }}<span class="layui-badge layui-bg-blue">待确认</span>{{# } }}
{{# if(d.status === 1){ }}<span class="layui-badge layui-bg-green">已确认</span>{{# } }}
{{# if(d.status === 2){ }}<span class="layui-badge layui-bg-cyan">已到诊</span>{{# } }}
{{# if(d.status === 3){ }}<span class="layui-badge layui-bg-orange">就诊中</span>{{# } }}
{{# if(d.status === 4){ }}<span class="layui-badge">已完成</span>{{# } }}
{{# if(d.status === 5){ }}<span class="layui-badge layui-bg-gray">已过期</span>{{# } }}
{{# if(d.status === 6){ }}<span class="layui-badge">爽约</span>{{# } }}
{{# if(d.status === 7){ }}<span class="layui-badge layui-bg-gray">已取消</span>{{# } }}
@endverbatim
</script>

<script type="text/html" id="payStatusTpl">
@verbatim
{{# if(d.pay_status === 0){ }}<span class="layui-badge layui-bg-gray">无需支付</span>{{# } }}
{{# if(d.pay_status === 1){ }}<span class="layui-badge layui-bg-orange">待支付</span>{{# } }}
{{# if(d.pay_status === 2){ }}<span class="layui-badge layui-bg-green">已支付</span>{{# } }}
{{# if(d.pay_status === 3){ }}<span class="layui-badge">已退款</span>{{# } }}
@endverbatim
</script>

<script type="text/html" id="actionTpl">
@verbatim
<a class="layui-btn layui-btn-xs" lay-event="detail">详情</a>
{{# if(d.status === 0 || d.status === 1){ }}
<a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="cancel">取消</a>
{{# } }}
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form'], function(){
    var table = layui.table;
    var form = layui.form;
    var $ = layui.jquery;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    table.render({
        elem: '#appointmentTable',
        url: '/api/user/cmspro/appointment/appointments',
        page: true,
        cols: [[
            {field: 'id', title: 'ID', width: 80, sort: true},
            {field: 'order_no', title: '订单号', width: 200},
            {field: 'appointment_date', title: '预约日期', width: 120},
            {field: 'time_slot_start', title: '开始时间', width: 100},
            {field: 'time_slot_end', title: '结束时间', width: 100},
            {field: 'status', title: '状态', width: 100, templet: '#statusTpl'},
            {field: 'pay_status', title: '支付', width: 100, templet: '#payStatusTpl'},
            {field: 'create_time', title: '创建时间', width: 170},
            {title: '操作', width: 150, toolbar: '#actionTpl'}
        ]],
        parseData: function(res){
            return {
                "code": res.code === 0 ? 0 : 1,
                "msg": res.message,
                "count": res.data && res.data.pagination ? res.data.pagination.total : 0,
                "data": res.data && res.data.items ? res.data.items : []
            };
        }
    });

    form.on('submit(search)', function(data){
        table.reload('appointmentTable', { where: data.field, page: {curr: 1} });
        return false;
    });

    table.on('tool(appointmentTable)', function(obj){
        var data = obj.data;
        if(obj.event === 'detail'){
            $.get('/api/user/cmspro/appointment/appointments/' + data.id, function(res){
                if(res.code === 0){
                    var d = res.data;
                    var patientName = d.patient ? d.patient.name : '-';
                    var doctorName = d.doctor ? d.doctor.name : '-';
                    var instName = d.institution ? d.institution.name : '-';
                    var deptName = d.department ? d.department.name : '-';
                    var html = '<div style="padding:20px;line-height:2;">';
                    html += '<p><strong>订单号：</strong>'+ d.order_no +'</p>';
                    html += '<p><strong>就诊人：</strong>'+ patientName +'</p>';
                    html += '<p><strong>医生：</strong>'+ doctorName +'</p>';
                    html += '<p><strong>机构：</strong>'+ instName +'</p>';
                    html += '<p><strong>科室：</strong>'+ deptName +'</p>';
                    html += '<p><strong>预约日期：</strong>'+ d.appointment_date +'</p>';
                    html += '<p><strong>时段：</strong>'+ d.time_slot_start +' ~ '+ d.time_slot_end +'</p>';
                    html += '<p><strong>挂号费：</strong>'+ (d.consultation_fee > 0 ? '¥'+ d.consultation_fee : '免费') +'</p>';
                    html += '<p><strong>主诉：</strong>'+ (d.consult_content || '-') +'</p>';
                    html += '<p><strong>备注：</strong>'+ (d.remark || '-') +'</p>';
                    html += '</div>';
                    layer.open({ type: 1, title: '预约详情', area: ['500px', '450px'], content: html });
                }
            });
        } else if(obj.event === 'cancel'){
            layer.confirm('确定取消此预约？', function(index){
                $.post('/api/user/cmspro/appointment/appointments/' + data.id + '/cancel', {
                    cancel_reason: '用户主动取消'
                }, function(res){
                    if(res.code === 0){
                        layer.msg('取消成功', {icon: 1});
                        table.reload('appointmentTable');
                    } else {
                        layer.msg(res.message || '取消失败', {icon: 2});
                    }
                });
                layer.close(index);
            });
        }
    });
});
</script>
</body>
</html>
