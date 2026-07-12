<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>任务编辑</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .cron-visual { border: 1px solid #e6e6e6; border-radius: 4px; padding: 15px; background: #fafafa; }
        .cron-visual .layui-form-label { width: 80px; }
        .cron-visual .layui-input-block { margin-left: 110px; }
        .cron-preview { margin-top: 10px; padding: 8px 12px; background: #f0f7ff; border: 1px solid #d0e3f7; border-radius: 4px; color: #1890ff; font-size: 13px; }
        .cron-preview b { color: #333; }
        .cron-params { display: none; margin-top: 10px; }
        .cron-params.active { display: block; }
        .cron-params .layui-form-item { margin-bottom: 10px; }
        .cron-params .layui-form-label { width: 80px; padding: 6px 10px; }
        .cron-params .layui-input-block { margin-left: 110px; }
        .cron-params .layui-input, .cron-params select { height: 32px; }
        .field-group { border-bottom: 1px dashed #e8e8e8; padding-bottom: 15px; margin-bottom: 15px; }
        .field-group:last-of-type { border-bottom: none; }
        .field-group-title { font-size: 13px; color: #999; margin-bottom: 10px; padding-left: 2px; }
    </style>
</head>
<body>
<div>
    <div class="layui-card">
        <div class="layui-card-body" style="padding:20px">
            <form class="layui-form" lay-filter="taskForm">
                <input type="hidden" name="id" id="id">
                <input type="hidden" name="cron_expression" id="cronHidden">

                <!-- 基本信息 -->
                <div class="field-group">
                    <div class="field-group-title"><i class="fa fa-info-circle"></i> 基本信息</div>
                    <div class="layui-form-item">
                        <label class="layui-form-label">任务名称</label>
                        <div class="layui-input-block">
                            <input type="text" name="name" lay-verify="required" placeholder="请输入任务名称" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-form-item">
                        <label class="layui-form-label">描述</label>
                        <div class="layui-input-block">
                            <input type="text" name="description" placeholder="任务描述（选填）" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-form-item">
                        <label class="layui-form-label">状态</label>
                        <div class="layui-input-block">
                            <input type="checkbox" name="status" lay-skin="switch" lay-text="启用|禁用" value="1" checked>
                        </div>
                    </div>
                </div>

                <!-- 执行设置 -->
                <div class="field-group">
                    <div class="field-group-title"><i class="fa fa-cog"></i> 执行设置</div>
                    <div class="layui-form-item">
                        <label class="layui-form-label">任务类型</label>
                        <div class="layui-input-block">
                            <select name="type" id="typeSelect" lay-verify="required" lay-filter="typeSelect">
                                <option value="1">Artisan命令</option>
                                <option value="2">Shell命令</option>
                                <option value="3">URL请求</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-form-item">
                        <label class="layui-form-label">执行内容</label>
                        <div class="layui-input-block">
                            <div id="artisanSelectWrap" style="display:none;margin-bottom:8px;">
                                <select id="artisanCommandSelect" lay-filter="artisanCommandSelect">
                                    <option value="">从已有命令中选择...</option>
                                </select>
                            </div>
                            <input type="text" name="command" id="commandInput" lay-verify="required" placeholder="Artisan命令如：migrate" class="layui-input">
                            <div class="layui-form-mid layui-word-aux" id="commandTips">Artisan命令，如 migrate、cache:clear</div>
                        </div>
                    </div>
                    <div class="layui-form-item">
                        <label class="layui-form-label">禁止重叠</label>
                        <div class="layui-input-block">
                            <input type="checkbox" name="without_overlapping" lay-skin="switch" lay-text="是|否" value="1">
                            <div class="layui-form-mid layui-word-aux" style="margin-left:10px">上一次执行未完成时不启动下一次</div>
                        </div>
                    </div>
                    <div class="layui-form-item">
                        <label class="layui-form-label">超时时间</label>
                        <div class="layui-input-block">
                            <div class="layui-input-inline" style="width:120px;">
                                <input type="number" name="timeout" value="600" min="1" max="3600" class="layui-input">
                            </div>
                            <div class="layui-form-mid layui-word-aux">秒（1-3600）</div>
                        </div>
                    </div>
                </div>

                <!-- 调度设置 -->
                <div class="field-group">
                    <div class="field-group-title"><i class="fa fa-clock-o"></i> 调度设置</div>
                    <div class="cron-visual">
                        <div class="layui-form-item" style="margin-bottom:0;">
                            <label class="layui-form-label">执行频率</label>
                            <div class="layui-input-block">
                                <select id="cronType" lay-filter="cronType">
                                    <option value="everyMinute">每分钟</option>
                                    <option value="everyNMinutes">每隔N分钟</option>
                                    <option value="hourly">每小时</option>
                                    <option value="hourlyAt">每小时（指定分钟）</option>
                                    <option value="daily">每天（指定时间）</option>
                                    <option value="weekly">每周（指定星期和时间）</option>
                                    <option value="monthly">每月（指定日期和时间）</option>
                                    <option value="custom">自定义Cron表达式</option>
                                </select>
                            </div>
                        </div>

                        <!-- 每隔N分钟 -->
                        <div class="cron-params" id="param-everyNMinutes">
                            <div class="layui-form-item">
                                <label class="layui-form-label">间隔分钟</label>
                                <div class="layui-input-block">
                                    <div class="layui-input-inline" style="width:100px;">
                                        <input type="number" id="cron-n" value="5" min="1" max="59" class="layui-input cron-param">
                                    </div>
                                    <div class="layui-form-mid layui-word-aux">分钟执行一次</div>
                                </div>
                            </div>
                        </div>

                        <!-- 每小时指定分钟 -->
                        <div class="cron-params" id="param-hourlyAt">
                            <div class="layui-form-item">
                                <label class="layui-form-label">在第几分钟</label>
                                <div class="layui-input-block">
                                    <div class="layui-input-inline" style="width:100px;">
                                        <input type="number" id="cron-minute" value="0" min="0" max="59" class="layui-input cron-param">
                                    </div>
                                    <div class="layui-form-mid layui-word-aux">分执行（0-59）</div>
                                </div>
                            </div>
                        </div>

                        <!-- 每天指定时间 -->
                        <div class="cron-params" id="param-daily">
                            <div class="layui-form-item">
                                <label class="layui-form-label">执行时间</label>
                                <div class="layui-input-block">
                                    <div class="layui-input-inline" style="width:80px;">
                                        <input type="number" id="cron-hour" value="0" min="0" max="23" class="layui-input cron-param">
                                    </div>
                                    <div class="layui-form-mid layui-word-aux">时</div>
                                    <div class="layui-input-inline" style="width:80px;">
                                        <input type="number" id="cron-daily-min" value="0" min="0" max="59" class="layui-input cron-param">
                                    </div>
                                    <div class="layui-form-mid layui-word-aux">分</div>
                                </div>
                            </div>
                        </div>

                        <!-- 每周指定星期和时间 -->
                        <div class="cron-params" id="param-weekly">
                            <div class="layui-form-item">
                                <label class="layui-form-label">星期</label>
                                <div class="layui-input-block">
                                    <select id="cron-weekday" class="cron-param">
                                        <option value="1">周一</option>
                                        <option value="2">周二</option>
                                        <option value="3">周三</option>
                                        <option value="4">周四</option>
                                        <option value="5">周五</option>
                                        <option value="6">周六</option>
                                        <option value="0">周日</option>
                                    </select>
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">执行时间</label>
                                <div class="layui-input-block">
                                    <div class="layui-input-inline" style="width:80px;">
                                        <input type="number" id="cron-week-hour" value="0" min="0" max="23" class="layui-input cron-param">
                                    </div>
                                    <div class="layui-form-mid layui-word-aux">时</div>
                                    <div class="layui-input-inline" style="width:80px;">
                                        <input type="number" id="cron-week-min" value="0" min="0" max="59" class="layui-input cron-param">
                                    </div>
                                    <div class="layui-form-mid layui-word-aux">分</div>
                                </div>
                            </div>
                        </div>

                        <!-- 每月指定日期和时间 -->
                        <div class="cron-params" id="param-monthly">
                            <div class="layui-form-item">
                                <label class="layui-form-label">日期</label>
                                <div class="layui-input-block">
                                    <div class="layui-input-inline" style="width:100px;">
                                        <input type="number" id="cron-monthday" value="1" min="1" max="31" class="layui-input cron-param">
                                    </div>
                                    <div class="layui-form-mid layui-word-aux">号</div>
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">执行时间</label>
                                <div class="layui-input-block">
                                    <div class="layui-input-inline" style="width:80px;">
                                        <input type="number" id="cron-month-hour" value="0" min="0" max="23" class="layui-input cron-param">
                                    </div>
                                    <div class="layui-form-mid layui-word-aux">时</div>
                                    <div class="layui-input-inline" style="width:80px;">
                                        <input type="number" id="cron-month-min" value="0" min="0" max="59" class="layui-input cron-param">
                                    </div>
                                    <div class="layui-form-mid layui-word-aux">分</div>
                                </div>
                            </div>
                        </div>

                        <!-- 自定义 Cron 表达式 -->
                        <div class="cron-params" id="param-custom">
                            <div class="layui-form-item">
                                <label class="layui-form-label">Cron表达式</label>
                                <div class="layui-input-block">
                                    <div class="layui-input-inline" style="width:200px;">
                                        <input type="text" id="cron-custom-expr" placeholder="*/5 * * * *" class="layui-input cron-param">
                                    </div>
                                    <div class="layui-form-mid layui-word-aux">格式：分 时 日 月 周</div>
                                </div>
                            </div>
                        </div>

                        <!-- 预览 -->
                        <div class="cron-preview" id="cronPreview">
                            <b>执行周期：</b><span id="cronPreviewText">每分钟</span>
                            <span style="margin-left:15px;color:#999;">表达式：<code id="cronPreviewExpr">* * * * *</code></span>
                        </div>
                    </div>
                </div>

                <!-- 提交 -->
                <div class="layui-form-item" style="text-align:center;margin-top:20px">
                    <button type="button" class="layui-btn" lay-submit lay-filter="submitForm">保存</button>
                    <button type="reset" class="layui-btn layui-btn-primary">重置</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'layer', 'jquery'], function(){
    var $ = layui.jquery;
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    var form = layui.form;
    var layer = layui.layer;
    var editId = new URLSearchParams(window.location.search).get('id');
    var artisanCommands = [];

    // 加载 Artisan 命令列表
    $.get('/admin/cmspro/taskmgr/api/artisan-commands', function(r) {
        if (r.code === 0 && r.data) {
            artisanCommands = r.data;
            renderArtisanSelect();
        }
    });

    function renderArtisanSelect(selectedCmd) {
        var html = '<option value="">从已有命令中选择...</option>';
        artisanCommands.forEach(function(cmd) {
            var desc = cmd.description ? ' - ' + cmd.description : '';
            var sel = (selectedCmd && cmd.name === selectedCmd) ? ' selected' : '';
            html += '<option value="' + cmd.name + '"' + sel + '>' + cmd.name + desc + '</option>';
        });
        $('#artisanCommandSelect').html(html);
        form.render('select');
    }

    // 类型切换
    form.on('select(typeSelect)', function(data) {
        var tips = {
            '1': 'Artisan命令，如 migrate、cache:clear、config:cache',
            '2': 'Shell命令，如 ls -la、php -v',
            '3': 'URL地址，如 https://example.com/cron'
        };
        var placeholders = {
            '1': 'Artisan命令如：migrate',
            '2': 'Shell命令如：ls -la',
            '3': 'URL如：https://example.com/cron'
        };
        $('#commandTips').text(tips[data.value] || '');
        $('#commandInput').attr('placeholder', placeholders[data.value] || '');

        if (data.value === '1') {
            $('#artisanSelectWrap').show();
        } else {
            $('#artisanSelectWrap').hide();
        }
    });

    // Artisan 命令下拉选择
    form.on('select(artisanCommandSelect)', function(data) {
        if (data.value) {
            $('#commandInput').val(data.value);
        }
    });

    // ========== Cron 可视化设置 ==========
    var cronDescriptions = {
        everyMinute: '每分钟',
        everyNMinutes: '每隔N分钟',
        hourly: '每小时',
        hourlyAt: '每小时指定分钟',
        daily: '每天指定时间',
        weekly: '每周指定时间',
        monthly: '每月指定时间',
        custom: '自定义Cron表达式'
    };

    // 切换 Cron 类型
    form.on('select(cronType)', function(data) {
        $('.cron-params').removeClass('active');
        $('#param-' + data.value).addClass('active');
        updateCronExpression();
    });

    // 参数变化时更新表达式
    $(document).on('input change', '.cron-param', function() {
        updateCronExpression();
    });

    function pad(n) {
        return n < 10 ? '0' + n : '' + n;
    }

    function updateCronExpression() {
        var type = $('#cronType').val();
        var expr = '';
        var desc = '';

        switch (type) {
            case 'everyMinute':
                expr = '* * * * *';
                desc = '每分钟';
                break;
            case 'everyNMinutes':
                var n = parseInt($('#cron-n').val()) || 5;
                if (n < 1) n = 1; if (n > 59) n = 59;
                expr = '*/' + n + ' * * * *';
                desc = '每隔' + n + '分钟';
                break;
            case 'hourly':
                expr = '0 * * * *';
                desc = '每小时整点';
                break;
            case 'hourlyAt':
                var m = parseInt($('#cron-minute').val()) || 0;
                if (m < 0) m = 0; if (m > 59) m = 59;
                expr = m + ' * * * *';
                desc = '每小时第' + pad(m) + '分钟';
                break;
            case 'daily':
                var h = parseInt($('#cron-hour').val()) || 0;
                var dm = parseInt($('#cron-daily-min').val()) || 0;
                if (h < 0) h = 0; if (h > 23) h = 23;
                if (dm < 0) dm = 0; if (dm > 59) dm = 59;
                expr = dm + ' ' + h + ' * * *';
                desc = '每天' + pad(h) + ':' + pad(dm);
                break;
            case 'weekly':
                var wd = $('#cron-weekday').val();
                var wh = parseInt($('#cron-week-hour').val()) || 0;
                var wm = parseInt($('#cron-week-min').val()) || 0;
                if (wh < 0) wh = 0; if (wh > 23) wh = 23;
                if (wm < 0) wm = 0; if (wm > 59) wm = 59;
                var dayNames = ['周日','周一','周二','周三','周四','周五','周六'];
                expr = wm + ' ' + wh + ' * * ' + wd;
                desc = '每' + dayNames[parseInt(wd)] + ' ' + pad(wh) + ':' + pad(wm);
                break;
            case 'monthly':
                var md = parseInt($('#cron-monthday').val()) || 1;
                var mh = parseInt($('#cron-month-hour').val()) || 0;
                var mm = parseInt($('#cron-month-min').val()) || 0;
                if (md < 1) md = 1; if (md > 31) md = 31;
                if (mh < 0) mh = 0; if (mh > 23) mh = 23;
                if (mm < 0) mm = 0; if (mm > 59) mm = 59;
                expr = mm + ' ' + mh + ' ' + md + ' * *';
                desc = '每月' + md + '号 ' + pad(mh) + ':' + pad(mm);
                break;
            case 'custom':
                expr = $('#cron-custom-expr').val().trim() || '* * * * *';
                desc = expr;
                break;
        }

        $('#cronHidden').val(expr);
        $('#cronPreviewText').text(desc);
        $('#cronPreviewExpr').text(expr);
    }

    // 从 Cron 表达式反向解析类型和参数（编辑模式）
    function parseCronExpression(expr) {
        if (!expr) { $('#cronType').val('everyMinute'); return; }

        var parts = expr.split(/\s+/);
        if (parts.length !== 5) { $('#cronType').val('custom'); $('#cron-custom-expr').val(expr); return; }

        var minute = parts[0], hour = parts[1], day = parts[2], month = parts[3], weekday = parts[4];

        if (minute === '*' && hour === '*' && day === '*' && month === '*' && weekday === '*') {
            $('#cronType').val('everyMinute');
        } else if (minute.match(/^\*\/(\d+)$/) && hour === '*' && day === '*' && month === '*' && weekday === '*') {
            var n = minute.match(/^\*\/(\d+)$/)[1];
            $('#cronType').val('everyNMinutes');
            $('#cron-n').val(n);
        } else if (minute === '0' && hour === '*' && day === '*' && month === '*' && weekday === '*') {
            $('#cronType').val('hourly');
        } else if (minute.match(/^\d+$/) && hour === '*' && day === '*' && month === '*' && weekday === '*') {
            $('#cronType').val('hourlyAt');
            $('#cron-minute').val(parseInt(minute));
        } else if (minute.match(/^\d+$/) && hour.match(/^\d+$/) && day === '*' && month === '*' && weekday === '*') {
            $('#cronType').val('daily');
            $('#cron-hour').val(parseInt(hour));
            $('#cron-daily-min').val(parseInt(minute));
        } else if (minute.match(/^\d+$/) && hour.match(/^\d+$/) && day === '*' && month === '*' && weekday.match(/^\d+$/)) {
            $('#cronType').val('weekly');
            $('#cron-weekday').val(weekday);
            $('#cron-week-hour').val(parseInt(hour));
            $('#cron-week-min').val(parseInt(minute));
        } else if (minute.match(/^\d+$/) && hour.match(/^\d+$/) && day.match(/^\d+$/) && month === '*' && weekday === '*') {
            $('#cronType').val('monthly');
            $('#cron-monthday').val(parseInt(day));
            $('#cron-month-hour').val(parseInt(hour));
            $('#cron-month-min').val(parseInt(minute));
        } else {
            $('#cronType').val('custom');
            $('#cron-custom-expr').val(expr);
        }
    }

    // 编辑模式加载数据
    if (editId) {
        $.get('/admin/cmspro/taskmgr/api/tasks/' + editId, function(r) {
            if (r.code === 0 && r.data) {
                form.val('taskForm', r.data);
                form.render('select');

                // Artisan 类型时显示命令下拉
                if (r.data.type === 1) {
                    $('#artisanSelectWrap').show();
                    renderArtisanSelect(r.data.command);
                }

                // 解析 Cron 表达式并设置可视化参数
                if (r.data.cron_expression) {
                    parseCronExpression(r.data.cron_expression);
                    form.render('select');
                    // 显示对应参数面板
                    var cronType = $('#cronType').val();
                    $('.cron-params').removeClass('active');
                    $('#param-' + cronType).addClass('active');
                    updateCronExpression();
                }
            }
        });
    } else {
        // 新增模式默认显示 Artisan 命令下拉
        $('#artisanSelectWrap').show();
        renderArtisanSelect();
        // 默认每分钟
        updateCronExpression();
    }

    // 提交表单
    form.on('submit(submitForm)', function(d) {
        // 处理 switch 未勾选时不传值的问题
        if (!d.field.status) d.field.status = '0';
        if (!d.field.without_overlapping) d.field.without_overlapping = '0';

        // 用可视化设置的值覆盖 cron_expression
        d.field.cron_expression = $('#cronHidden').val();

        var url = editId ? '/admin/cmspro/taskmgr/api/tasks/' + editId : '/admin/cmspro/taskmgr/api/tasks';
        var method = editId ? 'PUT' : 'POST';

        $.ajax({
            url: url,
            method: method,
            data: d.field,
            success: function(r) {
                if (r.code === 0) {
                    layer.msg(r.message || '保存成功', { icon: 1 });
                    setTimeout(function() {
                        parent.layer.closeAll();
                        if (parent.refreshTable) parent.refreshTable();
                    }, 1000);
                } else {
                    layer.msg(r.message || '保存失败', { icon: 2 });
                }
            },
            error: function() {
                layer.msg('请求失败', { icon: 2 });
            }
        });
        return false;
    });
});
</script>
</body>
</html>
