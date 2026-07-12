<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>宠物设置管理</title>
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
            <div class="layui-tab layui-tab-brief" lay-filter="setting-tab">
                <ul class="layui-tab-title">
                    <li class="layui-this">饱食度设置</li>
                    <li>心情设置</li>
                    <li>休息设置</li>
                </ul>
                <div class="layui-tab-content" style="padding:20px;">
                    <!-- 饱食度设置 -->
                    <div class="layui-tab-item layui-show">
                        <form class="layui-form" lay-filter="hunger-form">
                            <div class="layui-form-item">
                                <label class="layui-form-label">每小时消耗</label>
                                <div class="layui-input-block">
                                    <input type="number" name="hunger_consumption_per_hour" lay-verify="required" class="layui-input" style="width:200px;">
                                    <div class="layui-form-mid layui-word-aux">饱食度每小时下降值</div>
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">最低饱食度</label>
                                <div class="layui-input-block">
                                    <input type="number" name="min_hunger" class="layui-input" style="width:200px;">
                                    <div class="layui-form-mid layui-word-aux">饱食度下限</div>
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">最高饱食度</label>
                                <div class="layui-input-block">
                                    <input type="number" name="max_hunger" class="layui-input" style="width:200px;">
                                    <div class="layui-form-mid layui-word-aux">饱食度上限</div>
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <div class="layui-input-block">
                                    <button type="button" class="layui-btn" id="save-hunger-btn">保存设置</button>
                                </div>
                            </div>
                        </form>
                    </div>
                    <!-- 心情设置 -->
                    <div class="layui-tab-item">
                        <form class="layui-form" lay-filter="mood-form">
                            <div class="layui-form-item">
                                <label class="layui-form-label">每小时消耗</label>
                                <div class="layui-input-block">
                                    <input type="number" name="mood_consumption_per_hour" lay-verify="required" class="layui-input" style="width:200px;">
                                    <div class="layui-form-mid layui-word-aux">心情每小时下降值</div>
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">最低心情</label>
                                <div class="layui-input-block">
                                    <input type="number" name="min_mood" class="layui-input" style="width:200px;">
                                    <div class="layui-form-mid layui-word-aux">心情下限</div>
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">最高心情</label>
                                <div class="layui-input-block">
                                    <input type="number" name="max_mood" class="layui-input" style="width:200px;">
                                    <div class="layui-form-mid layui-word-aux">心情上限</div>
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <div class="layui-input-block">
                                    <button type="button" class="layui-btn" id="save-mood-btn">保存设置</button>
                                </div>
                            </div>
                        </form>
                    </div>
                    <!-- 休息设置 -->
                    <div class="layui-tab-item">
                        <form class="layui-form" lay-filter="rest-form">
                            <div class="layui-form-item">
                                <label class="layui-form-label">休息时间段</label>
                                <div class="layui-input-block">
                                    <div id="rest-periods-container"></div>
                                    <button type="button" class="layui-btn layui-btn-sm layui-btn-normal" id="add-period-btn">
                                        <i class="layui-icon layui-icon-add-1"></i> 添加时间段
                                    </button>
                                    <div class="layui-form-mid layui-word-aux">休息时间段内消耗减半</div>
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <label class="layui-form-label">休息消耗倍率</label>
                                <div class="layui-input-block">
                                    <input type="number" name="consumption_multiplier" step="0.1" class="layui-input" style="width:200px;">
                                    <div class="layui-form-mid layui-word-aux">休息时的消耗倍率（0.5表示减半）</div>
                                </div>
                            </div>
                            <div class="layui-form-item">
                                <div class="layui-input-block">
                                    <button type="button" class="layui-btn" id="save-rest-btn">保存设置</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
    layui.use(['table', 'form', 'jquery', 'element'], function() {
        var form = layui.form;
        var $ = layui.jquery;
        var element = layui.element;

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        });

        var typeMap = { 0: 'hunger', 1: 'mood', 2: 'rest' };

        // 加载所有设置
        function loadSettings() {
            $.ajax({
                url: '/admin/cmspro/petgarden/api/pet-settings',
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0 && res.data) {
                        var settings = {};
                        (res.data.items || res.data || []).forEach(function(item) {
                            settings[item.setting_type] = item.setting_value || {};
                        });

                        // 填充饱食度
                        var hunger = settings.hunger || {};
                        form.val('hunger-form', {
                            hunger_consumption_per_hour: hunger.hunger_consumption_per_hour || 10,
                            min_hunger: hunger.min_hunger || 0,
                            max_hunger: hunger.max_hunger || 100
                        });

                        // 填充心情
                        var mood = settings.mood || {};
                        form.val('mood-form', {
                            mood_consumption_per_hour: mood.mood_consumption_per_hour || 10,
                            min_mood: mood.min_mood || 0,
                            max_mood: mood.max_mood || 100
                        });

                        // 填充休息
                        var rest = settings.rest || {};
                        renderRestPeriods(rest.time_periods || []);
                        form.val('rest-form', {
                            consumption_multiplier: rest.consumption_multiplier || 0.5
                        });
                    }
                }
            });
        }

        // 渲染休息时间段
        function renderRestPeriods(periods) {
            var container = $('#rest-periods-container');
            container.empty();
            periods.forEach(function(p, i) {
                addPeriodRow(p.start_time, p.end_time);
            });
        }

        function addPeriodRow(start, end) {
            var container = $('#rest-periods-container');
            var row = '<div class="rest-period-row" style="margin-bottom:10px;display:flex;align-items:center;gap:8px;">' +
                '<input type="text" name="start_time" placeholder="开始时间 HH:MM" value="' + (start || '') + '" class="layui-input" style="width:140px;">' +
                '<span>至</span>' +
                '<input type="text" name="end_time" placeholder="结束时间 HH:MM" value="' + (end || '') + '" class="layui-input" style="width:140px;">' +
                '<button type="button" class="layui-btn layui-btn-xs layui-btn-danger remove-period-btn">移除</button>' +
                '</div>';
            container.append(row);
        }

        $(document).on('click', '.remove-period-btn', function() {
            $(this).closest('.rest-period-row').remove();
        });

        $('#add-period-btn').on('click', function() {
            addPeriodRow('', '');
        });

        // 保存饱食度
        $('#save-hunger-btn').on('click', function() {
            var data = {
                hunger_consumption_per_hour: parseInt($('input[name=hunger_consumption_per_hour]').val()) || 10,
                min_hunger: parseInt($('input[name=min_hunger]').val()) || 0,
                max_hunger: parseInt($('input[name=max_hunger]').val()) || 100
            };
            $.ajax({
                url: '/admin/cmspro/petgarden/api/pet-settings/hunger',
                type: 'PUT',
                dataType: 'json',
                contentType: 'application/json',
                data: JSON.stringify({ setting_value: data }),
                success: function(res) {
                    if (res.code === 0) {
                        layer.msg('保存成功', { icon: 1, time: 1000 });
                    } else {
                        layer.msg(res.message || '保存失败', { icon: 2, time: 1000 });
                    }
                },
                error: function() {
                    layer.msg('请求失败', { icon: 2, time: 1000 });
                }
            });
        });

        // 保存心情
        $('#save-mood-btn').on('click', function() {
            var data = {
                mood_consumption_per_hour: parseInt($('input[name=mood_consumption_per_hour]').val()) || 10,
                min_mood: parseInt($('input[name=min_mood]').val()) || 0,
                max_mood: parseInt($('input[name=max_mood]').val()) || 100
            };
            $.ajax({
                url: '/admin/cmspro/petgarden/api/pet-settings/mood',
                type: 'PUT',
                dataType: 'json',
                contentType: 'application/json',
                data: JSON.stringify({ setting_value: data }),
                success: function(res) {
                    if (res.code === 0) {
                        layer.msg('保存成功', { icon: 1, time: 1000 });
                    } else {
                        layer.msg(res.message || '保存失败', { icon: 2, time: 1000 });
                    }
                },
                error: function() {
                    layer.msg('请求失败', { icon: 2, time: 1000 });
                }
            });
        });

        // 保存休息
        $('#save-rest-btn').on('click', function() {
            var periods = [];
            $('.rest-period-row').each(function() {
                var start = $(this).find('input[name=start_time]').val();
                var end = $(this).find('input[name=end_time]').val();
                if (start && end) {
                    periods.push({ start_time: start, end_time: end });
                }
            });
            var data = {
                time_periods: periods,
                consumption_multiplier: parseFloat($('input[name=consumption_multiplier]').val()) || 0.5
            };
            $.ajax({
                url: '/admin/cmspro/petgarden/api/pet-settings/rest',
                type: 'PUT',
                dataType: 'json',
                contentType: 'application/json',
                data: JSON.stringify({ setting_value: data }),
                success: function(res) {
                    if (res.code === 0) {
                        layer.msg('保存成功', { icon: 1, time: 1000 });
                    } else {
                        layer.msg(res.message || '保存失败', { icon: 2, time: 1000 });
                    }
                },
                error: function() {
                    layer.msg('请求失败', { icon: 2, time: 1000 });
                }
            });
        });

        loadSettings();
    });
</script>
</body>
</html>
