<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>排班表单</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<style>
    .layui-form-label { padding: 9px 4px; width: unset; }
    .layui-input, .layui-textarea { width: 98%; }
    .bottom { position: fixed; bottom: 0; left: 0; width: 100%; height: 50px; line-height: 50px; background-color: #F8F8F8; border-top: 1px solid #eee; z-index: 999; }
    .button-container { position: absolute; right: 15px; }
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
                            <label class="layui-form-label">休息时段</label>
                            <div class="layui-input-block">
                                <input type="checkbox" name="rest_shifts[]" value="morning" title="上午休息" lay-skin="primary">
                                <input type="checkbox" name="rest_shifts[]" value="afternoon" title="下午休息" lay-skin="primary">
                                <input type="checkbox" name="rest_shifts[]" value="evening" title="晚间休息" lay-skin="primary">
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
                    url: '/admin/cmspro/appointment/api/schedules/' + editId,
                    type: 'GET', dataType: 'json',
                    success: function(res) {
                        if (res.code === 0 && res.data) {
                            var d = res.data;
                            $('#id').val(d.id);
                            $('#schedule_date').val(d.schedule_date);
                            $('#remark').val(d.remark);
                            if (d.status == 1) { $('#status').prop('checked', true); } else { $('#status').prop('checked', false); }

                            // 回填休息时段
                            if (d.rest_shifts && d.rest_shifts.length > 0) {
                                d.rest_shifts.forEach(function(shift) {
                                    $('input[name="rest_shifts[]"][value="' + shift + '"]').prop('checked', true);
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
                var url = isEdit ? '/admin/cmspro/appointment/api/schedules/' + editId : '/admin/cmspro/appointment/api/schedules';
                var method = isEdit ? 'PUT' : 'POST';
                // 收集休息时段
                var restShifts = [];
                $('input[name="rest_shifts[]"]:checked').each(function() { restShifts.push($(this).val()); });
                var postData = {
                    doctor_id: data.field.doctor_id,
                    department_id: data.field.department_id,
                    schedule_date: data.field.schedule_date,
                    rest_shifts: restShifts,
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
                                parent.table.reload('schedule-table');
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
