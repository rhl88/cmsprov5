<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>版块编辑</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div>
    <div class="layui-card">
        <div class="layui-card-body">
            <form class="layui-form" lay-filter="categoryForm">
                <input type="hidden" name="id" id="id">
                <div class="layui-form-item">
                    <label class="layui-form-label">父版块</label>
                    <div class="layui-input-block">
                        <select name="parent_id" lay-filter="parent_id">
                            <option value="0">无（顶级版块）</option>
                        </select>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">名称</label>
                    <div class="layui-input-block">
                        <input type="text" name="name" lay-verify="required" placeholder="请输入版块名称" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">Slug</label>
                    <div class="layui-input-block">
                        <input type="text" name="slug" id="slug" lay-verify="required" placeholder="请输入URL标识，如 tech-discussion" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">描述</label>
                    <div class="layui-input-block">
                        <textarea name="description" placeholder="请输入版块描述" class="layui-textarea"></textarea>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">图标</label>
                    <div class="layui-input-block">
                        <input type="text" name="icon" placeholder="FontAwesome 图标类名，如 fa-comments" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">排序</label>
                    <div class="layui-input-block">
                        <input type="number" name="sort" value="0" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">状态</label>
                    <div class="layui-input-block">
                        <input type="checkbox" name="status" lay-skin="switch" lay-text="启用|禁用" value="1" checked>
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
    var parentParam = (function() {
        var params = new URLSearchParams(window.location.search);
        return params.get('parent_id');
    })();

    // 加载父版块选项
    $.get('/admin/cmspro/forum/api/categories', { limit: 200 }, function(res) {
        if (res.code === 0 && res.data) {
            var $select = $('select[name="parent_id"]');

            // 递归遍历树形数据，提取所有版块作为选项
            function flattenItems(items, level) {
                level = level || 0;
                var prefix = level > 0 ? new Array(level * 2 + 1).join('\u00A0') : '';
                $.each(items, function(i, item) {
                    if (editId && item.id == editId) return true;
                    $select.append('<option value="' + item.id + '">' + prefix + (level > 0 ? '├ ' : '') + item.name + '</option>');
                    if (item.children) {
                        flattenItems(item.children, level + 1);
                    }
                });
            }
            flattenItems(res.data);
            form.render('select');

            // URL 传入 parent_id 时自动选中父版块
            if (parentParam) {
                $('select[name="parent_id"]').val(parentParam);
                form.render('select');
            }

            // 编辑模式：加载数据
            if (editId) {
                $.get('/admin/cmspro/forum/api/categories/' + editId, function(r) {
                    if (r.code === 0 && r.data) {
                        form.val('categoryForm', r.data);
                        $('#slug').attr('readonly', true).addClass('layui-disabled');
                        form.render();
                    }
                });
            }
        }
    });

    form.on('submit(submitForm)', function(d) {
        var url = editId ? '/admin/cmspro/forum/api/categories/' + editId : '/admin/cmspro/forum/api/categories';
        var method = editId ? 'PUT' : 'POST';
        var field = d.field;
        if (!field.status) field.status = '0';
        $.ajax({
            url: url,
            method: method,
            data: field,
            success: function(r) {
                if (r.code === 0) {
                    layer.msg(r.msg || '保存成功', { icon: 1 });
                    setTimeout(function() {
                        parent.layer.closeAll();
                        parent.layui.table.reload('category-table');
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
