<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>版本管理</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div class="pear-container" style="padding:15px;">
    <div style="margin-bottom:15px;">
        <button class="layui-btn layui-btn-sm" id="btnAddVersion"><i class="fa fa-plus"></i> 提交新版本</button>
    </div>
    <table id="version-table" lay-filter="version-table"></table>
</div>

<script type="text/html" id="version-bar">
@verbatim
{{# if(d.status == 1){ }}
    <a class="layui-btn layui-btn-xs layui-btn-warm" lay-event="unpublish">取消发布</a>
{{# } else { }}
    <a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="publish">发布</a>
{{# } }}
    <a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="uploadPkg">上传包</a>
    <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="del">删除</a>
@endverbatim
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

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'jquery', 'layer'], function(){
    var table = layui.table,
        form = layui.form,
        $ = layui.jquery,
        layer = layui.layer;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    var appId = '{{ $appId }}';

    table.render({
        elem: '#version-table',
        url: '/market/developer/api/apps/' + appId + '/versions',
        page: false,
        cols: [[
            { title: 'ID', field: 'id', width: 70, align: 'center' },
            { title: '版本号', field: 'version', width: 120 },
            { title: '更新说明', field: 'changelog', minWidth: 200 },
            { title: 'PHP要求', field: 'php_require', width: 100, align: 'center' },
            { title: 'CmsPro要求', field: 'cmspro_require', width: 120, align: 'center' },
            { title: '包大小', field: 'package_size', width: 100, align: 'center', templet: function(d) {
                if (!d.package_size) return '-';
                if (d.package_size < 1024) return d.package_size + ' B';
                if (d.package_size < 1048576) return (d.package_size / 1024).toFixed(1) + ' KB';
                return (d.package_size / 1048576).toFixed(1) + ' MB';
            }},
            { title: '状态', field: 'status', width: 100, align: 'center', templet: '#version-status-tpl' },
            { title: '创建时间', field: 'create_time', width: 170 },
            { title: '操作', toolbar: '#version-bar', width: 220, align: 'center', fixed: 'right' }
        ]],
        parseData: function(res) {
            return { code: res.code === 0 ? 0 : 1, msg: res.message || '', data: res.data || [] };
        }
    });

    $('#btnAddVersion').on('click', function() {
        layer.open({
            type: 1,
            title: '提交新版本',
            area: ['500px', '420px'],
            content: '<div style="padding:20px;">'
                + '<form class="layui-form" lay-filter="versionForm">'
                + '<div class="layui-form-item"><label class="layui-form-label"><span style="color:red;">*</span> 版本号</label><div class="layui-input-block"><input type="text" name="version" lay-verify="required" lay-reqtext="请输入版本号" placeholder="如 1.1.0" class="layui-input" autocomplete="off"></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label">PHP要求</label><div class="layui-input-block"><input type="text" name="php_require" placeholder="如 >=8.3" class="layui-input" autocomplete="off" value=">=8.3"></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label">CmsPro要求</label><div class="layui-input-block"><input type="text" name="cmspro_require" placeholder="如 >=5.0.0" class="layui-input" autocomplete="off" value=">=5.0.0"></div></div>'
                + '<div class="layui-form-item"><label class="layui-form-label">更新说明</label><div class="layui-input-block"><textarea name="changelog" placeholder="请输入更新说明" class="layui-textarea" style="height:80px;"></textarea></div></div>'
                + '<div class="layui-form-item" style="text-align:center;"><button type="button" class="layui-btn" id="btnSaveVersion" lay-submit lay-filter="btnSaveVersion">保存</button></div>'
                + '</form></div>',
            success: function(layero) {
                form.render();
                form.on('submit(btnSaveVersion)', function(data) {
                    data.field.app_id = appId;
                    $.ajax({ url: '/market/developer/api/versions', type: 'POST', contentType: 'application/json', data: JSON.stringify(data.field),
                        success: function(res) {
                            if (res.code === 0) { layer.msg('创建成功', {icon:1}, function(){ layer.closeAll(); table.reload('version-table'); }); }
                            else { layer.msg(res.message, {icon:2}); }
                        },
                        error: function() { layer.msg('请求失败', {icon:2}); }
                    });
                    return false;
                });
            }
        });
    });

    table.on('tool(version-table)', function(obj) {
        if (obj.event === 'publish') {
            layer.confirm('确定发布版本 v' + obj.data.version + '？', {icon:3}, function(idx) {
                layer.close(idx);
                $.ajax({ url: '/market/developer/api/versions/' + obj.data.id + '/publish', type: 'PUT', dataType:'json',
                    success: function(res) {
                        if (res.code === 0) { layer.msg('发布成功', {icon:1}, function(){ table.reload('version-table'); }); }
                        else { layer.msg(res.message, {icon:2}); }
                    },
                    error: function() { layer.msg('请求失败', {icon:2}); }
                });
            });
        } else if (obj.event === 'unpublish') {
            layer.confirm('确定取消发布版本 v' + obj.data.version + '？', {icon:3}, function(idx) {
                layer.close(idx);
                $.ajax({ url: '/market/developer/api/versions/' + obj.data.id + '/unpublish', type: 'PUT', dataType:'json',
                    success: function(res) {
                        if (res.code === 0) { layer.msg('已取消发布', {icon:1}, function(){ table.reload('version-table'); }); }
                        else { layer.msg(res.message, {icon:2}); }
                    },
                    error: function() { layer.msg('请求失败', {icon:2}); }
                });
            });
        } else if (obj.event === 'uploadPkg') {
            layer.open({
                type: 1,
                title: '上传版本包 - v' + obj.data.version,
                area: ['450px', '250px'],
                content: '<div style="padding:20px;text-align:center;">'
                    + '<input type="file" id="versionPackage" accept=".zip" style="display:none;">'
                    + '<button class="layui-btn" id="btnSelectVerPkg"><i class="fa fa-upload"></i> 选择ZIP文件</button>'
                    + '<div id="verPkgInfo" style="margin-top:10px;display:none;"></div>'
                    + '<div style="margin-top:15px;"><button class="layui-btn layui-btn-disabled" id="btnUploadVerPkg" disabled>上传</button></div>'
                    + '</div>',
                success: function(layero) {
                    var selectedFile = null;
                    layero.find('#btnSelectVerPkg').on('click', function() { layero.find('#versionPackage').click(); });
                    layero.find('#versionPackage').on('change', function() {
                        if (this.files.length) {
                            selectedFile = this.files[0];
                            layero.find('#verPkgInfo').text(selectedFile.name + ' (' + (selectedFile.size/1024).toFixed(1) + ' KB)').show();
                            layero.find('#btnUploadVerPkg').prop('disabled', false).removeClass('layui-btn-disabled');
                        }
                    });
                    layero.find('#btnUploadVerPkg').on('click', function() {
                        if (!selectedFile) return;
                        var formData = new FormData();
                        formData.append('package', selectedFile);
                        var loadIdx = layer.load(2);
                        $.ajax({ url:'/market/developer/api/versions/'+obj.data.id+'/upload-package', type:'POST', data:formData, processData:false, contentType:false,
                            success: function(res) { layer.close(loadIdx); if(res.code===0){layer.msg('上传成功',{icon:1},function(){layer.closeAll();table.reload('version-table');});}else{layer.msg(res.message,{icon:2});} },
                            error: function() { layer.close(loadIdx); layer.msg('上传失败', {icon:2}); }
                        });
                    });
                }
            });
        } else if (obj.event === 'del') {
            layer.confirm('确定删除此版本？', {icon:3}, function(idx) {
                layer.close(idx);
                $.ajax({ url: '/market/developer/api/versions/' + obj.data.id, type: 'DELETE', dataType:'json',
                    success: function(res) {
                        if (res.code === 0) { layer.msg('删除成功', {icon:1}, function(){ table.reload('version-table'); }); }
                        else { layer.msg(res.message, {icon:2}); }
                    },
                    error: function() { layer.msg('请求失败', {icon:2}); }
                });
            });
        }
    });
});
</script>
</body>
</html>
