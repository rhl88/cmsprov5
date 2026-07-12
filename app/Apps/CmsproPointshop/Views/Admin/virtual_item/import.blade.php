<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>批量导入虚拟内容</title>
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
            <form class="layui-form" lay-filter="importForm">
                <div class="layui-form-item">
                    <label class="layui-form-label">商品</label>
                    <div class="layui-input-block">
                        <select name="goods_id" id="goods_id" lay-verify="required" lay-search="">
                            <option value="">请搜索选择商品</option>
                        </select>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">类型</label>
                    <div class="layui-input-block">
                        <input type="text" name="type_text" id="type_text" readonly class="layui-input layui-disabled" placeholder="选择商品后自动填充">
                        <input type="hidden" name="item_type" id="item_type">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">内容</label>
                    <div class="layui-input-block">
                        <textarea name="content" id="content" lay-verify="required" placeholder="每行一条虚拟内容" class="layui-textarea" style="height:200px"></textarea>
                    </div>
                </div>
                <div class="layui-form-item" style="text-align:center;margin-top:20px">
                    <button type="button" class="layui-btn" lay-submit lay-filter="submitForm">导入</button>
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
    var typeMap = { 2: '卡密', 3: '文本', 4: '链接' };
    var goodsList = [];

    // 加载商品下拉（仅卡密/文本/链接类型）
    $.get('/admin/cmspro/pointshop/api/goods', { goods_type: '2,3,4', page_size: 999 }, function(r) {
        if (r.code === 0 && r.data) {
            var items = r.data.items || r.data || [];
            goodsList = items;
            var html = '<option value="">请选择商品</option>';
            items.forEach(function(item) {
                html += '<option value="' + item.id + '">' + item.name + '</option>';
            });
            $('#goods_id').html(html);
            form.render('select');
        }
    });

    // 选择商品后自动填充类型
    form.on('select(goods_id)', function(data) {
        var goodsId = data.value;
        var goods = goodsList.find(function(item) { return item.id == goodsId; });
        if (goods) {
            $('#item_type').val(goods.goods_type);
            $('#type_text').val(typeMap[goods.goods_type] || '-');
        } else {
            $('#item_type').val('');
            $('#type_text').val('');
        }
    });

    form.on('submit(submitForm)', function(d) {
        var lines = d.field.content.split('\n').filter(function(line) { return line.trim() !== ''; });
        if (lines.length === 0) {
            layer.msg('请输入至少一条虚拟内容', { icon: 2 });
            return false;
        }
        var loading = layer.load();
        $.ajax({
            url: '/admin/cmspro/pointshop/api/virtual-items/batch-import',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({
                goods_id: d.field.goods_id,
                item_type: parseInt($('#item_type').val()),
                contents: lines
            }),
            success: function(r) {
                layer.close(loading);
                if (r.code === 0) {
                    layer.msg(r.message || '导入成功', { icon: 1 });
                    setTimeout(function() {
                        parent.layer.closeAll();
                        parent.layui.table.reload('virtual-table');
                    }, 1000);
                } else {
                    layer.msg(r.message || '导入失败', { icon: 2 });
                }
            },
            error: function() {
                layer.close(loading);
                layer.msg('请求失败', { icon: 2 });
            }
        });
        return false;
    });
});
</script>
</body>
</html>
