<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>结算管理</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">提现审核</div>
        <div class="layui-card-body">
            <table id="withdrawalTable" lay-filter="withdrawalTable"></table>
        </div>
    </div>
</div>

<script type="text/html" id="statusTpl">
@verbatim
{{# if(d.status === 0){ }}
<span class="layui-badge layui-bg-blue">待审核</span>
{{# } else if(d.status === 1){ }}
<span class="layui-badge layui-bg-orange">审核通过</span>
{{# } else if(d.status === 2){ }}
<span class="layui-badge layui-bg-green">已打款</span>
{{# } else if(d.status === 3){ }}
<span class="layui-badge layui-bg-red">已拒绝</span>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="actionTpl">
@verbatim
{{# if(d.status === 0){ }}
<button class="layui-btn layui-btn-xs" lay-event="approve">通过</button>
<button class="layui-btn layui-btn-xs layui-btn-danger" lay-event="reject">拒绝</button>
{{# } else if(d.status === 1){ }}
<button class="layui-btn layui-btn-xs layui-btn-normal" lay-event="transfer">标记打款</button>
{{# } }}
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'jquery', 'layer'], function(){
    var table = layui.table,
        $ = layui.jquery,
        layer = layui.layer;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    table.render({
        elem: '#withdrawalTable',
        url: '/admin/payment/api/settlement/withdrawals',
        page: true,
        cols: [[
            {field: 'withdrawal_no', title: '提现单号', width: 220},
            {field: 'project', title: '项目', width: 150, templet: function(d){ return d.project ? d.project.name : '-'; }},
            {field: 'amount', title: '申请金额', width: 120, templet: function(d){ return '¥' + parseFloat(d.amount || 0).toFixed(2); }},
            {field: 'fee_amount', title: '手续费', width: 100, templet: function(d){ return '¥' + parseFloat(d.fee_amount || 0).toFixed(2); }},
            {field: 'real_amount', title: '到账金额', width: 120, templet: function(d){ return '¥' + parseFloat(d.real_amount || 0).toFixed(2); }},
            {field: 'bank_name', title: '收款银行', width: 120},
            {field: 'bank_holder', title: '持卡人', width: 100},
            {field: 'status', title: '状态', width: 100, templet: '#statusTpl'},
            {field: 'review_remark', title: '审核备注', minWidth: 150},
            {field: 'create_time', title: '申请时间', width: 170},
            {fixed: 'right', title: '操作', width: 180, toolbar: '#actionTpl'}
        ]]
    });

    table.on('tool(withdrawalTable)', function(obj){
        var data = obj.data;
        if (obj.event === 'approve') {
            layer.confirm('确认审核通过？', function(idx){
                $.ajax({
                    url: '/admin/payment/api/settlement/withdrawals/' + data.id + '/approve',
                    type: 'POST',
                    dataType: 'json',
                    success: function(res) {
                        layer.close(idx);
                        if (res.code === 0) { layer.msg('已审核通过', {icon:1}); table.reload('withdrawalTable'); }
                        else { layer.msg(res.message, {icon:2}); }
                    }
                });
            });
        } else if (obj.event === 'reject') {
            layer.prompt({formType: 2, title: '拒绝原因'}, function(val, idx){
                $.ajax({
                    url: '/admin/payment/api/settlement/withdrawals/' + data.id + '/reject',
                    type: 'POST',
                    data: { review_remark: val },
                    dataType: 'json',
                    success: function(res) {
                        layer.close(idx);
                        if (res.code === 0) { layer.msg('已拒绝', {icon:1}); table.reload('withdrawalTable'); }
                        else { layer.msg(res.message, {icon:2}); }
                    }
                });
            });
        } else if (obj.event === 'transfer') {
            layer.confirm('确认已线下打款？', function(idx){
                $.ajax({
                    url: '/admin/payment/api/settlement/withdrawals/' + data.id + '/transfer',
                    type: 'POST',
                    dataType: 'json',
                    success: function(res) {
                        layer.close(idx);
                        if (res.code === 0) { layer.msg('已标记打款完成', {icon:1}); table.reload('withdrawalTable'); }
                        else { layer.msg(res.message, {icon:2}); }
                    }
                });
            });
        }
    });
});
</script>
</body>
</html>
