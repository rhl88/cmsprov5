<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>版本发布管理</title>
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
            <form class="layui-form" lay-filter="versionFilter">
                <div class="layui-form-item layui-inline-group">
                    <div class="layui-inline">
                        <label class="layui-form-label">源版本</label>
                        <div class="layui-input-inline" style="width:140px;">
                            <input type="text" name="from_version" placeholder="如 5.0.0" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">目标版本</label>
                        <div class="layui-input-inline" style="width:140px;">
                            <input type="text" name="to_version" placeholder="如 5.1.0" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">状态</label>
                        <div class="layui-input-inline" style="width:120px;">
                            <select name="status">
                                <option value="">全部</option>
                                <option value="0">未发布</option>
                                <option value="1">已发布</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <button class="layui-btn layui-btn-sm" lay-submit lay-filter="btnSearch"><i class="fa fa-search"></i> 查询</button>
                        <button type="reset" class="layui-btn layui-btn-sm layui-btn-primary"><i class="fa fa-refresh"></i> 重置</button>
                    </div>
                </div>
            </form>
            <table id="version-table" lay-filter="version-table"></table>
        </div>
    </div>
</div>

<script type="text/html" id="version-toolbar">
    <button class="layui-btn layui-btn-sm" lay-event="add"><i class="fa fa-plus"></i> 发布新版本</button>
</script>

