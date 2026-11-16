<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
    <title>备份管理 - {{ $table }}</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body class="pear-container">
    <div class="layui-card">
        <div class="layui-card-body">
            <table id="backupList" lay-filter="backupList"></table>
        </div>
    </div>

    @verbatim
    <script type="text/html" id="backup-toolbar">
        <button class="layui-btn layui-btn-sm" lay-event="Backup">
            <i class="fa fa-cubes"></i> 备份
        </button>
        <button class="layui-btn layui-btn-sm" lay-event="UploadRecover">
            <i class="layui-icon layui-icon-upload"></i> 上传恢复
        </button>
        <button class="layui-btn layui-btn-sm" lay-event="BatchRecover">
            <i class="fa fa-mail-reply-all"></i> 选择恢复
        </button>
        <button class="layui-btn layui-btn-danger layui-btn-sm" lay-event="Delete">
            <i class="layui-icon layui-icon-delete"></i> 删除
        </button>
    </script>

    <script type="text/html" id="backup-operate">
        <button class="layui-btn layui-btn-xs" lay-event="Recover">恢复</button>
        <button class="layui-btn layui-btn-xs" lay-event="Download">下载</button>
        <button class="layui-btn layui-btn-danger layui-btn-xs" lay-event="remove">删除</button>
    </script>
    @endverbatim

    <script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
    <script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
    <script>
        layui.use(['table', 'form', 'jquery', 'element'], function() {
            var table = layui.table;
            var $ = layui.jquery;
            var element = layui.element;

            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                statusCode: {
                    401: function() {
                        layer.msg('登录已过期，请重新登录', {icon: 2, time: 1500}, function() {
                            window.location.href = '/admin/login?redirect=' + encodeURIComponent(window.location.pathname + window.location.search);
                        });
                    }
                }
            });

            var tableName = '{{ $table }}';
            var API = '/api/admin/database';

            table.render({
                elem: '#backupList',
                url: API + '/' + tableName + '/backup-list',
                page: false,
                cols: [[
                    { type: 'checkbox' },
                    { title: '文件名', field: 'name' },
                    { title: '大小', field: 'size', width: 120, align: 'center', templet: function(d) { return formatSize(d.size); } },
                    { title: '时间', field: 'time', width: 180, align: 'center', templet: function(d) { return layui.util.toDateString(d.time * 1000, 'yyyy-MM-dd HH:mm:ss'); } },
                    { title: '操作', toolbar: '#backup-operate', align: 'center', width: 190 }
                ]],
                toolbar: '#backup-toolbar',
                defaultToolbar: [{ title: '刷新', layEvent: 'refresh', icon: 'layui-icon-refresh' }],
                parseData: function(res) {
                    // 会话失效时接口会 302 到登录页，layui 拿到 HTML 后 res.code 为 undefined，
                    // 会静默渲染空列表，此处显式提示并引导重新登录
                    if (res.code === undefined || res.code === null) {
                        layer.msg('登录已过期，请重新登录', {icon: 2, time: 2000}, function() {
                            window.location.href = '/admin/login?redirect=' + encodeURIComponent(window.location.pathname);
                        });
                        return { "code": 1, "msg": '登录已过期', "data": [] };
                    }
                    return { "code": res.code, "msg": res.message, "data": res.data || [] };
                }
            });

            table.on('toolbar(backupList)', function(obj) {
                if (obj.event === 'Backup') { doBackup(); }
                else if (obj.event === 'UploadRecover') { uploadRecover(); }
                else if (obj.event === 'BatchRecover') { batchRecover(); }
                else if (obj.event === 'Delete') { batchDelete(); }
                else if (obj.event === 'refresh') { table.reload('backupList'); }
            });

            table.on('tool(backupList)', function(obj) {
                if (obj.event === 'Recover') { doRecover(obj.data.name); }
                else if (obj.event === 'Download') { downloadBackup(obj.data.name); }
                else if (obj.event === 'remove') { deleteBackup(obj.data.name); }
            });

            // 发起备份并弹窗展示实时进度（每 1.5 秒轮询后端进度缓存）
            function startBackupWithProgress(data, reloadList) {
                var dlgIdx = layer.open({
                    type: 1,
                    title: '备份进度',
                    area: ['460px', 'auto'],
                    content: '<div style="padding:20px;">'
                        + '<div id="bkProgressText" style="margin-bottom:12px;font-size:13px;color:#555;">正在准备备份...</div>'
                        + '<div class="layui-progress layui-bg-blue" lay-filter="bkProgressBar" style="margin-bottom:8px;">'
                        + '<div class="layui-progress-bar" lay-percent="0%"></div></div>'
                        + '<div id="bkProgressDetail" style="font-size:12px;color:#999;">已完成 0 张</div>'
                        + '</div>'
                });
                var finished = false;
                var rendered = false;
                var finish = function(ok, msg) {
                    if (finished) return;
                    finished = true;
                    clearInterval(timer);
                    layer.close(dlgIdx);
                    layer.msg(msg || (ok ? '备份成功' : '备份失败'), { icon: ok ? 1 : 2 });
                    if (ok && reloadList) { table.reload('backupList'); }
                };
                var timer = setInterval(function() {
                    $.get(API + '/backup-progress?_t=' + Date.now(), function(res) {
                        if (res.code !== 0 || finished || !res.data) return;
                        var p = res.data;
                        // 仅当失败状态较新时才作为终止依据，防止读到历史残留状态
                        if (p.status === 'error' && p.updated_at && p.updated_at < Date.now() / 1000 - 10) return;
                        if (!rendered) { element.render('progress', 'bkProgressBar'); rendered = true; }
                        try {
                            element.progress('bkProgressBar', Math.max(0, Math.min(100, p.percent || 0)) + '%');
                        } catch (e) {}
                        $('#bkProgressText').text(p.message || '备份中...');
                        $('#bkProgressDetail').text('已完成 ' + (p.done || 0) + ' / ' + (p.total || 0) + ' 张' + (p.current ? '，当前：' + p.current : ''));
                        if (p.status === 'error') { finish(false, p.message); }
                    });
                }, 1500);
                $.ajax({
                    url: API + '/backup',
                    type: 'POST',
                    data: data,
                    dataType: 'json',
                    success: function(res) {
                        if (res.code === 0) { finish(true, res.message); }
                        else { finish(false, res.message); }
                    },
                    error: function() { finish(false, '备份失败，请检查网络后重试'); }
                });
            }

            function doBackup() {
                startBackupWithProgress({ table: tableName === 'All' ? '' : tableName }, true);
            }

            function doRecover(filename) {
                layer.confirm('确定要恢复此备份数据吗？当前数据将被覆盖！', {
                    icon: 3, title: '操作提示', btn: ['确定', '取消']
                }, function(index) {
                    layer.close(index);
                    layer.msg('正在恢复中……', { icon: 16, shade: 0.01 });
                    $.post(API + '/recover-backup', { table: tableName, filename: filename, _token: '{{ csrf_token() }}' }, function(res) {
                        if (res.code === 0) { layer.msg(res.message, {icon:1}); }
                        else { layer.msg(res.message, {icon:2}); }
                    });
                });
            }

            function deleteBackup(filename) {
                layer.confirm('确定要删除此备份文件吗？', {
                    icon: 3, title: '操作提示', btn: ['确定', '取消']
                }, function(index) {
                    layer.close(index);
                    $.ajax({
                        url: API + '/delete-backup',
                        type: 'POST',
                        data: JSON.stringify({ table: tableName, filenames: [filename], _token: '{{ csrf_token() }}' }),
                        contentType: 'application/json',
                        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                        success: function(res) {
                            if (res.code === 0) { layer.msg(res.message, {icon:1}); table.reload('backupList'); }
                            else { layer.msg(res.message, {icon:2}); }
                        }
                    });
                });
            }

            function batchDelete() {
                var checkData = table.checkStatus('backupList').data;
                if (checkData.length === 0) { layer.msg('请选择要删除的备份', {icon:3}); return; }
                var filenames = checkData.map(function(d) { return d.name; });
                layer.confirm('确定要删除选中的 <b>' + filenames.length + '</b> 个备份文件吗？', {
                    icon: 3, title: '操作提示', btn: ['确定', '取消']
                }, function(index) {
                    layer.close(index);
                    $.ajax({
                        url: API + '/delete-backup',
                        type: 'POST',
                        data: JSON.stringify({ table: tableName, filenames: filenames, _token: '{{ csrf_token() }}' }),
                        contentType: 'application/json',
                        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                        success: function(res) {
                            if (res.code === 0) { layer.msg(res.message, {icon:1}); table.reload('backupList'); }
                            else { layer.msg(res.message, {icon:2}); }
                        }
                    });
                });
            }

            // 下载指定备份（ZIP 压缩包）
            function downloadBackup(filename) {
                window.location.href = API + '/download-backup?table=' + encodeURIComponent(tableName) + '&filename=' + encodeURIComponent(filename);
            }

            // 上传备份文件并恢复数据库（支持 .sql / .zip）
            function uploadRecover() {
                layer.confirm('上传备份文件将覆盖现有数据，恢复前请确认备份文件来源可靠。是否继续？', {
                    icon: 3, title: '上传恢复', btn: ['继续', '取消']
                }, function(index) {
                    layer.close(index);
                    var input = document.createElement('input');
                    input.type = 'file';
                    input.accept = '.sql,.zip';
                    input.onchange = function() {
                        if (!input.files || !input.files.length) return;
                        uploadAndRecover(input.files[0]);
                    };
                    input.click();
                });
            }

            function uploadAndRecover(file) {
                var ext = (file.name.split('.').pop() || '').toLowerCase();
                if (ext !== 'sql' && ext !== 'zip') {
                    layer.msg('仅支持 .sql 或 .zip 格式的备份文件', {icon:2});
                    return;
                }

                var formData = new FormData();
                formData.append('file', file);

                var loadIdx = layer.load();
                $.ajax({
                    url: API + '/upload-recover',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(res) {
                        layer.close(loadIdx);
                        if (res.code === 0) { layer.msg(res.message, {icon:1}); table.reload('backupList'); }
                        else { layer.msg(res.message, {icon:2}); }
                    },
                    error: function() {
                        layer.close(loadIdx);
                        layer.msg('上传恢复失败，请检查文件大小或网络后重试', {icon:2});
                    }
                });
            }

            // 批量恢复列表中勾选的备份（按勾选顺序依次执行）
            function batchRecover() {
                var checkData = table.checkStatus('backupList').data;
                if (checkData.length === 0) { layer.msg('请先勾选要恢复的备份', {icon:3}); return; }
                var filenames = checkData.map(function(d) { return d.name; });
                layer.confirm('将依次恢复选中的 <b>' + filenames.length + '</b> 个备份，现有数据将被覆盖！是否继续？', {
                    icon: 3, title: '操作提示', btn: ['确定', '取消']
                }, function(index) {
                    layer.close(index);
                    var loadIdx = layer.msg('正在恢复中…… 0/' + filenames.length, { icon: 16, shade: 0.01, time: 0 });
                    var i = 0;
                    var failed = [];
                    var next = function() {
                        if (i >= filenames.length) {
                            layer.close(loadIdx);
                            if (failed.length === 0) { layer.msg('恢复成功，共恢复 ' + filenames.length + ' 个备份', {icon:1}); }
                            else { layer.msg('部分恢复失败：' + failed.join('、'), {icon:2}); }
                            return;
                        }
                        layer.close(loadIdx);
                        layer.msg('正在恢复中…… ' + (i + 1) + '/' + filenames.length + '（' + filenames[i] + '）', { icon: 16, shade: 0.01, time: 0 });
                        $.post(API + '/recover-backup', { table: tableName, filename: filenames[i], _token: '{{ csrf_token() }}' }, function(res) {
                            if (res.code !== 0) { failed.push(filenames[i]); }
                            i++;
                            next();
                        }, 'json').fail(function() {
                            failed.push(filenames[i]);
                            i++;
                            next();
                        });
                    };
                    next();
                });
            }

            function formatSize(bytes) {
                if (!bytes || bytes === 0) return '0 B';
                var kb = bytes / 1024, mb = kb / 1024, gb = mb / 1024;
                if (gb >= 1) return gb.toFixed(2) + ' GB';
                if (mb >= 1) return mb.toFixed(2) + ' MB';
                if (kb >= 1) return kb.toFixed(2) + ' KB';
                return bytes + ' B';
            }
        });
    </script>
</body>
</html>
