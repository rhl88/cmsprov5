<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>拓展配置</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
    .info-section { margin-bottom: 0; }
    .info-section .layui-card-header {
        font-weight: 600;
        font-size: 15px;
        border-bottom: 1px solid #f0f0f0;
    }
    .info-item {
        display: flex;
        align-items: center;
        padding: 8px 0;
        border-bottom: 1px solid #f6f6f6;
    }
    .info-item:last-child { border-bottom: none; }
    .info-label {
        width: 100px;
        color: #666;
        font-size: 13px;
        flex-shrink: 0;
    }
    .info-value {
        flex: 1;
        font-size: 13px;
        color: #333;
    }
    .config-section .layui-form-label { width: 130px; }
    .config-section .layui-input-block { margin-left: 160px; }
    /* 宝箱配置卡片 */
    .treasure-section { margin-top: 16px; }
    .treasure-section .layui-card-header {
        font-weight: 600;
        font-size: 15px;
        border-bottom: 1px solid #f0f0f0;
    }
    .treasure-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
        gap: 12px;
        padding: 4px 0;
    }
    .treasure-card {
        border: 1px solid #eee;
        border-radius: 8px;
        padding: 14px;
        position: relative;
        transition: all 0.2s;
        background: #fff;
    }
    .treasure-card:hover { box-shadow: 0 2px 12px rgba(0,0,0,0.08); }
    .treasure-card.disabled { opacity: 0.5; background: #fafafa; }
    .treasure-card .tc-header {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 10px;
    }
    .treasure-card .tc-icon {
        width: 32px; height: 32px;
        border-radius: 6px;
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        flex-shrink: 0;
    }
    .treasure-card .tc-icon .tc-lock {
        width: 12px; height: 12px;
        background: linear-gradient(135deg, #fff, #ffe082);
        border-radius: 50%;
        border: 1.5px solid currentColor;
    }
    .treasure-card .tc-name {
        font-weight: 600;
        font-size: 14px;
        color: #333;
    }
    .treasure-card .tc-status {
        margin-left: auto;
        font-size: 12px;
        padding: 2px 8px;
        border-radius: 10px;
    }
    .treasure-card .tc-status.on { background: #e8f5e9; color: #16b777; }
    .treasure-card .tc-status.off { background: #fce4e4; color: #f56c6c; }
    .treasure-card .tc-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 13px;
        color: #666;
        padding: 3px 0;
    }
    .treasure-card .tc-row .tc-val {
        font-weight: 600;
        color: #333;
    }
    .treasure-card .tc-row .tc-points {
        color: #e6a23c;
        font-weight: 700;
    }
    .treasure-card .tc-prob-bar {
        height: 6px;
        background: #f0f0f0;
        border-radius: 3px;
        overflow: hidden;
        margin-top: 8px;
    }
    .treasure-card .tc-prob-bar .tc-prob-fill {
        height: 100%;
        border-radius: 3px;
        transition: width 0.3s;
    }
    .treasure-card .tc-actions {
        display: flex;
        gap: 6px;
        margin-top: 10px;
        justify-content: flex-end;
    }
    .treasure-card .tc-actions .layui-btn { padding: 0 10px; height: 26px; line-height: 26px; font-size: 12px; }
    </style>
</head>
<body>
<div class="pear-container">
    <!-- 基本信息 -->
    <div class="layui-card info-section">
        <div class="layui-card-header"><i class="fa fa-info-circle" style="color:#1e9fff;margin-right:6px"></i>基本信息</div>
        <div class="layui-card-body">
            <div class="info-item">
                <span class="info-label">拓展标识</span>
                <span class="info-value" id="info-code">-</span>
            </div>
            <div class="info-item">
                <span class="info-label">拓展名称</span>
                <span class="info-value" id="info-name">-</span>
            </div>
            <div class="info-item">
                <span class="info-label">描述</span>
                <span class="info-value" id="info-description">-</span>
            </div>
            <div class="info-item">
                <span class="info-label">类型</span>
                <span class="info-value" id="info-type">-</span>
            </div>
        </div>
    </div>

    <!-- 配置表单 -->
    <div class="layui-card config-section">
        <div class="layui-card-header"><i class="fa fa-cog" style="color:#e6a23c;margin-right:6px"></i>拓展配置</div>
        <div class="layui-card-body">
            <form class="layui-form" lay-filter="configForm" id="configFormContainer">
                <!-- 动态渲染配置字段 -->
            </form>
            <div style="text-align:center;margin-top:20px;">
                <button type="button" class="layui-btn" id="saveConfig">保存配置</button>
            </div>
        </div>
    </div>

    <!-- 宝箱配置列表（仅 treasure_box 拓展显示） -->
    <div class="layui-card treasure-section" id="treasureSection" style="display:none;">
        <div class="layui-card-header">
            <i class="fa fa-trophy" style="color:#daa520;margin-right:6px"></i>宝箱奖励配置
            <button type="button" class="layui-btn layui-btn-sm layui-btn-normal" id="addTreasure" style="float:right;margin-top:8px;">
                <i class="fa fa-plus"></i> 新增宝箱
            </button>
        </div>
        <div class="layui-card-body">
            <div class="treasure-grid" id="treasureGrid"></div>
        </div>
    </div>

    <!-- 老虎机图案配置列表（仅 slot_machine 拓展显示） -->
    <div class="layui-card treasure-section" id="slotSection" style="display:none;">
        <div class="layui-card-header">
            <i class="fa fa-trophy" style="color:#e6a23c;margin-right:6px"></i>老虎机图案配置
            <button type="button" class="layui-btn layui-btn-sm layui-btn-normal" id="addSlot" style="float:right;margin-top:8px;">
                <i class="fa fa-plus"></i> 新增图案
            </button>
        </div>
        <div class="layui-card-body">
            <div class="treasure-grid" id="slotGrid"></div>
        </div>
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
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        }
    });

    // 从 URL 获取 id
    var id = null;
    var pathParts = window.location.pathname.split('/');
    id = pathParts[pathParts.length - 1];

    var extData = null;

    // 加载拓展数据
    function loadExtension() {
        var loading = layer.load();
        $.ajax({
            url: '/admin/cmspro/signin/api/extensions/' + id,
            type: 'GET',
            dataType: 'json',
            success: function(res) {
                layer.close(loading);
                if (res.code === 0 && res.data) {
                    extData = res.data;
                    renderInfo(extData);
                    renderConfig(extData);
                } else {
                    layer.msg(res.message || '获取数据失败', { icon: 2 });
                }
            },
            error: function() {
                layer.close(loading);
                layer.msg('请求失败', { icon: 2 });
            }
        });
    }

    // 渲染基本信息
    function renderInfo(data) {
        $('#info-code').text(data.code || '-');
        $('#info-name').text(data.name || '-');
        $('#info-description').text(data.description || '-');
        $('#info-type').text(data.type || '-');
    }

    // 根据拓展类型动态渲染配置表单
    function renderConfig(data) {
        var config = data.config || {};
        var html = '';

        if (data.code === 'treasure_box') {
            // 宝箱拓展：触发概率
            html += '<div class="layui-form-item">'
                + '<label class="layui-form-label">触发概率(%)</label>'
                + '<div class="layui-input-block">'
                + '<input type="number" name="trigger_probability" class="layui-input" '
                + 'value="' + (config.trigger_probability !== undefined && config.trigger_probability !== null ? config.trigger_probability : '') + '" '
                + 'placeholder="请输入触发概率（0~100）" min="0" max="100" step="0.01">'
                + '</div>'
                + '</div>';
            // 显示宝箱配置区域
            $('#treasureSection').show();
            loadTreasureList();
        } else if (data.code === 'slot_machine') {
            // 老虎机拓展：触发概率
            html += '<div class="layui-form-item">'
                + '<label class="layui-form-label">触发概率(%)</label>'
                + '<div class="layui-input-block">'
                + '<input type="number" name="trigger_probability" class="layui-input" '
                + 'value="' + (config.trigger_probability !== undefined && config.trigger_probability !== null ? config.trigger_probability : '') + '" '
                + 'placeholder="请输入触发概率（0~100）" min="0" max="100" step="0.01">'
                + '</div>'
                + '</div>';
            // 显示老虎机配置区域
            $('#slotSection').show();
            loadSlotList();
        } else {
            // 通用：遍历 config 对象渲染字段
            for (var key in config) {
                if (config.hasOwnProperty(key)) {
                    var label = key.replace(/_/g, ' ').replace(/\b\w/g, function(c) { return c.toUpperCase(); });
                    html += '<div class="layui-form-item">'
                        + '<label class="layui-form-label">' + label + '</label>'
                        + '<div class="layui-input-block">'
                        + '<input type="text" name="' + key + '" class="layui-input" '
                        + 'value="' + (config[key] !== null && config[key] !== undefined ? config[key] : '') + '">'
                        + '</div>'
                        + '</div>';
                }
            }
            if (!Object.keys(config).length) {
                html = '<div style="text-align:center;color:#999;padding:20px;">暂无配置项</div>';
            }
        }

        $('#configFormContainer').html(html);
        form.render();
    }

    // 宝箱类型颜色映射
    var treasureTypeMap = {
        '铜': { type: 'copper', color: '#cd7f32', bg: '#fdf2e9' },
        '银': { type: 'silver', color: '#a8a8a8', bg: '#f5f5f5' },
        '金': { type: 'gold', color: '#daa520', bg: '#fff8e1' },
        '钻石': { type: 'diamond', color: '#5bb8d0', bg: '#e0f7fa' }
    };

    function getTreasureStyle(name) {
        for (var k in treasureTypeMap) {
            if (name && name.indexOf(k) !== -1) return treasureTypeMap[k];
        }
        return { type: 'gold', color: '#daa520', bg: '#fff8e1' };
    }

    // 加载宝箱配置列表
    function loadTreasureList() {
        $.get('/admin/cmspro/signin/api/treasures?per_page=100', function(res) {
            var items = [];
            if (res.code === 0 && res.data) {
                items = res.data.items || res.data || [];
            }
            renderTreasureGrid(items);
        });
    }

    // 渲染宝箱卡片列表
    function renderTreasureGrid(items) {
        var html = '';
        if (!items.length) {
            html = '<div style="text-align:center;color:#999;padding:30px;grid-column:1/-1;">暂无宝箱配置，请点击右上角新增</div>';
        }
        for (var i = 0; i < items.length; i++) {
            var t = items[i];
            var style = getTreasureStyle(t.name);
            var pct = parseFloat(t.probability) || 0;
            var barColor = pct >= 50 ? '#67c23a' : pct >= 20 ? '#e6a23c' : '#f56c6c';
            var isOn = t.status == 1;

            html += '<div class="treasure-card' + (isOn ? '' : ' disabled') + '">'
                + '<div class="tc-header">'
                + '<div class="tc-icon" style="background:' + style.color + ';color:' + style.color + ';box-shadow:0 2px 8px ' + style.color + '44;">'
                + '<div class="tc-lock"></div></div>'
                + '<span class="tc-name">' + t.name + '</span>'
                + '<span class="tc-status ' + (isOn ? 'on' : 'off') + '">' + (isOn ? '启用' : '禁用') + '</span>'
                + '</div>'
                + '<div class="tc-row"><span>积分范围</span><span class="tc-points">' + t.min_points + ' ~ ' + t.max_points + '</span></div>'
                + '<div class="tc-row"><span>触发概率</span><span class="tc-val" style="color:' + barColor + ';">' + pct + '%</span></div>'
                + '<div class="tc-row"><span>排序</span><span class="tc-val">' + (t.sort || 0) + '</span></div>'
                + '<div class="tc-prob-bar"><div class="tc-prob-fill" style="width:' + Math.min(pct, 100) + '%;background:' + barColor + ';"></div></div>'
                + '<div class="tc-actions">'
                + '<button type="button" class="layui-btn layui-btn-xs" onclick="editTreasure(' + t.id + ')"><i class="fa fa-edit"></i> 编辑</button>'
                + '<button type="button" class="layui-btn layui-btn-xs layui-btn-danger" onclick="delTreasure(' + t.id + ',\'' + t.name + '\')"><i class="fa fa-trash"></i> 删除</button>'
                + '</div>'
                + '</div>';
        }
        $('#treasureGrid').html(html);
    }

    // 新增宝箱
    $('#addTreasure').on('click', function() {
        parent.layer.open({
            type: 2,
            title: '新增宝箱',
            shade: 0.3,
            area: ['550px', '550px'],
            content: '/admin/cmspro/signin/treasures/form',
            end: function() { loadTreasureList(); }
        });
    });

    // 编辑宝箱
    window.editTreasure = function(tid) {
        parent.layer.open({
            type: 2,
            title: '编辑宝箱',
            shade: 0.3,
            area: ['550px', '550px'],
            content: '/admin/cmspro/signin/treasures/form?id=' + tid,
            end: function() { loadTreasureList(); }
        });
    };

    // 删除宝箱
    window.delTreasure = function(tid, tname) {
        layer.confirm('确定要删除宝箱「' + tname + '」？', {
            icon: 3, title: '操作提示', btn: ['确定', '取消']
        }, function(index) {
            layer.close(index);
            var loading = layer.load();
            $.ajax({
                url: '/admin/cmspro/signin/api/treasures/' + tid,
                type: 'DELETE',
                dataType: 'json',
                success: function(res) {
                    layer.close(loading);
                    if (res.code === 0) {
                        layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                            loadTreasureList();
                        });
                    } else {
                        layer.msg(res.message || '删除失败', { icon: 2 });
                    }
                },
                error: function() {
                    layer.close(loading);
                    layer.msg('请求失败', { icon: 2 });
                }
            });
        });
    };

    // 加载老虎机图案列表
    function loadSlotList() {
        $.get('/admin/cmspro/signin/api/slots?per_page=100', function(res) {
            var items = [];
            if (res.code === 0 && res.data) {
                items = res.data.items || res.data || [];
            }
            renderSlotGrid(items);
        });
    }

    // 渲染老虎机图案卡片列表
    function renderSlotGrid(items) {
        var html = '';
        if (!items.length) {
            html = '<div style="text-align:center;color:#999;padding:30px;grid-column:1/-1;">暂无图案配置，请点击右上角新增</div>';
        }
        for (var i = 0; i < items.length; i++) {
            var s = items[i];
            var isOn = s.status == 1;
            html += '<div class="treasure-card' + (isOn ? '' : ' disabled') + '">'
                + '<div class="tc-header">'
                + '<span style="font-size:28px;">' + (s.icon || '🎰') + '</span>'
                + '<span class="tc-name">' + s.name + '</span>'
                + '<span class="tc-status ' + (isOn ? 'on' : 'off') + '">' + (isOn ? '启用' : '禁用') + '</span>'
                + '</div>'
                + '<div class="tc-row"><span>三连积分</span><span class="tc-points">' + s.three_match_min + ' ~ ' + s.three_match_max + '</span></div>'
                + '<div class="tc-row"><span>两连积分</span><span class="tc-val" style="color:#67c23a;">' + s.two_match_points + '</span></div>'
                + '<div class="tc-row"><span>权重</span><span class="tc-val">' + s.weight + '</span></div>'
                + '<div class="tc-actions">'
                + '<button type="button" class="layui-btn layui-btn-xs" onclick="editSlot(' + s.id + ')"><i class="fa fa-edit"></i> 编辑</button>'
                + '<button type="button" class="layui-btn layui-btn-xs layui-btn-danger" onclick="delSlot(' + s.id + ',\'' + s.name + '\')"><i class="fa fa-trash"></i> 删除</button>'
                + '</div>'
                + '</div>';
        }
        $('#slotGrid').html(html);
    }

    // 新增图案
    $('#addSlot').on('click', function() {
        parent.layer.open({
            type: 2,
            title: '新增图案',
            shade: 0.3,
            area: ['580px', '650px'],
            content: '/admin/cmspro/signin/slots/form',
            end: function() { loadSlotList(); }
        });
    });

    // 编辑图案
    window.editSlot = function(sid) {
        parent.layer.open({
            type: 2,
            title: '编辑图案',
            shade: 0.3,
            area: ['580px', '650px'],
            content: '/admin/cmspro/signin/slots/form?id=' + sid,
            end: function() { loadSlotList(); }
        });
    };

    // 删除图案
    window.delSlot = function(sid, sname) {
        layer.confirm('确定要删除图案「' + sname + '」？', {
            icon: 3, title: '操作提示', btn: ['确定', '取消']
        }, function(index) {
            layer.close(index);
            var loading = layer.load();
            $.ajax({
                url: '/admin/cmspro/signin/api/slots/' + sid,
                type: 'DELETE',
                dataType: 'json',
                success: function(res) {
                    layer.close(loading);
                    if (res.code === 0) {
                        layer.msg('删除成功', { icon: 1, time: 1000 }, function() {
                            loadSlotList();
                        });
                    } else {
                        layer.msg(res.message || '删除失败', { icon: 2 });
                    }
                },
                error: function() {
                    layer.close(loading);
                    layer.msg('请求失败', { icon: 2 });
                }
            });
        });
    };

    // 保存配置
    $('#saveConfig').on('click', function() {
        if (!extData) return;

        var formData = {};
        $('#configFormContainer input, #configFormContainer select, #configFormContainer textarea').each(function() {
            var name = $(this).attr('name');
            if (name) {
                var val = $(this).val();
                if ($(this).attr('type') === 'number') {
                    val = parseFloat(val);
                    if (isNaN(val)) val = 0;
                }
                formData[name] = val;
            }
        });

        var submitData = {
            config: formData,
            status: extData.status
        };

        var loading = layer.load();
        $.ajax({
            url: '/admin/cmspro/signin/api/extensions/' + id,
            type: 'PUT',
            dataType: 'json',
            contentType: 'application/json',
            data: JSON.stringify(submitData),
            success: function(res) {
                layer.close(loading);
                if (res.code === 0) {
                    layer.msg('保存成功', { icon: 1, time: 1000 }, function() {
                        // 关闭弹窗并刷新父页面表格
                        parent.layer.close(parent.layer.getFrameIndex(window.name));
                        parent.layui.table.reload('ext-table');
                    });
                } else {
                    layer.msg(res.message || '保存失败', { icon: 2 });
                }
            },
            error: function() {
                layer.close(loading);
                layer.msg('请求失败', { icon: 2 });
            }
        });
    });

    // 初始化
    loadExtension();
});
</script>
</body>
</html>
