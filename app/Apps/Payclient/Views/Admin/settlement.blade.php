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
        <div class="layui-card-header">结算概览</div>
        <div class="layui-card-body" style="padding: 20px 30px;">
            <div class="layui-row layui-col-space15">
                <div class="layui-col-md3">
                    <div style="text-align:center;padding:15px;background:#f8f8f8;border-radius:4px;">
                        <div style="font-size:12px;color:#999;">累计结算</div>
                        <div style="font-size:24px;color:#333;margin-top:5px;" id="totalSettlement">¥0.00</div>
                    </div>
                </div>
                <div class="layui-col-md3">
                    <div style="text-align:center;padding:15px;background:#f8f8f8;border-radius:4px;">
                        <div style="font-size:12px;color:#999;">累计提现</div>
                        <div style="font-size:24px;color:#333;margin-top:5px;" id="totalWithdrawn">¥0.00</div>
                    </div>
                </div>
                <div class="layui-col-md3">
                    <div style="text-align:center;padding:15px;background:#e8f5e9;border-radius:4px;">
                        <div style="font-size:12px;color:#666;">可提现余额</div>
                        <div style="font-size:24px;color:#4caf50;margin-top:5px;" id="availableBalance">¥0.00</div>
                    </div>
                </div>
                <div class="layui-col-md3">
                    <div style="text-align:center;padding:15px;background:#f8f8f8;border-radius:4px;">
                        <div style="font-size:12px;color:#999;">项目费率</div>
                        <div style="font-size:24px;color:#333;margin-top:5px;" id="feeRate">0%</div>
                    </div>
                </div>
            </div>
            <div style="margin-top:15px;">
                <button type="button" class="layui-btn layui-btn-sm" id="btnWithdraw"><i class="fa fa-money"></i> 申请提现</button>
                <button type="button" class="layui-btn layui-btn-sm layui-btn-warm" id="btnSyncBalance"><i class="fa fa-refresh"></i> 同步余额</button>
            </div>
        </div>
    </div>

    <div class="layui-card" style="margin-top:15px;">
        <div class="layui-card-header">收款银行信息</div>
        <div class="layui-card-body" style="padding: 25px 40px;">
            <form class="layui-form" lay-filter="bankForm">
                <div class="layui-form-item">
                    <label class="layui-form-label"><span style="color:red;">*</span> 开户银行</label>
                    <div class="layui-input-block">
                        <input type="text" name="bank_name" lay-verify="required" placeholder="请输入开户银行名称" class="layui-input" style="max-width:400px;">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">开户支行</label>
                    <div class="layui-input-block">
                        <input type="text" name="bank_branch" placeholder="请输入开户支行" class="layui-input" style="max-width:400px;">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label"><span style="color:red;">*</span> 银行账号</label>
                    <div class="layui-input-block">
                        <input type="text" name="bank_account" lay-verify="required" placeholder="请输入银行账号" class="layui-input" style="max-width:400px;">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label"><span style="color:red;">*</span> 持卡人</label>
                    <div class="layui-input-block">
                        <input type="text" name="bank_holder" lay-verify="required" placeholder="请输入持卡人姓名" class="layui-input" style="max-width:300px;">
                    </div>
                </div>
                <div class="layui-form-item">
                    <div class="layui-input-block">
                        <button type="button" class="layui-btn layui-btn-sm layui-btn-normal" id="btnSaveBank"><i class="fa fa-save"></i> 保存银行信息</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="layui-card" style="margin-top:15px;">
        <div class="layui-card-header">提现记录</div>
        <div class="layui-card-body">
            <table id="withdrawalTable" lay-filter="withdrawalTable"></table>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery', 'layer'], function(){
    var table = layui.table,
        form = layui.form,
        $ = layui.jquery,
        layer = layui.layer;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    function loadBalance() {
        $.get('/admin/payclient/api/settlement/balance', function(res) {
            if (res.code === 0 && res.data) {
                var d = res.data;
                $('#totalSettlement').text('¥' + (parseFloat(d.total_settlement) || 0).toFixed(2));
                $('#totalWithdrawn').text('¥' + (parseFloat(d.total_withdrawn) || 0).toFixed(2));
                $('#availableBalance').text('¥' + (parseFloat(d.available_balance) || 0).toFixed(2));
                var feeRate = parseFloat(d.fee_rate) || 0;
                if (parseInt(d.fee_type) === 1) {
                    $('#feeRate').text('¥' + (parseFloat(d.fixed_fee) || 0).toFixed(2) + '/笔');
                } else {
                    $('#feeRate').text((feeRate * 100).toFixed(2) + '%');
                }
            }
        });
    }

    function loadBankInfo() {
        $.get('/admin/payclient/api/settlement/bank-info', function(res) {
            if (res.code === 0 && res.data) {
                var d = res.data;
                $('input[name="bank_name"]').val(d.bank_name || '');
                $('input[name="bank_branch"]').val(d.bank_branch || '');
                $('input[name="bank_account"]').val(d.bank_account || '');
                $('input[name="bank_holder"]').val(d.bank_holder || '');
            }
        });
    }

    loadBalance();
    loadBankInfo();

    table.render({
        elem: '#withdrawalTable',
        url: '/admin/payclient/api/settlement/withdrawals',
        page: true,
        cols: [[
            {field: 'withdrawal_no', title: '提现单号', width: 220},
            {field: 'amount', title: '申请金额', width: 120, templet: function(d){ return '¥' + parseFloat(d.amount || 0).toFixed(2); }},
            {field: 'fee_amount', title: '手续费', width: 100, templet: function(d){ return '¥' + parseFloat(d.fee_amount || 0).toFixed(2); }},
            {field: 'real_amount', title: '到账金额', width: 120, templet: function(d){ return '¥' + parseFloat(d.real_amount || 0).toFixed(2); }},
            {field: 'status', title: '状态', width: 100, templet: function(d){
                var map = {0:'待审核',1:'审核通过',2:'已打款',3:'已拒绝'};
                var colorMap = {0:'layui-bg-blue',1:'layui-bg-orange',2:'layui-bg-green',3:'layui-bg-red'};
                return '<span class="layui-badge ' + (colorMap[d.status]||'') + '">' + (map[d.status]||'未知') + '</span>';
            }},
            {field: 'review_remark', title: '备注', minWidth: 150},
            {field: 'create_time', title: '申请时间', width: 170}
        ]]
    });

    $('#btnSyncBalance').on('click', function(){ loadBalance(); layer.msg('余额已同步', {icon:1}); });

    $('#btnWithdraw').on('click', function(){
        layer.prompt({formType: 0, title: '请输入提现金额', value: '', maxlength: 12}, function(val, idx){
            var amount = parseFloat(val);
            if (isNaN(amount) || amount <= 0) {
                layer.msg('请输入有效金额', {icon:2});
                return;
            }
            var loadIdx = layer.load();
            $.ajax({
                url: '/admin/payclient/api/settlement/withdraw',
                type: 'POST',
                data: { amount: amount },
                dataType: 'json',
                success: function(res) {
                    layer.close(loadIdx);
                    layer.close(idx);
                    if (res.code === 0) {
                        layer.msg('提现申请已提交', {icon:1}, function(){
                            loadBalance();
                            table.reload('withdrawalTable');
                        });
                    } else {
                        layer.msg(res.message, {icon:2});
                    }
                },
                error: function(){ layer.close(loadIdx); layer.msg('请求失败', {icon:2}); }
            });
        });
    });

    $('#btnSaveBank').on('click', function(){
        var data = {
            bank_name: $('input[name="bank_name"]').val(),
            bank_branch: $('input[name="bank_branch"]').val(),
            bank_account: $('input[name="bank_account"]').val(),
            bank_holder: $('input[name="bank_holder"]').val()
        };
        if (!data.bank_name || !data.bank_account || !data.bank_holder) {
            layer.msg('请填写必填项', {icon:2});
            return;
        }
        var loadIdx = layer.load();
        $.ajax({
            url: '/admin/payclient/api/settlement/bank-info',
            type: 'POST',
            data: data,
            dataType: 'json',
            success: function(res) {
                layer.close(loadIdx);
                if (res.code === 0) { layer.msg('银行信息已保存', {icon:1}); }
                else { layer.msg(res.message, {icon:2}); }
            },
            error: function(){ layer.close(loadIdx); layer.msg('请求失败', {icon:2}); }
        });
    });
});
</script>
</body>
</html>
