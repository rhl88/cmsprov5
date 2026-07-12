<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>奖励配置编辑</title>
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
            <form class="layui-form" lay-filter="rewardForm">
                <input type="hidden" name="id" id="id">
                <div class="layui-form-item">
                    <label class="layui-form-label">连续天数</label>
                    <div class="layui-input-block">
                        <input type="number" name="day" lay-verify="required" placeholder="请输入连续签到天数" class="layui-input" min="1">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">奖励积分</label>
                    <div class="layui-input-block">
                        <input type="number" name="points" lay-verify="required" placeholder="请输入奖励积分" class="layui-input" min="0">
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
    var editId = new URLSearchParams(window.location.search).get('id');

    // 编辑模式加载数据
    if (editId) {
        $.get('/admin/cmspro/signin/api/rewards/' + editId, function(r) {
            if (r.code === 0 && r.data) {
                form.val('rewardForm', r.data);
                form.render();
            }
        });
    }

    // 提交表单
    form.on('submit(submitForm)', function(d) {
        // 处理 switch 未勾选时不传值的问题
        if (!d.field.status) d.field.status = '0';

        var url = editId ? '/admin/cmspro/signin/api/rewards/' + editId : '/admin/cmspro/signin/api/rewards';
        var method = editId ? 'PUT' : 'POST';

        $.ajax({
            url: url,
            method: method,
            data: d.field,
            success: function(r) {
                if (r.code === 0) {
                    layer.msg(r.message || '保存成功', { icon: 1 });
                    setTimeout(function() {
                        parent.layer.closeAll();
                        parent.layui.table.reload('reward-table');
                    }, 1000);
                } else {
                    layer.msg(r.message || '保存失败', { icon: 2 });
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
