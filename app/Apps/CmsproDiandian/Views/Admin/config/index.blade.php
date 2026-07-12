<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>游戏配置</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
    .config-section { margin-bottom: 0; }
    .config-section .layui-card-header {
        font-weight: 600;
        font-size: 15px;
        border-bottom: 1px solid #f0f0f0;
    }
    .config-section .layui-form-label { width: 130px; }
    .config-section .layui-input-block { margin-left: 160px; }
    .config-section .form-row { margin-bottom: 10px; }
    .status-bar {
        position: fixed;
        right: 20px;
        bottom: 20px;
        background: #fff;
        border-radius: 8px;
        box-shadow: 0 2px 12px rgba(0,0,0,0.1);
        padding: 15px 20px;
        z-index: 999;
        font-size: 13px;
    }
    .status-bar .status-item {
        display: flex;
        align-items: center;
        margin-bottom: 8px;
    }
    .status-bar .status-item:last-child { margin-bottom: 0; }
    .status-bar .status-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        margin-right: 8px;
    }
    .status-bar .status-dot.online { background: #16b777; }
    .status-bar .status-dot.offline { background: #ff5722; }
    </style>
</head>
<body>
<div class="pear-container">
    <form class="layui-form" lay-filter="configForm">

        <!-- 星尘设置 -->
        <div class="layui-card config-section">
            <div class="layui-card-header"><i class="fa fa-star" style="color:#ffb800;margin-right:6px"></i>星尘设置</div>
            <div class="layui-card-body">
                <div class="layui-form-item form-row">
                    <label class="layui-form-label">恢复速度</label>
                    <div class="layui-input-block">
                        <input type="number" name="stardust_recover_speed" lay-verify="required" class="layui-input" placeholder="每次恢复的星尘数量">
                    </div>
                </div>
                <div class="layui-form-item form-row">
                    <label class="layui-form-label">恢复间隔(毫秒)</label>
                    <div class="layui-input-block">
                        <input type="number" name="stardust_recover_interval" lay-verify="required" class="layui-input" placeholder="恢复间隔时间（毫秒）">
                    </div>
                </div>
                <div class="layui-form-item form-row">
                    <label class="layui-form-label">星尘上限</label>
                    <div class="layui-input-block">
                        <input type="number" name="stardust_max" lay-verify="required" class="layui-input" placeholder="星尘最大值">
                    </div>
                </div>
                <div class="layui-form-item" style="text-align:center">
                    <button type="button" class="layui-btn" data-group="stardust">保存星尘设置</button>
                </div>
            </div>
        </div>

        <!-- 自动产星设置 -->
        <div class="layui-card config-section">
            <div class="layui-card-header"><i class="fa fa-magic" style="color:#1e9fff;margin-right:6px"></i>自动产星设置</div>
            <div class="layui-card-body">
                <div class="layui-form-item form-row">
                    <label class="layui-form-label">产星间隔(毫秒)</label>
                    <div class="layui-input-block">
                        <input type="number" name="auto_star_interval" lay-verify="required" class="layui-input" placeholder="自动产星间隔时间（毫秒）">
                    </div>
                </div>
                <div class="layui-form-item form-row">
                    <label class="layui-form-label">最小星尘需求</label>
                    <div class="layui-input-block">
                        <input type="number" name="auto_star_min_stardust" lay-verify="required" class="layui-input" placeholder="触发自动产星的最小星尘">
                    </div>
                </div>
                <div class="layui-form-item" style="text-align:center">
                    <button type="button" class="layui-btn" data-group="auto_star">保存自动产星设置</button>
                </div>
            </div>
        </div>

        <!-- 随机机制设置 -->
        <div class="layui-card config-section">
            <div class="layui-card-header"><i class="fa fa-random" style="color:#a233c6;margin-right:6px"></i>随机机制设置</div>
            <div class="layui-card-body">
                <div class="layui-form-item form-row">
                    <label class="layui-form-label">闪光星概率%</label>
                    <div class="layui-input-block">
                        <input type="number" name="flash_star_probability" lay-verify="required" class="layui-input" placeholder="闪光星出现概率（0~100）">
                    </div>
                </div>
                <div class="layui-form-item form-row">
                    <label class="layui-form-label">幸运时段启用</label>
                    <div class="layui-input-block">
                        <input type="checkbox" name="lucky_hour_enabled" lay-skin="switch" lay-text="启用|关闭" lay-filter="luckyHourSwitch">
                    </div>
                </div>
                <div class="layui-form-item form-row">
                    <label class="layui-form-label">开始时间</label>
                    <div class="layui-input-block">
                        <input type="text" name="lucky_hour_start" id="luckyHourStart" class="layui-input" placeholder="如 20:00">
                    </div>
                </div>
                <div class="layui-form-item form-row">
                    <label class="layui-form-label">结束时间</label>
                    <div class="layui-input-block">
                        <input type="text" name="lucky_hour_end" id="luckyHourEnd" class="layui-input" placeholder="如 22:00">
                    </div>
                </div>
                <div class="layui-form-item form-row">
                    <label class="layui-form-label">幸运时段倍率</label>
                    <div class="layui-input-block">
                        <select name="lucky_hour_multiplier">
                            <option value="1">1倍</option>
                            <option value="2">2倍</option>
                            <option value="3">3倍</option>
                            <option value="5">5倍</option>
                        </select>
                    </div>
                </div>
                <div class="layui-form-item" style="text-align:center">
                    <button type="button" class="layui-btn" data-group="random">保存随机机制设置</button>
                </div>
            </div>
        </div>

        <!-- 同步设置 -->
        <div class="layui-card config-section">
            <div class="layui-card-header"><i class="fa fa-refresh" style="color:#16b777;margin-right:6px"></i>同步设置</div>
            <div class="layui-card-body">
                <div class="layui-form-item form-row">
                    <label class="layui-form-label">同步间隔(秒)</label>
                    <div class="layui-input-block">
                        <input type="number" name="sync_interval" lay-verify="required" class="layui-input" placeholder="数据同步间隔时间（秒）">
                    </div>
                </div>
                <div class="layui-form-item" style="text-align:center">
                    <button type="button" class="layui-btn" data-group="sync">保存同步设置</button>
                </div>
            </div>
        </div>

        <!-- 存储设置 -->
        <div class="layui-card config-section">
            <div class="layui-card-header"><i class="fa fa-database" style="color:#e6a23c;margin-right:6px"></i>存储设置</div>
            <div class="layui-card-body">
                <div class="layui-form-item form-row">
                    <label class="layui-form-label">过期天数</label>
                    <div class="layui-input-block">
                        <input type="number" name="star_data_expire_days" lay-verify="required" class="layui-input" placeholder="星星数据过期天数">
                    </div>
                </div>
                <div class="layui-form-item" style="text-align:center">
                    <button type="button" class="layui-btn" data-group="storage">保存存储设置</button>
                </div>
            </div>
        </div>

    </form>
</div>

<!-- 系统状态栏 -->
<div class="status-bar" id="statusBar">
    <div class="status-item">
        <span class="status-dot online"></span>
        <span>总用户：<strong id="totalUsers">-</strong></span>
    </div>
    <div class="status-item">
        <span class="status-dot online"></span>
        <span>在线用户：<strong id="onlineUsers">-</strong></span>
    </div>
    <div class="status-item">
        <span class="status-dot" id="serverStatusDot"></span>
        <span>服务器：<strong id="serverStatus">检测中</strong></span>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'jquery', 'layer'], function() {
    var form = layui.form;
    var $ = layui.jquery;
    var layer = layui.layer;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    var CONFIG_API = '/admin/cmspro/diandian/api/config';
    var STATUS_API = '/admin/cmspro/diandian/api/system-status';

    // 各配置组对应的字段
    var groupFields = {
        stardust: ['stardust_recover_speed', 'stardust_recover_interval', 'stardust_max'],
        auto_star: ['auto_star_interval', 'auto_star_min_stardust'],
        random: ['flash_star_probability', 'lucky_hour_enabled', 'lucky_hour_start', 'lucky_hour_end', 'lucky_hour_multiplier'],
        sync: ['sync_interval'],
        storage: ['star_data_expire_days']
    };

    // 加载配置数据
    function loadConfig() {
        $.get(CONFIG_API, function(res) {
            if (res.code === 0 && res.data) {
                var d = res.data;
                // 填充普通输入框
                for (var key in d) {
                    var el = $('[name="' + key + '"]');
                    if (el.length && el.attr('type') !== 'checkbox') {
                        el.val(d[key]);
                    }
                }
                // 处理 switch
                if (d.lucky_hour_enabled !== undefined) {
                    var switchEl = $('[name="lucky_hour_enabled"]');
                    switchEl.prop('checked', d.lucky_hour_enabled == 1 || d.lucky_hour_enabled === true);
                }
                form.render();
            }
        });
    }

    // 加载系统状态
    function loadStatus() {
        $.get(STATUS_API, function(res) {
            if (res.code === 0 && res.data) {
                $('#totalUsers').text(res.data.total_users || 0);
                $('#onlineUsers').text(res.data.online_users || 0);
                var isOnline = res.data.server_status === 'ok' || res.data.server_status === 'online';
                $('#serverStatus').text(isOnline ? '正常' : '异常');
                $('#serverStatusDot').removeClass('online offline').addClass(isOnline ? 'online' : 'offline');
            }
        }).fail(function() {
            $('#serverStatus').text('异常');
            $('#serverStatusDot').removeClass('online').addClass('offline');
        });
    }

    // 保存配置
    $('[data-group]').on('click', function() {
        var group = $(this).data('group');
        var fields = groupFields[group];
        if (!fields) return;

        var data = {};
        for (var i = 0; i < fields.length; i++) {
            var el = $('[name="' + fields[i] + '"]');
            if (el.attr('type') === 'checkbox') {
                data[fields[i]] = el.prop('checked') ? 1 : 0;
            } else if (el.is('select')) {
                data[fields[i]] = el.val();
            } else {
                data[fields[i]] = el.val();
            }
        }

        var loading = layer.load();
        $.ajax({
            url: CONFIG_API,
            type: 'POST',
            data: data,
            success: function(r) {
                layer.close(loading);
                if (r.code === 0) {
                    layer.msg('保存成功', { icon: 1, time: 1000 });
                } else {
                    layer.msg(r.msg || '保存失败', { icon: 2 });
                }
            },
            error: function() {
                layer.close(loading);
                layer.msg('请求失败', { icon: 2 });
            }
        });
    });

    // 初始化
    loadConfig();
    loadStatus();
    // 每30秒刷新状态
    setInterval(loadStatus, 30000);
});
</script>
</body>
</html>
