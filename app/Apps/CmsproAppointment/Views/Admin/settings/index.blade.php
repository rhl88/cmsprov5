<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>应用设置</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<style>
    .settings-section { margin-bottom: 20px; }
    .settings-section .section-title { font-size: 16px; font-weight: 600; padding: 10px 0; border-bottom: 2px solid #1e9fff; margin-bottom: 15px; }
    .settings-item { margin-bottom: 15px; }
    .settings-item .item-label { display: inline-block; width: 180px; text-align: right; padding-right: 10px; color: #333; font-weight: 500; }
    .settings-item .item-tips { color: #999; font-size: 12px; margin-top: 4px; padding-left: 190px; }
    .settings-item .layui-input { width: 400px; }
    .settings-item .layui-textarea { width: 400px; }
    .settings-item .layui-form-switch { margin-top: 6px; }
    .btn-area { padding: 20px 0 20px 190px; }
</style>
<body>
<div class="pear-container" style="padding: 15px;">
    <form class="layui-form" lay-filter="settingsForm">
        <div class="layui-card">
            <div class="layui-card-body" style="padding: 20px;">

                <div class="settings-section">
                    <div class="section-title">基础设置</div>

                    <div class="settings-item">
                        <label class="item-label">开启在线支付</label>
                        <input type="checkbox" name="payment_enabled" lay-skin="switch" lay-text="开启|关闭" lay-filter="payment_enabled">
                    </div>

                    <div class="settings-item">
                        <label class="item-label">最大提前预约天数</label>
                        <input type="number" name="appointment_advance_days" class="layui-input" style="display:inline-block;" min="1" max="90" placeholder="请输入天数">
                        <div class="item-tips">用户最多可提前多少天预约</div>
                    </div>

                    <div class="settings-item">
                        <label class="item-label">每人每日最大预约数</label>
                        <input type="number" name="max_daily_appointments" class="layui-input" style="display:inline-block;" min="1" max="20" placeholder="请输入次数">
                        <div class="item-tips">同一用户每天最多可预约次数</div>
                    </div>

                    <div class="settings-item">
                        <label class="item-label">号源预占时长(分钟)</label>
                        <input type="number" name="slot_hold_minutes" class="layui-input" style="display:inline-block;" min="1" max="30" placeholder="请输入分钟数">
                        <div class="item-tips">用户选择时段后号源锁定时间</div>
                    </div>

                    <div class="settings-item">
                        <label class="item-label">取消预约截止时间(小时)</label>
                        <input type="number" name="cancel_deadline_hours" class="layui-input" style="display:inline-block;" min="0" max="72" placeholder="请输入小时数">
                        <div class="item-tips">预约开始前多少小时可取消，0表示不限制</div>
                    </div>

                    <div class="settings-item">
                        <label class="item-label">自动确认预约</label>
                        <input type="checkbox" name="auto_confirm" lay-skin="switch" lay-text="开启|关闭" lay-filter="auto_confirm">
                        <div class="item-tips">开启后预约创建后自动确认，无需人工审核</div>
                    </div>

                    <div class="settings-item">
                        <label class="item-label">节假日设置</label>
                        <textarea name="holidays" class="layui-textarea" style="display:inline-block;" rows="4" placeholder="节假日日期，每行一个，如 2026-10-01"></textarea>
                        <div class="item-tips">节假日日期，每行一个，如 2026-10-01</div>
                    </div>
                </div>

                <div class="settings-section">
                    <div class="section-title">班次设置</div>

                    <div class="settings-item">
                        <label class="item-label">班次配置</label>
                        <textarea name="work_shifts" class="layui-textarea" style="display:inline-block;" rows="6" placeholder='JSON格式，如：[{"name":"上午","start":"08:00","end":"12:00"}]'></textarea>
                        <div class="item-tips">JSON格式班次配置，每个班次包含name/start/end</div>
                    </div>
                </div>

                <div class="settings-section">
                    <div class="section-title">访问设置</div>

                    <div class="settings-item">
                        <label class="item-label">访问模式</label>
                        <div class="layui-input-inline" style="width:400px;">
                            <select name="access_mode">
                                <option value="path">路径前缀</option>
                                <option value="domain">子域名绑定</option>
                            </select>
                        </div>
                    </div>

                    <div class="settings-item">
                        <label class="item-label">绑定域名</label>
                        <input type="text" name="access_domain" class="layui-input" style="display:inline-block;" placeholder="子域名模式下生效，如 appointment.example.com">
                        <div class="item-tips">子域名模式下生效，如 appointment.example.com</div>
                    </div>

                    <div class="settings-item">
                        <label class="item-label">路径前缀</label>
                        <input type="text" name="access_path" class="layui-input" style="display:inline-block;" placeholder="路径前缀模式下生效，如 appointment">
                        <div class="item-tips">路径前缀模式下生效，如设置为 appointment 则通过 /appointment/ 访问</div>
                    </div>
                </div>

                <div class="btn-area">
                    <button class="layui-btn" lay-submit lay-filter="saveSettings"><i class="layui-icon layui-icon-ok"></i> 保存设置</button>
                </div>

            </div>
        </div>
    </form>
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
    layui.use(['form', 'jquery', 'layer'], function() {
        var form = layui.form;
        var $ = layui.jquery;
        var layer = layui.layer;

        $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

        // 加载当前配置
        function loadSettings() {
            $.ajax({
                url: '/admin/cmspro/appointment/api/settings',
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0 && res.data) {
                        var d = res.data;
                        // 填充表单
                        if (d.payment_enabled !== undefined) {
                            $('input[name="payment_enabled"]').prop('checked', d.payment_enabled == '1' || d.payment_enabled === true);
                        }
                        if (d.appointment_advance_days !== undefined) {
                            $('input[name="appointment_advance_days"]').val(d.appointment_advance_days);
                        }
                        if (d.max_daily_appointments !== undefined) {
                            $('input[name="max_daily_appointments"]').val(d.max_daily_appointments);
                        }
                        if (d.slot_hold_minutes !== undefined) {
                            $('input[name="slot_hold_minutes"]').val(d.slot_hold_minutes);
                        }
                        if (d.cancel_deadline_hours !== undefined) {
                            $('input[name="cancel_deadline_hours"]').val(d.cancel_deadline_hours);
                        }
                        if (d.auto_confirm !== undefined) {
                            $('input[name="auto_confirm"]').prop('checked', d.auto_confirm == '1' || d.auto_confirm === true);
                        }
                        if (d.holidays !== undefined) {
                            $('textarea[name="holidays"]').val(d.holidays);
                        }
                        if (d.work_shifts !== undefined) {
                            $('textarea[name="work_shifts"]').val(d.work_shifts);
                        }
                        if (d.access_mode !== undefined) {
                            $('select[name="access_mode"]').val(d.access_mode);
                        }
                        if (d.access_domain !== undefined) {
                            $('input[name="access_domain"]').val(d.access_domain);
                        }
                        if (d.access_path !== undefined) {
                            $('input[name="access_path"]').val(d.access_path);
                        }
                        form.render();
                    }
                }
            });
        }

        loadSettings();

        // 保存设置
        form.on('submit(saveSettings)', function(data) {
            var field = data.field;

            // switch 未勾选时不会提交，需手动补0
            if (!field.payment_enabled) field.payment_enabled = '0';
            else field.payment_enabled = '1';

            if (!field.auto_confirm) field.auto_confirm = '0';
            else field.auto_confirm = '1';

            var loading = layer.load();
            $.ajax({
                url: '/admin/cmspro/appointment/api/settings',
                type: 'PUT',
                dataType: 'json',
                contentType: 'application/json',
                data: JSON.stringify({ settings: field }),
                success: function(res) {
                    layer.close(loading);
                    if (res.code === 0) {
                        layer.msg('保存成功', { icon: 1, time: 1500 });
                    } else {
                        layer.msg(res.message || '保存失败', { icon: 2, time: 1500 });
                    }
                },
                error: function() {
                    layer.close(loading);
                    layer.msg('请求失败', { icon: 2, time: 1500 });
                }
            });
            return false;
        });
    });
</script>
</body>
</html>
