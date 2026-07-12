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
</head>
<style>
    .detail-table { width: 100%; }
    .detail-table td { padding: 8px 12px; border-bottom: 1px solid #f0f0f0; }
    .detail-table .label { width: 120px; color: #666; text-align: right; font-weight: 500; }
    .section-title { font-size: 16px; font-weight: 600; padding: 10px 0; border-bottom: 2px solid #1e9fff; margin-bottom: 10px; }
    .status-badge { display: inline-block; padding: 2px 8px; border-radius: 2px; font-size: 12px; }
    .visit-item { padding: 12px 0; border-bottom: 1px solid #f0f0f0; }
    .visit-item:last-child { border-bottom: none; }
    .visit-item .visit-content { font-size: 14px; color: #333; margin-bottom: 6px; }
    .visit-item .visit-meta { font-size: 12px; color: #999; }
    .visit-result { display: inline-block; padding: 1px 6px; border-radius: 2px; font-size: 12px; margin-right: 8px; }
    .visit-result-1 { background: #e8f5e9; color: #2e7d32; }
    .visit-result-2 { background: #ffebee; color: #c62828; }
    .visit-result-3 { background: #fff3e0; color: #e65100; }
    .visit-empty { text-align: center; color: #999; padding: 30px 0; }
</style>
<body>
<div style="padding: 15px;">
    <div id="detail-content">
        <div class="layui-card">
            <div class="layui-card-header section-title">预约信息</div>
            <div class="layui-card-body">
                <table class="detail-table">
                    <tr><td class="label">订单号</td><td id="order_no">-</td><td class="label">预约状态</td><td id="status_text">-</td></tr>
                    <tr><td class="label">预约日期</td><td id="appointment_date">-</td><td class="label">预约时段</td><td id="time_slot">-</td></tr>
                    <tr><td class="label">诊金</td><td id="consultation_fee">-</td><td class="label">支付状态</td><td id="pay_status_text">-</td></tr>
                    <tr><td class="label">创建时间</td><td id="create_time">-</td><td class="label">确认时间</td><td id="confirmed_at">-</td></tr>
                    <tr><td class="label">取消时间</td><td id="cancelled_at">-</td><td class="label">取消原因</td><td id="cancel_reason">-</td></tr>
                    <tr><td class="label">备注</td><td id="remark" colspan="3">-</td></tr>
                </table>
            </div>
        </div>

        <div class="layui-card">
            <div class="layui-card-header section-title">患者信息</div>
            <div class="layui-card-body">
                <table class="detail-table">
                    <tr><td class="label">姓名</td><td id="patient_name">-</td><td class="label">性别</td><td id="patient_gender">-</td></tr>
                    <tr><td class="label">手机号</td><td id="patient_phone">-</td><td class="label">身份证</td><td id="patient_id_card">-</td></tr>
                </table>
            </div>
        </div>

        <div class="layui-card">
            <div class="layui-card-header section-title">医生/机构信息</div>
            <div class="layui-card-body">
                <table class="detail-table">
                    <tr><td class="label">医生</td><td id="doctor_name">-</td><td class="label">职称</td><td id="doctor_title">-</td></tr>
                    <tr><td class="label">科室</td><td id="department_name">-</td><td class="label">机构</td><td id="institution_name">-</td></tr>
                </table>
            </div>
        </div>

        <div class="layui-card">
            <div class="layui-card-header section-title">操作日志</div>
            <div class="layui-card-body">
                <table id="log-table" lay-filter="log-table"></table>
            </div>
        </div>

        <div class="layui-card">
            <div class="layui-card-header section-title">
                回访记录
                <button class="layui-btn layui-btn-sm layui-btn-normal" style="float:right; margin-top:-5px;" id="btn-add-visit"><i class="layui-icon layui-icon-add-1"></i> 新增回访</button>
            </div>
            <div class="layui-card-body">
                <div id="visit-list">
                    <div class="visit-empty">暂无回访记录</div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
    layui.use(['table', 'jquery', 'form', 'laydate'], function() {
        var table = layui.table;
        var $ = layui.jquery;
        var form = layui.form;
        var laydate = layui.laydate;

        $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

        var appointmentId = new URLSearchParams(window.location.search).get('id');
        if (!appointmentId) { layer.msg('缺少预约ID', { icon: 2 }); return; }

        var statusMap = { 0: '待确认', 1: '已确认', 2: '已到诊', 3: '就诊中', 4: '已完成', 5: '已过期', 6: '爽约', 7: '已取消' };
        var payStatusMap = { 0: '无需支付', 1: '待支付', 2: '已支付', 3: '已退款' };
        var genderMap = { 0: '未知', 1: '男', 2: '女' };
        var visitResultMap = { 1: '有效', 2: '无效', 3: '待跟进' };

        $.ajax({
            url: '/admin/cmspro/appointment/api/appointments/' + appointmentId,
            type: 'GET', dataType: 'json',
            success: function(res) {
                if (res.code === 0 && res.data) {
                    var d = res.data;
                    $('#order_no').text(d.order_no || '-');
                    $('#status_text').html('<span class="status-badge">' + (statusMap[d.status] || '未知') + '</span>');
                    $('#appointment_date').text(d.appointment_date || '-');
                    $('#time_slot').text((d.time_slot_start || '') + ' - ' + (d.time_slot_end || ''));
                    $('#consultation_fee').text(d.consultation_fee ? '¥' + d.consultation_fee : '-');
                    $('#pay_status_text').text(payStatusMap[d.pay_status] || '-');
                    $('#create_time').text(d.create_time || '-');
                    $('#confirmed_at').text(d.confirmed_at || '-');
                    $('#cancelled_at').text(d.cancelled_at || '-');
                    $('#cancel_reason').text(d.cancel_reason || '-');
                    $('#remark').text(d.remark || '-');

                    if (d.patient) {
                        $('#patient_name').text(d.patient.name || '-');
                        $('#patient_gender').text(genderMap[d.patient.gender] || '-');
                        $('#patient_phone').text(d.patient.phone || '-');
                        $('#patient_id_card').text(d.patient.id_card || '-');
                    }
                    if (d.doctor) { $('#doctor_name').text(d.doctor.name || '-'); $('#doctor_title').text(d.doctor.title || '-'); }
                    if (d.department) { $('#department_name').text(d.department.name || '-'); }
                    if (d.institution) { $('#institution_name').text(d.institution.name || '-'); }

                    // 操作日志
                    if (d.logs && d.logs.length > 0) {
                        table.render({
                            elem: '#log-table',
                            data: d.logs,
                            cols: [[
                                { title: '操作', field: 'action', align: 'center', width: 120 },
                                { title: '原状态', field: 'old_status', align: 'center', width: 100, templet: function(d) { return statusMap[d.old_status] || '-'; } },
                                { title: '新状态', field: 'new_status', align: 'center', width: 100, templet: function(d) { return statusMap[d.new_status] || '-'; } },
                                { title: '操作人类型', field: 'operator_type', align: 'center', width: 100 },
                                { title: '备注', field: 'remark', align: 'center', minWidth: 140 },
                                { title: '时间', field: 'create_time', align: 'center', width: 170 }
                            ]],
                            skin: false
                        });
                    }
                }
            }
        });

        // 加载回访记录
        function loadVisits() {
            $.ajax({
                url: '/admin/cmspro/appointment/api/visits',
                type: 'GET',
                dataType: 'json',
                data: { appointment_id: appointmentId },
                success: function(res) {
                    if (res.code === 0 && res.data && res.data.length > 0) {
                        var html = '';
                        $.each(res.data, function(i, v) {
                            html += '<div class="visit-item">';
                            html += '  <div class="visit-content">' + (v.content || '') + '</div>';
                            html += '  <div class="visit-meta">';
                            html += '    <span class="visit-result visit-result-' + v.result + '">' + (visitResultMap[v.result] || '未知') + '</span>';
                            if (v.next_visit_time) {
                                html += '    <span>下次回访：' + v.next_visit_time + '</span>';
                            }
                            html += '    <span style="margin-left:12px;">' + (v.create_time || '') + '</span>';
                            html += '    <a href="javascript:;" class="layui-btn layui-btn-xs" onclick="editVisit(' + v.id + ',\'' + escapeHtml(v.content) + '\',' + v.result + ',\'' + (v.next_visit_time || '') + '\')">编辑</a>';
                            html += '    <a href="javascript:;" class="layui-btn layui-btn-xs layui-btn-danger" onclick="deleteVisit(' + v.id + ')">删除</a>';
                            html += '  </div>';
                            html += '</div>';
                        });
                        $('#visit-list').html(html);
                    } else {
                        $('#visit-list').html('<div class="visit-empty">暂无回访记录</div>');
                    }
                }
            });
        }

        function escapeHtml(str) {
            return str.replace(/'/g, "\\'").replace(/"/g, '&quot;');
        }

        loadVisits();

        // 新增回访
        $('#btn-add-visit').on('click', function() {
            layer.open({
                type: 1,
                title: '新增回访记录',
                area: ['500px', '380px'],
                content: '<form class="layui-form" lay-filter="visitForm" style="padding:20px;">' +
                    '<div class="layui-form-item"><label class="layui-form-label">回访内容</label><div class="layui-input-block"><textarea name="content" class="layui-textarea" rows="4" placeholder="请输入回访内容" lay-verify="required"></textarea></div></div>' +
                    '<div class="layui-form-item"><label class="layui-form-label">回访结果</label><div class="layui-input-block"><select name="result" lay-verify="required"><option value="">请选择</option><option value="1">有效</option><option value="2">无效</option><option value="3">待跟进</option></select></div></div>' +
                    '<div class="layui-form-item"><label class="layui-form-label">下次回访</label><div class="layui-input-block"><input type="text" name="next_visit_time" id="visit-next-time" class="layui-input" placeholder="请选择日期时间" autocomplete="off"></div></div>' +
                    '<div class="layui-form-item" style="text-align:center;"><button class="layui-btn" lay-submit lay-filter="submitVisit">提交</button></div>' +
                    '</form>',
                success: function(layero, index) {
                    laydate.render({ elem: '#visit-next-time', type: 'datetime' });
                    form.render(null, 'visitForm');

                    form.on('submit(submitVisit)', function(data) {
                        var field = data.field;
                        field.appointment_id = appointmentId;
                        var loading = layer.load();
                        $.ajax({
                            url: '/admin/cmspro/appointment/api/visits',
                            type: 'POST',
                            dataType: 'json',
                            contentType: 'application/json',
                            data: JSON.stringify(field),
                            success: function(res) {
                                layer.close(loading);
                                if (res.code === 0) {
                                    layer.close(index);
                                    layer.msg('回访记录创建成功', { icon: 1, time: 1000 });
                                    loadVisits();
                                } else {
                                    layer.msg(res.message || '创建失败', { icon: 2, time: 1500 });
                                }
                            },
                            error: function() {
                                layer.close(loading);
                                layer.msg('请求失败', { icon: 2, time: 1500 });
                            }
                        });
                        return false;
                    });
                }
            });
        });

        // 编辑回访
        window.editVisit = function(id, content, result, nextVisitTime) {
            layer.open({
                type: 1,
                title: '编辑回访记录',
                area: ['500px', '380px'],
                content: '<form class="layui-form" lay-filter="editVisitForm" style="padding:20px;">' +
                    '<div class="layui-form-item"><label class="layui-form-label">回访内容</label><div class="layui-input-block"><textarea name="content" class="layui-textarea" rows="4" placeholder="请输入回访内容" lay-verify="required">' + content + '</textarea></div></div>' +
                    '<div class="layui-form-item"><label class="layui-form-label">回访结果</label><div class="layui-input-block"><select name="result" lay-verify="required"><option value="">请选择</option><option value="1"' + (result == 1 ? ' selected' : '') + '>有效</option><option value="2"' + (result == 2 ? ' selected' : '') + '>无效</option><option value="3"' + (result == 3 ? ' selected' : '') + '>待跟进</option></select></div></div>' +
                    '<div class="layui-form-item"><label class="layui-form-label">下次回访</label><div class="layui-input-block"><input type="text" name="next_visit_time" id="edit-visit-next-time" class="layui-input" placeholder="请选择日期时间" value="' + nextVisitTime + '" autocomplete="off"></div></div>' +
                    '<div class="layui-form-item" style="text-align:center;"><button class="layui-btn" lay-submit lay-filter="submitEditVisit">保存</button></div>' +
                    '</form>',
                success: function(layero, index) {
                    laydate.render({ elem: '#edit-visit-next-time', type: 'datetime' });
                    form.render(null, 'editVisitForm');

                    form.on('submit(submitEditVisit)', function(data) {
                        var field = data.field;
                        var loading = layer.load();
                        $.ajax({
                            url: '/admin/cmspro/appointment/api/visits/' + id,
                            type: 'PUT',
                            dataType: 'json',
                            contentType: 'application/json',
                            data: JSON.stringify(field),
                            success: function(res) {
                                layer.close(loading);
                                if (res.code === 0) {
                                    layer.close(index);
                                    layer.msg('回访记录更新成功', { icon: 1, time: 1000 });
                                    loadVisits();
                                } else {
                                    layer.msg(res.message || '更新失败', { icon: 2, time: 1500 });
                                }
                            },
                            error: function() {
                                layer.close(loading);
                                layer.msg('请求失败', { icon: 2, time: 1500 });
                            }
                        });
                        return false;
                    });
                }
            });
        };

        // 删除回访
        window.deleteVisit = function(id) {
            layer.confirm('确定要删除该回访记录？', {
                icon: 3, title: '操作提示', btn: ['确定', '取消']
            }, function(index) {
                layer.close(index);
                var loading = layer.load();
                $.ajax({
                    url: '/admin/cmspro/appointment/api/visits/' + id,
                    type: 'DELETE',
                    dataType: 'json',
                    success: function(res) {
                        layer.close(loading);
                        if (res.code === 0) {
                            layer.msg('删除成功', { icon: 1, time: 1000 });
                            loadVisits();
                        } else {
                            layer.msg(res.message || '删除失败', { icon: 2, time: 1500 });
                        }
                    },
                    error: function() {
                        layer.close(loading);
                        layer.msg('请求失败', { icon: 2, time: 1500 });
                    }
                });
            });
        };
    });
</script>
</body>
</html>
