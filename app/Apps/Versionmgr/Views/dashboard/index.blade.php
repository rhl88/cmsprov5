<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>版本总览</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .markdown-body { font-size:14px; line-height:1.8; color:#333; }
        .markdown-body h1 { font-size:20px; border-bottom:1px solid #eee; padding-bottom:8px; margin:16px 0 8px; }
        .markdown-body h2 { font-size:18px; border-bottom:1px solid #eee; padding-bottom:6px; margin:14px 0 6px; }
        .markdown-body h3 { font-size:16px; margin:12px 0 6px; }
        .markdown-body ul { padding-left:20px; margin:6px 0; }
        .markdown-body li { margin:3px 0; }
        .markdown-body hr { border:none; border-top:1px solid #eee; margin:12px 0; }
        .markdown-body code { background:#f5f5f5; padding:2px 6px; border-radius:3px; font-size:13px; }
        .markdown-body strong { font-weight:bold; }
        .markdown-body p { margin:6px 0; }
        /* 更新日志行数截断 */
        .changelog-clamp { display:-webkit-box; -webkit-box-orient:vertical; overflow:hidden; }
        .changelog-clamp-1 { -webkit-line-clamp:1; line-clamp:1; }
        .changelog-clamp-2 { -webkit-line-clamp:2; line-clamp:2; }
        /* 查看详情按钮 */
        .changelog-more-link { display:inline-block; margin-top:4px; color:#1e9fff; font-size:13px; cursor:pointer; }
        .changelog-more-link:hover { text-decoration:underline; }
        /* 更新日志详情弹层内容滚动 */
        .changelog-layer-body { max-height:60vh; overflow-y:auto; }
        /* 上传升级弹窗 */
        .dashup-dropzone { border:2px dashed #c9cdd4; border-radius:8px; padding:20px; text-align:center; background:#f7f8fa; cursor:pointer; transition:all .3s ease; }
        .dashup-dropzone:hover { border-color:#1e9fff; background:#f2f8ff; }
        .dashup-dropzone.dragover { border-color:#1e9fff; background:#e8f2ff; }
        .dashup-dropzone.has-file { border-style:solid; border-color:#5fb878; background:#f0fff4; }
        .dashup-icon { font-size:36px; color:#86909c; margin-bottom:8px; }
        .dashup-dropzone.has-file .dashup-icon { color:#5fb878; }
        .dashup-text { font-size:14px; color:#4e5969; margin-bottom:6px; }
        .dashup-hint { font-size:12px; color:#86909c; }
        .dashup-file-info { display:none; margin-top:12px; padding:10px 14px; background:#f6f8fa; border-radius:6px; border:1px solid #e6e6e6; font-size:13px; color:#333; word-break:break-all; }
        .dashup-file-info.show { display:block; }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header" style="display:flex;align-items:center;justify-content:space-between;">
            <span>当前版本</span>
            <button class="layui-btn layui-btn-sm layui-btn-normal" id="btnUploadUpgrade" title="上传本地升级包并执行升级（用于版本升级测试）"><i class="fa fa-upload"></i> 上传升级</button>
        </div>
        <div class="layui-card-body">
            <div class="layui-row layui-col-space20">
                <div class="layui-col-md3">
                    <div style="text-align:center;padding:20px;background:#f8f8f8;border-radius:8px;">
                        <div style="font-size:36px;font-weight:bold;color:#1e9fff;">v{{ $currentVersion['version'] ?? '5.0.1' }}</div>
                        <div style="margin-top:8px;color:#999;">Build {{ $currentVersion['build'] ?? '' }}</div>
                    </div>
                </div>
                <div class="layui-col-md3">
                    <div style="padding:20px;">
                        <div style="color:#999;margin-bottom:8px;">安装时间</div>
                        <div>{{ $currentVersion['install_time'] ?? '-' }}</div>
                    </div>
                </div>
                <div class="layui-col-md6">
                    <div style="padding:20px;">
                        <div style="color:#999;margin-bottom:8px;">更新日志</div>
                        <div class="markdown-body" id="currentChangelog">{!! ($currentVersion['changelog'] ?? '') ?: '-' !!}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="layui-card" id="updateCard" style="display:none;margin-top:15px;">
        <div class="layui-card-header" style="color:#ff9800;">
            <i class="fa fa-bell"></i> 新版本可用
        </div>
        <div class="layui-card-body">
            <div id="updateInfo"></div>
            <div style="margin-top:15px;">
                <button class="layui-btn" id="btnUpgrade"><i class="fa fa-cloud-download"></i> 立即升级</button>
                <button class="layui-btn layui-btn-primary" id="btnSkip"><i class="fa fa-close"></i> 跳过此版本</button>
                <button class="layui-btn layui-btn-normal" id="btnCheck"><i class="fa fa-refresh"></i> 检查更新</button>
            </div>
        </div>
    </div>

    <div class="layui-card" id="noUpdateCard" style="display:none;margin-top:15px;">
        <div class="layui-card-body" style="text-align:center;padding:30px;color:#5fb878;">
            <i class="fa fa-check-circle" style="font-size:48px;"></i>
            <div style="margin-top:10px;font-size:16px;">当前已是最新版本</div>
        </div>
    </div>

    <div class="layui-card" id="upgradeProgressCard" style="display:none;margin-top:15px;">
        <div class="layui-card-header">升级进度</div>
        <div class="layui-card-body">
            <div id="progressInfo"></div>
            <div class="layui-progress" lay-filter="upgradeProgress" style="margin-top:15px;">
                <div class="layui-progress-bar" id="progressBar" lay-percent="0%"></div>
            </div>
            <div id="progressDetail" style="margin-top:10px;color:#999;"></div>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script src="{{ asset('CmsProUi/component/marked/marked.min.js') }}"></script>
<script>
layui.use(['jquery', 'layer', 'element'], function(){
    var $ = layui.jquery,
        layer = layui.layer,
        element = layui.element;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    // 对更新日志做行数截断：超出 maxLines 行时显示「查看详情」按钮，点击弹出层查看完整 Markdown
    function setupChangelogClamp($el, rawText, maxLines) {
        if (!$el.length) return;
        // 重新渲染前先移除上一次的查看详情链接，避免重复叠加
        $el.next('.changelog-more-link').remove();
        var text = (rawText || '').trim();
        if (!text || text === '-') return;
        var mdText = text.replace(/^\d+\.\d+\.\d+:\s*/, '');
        var html = marked.parse(mdText);
        $el.addClass('changelog-clamp changelog-clamp-' + maxLines).html(html);
        // 渲染后检测内容是否溢出，仅溢出时追加查看详情入口
        if ($el[0].scrollHeight > $el[0].clientHeight + 1) {
            $('<a href="javascript:;" class="changelog-more-link">查看详情</a>')
                .on('click', function() {
                    layer.open({
                        type: 1,
                        title: '更新日志详情',
                        area: ['680px', 'auto'],
                        content: '<div class="markdown-body changelog-layer-body">' + html + '</div>'
                    });
                })
                .insertAfter($el);
        }
    }

    // 当前版本更新日志：最多显示 2 行，超出弹出详情
    setupChangelogClamp($('#currentChangelog'), $('#currentChangelog').text(), 2);

    var latestVersion = '';
    var latestBuild = '';

    var statusMap = {
        'idle': '空闲',
        'pending': '等待中',
        'running': '升级中',
        'success': '升级成功',
        'failed': '升级失败',
        'rolling_back': '回滚中',
        'rolled_back': '已回滚',
        'rollback_failed': '回滚失败'
    };

    function translateStatus(status) {
        return statusMap[status] || status;
    }

    function buildUpdateInfoHtml(res) {
        var html = '<div style="margin-bottom:10px;">';
        html += '<strong>最新版本：</strong>v' + res.data.latest_version + ' Build ' + res.data.latest_build;
        html += '</div>';
        html += '<div style="margin-bottom:10px;"><strong>升级路径：</strong>';
        html += res.data.current_version + ' → ' + res.data.upgrade_path.map(function(step) { return step.to; }).join(' → ');
        html += '</div>';
        if (res.data.changelog) {
            html += '<div style="margin-bottom:10px;"><strong>更新日志：</strong><div class="markdown-body" id="latestChangelog" style="margin-top:8px;"></div></div>';
        }
        return html;
    }

    function checkUpdate() {
        $.get('/admin/versionmgr/api/check', function(res) {
            if (res.code === 0 && res.data.has_update) {
                latestVersion = res.data.latest_version;
                latestBuild = res.data.latest_build;
                $('#updateInfo').html(buildUpdateInfoHtml(res));
                $('#updateCard').show();
                $('#noUpdateCard').hide();
                // 新版本更新日志：只显示 1 行，超出弹出详情
                setupChangelogClamp($('#latestChangelog'), res.data.changelog, 1);
            } else if (res.code === 0) {
                $('#noUpdateCard').show();
                $('#updateCard').hide();
            }
        });
    }

    checkUpdate();

    $('#btnCheck').on('click', function() {
        var idx = layer.load();
        $.get('/admin/versionmgr/api/check', function(res) {
            layer.close(idx);
            if (res.code === 0 && res.data.has_update) {
                latestVersion = res.data.latest_version;
                latestBuild = res.data.latest_build;
                $('#updateInfo').html(buildUpdateInfoHtml(res));
                $('#updateCard').show();
                $('#noUpdateCard').hide();
                // 新版本更新日志：只显示 1 行，超出弹出详情
                setupChangelogClamp($('#latestChangelog'), res.data.changelog, 1);
                layer.msg('发现新版本', {icon: 1});
            } else if (res.code === 0) {
                $('#noUpdateCard').show();
                $('#updateCard').hide();
                layer.msg('当前已是最新版本', {icon: 1});
            } else {
                layer.msg(res.message, {icon: 2});
            }
        });
    });

    $('#btnSkip').on('click', function() {
        if (!latestVersion) return;
        layer.confirm('确定跳过 v' + latestVersion + ' 的更新提醒？', {icon:3}, function(idx) {
            layer.close(idx);
            $.post('/admin/versionmgr/api/skip', {version: latestVersion, build: latestBuild}, function(res) {
                if (res.code === 0) {
                    layer.msg('已跳过此版本', {icon: 1});
                    $('#updateCard').hide();
                    $('#noUpdateCard').show();
                } else {
                    layer.msg(res.message, {icon: 2});
                }
            });
        });
    });

    // 进度轮询句柄与幂等保护，避免重复启动
    var pollTimer = null;
    var pollRunning = false;

    function stopPolling() {
        if (pollTimer) {
            clearInterval(pollTimer);
            pollTimer = null;
        }
        pollRunning = false;
    }

    function startPolling() {
        if (pollRunning) return;
        pollRunning = true;

        var maxPolls = 200; // 最多轮询200次（约10分钟），防止无限轮询
        var pollCount = 0;
        pollTimer = setInterval(function() {
            pollCount++;
            if (pollCount > maxPolls) {
                stopPolling();
                layer.msg('升级状态查询超时，请刷新页面查看', {icon: 2});
                return;
            }
            $.get('/admin/versionmgr/api/upgrade/status', function(res) {
                if (res.code !== 0) return;
                var data = res.data;
                var percent = data.progress || 0;
                element.progress('upgradeProgress', percent + '%');

                var detail = '状态：' + translateStatus(data.status);
                if (data.completed_steps && data.completed_steps.length > 0) {
                    detail += '<br>已完成：v' + data.completed_steps.join(', v');
                }
                if (data.remaining_steps && data.remaining_steps.length > 0) {
                    detail += '<br>待完成：v' + data.remaining_steps.join(', v');
                }
                if (data.error_message) {
                    detail += '<br><span style="color:red;">错误：' + data.error_message + '</span>';
                }
                $('#progressDetail').html(detail);

                var terminalStates = ['success', 'failed', 'rolled_back', 'rollback_failed'];
                if (data.status === 'success') {
                    stopPolling();
                    layer.confirm('升级成功！建议刷新页面以确保所有请求使用最新版本。', {
                        icon: 1,
                        title: '升级成功',
                        btn: ['立即刷新', '稍后']
                    }, function(idx) {
                        layer.close(idx);
                        parent.location.reload();
                    });
                } else if (terminalStates.indexOf(data.status) !== -1) {
                    stopPolling();
                    layer.msg('升级失败：' + (data.error_message || '未知错误'), {icon: 2});
                }
            }).fail(function() {
                // 单次查询失败不中断轮询，保持进度可见
            });
        }, 3000);
    }

    $('#btnUpgrade').on('click', function() {
        if (!latestVersion) return;
        layer.confirm('确定升级到 v' + latestVersion + '？升级过程中系统将暂时不可用。', {icon:3}, function(idx) {
            layer.close(idx);
            doUpgrade(false);
        });
    });

    // 发起升级请求；force=true 表示强制清除残留锁后重新升级（用于升级任务异常中断卡死场景）
    function doUpgrade(force) {
        // 立即显示进度卡片并重置进度，启动轮询
        $('#progressInfo').html('正在升级到 v' + latestVersion + ' ...');
        $('#progressDetail').html('状态：等待开始');
        element.progress('upgradeProgress', '0%');
        $('#upgradeProgressCard').show();
        // 滚动到进度卡片，让用户看到进度
        try { $('#upgradeProgressCard')[0].scrollIntoView({behavior:'smooth', block:'center'}); } catch(e) {}
        startPolling();

        // 升级接口同步执行所有步骤，会阻塞较长时间，最终返回终态
        $.post('/admin/versionmgr/api/upgrade', {target_version: latestVersion, force: force ? 1 : 0}, function(res) {
            // 存在未结束的升级任务（常见于上次升级异常中断导致状态卡死）：
            // 弹出选择框，由管理员决定继续等待或强制升级
            if (res.code === 60013 && !force) {
                stopPolling();
                $('#upgradeProgressCard').hide();
                layer.confirm(
                    '当前有升级任务正在执行，可能是上次升级异常中断导致任务状态未更新。<br><span style="color:#ff5722;">强制升级将终止该任务并重新发起升级，请确认没有其他管理员正在升级。</span>',
                    {
                        icon: 3,
                        title: '升级任务冲突',
                        btn: ['继续等待', '强制升级']
                    },
                    function(idx) {
                        // 继续等待：仅关闭当前对话框
                        layer.close(idx);
                    },
                    function(idx) {
                        // 强制升级：强制解锁并重新发起升级
                        layer.close(idx);
                        doUpgrade(true);
                    }
                );
                return;
            }
            // 版本管理应用自身有新版本：先引导前往应用管理升级应用
            if (res.code === 60020) {
                stopPolling();
                $('#upgradeProgressCard').hide();
                layer.confirm(res.message, {
                    icon: 0,
                    title: '需要先升级版本管理应用',
                    btn: ['前往应用管理', '取消']
                }, function(idx) {
                    layer.close(idx);
                    window.location.href = '/admin/app';
                });
                return;
            }
            // 同步接口返回时升级已结束，轮询通常已捕获终态；这里兜底处理
            if (res.code === 0 && res.data.status === 'success') {
                stopPolling();
                layer.confirm('升级成功！建议刷新页面以确保所有请求使用最新版本。', {
                    icon: 1,
                    title: '升级成功',
                    btn: ['立即刷新', '稍后']
                }, function(idx) {
                    layer.close(idx);
                    parent.location.reload();
                });
            } else if (res.code === 0 && res.data.status === 'failed') {
                stopPolling();
                layer.alert('升级失败：' + (res.data.error_message || '请查看日志'), {icon: 2, title: '升级失败'});
            } else if (res.code === 0) {
                // 异步任务场景（当前实现为同步，理论不会进入）
                layer.msg(res.message || '升级任务已启动', {icon: 1});
            } else {
                stopPolling();
                layer.msg(res.message, {icon: 2});
            }
        }).fail(function() {
            // 网络异常时不停轮询，让轮询继续探查后端真实状态
            layer.msg('升级请求网络异常，正在继续查询进度...', {icon: 2});
        });
    }

    // 使用已上传的本地升级包执行升级（流程与 doUpgrade 一致，仅接口不同）
    function doPackageUpgrade(packageId, toVersion) {
        $('#progressInfo').html('正在使用本地升级包升级到 v' + toVersion + ' ...');
        $('#progressDetail').html('状态：等待开始');
        element.progress('upgradeProgress', '0%');
        $('#upgradeProgressCard').show();
        try { $('#upgradeProgressCard')[0].scrollIntoView({behavior:'smooth', block:'center'}); } catch(e) {}
        startPolling();

        $.post('/admin/versionmgr/api/packages/' + packageId + '/upgrade', function(res) {
            // 版本管理应用自身有新版本：先引导前往应用管理升级应用
            if (res.code === 60020) {
                stopPolling();
                $('#upgradeProgressCard').hide();
                layer.confirm(res.message, {
                    icon: 0,
                    title: '需要先升级版本管理应用',
                    btn: ['前往应用管理', '取消']
                }, function(idx) {
                    layer.close(idx);
                    window.location.href = '/admin/app';
                });
                return;
            }
            if (res.code === 0 && res.data.status === 'success') {
                stopPolling();
                layer.confirm('升级成功！建议刷新页面以确保所有请求使用最新版本。', {
                    icon: 1,
                    title: '升级成功',
                    btn: ['立即刷新', '稍后']
                }, function(idx) {
                    layer.close(idx);
                    parent.location.reload();
                });
            } else if (res.code === 0 && res.data.status === 'failed') {
                stopPolling();
                layer.alert('升级失败：' + (res.data.error_message || '请查看日志'), {icon: 2, title: '升级失败'});
            } else if (res.code === 0) {
                layer.msg(res.message || '升级任务已启动', {icon: 1});
            } else {
                stopPolling();
                layer.msg(res.message, {icon: 2});
            }
        }).fail(function() {
            layer.msg('升级请求网络异常，正在继续查询进度...', {icon: 2});
        });
    }

    // 上传升级：选择本地升级包上传，成功后确认并立即执行升级（用于版本升级测试）
    $('#btnUploadUpgrade').on('click', function() {
        var uploadFile = null;

        var dialogIdx = layer.open({
            type: 1,
            title: '上传升级包',
            shade: 0.1,
            area: ['480px', 'auto'],
            content: '<div style="padding:15px;">'
                + '<input type="file" id="dashupFileInput" accept=".zip" style="display:none;">'
                + '<div class="dashup-dropzone" id="dashupDropzone">'
                + '<div class="dashup-icon"><i class="fa fa-file-archive-o"></i></div>'
                + '<div class="dashup-text">点击选择或将 ZIP 升级包拖拽到此处</div>'
                + '<div class="dashup-hint">仅支持 .zip 格式，最大 100MB，须包含 upgrade.json</div>'
                + '</div>'
                + '<div class="dashup-file-info" id="dashupFileInfo"></div>'
                + '<div style="margin-top:15px;text-align:right;">'
                + '<button class="layui-btn layui-btn-primary" id="dashBtnCancel">取消</button>'
                + '<button class="layui-btn layui-btn-disabled" id="dashBtnDoUpload" disabled><i class="fa fa-upload"></i> 上传并升级</button>'
                + '</div>'
                + '</div>',
            success: function(layero) {
                var $layero = $(layero),
                    $dropzone = $layero.find('#dashupDropzone'),
                    $fileInput = $layero.find('#dashupFileInput'),
                    $fileInfo = $layero.find('#dashupFileInfo'),
                    $btnDo = $layero.find('#dashBtnDoUpload');

                function resetFile() {
                    uploadFile = null;
                    $fileInput.val('');
                    $fileInfo.removeClass('show').empty();
                    $dropzone.removeClass('has-file');
                    $btnDo.prop('disabled', true).addClass('layui-btn-disabled')
                        .html('<i class="fa fa-upload"></i> 上传并升级');
                }

                function acceptFile(file) {
                    if (file.type !== '' && !file.name.toLowerCase().endsWith('.zip')) {
                        layer.msg('仅支持 ZIP 格式的升级包文件', {icon: 2});
                        return;
                    }
                    if (file.size > 104857600) {
                        layer.msg('文件大小不能超过 100MB', {icon: 2});
                        return;
                    }
                    uploadFile = file;
                    var sizeText = file.size > 0
                        ? (file.size / 1048576).toFixed(2) + ' MB' : '0 B';
                    $fileInfo.html('<i class="fa fa-file-zip-o" style="color:#1e9fff;"></i> '
                        + file.name + '（' + sizeText + '）');
                    $fileInfo.addClass('show');
                    $dropzone.addClass('has-file');
                    $btnDo.prop('disabled', false).removeClass('layui-btn-disabled');
                }

                $dropzone.on('click', function() { $fileInput.click(); });
                $fileInput.on('change', function() {
                    if (this.files && this.files[0]) acceptFile(this.files[0]);
                });
                $dropzone.on('dragover dragenter', function(e) {
                    e.preventDefault();
                    $(this).addClass('dragover');
                }).on('dragleave drop', function(e) {
                    e.preventDefault();
                    $(this).removeClass('dragover');
                }).on('drop', function(e) {
                    e.preventDefault();
                    var files = e.originalEvent.dataTransfer.files;
                    if (files.length > 0) acceptFile(files[0]);
                });

                $layero.find('#dashBtnCancel').on('click', function() {
                    layer.close(dialogIdx);
                });

                $btnDo.on('click', function() {
                    if (!uploadFile) return;
                    var formData = new FormData();
                    formData.append('package', uploadFile);
                    $btnDo.prop('disabled', true).addClass('layui-btn-disabled')
                        .html('<i class="fa fa-spinner fa-spin"></i> 上传中...');
                    var loadIdx = layer.load(2, {shade: [0.3, '#000'], time: 0});

                    $.ajax({
                        url: '/admin/versionmgr/api/packages/upload',
                        type: 'POST',
                        data: formData,
                        processData: false,
                        contentType: false,
                        success: function(res) {
                            layer.close(loadIdx);
                            if (res.code === 0 && res.data) {
                                layer.close(dialogIdx);
                                var pkg = res.data;
                                layer.confirm(
                                    '升级包上传成功：v' + pkg.from_version + ' → v' + pkg.to_version
                                    + '（Build ' + pkg.build + '）<br>是否立即执行升级？升级过程中系统将暂时不可用。',
                                    {icon: 3, title: '确认升级', btn: ['立即升级', '暂不升级']},
                                    function(idx) {
                                        layer.close(idx);
                                        latestVersion = pkg.to_version;
                                        doPackageUpgrade(pkg.id, pkg.to_version);
                                    }
                                );
                            } else {
                                resetFile();
                                layer.msg(res.message || '升级包上传失败', {icon: 2});
                            }
                        },
                        error: function() {
                            layer.close(loadIdx);
                            resetFile();
                            layer.msg('网络异常，上传失败', {icon: 2});
                        }
                    });
                });
            }
        });
    });
});
</script>
</body>
</html>
