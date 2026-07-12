<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>退款管理</title>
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
            <form class="layui-form" lay-filter="refundSearch">
                <div class="layui-inline">
                    <input type="text" name="refund_no" placeholder="退款号" class="layui-input" style="width:180px;">
                </div>
                <div class="layui-inline">
                    <select name="channel">
                        <option value="">全部渠道</option>
                        <option value="wechat">微信支付</option>
                        <option value="alipay">支付宝</option>
                        <option value="qqpay">QQ钱包</option>
                        <option value="unionpay">银联支付</option>
                    </select>
                </div>
                <div class="layui-inline">
                    <select name="status">
                        <option value="">全部状态</option>
                        <option value="0">待审核</option>
                        <option value="1">退款中</option>
                        <option value="2">已退款</option>
                        <option value="3">退款失败</option>
                        <option value="4">审核拒绝</option>
                    </select>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn" lay-submit lay-filter="search"><i class="fa fa-search"></i> 搜索</button>
                    <button type="reset" class="layui-btn layui-btn-primary"><i class="fa fa-refresh"></i> 重置</button>
                </div>
            </form>
        </div>
    </div>

    <div class="layui-card">
        <div class="layui-card-body">
            <table id="refundTable" lay-filter="refundTable"></table>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery'], function(){
    var table = layui.table;
    var form = layui.form;
    var $ = layui.jquery;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    table.render({
        elem: '#refundTable',
        url: '/admin/onlinepay/api/refunds',
        page: true,
        limit: 15,
        cols: [[
            {field: 'id', title: 'ID', width: 60, align: 'center'},
            {field: 'refund_no', title: '退款号', minWidth: 180},
            {field: 'channel', title: '渠道', width: 90, align: 'center', templet: function(d){
                var map = {wechat:'微信',alipay:'支付宝',qqpay:'QQ钱包',unionpay:'银联'};
                return map[d.channel] || d.channel;
            }},
            {field: 'refund_amount', title: '退款金额', width: 110, align: 'center'},
            {field: 'reason', title: '原因', minWidth: 120},
            {field: 'status', title: '状态', width: 100, align: 'center', templet: function(d){
                var map = {0:'待审核',1:'退款中',2:'已退款',3:'退款失败',4:'审核拒绝'};
                var colorMap = {0:'#1e9fff',1:'#ffb800',2:'#16b777',3:'#ff5722',4:'#999'};
                return '<span style="color:'+colorMap[d.status]+'">'+map[d.status]+'</span>';
            }},
            {field: 'create_time', title: '创建时间', width: 170, align: 'center'},
            {title: '操作', width: 200, align: 'center', toolbar: '#refundBar'}
        ]]
    });

    table.on('tool(refundTable)', function(obj){
        if(obj.event === 'detail'){
            layer.open({type:2, title:'退款详情', area:['800px','500px'], content:'/admin/onlinepay/refunds/'+obj.data.id});
        }
        if(obj.event === 'approve' && obj.data.status === 0){
            var html = '<form class="layui-form" style="padding:20px 30px 0;">'
                + '<div class="layui-form-item"><label class="layui-form-label">审核备注</label><div class="layui-input-block"><textarea name="review_remark" class="layui-textarea" placeholder="审核备注（选填）"></textarea></div></div>'
                + '<div class="layui-form-item" style="text-align:center;margin-top:15px;"><button type="button" class="layui-btn" id="btnApprove">确认通过</button></div>'
                + '</form>';
            layer.open({
                type: 1, title: '审核通过', area: ['450px', '250px'], content: html,
                success: function(layero){
                    layero.find('#btnApprove').on('click', function(){
                        var remark = layero.find('[name="review_remark"]').val();
                        $.ajax({
                            url: '/admin/onlinepay/api/refunds/'+obj.data.id+'/approve',
                            type: 'PUT',
                            contentType: 'application/json',
                            data: JSON.stringify({review_remark: remark}),
                            success: function(res){
                                if(res.code === 0){ layer.msg('审核通过，退款已执行'); table.reload('refundTable'); layer.closeAll(); }
                                else { layer.msg(res.message || '操作失败'); }
                            }
                        });
                    });
                }
            });
        }
        if(obj.event === 'reject' && obj.data.status === 0){
            var html = '<form class="layui-form" style="padding:20px 30px 0;">'
                + '<div class="layui-form-item"><label class="layui-form-label">拒绝原因</label><div class="layui-input-block"><textarea name="review_remark" class="layui-textarea" placeholder="请输入拒绝原因" required lay-verify="required"></textarea></div></div>'
                + '<div class="layui-form-item" style="text-align:center;margin-top:15px;"><button type="button" class="layui-btn layui-btn-danger" id="btnReject">确认拒绝</button></div>'
                + '</form>';
            layer.open({
                type: 1, title: '拒绝退款', area: ['450px', '250px'], content: html,
                success: function(layero){
                    layero.find('#btnReject').on('click', function(){
                        var remark = layero.find('[name="review_remark"]').val();
                        if(!remark){ layer.msg('请输入拒绝原因'); return; }
                        $.ajax({
                            url: '/admin/onlinepay/api/refunds/'+obj.data.id+'/reject',
                            type: 'PUT',
                            contentType: 'application/json',
                            data: JSON.stringify({review_remark: remark}),
                            success: function(res){
                                if(res.code === 0){ layer.msg('已拒绝退款'); table.reload('refundTable'); layer.closeAll(); }
                                else { layer.msg(res.message || '操作失败'); }
                            }
                        });
                    });
                }
            });
        }
        if(obj.event === 'sync' && obj.data.status === 1){
            $.ajax({
                url: '/admin/onlinepay/api/refunds/'+obj.data.id+'/sync',
                type: 'PUT',
                success: function(res){
                    layer.msg(res.message || '同步完成');
                    table.reload('refundTable');
                }
            });
        }
    });

    form.on('submit(search)', function(data){
        table.reload('refundTable', {where: data.field, page: {curr: 1}});
        return false;
    });
});
</script>

<script type="text/html" id="refundBar">
@verbatim
    <a class="layui-btn layui-btn-xs" lay-event="detail">详情</a>
    {{# if(d.status === 0){ }}
    <a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="approve">通过</a>
    <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="reject">拒绝</a>
    {{# } }}
    {{# if(d.status === 1){ }}
    <a class="layui-btn layui-btn-xs layui-btn-warm" lay-event="sync">同步状态</a>
    {{# } }}
@endverbatim
</script>
</body>
</html>
