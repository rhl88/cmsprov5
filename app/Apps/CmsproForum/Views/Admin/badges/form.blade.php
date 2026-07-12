<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>勋章编辑</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div>
    <div class="layui-card">
        <div class="layui-card-body" style="padding:20px">
            <form class="layui-form" lay-filter="badgeForm">
                <input type="hidden" name="id" id="id">
                <div class="layui-form-item">
                    <label class="layui-form-label">名称</label>
                    <div class="layui-input-block">
                        <input type="text" name="name" lay-verify="required" placeholder="请输入勋章名称" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">描述</label>
                    <div class="layui-input-block">
                        <textarea name="description" placeholder="请输入勋章描述" class="layui-textarea"></textarea>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">图标</label>
                    <div class="layui-input-block">
                        <input type="text" name="icon" placeholder="FontAwesome 图标类名，如 fa-trophy" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">类型</label>
                    <div class="layui-input-block">
                        <select name="type" lay-filter="badge-type">
                            <option value="auto">自动颁发</option>
                            <option value="manual">手动颁发</option>
                        </select>
                    </div>
                </div>
                <div class="layui-form-item" id="condition-group">
                    <label class="layui-form-label">条件</label>
                    <div class="layui-input-block">
                        <select name="condition_type" id="condition-type">
                            <option value="">无</option>
                            <option value="topic_count">发帖数</option>
                            <option value="reply_count">回复数</option>
                            <option value="like_received">获赞数</option>
                            <option value="days_active">活跃天数</option>
                        </select>
                    </div>
                </div>
                <div class="layui-form-item" id="condition-value-group" style="display:none">
                    <label class="layui-form-label">条件值</label>
                    <div class="layui-input-block">
                        <input type="number" name="condition_value" placeholder="达到该数值时自动颁发" class="layui-input">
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

    // 类型切换：自动颁发时显示条件字段
    form.on('select(badge-type)', function(data) {
        if (data.value === 'auto') {
            $('#condition-group').show();
            toggleConditionValue();
        } else {
            $('#condition-group').hide();
            $('#condition-value-group').hide();
        }
    });

    $('#condition-type').on('change', function() {
        toggleConditionValue();
    });

    function toggleConditionValue() {
        if ($('#condition-type').val()) {
            $('#condition-value-group').show();
        } else {
            $('#condition-value-group').hide();
        }
    }

    if (editId) {
        $.get('/admin/cmspro/forum/api/badges/' + editId, function(r) {
            if (r.code === 0 && r.data) {
                form.val('badgeForm', r.data);
                if (r.data.type === 'auto') {
                    $('#condition-group').show();
                    if (r.data.condition_type) {
                        $('#condition-value-group').show();
                    }
                } else {
                    $('#condition-group').hide();
                    $('#condition-value-group').hide();
                }
                form.render();
            }
        });
    }

    form.on('submit(submitForm)', function(d) {
        var url = editId ? '/admin/cmspro/forum/api/badges/' + editId : '/admin/cmspro/forum/api/badges';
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
                        parent.layui.table.reload('badge-table');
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
