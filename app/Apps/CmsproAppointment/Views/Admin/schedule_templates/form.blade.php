<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>排班模板表单</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<style>
    .layui-form-label { padding: 9px 4px; width: unset; }
    .layui-input, .layui-textarea { width: 98%; }
    .week-section { margin-bottom: 10px; border: 1px solid #e6e6e6; border-radius: 4px; padding: 10px 15px; }
    .week-section .week-header { font-weight: bold; margin-bottom: 8px; display: flex; align-items: center; justify-content: space-between; }
    .week-header-actions { display: flex; gap: 4px; align-items: center; }
    .week-header-actions .layui-btn { margin-bottom: 0; }
    .shift-row { display: flex; align-items: center; gap: 8px; margin-bottom: 6px; }
    .shift-row .layui-input { width: 100px; }
    .shift-row .max-input { width: 80px; }
    .shift-row label { white-space: nowrap; font-size: 13px; }
    .btn-add-shift { margin-top: 4px; }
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
                            <label class="layui-form-label">模板名称</label>
                            <div class="layui-input-block">
                                <input type="text" id="name" name="name" lay-verify="required" lay-reqText="请输入模板名称" placeholder="模板名称" class="layui-input" autocomplete="off">
                            </div>
                        </div>
                    </div>
                    <div class="layui-col-md12">
                        <div class="layui-form-item">
                            <label class="layui-form-label">状态</label>
                            <div class="layui-input-block">
                                <input type="checkbox" id="status" name="status" lay-skin="switch" lay-text="启用|禁用" value="1" checked>
                            </div>
                        </div>
                    </div>
                    <div class="layui-col-md12">
                        <div class="layui-form-item">
                            <label class="layui-form-label">出诊时段</label>
                            <div class="layui-input-block" id="week-config">
                                <!-- 周一至周日时段配置由JS动态生成 -->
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
        layui.use(['form', 'jquery'], function() {
            var form = layui.form;
            var $ = layui.jquery;

            $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

            var weekNames = { '1': '周一', '2': '周二', '3': '周三', '4': '周四', '5': '周五', '6': '周六', '7': '周日' };

            // 剪贴板：存储复制的时段数据
            var clipboard = null;
            var clipboardDay = null;

            // 初始化周配置区域
            function initWeekConfig(existingConfig) {
                var html = '';
                for (var day = 1; day <= 7; day++) {
                    var shifts = (existingConfig && existingConfig[day]) ? existingConfig[day] : [];
                    html += '<div class="week-section" data-day="' + day + '">';
                    html += '<div class="week-header"><span>' + weekNames[day] + '</span>';
                    html += '<div class="week-header-actions">';
                    html += '<button type="button" class="layui-btn layui-btn-xs layui-btn-normal btn-copy-shift" data-day="' + day + '" title="复制当前日时段"><i class="fa fa-copy"></i> 复制</button>';
                    html += '<button type="button" class="layui-btn layui-btn-xs layui-btn-warm btn-paste-shift" data-day="' + day + '" title="粘贴时段到当前日"><i class="fa fa-paste"></i> 粘贴</button>';
                    html += '<button type="button" class="layui-btn layui-btn-xs layui-btn-danger btn-clear-shift" data-day="' + day + '" title="清空当前日时段"><i class="fa fa-trash-o"></i> 清空</button>';
                    html += '<button type="button" class="layui-btn layui-btn-xs btn-add-shift" data-day="' + day + '"><i class="layui-icon layui-icon-add-1"></i> 添加时段</button>';
                    html += '</div></div>';
                    html += '<div class="shifts-container">';
                    if (shifts.length === 0) {
                        html += buildShiftRow(day, '', '', '');
                    } else {
                        for (var i = 0; i < shifts.length; i++) {
                            html += buildShiftRow(day, shifts[i].start || '', shifts[i].end || '', shifts[i].max || '');
                        }
                    }
                    html += '</div></div>';
                }
                $('#week-config').html(html);
                bindShiftEvents();
            }

            function buildShiftRow(day, start, end, max) {
                var row = '<div class="shift-row">';
                row += '<label>开始</label><input type="text" class="layui-input shift-start" placeholder="08:00" value="' + start + '">';
                row += '<label>结束</label><input type="text" class="layui-input shift-end" placeholder="12:00" value="' + end + '">';
                row += '<label>号源</label><input type="number" class="layui-input max-input shift-max" placeholder="10" value="' + max + '">';
                row += '<button type="button" class="layui-btn layui-btn-xs layui-btn-danger btn-remove-shift"><i class="layui-icon layui-icon-delete"></i></button>';
                row += '</div>';
                return row;
            }

            function bindShiftEvents() {
                // 复制当前日时段到剪贴板
                $('.btn-copy-shift').off('click').on('click', function() {
                    var day = $(this).data('day');
                    var section = $('.week-section[data-day="' + day + '"]');
                    var shifts = [];
                    section.find('.shift-row').each(function() {
                        var start = $(this).find('.shift-start').val().trim();
                        var end = $(this).find('.shift-end').val().trim();
                        var max = $(this).find('.shift-max').val();
                        if (start && end) {
                            shifts.push({ start: start, end: end, max: max });
                        }
                    });
                    if (shifts.length === 0) {
                        layer.msg('当前日没有可复制的时段', { icon: 0, time: 1500 });
                        return;
                    }
                    clipboard = shifts;
                    clipboardDay = day;
                    layer.msg(weekNames[day] + ' 时段已复制（共' + shifts.length + '条）', { icon: 1, time: 1500 });
                });

                // 粘贴剪贴板时段到当前日
                $('.btn-paste-shift').off('click').on('click', function() {
                    if (!clipboard || clipboard.length === 0) {
                        layer.msg('请先复制某日的时段', { icon: 0, time: 1500 });
                        return;
                    }
                    var day = $(this).data('day');
                    var container = $(this).closest('.week-section').find('.shifts-container');
                    // 清空现有时段后粘贴
                    container.empty();
                    for (var i = 0; i < clipboard.length; i++) {
                        container.append(buildShiftRow(day, clipboard[i].start, clipboard[i].end, clipboard[i].max));
                    }
                    bindShiftEvents();
                    layer.msg(weekNames[clipboardDay] + ' 的时段已粘贴到' + weekNames[day], { icon: 1, time: 1500 });
                });

                // 清空当前日时段
                $('.btn-clear-shift').off('click').on('click', function() {
                    var day = $(this).data('day');
                    var container = $(this).closest('.week-section').find('.shifts-container');
                    container.empty();
                    container.append(buildShiftRow(day, '', '', ''));
                    bindShiftEvents();
                    layer.msg(weekNames[day] + ' 时段已清空', { icon: 1, time: 1000 });
                });

                $('.btn-add-shift').off('click').on('click', function() {
                    var day = $(this).data('day');
                    $(this).closest('.week-section').find('.shifts-container').append(buildShiftRow(day, '', '', ''));
                    bindShiftEvents();
                });
                $('.btn-remove-shift').off('click').on('click', function() {
                    var container = $(this).closest('.shifts-container');
                    $(this).closest('.shift-row').remove();
                    // 至少保留一行
                    if (container.find('.shift-row').length === 0) {
                        container.append(buildShiftRow('', '', '', ''));
                        bindShiftEvents();
                    }
                });
            }

            // 收集config数据
            function collectConfig() {
                var config = {};
                for (var day = 1; day <= 7; day++) {
                    var section = $('.week-section[data-day="' + day + '"]');
                    var shifts = [];
                    section.find('.shift-row').each(function() {
                        var start = $(this).find('.shift-start').val().trim();
                        var end = $(this).find('.shift-end').val().trim();
                        var max = parseInt($(this).find('.shift-max').val()) || 0;
                        if (start && end) {
                            shifts.push({ start: start, end: end, max: max });
                        }
                    });
                    config[day] = shifts;
                }
                return config;
            }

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

            // 初始化空的周配置
            initWeekConfig(null);

            // 编辑模式回填
            if (isEdit) {
                $.ajax({
                    url: '/admin/cmspro/appointment/api/schedule-templates/' + editId,
                    type: 'GET', dataType: 'json',
                    success: function(res) {
                        if (res.code === 0 && res.data) {
                            var d = res.data;
                            $('#id').val(d.id);
                            $('#name').val(d.name);
                            if (d.status == 1) { $('#status').prop('checked', true); } else { $('#status').prop('checked', false); }

                            // 回填机构
                            if (d.institution_id) {
                                $('#institution_id').val(d.institution_id);
                                form.render('select');
                            }

                            // 回填周配置
                            if (d.config) {
                                initWeekConfig(d.config);
                            }

                            form.render();
                        }
                    }
                });
            }

            form.on('submit(save)', function(data) {
                var url = isEdit ? '/admin/cmspro/appointment/api/schedule-templates/' + editId : '/admin/cmspro/appointment/api/schedule-templates';
                var method = isEdit ? 'PUT' : 'POST';
                var postData = {
                    institution_id: data.field.institution_id,
                    name: data.field.name,
                    config: collectConfig(),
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
                                parent.table.reload('template-table');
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
