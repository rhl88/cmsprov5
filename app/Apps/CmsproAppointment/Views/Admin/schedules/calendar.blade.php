<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>排班日历</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        /* 工具栏 - 月份切换 */
        .calendar-toolbar {
            align-items: center;
            gap: 10px;
            padding: 10px 0 4px;
            position: relative;
        }
        .calendar-toolbar .toolbar-center {
            display: flex;
            align-items: center;
            gap: 8px;
            position: absolute;
            left: 50%;
            transform: translateX(-50%);
        }
        .calendar-toolbar .month-nav {
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .calendar-toolbar .month-nav .month-label {
            font-size: 16px;
            font-weight: 600;
            min-width: 120px;
            text-align: center;
        }
        .calendar-toolbar .month-nav button {
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* 第二行：图例+批量按钮 */
        .calendar-legend-row {
            display: flex;
            align-items: center;
            padding: 4px 0 10px;
        }
        .calendar-legend-row .legend-bar {
            display: flex;
            align-items: center;
            gap: 16px;
            font-size: 13px;
        }
        .calendar-legend-row .legend-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-left: auto;
        }
        .legend-bar .legend-item {
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .legend-bar .legend-dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            display: inline-block;
        }
        .legend-dot.work { background: #4caf50; }
        .legend-dot.rest-partial { background: #ff9800; }
        .legend-dot.rest-all { background: #f44336; }
        .legend-dot.special { background: #2196f3; }
        .legend-dot.off { background: #bbb; }

        /* 日历容器 */
        .calendar-wrapper {
            overflow-x: auto;
            border: 1px solid #e6e6e6;
            border-radius: 4px;
        }
        .calendar-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            min-width: 800px;
        }
        .calendar-table th,
        .calendar-table td {
            border: 1px solid #e6e6e6;
            padding: 0;
            vertical-align: middle;
        }

        /* 表头 */
        .calendar-table thead th {
            position: sticky;
            top: 0;
            z-index: 5;
            background: #fafafa;
            font-weight: 600;
            font-size: 13px;
        }
        .calendar-table thead th.doctor-col {
            position: sticky;
            left: 0;
            z-index: 15;
            background: #fafafa;
            min-width: 130px;
            width: 130px;
        }
        .calendar-table thead th.date-col {
            min-width: 80px;
            width: 80px;
            text-align: center;
        }
        .calendar-table thead th.weekend-col {
            background: #f0f0f0;
        }
        .calendar-table thead th.today-col {
            background: #e3f2fd;
            border-bottom: 2px solid #2196f3;
        }

        /* 左侧医生列 */
        .calendar-table tbody td.doctor-col {
            position: sticky;
            left: 0;
            z-index: 10;
            background: #fff;
            min-width: 130px;
            width: 130px;
            padding: 6px 8px;
        }
        .calendar-table tbody td.doctor-col .doctor-name {
            font-weight: 600;
            font-size: 13px;
            color: #333;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .calendar-table tbody td.doctor-col .doctor-dept {
            font-size: 12px;
            color: #999;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* 日期格子 */
        .calendar-table tbody td.date-col {
            min-width: 80px;
            width: 80px;
            text-align: center;
            cursor: pointer;
            padding: 4px 2px;
            font-size: 12px;
            transition: opacity 0.15s;
        }
        .calendar-table tbody td.date-col:hover {
            opacity: 0.8;
        }
        .calendar-table tbody td.weekend-col {
            background: #fafafa;
        }
        .calendar-table tbody td.weekend-col:hover {
            background: #f0f0f0;
        }

        /* 格子状态样式 */
        .cell-work {
            background: #e8f5e9;
            color: #2e7d32;
            border-left: 3px solid #4caf50;
        }
        .cell-rest-partial {
            background: #fff3e0;
            color: #e65100;
            border-left: 3px solid #ff9800;
        }
        .cell-rest-all {
            background: #ffebee;
            color: #c62828;
            border-left: 3px solid #f44336;
        }
        .cell-special {
            background: #e3f2fd;
            color: #1565c0;
            border-left: 3px solid #2196f3;
        }
        .cell-off {
            background: #f5f5f5;
            color: #999;
        }
        .cell-work.weekend-col {
            background: #e8f5e9;
        }
        .cell-rest-partial.weekend-col {
            background: #fff3e0;
        }
        .cell-rest-all.weekend-col {
            background: #ffebee;
        }
        .cell-special.weekend-col {
            background: #e3f2fd;
        }

        /* 今日标记 */
        .calendar-table tbody td.today-col {
            outline: 2px solid #2196f3;
            outline-offset: -2px;
        }

        .calendar-empty {
            text-align: center;
            padding: 60px 0;
            color: #999;
            font-size: 14px;
        }

        /* 批量弹窗日期多选 */
        .batch-date-list {
            max-height: 200px;
            overflow-y: auto;
            border: 1px solid #e6e6e6;
            border-radius: 4px;
            padding: 6px;
        }
        .batch-date-list label {
            display: block;
            padding: 2px 0;
            font-size: 13px;
        }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-body">
            <form class="layui-form" action="">
                <div class="layui-row layui-col-space10">
                    <div class="layui-col-md2">
                        <select name="institution_id" id="filter-institution" lay-filter="filter-institution" lay-search>
                            <option value="">全部机构</option>
                        </select>
                    </div>
                    <div class="layui-col-md2">
                        <select name="department_id" id="filter-department" lay-filter="filter-department" lay-search>
                            <option value="">全部科室</option>
                        </select>
                    </div>
                    <div class="layui-col-md2">
                        <select name="doctor_id" id="filter-doctor" lay-filter="filter-doctor" lay-search>
                            <option value="">全部医生</option>
                        </select>
                    </div>
                    <div class="layui-col-md6" style="text-align:right; display:flex; align-items:center; justify-content:flex-end;">
                        <a href="/admin/cmspro/appointment/schedules" class="layui-btn layui-btn-sm layui-btn-primary"><i class="layui-icon layui-icon-return"></i> 返回列表</a>
                    </div>
                </div>
            </form>
            <div class="calendar-toolbar">
                <div class="toolbar-center">
                    <div class="month-nav">
                        <button type="button" class="layui-btn layui-btn-sm layui-btn-primary" id="btn-prev-month"><i class="layui-icon layui-icon-left"></i></button>
                        <span class="month-label" id="month-label"></span>
                        <button type="button" class="layui-btn layui-btn-sm layui-btn-primary" id="btn-next-month"><i class="layui-icon layui-icon-right"></i></button>
                    </div>
                    <button type="button" class="layui-btn layui-btn-sm" id="btn-today">今天</button>
                </div>
            </div>
            <div class="calendar-legend-row">
                <div class="legend-bar">
                    <span class="legend-item"><span class="legend-dot work"></span> 正常出诊</span>
                    <span class="legend-item"><span class="legend-dot rest-partial"></span> 班次休息</span>
                    <span class="legend-item"><span class="legend-dot rest-all"></span> 全天休息</span>
                    <span class="legend-item"><span class="legend-dot special"></span> 特殊排班</span>
                    <span class="legend-item"><span class="legend-dot off"></span> 非出诊日</span>
                </div>
                <div class="legend-actions">
                    <button type="button" class="layui-btn layui-btn-sm layui-btn-normal" id="btn-batch-work"><i class="layui-icon layui-icon-add-1"></i> 批量出诊</button>
                    <button type="button" class="layui-btn layui-btn-sm layui-btn-warm" id="btn-batch-rest"><i class="layui-icon layui-icon-close"></i> 批量休息</button>
                </div>
            </div>
        </div>
    </div>

    <div class="layui-card">
        <div class="layui-card-body" style="padding:0;">
            <div class="calendar-wrapper" id="calendar-wrapper">
                <div class="calendar-empty" id="calendar-empty">请选择机构后查看排班日历</div>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'jquery', 'layer', 'laydate'], function() {
    var form = layui.form;
    var $ = layui.jquery;
    var layer = layui.layer;
    var laydate = layui.laydate;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    // 当前月份
    var currentYear, currentMonth;
    (function() {
        var now = new Date();
        currentYear = now.getFullYear();
        currentMonth = now.getMonth() + 1;
    })();

    // 今日日期字符串
    var todayStr = (function() {
        var now = new Date();
        return now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0') + '-' + String(now.getDate()).padStart(2, '0');
    })();

    // 缓存数据
    var calendarData = null;
    var workShifts = [];

    // 格式化月份标签
    function formatMonthLabel(year, month) {
        return year + '年' + month + '月';
    }

    // 格式化月份参数
    function formatMonthParam(year, month) {
        return year + '-' + (month < 10 ? '0' + month : month);
    }

    // 更新月份标签
    function updateMonthLabel() {
        $('#month-label').text(formatMonthLabel(currentYear, currentMonth));
    }

    // 切换月份
    function changeMonth(delta) {
        currentMonth += delta;
        if (currentMonth > 12) { currentMonth = 1; currentYear++; }
        else if (currentMonth < 1) { currentMonth = 12; currentYear--; }
        updateMonthLabel();
        loadCalendar();
    }

    // 获取星期名称
    function getWeekDayName(dayIndex) {
        // dayOfWeekIso: 1=周一, 7=周日
        var names = ['一', '二', '三', '四', '五', '六', '日'];
        return names[dayIndex - 1];
    }

    // 计算格子状态
    function getCellStatus(doctor, dept, dateStr, weekday, scheduleMap, specialMap, shifts) {
        var key = doctor.id + '_' + dept.department_id + '_' + dateStr;
        var allShiftKeys = shifts.map(function(s) { return s.key; });

        // 优先检查特殊排班
        var special = specialMap[key];
        if (special) {
            var typeNames = {1: '加诊', 2: '停诊', 3: '代诊'};
            return {
                status: 'special',
                label: '特',
                color: 'blue',
                scheduleId: null,
                specialId: special.id,
                specialType: special.type,
                specialTypeName: typeNames[special.type] || '特殊',
                specialTimeSlots: special.time_slots,
                remark: special.remark || ''
            };
        }

        var schedule = scheduleMap[key];
        if (schedule) {
            var restShifts = schedule.rest_shifts || [];
            if (restShifts.length === 0) {
                return { status: 'work', label: '全天', color: 'green', scheduleId: schedule.id, remark: schedule.remark || '' };
            } else if (restShifts.length >= allShiftKeys.length) {
                return { status: 'rest-all', label: '全天休', color: 'red', scheduleId: schedule.id, remark: schedule.remark || '' };
            } else {
                var workNames = allShiftKeys.filter(function(k) { return restShifts.indexOf(k) === -1; })
                    .map(function(k) { var s = shifts.find(function(w) { return w.key === k; }); return s ? s.name : k; });
                return { status: 'rest-partial', label: workNames.join(' '), color: 'orange', scheduleId: schedule.id, remark: schedule.remark || '' };
            }
        } else {
            // 无排班记录，根据出诊日配置判断
            // consultation_days 使用 dayOfWeekIso 格式（1=周一, 7=周日）
            if (dept.consultation_days && dept.consultation_days.indexOf(weekday) !== -1) {
                return { status: 'work', label: '出诊', color: 'green', scheduleId: null, remark: '' };
            }
            return { status: 'off', label: '-', color: 'gray', scheduleId: null, remark: '' };
        }
    }

    // 渲染日历表格
    function renderCalendar(data) {
        if (!data || !data.doctors || data.doctors.length === 0) {
            $('#calendar-wrapper').html('<div class="calendar-empty">暂无排班数据</div>');
            return;
        }

        var doctors = data.doctors;
        var scheduleMap = data.schedule_map || {};
        var specialMap = data.special_map || {};
        var monthDays = data.month_days || [];
        workShifts = data.work_shifts || [];

        var html = '<table class="calendar-table">';

        // 表头 - 日期行
        html += '<thead><tr>';
        html += '<th class="doctor-col">医生/科室</th>';
        for (var i = 0; i < monthDays.length; i++) {
            var day = monthDays[i];
            var isWeekend = (day.weekday === 6 || day.weekday === 7);
            var isToday = (day.date === todayStr);
            var cls = 'date-col';
            if (isWeekend) cls += ' weekend-col';
            if (isToday) cls += ' today-col';
            html += '<th class="' + cls + '">' + day.label.replace(/^\d+月/, '') + '</th>';
        }
        html += '</tr>';

        // 表头 - 星期行
        html += '<tr>';
        html += '<th class="doctor-col"></th>';
        for (var i = 0; i < monthDays.length; i++) {
            var day = monthDays[i];
            var isWeekend = (day.weekday === 6 || day.weekday === 7);
            var isToday = (day.date === todayStr);
            var cls = 'date-col';
            if (isWeekend) cls += ' weekend-col';
            if (isToday) cls += ' today-col';
            html += '<th class="' + cls + '">' + getWeekDayName(day.weekday) + '</th>';
        }
        html += '</tr></thead>';

        // 表体 - 医生行
        html += '<tbody>';
        for (var i = 0; i < doctors.length; i++) {
            var doctor = doctors[i];
            var departments = doctor.departments || [];
            for (var j = 0; j < departments.length; j++) {
                var dept = departments[j];
                html += '<tr>';
                html += '<td class="doctor-col">';
                html += '<div class="doctor-name" title="' + doctor.name + '">' + doctor.name + '</div>';
                html += '<div class="doctor-dept" title="' + dept.department_name + '">' + dept.department_name + '</div>';
                html += '</td>';
                for (var d = 0; d < monthDays.length; d++) {
                    var dayInfo = monthDays[d];
                    var isWeekend = (dayInfo.weekday === 6 || dayInfo.weekday === 7);
                    var isToday = (dayInfo.date === todayStr);
                    var cellStatus = getCellStatus(doctor, dept, dayInfo.date, dayInfo.weekday, scheduleMap, specialMap, workShifts);

                    var cellClass = 'date-col';
                    if (isWeekend) cellClass += ' weekend-col';
                    if (isToday) cellClass += ' today-col';
                    if (cellStatus.status === 'work') {
                        cellClass += ' cell-work';
                    } else if (cellStatus.status === 'rest-partial') {
                        cellClass += ' cell-rest-partial';
                    } else if (cellStatus.status === 'rest-all') {
                        cellClass += ' cell-rest-all';
                    } else if (cellStatus.status === 'special') {
                        cellClass += ' cell-special';
                    } else {
                        cellClass += ' cell-off';
                    }

                    var dataAttrs = ' data-doctor-id="' + doctor.id + '"'
                        + ' data-doctor-name="' + doctor.name + '"'
                        + ' data-dept-id="' + dept.department_id + '"'
                        + ' data-dept-name="' + dept.department_name + '"'
                        + ' data-date="' + dayInfo.date + '"'
                        + ' data-weekday="' + dayInfo.weekday + '"'
                        + ' data-status="' + cellStatus.status + '"'
                        + ' data-schedule-id="' + (cellStatus.scheduleId || '') + '"'
                        + ' data-remark="' + (cellStatus.remark || '') + '"';

                    if (cellStatus.specialId) {
                        dataAttrs += ' data-special-id="' + cellStatus.specialId + '"';
                        dataAttrs += ' data-special-type="' + cellStatus.specialType + '"';
                        dataAttrs += ' data-special-type-name="' + cellStatus.specialTypeName + '"';
                        dataAttrs += ' title="' + cellStatus.specialTypeName + (cellStatus.remark ? '：' + cellStatus.remark : '') + '"';
                    }

                    html += '<td class="' + cellClass + '"' + dataAttrs + '>';
                    html += '<span>' + cellStatus.label + '</span>';
                    html += '</td>';
                }
                html += '</tr>';
            }
        }
        html += '</tbody></table>';

        $('#calendar-wrapper').html(html);
    }

    // 加载日历数据
    function loadCalendar() {
        var institutionId = $('#filter-institution').val();
        var departmentId = $('#filter-department').val();
        var doctorId = $('#filter-doctor').val();
        var monthParam = formatMonthParam(currentYear, currentMonth);

        var params = 'month=' + monthParam;
        if (institutionId) params += '&institution_id=' + institutionId;
        if (departmentId) params += '&department_id=' + departmentId;
        if (doctorId) params += '&doctor_id=' + doctorId;

        var loading = layer.load();
        $.ajax({
            url: '/admin/cmspro/appointment/api/schedules/calendar?' + params,
            type: 'GET',
            dataType: 'json',
            success: function(res) {
                layer.close(loading);
                if (res.code === 0) {
                    calendarData = res.data;
                    renderCalendar(res.data);
                    // 自动滚动到今天
                    setTimeout(function() {
                        var $today = $('.calendar-table .today-col').first();
                        if ($today.length) {
                            var wrapper = document.getElementById('calendar-wrapper');
                            var todayOffset = $today[0].offsetLeft - 150;
                            wrapper.scrollLeft = Math.max(0, todayOffset);
                        }
                    }, 100);
                } else {
                    layer.msg(res.message || '加载失败', { icon: 2, time: 1500 });
                    $('#calendar-wrapper').html('<div class="calendar-empty">加载失败</div>');
                }
            },
            error: function() {
                layer.close(loading);
                layer.msg('请求失败', { icon: 2, time: 1500 });
                $('#calendar-wrapper').html('<div class="calendar-empty">请求失败</div>');
            }
        });
    }

    // 加载机构下拉
    $.ajax({
        url: '/admin/cmspro/appointment/api/institutions/all',
        type: 'GET', dataType: 'json',
        success: function(res) {
            if (res.code === 0 && res.data) {
                var html = '<option value="">全部机构</option>';
                res.data.forEach(function(item) { html += '<option value="' + item.id + '">' + item.name + '</option>'; });
                $('#filter-institution').html(html);
                form.render('select');
            }
        }
    });

    // 机构→科室级联 + 自动加载日历
    form.on('select(filter-institution)', function(data) {
        if (!data.value) {
            $('#filter-department').html('<option value="">全部科室</option>');
            $('#filter-doctor').html('<option value="">全部医生</option>');
            form.render('select');
            loadCalendar();
            return;
        }
        $.ajax({
            url: '/admin/cmspro/appointment/api/departments?institution_id=' + data.value + '&per_page=200',
            type: 'GET', dataType: 'json',
            success: function(res) {
                var html = '<option value="">全部科室</option>';
                if (res.code === 0 && res.data && res.data.items) {
                    res.data.items.forEach(function(item) { html += '<option value="' + item.id + '">' + item.name + '</option>'; });
                }
                $('#filter-department').html(html);
                $('#filter-doctor').html('<option value="">全部医生</option>');
                form.render('select');
            }
        });
        // 选择机构后自动加载日历（全部科室/全部医生）
        loadCalendar();
    });

    // 科室→医生级联
    form.on('select(filter-department)', function(data) {
        var instId = $('#filter-institution').val();
        if (data.value && instId) {
            $.ajax({
                url: '/admin/cmspro/appointment/api/doctors?institution_id=' + instId + '&department_id=' + data.value + '&per_page=200',
                type: 'GET', dataType: 'json',
                success: function(res) {
                    var html = '<option value="">全部医生</option>';
                    if (res.code === 0 && res.data && res.data.items) {
                        res.data.items.forEach(function(item) { html += '<option value="' + item.id + '">' + item.name + '</option>'; });
                    }
                    $('#filter-doctor').html(html);
                    form.render('select');
                }
            });
        } else if (instId) {
            $.ajax({
                url: '/admin/cmspro/appointment/api/doctors?institution_id=' + instId + '&per_page=200',
                type: 'GET', dataType: 'json',
                success: function(res) {
                    var html = '<option value="">全部医生</option>';
                    if (res.code === 0 && res.data && res.data.items) {
                        res.data.items.forEach(function(item) { html += '<option value="' + item.id + '">' + item.name + '</option>'; });
                    }
                    $('#filter-doctor').html(html);
                    form.render('select');
                }
            });
        } else {
            $('#filter-doctor').html('<option value="">全部医生</option>');
            form.render('select');
        }
        loadCalendar();
    });

    // 筛选变更时重新加载
    form.on('select(filter-doctor)', function() { loadCalendar(); });

    // 月份导航
    $('#btn-prev-month').on('click', function() { changeMonth(-1); });
    $('#btn-next-month').on('click', function() { changeMonth(1); });
    $('#btn-today').on('click', function() {
        var now = new Date();
        currentYear = now.getFullYear();
        currentMonth = now.getMonth() + 1;
        updateMonthLabel();
        loadCalendar();
        // 日历加载后滚动到今天
        setTimeout(function() {
            var $today = $('.calendar-table .today-col').first();
            if ($today.length) {
                var wrapper = document.getElementById('calendar-wrapper');
                var todayOffset = $today[0].offsetLeft - 150;
                wrapper.scrollLeft = Math.max(0, todayOffset);
            }
        }, 300);
    });

    // 点击格子 - 排班设置弹窗
    $(document).on('click', '.calendar-table td.date-col', function() {
        var $cell = $(this);
        var doctorId = $cell.data('doctor-id');
        var doctorName = $cell.data('doctor-name');
        var deptId = $cell.data('dept-id');
        var deptName = $cell.data('dept-name');
        var dateStr = $cell.data('date');
        var status = $cell.data('status');
        var scheduleId = $cell.data('schedule-id');
        var remark = $cell.data('remark') || '';
        var specialId = $cell.data('special-id');

        // 特殊排班只显示详情，不可编辑
        if (specialId) {
            var typeName = $cell.data('special-type-name') || '特殊排班';
            var info = '类型：' + typeName;
            if (remark) info += '<br>备注：' + remark;
            layer.alert(info, { title: '特殊排班详情 - ' + dateStr, icon: 6 });
            return;
        }

        // 构建班次复选框
        var shiftCheckboxes = '';
        if (workShifts.length > 0) {
            var checkedKeys = [];
            if (status === 'work') {
                checkedKeys = workShifts.map(function(s) { return s.key; });
            } else if (status === 'rest-partial') {
                var key = doctorId + '_' + deptId + '_' + dateStr;
                var schedule = calendarData.schedule_map[key];
                var restShifts = schedule ? (schedule.rest_shifts || []) : [];
                checkedKeys = workShifts.map(function(s) { return s.key; }).filter(function(k) { return restShifts.indexOf(k) === -1; });
            }
            // rest-all 和 off 默认不勾选
            for (var i = 0; i < workShifts.length; i++) {
                var shift = workShifts[i];
                var checked = checkedKeys.indexOf(shift.key) !== -1 ? ' checked' : '';
                shiftCheckboxes += '<input type="checkbox" name="shift_' + shift.key + '" value="' + shift.key + '" title="' + shift.name + '(' + shift.start + '-' + shift.end + ')"' + checked + '>';
            }
        }

        var content = '<form class="layui-form" lay-filter="cell-form" style="padding:20px;">'
            + '<div class="layui-form-item"><label class="layui-form-label">医生</label><div class="layui-input-block"><input type="text" class="layui-input" value="' + doctorName + '" disabled></div></div>'
            + '<div class="layui-form-item"><label class="layui-form-label">科室</label><div class="layui-input-block"><input type="text" class="layui-input" value="' + deptName + '" disabled></div></div>'
            + '<div class="layui-form-item"><label class="layui-form-label">日期</label><div class="layui-input-block"><input type="text" class="layui-input" value="' + dateStr + '" disabled></div></div>'
            + '<div class="layui-form-item"><label class="layui-form-label">出诊班次</label><div class="layui-input-block">' + shiftCheckboxes + '</div></div>'
            + '<div class="layui-form-item layui-form-text"><label class="layui-form-label">备注</label><div class="layui-input-block"><textarea name="remark" placeholder="备注" class="layui-textarea">' + remark + '</textarea></div></div>'
            + '<div class="layui-form-item" style="text-align:center;"><button type="button" class="layui-btn" id="btn-cell-save">保存</button></div>'
            + '</form>';

        layer.open({
            type: 1, title: '排班设置', shade: 0.1, area: ['450px', '420px'],
            content: content,
            success: function() {
                form.render('checkbox');
            }
        });

        // 保存操作
        $(document).off('click', '#btn-cell-save').on('click', '#btn-cell-save', function() {
            var workShiftKeys = [];
            var allShiftKeys = workShifts.map(function(s) { return s.key; });
            for (var i = 0; i < allShiftKeys.length; i++) {
                var $cb = $('input[name="shift_' + allShiftKeys[i] + '"]');
                if ($cb.prop('checked')) {
                    workShiftKeys.push(allShiftKeys[i]);
                }
            }
            // 计算休息班次
            var restShiftKeys = allShiftKeys.filter(function(k) { return workShiftKeys.indexOf(k) === -1; });
            var newRemark = $('textarea[name="remark"]').val();

            var postData = {
                doctor_id: doctorId,
                department_id: deptId,
                schedule_date: dateStr,
                rest_shifts: restShiftKeys,
                remark: newRemark
            };

            var loading2 = layer.load();
            var ajaxOpts = {
                dataType: 'json',
                contentType: 'application/json',
                data: JSON.stringify(postData),
                success: function(res) {
                    layer.close(loading2);
                    if (res.code === 0) {
                        layer.msg('保存成功', { icon: 1, time: 1000 }, function() {
                            layer.closeAll();
                            loadCalendar();
                        });
                    } else {
                        layer.msg(res.message || '保存失败', { icon: 2, time: 1500 });
                    }
                },
                error: function() {
                    layer.close(loading2);
                    layer.msg('请求失败', { icon: 2, time: 1500 });
                }
            };

            if (scheduleId) {
                ajaxOpts.url = '/admin/cmspro/appointment/api/schedules/' + scheduleId;
                ajaxOpts.type = 'PUT';
            } else {
                ajaxOpts.url = '/admin/cmspro/appointment/api/schedules/reverse';
                ajaxOpts.type = 'POST';
            }
            $.ajax(ajaxOpts);
        });
    });

    // 批量出诊弹窗
    $('#btn-batch-work').on('click', function() {
        openBatchDialog('batch-work', '批量出诊', '/admin/cmspro/appointment/api/schedules/batch-work');
    });

    // 批量休息弹窗
    $('#btn-batch-rest').on('click', function() {
        openBatchDialog('batch-rest', '批量休息', '/admin/cmspro/appointment/api/schedules/batch-rest');
    });

    function openBatchDialog(type, title, apiUrl) {
        var isWork = (type === 'batch-work');
        var shiftLabel = isWork ? '出诊班次' : '休息班次';

        // 构建日期多选列表
        var dateListHtml = '<div class="batch-date-list" id="batch-' + type + '-dates"></div>';

        var content = '<form class="layui-form" lay-filter="batch-' + type + '-form" style="padding:20px;">'
            + '<div class="layui-form-item"><label class="layui-form-label">机构</label><div class="layui-input-block"><select id="batch-' + type + '-institution" name="institution_id" lay-verify="required" lay-filter="batch-' + type + '-institution" lay-search><option value="">请选择</option></select></div></div>'
            + '<div class="layui-form-item"><label class="layui-form-label">科室</label><div class="layui-input-block"><select id="batch-' + type + '-department" name="department_id" lay-verify="required" lay-filter="batch-' + type + '-department" lay-search><option value="">请选择</option></select></div></div>'
            + '<div class="layui-form-item"><label class="layui-form-label">医生</label><div class="layui-input-block"><select id="batch-' + type + '-doctor" name="doctor_id" lay-verify="required" lay-search><option value="">请选择</option></select></div></div>'
            + '<div class="layui-form-item"><label class="layui-form-label">选择日期</label><div class="layui-input-block">' + dateListHtml + '</div></div>'
            + '<div class="layui-form-item"><label class="layui-form-label">' + shiftLabel + '</label><div class="layui-input-block" id="batch-' + type + '-shifts"></div></div>'
            + '<div class="layui-form-item" style="text-align:center;"><button type="button" class="layui-btn" id="btn-batch-' + type + '-submit">提交</button></div>'
            + '</form>';

        layer.open({
            type: 1, title: title, shade: 0.1, area: ['520px', '560px'],
            content: content,
            success: function() {
                // 渲染班次复选框
                var shiftHtml = '';
                for (var i = 0; i < workShifts.length; i++) {
                    var s = workShifts[i];
                    shiftHtml += '<input type="checkbox" name="batch_shift_' + s.key + '" value="' + s.key + '" title="' + s.name + '(' + s.start + '-' + s.end + ')" checked>';
                }
                if (!workShifts.length) {
                    shiftHtml = '<span style="color:#999;">暂无班次配置</span>';
                }
                $('#batch-' + type + '-shifts').html(shiftHtml);
                form.render('checkbox');

                // 渲染日期多选列表
                var dateHtml = '';
                if (calendarData && calendarData.month_days) {
                    for (var i = 0; i < calendarData.month_days.length; i++) {
                        var day = calendarData.month_days[i];
                        var isWeekend = (day.weekday === 6 || day.weekday === 7);
                        dateHtml += '<label><input type="checkbox" name="batch_date" value="' + day.date + '"' + (isWeekend ? '' : ' checked') + '> ' + day.label + ' 周' + getWeekDayName(day.weekday) + '</label>';
                    }
                }
                $('#batch-' + type + '-dates').html(dateHtml);
                form.render('checkbox');

                // 加载机构并回填当前筛选
                var currentInstId = $('#filter-institution').val();
                var currentDeptId = $('#filter-department').val();
                var currentDoctorId = $('#filter-doctor').val();
                $.ajax({
                    url: '/admin/cmspro/appointment/api/institutions/all',
                    type: 'GET', dataType: 'json',
                    success: function(res) {
                        if (res.code === 0 && res.data) {
                            var html = '<option value="">请选择</option>';
                            res.data.forEach(function(item) { html += '<option value="' + item.id + '">' + item.name + '</option>'; });
                            $('#batch-' + type + '-institution').html(html);
                            if (currentInstId) {
                                $('#batch-' + type + '-institution').val(currentInstId);
                                // 机构→科室级联
                                $.ajax({
                                    url: '/admin/cmspro/appointment/api/departments?institution_id=' + currentInstId + '&per_page=200',
                                    type: 'GET', dataType: 'json',
                                    success: function(deptRes) {
                                        var deptHtml = '<option value="">请选择</option>';
                                        if (deptRes.code === 0 && deptRes.data && deptRes.data.items) {
                                            deptRes.data.items.forEach(function(item) { deptHtml += '<option value="' + item.id + '">' + item.name + '</option>'; });
                                        }
                                        $('#batch-' + type + '-department').html(deptHtml);
                                        if (currentDeptId) {
                                            $('#batch-' + type + '-department').val(currentDeptId);
                                            // 科室→医生级联
                                            $.ajax({
                                                url: '/admin/cmspro/appointment/api/doctors?institution_id=' + currentInstId + '&department_id=' + currentDeptId + '&per_page=200',
                                                type: 'GET', dataType: 'json',
                                                success: function(docRes) {
                                                    var docHtml = '<option value="">请选择</option>';
                                                    if (docRes.code === 0 && docRes.data && docRes.data.items) {
                                                        docRes.data.items.forEach(function(item) { docHtml += '<option value="' + item.id + '">' + item.name + '</option>'; });
                                                    }
                                                    $('#batch-' + type + '-doctor').html(docHtml);
                                                    if (currentDoctorId) { $('#batch-' + type + '-doctor').val(currentDoctorId); }
                                                    form.render('select');
                                                }
                                            });
                                        }
                                        form.render('select');
                                    }
                                });
                            }
                            form.render('select');
                        }
                    }
                });

                // 机构→科室级联
                form.on('select(batch-' + type + '-institution)', function(data) {
                    $('#batch-' + type + '-department').html('<option value="">请选择</option>');
                    $('#batch-' + type + '-doctor').html('<option value="">请选择</option>');
                    if (!data.value) { form.render('select'); return; }
                    $.ajax({
                        url: '/admin/cmspro/appointment/api/departments?institution_id=' + data.value + '&per_page=200',
                        type: 'GET', dataType: 'json',
                        success: function(res) {
                            var html = '<option value="">请选择</option>';
                            if (res.code === 0 && res.data && res.data.items) {
                                res.data.items.forEach(function(item) { html += '<option value="' + item.id + '">' + item.name + '</option>'; });
                            }
                            $('#batch-' + type + '-department').html(html);
                            form.render('select');
                        }
                    });
                });

                // 科室→医生级联
                form.on('select(batch-' + type + '-department)', function(data) {
                    $('#batch-' + type + '-doctor').html('<option value="">请选择</option>');
                    if (!data.value) { form.render('select'); return; }
                    var instId = $('#batch-' + type + '-institution').val();
                    $.ajax({
                        url: '/admin/cmspro/appointment/api/doctors?institution_id=' + instId + '&department_id=' + data.value + '&per_page=200',
                        type: 'GET', dataType: 'json',
                        success: function(res) {
                            var html = '<option value="">请选择</option>';
                            if (res.code === 0 && res.data && res.data.items) {
                                res.data.items.forEach(function(item) { html += '<option value="' + item.id + '">' + item.name + '</option>'; });
                            }
                            $('#batch-' + type + '-doctor').html(html);
                            form.render('select');
                        }
                    });
                });
            }
        });

        // 提交
        $(document).off('click', '#btn-batch-' + type + '-submit').on('click', '#btn-batch-' + type + '-submit', function() {
            var doctorId = $('#batch-' + type + '-doctor').val();
            var departmentId = $('#batch-' + type + '-department').val();

            if (!doctorId || !departmentId) {
                layer.msg('请选择医生和科室', { icon: 2, time: 1000 });
                return;
            }

            // 收集日期
            var dates = [];
            $('input[name="batch_date"]:checked').each(function() {
                dates.push($(this).val());
            });
            if (dates.length === 0) {
                layer.msg('请至少选择一个日期', { icon: 2, time: 1000 });
                return;
            }

            // 收集班次
            var shiftKeys = [];
            for (var i = 0; i < workShifts.length; i++) {
                var $cb = $('input[name="batch_shift_' + workShifts[i].key + '"]');
                if ($cb.prop('checked')) {
                    shiftKeys.push(workShifts[i].key);
                }
            }
            if (shiftKeys.length === 0) {
                layer.msg('请至少选择一个班次', { icon: 2, time: 1000 });
                return;
            }

            var postData = {
                doctor_id: parseInt(doctorId),
                department_id: parseInt(departmentId),
                dates: dates
            };
            if (isWork) {
                postData.work_shifts = shiftKeys;
            } else {
                postData.rest_shifts = shiftKeys;
            }

            var loading2 = layer.load();
            $.ajax({
                url: apiUrl,
                type: 'POST', dataType: 'json', contentType: 'application/json',
                data: JSON.stringify(postData),
                success: function(res) {
                    layer.close(loading2);
                    if (res.code === 0) {
                        layer.msg('操作成功', { icon: 1, time: 1500 }, function() {
                            layer.closeAll();
                            loadCalendar();
                        });
                    } else {
                        layer.msg(res.message || '操作失败', { icon: 2, time: 1500 });
                    }
                },
                error: function() {
                    layer.close(loading2);
                    layer.msg('请求失败', { icon: 2, time: 1500 });
                }
            });
        });
    }

    // 初始化
    updateMonthLabel();
});
</script>
</body>
</html>
