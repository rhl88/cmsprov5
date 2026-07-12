<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>商品编辑</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
    .image-upload-wrap { display: flex; align-items: flex-start; gap: 10px; }
    .image-upload-wrap .preview-img { width: 80px; height: 80px; object-fit: cover; border: 1px solid #e6e6e6; border-radius: 4px; display: none; }
    .image-upload-wrap .preview-img.active { display: block; }
    .image-upload-wrap .upload-btns { display: flex; flex-direction: column; gap: 6px; }
    .images-list { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 8px; }
    .images-list .img-item { position: relative; width: 80px; height: 80px; }
    .images-list .img-item img { width: 80px; height: 80px; object-fit: cover; border: 1px solid #e6e6e6; border-radius: 4px; }
    .images-list .img-item .remove-btn { position: absolute; top: -6px; right: -6px; width: 18px; height: 18px; background: #ff5722; color: #fff; border-radius: 50%; text-align: center; line-height: 18px; font-size: 12px; cursor: pointer; display: none; }
    .images-list .img-item:hover .remove-btn { display: block; }
    </style>
</head>
<body>
<div>
    <div class="layui-card">
        <div class="layui-card-body" style="padding:20px">
            <form class="layui-form" lay-filter="goodsForm">
                <input type="hidden" name="id" id="id">
                <div class="layui-form-item">
                    <label class="layui-form-label">分类</label>
                    <div class="layui-input-block">
                        <select name="category_id" id="category_id" lay-verify="required">
                            <option value="">请选择分类</option>
                        </select>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">名称</label>
                    <div class="layui-input-block">
                        <input type="text" name="name" lay-verify="required" placeholder="请输入商品名称" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">封面图</label>
                    <div class="layui-input-block">
                        <div class="image-upload-wrap">
                            <input type="hidden" name="cover" id="cover" value="">
                            <img id="coverPreview" class="preview-img" src="" alt="">
                            <div class="upload-btns">
                                <button type="button" class="layui-btn layui-btn-sm" id="chooseCoverBtn"><i class="layui-icon layui-icon-upload"></i> 选择图片</button>
                                <button type="button" class="layui-btn layui-btn-sm layui-btn-danger" id="removeCoverBtn" style="display:none"><i class="layui-icon layui-icon-delete"></i> 移除</button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">轮播图</label>
                    <div class="layui-input-block">
                        <div class="image-upload-wrap">
                            <button type="button" class="layui-btn layui-btn-sm" id="addImageBtn"><i class="layui-icon layui-icon-upload"></i> 添加图片</button>
                        </div>
                        <div class="images-list" id="imagesList"></div>
                        <input type="hidden" name="images" id="imagesInput" value="">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">详情</label>
                    <div class="layui-input-block">
                        <textarea name="description" placeholder="请输入商品详情" class="layui-textarea" style="height:120px"></textarea>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">商品类型</label>
                    <div class="layui-input-block">
                        <select name="goods_type" id="goods_type" lay-verify="required">
                            <option value="">请选择商品类型</option>
                            <option value="1">实物</option>
                            <option value="2">卡密</option>
                            <option value="3">文本</option>
                            <option value="4">链接</option>
                            <option value="5">纯虚拟</option>
                        </select>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">价格类型</label>
                    <div class="layui-input-block">
                        <select name="price_type" id="price_type" lay-verify="required">
                            <option value="">请选择价格类型</option>
                            <option value="1">纯积分</option>
                            <option value="2">积分+现金</option>
                            <option value="3">纯现金</option>
                        </select>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">积分价格</label>
                    <div class="layui-input-block">
                        <input type="number" name="points_price" value="0" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">现金价格</label>
                    <div class="layui-input-block">
                        <input type="number" name="cash_price" value="0" step="0.01" class="layui-input">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">库存</label>
                    <div class="layui-input-block">
                        <input type="number" name="stock" value="0" placeholder="0表示不限" class="layui-input">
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
    var imagesArr = []; // 轮播图数组

    // 打开附件选择器（在父级窗口弹出，避免被iframe限制）
    function openAttachmentPicker(title, callback) {
        parent.layer.open({
            type: 2,
            title: title,
            area: ['90%', '80%'],
            success: function(layero, idx) {
                parent.layer.full(idx);
            },
            content: '/admin/attachment?picker=1',
            end: function() {
                var selectedUrl = sessionStorage.getItem('selectedAttachmentUrl');
                if (selectedUrl) {
                    callback(selectedUrl);
                    sessionStorage.removeItem('selectedAttachmentUrl');
                }
            }
        });
    }

    // 封面图选择
    $('#chooseCoverBtn').on('click', function() {
        openAttachmentPicker('选择封面图', function(url) {
            $('#cover').val(url);
            $('#coverPreview').attr('src', url).addClass('active');
            $('#removeCoverBtn').show();
        });
    });

    // 封面图移除
    $('#removeCoverBtn').on('click', function() {
        $('#cover').val('');
        $('#coverPreview').attr('src', '').removeClass('active');
        $(this).hide();
    });

    // 轮播图添加
    $('#addImageBtn').on('click', function() {
        openAttachmentPicker('选择轮播图', function(url) {
            imagesArr.push(url);
            renderImages();
        });
    });

    // 渲染轮播图列表
    function renderImages() {
        var html = '';
        imagesArr.forEach(function(url, idx) {
            html += '<div class="img-item" data-idx="' + idx + '">';
            html += '<img src="' + url + '" alt="">';
            html += '<span class="remove-btn" data-idx="' + idx + '">&times;</span>';
            html += '</div>';
        });
        $('#imagesList').html(html);
        $('#imagesInput').val(JSON.stringify(imagesArr));
    }

    // 轮播图移除
    $(document).on('click', '.images-list .remove-btn', function() {
        var idx = parseInt($(this).data('idx'));
        imagesArr.splice(idx, 1);
        renderImages();
    });

    // 加载分类下拉
    $.get('/admin/cmspro/pointshop/api/categories/all', function(r) {
        if (r.code === 0 && r.data) {
            var html = '<option value="">请选择分类</option>';
            r.data.forEach(function(item) {
                html += '<option value="' + item.id + '">' + item.name + '</option>';
            });
            $('#category_id').html(html);

            // 编辑模式加载数据
            if (editId) {
                $.get('/admin/cmspro/pointshop/api/goods/' + editId, function(r) {
                    if (r.code === 0 && r.data) {
                        var d = r.data;
                        form.val('goodsForm', {
                            category_id: d.category_id,
                            name: d.name,
                            goods_type: d.goods_type,
                            price_type: d.price_type,
                            points_price: d.points_price,
                            cash_price: d.cash_price,
                            stock: d.stock,
                            sort: d.sort,
                            description: d.description || ''
                        });

                        // 封面图
                        if (d.cover) {
                            $('#cover').val(d.cover);
                            $('#coverPreview').attr('src', d.cover).addClass('active');
                            $('#removeCoverBtn').show();
                        }

                        // 轮播图
                        if (d.images && Array.isArray(d.images)) {
                            imagesArr = d.images;
                            renderImages();
                        }

                        form.render();
                    }
                });
            } else {
                form.render();
            }
        }
    });

    form.on('submit(submitForm)', function(d) {
        var url = editId ? '/admin/cmspro/pointshop/api/goods/' + editId : '/admin/cmspro/pointshop/api/goods';
        var method = editId ? 'PUT' : 'POST';

        // 组装提交数据
        var postData = d.field;
        postData.cover = $('#cover').val();
        postData.images = imagesArr;

        $.ajax({
            url: url,
            method: method,
            contentType: 'application/json',
            data: JSON.stringify(postData),
            success: function(r) {
                if (r.code === 0) {
                    layer.msg(r.message || '保存成功', { icon: 1 });
                    setTimeout(function() {
                        parent.layer.closeAll();
                        parent.layui.table.reload('goods-table');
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