<script type="text/html" id="version-status-tpl">
@verbatim
{{# if(d.status == 1){ }}
    <span class="layui-badge layui-bg-green">已发布</span>
{{# } else { }}
    <span class="layui-badge layui-bg-gray">未发布</span>
{{# } }}
@endverbatim
</script>

<script type="text/html" id="version-size-tpl">
@verbatim
{{# if(d.package_size){ }}
    {{ (d.package_size / 1024 / 1024).toFixed(2) }} MB
{{# } else { }}
    -
{{# } }}
@endverbatim
</script>

<script type="text/html" id="version-bar">
@verbatim
    <a class="layui-btn layui-btn-xs" lay-event="edit">编辑</a>
{{# if(d.status == 1){ }}
    <a class="layui-btn layui-btn-xs layui-btn-warm" lay-event="unpublish">取消发布</a>
{{# } else { }}
    <a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="publish">发布</a>
{{# } }}
    <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="del">删除</a>
@endverbatim
</script>

<script type="text/html" id="add-version-tpl">
<div style="padding:20px 30px 0;">
    <form class="layui-form" lay-filter="addVersionForm">
        <div class="layui-form-item">
            <label class="layui-form-label">源版本</label>
            <div class="layui-input-block">
                <input type="text" name="from_version" lay-verify="required" placeholder="如 5.0.0" class="layui-input">
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">目标版本</label>
            <div class="layui-input-block">
                <input type="text" name="to_version" lay-verify="required" placeholder="如 5.1.0" class="layui-input">
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">构建号</label>
            <div class="layui-input-block">
                <input type="text" name="build" lay-verify="required" placeholder="如 20260525" class="layui-input">
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">更新日志</label>
            <div class="layui-input-block">
                <textarea name="changelog" placeholder="版本更新内容" class="layui-textarea" style="height:100px;"></textarea>
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">PHP要求</label>
            <div class="layui-input-block">
                <input type="text" name="require_php" value=">=8.3" placeholder="如 >=8.3" class="layui-input">
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">CmsPro要求</label>
            <div class="layui-input-block">
                <input type="text" name="require_cmspro" value=">=5.0.0" placeholder="如 >=5.0.0" class="layui-input">
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">升级包</label>
            <div class="layui-input-block">
                <input type="file" name="package_file" accept=".zip" class="layui-input" style="padding:5px;">
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">程序包</label>
            <div class="layui-input-block">
                <input type="file" name="program_file" accept=".zip" class="layui-input" style="padding:5px;">
            </div>
        </div>
        <div class="layui-form-item" style="text-align:center;margin-top:20px;">
            <button type="button" class="layui-btn" id="btnAddVersion" lay-submit lay-filter="addVersionSubmit">提交</button>
            <button type="button" class="layui-btn layui-btn-primary" id="btnCancelAdd">取消</button>
        </div>
    </form>
</div>
</script>

<script type="text/html" id="edit-version-tpl">
<div style="padding:20px 30px 0;">
    <form class="layui-form" lay-filter="editVersionForm">
        <input type="hidden" name="id" id="editId">
        <div class="layui-form-item">
            <label class="layui-form-label">更新日志</label>
            <div class="layui-input-block">
                <textarea name="changelog" id="editChangelog" placeholder="版本更新内容" class="layui-textarea" style="height:100px;"></textarea>
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">PHP要求</label>
            <div class="layui-input-block">
                <input type="text" name="require_php" id="editRequirePhp" placeholder="如 >=8.3" class="layui-input">
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">CmsPro要求</label>
            <div class="layui-input-block">
                <input type="text" name="require_cmspro" id="editRequireCmspro" placeholder="如 >=5.0.0" class="layui-input">
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">升级包</label>
            <div class="layui-input-block">
                <input type="file" name="package_file" accept=".zip" class="layui-input" style="padding:5px;">
                <div id="editPackageInfo" style="margin-top:5px;color:#999;font-size:12px;"></div>
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">程序包</label>
            <div class="layui-input-block">
                <input type="file" name="program_file" accept=".zip" class="layui-input" style="padding:5px;">
                <div id="editProgramInfo" style="margin-top:5px;color:#999;font-size:12px;"></div>
            </div>
        </div>
        <div class="layui-form-item" style="text-align:center;margin-top:20px;">
            <button type="button" class="layui-btn" id="btnEditVersion">保存</button>
            <button type="button" class="layui-btn layui-btn-primary" id="btnCancelEdit">取消</button>
        </div>
    </form>
</div>
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery', 'layer'], function(){
    var table = layui.table,
        form = layui.form,
        $ = layui.jquery,
        layer = layui.layer;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    var cols = [[
        { type: 'checkbox', fixed: 'left' },
        { title: 'ID', field: 'id', align: 'center', width: 70, sort: true },
        { title: '源版本', field: 'from_version', width: 110 },
        { title: '目标版本', field: 'to_version', width: 110 },
        { title: '构建号', field: 'build', align: 'center', width: 110 },
        { title: '更新日志', field: 'changelog', minWidth: 200 },
        { title: '包大小', field: 'package_size', align: 'center', width: 100, templet: '#version-size-tpl' },
        { title: '状态', field: 'status', align: 'center', width: 100, templet: '#version-status-tpl' },
        { title: '创建时间', field: 'create_time', align: 'center', width: 170 },
        { title: '操作', toolbar: '#version-bar', align: 'center', width: 220, fixed: 'right' }
    ]];

    table.render({
        elem: '#version-table',
        url: '/admin/versionsvr/api/versions',
        page: { layout: ['count','prev','page','next','limit'], groups: 5, limit: 15, limits: [10,15,30,50] },
        cols: cols,
        skin: false,
        toolbar: '#version-toolbar',
        defaultToolbar: [{ title:'刷新', layEvent:'refresh', icon:'layui-icon-refresh' }, 'filter', 'print', 'exports'],
        parseData: function(res) {
            return {
                code: res.code === 0 ? 0 : 1,
                msg: res.message || '',
                count: res.data && res.data.pagination ? res.data.pagination.total : 0,
                data: res.data ? res.data.items : []
            };
        }
    });

    form.on('submit(btnSearch)', function(data) {
        table.reload('version-table', { where: data.field, page: {curr:1} });
        return false;
    });

    table.on('toolbar(version-table)', function(obj) {
        if (obj.event === 'add') {
            layer.open({
                type: 1,
                title: '发布新版本',
                shade: 0.1,
                area: ['550px', '650px'],
                content: $('#add-version-tpl').html(),
                success: function(layero) {
                    layero.find('#btnAddVersion').on('click', function() {
                        var formData = new FormData();
                        formData.append('from_version', layero.find('[name=from_version]').val());
                        formData.append('to_version', layero.find('[name=to_version]').val());
                        formData.append('build', layero.find('[name=build]').val());
                        formData.append('changelog', layero.find('[name=changelog]').val());
                        formData.append('require_php', layero.find('[name=require_php]').val());
                        formData.append('require_cmspro', layero.find('[name=require_cmspro]').val());

                        var packageInput = layero.find('[name=package_file]')[0];
                        var hasPackage = packageInput && packageInput.files.length > 0;

                        var programInput = layero.find('[name=program_file]')[0];
                        var hasProgram = programInput && programInput.files.length > 0;

                        if (!hasPackage && !hasProgram) {
                            createVersionRecord(formData);
                            return;
                        }

                        var loadIdx = layer.load();
                        var pending = 0;
                        var done = 0;

                        function checkDone() {
                            done++;
                            if (done >= pending) {
                                createVersionRecord(formData, loadIdx);
                            }
                        }

                        if (hasPackage) {
                            pending++;
                            var packageData = new FormData();
                            packageData.append('package_file', packageInput.files[0]);
                            packageData.append('from_version', layero.find('[name=from_version]').val());
                            packageData.append('to_version', layero.find('[name=to_version]').val());
                            $.ajax({
                                url: '/admin/versionsvr/api/packages/upload',
                                type: 'POST',
                                data: packageData,
                                processData: false,
                                contentType: false,
                                success: function(res) {
                                    if (res.code === 0) {
                                        formData.append('package_path', res.data.package_path);
                                        formData.append('package_size', res.data.package_size);
                                        formData.append('checksum', res.data.checksum);
                                    } else {
                                        layer.close(loadIdx);
                                        layer.msg('升级包上传失败：' + res.message, {icon:2});
                                        return;
                                    }
                                    checkDone();
                                },
                                error: function() {
                                    layer.close(loadIdx);
                                    layer.msg('升级包上传失败', {icon:2});
                                }
                            });
                        }

                        if (hasProgram) {
                            pending++;
                            var programData = new FormData();
                            programData.append('program_file', programInput.files[0]);
                            programData.append('to_version', layero.find('[name=to_version]').val());
                            $.ajax({
                                url: '/admin/versionsvr/api/programs/upload',
                                type: 'POST',
                                data: programData,
                                processData: false,
                                contentType: false,
                                success: function(res) {
                                    if (res.code === 0) {
                                        formData.append('program_package_path', res.data.program_package_path);
                                        formData.append('program_package_size', res.data.program_package_size);
                                    } else {
                                        layer.close(loadIdx);
                                        layer.msg('程序包上传失败：' + res.message, {icon:2});
                                        return;
                                    }
                                    checkDone();
                                },
                                error: function() {
                                    layer.close(loadIdx);
                                    layer.msg('程序包上传失败', {icon:2});
                                }
                            });
                        }
                    });

                    layero.find('#btnCancelAdd').on('click', function() {
                        layer.closeAll();
                    });
                }
            });
        } else if (obj.event === 'refresh') {
            table.reload('version-table');
        }
    });

    function createVersionRecord(formData, loadIdx) {
        if (!loadIdx) loadIdx = layer.load();
        $.ajax({
            url: '/admin/versionsvr/api/versions',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(res) {
                layer.close(loadIdx);
                if (res.code === 0) {
                    layer.msg('创建成功', {icon:1}, function() {
                        layer.closeAll();
                        table.reload('version-table');
                    });
                } else {
                    layer.msg(res.message, {icon:2});
                }
            },
            error: function() {
                layer.close(loadIdx);
                layer.msg('请求失败', {icon:2});
            }
        });
    }

    function updateVersionRecord(id, data, loadIdx) {
        $.ajax({
            url: '/admin/versionsvr/api/versions/' + id,
            type: 'PUT',
            contentType: 'application/json',
            data: JSON.stringify(data),
            success: function(res) {
                layer.close(loadIdx);
                if (res.code === 0) {
                    layer.msg('更新成功', {icon:1}, function() {
                        layer.closeAll();
                        table.reload('version-table');
                    });
                } else {
                    layer.msg(res.message, {icon:2});
                }
            },
            error: function() {
                layer.close(loadIdx);
                layer.msg('请求失败', {icon:2});
            }
        });
    }

    table.on('tool(version-table)', function(obj) {
        if (obj.event === 'edit') {
            layer.open({
                type: 1,
                title: '编辑版本：' + obj.data.from_version + ' → ' + obj.data.to_version,
                shade: 0.1,
                area: ['500px', '420px'],
                content: $('#edit-version-tpl').html(),
                success: function(layero) {
                    layero.find('#editId').val(obj.data.id);
                    layero.find('#editChangelog').val(obj.data.changelog || '');
                    layero.find('#editRequirePhp').val(obj.data.require_php || '');
                    layero.find('#editRequireCmspro').val(obj.data.require_cmspro || '');

                    // 显示已有程序包信息
                    if (obj.data.program_package_size) {
                        var sizeMB = (obj.data.program_package_size / 1024 / 1024).toFixed(2);
                        layero.find('#editProgramInfo').text('已有程序包：' + sizeMB + ' MB，重新上传将覆盖');
                    }

                    // 显示已有升级包信息
                    if (obj.data.package_size) {
                        var pkgSizeMB = (obj.data.package_size / 1024 / 1024).toFixed(2);
                        layero.find('#editPackageInfo').text('已有升级包：' + pkgSizeMB + ' MB，重新上传将覆盖');
                    }

                    layero.find('#btnEditVersion').on('click', function() {
                        var packageInput = layero.find('[name=package_file]')[0];
                        var hasPackage = packageInput && packageInput.files.length > 0;

                        var programInput = layero.find('[name=program_file]')[0];
                        var hasProgram = programInput && programInput.files.length > 0;

                        // 基础字段（无论是否上传文件都更新）
                        var baseData = {
                            changelog: layero.find('#editChangelog').val(),
                            require_php: layero.find('#editRequirePhp').val(),
                            require_cmspro: layero.find('#editRequireCmspro').val(),
                        };

                        // 没有选择任何文件，直接更新基础字段
                        if (!hasPackage && !hasProgram) {
                            var loadIdx = layer.load();
                            updateVersionRecord(obj.data.id, baseData, loadIdx);
                            return;
                        }

                        // 有文件需要上传，先上传再更新
                        var loadIdx = layer.load();
                        var pending = 0;
                        var done = 0;
                        var uploadErrors = [];
                        var uploadResults = {};

                        function checkAllDone() {
                            done++;
                            if (done >= pending) {
                                if (uploadErrors.length > 0) {
                                    layer.close(loadIdx);
                                    layer.msg(uploadErrors.join('; '), {icon:2});
                                    return;
                                }
                                var finalData = Object.assign({}, baseData, uploadResults);
                                updateVersionRecord(obj.data.id, finalData, loadIdx);
                            }
                        }

                        if (hasPackage) {
                            pending++;
                            var packageData = new FormData();
                            packageData.append('package_file', packageInput.files[0]);
                            packageData.append('from_version', obj.data.from_version);
                            packageData.append('to_version', obj.data.to_version);
                            $.ajax({
                                url: '/admin/versionsvr/api/packages/upload',
                                type: 'POST',
                                data: packageData,
                                processData: false,
                                contentType: false,
                                success: function(res) {
                                    if (res.code === 0) {
                                        uploadResults.package_path = res.data.package_path;
                                        uploadResults.package_size = res.data.package_size;
                                        uploadResults.checksum = res.data.checksum;
                                    } else {
                                        uploadErrors.push('升级包上传失败：' + res.message);
                                    }
                                    checkAllDone();
                                },
                                error: function() {
                                    uploadErrors.push('升级包上传失败');
                                    checkAllDone();
                                }
                            });
                        }

                        if (hasProgram) {
                            pending++;
                            var programData = new FormData();
                            programData.append('program_file', programInput.files[0]);
                            programData.append('to_version', obj.data.to_version);
                            $.ajax({
                                url: '/admin/versionsvr/api/programs/upload',
                                type: 'POST',
                                data: programData,
                                processData: false,
                                contentType: false,
                                success: function(res) {
                                    if (res.code === 0) {
                                        uploadResults.program_package_path = res.data.program_package_path;
                                        uploadResults.program_package_size = res.data.program_package_size;
                                    } else {
                                        uploadErrors.push('程序包上传失败：' + res.message);
                                    }
                                    checkAllDone();
                                },
                                error: function() {
                                    uploadErrors.push('程序包上传失败');
                                    checkAllDone();
                                }
                            });
                        }
                    });

                    layero.find('#btnCancelEdit').on('click', function() {
                        layer.closeAll();
                    });
                }
            });
        } else if (obj.event === 'publish') {
            layer.confirm('确定发布此版本？', {icon:3}, function(idx) {
                layer.close(idx);
                var loadIdx = layer.load();
                $.ajax({
                    url: '/admin/versionsvr/api/versions/' + obj.data.id + '/publish',
                    type: 'POST',
                    success: function(res) {
                        layer.close(loadIdx);
                        if (res.code === 0) {
                            layer.msg('发布成功', {icon:1}, function(){ table.reload('version-table'); });
                        } else {
                            layer.msg(res.message, {icon:2});
                        }
                    },
                    error: function() { layer.close(loadIdx); layer.msg('请求失败', {icon:2}); }
                });
            });
        } else if (obj.event === 'unpublish') {
            layer.confirm('确定取消发布此版本？', {icon:3}, function(idx) {
                layer.close(idx);
                var loadIdx = layer.load();
                $.ajax({
                    url: '/admin/versionsvr/api/versions/' + obj.data.id + '/unpublish',
                    type: 'POST',
                    success: function(res) {
                        layer.close(loadIdx);
                        if (res.code === 0) {
                            layer.msg('已取消发布', {icon:1}, function(){ table.reload('version-table'); });
                        } else {
                            layer.msg(res.message, {icon:2});
                        }
                    },
                    error: function() { layer.close(loadIdx); layer.msg('请求失败', {icon:2}); }
                });
            });
        } else if (obj.event === 'del') {
            layer.confirm('确定删除此版本记录及关联的升级包文件？', {icon:3}, function(idx) {
                layer.close(idx);
                var loadIdx = layer.load();
                $.ajax({
                    url: '/admin/versionsvr/api/versions/' + obj.data.id,
                    type: 'DELETE',
                    success: function(res) {
                        layer.close(loadIdx);
                        if (res.code === 0) {
                            layer.msg('删除成功', {icon:1}, function(){ table.reload('version-table'); });
                        } else {
                            layer.msg(res.message, {icon:2});
                        }
                    },
                    error: function() { layer.close(loadIdx); layer.msg('请求失败', {icon:2}); }
                });
            });
        }
    });
});
</script>
</body>
</html>
