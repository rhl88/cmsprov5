<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>应用表单</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .screenshot-list { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 8px; }
        .screenshot-item { position: relative; width: 120px; height: 80px; border: 1px solid #e6e6e6; border-radius: 4px; overflow: hidden; background: #fafafa; }
        .screenshot-item img { width: 100%; height: 100%; object-fit: cover; cursor: pointer; }
        .screenshot-item .screenshot-remove { position: absolute; top: 2px; right: 2px; width: 20px; height: 20px; background: rgba(0,0,0,0.5); color: #fff; border-radius: 50%; font-size: 12px; line-height: 20px; text-align: center; cursor: pointer; display: none; }
        .screenshot-item:hover .screenshot-remove { display: block; }
        .screenshot-add { width: 120px; height: 80px; border: 2px dashed #d9d9d9; border-radius: 4px; display: flex; flex-direction: column; align-items: center; justify-content: center; cursor: pointer; transition: border-color 0.3s; background: #fafafa; }
        .screenshot-add:hover { border-color: #16b777; background: #f6fff9; }
        .screenshot-add i { font-size: 22px; color: #bfbfbf; }
        .screenshot-add span { font-size: 11px; color: #999; margin-top: 4px; }
    </style>
</head>
<body>
<div class="pear-container" style="padding:15px;">
    <form class="layui-form" lay-filter="appForm">
        <input type="hidden" name="id" id="appId">
        <div class="layui-form-item">
            <label class="layui-form-label"><span style="color:red;">*</span> 应用ID</label>
            <div class="layui-input-block">
                <input type="text" name="app_id" id="fieldAppId" lay-verify="required" lay-reqtext="请输入应用ID" placeholder="小写字母开头，仅允许小写字母、数字、下划线" class="layui-input" autocomplete="off">
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label"><span style="color:red;">*</span> 应用名称</label>
            <div class="layui-input-block">
                <input type="text" name="name" lay-verify="required" lay-reqtext="请输入应用名称" placeholder="请输入应用名称" class="layui-input" autocomplete="off">
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">分类</label>
            <div class="layui-input-block">
                <select name="category_id" id="fieldCategory">
                    <option value="">请选择分类</option>
                </select>
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">描述</label>
            <div class="layui-input-block">
                <textarea name="description" placeholder="请输入应用描述" class="layui-textarea" style="height:80px;"></textarea>
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">作者</label>
            <div class="layui-input-block">
                <input type="text" name="author" placeholder="请输入作者" class="layui-input" autocomplete="off">
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">作者主页</label>
            <div class="layui-input-block">
                <input type="text" name="author_url" placeholder="请输入作者主页URL" class="layui-input" autocomplete="off">
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">图标</label>
            <div class="layui-input-block">
                <div id="iconUploadArea" style="display:flex;align-items:flex-start;gap:12px;">
                    <div style="width:64px;height:64px;border:1px dashed #d9d9d9;border-radius:4px;display:flex;align-items:center;justify-content:center;cursor:pointer;overflow:hidden;background:#fafafa;flex-shrink:0;" id="iconPreviewBox">
                        <i class="fa fa-plus" style="font-size:20px;color:#c0c0c0;" id="iconPlaceholder"></i>
                        <img src="" alt="" id="iconPreviewImg" style="width:100%;height:100%;object-fit:cover;display:none;">
                        <input type="file" accept="image/*" id="iconFileInput" style="position:absolute;top:0;left:0;width:100%;height:100%;opacity:0;cursor:pointer;display:none;">
                    </div>
                    <div style="flex:1;">
                        <input type="text" name="icon" id="fieldIcon" placeholder="图标路径或上传图标" class="layui-input" autocomplete="off" style="margin-bottom:6px;">
                        <div style="font-size:12px;color:#999;">支持 jpg/png/gif/webp，建议 64x64 像素以内</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">应用截图</label>
            <div class="layui-input-block">
                <div class="screenshot-list" id="screenshotList">
                    <div class="screenshot-add" id="screenshotAddBtn">
                        <i class="fa fa-plus"></i>
                        <span>添加截图</span>
                    </div>
                </div>
                <input type="file" id="screenshotFileInput" accept="image/jpg,image/jpeg,image/png,image/gif,image/webp" multiple style="display:none;">
                <div style="font-size:12px;color:#999;margin-top:6px;">支持 jpg/png/gif/webp，单张不超过 5MB，最多 20 张</div>
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">PHP要求</label>
            <div class="layui-input-block">
                <input type="text" name="php_require" value=">=8.3" placeholder="如 >=8.3" class="layui-input" autocomplete="off">
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">CmsPro要求</label>
            <div class="layui-input-block">
                <input type="text" name="cmspro_require" value=">=5.0.0" placeholder="如 >=5.0.0" class="layui-input" autocomplete="off">
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">价格</label>
            <div class="layui-input-block">
                <div style="display:flex;align-items:center;gap:10px;">
                    <input type="checkbox" name="is_free" lay-skin="switch" lay-text="免费|付费" lay-filter="isFree" value="1" checked>
                    <input type="number" name="price" id="fieldPrice" placeholder="0.00" class="layui-input" style="width:150px;" disabled min="0" step="0.01" autocomplete="off">
                    <span style="color:#999;font-size:12px;">元</span>
                </div>
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">分成比例</label>
            <div class="layui-input-block">
                <input type="number" name="platform_rate" step="0.01" min="0" max="100" placeholder="留空使用全局默认比例" class="layui-input" value="{{ old('platform_rate', $app->platform_rate ?? '') }}">
                <div class="layui-form-mid layui-word-aux">平台分成比例（%），留空使用全局默认</div>
            </div>
        </div>
        <div class="layui-form-item">
            <label class="layui-form-label">推荐</label>
            <div class="layui-input-block">
                <input type="checkbox" name="is_featured" lay-skin="switch" lay-text="是|否" value="1">
            </div>
        </div>
        <div class="layui-form-item" style="text-align:center;padding-top:10px;">
            <button type="button" class="layui-btn" id="btnSubmit" lay-submit lay-filter="btnSubmit" style="width:160px;">保存</button>
            <button type="reset" class="layui-btn layui-btn-primary">重置</button>
        </div>
    </form>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'jquery', 'layer'], function(){
    var form = layui.form,
        $ = layui.jquery,
        layer = layui.layer;

    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    var $iconPreviewBox = $('#iconPreviewBox');
    var $iconPlaceholder = $('#iconPlaceholder');
    var $iconPreviewImg = $('#iconPreviewImg');
    var $iconFileInput = $('#iconFileInput');
    var $fieldIcon = $('#fieldIcon');

    function showIconPreview(url) {
        if (url) {
            $iconPreviewImg.attr('src', url).show();
            $iconPlaceholder.hide();
            $iconPreviewBox.css({ 'borderStyle': 'solid', 'borderColor': '#16b777' });
        } else {
            $iconPreviewImg.hide().attr('src', '');
            $iconPlaceholder.show();
            $iconPreviewBox.css({ 'borderStyle': 'dashed', 'borderColor': '#d9d9d9' });
        }
    }

    $iconPreviewBox.on('click', function(e) {
        if ($(e.target).is('img, #iconFileInput')) return;
        $iconFileInput.trigger('click');
    });
    $iconFileInput.on('change', function() {
        var file = this.files[0];
        if (!file) return;
        var validExts = ['jpg','jpeg','png','gif','webp'];
        var ext = file.name.split('.').pop().toLowerCase();
        if (validExts.indexOf(ext) === -1) { layer.msg('不支持的图片格式', {icon:5}); this.value=''; return; }
        if (file.size > 5120 * 1024) { layer.msg('图片不能超过 5MB', {icon:5}); this.value=''; return; }

        var formData = new FormData();
        formData.append('files[]', file);
        formData.append('_token', '{{ csrf_token() }}');

        var loadIdx = layer.load(1, { shade: [0.1, '#fff'] });
        $.ajax({
            url: '/api/admin/attachments/upload',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(res) {
                layer.close(loadIdx);
                if (res.code === 0 && res.data.success && res.data.success.length > 0) {
                    var url = res.data.success[0].url;
                    $fieldIcon.val(url);
                    showIconPreview(url);
                    layer.msg('上传成功', {icon:1});
                } else {
                    layer.msg(res.message || '上传失败', {icon:2});
                }
            },
            error: function() {
                layer.close(loadIdx);
                layer.msg('上传请求失败', {icon:2});
            }
        });
        this.value = '';
    });

    $iconPreviewImg.on('click', function(e) {
        e.stopPropagation();
        layer.open({ type: 1, title: '图标预览', area: ['auto', 'auto'], content: '<div style="padding:15px;"><img src="'+$(this).attr('src')+'" style="max-width:300px;max-height:300px;"></div>' });
    });

    $fieldIcon.on('input', function() {
        showIconPreview($(this).val().trim());
    });

    // 应用截图批量上传
    var screenshotUrls = [];
    var $screenshotList = $('#screenshotList');
    var $screenshotAddBtn = $('#screenshotAddBtn');
    var $screenshotFileInput = $('#screenshotFileInput');

    function renderScreenshots() {
        $screenshotList.find('.screenshot-item').remove();
        screenshotUrls.forEach(function(url, idx) {
            var $item = $('<div class="screenshot-item"></div>');
            $item.append('<img src="'+url+'" onclick="layer.open({type:1,title:\'截图预览\',area:[\'auto\',\'auto\'],content:\'<div style=padding:15px;><img src='+url+' style=max-width:500px;max-height:400px;></div>\'});">');
            $item.append('<div class="screenshot-remove" data-idx="'+idx+'">&times;</div>');
            $screenshotAddBtn.before($item);
        });
        if (screenshotUrls.length >= 20) {
            $screenshotAddBtn.hide();
        } else {
            $screenshotAddBtn.show();
        }
    }

    $screenshotAddBtn.on('click', function() {
        $screenshotFileInput.trigger('click');
    });

    $screenshotFileInput.on('change', function() {
        var files = this.files;
        if (!files || files.length === 0) return;
        var remaining = 20 - screenshotUrls.length;
        if (remaining <= 0) { layer.msg('最多上传20张截图', {icon:5}); this.value=''; return; }
        var uploadCount = Math.min(files.length, remaining);
        var uploaded = 0;
        var loadIdx = layer.load(1, { shade: [0.1, '#fff'] });

        for (var i = 0; i < uploadCount; i++) {
            (function(file) {
                var validExts = ['jpg','jpeg','png','gif','webp'];
                var ext = file.name.split('.').pop().toLowerCase();
                if (validExts.indexOf(ext) === -1) { uploaded++; checkDone(); return; }
                if (file.size > 5120 * 1024) { layer.msg(file.name + ' 超过5MB', {icon:5}); uploaded++; checkDone(); return; }

                var formData = new FormData();
                formData.append('files[]', file);
                formData.append('_token', '{{ csrf_token() }}');

                $.ajax({
                    url: '/api/admin/attachments/upload',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(res) {
                        if (res.code === 0 && res.data.success && res.data.success.length > 0) {
                            screenshotUrls.push(res.data.success[0].url);
                        }
                        uploaded++;
                        checkDone();
                    },
                    error: function() { uploaded++; checkDone(); }
                });
            })(files[i]);
        }

        function checkDone() {
            if (uploaded >= uploadCount) {
                layer.close(loadIdx);
                renderScreenshots();
            }
        }
        this.value = '';
    });

    $screenshotList.on('click', '.screenshot-remove', function() {
        var idx = parseInt($(this).data('idx'));
        screenshotUrls.splice(idx, 1);
        renderScreenshots();
    });

    var editId = null;
    var params = new URLSearchParams(window.location.search);
    if (params.get('id')) {
        editId = params.get('id');
    }

    var catReq = $.get('/admin/appstore/api/categories', function(res) {
        if (res.code === 0) {
            (res.data || []).forEach(function(c) {
                $('#fieldCategory').append('<option value="'+c.id+'">'+c.name+'</option>');
            });
            form.render('select');
        }
    });

    if (editId) {
        var appReq = $.get('/admin/appstore/api/apps/' + editId);
        $.when(catReq, appReq).done(function(catRes, appRes) {
            var res = appRes[0];
            if (res.code === 0 && res.data) {
                var app = res.data;
                form.val('appForm', {
                    app_id: app.app_id,
                    name: app.name,
                    description: app.description,
                    author: app.author,
                    author_url: app.author_url,
                    icon: app.icon,
                    cmspro_require: app.cmspro_require || '',
                    php_require: app.php_require || '',
                    price: app.price || 'free',
                    platform_rate: app.platform_rate !== null && app.platform_rate !== '' ? app.platform_rate : '',
                    is_featured: app.is_featured == 1,
                    category_id: app.category_id
                });
                if (app.price > 0) {
                    form.val('appForm', { is_free: false });
                    $('#fieldPrice').prop('disabled', false).val(app.price);
                }
                $('#fieldAppId').prop('disabled', true);
                showIconPreview(app.icon || '');
                // 回显已有截图
                if (app.screenshots && app.screenshots.length > 0) {
                    screenshotUrls = app.screenshots.slice();
                    renderScreenshots();
                }
                form.render();
            }
        });
    }

    form.on('switch(isFree)', function(obj) {
        var priceInput = $('#fieldPrice');
        if (obj.elem.checked) {
            priceInput.val('').prop('disabled', true);
        } else {
            priceInput.prop('disabled', false).focus();
        }
    });

    form.on('submit(btnSubmit)', function(data) {
        var postData = data.field;
        postData.is_featured = postData.is_featured ? 1 : 0;
        if (postData.is_free) {
            postData.price = 0;
        }
        delete postData.is_free;
        // 附加截图数据
        postData.screenshots = screenshotUrls;

        if (editId) {
            $.ajax({ url: '/admin/appstore/api/apps/' + editId, type: 'PUT', contentType: 'application/json', data: JSON.stringify(postData),
                success: function(res) {
                    if (res.code === 0) { layer.msg('更新成功', {icon:1}, function(){ parent.layer.closeAll(); parent.layui.table.reload('app-table'); }); }
                    else { layer.msg(res.message, {icon:2}); }
                },
                error: function() { layer.msg('请求失败', {icon:2}); }
            });
        } else {
            $.ajax({ url: '/admin/appstore/api/apps', type: 'POST', contentType: 'application/json', data: JSON.stringify(postData),
                success: function(res) {
                    if (res.code === 0) { layer.msg('创建成功', {icon:1}, function(){ parent.layer.closeAll(); parent.layui.table.reload('app-table'); }); }
                    else { layer.msg(res.message, {icon:2}); }
                },
                error: function() { layer.msg('请求失败', {icon:2}); }
            });
        }
        return false;
    });
});
</script>
</body>
</html>
