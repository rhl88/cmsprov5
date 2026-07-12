<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>特殊排班表单</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<style>
    .layui-form-label { padding: 9px 4px; width: unset; }
    .layui-input, .layui-textarea { width: 98%; }
    .time-slot-row { margin-bottom: 8px; display: flex; align-items: center; gap: 8px; }
    .time-slot-row .layui-input { width: 120px; }
    .time-slot-row .slot-max { width: 80px; }
    .time-slot-row .btn-remove { color: #FF5722; cursor: pointer; font-size: 18px; }
    .bottom { position: fixed; bottom: 0; right: 0; left: 0; background: #fff;  border-top: 1px solid #e6e6e6; z-index: 999; text-align: right; }
    .bottom .button-container { display: inline-block; }
    .bottom-placeholder { height: 60px; }
</style>
<body>
    <form class="layui-form" action="">
        <input type="hidden" id="id" name="id" value="">
        <div class="layui-row">
            <div class="layui-col-md12">
                <div class="layui-card-body layui-row">
                    <div class="layui-col-md6">
                        <div class="layui-form-item">
                            <label class="layui-form-label">机构</label>
                            <div class="layui-input-block">
                                <select id="institution_id" name="institution_id" lay-verify="required" lay-reqText="请选择机构" lay-filter="institution_id" lay-search>
                                    <option value="">请选择</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="layui-col-md6">
                        <div class="layui-form-item">
                            <label class="layui-form-label">医生</label>
                            <div class="layui-input-block">
                                <select id="doctor_id" name="doctor_id" lay-verify="required" lay-reqText="请选择医生" lay-search>
                                    <option value="">请选择</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="layui-col-md6">
                        <div class="layui-form-item">
                            <label class="layui-form-label">科室</label>
                            <div class="layui-input-block">
                                <select id="department_id" name="department_id" lay-verify="required" lay-reqText="请选择科室" lay-search>
                                    <option value="">请选择</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="layui-col-md6">
                        <div class="layui-form-item">
                            <label class="layui-form-label">排班日期</label>
                            <div class="layui-input-block">
                                <input type="text" id="schedule_date" name="schedule_date" lay-verify="required" lay-reqText="请选择日期" placeholder="排班日期" class="layui-input" autocomplete="off">
                            </div>
                        </div>
                    </div>
                    <div class="layui-col-md6">
                        <div class="layui-form-item">
                            <label class="layui-form-label">类型</label>
                            <div class="layui-input-block">
                                <select id="type" name="type" lay-verify="required" lay-reqText="请选择类型">
                                    <option value="">请选择</option>
                                    <option value="1">加班</option>
                                    <option value="2">替班</option>
                                    <option value="3">临时调整</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="layui-col-md6">
                        <div class="layui-form-item">
                            <label class="layui-form-label">备注</label>
                            <div class="layui-input-block">
                                <input type="text" id="remark" name="remark" placeholder="备注" class="layui-input" autocomplete="off">
                            </div>
                        </div>
                    </div>
                    <div class="layui-col-md6">
                        <div class="layui-form-item">
                            <label class="layui-form-label">状态</label>
                            <div class="layui-input-block">
                                <input type="checkbox" id="status" name="status" lay-skin="switch" lay-text="启用|禁用" value="1" checked>
                            </div>
                        </div>
                    </div>
                    <div class="layui-col-md12">
                        <div class="layui-form-item">
                            <label class="layui-form-label">时段配置</label>
                            <div class="layui-input-block">
                                <div id="time-slots-container"></div>
                                <button type="button" class="layui-btn layui-btn-sm layui-btn-normal" id="btn-add-slot"><i class="layui-icon layui-icon-add-1"></i> 添加时段</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="bottom-placeholder"></div>
        <div class="bottom">
            <div class="button-container">
                <button type="submit" class="layui-btn layui-btn-normal layui-btn-sm" lay-submit lay-filter="save">
                    <i class="layui-icon layui-icon-ok"></i> 提交
                </button>
                <button type="reset" class="layui-btn layui-btn-primary layui-btn-sm">
                    <i class="layui-icon layui-icon-refresh"></i> 清空
                </button>
            </div>
        </div>
    </form>

    <script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
    <script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
    <script>
        layui.use(['form', 'jquery', 'laydate'], function() {
            var form = layui.form;
            var $ = layui.jquery;
            var laydate = layui.laydate;

            $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

            laydate.render({ elem: '#schedule_date', type: 'date' });

            var editId = new URLSearchParams(window.location.search).get('id');
            var isEdit = !!editId;

            // 时段行序号
            var slotIndex = 0;

            // 添加时段行
            function addSlotRow(startTime, endTime, maxAppointments) {
                var idx = slotIndex++;
                var html = '<div class="time-slot-row" data-idx="' + idx + '">' +
                    '<input type="text" class="layui-input slot-start" placeholder="开始时间" value="' + (startTime || '') + '" autocomplete="off">' +
                    '<input type="text" class="layui-input slot-end" placeholder="结束时间" value="' + (endTime || '') + '" autocomplete="off">' +
                    '<input type="number" class="layui-input slot-max" placeholder="号源数" value="' + (maxAppointments || '') + '" min="1" autocomplete="off">' +
                    '<i class="layui-icon layui-icon-close btn-remove" title="删除"></i>' +
                    '</div>';
                $('#time-slots-container').append(html);
                // 为新增行的开始/结束时间绑定 laydate
                var $row = $('#time-slots-container .time-slot-row[data-idx="' + idx + '"]');
                laydate.render({ elem: $row.find('.slot-start')[0], type: 'time', format: 'HH:mm' });
                laydate.render({ elem: $row.find('.slot-end')[0], type: 'time', format: 'HH:mm' });
            }

            // 删除时段行
            $(document).on('click', '.btn-remove', function() {
                $(this).closest('.time-slot-row').remove();
            });

            // 添加时段按钮
            $('#btn-add-slot').on('click', function() {
                addSlotRow('', '', '');
            });

            // 加载机构下拉
            $.ajax({
                url: '/admin/cmspro/appointment/api/institutions/all',
                type: 'GET', dataType: 'json',
                success: function(res) {
                    if (res.code === 0 && res.data) {
                        var html = '<option value="">请选择</option>';
                        res.data.forEach(function(item) { html += '<option value="' + item.id + '">' + item.name + '</option>'; });
                        $('#institution_id').html(html);
                        form.render('select');
                    }
                }
            });

            // 机构变更 → 加载医生和科室
            form.on('select(institution_id)', function(data) {
                $('#doctor_id').html('<option value="">请选择</option>');
                $('#department_id').html('<option value="">请选择</option>');
                if (!data.value) { form.render('select'); return; }
                // 加载医生
                $.ajax({
                    url: '/admin/cmspro/appointment/api/doctors?institution_id=' + data.value + '&per_page=200',
                    type: 'GET', dataType: 'json',
                    success: function(res) {
                        var html = '<option value="">请选择</option>';
                        if (res.code === 0 && res.data && res.data.items) {
                            res.data.items.forEach(function(item) { html += '<option value="' + item.id + '">' + item.name + '</option>'; });
                        }
                        $('#doctor_id').html(html);
                        form.render('select');
                    }
                });
                // 加载科室
                $.ajax({
                    url: '/admin/cmspro/appointment/api/departments?institution_id=' + data.value + '&per_page=200',
                    type: 'GET', dataType: 'json',
                    success: function(res) {
                        var html = '<option value="">请选择</option>';
                        if (res.code === 0 && res.data && res.data.items) {
                            res.data.items.forEach(function(item) { html += '<option value="' + item.id + '">' + item.name + '</option>'; });
                        }
                        $('#department_id').html(html);
                        form.render('select');
                    }
                });
            });

            // 编辑模式回填
            if (isEdit) {
                $.ajax({
                    url: '/admin/cmspro/appointment/api/special-schedules/' + editId,
                    type: 'GET', dataType: 'json',
                    success: function(res) {
                        if (res.code === 0 && res.data) {
                            var d = res.data;
                            $('#id').val(d.id);
                            $('#schedule_date').val(d.schedule_date);
                            $('#type').val(d.type);
                            $('#remark').val(d.remark);
                            if (d.status == 1) { $('#status').prop('checked', true); } else { $('#status').prop('checked', false); }

                            // 回填时段配置
                            if (d.time_slots && d.time_slots.length > 0) {
                                d.time_slots.forEach(function(slot) {
                                    addSlotRow(slot.start_time, slot.end_time, slot.max_appointments);
                                });
                            }

                            // 回填机构 → 医生/科室级联
                            if (d.doctor && d.doctor.institution_id) {
                                $('#institution_id').val(d.doctor.institution_id);
                                form.render('select');
                                // 加载医生
                                $.ajax({
                                    url: '/admin/cmspro/appointment/api/doctors?institution_id=' + d.doctor.institution_id + '&per_page=200',
                                    type: 'GET', dataType: 'json',
                                    success: function(docRes) {
                                        var html = '<option value="">请选择</option>';
                                        if (docRes.code === 0 && docRes.data && docRes.data.items) {
                                            docRes.data.items.forEach(function(item) { html += '<option value="' + item.id + '">' + item.name + '</option>'; });
                                        }
                                        $('#doctor_id').html(html);
                                        $('#doctor_id').val(d.doctor_id);
                                        form.render('select');
                                    }
                                });
                                // 加载科室
                                $.ajax({
                                    url: '/admin/cmspro/appointment/api/departments?institution_id=' + d.doctor.institution_id + '&per_page=200',
                                    type: 'GET', dataType: 'json',
                                    success: function(deptRes) {
                                        var html = '<option value="">请选择</option>';
                                        if (deptRes.code === 0 && deptRes.data && deptRes.data.items) {
                                            deptRes.data.items.forEach(function(item) { html += '<option value="' + item.id + '">' + item.name + '</option>'; });
                                        }
                                        $('#department_id').html(html);
                                        $('#department_id').val(d.department_id);
                                        form.render('select');
                                    }
                                });
                            }
                            form.render();
                        }
                    }
                });
            }

            form.on('submit(save)', function(data) {
                var url = isEdit ? '/admin/cmspro/appointment/api/special-schedules/' + editId : '/admin/cmspro/appointment/api/special-schedules';
                var method = isEdit ? 'PUT' : 'POST';
                // 收集时段配置
                var timeSlots = [];
                $('#time-slots-container .time-slot-row').each(function() {
                    var start = $(this).find('.slot-start').val();
                    var end = $(this).find('.slot-end').val();
                    var max = $(this).find('.slot-max').val();
                    if (start && end && max) {
                        timeSlots.push({ start_time: start, end_time: end, max_appointments: parseInt(max) });
                    }
                });
                var postData = {
                    doctor_id: data.field.doctor_id,
                    department_id: data.field.department_id,
                    schedule_date: data.field.schedule_date,
                    type: data.field.type,
                    time_slots: timeSlots,
                    remark: data.field.remark || '',
                    status: data.field.status ? 1 : 0
                };
                $.ajax({
                    url: url, type: method, dataType: 'json', contentType: 'application/json',
                    data: JSON.stringify(postData),
                    success: function(res) {
                        if (res.code === 0) {
                            layer.msg(isEdit ? '编辑成功' : '新增成功', { icon: 1, time: 1000 }, function() {
                                var index = parent.layer.getFrameIndex(window.name);
                                parent.layer.close(index);
                                parent.table.reload('special-schedule-table');
                            });
                        } else { layer.msg(res.message || '操作失败', { icon: 2, time: 1500 }); }
                    },
                    error: function() { layer.msg('请求失败', { icon: 2, time: 1500 }); }
                });
                return false;
            });
        });
    </script>
</body>
</html>
