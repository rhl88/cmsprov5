<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>提现审核</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
</head>
<body>
<div class="pear-container">
    <table id="withdrawalsTable" lay-filter="withdrawalsTable"></table>
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'jquery', 'layer'], function(){
    var table = layui.table, $ = layui.jquery, layer = layui.layer;
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    table.render({
        elem: '#withdrawalsTable',
        url: '/admin/appstore/api/withdrawals',
        page: true,
        limit: 15,
        cols: [[
            {field: 'id', title: 'ID', width: 60},
            {field: 'developer', title: '开发者', width: 120, templet: function(d){ return d.developer ? d.developer.username : '-'; }},
            {field: 'amount', title: '提现金额', width: 110, templet: function(d){ return '¥' + parseFloat(d.amount||0).toFixed(2); }},
            {field: 'account_type', title: '收款方式', width: 90, templet: function(d){ var m={'bank':'银行卡','alipay':'支付宝','wechat':'微信'}; return m[d.account_type]||d.account_type; }},
            {field: 'account_name', title: '收款人', width: 100},
            {field: 'status', title: '状态', width: 90, templet: function(d){ var s=['待审核','已通过','已拒绝','已转账']; var c=['layui-bg-blue','layui-bg-green','layui-bg-red','layui-bg-green']; return '<span class="layui-badge '+c[d.status]+'">'+s[d.status]+'</span>'; }},
            {field: 'create_time', title: '申请时间', width: 160},
            {title: '操作', width: 200, toolbar: '#opBar'}
        ]],
        parseData: function(res) {
            if (res.code !== 0) return {code:1, msg:res.message, count:0, data:[]};
            return {
                code: 0,
                msg: '',
                count: res.data.pagination.total,
                data: res.data.items
            };
        }
    });

    table.on('tool(withdrawalsTable)', function(obj){
        var data = obj.data;
        if (obj.event === 'approve') {
            layer.confirm('确定通过此提现申请？', {icon:3}, function(idx){
                layer.close(idx);
                $.ajax({url:'/admin/appstore/api/withdrawals/'+data.id+'/approve',type:'PUT',
                    success:function(res){ if(res.code===0){ layer.msg('已通过',{icon:1}); table.reload('withdrawalsTable'); } else { layer.msg(res.message,{icon:2}); } }
                });
            });
        } else if (obj.event === 'reject') {
            layer.prompt({title:'拒绝原因',formType:2}, function(text, idx){
                layer.close(idx);
                $.ajax({url:'/admin/appstore/api/withdrawals/'+data.id+'/reject',type:'PUT',data:{review_remark:text},
                    success:function(res){ if(res.code===0){ layer.msg('已拒绝',{icon:1}); table.reload('withdrawalsTable'); } else { layer.msg(res.message,{icon:2}); } }
                });
            });
        } else if (obj.event === 'transfer') {
            layer.prompt({title:'转账凭证号',formType:0}, function(text, idx){
                layer.close(idx);
                $.ajax({url:'/admin/appstore/api/withdrawals/'+data.id+'/transfer',type:'PUT',data:{transfer_no:text},
                    success:function(res){ if(res.code===0){ layer.msg('已标记转账',{icon:1}); table.reload('withdrawalsTable'); } else { layer.msg(res.message,{icon:2}); } }
                });
            });
        }
    });
});
</script>
<script type="text/html" id="opBar">
@verbatim
{{# if(d.status === 0){ }}
<button class="layui-btn layui-btn-xs" lay-event="approve">通过</button>
<button class="layui-btn layui-btn-xs layui-btn-danger" lay-event="reject">拒绝</button>
{{# } else if(d.status === 1){ }}
<button class="layui-btn layui-btn-xs layui-btn-normal" lay-event="transfer">标记转账</button>
{{# } }}
@endverbatim
</script>
</body>
</html>
