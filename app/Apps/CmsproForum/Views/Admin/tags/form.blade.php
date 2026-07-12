<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>标签编辑</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-body" style="padding:20px">
            <form class="layui-form" lay-filter="tagForm">
                <input type="hidden" name="id" id="id">
                <div class="layui-form-item">
                    <label class="layui-form-label">名称</label>
                    <div class="layui-input-block">
                        <input type="text" name="name" lay-verify="required" placeholder="请输入标签名称" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">Slug</label>
                    <div class="layui-input-block">
                        <input type="text" name="slug" id="slug" lay-verify="required" placeholder="请输入URL标识，如 javascript" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item" style="text-align:center;margin-top:30px">
                    <button type="button" class="layui-btn" lay-submit lay-filter="submitForm">保存</button>
                    <button type="reset" class="layui-btn layui-btn-primary">重置</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'layer', 'jquery'], function() {
    var $ = layui.jquery;
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    var form = layui.form;
    var layer = layui.layer;
    var editId = (function() { var m = window.location.pathname.match(/\/(\d+)\/edit$/); return m ? m[1] : null; })();

    if (editId) {
        $.get('/admin/cmspro/forum/api/tags/' + editId, function(r) {
            if (r.code === 0 && r.data) {
                form.val('tagForm', r.data);
                $('#slug').attr('readonly', true).addClass('layui-disabled');
                form.render();
            }
        });
    }

    form.on('submit(submitForm)', function(d) {
        var url = editId ? '/admin/cmspro/forum/api/tags/' + editId : '/admin/cmspro/forum/api/tags';
        var method = editId ? 'PUT' : 'POST';
        $.ajax({
            url: url,
            method: method,
            data: d.field,
            success: function(r) {
                if (r.code === 0) {
                    layer.msg(r.msg || '保存成功', { icon: 1 });
                    setTimeout(function() {
                        parent.layer.closeAll();
                        parent.layui.table.reload('tag-table');
                    }, 1000);
                } else {
                    layer.msg(r.msg || '保存失败', { icon: 2 });
                }
            },
            error: function() {
                layer.msg('请求失败', { icon: 2 });
            }
        });
        return false;
    });
});
</script>
</body>
</html>
