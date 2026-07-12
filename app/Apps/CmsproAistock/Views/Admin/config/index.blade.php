<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>系统配置</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .stat-row { display:flex; gap:12px; margin-bottom:15px; flex-wrap:wrap; }
        .stat-card { flex:1; min-width:130px; background:#fff; border-radius:4px; padding:15px; box-shadow:0 1px 4px rgba(0,0,0,0.08); text-align:center; }
        .stat-card .stat-value { font-size:24px; font-weight:700; }
        .stat-card .stat-label { font-size:12px; color:#999; margin-top:4px; }
        .sc-blue .stat-value { color:#1e9fff; } .sc-green .stat-value { color:#52c41a; }
        .sc-red .stat-value { color:#ff4d4f; } .sc-orange .stat-value { color:#faad14; }
        .sc-purple .stat-value { color:#722ed1; } .sc-cyan .stat-value { color:#13c2c2; }
        .chart-box { background:#fff; border-radius:4px; padding:15px; margin-bottom:15px; box-shadow:0 1px 4px rgba(0,0,0,0.08); }
        .chart-box .chart-title { font-size:14px; font-weight:600; margin-bottom:10px; padding-left:10px; border-left:3px solid #1e9fff; }
        .chart-container { width:100%; height:280px; }
        .log-table { width:100%; font-size:13px; }
        .log-table th { background:#f8f8f8; padding:8px 10px; text-align:left; border-bottom:1px solid #eee; }
        .log-table td { padding:7px 10px; border-bottom:1px solid #f0f0f0; }
        .log-table tr:hover td { background:#fafafa; }
        .badge-success { color:#52c41a; } .badge-fail { color:#ff4d4f; }
        .days-select { display:inline-block; width:auto; margin-left:10px; }

        /* AI设置表单美化 */
        .ai-config-grid { display:grid; grid-template-columns: 1fr 1fr; gap:16px 24px; max-width:800px; margin:0 auto; }
        .ai-config-full { grid-column: 1 / -1; }
        .ai-section { background:#fafbfc; border-radius:6px; padding:20px 24px; margin-bottom:20px; border:1px solid #ebeef5; }
        .ai-section-title { font-size:14px; font-weight:600; color:#303133; margin-bottom:18px; padding-bottom:10px; border-bottom:1px solid #ebeef5; display:flex; align-items:center; gap:6px; }
        .ai-section-title i { color:#1e9fff; }
        .ai-field { margin-bottom:0; display:flex; align-items:center; flex-wrap:nowrap; gap:8px; }
        .ai-field .layui-form-label { width:auto; min-width:80px; padding-right:6px; font-size:13px; color:#606266; font-weight:500; white-space:nowrap; text-align:right; line-height:36px; }
        .ai-field .layui-input-block { margin-left:0; flex:1; min-width:0; }
        .ai-field .layui-input { height:36px; border-radius:4px; border-color:#dcdfe6; transition:border-color 0.2s; }
        .ai-field .layui-input:focus { border-color:#1e9fff; box-shadow:0 0 0 2px rgba(30,159,255,0.1); }
        .ai-field .layui-form-mid { color:#909399; font-size:12px; white-space:nowrap; flex-shrink:0; }
        .ai-btn-row { grid-column: 1 / -1; display:flex; justify-content:center; gap:12px; padding-top:8px; }
        .ai-btn-row .layui-btn { border-radius:4px; height:38px; line-height:38px; padding:0 28px; }

        /* AI配置档案管理 */
        .profile-active-card { background:#f0f7ff; border:1px solid #b3d8ff; border-left:4px solid #1e9fff; border-radius:4px; padding:14px 18px; margin-bottom:16px; }
        .profile-active-badge { display:inline-block; background:#1e9fff; color:#fff; font-size:11px; padding:1px 8px; border-radius:3px; line-height:18px; margin-left:8px; vertical-align:middle; }
        .profile-active-info { }
        .profile-active-info .p-name { font-size:14px; font-weight:600; color:#303133; display:flex; align-items:center; }
        .profile-active-info .p-detail { font-size:12px; color:#909399; margin-top:5px; }
        .profile-active-info .p-detail span { margin-right:16px; }
        .profile-table { width:100%; border-collapse:collapse; font-size:13px; }
        .profile-table th { background:#fafbfc; padding:10px 12px; text-align:left; border-bottom:1px solid #ebeef5; color:#606266; font-weight:500; }
        .profile-table td { padding:10px 12px; border-bottom:1px solid #f0f0f0; vertical-align:middle; }
        .profile-table tr:hover td { background:#fafbfc; }
        .profile-name-cell { font-weight:500; color:#303133; }
        .profile-model-tag { display:inline-block; background:#ecf5ff; color:#1e9fff; font-size:11px; padding:1px 8px; border-radius:3px; }
        .profile-status-on { color:#52c41a; } .profile-status-off { color:#c0c4cc; }
        .profile-actions { white-space:nowrap; }
        .profile-actions .layui-btn { height:28px; line-height:26px; padding:0 10px; font-size:12px; margin-left:4px; }
        .profile-empty { text-align:center; color:#c0c4cc; padding:40px; font-size:13px; }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">系统配置</div>
        <div class="layui-card-body">
            <div class="layui-tab layui-tab-brief" lay-filter="configTab">
                <ul class="layui-tab-title">
                    <li class="layui-this">AI设置</li>
                    <li>使用统计</li>
                </ul>
                <div class="layui-tab-content">
                    <!-- AI设置 -->
                    <div class="layui-tab-item layui-show">
                        <form class="layui-form" lay-filter="configForm">

                            <!-- AI配置档案管理 -->
                            <div class="ai-section">
                                <div class="ai-section-title"><i class="fa fa-robot"></i>AI 服务配置
                                    <button type="button" class="layui-btn layui-btn-sm layui-btn-normal" style="float:right;margin-top:2px;" id="btnAddProfile">
                                        <i class="fa fa-plus"></i> 新增配置
                                    </button>
                                </div>

                                <!-- 当前激活配置 -->
                                <div id="activeProfileCard" style="display:none;"></div>

                                <!-- 配置列表 -->
                                <div id="profileListArea">
                                    <table class="profile-table">
                                        <thead>
                                            <tr>
                                                <th style="width:180px;">名称</th>
                                                <th>服务商 / 模型</th>
                                                <th>API地址</th>
                                                <th style="width:70px;">状态</th>
                                                <th style="width:200px;">操作</th>
                                            </tr>
                                        </thead>
                                        <tbody id="profileTableBody">
                                            <tr><td colspan="5" class="profile-empty">加载中...</td></tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- 采集设置区块 -->
                            <div class="ai-section">
                                <div class="ai-section-title"><i class="fa fa-cogs"></i>采集与监控配置</div>
                                <div class="ai-config-grid">
                                    <div class="ai-field">
                                        <label class="layui-form-label">个股池上限</label>
                                        <div class="layui-input-block">
                                            <input type="number" name="pool_max_size" class="layui-input" min="10" max="200" value="100" style="width:120px;">
                                            <div class="layui-form-mid layui-word-aux">支（10~200）</div>
                                        </div>
                                    </div>
                                    <div class="ai-field">
                                        <label class="layui-form-label">数据保留天数</label>
                                        <div class="layui-input-block">
                                            <input type="number" name="data_retention_days" class="layui-input" min="7" max="90" value="30" style="width:120px;">
                                            <div class="layui-form-mid layui-word-aux">天（7~90）</div>
                                        </div>
                                    </div>
                                    <div class="ai-field">
                                        <label class="layui-form-label">异动监控</label>
                                        <div class="layui-input-block">
                                            <input type="checkbox" name="alert_monitor_enabled" lay-skin="switch" lay-text="开启|关闭" checked>
                                            <div class="layui-form-mid layui-word-aux">交易时段自动检测盘中异动</div>
                                        </div>
                                    </div>
                                    <div class="ai-field">
                                        <label class="layui-form-label">自动发布午盘</label>
                                        <div class="layui-input-block">
                                            <input type="checkbox" name="auto_publish_summary" lay-skin="switch" lay-text="开启|关闭">
                                            <div class="layui-form-mid layui-word-aux">AI生成后直接发布无需人工审核</div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- 按钮行 -->
                            <div class="ai-btn-row">
                                <button class="layui-btn layui-btn-normal" id="btnSaveConfig"><i class="fa fa-save"></i> 保存配置</button>
                                <button type="button" class="layui-btn layui-btn-warm" id="btnImportTasks"><i class="fa fa-tasks"></i> 导入定时任务</button>
                            </div>

                        </form>
                    </div>

                    <!-- 使用统计 -->
                    <div class="layui-tab-item">
                        <div style="padding:15px;">
                            <div style="margin-bottom:15px;">
                                <span style="font-weight:600;">统计周期：</span>
                                <select id="statsDays" class="days-select">
                                    <option value="7">近7天</option>
                                    <option value="30" selected>近30天</option>
                                    <option value="90">近90天</option>
                                </select>
                            </div>

                            <div id="usageStats" class="stat-row"></div>

                            <div class="chart-box">
                                <div class="chart-title">调用趋势</div>
                                <div id="usageTrendChart" class="chart-container"></div>
                            </div>

                            <div style="display:flex; gap:15px; flex-wrap:wrap;">
                                <div class="chart-box" style="flex:1; min-width:350px;">
                                    <div class="chart-title">Token消耗趋势</div>
                                    <div id="tokenTrendChart" class="chart-container"></div>
                                </div>
                                <div class="chart-box" style="flex:1; min-width:350px;">
                                    <div class="chart-title">模型调用分布</div>
                                    <div id="modelChart" class="chart-container"></div>
                                </div>
                            </div>

                            <div class="chart-box">
                                <div class="chart-title">最近调用记录</div>
                                <div id="recentLogs"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script src="{{ asset('apps/cmspro.aistock/js/echarts.min.js') }}"></script>
<script>
layui.use(['form', 'jquery', 'layer', 'element'], function(){
    var form = layui.form, $ = layui.jquery, layer = layui.layer, element = layui.element;
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    // 加载采集配置（非AI配置）
    $.get('/api/admin/cmspro/aistock/config', function(res) {
        if (res.code === 0 && res.data) {
            var data = res.data;
            form.val('configForm', {
                pool_max_size: data.pool_max_size || '100',
                data_retention_days: data.data_retention_days || '30'
            });
            if (data.alert_monitor_enabled == '1') { $('input[name="alert_monitor_enabled"]').prop('checked', true); }
            if (data.auto_publish_summary == '1') { $('input[name="auto_publish_summary"]').prop('checked', true); }
            form.render();
        }
    });

    // 保存采集配置（非AI配置）
    $('#btnSaveConfig').on('click', function() {
        var formData = {
            pool_max_size: $('input[name="pool_max_size"]').val(),
            data_retention_days: $('input[name="data_retention_days"]').val()
        };
        formData.alert_monitor_enabled = $('input[name="alert_monitor_enabled"]').is(':checked') ? '1' : '0';
        formData.auto_publish_summary = $('input[name="auto_publish_summary"]').is(':checked') ? '1' : '0';
        $.ajax({
            url: '/api/admin/cmspro/aistock/config', type: 'PUT', data: formData, dataType: 'json',
            success: function(res) {
                if (res.code === 0) { layer.msg('保存成功', {icon:1}); }
                else { layer.msg(res.message, {icon:2}); }
            }
        });
    });

    $('#btnImportTasks').on('click', function() {
        layer.confirm('将AI选股的6个定时任务导入到「任务管理」应用中，已存在的任务会跳过。确定导入？', {icon:3}, function(idx) {
            layer.close(idx);
            var loadIdx = layer.load();
            $.ajax({
                url: '/api/admin/cmspro/aistock/config/import-tasks', type: 'POST', dataType: 'json',
                success: function(res) {
                    layer.close(loadIdx);
                    layer.msg(res.message, { icon: res.code === 0 ? 1 : 2 });
                },
                error: function() { layer.close(loadIdx); layer.msg('请求失败', {icon:2}); }
            });
        });
    });

    // ==================== AI配置档案管理 ====================
    var editingProfileId = null;

    // 加载配置档案列表
    function loadProfiles() {
        $.get('/api/admin/cmspro/aistock/config/profiles', function(res) {
            if (res.code !== 0) return;
            var profiles = res.data;
            renderActiveCard(profiles);
            renderProfileTable(profiles);
        });
    }

    // 渲染当前激活配置卡片
    function renderActiveCard(profiles) {
        var active = null;
        for (var i = 0; i < profiles.length; i++) {
            if (profiles[i].is_active === 1) { active = profiles[i]; break; }
        }
        if (!active) {
            $('#activeProfileCard').hide().html('');
            return;
        }
        $('#activeProfileCard').show().html(
            '<div class="profile-active-info">'+
                '<div class="p-name">'+active.name+'<span class="profile-active-badge">当前使用中</span></div>'+
                '<div class="p-detail">'+
                    '<span><i class="fa fa-server"></i> '+active.provider+'</span>'+
                    '<span><i class="fa fa-cube"></i> '+active.model+'</span>'+
                    '<span><i class="fa fa-link"></i> '+active.base_url+'</span>'+
                '</div>'+
            '</div>'
        );
    }

    // 渲染配置列表表格
    function renderProfileTable(profiles) {
        if (!profiles.length) {
            $('#profileTableBody').html('<tr><td colspan="5" class="profile-empty">暂无AI配置，请点击"新增配置"添加</td></tr>');
            return;
        }
        var html = '';
        profiles.forEach(function(p){
            var statusHtml = p.status === 1 ? '<span class="profile-status-on"><i class="fa fa-circle" style="font-size:8px;"></i> 启用</span>' : '<span class="profile-status-off"><i class="fa fa-circle" style="font-size:8px;"></i> 禁用</span>';
            var activeTag = p.is_active === 1 ? ' <span style="color:#1e9fff;font-size:11px;">[使用中]</span>' : '';
            html += '<tr data-id="'+p.id+'">'+
                '<td class="profile-name-cell">'+p.name+activeTag+'</td>'+
                '<td>'+p.provider+' <span class="profile-model-tag">'+p.model+'</span></td>'+
                '<td style="color:#909399;font-size:12px;">'+p.base_url+'</td>'+
                '<td>'+statusHtml+'</td>'+
                '<td class="profile-actions">'+
                    (p.is_active !== 1 ? '<button type="button" class="layui-btn layui-btn-normal layui-btn-xs btn-activate" data-id="'+p.id+'"><i class="fa fa-power-off"></i> 切换</button>' : '')+
                    '<button type="button" class="layui-btn layui-btn-warm layui-btn-xs btn-edit" data-id="'+p.id+'"><i class="fa fa-edit"></i> 编辑</button>'+
                    (p.is_active !== 1 ? '<button type="button" class="layui-btn layui-btn-primary layui-btn-xs btn-toggle" data-id="'+p.id+'" data-status="'+p.status+'">'+(p.status===1?'禁用':'启用')+'</button>' : '')+
                    (p.is_active !== 1 ? '<button type="button" class="layui-btn layui-btn-danger layui-btn-xs btn-delete" data-id="'+p.id+'"><i class="fa fa-trash"></i> 删除</button>' : '')+
                '</td>'+
            '</tr>';
        });
        $('#profileTableBody').html(html);

        // 绑定事件
        $('.btn-activate').on('click', function(){
            activateProfile($(this).data('id'));
        });
        $('.btn-edit').on('click', function(){
            openProfileForm($(this).data('id'));
        });
        $('.btn-toggle').on('click', function(){
            toggleProfileStatus($(this).data('id'));
        });
        $('.btn-delete').on('click', function(){
            deleteProfile($(this).data('id'));
        });
    }

    // 新增配置弹窗
    $('#btnAddProfile').on('click', function(){ openProfileForm(null); });

    // 打开新增/编辑表单弹窗
    function openProfileForm(id) {
        editingProfileId = id;
        var title = id ? '编辑AI配置' : '新增AI配置';
        var formHtml = '<form class="layui-form" lay-filter="profileForm" style="padding:20px 24px;">'+
            '<div class="ai-field" style="margin-bottom:14px;">'+
                '<label class="layui-form-label">配置名称</label>'+
                '<div class="layui-input-block"><input type="text" name="name" class="layui-input" placeholder="如 DeepSeek官方、通义千问" value=""></div>'+
            '</div>'+
            '<div class="ai-field" style="margin-bottom:14px;">'+
                '<label class="layui-form-label">服务商</label>'+
                '<div class="layui-input-block"><input type="text" name="provider" class="layui-input" placeholder="如 deepseek、openai、qwen" value=""></div>'+
            '</div>'+
            '<div class="ai-field" style="margin-bottom:14px;">'+
                '<label class="layui-form-label">模型名称</label>'+
                '<div class="layui-input-block"><input type="text" name="model" class="layui-input" placeholder="如 deepseek-chat、gpt-4o" value=""></div>'+
            '</div>'+
            '<div class="ai-field" style="margin-bottom:14px;">'+
                '<label class="layui-form-label">API地址</label>'+
                '<div class="layui-input-block"><input type="text" name="base_url" class="layui-input" placeholder="如 https://api.deepseek.com/v1" value=""></div>'+
            '</div>'+
            '<div class="ai-field" style="margin-bottom:14px;">'+
                '<label class="layui-form-label">API Key</label>'+
                '<div class="layui-input-block"><input type="password" name="api_key" class="layui-input" placeholder="请输入 API 密钥" value=""></div>'+
            '</div>'+
            '<div class="ai-field" style="margin-bottom:0;">'+
                '<label class="layui-form-label">温度参数</label>'+
                '<div class="layui-input-block"><input type="number" name="temperature" class="layui-input" step="0.1" min="0" max="2" value="0.7" style="width:140px;"></div>'+
            '</div>'+
        '</form>';

        layer.open({
            type: 1,
            title: title,
            area: ['520px', 'auto'],
            content: formHtml,
            btn: ['保存', '取消'],
            yes: function(idx, layero){
                saveProfile(idx);
            },
            success: function(layero, idx){
                form.render(layero.find('.layui-form'));
                // 如果是编辑模式，加载数据
                if (id) {
                    $.get('/api/admin/cmspro/aistock/config/profiles', function(res){
                        if (res.code !== 0) return;
                        var p = res.data.find(function(x){ return x.id == id; });
                        if (p) {
                            form.val('profileForm', {
                                name: p.name, provider: p.provider, model: p.model,
                                base_url: p.base_url, api_key: p.api_key_masked || '', temperature: String(p.temperature)
                            });
                            form.render(layero.find('.layui-form'));
                        }
                    });
                }
            }
        });
    }

    // 保存配置
    function saveProfile(layerIdx) {
        var formData = {
            name: $('input[name="name"]').val(),
            provider: $('input[name="provider"]').val(),
            base_url: $('input[name="base_url"]').val(),
            api_key: $('input[name="api_key"]').val(),
            model: $('input[name="model"]').val(),
            temperature: $('input[name="temperature"]').val()
        };
        if (!formData.name || !formData.provider || !formData.base_url || !formData.api_key || !formData.model) {
            layer.msg('请填写完整信息', {icon:2}); return;
        }
        var url = editingProfileId
            ? '/api/admin/cmspro/aistock/config/profiles/' + editingProfileId
            : '/api/admin/cmspro/aistock/config/profiles';
        var method = editingProfileId ? 'PUT' : 'POST';

        $.ajax({ url:url, type:method, data:formData, dataType:'json',
            success: function(res){
                if (res.code === 0) { layer.close(layerIdx); layer.msg(res.message, {icon:1}); loadProfiles(); }
                else { layer.msg(res.message, {icon:2}); }
            },
            error: function(){ layer.msg('请求失败', {icon:2}); }
        });
    }

    // 切换激活配置
    function activateProfile(id) {
        layer.confirm('确定切换到此配置？所有AI功能将立即使用新配置。', {icon:3}, function(idx){
            layer.close(idx);
            $.post('/api/admin/cmspro/aistock/config/profiles/'+id+'/activate', {}, function(res){
                layer.msg(res.message, { icon: res.code === 0 ? 1 : 2 });
                if (res.code === 0) loadProfiles();
            }, 'json');
        });
    }

    // 启用/禁用
    function toggleProfileStatus(id) {
        $.post('/api/admin/cmspro/aistock/config/profiles/'+id+'/toggle-status', {}, function(res){
            layer.msg(res.message, { icon: res.code === 0 ? 1 : 2 });
            if (res.code === 0) loadProfiles();
        }, 'json');
    }

    // 删除
    function deleteProfile(id) {
        layer.confirm('确定删除此配置？删除后不可恢复。', {icon:3}, function(idx){
            layer.close(idx);
            $.ajax({ url:'/api/admin/cmspro/aistock/config/profiles/'+id, type:'DELETE', dataType:'json',
                success: function(res){ layer.msg(res.message, { icon: res.code === 0 ? 1 : 2 }); if (res.code === 0) loadProfiles(); },
                error: function(){ layer.msg('请求失败', {icon:2}); }
            });
        });
    }

    // 页面加载时获取配置列表
    loadProfiles();

    // 使用统计
    var trendChart = null, tokenChart = null, modelPieChart = null;

    function loadUsageStats() {
        var days = $('#statsDays').val();
        $.get('/api/admin/cmspro/aistock/config/ai-usage?days=' + days, function(res) {
            if (res.code !== 0) return;
            var d = res.data;

            // 指标卡片
            $('#usageStats').html(
                '<div class="stat-card sc-blue"><div class="stat-value">'+d.total_calls+'</div><div class="stat-label">总调用次数</div></div>'+
                '<div class="stat-card sc-green"><div class="stat-value">'+d.success_calls+'</div><div class="stat-label">成功次数</div></div>'+
                '<div class="stat-card sc-red"><div class="stat-value">'+d.fail_calls+'</div><div class="stat-label">失败次数</div></div>'+
                '<div class="stat-card sc-orange"><div class="stat-value">'+d.success_rate+'%</div><div class="stat-label">成功率</div></div>'+
                '<div class="stat-card sc-purple"><div class="stat-value">'+formatTokens(d.total_tokens)+'</div><div class="stat-label">总Token消耗</div></div>'+
                '<div class="stat-card sc-cyan"><div class="stat-value">'+formatTokens(d.total_prompt_tokens)+'</div><div class="stat-label">输入Token</div></div>'
            );

            // 调用趋势
            var dates=[], calls=[], success=[];
            d.daily_trend.forEach(function(t){ dates.push(t.date.substring(5)); calls.push(t.calls); success.push(t.success); });
            if(!trendChart) trendChart=echarts.init(document.getElementById('usageTrendChart'));
            trendChart.setOption({
                tooltip:{trigger:'axis'}, legend:{data:['总调用','成功']},
                xAxis:{type:'category',data:dates}, yAxis:{type:'value'},
                series:[
                    {name:'总调用',type:'bar',data:calls,itemStyle:{color:'#d9d9d9'}},
                    {name:'成功',type:'bar',data:success,itemStyle:{color:'#52c41a'}}
                ]
            });

            // Token趋势
            var tokens=[];
            d.daily_trend.forEach(function(t){ tokens.push(t.tokens); });
            if(!tokenChart) tokenChart=echarts.init(document.getElementById('tokenTrendChart'));
            tokenChart.setOption({
                tooltip:{trigger:'axis'}, xAxis:{type:'category',data:dates}, yAxis:{type:'value'},
                series:[{type:'line',data:tokens,smooth:true,areaStyle:{opacity:0.3},itemStyle:{color:'#722ed1'}}]
            });

            // 模型分布
            var modelData=[];
            d.by_model.forEach(function(m){ modelData.push({name:m.model,value:parseInt(m.calls)}); });
            if(!modelPieChart) modelPieChart=echarts.init(document.getElementById('modelChart'));
            modelPieChart.setOption({
                tooltip:{trigger:'item',formatter:'{b}: {c}次 ({d}%)'},
                series:[{type:'pie',radius:['40%','70%'],data:modelData,label:{formatter:'{b}\n{d}%'}}]
            });

            // 最近日志
            var html='<table class="log-table"><thead><tr><th>时间</th><th>模型</th><th>状态</th><th>输入Token</th><th>输出Token</th><th>总Token</th><th>错误</th></tr></thead><tbody>';
            d.recent_logs.forEach(function(log){
                var status=log.success==1?'<span class="badge-success">成功</span>':'<span class="badge-fail">失败</span>';
                var errCell = log.error
                    ? '<span class="log-error" style="color:#ff4d4f;cursor:pointer;text-decoration:underline;" title="点击查看详情" data-error="'+(log.error.replace(/"/g,'&quot;'))+'">'+(log.error.length > 30 ? log.error.substring(0,30)+'...' : log.error)+'</span>'
                    : '-';
                html+='<tr><td>'+log.create_time+'</td><td>'+log.model+'</td><td>'+status+'</td><td>'+log.prompt_tokens+'</td><td>'+log.completion_tokens+'</td><td>'+log.total_tokens+'</td><td>'+errCell+'</td></tr>';
            });
            if(!d.recent_logs.length) html+='<tr><td colspan="7" style="text-align:center;color:#999;padding:20px;">暂无调用记录</td></tr>';
            html+='</tbody></table>';
            $('#recentLogs').html(html);

            // 错误信息点击弹层
            $('.log-error').on('click', function(){
                var errMsg = $(this).attr('data-error');
                layer.open({
                    type: 1,
                    title: '错误详情',
                    area: ['600px', 'auto'],
                    maxHeight: 400,
                    content: '<div style="padding:15px;font-size:13px;color:#ff4d4f;word-break:break-all;white-space:pre-wrap;line-height:1.6;">'+errMsg+'</div>',
                    btn: ['关闭']
                });
            });
        });
    }

    function formatTokens(n) {
        if(n>=1000000) return (n/1000000).toFixed(1)+'M';
        if(n>=1000) return (n/1000).toFixed(1)+'K';
        return n;
    }

    // Tab切换时加载统计
    element.on('tab(configTab)', function(data){
        if(data.index === 1 && !trendChart) {
            loadUsageStats();
        }
    });

    // 切换周期
    $('#statsDays').on('change', function(){ loadUsageStats(); });

    // 窗口resize
    window.addEventListener('resize', function(){
        if(trendChart) trendChart.resize();
        if(tokenChart) tokenChart.resize();
        if(modelPieChart) modelPieChart.resize();
    });
});
</script>
</body>
</html>
