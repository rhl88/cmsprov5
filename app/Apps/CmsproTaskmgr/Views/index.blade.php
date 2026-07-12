<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>任务管理</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">
            <span>任务列表</span>
        </div>
        <div class="layui-card-body">
            <div class="layui-form" style="margin-bottom:10px;">
                <div class="layui-inline">
                    <input type="text" id="searchName" placeholder="任务名称" class="layui-input" style="width:140px;">
                </div>
                <div class="layui-inline">
                    <select id="searchStatus" lay-filter="searchStatus">
                        <option value="">全部状态</option>
                        <option value="1">启用</option>
                        <option value="0">禁用</option>
                    </select>
                </div>
                <button type="button" class="layui-btn layui-btn-sm" id="btnQuery"><i class="fa fa-search"></i> 查询</button>
                <button type="button" class="layui-btn layui-btn-sm layui-btn-normal" id="btnAdd"><i class="fa fa-plus"></i> 添加任务</button>
                <button type="button" class="layui-btn layui-btn-sm layui-btn-warm" id="btnBatchExec"><i class="fa fa-play-circle"></i> 批量执行</button>
                <button type="button" class="layui-btn layui-btn-sm layui-btn-primary" id="btnGuide"><i class="fa fa-question-circle"></i> 使用说明</button>
                <button type="button" class="layui-btn layui-btn-sm layui-btn-primary" id="btnServiceConfig" style="float:right;"><i class="fa fa-server"></i> 服务配置</button>
            </div>
            <table id="taskTable" lay-filter="taskTable"></table>
        </div>
    </div>
</div>

