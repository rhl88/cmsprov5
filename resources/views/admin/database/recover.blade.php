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
        layui.use(['table', 'form', 'jquery'], function() {
            var table = layui.table;
            var $ = layui.jquery;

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
                else if (obj.event === 'Delete') { batchDelete(); }
                else if (obj.event === 'refresh') { table.reload('backupList'); }
            });

            table.on('tool(backupList)', function(obj) {
                if (obj.event === 'Recover') { doRecover(obj.data.name); }
                else if (obj.event === 'Download') { downloadBackup(obj.data.name); }
                else if (obj.event === 'remove') { deleteBackup(obj.data.name); }
            });

            function doBackup() {
                var loadIdx = layer.load();
                $.post(API + '/backup', { table: tableName === 'All' ? '' : tableName, _token: '{{ csrf_token() }}' }, function(res) {
                    layer.close(loadIdx);
                    if (res.code === 0) { layer.msg(res.message, {icon:1}); setTimeout(function(){table.reload('backupList');}, 500); }
                    else { layer.msg(res.message, {icon:2}); }
                });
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
