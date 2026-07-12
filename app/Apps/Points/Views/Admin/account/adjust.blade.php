<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>积分调整</title>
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
            <form class="layui-form" lay-filter="adjustForm">
                <input type="hidden" name="user_id" id="user_id">
                <div class="layui-form-item">
                    <label class="layui-form-label">积分类型</label>
                    <div class="layui-input-block">
                        <select name="points_type_id" id="points_type_id" lay-verify="required">
                            <option value="">请选择积分类型</option>
                        </select>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">变动数量</label>
                    <div class="layui-input-block">
                        <input type="number" name="amount" lay-verify="required|number" placeholder="正数为增加，负数为扣减" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">描述</label>
                    <div class="layui-input-block">
                        <textarea name="description" placeholder="请输入调整原因" class="layui-textarea" style="height:120px"></textarea>
                    </div>
                </div>
                <div class="layui-form-item" style="text-align:center;margin-top:30px">
                    <button type="button" class="layui-btn" lay-submit lay-filter="submitForm">提交调整</button>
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
    var userId = new URLSearchParams(window.location.search).get('user_id');

    if (userId) {
        $('#user_id').val(userId);
    }

    $.get('/admin/points/api/types/all', function(r) {
        if (r.code === 0 && r.data) {
            var list = r.data || [];
            var h = '<option value="">请选择积分类型</option>';
            $.each(list, function(i, t) {
                h += '<option value="' + t.id + '">' + t.name + '(' + (t.unit || '') + ')</option>';
            });
            $('#points_type_id').html(h);
            form.render('select');
        }
    });

    form.on('submit(submitForm)', function(d) {
        var loadIdx = layer.load();
        $.ajax({
            url: '/admin/points/api/accounts/adjust',
            method: 'POST',
            data: d.field,
            dataType: 'json',
            success: function(r) {
                layer.close(loadIdx);
                if (r.code === 0) {
                    layer.msg(r.message || '调整成功', { icon: 1 });
                    setTimeout(function() {
                        parent.layer.closeAll();
                        parent.layui.table.reload('account-table');
                    }, 1000);
                } else {
                    layer.msg(r.message || '调整失败', { icon: 2 });
                }
            },
            error: function() {
                layer.close(loadIdx);
                layer.msg('请求失败', { icon: 2 });
            }
        });
        return false;
    });
});
</script>
</body>
</html>
