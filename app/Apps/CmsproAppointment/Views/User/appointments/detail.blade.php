<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>预约详情</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .detail-section { margin-bottom: 20px; }
        .detail-section h4 { border-left: 3px solid #1e9fff; padding-left: 10px; margin-bottom: 15px; }
        .detail-row { display: flex; padding: 8px 0; border-bottom: 1px solid #f0f0f0; }
        .detail-label { width: 100px; color: #999; flex-shrink: 0; }
        .detail-value { flex: 1; color: #333; }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">预约详情</div>
        <div class="layui-card-body" id="detailContent">
            <div style="text-align:center;padding:50px;color:#999;">加载中...</div>
        </div>
    </div>
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['jquery'], function(){
    var $ = layui.jquery;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    var urlParams = new URLSearchParams(window.location.search);
    var id = urlParams.get('id') || window.location.pathname.split('/').pop();

    if(!id){
        $('#detailContent').html('<div style="text-align:center;padding:50px;color:#f00;">缺少预约ID</div>');
        return;
    }

    $.get('/api/user/cmspro/appointment/appointments/' + id, function(res){
        if(res.code !== 0){
            $('#detailContent').html('<div style="text-align:center;padding:50px;color:#f00;">'+ (res.message || '加载失败') +'</div>');
            return;
        }
        var d = res.data;
        var statusMap = {0:'待确认',1:'已确认',2:'已到诊',3:'就诊中',4:'已完成',5:'已过期',6:'爽约',7:'已取消'};
        var payStatusMap = {0:'无需支付',1:'待支付',2:'已支付',3:'已退款'};

        var html = '<div class="detail-section"><h4>基本信息</h4>';
        html += '<div class="detail-row"><div class="detail-label">订单号</div><div class="detail-value">'+ d.order_no +'</div></div>';
        html += '<div class="detail-row"><div class="detail-label">状态</div><div class="detail-value">'+ (statusMap[d.status] || '未知') +'</div></div>';
        html += '<div class="detail-row"><div class="detail-label">支付状态</div><div class="detail-value">'+ (payStatusMap[d.pay_status] || '未知') +'</div></div>';
        html += '</div>';

        html += '<div class="detail-section"><h4>预约信息</h4>';
        html += '<div class="detail-row"><div class="detail-label">就诊人</div><div class="detail-value">'+ (d.patient ? d.patient.name : '-') +'</div></div>';
        html += '<div class="detail-row"><div class="detail-label">医生</div><div class="detail-value">'+ (d.doctor ? d.doctor.name : '-') +'</div></div>';
        html += '<div class="detail-row"><div class="detail-label">机构</div><div class="detail-value">'+ (d.institution ? d.institution.name : '-') +'</div></div>';
        html += '<div class="detail-row"><div class="detail-label">科室</div><div class="detail-value">'+ (d.department ? d.department.name : '-') +'</div></div>';
        html += '<div class="detail-row"><div class="detail-label">预约日期</div><div class="detail-value">'+ d.appointment_date +'</div></div>';
        html += '<div class="detail-row"><div class="detail-label">时段</div><div class="detail-value">'+ d.time_slot_start +' ~ '+ d.time_slot_end +'</div></div>';
        html += '<div class="detail-row"><div class="detail-label">挂号费</div><div class="detail-value">'+ (d.consultation_fee > 0 ? '¥'+ d.consultation_fee : '免费') +'</div></div>';
        html += '</div>';

        html += '<div class="detail-section"><h4>其他信息</h4>';
        html += '<div class="detail-row"><div class="detail-label">主诉</div><div class="detail-value">'+ (d.consult_content || '-') +'</div></div>';
        html += '<div class="detail-row"><div class="detail-label">备注</div><div class="detail-value">'+ (d.remark || '-') +'</div></div>';
        html += '<div class="detail-row"><div class="detail-label">创建时间</div><div class="detail-value">'+ d.create_time +'</div></div>';
        if(d.cancelled_at) html += '<div class="detail-row"><div class="detail-label">取消时间</div><div class="detail-value">'+ d.cancelled_at +'</div></div>';
        if(d.cancel_reason) html += '<div class="detail-row"><div class="detail-label">取消原因</div><div class="detail-value">'+ d.cancel_reason +'</div></div>';
        html += '</div>';

        if(d.status === 0 || d.status === 1){
            html += '<div style="text-align:center;margin-top:20px;">';
            html += '<button class="layui-btn layui-btn-danger" onclick="cancelAppointment('+ d.id +')">取消预约</button>';
            html += '</div>';
        }

        $('#detailContent').html(html);
    });
});

function cancelAppointment(id){
    layui.jquery.post('/api/user/cmspro/appointment/appointments/' + id + '/cancel', {
        cancel_reason: '用户主动取消'
    }, function(res){
        if(res.code === 0){
            layui.layer.msg('取消成功', {icon: 1});
            setTimeout(function(){ location.reload(); }, 1000);
        } else {
            layui.layer.msg(res.message || '取消失败', {icon: 2});
        }
    });
}
</script>
</body>
</html>
