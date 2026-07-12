<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>预约管理</title>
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
            <form class="layui-form" action="">
                <div class="layui-row layui-col-space10">
                    <div class="layui-col-md2">
                        <input type="text" name="keyword" placeholder="订单号/患者/手机号" class="layui-input" autocomplete="off">
                    </div>
                    <div class="layui-col-md2">
                        <select name="status">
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
                        <select name="institution_id" id="search-institution" lay-search>
                            <option value="">全部机构</option>
                        </select>
                    </div>
                    <div class="layui-col-md2">
                        <input type="text" name="appointment_date_start" id="appointment_date_start" placeholder="预约开始" class="layui-input" autocomplete="off">
                    </div>
                    <div class="layui-col-md2">
                        <input type="text" name="appointment_date_end" id="appointment_date_end" placeholder="预约结束" class="layui-input" autocomplete="off">
                    </div>
                    <div class="layui-col-md2">
                        <button class="layui-btn layui-btn-sm" lay-submit lay-filter="search"><i class="layui-icon layui-icon-search"></i> 搜索</button>
                        <button type="reset" class="layui-btn layui-btn-primary layui-btn-sm"><i class="layui-icon layui-icon-refresh"></i> 重置</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="layui-card">
        <div class="layui-card-body">
            <table id="appointment-table" lay-filter="appointment-table"></table>
        </div>
    </div>

    <script type="text/html" id="appointment-bar">
        <div class="layui-btn-container">
            <a class="layui-btn layui-btn-xs" lay-event="more">操作 <i class="layui-icon layui-icon-down"></i></a>
        </div>
    </script>

    @verbatim
    <script type="text/html" id="appointment-status-tpl">
        {{# if(d.status === 0){ }}<span class="layui-badge layui-bg-blue">待确认</span>{{# }else if(d.status === 1){ }}<span class="layui-badge layui-bg-green">已确认</span>{{# }else if(d.status === 2){ }}<span class="layui-badge layui-bg-cyan">已到诊</span>{{# }else if(d.status === 3){ }}<span class="layui-badge layui-bg-orange">就诊中</span>{{# }else if(d.status === 4){ }}<span class="layui-badge">已完成</span>{{# }else if(d.status === 5){ }}<span class="layui-badge layui-bg-gray">已过期</span>{{# }else if(d.status === 6){ }}<span class="layui-badge">爽约</span>{{# }else if(d.status === 7){ }}<span class="layui-badge layui-bg-gray">已取消</span>{{# } }}
    </script>
    <script type="text/html" id="appointment-pay-tpl">
        {{# if(d.pay_status === 0){ }}<span class="layui-badge layui-bg-gray">无需支付</span>{{# }else if(d.pay_status === 1){ }}<span class="layui-badge layui-bg-orange">待支付</span>{{# }else if(d.pay_status === 2){ }}<span class="layui-badge layui-bg-green">已支付</span>{{# }else if(d.pay_status === 3){ }}<span class="layui-badge">已退款</span>{{# } }}
    </script>
    <script type="text/html" id="appointment-date-tpl">
        {{# if(d.appointment_date){ }}{{ d.appointment_date.substring(0, 10) }}{{# } }}
    </script>
    @endverbatim
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
    layui.use(['table', 'form', 'jquery', 'common', 'dropdown', 'laydate'], function() {
        var table = layui.table;
        var form = layui.form;
        var $ = layui.jquery;
        var dropdown = layui.dropdown;
        var laydate = layui.laydate;

        $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

        laydate.render({ elem: '#appointment_date_start', type: 'date' });
        laydate.render({ elem: '#appointment_date_end', type: 'date' });

        // 加载机构下拉
        $.ajax({
            url: '/admin/cmspro/appointment/api/institutions/all',
            type: 'GET', dataType: 'json',
            success: function(res) {
                if (res.code === 0 && res.data) {
                    var html = '<option value="">全部机构</option>';
                    res.data.forEach(function(item) { html += '<option value="' + item.id + '">' + item.name + '</option>'; });
                    $('#search-institution').html(html);
                    form.render('select');
                }
            }
        });

        var cols = [[
            { title: 'ID', field: 'id', align: 'center', sort: true },
            { title: '订单号', field: 'order_no', align: 'center' },
            { title: '患者', field: 'patient_name', align: 'center' },
            { title: '机构', field: 'institution_name', align: 'center' },
            { title: '医生', field: 'doctor_name', align: 'center' },
            { title: '科室', field: 'department_name', align: 'center' },
            { title: '预约日期', field: 'appointment_date', align: 'center', sort: true, templet: '#appointment-date-tpl' },
            { title: '时段', field: 'time_slot', align: 'center' },
            { title: '诊金', field: 'consultation_fee', align: 'center' },
            { title: '预约状态', field: 'status', align: 'center', templet: '#appointment-status-tpl' },
            { title: '支付状态', field: 'pay_status', align: 'center', templet: '#appointment-pay-tpl' },
            { title: '操作', toolbar: '#appointment-bar', align: 'center', fixed: 'right' }
        ]];

        var inst = table.render({
            elem: '#appointment-table',
            url: '/admin/cmspro/appointment/api/appointments',
            page: { layout: ['count', 'prev', 'page', 'next', 'limit'], groups: 5, limit: 20, limits: [10, 20, 50, 100] },
            cols: cols, skin: false,
            defaultToolbar: [{ title: '刷新', layEvent: 'refresh', icon: 'layui-icon-refresh' }, 'filter', 'print', 'exports'],
            parseData: function(res) {
                return {
                    "code": res.code === 0 ? 0 : 1,
                    "msg": res.message || "",
                    "count": res.data && res.data.pagination ? res.data.pagination.total : 0,
                    "data": res.data ? res.data.items : []
                };
            }
        });

        form.on('submit(search)', function(data) {
            table.reload('appointment-table', { where: data.field, page: { curr: 1 } });
            return false;
        });

        table.on('tool(' + inst.config.id + ')', function(obj) {
            if (obj.event === 'more') {
                var actions = [{ title: '详情', id: 'detail' }];
                if (obj.data.status === 0) { actions.push({ title: '确认', id: 'confirm' }); }
                // 取消：待确认、已确认状态可取消
                if (obj.data.status === 0 || obj.data.status === 1) { actions.push({ title: '取消', id: 'cancel' }); }
                if (obj.data.status === 1) { actions.push({ title: '到诊', id: 'arrive' }); }
                // 退款：在线支付且已支付的预约可退款
                if (obj.data.pay_status === 2) { actions.push({ title: '退款', id: 'refund' }); }
                dropdown.render({
                    elem: this, show: true, align: 'right',
                    data: actions,
                    click: function(menudata) {
                        if (menudata.id === 'detail') {
                            layer.open({ type: 2, title: '预约详情', shade: 0.1, area: ['700px', '600px'], content: '/admin/cmspro/appointment/appointments/detail?id=' + obj.data.id });
                        } else if (menudata.id === 'confirm') {
                            layer.confirm('确定确认该预约？', { icon: 3, title: '操作提示', btn: ['确定', '取消'] }, function(index) {
                                layer.close(index);
                                var loading = layer.load();
                                $.ajax({
                                    url: '/admin/cmspro/appointment/api/appointments/' + obj.data.id + '/confirm',
                                    type: 'PUT', dataType: 'json', contentType: 'application/json',
                                    success: function(res) {
                                        layer.close(loading);
                                        if (res.code === 0) { layer.msg('确认成功', { icon: 1, time: 1000 }, function() { table.reload('appointment-table'); }); }
                                        else { layer.msg(res.message || '操作失败', { icon: 2, time: 1000 }); }
                                    },
                                    error: function() { layer.close(loading); layer.msg('请求失败', { icon: 2, time: 1000 }); }
                                });
                            });
                        } else if (menudata.id === 'cancel') {
                            layer.prompt({ formType: 0, title: '请输入取消原因' }, function(value, index) {
                                if (!value || !value.trim()) { layer.msg('取消原因不能为空', { icon: 2, time: 1000 }); return; }
                                layer.close(index);
                                var loading = layer.load();
                                $.ajax({
                                    url: '/admin/cmspro/appointment/api/appointments/' + obj.data.id + '/cancel',
                                    type: 'PUT', dataType: 'json', contentType: 'application/json',
                                    data: JSON.stringify({ cancel_reason: value }),
                                    success: function(res) {
                                        layer.close(loading);
                                        if (res.code === 0) { layer.msg('取消成功', { icon: 1, time: 1000 }, function() { table.reload('appointment-table'); }); }
                                        else { layer.msg(res.message || '操作失败', { icon: 2, time: 1000 }); }
                                    },
                                    error: function() { layer.close(loading); layer.msg('请求失败', { icon: 2, time: 1000 }); }
                                });
                            });
                        } else if (menudata.id === 'arrive') {
                            layer.confirm('确定确认到诊？', { icon: 3, title: '操作提示', btn: ['确定', '取消'] }, function(index) {
                                layer.close(index);
                                var loading = layer.load();
                                $.ajax({
                                    url: '/admin/cmspro/appointment/api/appointments/' + obj.data.id + '/arrive',
                                    type: 'PUT', dataType: 'json', contentType: 'application/json',
                                    success: function(res) {
                                        layer.close(loading);
                                        if (res.code === 0) { layer.msg('到诊确认成功', { icon: 1, time: 1000 }, function() { table.reload('appointment-table'); }); }
                                        else { layer.msg(res.message || '操作失败', { icon: 2, time: 1000 }); }
                                    },
                                    error: function() { layer.close(loading); layer.msg('请求失败', { icon: 2, time: 1000 }); }
                                });
                            });
                        } else if (menudata.id === 'refund') {
                            layer.prompt({ formType: 0, title: '请输入退款理由' }, function(value, index) {
                                if (!value || !value.trim()) { layer.msg('退款理由不能为空', { icon: 2, time: 1000 }); return; }
                                layer.close(index);
                                var loading = layer.load();
                                $.ajax({
                                    url: '/admin/cmspro/appointment/api/appointments/' + obj.data.id + '/refund',
                                    type: 'PUT', dataType: 'json', contentType: 'application/json',
                                    data: JSON.stringify({ refund_reason: value }),
                                    success: function(res) {
                                        layer.close(loading);
                                        if (res.code === 0) { layer.msg('退款申请已提交', { icon: 1, time: 1000 }, function() { table.reload('appointment-table'); }); }
                                        else { layer.msg(res.message || '操作失败', { icon: 2, time: 1000 }); }
                                    },
                                    error: function() { layer.close(loading); layer.msg('请求失败', { icon: 2, time: 1000 }); }
                                });
                            });
                        }
                    }
                });
            }
        });
    });
</script>
</body>
</html>