<script type="text/html" id="commandTpl">
@verbatim
{{# var cmd = d.command || ''; }}
{{# if(cmd.length > 40){ }}
<span title="{{ cmd }}">{{ cmd.substring(0, 40) }}...</span>
{{# } else { }}
{{ cmd }}
{{# } }}
@endverbatim
</script>

<script type="text/html" id="typeTpl">
@verbatim
{{# if(d.type === 1){ }}
<span class="layui-badge layui-bg-blue">Artisan命令</span>
{{# } else if(d.type === 2){ }}
<span class="layui-badge layui-bg-orange">Shell命令</span>
{{# } else if(d.type === 3){ }}
<span class="layui-badge layui-bg-green">URL请求</span>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="statusTpl">
@verbatim
{{# if(d.status === 1){ }}
<span class="layui-badge layui-bg-green">启用</span>
{{# } else { }}
<span class="layui-badge layui-bg-gray">禁用</span>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="toolbarTpl">
@verbatim
{{# if(d.status === 1){ }}
<a class="layui-btn layui-btn-xs layui-btn-warm" lay-event="toggle">禁用</a>
{{# } else { }}
<a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="toggle">启用</a>
{{# } }}
<a class="layui-btn layui-btn-xs" lay-event="edit">编辑</a>
<a class="layui-btn layui-btn-xs layui-btn-primary" lay-event="execute">执行</a>
<a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="delete">删除</a>
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'layer', 'jquery'], function(){
    var table = layui.table;
    var form = layui.form;
    var layer = layui.layer;
    var $ = layui.jquery;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    // 渲染表单组件
    form.render('select');

    // 服务配置
    $('#btnServiceConfig').on('click', function() {
        var loadIdx = layer.load(1, { shade: [0.3, '#000'] });
        $.get('/admin/cmspro/taskmgr/api/local-service/check', function(res) {
            layer.close(loadIdx);
            if (res.code !== 0) {
                layer.msg('查询服务状态失败', { icon: 2 });
                return;
            }
            var data = res.data;
            var currentDriver = data.execution_driver;
            var isOnline = data.online;
            var version = data.version || '-';
            var binaryExists = data.binary_exists;

            var binaryStatus = binaryExists
                ? '<span style="color:#5FB878;"><i class="fa fa-check-circle"></i> 已存在</span>'
                : '<span style="color:#FF5722;"><i class="fa fa-times-circle"></i> 未找到</span>';
            var serviceStatus = isOnline
                ? '<span style="color:#5FB878;"><i class="fa fa-check-circle"></i> 运行中</span>'
                : '<span style="color:#FF5722;"><i class="fa fa-times-circle"></i> 未运行</span>';

            var goServiceInfoHtml = isOnline
                ? '<div style="background:#f6ffed;border:1px solid #b7eb8f;border-radius:4px;padding:12px 15px;margin-top:10px;">' +
                    '<h4 style="margin:0 0 8px;color:#52c41a;"><i class="fa fa-check-circle"></i> 服务运行正常</h4>' +
                    '<table style="width:100%;font-size:13px;color:#555;line-height:2;">' +
                    '<tr><td style="width:80px;color:#999;">状态</td><td>' + serviceStatus + '</td></tr>' +
                    '<tr><td style="color:#999;">服务进程</td><td>' + binaryStatus + '</td></tr>' +
                    '<tr><td style="color:#999;">服务版本</td><td>' + version + '</td></tr>' +
                    '</table>' +
                    '<div style="text-align:center;margin-top:-30px;">' +
                    '<button class="layui-btn layui-btn-sm layui-btn-primary" id="btnTestConn"><i class="fa fa-refresh"></i> 测试连接</button>' +
                    '</div></div>'
                : '<div style="background:#fff7e6;border:1px solid #ffe58f;border-radius:4px;padding:12px 15px;margin-top:10px;">' +
                    '<h4 style="margin:0 0 8px;color:#fa8c16;"><i class="fa fa-exclamation-triangle"></i> 本地服务未运行</h4>' +
                    '<table style="width:100%;font-size:13px;color:#555;line-height:2;">' +
                    '<tr><td style="width:80px;color:#999;">状态</td><td>' + serviceStatus + '</td></tr>' +
                    '<tr><td style="color:#999;">服务进程</td><td>' + binaryStatus + '</td></tr>' +
                    '</table>' +
                    '<p style="margin:8px 0 0;color:#555;font-size:13px;">请前往「本地服务」应用安装并启动服务后重试。</p></div>';

            var html = '<div style="padding:15px 20px;line-height:2;font-size:14px;">' +
                '<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:15px;">' +
                '<h3 style="margin:0;color:#333;">服务配置</h3>' +
                '<button type="button" class="layui-btn layui-btn-sm layui-btn-primary" id="btnDriverHelp"><i class="fa fa-question-circle"></i> 说明</button>' +
                '</div>' +
                '<div class="layui-form" lay-filter="driverForm">' +
                '<div style="display:flex;align-items:center;gap:15px;margin-bottom:5px;">' +
                '<span style="font-weight:bold;color:#555;white-space:nowrap;">执行驱动</span>' +
                '<input type="radio" name="executionDriver" value="local" title="本地执行" ' + (currentDriver === 'local' ? 'checked' : '') + '>' +
                '<input type="radio" name="executionDriver" value="go_service" title="服务执行" ' + (currentDriver === 'go_service' ? 'checked' : '') + '>' +
                '</div>' +
                '</div>' +
                (currentDriver === 'go_service' ? '<div id="goServiceInfo">' + goServiceInfoHtml + '</div>' : '') +
                '<div id="localServiceTip" style="background:#f0f7ff;border:1px solid #d0e3f7;border-radius:4px;padding:12px 15px;margin-top:10px;"><span style="color:#1890ff;"><i class="fa fa-info-circle"></i></span> 请按照顶部 <a href="javascript:;" id="localGuideLink" style="color:#1890ff;text-decoration:underline;">使用说明</a> 配置服务器定时调度服务。</div>' +
                '<div style="text-align:right;padding-top:10px;border-top:1px solid #eee;margin-top:10px;">' +
                '<button class="layui-btn layui-btn-sm" id="btnSaveConfig"><i class="fa fa-save"></i> 保存</button>' +
                '</div>' +
                '</div>';

            var idx = layer.open({
                type: 1,
                title: '服务配置',
                area: ['500px', (isOnline || currentDriver === 'go_service') ? '440px' : '400px'],
                content: html,
                shadeClose: true,
                success: function(layero) {
                    // 重新渲染 radio
                    form.render(null, 'driverForm');

                    // radio 切换事件——选中本地执行时清空隐藏，选中服务执行时查询显示
                    form.on('radio(executionDriver)', function(radioData) {
                        var driver = radioData.value;
                        var $info = layero.find('#goServiceInfo');
                        if (driver === 'go_service') {
                            // 重新查询状态显示
                            $.get('/admin/cmspro/taskmgr/api/local-service/check', function(checkRes) {
                                if (checkRes.code !== 0) return;
                                refreshGoServiceInfo(layero, checkRes.data);
                            });
                        } else {
                            $info.empty().hide();
                        }
                    });

                    // 保存按钮
                    layero.find('#btnSaveConfig').on('click', function() {
                        var driver = layero.find('input[name="executionDriver"]:checked').val();
                        var btn = $(this);
                        btn.html('<i class="fa fa-spinner fa-spin"></i> 保存中...').attr('disabled', true);
                        $.ajax({
                            url: '/admin/cmspro/taskmgr/api/local-service/driver',
                            method: 'POST',
                            data: { driver: driver },
                            success: function(saveRes) {
                                if (saveRes.code === 0) {
                                    layer.msg('保存成功', { icon: 1, time: 1500 });
                                    // 如果选择了 go_service，重新检查状态刷新信息
                                    if (driver === 'go_service') {
                                        // 如果之前没有 goServiceInfo 元素，先创建
                                        if (!layero.find('#goServiceInfo').length) {
                                            layero.find('.layui-form').after('<div id="goServiceInfo"></div>');
                                        }
                                        $.get('/admin/cmspro/taskmgr/api/local-service/check', function(checkRes) {
                                            if (checkRes.code !== 0) return;
                                            refreshGoServiceInfo(layero, checkRes.data);
                                        });
                                    } else {
                                        // 保存为本地执行，移除服务状态信息，显示使用说明提示
                                        layero.find('#goServiceInfo').remove();
                                        if (!layero.find('#localServiceTip').length) {
                                            layero.find('.layui-form').after('<div id="localServiceTip" style="background:#f0f7ff;border:1px solid #d0e3f7;border-radius:4px;padding:12px 15px;margin-top:10px;"><span style="color:#1890ff;"><i class="fa fa-info-circle"></i></span> 请按照顶部 <a href="javascript:;" class="localGuideLink" style="color:#1890ff;text-decoration:underline;">使用说明</a> 配置服务器定时调度服务。</div>');
                                            layero.find('.localGuideLink').on('click', function() {
                                                layer.close(idx);
                                                $('#btnGuide').trigger('click');
                                            });
                                        }
                                    }
                                } else {
                                    layer.msg(saveRes.message || '保存失败', { icon: 2 });
                                }
                            },
                            error: function() {
                                layer.msg('请求失败', { icon: 2 });
                            },
                            complete: function() {
                                btn.html('<i class="fa fa-save"></i> 保存').attr('disabled', false);
                            }
                        });
                    });

                    // 刷新 Go 服务状态信息
                    function refreshGoServiceInfo(layero, d) {
                        var on = d.online;
                        var ver = d.version || '-';
                        var bin = d.binary_exists;
                        var st = on
                            ? '<span style="color:#5FB878;"><i class="fa fa-check-circle"></i> 运行中</span>'
                            : '<span style="color:#FF5722;"><i class="fa fa-times-circle"></i> 未运行</span>';
                        var bs = bin
                            ? '<span style="color:#5FB878;"><i class="fa fa-check-circle"></i> 已存在</span>'
                            : '<span style="color:#FF5722;"><i class="fa fa-times-circle"></i> 未找到</span>';

                        var infoHtml;
                        if (on) {
                            infoHtml = '<div style="background:#f6ffed;border:1px solid #b7eb8f;border-radius:4px;padding:12px 15px;margin-top:10px;">' +
                                '<h4 style="margin:0 0 8px;color:#52c41a;"><i class="fa fa-check-circle"></i> 服务运行正常</h4>' +
                                '<table style="width:100%;font-size:13px;color:#555;line-height:2;">' +
                                '<tr><td style="width:80px;color:#999;">状态</td><td>' + st + '</td></tr>' +
                                '<tr><td style="color:#999;">服务进程</td><td>' + bs + '</td></tr>' +
                                '<tr><td style="color:#999;">服务版本</td><td>' + ver + '</td></tr>' +
                                '</table>' +
                                '<div style="text-align:center;margin-top:10px;">' +
                                '<button class="layui-btn layui-btn-sm layui-btn-primary" id="btnTestConn"><i class="fa fa-refresh"></i> 测试连接</button>' +
                                '</div></div>';
                            layer.msg('服务运行中，可正常使用', { icon: 1, time: 2000 });
                        } else {
                            infoHtml = '<div style="background:#fff7e6;border:1px solid #ffe58f;border-radius:4px;padding:12px 15px;margin-top:10px;">' +
                                '<h4 style="margin:0 0 8px;color:#fa8c16;"><i class="fa fa-exclamation-triangle"></i> 本地服务未运行</h4>' +
                                '<table style="width:100%;font-size:13px;color:#555;line-height:2;">' +
                                '<tr><td style="width:80px;color:#999;">状态</td><td>' + st + '</td></tr>' +
                                '<tr><td style="color:#999;">服务进程</td><td>' + bs + '</td></tr>' +
                                '</table>' +
                                '<p style="margin:8px 0 0;color:#555;font-size:13px;">请前往「本地服务」应用安装并启动服务后重试。</p></div>';
                            layer.msg('本地服务未运行，请先启动服务', { icon: 0, time: 3000 });
                        }
                        layero.find('#goServiceInfo').html(infoHtml).show();
                        layero.find('#btnTestConn').on('click', function() {
                            testConn(layero);
                        });
                    }

                    // 测试连接函数
                    function testConn(layero) {
                        var btn = layero.find('#btnTestConn');
                        btn.html('<i class="fa fa-spinner fa-spin"></i> 测试中...').attr('disabled', true);
                        $.get('/admin/cmspro/taskmgr/api/local-service/check', function(tRes) {
                            if (tRes.code === 0 && tRes.data.online) {
                                layer.msg('连接成功！服务版本：' + (tRes.data.version || '-'), { icon: 1 });
                            } else {
                                layer.msg('连接失败：本地服务不可达', { icon: 2 });
                            }
                        }).fail(function() {
                            layer.msg('请求异常', { icon: 2 });
                        }).always(function() {
                            btn.html('<i class="fa fa-refresh"></i> 测试连接').attr('disabled', false);
                        });
                    }

                    // 给弹窗内的「使用说明」链接绑定事件
                    $(document).on('click', '#localGuideLink', function() {
                        layer.close(idx);
                        $('#btnGuide').trigger('click');
                    });
                    layero.find('#btnTestConn').on('click', function() {
                        testConn(layero);
                    });

                    // 说明按钮
                    layero.find('#btnDriverHelp').on('click', function() {
                        var helpHtml = '<div style="padding:15px 20px;line-height:2;font-size:14px;">' +
                            '<table class="layui-table" style="margin:0;">' +
                            '<thead><tr><th style="width:80px;">对比项</th><th style="width:35%;">本地执行</th><th style="width:35%;">服务执行</th></tr></thead>' +
                            '<tbody>' +
                            '<tr><td>执行方式</td><td>PHP 进程直接执行</td><td>Go 本地服务转发执行</td></tr>' +
                            '<tr><td>资源占用</td><td>消耗 PHP-FPM 连接</td><td>独立 Go 进程，不占 PHP 资源</td></tr>' +
                            '<tr><td>超时控制</td><td>PHP 内置超时</td><td>Go context 超时，更可靠</td></tr>' +
                            '<tr><td>跨平台</td><td>依赖 PHP 环境</td><td>Go 单文件，跨平台一致</td></tr>' +
                            '<tr><td>适用场景</td><td>短任务、快速执行</td><td>长任务、资源隔离、浏览器自动化</td></tr>' +
                            '<tr><td>前置依赖</td><td>无需额外安装</td><td>需先安装并运行本地服务</td></tr>' +
                            '</tbody></table></div>';

                        layer.open({
                            type: 1,
                            title: '执行驱动说明',
                            area: ['720px', '376px'],
                            content: helpHtml,
                            shadeClose: true
                        });
                    });
                }
            });
        }).fail(function() {
            layer.close(loadIdx);
            layer.msg('请求失败', { icon: 2 });
        });
    });

    var currentData = [];

    table.render({
        elem: '#taskTable',
        data: [],
        cols: [[
            {type: 'checkbox'},
            {field: 'id', title: 'ID', width: 70},
            {field: 'name', title: '任务名称', minWidth: 150},
            {field: 'type', title: '类型', width: 120, templet: '#typeTpl'},
            {field: 'command', title: '执行内容', minWidth: 200, templet: '#commandTpl'},
            {field: 'cron_expression', title: '执行周期', width: 140, templet: function(d){
                var expr = (d.cron_expression || '').trim();
                if(!expr) return '-';
                var parts = expr.split(/\s+/);
                if(parts.length !== 5) return '<span title="Cron表达式">' + expr + '</span>';
                var mn = parts[0], hr = parts[1], dy = parts[2], mo = parts[3], wk = parts[4];
                var days = ['周日','周一','周二','周三','周四','周五','周六'];
                var desc = '';
                function pad(n){ return n < 10 ? '0' + n : '' + n; }
                if(mn === '*' && hr === '*' && dy === '*' && mo === '*' && wk === '*') desc = '每分钟执行';
                else if(mn.match(/^\*\/(\d+)$/) && hr === '*' && dy === '*' && mo === '*' && wk === '*') desc = '每' + mn.match(/^\*\/(\d+)$/)[1] + '分钟执行';
                else if(mn === '0' && hr === '*' && dy === '*' && mo === '*' && wk === '*') desc = '每小时执行';
                else if(mn.match(/^\d+$/) && hr === '*' && dy === '*' && mo === '*' && wk === '*') desc = '每小时第' + pad(parseInt(mn)) + '分执行';
                else if(mn.match(/^\d+$/) && hr.match(/^\d+$/) && dy === '*' && mo === '*' && wk === '*') desc = '每日 ' + pad(parseInt(hr)) + ':' + pad(parseInt(mn)) + ' 执行';
                else if(mn.match(/^\d+$/) && hr.match(/^\d+$/) && dy === '*' && mo === '*' && wk.match(/^\d+$/)) desc = '每' + days[parseInt(wk)] + ' ' + pad(parseInt(hr)) + ':' + pad(parseInt(mn)) + ' 执行';
                else if(mn.match(/^\d+$/) && hr.match(/^\d+$/) && dy.match(/^\d+$/) && mo === '*' && wk === '*') desc = '每月' + parseInt(dy) + '日 ' + pad(parseInt(hr)) + ':' + pad(parseInt(mn)) + ' 执行';
                if(desc) return '<span title="Cron: ' + expr + '" style="color:#1890ff;">' + desc + '</span>';
                return '<span title="Cron表达式">' + expr + '</span>';
            }},
            {field: 'status', title: '状态', width: 80, templet: '#statusTpl'},
            {field: 'last_run_at', title: '上次执行', width: 165},
            {field: 'next_run_at', title: '下次执行', width: 165},
            {title: '操作', width: 260, align: 'center', toolbar: '#toolbarTpl'}
        ]],
        page: true,
        limit: 20
    });

    function loadData(page) {
        var params = {
            page: page || 1,
            page_size: 20,
            name: $('#searchName').val(),
            status: $('#searchStatus').val()
        };

        $.get('/admin/cmspro/taskmgr/api/tasks', params, function(res) {
            if (res.code === 0) {
                currentData = res.data.list;
                table.render({
                    elem: '#taskTable',
                    data: currentData,
                    cols: [[
                        {type: 'checkbox'},
                        {field: 'id', title: 'ID', width: 70},
                        {field: 'name', title: '任务名称', minWidth: 150},
                        {field: 'type', title: '类型', width: 120, templet: '#typeTpl'},
                        {field: 'command', title: '执行内容', minWidth: 200, templet: '#commandTpl'},
                        {field: 'cron_expression', title: '执行周期', width: 200, templet: function(d){
                var expr = (d.cron_expression || '').trim();
                if(!expr) return '-';
                var parts = expr.split(/\s+/);
                if(parts.length !== 5) return '<span title="Cron表达式">' + expr + '</span>';
                var mn = parts[0], hr = parts[1], dy = parts[2], mo = parts[3], wk = parts[4];
                var dayNames = ['周日','周一','周二','周三','周四','周五','周六'];
                function pad(n){ return n < 10 ? '0' + n : '' + n; }
                function isAll(s){ return s === '*'; }
                function isNum(s){ return /^\d+$/.test(s); }
                function isStep(s){ return /^\*\/\d+$/.test(s); }
                function getStep(s){ return s.match(/^\*\/(\d+)$/)[1]; }
                function isNumList(s){ return /^\d+(,\d+)+$/.test(s); }
                function isNumRange(s){ return /^\d+-\d+$/.test(s); }
                function isComplex(s){ return /[0-9]/.test(s) && !isNum(s) && !isStep(s) && !isNumList(s) && !isNumRange(s) && !isAll(s); }
                function fmtNumList(s, suffix){ return s.split(',').map(function(v){ return parseInt(v) + (suffix||''); }).join('、'); }
                function fmtStep(s, unit){ return '每' + getStep(s) + unit; }

                // 格式化星期描述
                function fmtWk(s){
                    if(isAll(s)) return '';
                    if(isNum(s)) return dayNames[parseInt(s)] || s;
                    if(isNumList(s)) return s.split(',').map(function(v){ return dayNames[parseInt(v)] || v; }).join('、');
                    if(isNumRange(s)) return s.split('-').map(function(v){ return dayNames[parseInt(v)] || v; }).join('至');
                    if(isComplex(s)) return s.split(',').map(function(p){
                        if(/^\d+-\d+$/.test(p)) return p.split('-').map(function(v){ return dayNames[parseInt(v)] || v; }).join('至');
                        if(/^\d+$/.test(p)) return dayNames[parseInt(p)] || p;
                        return p;
                    }).join('、');
                    return s;
                }

                // 格式化小时描述（仅数字，不含"点"后缀）
                function fmtHrNum(s){
                    if(isNum(s)) return pad(parseInt(s));
                    if(isNumList(s)) return s.split(',').map(function(v){ return pad(parseInt(v)); }).join('、');
                    if(isNumRange(s)) return s.split('-').map(function(v){ return pad(parseInt(v)); }).join('至');
                    if(isComplex(s)) return s.split(',').map(function(p){
                        if(/^\d+-\d+$/.test(p)) return p.split('-').map(function(v){ return pad(parseInt(v)); }).join('至');
                        if(/^\d+$/.test(p)) return pad(parseInt(p));
                        return p;
                    }).join('、');
                    return s;
                }

                // === 快捷匹配：常见简单模式 ===
                // 每分钟
                if(isAll(mn) && isAll(hr) && isAll(dy) && isAll(mo) && isAll(wk))
                    return '<span title="Cron: '+expr+'" style="color:#1890ff;">每分钟执行</span>';
                // 每N分钟
                if(isStep(mn) && isAll(hr) && isAll(dy) && isAll(mo) && isAll(wk))
                    return '<span title="Cron: '+expr+'" style="color:#1890ff;">每'+getStep(mn)+'分钟执行</span>';
                // 每小时整点
                if(mn === '0' && isAll(hr) && isAll(dy) && isAll(mo) && isAll(wk))
                    return '<span title="Cron: '+expr+'" style="color:#1890ff;">每小时执行</span>';
                // 每N小时整点
                if(mn === '0' && isStep(hr) && isAll(dy) && isAll(mo) && isAll(wk))
                    return '<span title="Cron: '+expr+'" style="color:#1890ff;">每'+getStep(hr)+'小时执行</span>';
                // 每小时第N分
                if(isNum(mn) && isAll(hr) && isAll(dy) && isAll(mo) && isAll(wk))
                    return '<span title="Cron: '+expr+'" style="color:#1890ff;">每小时第'+pad(parseInt(mn))+'分执行</span>';
                // 每小时多个分钟点
                if(isNumList(mn) && isAll(hr) && isAll(dy) && isAll(mo) && isAll(wk))
                    return '<span title="Cron: '+expr+'" style="color:#1890ff;">每小时第'+fmtNumList(mn,'分')+'执行</span>';
                // 每小时分钟范围
                if(isNumRange(mn) && isAll(hr) && isAll(dy) && isAll(mo) && isAll(wk))
                    return '<span title="Cron: '+expr+'" style="color:#1890ff;">每小时第'+mn+'分执行</span>';
                // 每日指定时间
                if(isNum(mn) && isNum(hr) && isAll(dy) && isAll(mo) && isAll(wk))
                    return '<span title="Cron: '+expr+'" style="color:#1890ff;">每日 '+pad(parseInt(hr))+':'+pad(parseInt(mn))+' 执行</span>';
                // 每日多个时间点
                if(isNum(mn) && isNumList(hr) && isAll(dy) && isAll(mo) && isAll(wk))
                    return '<span title="Cron: '+expr+'" style="color:#1890ff;">每日 '+hr.split(',').map(function(h){ return pad(parseInt(h))+':'+pad(parseInt(mn)); }).join('、')+' 执行</span>';

                // === 通用组合模式 ===
                var segs = [];

                // 1. 频率段（mo步长在月段组合中处理）
                if(isStep(mn)) segs.push(fmtStep(mn,'分钟'));
                else if(isStep(hr)) segs.push(fmtStep(hr,'小时'));
                else if(isStep(dy)) segs.push(fmtStep(dy,'天'));

                // 2. 时间段
                var hasStepMn = isStep(mn), hasStepHr = isStep(hr);
                if(!hasStepMn && !isAll(mn)){
                    if(!hasStepHr && !isAll(hr)){
                        // 分钟+小时组合为时间点或时间段
                        if(isNum(mn) && isNum(hr)){
                            segs.push(pad(parseInt(hr)) + ':' + pad(parseInt(mn)));
                        } else {
                            // 复杂小时（列表/范围/混合）+ 简单分钟
                            segs.push(fmtHrNum(hr) + '点' + (mn==='0' ? '' : '第'+pad(parseInt(mn))+'分'));
                        }
                    } else {
                        // 只有分钟
                        segs.push('第' + pad(parseInt(mn)) + '分');
                    }
                } else if(!hasStepHr && !isAll(hr) && isAll(mn)){
                    // 只有小时（分钟为*）
                    segs.push(fmtHrNum(hr) + '点');
                } else if(hasStepMn && !isAll(hr)){
                    // 步长分钟 + 指定小时
                    segs.push(fmtHrNum(hr) + '点内');
                }

                // 3. 周期段
                if(!isAll(wk)) segs.push(fmtWk(wk));
                // 日段：如果月段会组合输出（mo非*），则日段不单独输出
                var moHasValue = !isAll(mo);
                if(!isAll(dy) && !isStep(dy) && !moHasValue){
                    if(isNum(dy)) segs.push('每月' + parseInt(dy) + '日');
                    else if(isNumList(dy)) segs.push('每月' + fmtNumList(dy,'日'));
                    else if(isNumRange(dy)) segs.push('每月' + dy.replace('-','至') + '日');
                    else segs.push(dy + '日');
                }
                if(moHasValue){
                    if(isStep(mo)){
                        // 步长月 + 日组合
                        var dyDesc = '';
                        if(isNum(dy)) dyDesc = parseInt(dy) + '日';
                        else if(isNumList(dy)) dyDesc = fmtNumList(dy,'日');
                        else if(isNumRange(dy)) dyDesc = dy.replace('-','至') + '日';
                        if(dyDesc) segs.push(fmtStep(mo,'个月') + '的' + dyDesc);
                        else segs.push(fmtStep(mo,'个月'));
                    } else if(isNum(mo) && isNum(dy)){
                        segs.push('每年' + parseInt(mo) + '月' + parseInt(dy) + '日');
                    } else if(isNum(mo)){
                        segs.push(parseInt(mo) + '月');
                    } else {
                        segs.push(mo + '月');
                    }
                }

                var desc = segs.join(' ').replace(/\s+/g, ' ').trim();
                if(desc) desc = desc + ' 执行';
                else desc = expr;

                return '<span title="Cron: '+expr+'" style="color:#1890ff;">' + desc + '</span>';
            }},
                        {field: 'status', title: '状态', width: 80, templet: '#statusTpl'},
                        {field: 'last_run_at', title: '上次执行', width: 165},
                        {field: 'next_run_at', title: '下次执行', width: 165},
                        {title: '操作', width: 260, align: 'center', toolbar: '#toolbarTpl'}
                    ]],
                    page: {
                        count: res.data.total,
                        limit: res.data.page_size,
                        curr: res.data.page
                    },
                    limits: [10, 20, 50, 100],
                    limit: 20
                });
            }
        });
    }

    loadData();

    // 查询
    $('#btnQuery').on('click', function() { loadData(1); });

    // 批量执行
    $('#btnBatchExec').on('click', function() {
        var checkStatus = table.checkStatus('taskTable');
        var selected = checkStatus.data;
        if (selected.length === 0) {
            layer.msg('请先勾选要执行的任务', { icon: 0 });
            return;
        }
        var ids = selected.map(function(item) { return item.id; });
        layer.confirm('确定要批量执行选中的 ' + ids.length + ' 个任务吗？', function(index) {
            layer.close(index);
            var loadIdx = layer.load(1, { shade: [0.3, '#000'] });
            $.ajax({
                url: '/admin/cmspro/taskmgr/api/tasks/batch-execute',
                method: 'POST',
                data: { ids: ids },
                success: function(res) {
                    layer.close(loadIdx);
                    if (res.code === 0 || res.data) {
                        var html = '<div style="padding:10px 15px;max-height:300px;overflow:auto;">';
                        html += '<p style="margin-bottom:10px;font-size:15px;">' + res.message + '</p>';
                        html += '<table class="layui-table" style="margin:0;">';
                        html += '<thead><tr><th>任务</th><th>结果</th><th>说明</th></tr></thead><tbody>';
                        (res.data.results || []).forEach(function(r) {
                            var statusHtml = r.status === 1
                                ? '<span style="color:#5FB878;">成功</span>'
                                : '<span style="color:#FF5722;">失败</span>';
                            html += '<tr><td>' + (r.name || 'ID:' + r.id) + '</td><td>' + statusHtml + '</td><td style="max-width:300px;word-break:break-all;">' + (r.message || '-') + '</td></tr>';
                        });
                        html += '</tbody></table></div>';
                        layer.open({
                            type: 1,
                            title: '批量执行结果',
                            area: ['550px', '400px'],
                            content: html,
                            shadeClose: true
                        });
                        loadData();
                    } else {
                        layer.msg(res.message || '批量执行失败', { icon: 2 });
                    }
                },
                error: function() {
                    layer.close(loadIdx);
                    layer.msg('请求失败', { icon: 2 });
                }
            });
        });
    });

    // 使用说明
    $('#btnGuide').on('click', function() {
        var phpPath = <?php echo json_encode(PHP_BINARY); ?>;
        var codePath = <?php echo json_encode(base_path()); ?>;
        var guideHtml = '<div style="padding:15px 20px;line-height:1.8;font-size:14px;">' +
            '<h3 style="margin-bottom:10px;color:#333;">定时任务需要配置服务器后台调度服务才能自动执行</h3>' +
            '<p style="color:#666;margin-bottom:15px;">以下配置只需执行一次，配置完成后所有启用状态的任务将按 Cron 表达式自动调度。</p>' +

            '<div style="background:#f0f7ff;border:1px solid #d0e3f7;border-radius:4px;padding:12px 15px;margin-bottom:15px;">' +
            '<h4 style="margin:0 0 8px;color:#1890ff;"><i class="fa fa-linux" style="margin-right:5px;"></i>Linux 服务器（Crontab）</h4>' +
            '<p style="margin:0 0 5px;color:#333;">1. SSH 登录服务器，执行以下命令编辑 Crontab：</p>' +
            '<pre style="background:#1e1e1e;color:#d4d4d4;padding:10px;border-radius:4px;margin:5px 0;overflow-x:auto;font-size:13px;">crontab -e</pre>' +
            '<p style="margin:0 0 5px;color:#333;">2. 在文件末尾添加以下一行：</p>' +
            '<pre style="background:#1e1e1e;color:#d4d4d4;padding:10px;border-radius:4px;margin:5px 0;overflow-x:auto;font-size:13px;">* * * * * cd ' + codePath + ' && php artisan schedule:run >> /dev/null 2>&1</pre>' +
            '<p style="margin:0 0 5px;color:#333;">3. 保存退出（vi 编辑器按 ESC 后输入 :wq）</p>' +
            '<p style="margin:0;color:#999;font-size:12px;">验证：执行 <code style="background:#f5f5f5;padding:1px 4px;border-radius:2px;">crontab -l</code> 确认条目已添加</p>' +
            '</div>' +

            '<div style="background:#fff7e6;border:1px solid #ffe58f;border-radius:4px;padding:12px 15px;margin-bottom:15px;">' +
            '<h4 style="margin:0 0 8px;color:#fa8c16;"><i class="fa fa-windows" style="margin-right:5px;"></i>Windows 服务器（任务计划程序）</h4>' +
            '<p style="margin:0 0 5px;color:#333;">方式一：使用系统任务计划程序（图形界面）</p>' +
            '<ol style="margin:5px 0 10px 15px;color:#555;">' +
            '<li>打开「控制面板 → 管理工具 → 任务计划程序」</li>' +
            '<li>点击右侧「创建基本任务」</li>' +
            '<li>名称填 <b>CmsPro Schedule</b>，点击下一步</li>' +
            '<li>触发器选「每天」，点击下一步</li>' +
            '<li>操作选「启动程序」，点击下一步</li>' +
            '<li>程序填：<code style="background:#f5f5f5;padding:1px 4px;border-radius:2px;">' + phpPath + '</code></li>' +
            '<li>参数填：<code style="background:#f5f5f5;padding:1px 4px;border-radius:2px;">artisan schedule:run</code></li>' +
            '<li>起始于填：<code style="background:#f5f5f5;padding:1px 4px;border-radius:2px;">' + codePath + '</code></li>' +
            '<li>完成后双击该任务 → 触发器 → 编辑 → 勾选「重复任务间隔」设为 <b>1分钟</b>，持续时间选「无限期」</li>' +
            '</ol>' +
            '<p style="margin:0 0 5px;color:#333;">方式二：使用命令行（管理员权限运行 PowerShell）</p>' +
            '<pre style="background:#1e1e1e;color:#d4d4d4;padding:10px;border-radius:4px;margin:5px 0;overflow-x:auto;font-size:13px;">schtasks /create /tn "CmsPro Schedule" /tr "' + phpPath + ' artisan schedule:run" /sc minute /mo 1 /rl HIGHEST</pre>' +
            '<p style="margin:0;color:#999;font-size:12px;">验证：执行 <code style="background:#f5f5f5;padding:1px 4px;border-radius:2px;">schtasks /query /tn "CmsPro Schedule"</code> 确认任务已创建</p>' +
            '</div>' +

            '<div style="background:#f9f0ff;border:1px solid #d3adf7;border-radius:4px;padding:12px 15px;margin-bottom:15px;">' +
            '<h4 style="margin:0 0 8px;color:#722ed1;"><i class="fa fa-server" style="margin-right:5px;"></i>宝塔面板（推荐）</h4>' +
            '<p style="margin:0 0 5px;color:#333;">宝塔面板提供图形化定时任务管理，操作简单直观：</p>' +
            '<ol style="margin:5px 0 10px 15px;color:#555;">' +
            '<li>登录宝塔面板，点击左侧菜单「计划任务」</li>' +
            '<li>点击「添加计划任务」</li>' +
            '<li>任务类型选择 <b>Shell脚本</b></li>' +
            '<li>任务名称填 <b>CmsPro Schedule</b></li>' +
            '<li>执行周期选择 <b>N分钟</b>，间隔设为 <b>1</b> 分钟</li>' +
            '<li>脚本内容填：</li>' +
            '</ol>' +
            '<pre style="background:#1e1e1e;color:#d4d4d4;padding:10px;border-radius:4px;margin:5px 0;overflow-x:auto;font-size:13px;">#!/bin/bash\ncd ' + codePath + '\nphp artisan schedule:run >> /dev/null 2>&1</pre>' +
            '<p style="margin:5px 0 0;color:#999;font-size:12px;">添加后可在列表中点击「执行」按钮手动测试，确认输出正常即可。</p>' +
            '</div>' +

            '<div style="background:#f6ffed;border:1px solid #b7eb8f;border-radius:4px;padding:12px 15px;">' +
            '<h4 style="margin:0 0 8px;color:#52c41a;"><i class="fa fa-check-circle" style="margin-right:5px;"></i>验证调度是否生效</h4>' +
            '<p style="margin:0 0 5px;color:#333;">在服务器终端手动执行以下命令，观察是否有任务被调度：</p>' +
            '<pre style="background:#1e1e1e;color:#d4d4d4;padding:10px;border-radius:4px;margin:5px 0;overflow-x:auto;font-size:13px;">cd ' + codePath + '\nphp artisan schedule:run -v</pre>' +
            '<p style="margin:0;color:#999;font-size:12px;">如果输出中显示任务被调度执行，说明配置成功。</p>' +
            '</div>' +

            '</div>';

        layer.open({
            type: 1,
            title: '定时任务使用说明',
            area: ['700px', '680px'],
            content: guideHtml,
            shadeClose: true
        });
    });

    // 添加任务
    $('#btnAdd').on('click', function() {
        layer.open({
            type: 2,
            title: '添加任务',
            area: ['650px', '600px'],
            content: '/admin/cmspro/taskmgr/form'
        });
    });

    // 行操作
    table.on('tool(taskTable)', function(obj) {
        var data = obj.data;

        if (obj.event === 'edit') {
            layer.open({
                type: 2,
                title: '编辑任务',
                area: ['650px', '600px'],
                content: '/admin/cmspro/taskmgr/form?id=' + data.id
            });
        } else if (obj.event === 'toggle') {
            $.post('/admin/cmspro/taskmgr/api/tasks/' + data.id + '/toggle', function(res) {
                if (res.code === 0) {
                    layer.msg(res.message, { icon: 1 });
                    loadData();
                } else {
                    layer.msg(res.message, { icon: 2 });
                }
            });
        } else if (obj.event === 'execute') {
            layer.confirm('确定要手动执行此任务吗？', function(index) {
                $.post('/admin/cmspro/taskmgr/api/tasks/' + data.id + '/execute', function(res) {
                    if (res.code === 0) {
                        layer.msg('执行成功', { icon: 1 });
                        loadData();
                    } else {
                        layer.msg(res.message || '执行失败', { icon: 2 });
                    }
                });
                layer.close(index);
            });
        } else if (obj.event === 'delete') {
            layer.confirm('确定要删除此任务吗？关联的执行日志也将被删除。', function(index) {
                $.ajax({
                    url: '/admin/cmspro/taskmgr/api/tasks/' + data.id,
                    method: 'DELETE',
                    success: function(res) {
                        if (res.code === 0) {
                            layer.msg('删除成功', { icon: 1 });
                            loadData();
                        } else {
                            layer.msg(res.message, { icon: 2 });
                        }
                    }
                });
                layer.close(index);
            });
        }
    });

    // 监听弹窗关闭后刷新
    window.refreshTable = function() {
        loadData();
    };
});
</script>
</body>
</html>
