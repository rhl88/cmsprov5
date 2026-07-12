<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>路由规则表单</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-body" style="padding:20px;">
            <form class="layui-form" lay-filter="routingForm">
                <input type="hidden" name="id" id="ruleId" value="">
                <div class="layui-form-item">
                    <label class="layui-form-label">规则名称</label>
                    <div class="layui-input-block">
                        <input type="text" name="name" placeholder="规则名称" class="layui-input" lay-verify="required">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">项目</label>
                    <div class="layui-input-block">
                        <select name="project_id" id="selectProject" lay-verify="required">
                            <option value="">请选择项目</option>
                        </select>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">支付方式</label>
                    <div class="layui-input-block">
                        <select name="pay_method" id="selectPayMethod">
                            <option value="">不限</option>
                            <option value="wechat">微信支付</option>
                            <option value="alipay">支付宝</option>
                            <option value="unionpay">银联支付</option>
                            <option value="qqpay">QQ钱包</option>
                            <option value="kuaishou">快手支付</option>
                            <option value="baidu">百度支付</option>
                            <option value="meituan">美团支付</option>
                            <option value="bestpay">翼支付</option>
                        </select>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">优先级</label>
                    <div class="layui-input-inline" style="width:150px;">
                        <input type="number" name="priority" value="0" placeholder="数值越小优先级越高" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">权重</label>
                    <div class="layui-input-inline" style="width:150px;">
                        <input type="number" name="weight" value="100" placeholder="权重值" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">金额范围</label>
                    <div class="layui-input-inline" style="width:150px;">
                        <input type="number" name="amount_min" step="0.01" placeholder="最小金额" class="layui-input">
                    </div>
                    <div class="layui-form-mid">-</div>
                    <div class="layui-input-inline" style="width:150px;">
                        <input type="number" name="amount_max" step="0.01" placeholder="最大金额" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">时间范围</label>
                    <div class="layui-input-inline" style="width:120px;">
                        <input type="text" name="time_start" id="timeStart" placeholder="开始时间" class="layui-input">
                    </div>
                    <div class="layui-form-mid">-</div>
                    <div class="layui-input-inline" style="width:120px;">
                        <input type="text" name="time_end" id="timeEnd" placeholder="结束时间" class="layui-input">
                    </div>
                </div>

                <div class="layui-form-item" style="text-align:center;margin-top:20px;">
                    <button class="layui-btn" lay-submit lay-filter="btnSave">保存</button>
                    <button type="reset" class="layui-btn layui-btn-primary">重置</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'jquery', 'layer', 'laydate'], function(){
    var form = layui.form,
        $ = layui.jquery,
        layer = layui.layer,
        laydate = layui.laydate;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    var ruleId = null;
    var isEdit = false;

    laydate.render({ elem: '#timeStart', type: 'time', format: 'HH:mm' });
    laydate.render({ elem: '#timeEnd', type: 'time', format: 'HH:mm' });

    $.get('/admin/payment/api/projects/simple', function(res) {
        if (res.code === 0) {
            (res.data || []).forEach(function(p) {
                $('#selectProject').append('<option value="'+p.id+'">'+p.name+'</option>');
            });
            form.render('select');
            loadRuleData();
        }
    });

    function loadRuleData() {
        var params = new URLSearchParams(window.location.search);
        var id = params.get('id');
        if (id) {
            ruleId = id;
            isEdit = true;
            $.get('/admin/payment/api/routing/' + id, function(res) {
                if (res.code === 0 && res.data) {
                    var d = res.data;
                    form.val('routingForm', {
                        name: d.name,
                        project_id: d.project_id,
                        pay_method: d.pay_method || '',
                        priority: d.priority,
                        weight: d.weight,
                        amount_min: d.amount_min,
                        amount_max: d.amount_max,
                        time_start: d.time_start || '',
                        time_end: d.time_end || ''
                    });
                    $('#ruleId').val(id);
                    form.render('select');
                }
            });
        }
    }

    form.on('submit(btnSave)', function(data) {
        var url = isEdit ? '/admin/payment/api/routing/' + ruleId : '/admin/payment/api/routing';
        var method = isEdit ? 'PUT' : 'POST';
        $.ajax({
            url: url, type: method, contentType: 'application/json',
            data: JSON.stringify(data.field),
            success: function(res) {
                if (res.code === 0) {
                    layer.msg('保存成功', {icon:1}, function() {
                        var parentIndex = parent.layer.getFrameIndex(window.name);
                        parent.layer.close(parentIndex);
                        parent.layui.table.reload('routing-table');
                    });
                } else {
                    layer.msg(res.message || '保存失败', {icon:2});
                }
            },
            error: function() { layer.msg('请求失败', {icon:2}); }
        });
        return false;
    });
});
</script>
</body>
</html>
