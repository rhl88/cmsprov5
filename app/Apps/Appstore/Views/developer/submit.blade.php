<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>提交应用</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .submit-container { max-width: 800px; margin: 0 auto; padding: 20px; }
        .section-card { background: #fff; border-radius: 6px; box-shadow: 0 1px 4px rgba(0,0,0,0.08); margin-bottom: 16px; }
        .section-card .section-header { padding: 14px 20px; border-bottom: 1px solid #f0f0f0; font-size: 15px; font-weight: 600; color: #333; display: flex; align-items: center; gap: 8px; }
        .section-card .section-header i { color: #667eea; }
        .section-card .section-body { padding: 20px; }
        .section-card .layui-form-item { margin-bottom: 16px; }
        .upload-zone { border: 2px dashed #d9d9d9; border-radius: 6px; padding: 40px 20px; text-align: center; cursor: pointer; transition: border-color 0.3s; background: #fafafa; }
        .upload-zone:hover, .upload-zone.drag-over { border-color: #667eea; background: #f0f0ff; }
        .upload-zone i { font-size: 40px; color: #bfbfbf; display: block; margin-bottom: 10px; }
        .upload-zone .upload-text { font-size: 14px; color: #666; }
        .upload-zone .upload-hint { font-size: 12px; color: #999; margin-top: 6px; }
        .upload-zone .file-name { font-size: 14px; color: #52c41a; margin-top: 10px; display: none; }
        .price-group { display: flex; align-items: center; gap: 12px; }
        .price-group .price-input { display: none; }
        .price-group .price-input.show { display: inline-block; }
        .btn-submit-wrap { text-align: center; padding: 20px; }
        .btn-submit-wrap .layui-btn { min-width: 180px; height: 42px; line-height: 42px; font-size: 15px; }
        .screenshot-list { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 8px; }
        .screenshot-item { position: relative; width: 120px; height: 80px; border: 1px solid #e6e6e6; border-radius: 4px; overflow: hidden; background: #fafafa; }
        .screenshot-item img { width: 100%; height: 100%; object-fit: cover; cursor: pointer; }
        .screenshot-item .screenshot-remove { position: absolute; top: 2px; right: 2px; width: 20px; height: 20px; background: rgba(0,0,0,0.5); color: #fff; border-radius: 50%; font-size: 12px; line-height: 20px; text-align: center; cursor: pointer; display: none; }
        .screenshot-item:hover .screenshot-remove { display: block; }
        .screenshot-add { width: 120px; height: 80px; border: 2px dashed #d9d9d9; border-radius: 4px; display: flex; flex-direction: column; align-items: center; justify-content: center; cursor: pointer; transition: border-color 0.3s; background: #fafafa; }
        .screenshot-add:hover { border-color: #667eea; background: #f0f0ff; }
        .screenshot-add i { font-size: 22px; color: #bfbfbf; }
        .screenshot-add span { font-size: 11px; color: #999; margin-top: 4px; }
    </style>
</head>
<body>
<div class="submit-container">
    <form class="layui-form" lay-filter="submitForm" id="submitForm">
        <div class="section-card">
            <div class="section-header"><i class="fa fa-info-circle"></i> 基本信息</div>
            <div class="section-body">
                <div class="layui-form-item">
                    <label class="layui-form-label"><span style="color:red;">*</span> 应用ID</label>
                    <div class="layui-input-block">
                        <div style="display:flex;align-items:center;gap:0;">
                            <span id="appIdPrefix" style="background:#f2f2f2;padding:0 12px;height:38px;line-height:38px;border:1px solid #e6e6e6;border-right:none;border-radius:2px 0 0 2px;color:#666;font-size:14px;white-space:nowrap;"></span>
                            <input type="text" name="app_name" id="fieldAppName" lay-verify="required" lay-reqtext="请输入应用标识" placeholder="小写字母开头，如 blog" class="layui-input" autocomplete="off" style="border-radius:0 2px 2px 0;">
                        </div>
                        <input type="hidden" name="app_id" id="fieldAppId">
                        <div style="font-size:12px;color:#999;margin-top:4px;">完整应用ID：<span id="appIdPreview" style="color:#667eea;"></span></div>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label"><span style="color:red;">*</span> 应用名称</label>
                    <div class="layui-input-block">
                        <input type="text" name="name" lay-verify="required" lay-reqtext="请输入应用名称" placeholder="请输入应用名称" class="layui-input" autocomplete="off">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label"><span style="color:red;">*</span> 分类</label>
                    <div class="layui-input-block">
                        <select name="category_id" id="fieldCategory" lay-verify="required" lay-reqtext="请选择分类">
                            <option value="">请选择分类</option>
                        </select>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label"><span style="color:red;">*</span> 描述</label>
                    <div class="layui-input-block">
                        <textarea name="description" lay-verify="required" lay-reqtext="请输入应用描述" placeholder="请输入应用描述" class="layui-textarea" style="height:100px;"></textarea>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">作者</label>
                    <div class="layui-input-block">
                        <input type="text" name="author" placeholder="请输入作者名称" class="layui-input" autocomplete="off">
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
            </div>
        </div>

        <div class="section-card">
            <div class="section-header"><i class="fa fa-code-fork"></i> 版本信息</div>
            <div class="section-body">
                <div class="layui-form-item">
                    <label class="layui-form-label"><span style="color:red;">*</span> 版本号</label>
                    <div class="layui-input-block">
                        <input type="text" name="version" lay-verify="required" lay-reqtext="请输入版本号" placeholder="如 1.0.0" class="layui-input" autocomplete="off" value="1.0.0">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label"><span style="color:red;">*</span> 更新说明</label>
                    <div class="layui-input-block">
                        <textarea name="changelog" lay-verify="required" lay-reqtext="请输入更新说明" placeholder="请输入此版本的更新说明" class="layui-textarea" style="height:80px;"></textarea>
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">PHP要求</label>
                    <div class="layui-input-block">
                        <input type="text" name="php_require" placeholder="如 >=8.3" class="layui-input" autocomplete="off" value=">=8.3">
                    </div>
                </div>
                <div class="layui-form-item">
                    <label class="layui-form-label">CmsPro要求</label>
                    <div class="layui-input-block">
                        <input type="text" name="cmspro_require" placeholder="如 >=5.0.0" class="layui-input" autocomplete="off" value=">=5.0.0">
                    </div>
                </div>
            </div>
        </div>

        <div class="section-card">
            <div class="section-header"><i class="fa fa-money"></i> 价格设置</div>
            <div class="section-body">
                <div class="layui-form-item">
                    <label class="layui-form-label">免费</label>
                    <div class="layui-input-block">
                        <div class="price-group">
                            <input type="checkbox" name="is_free" lay-skin="switch" lay-text="免费|付费" lay-filter="isFreeSwitch" value="1" checked>
                            <div class="price-input" id="priceInputWrap">
                                <input type="text" name="price" id="fieldPrice" placeholder="请输入价格，如 99.00" class="layui-input" style="width:200px;" autocomplete="off">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="section-card">
            <div class="section-header"><i class="fa fa-upload"></i> 应用包上传</div>
            <div class="section-body">
                <div class="layui-form-item">
                    <label class="layui-form-label"><span style="color:red;">*</span> 应用包</label>
                    <div class="layui-input-block">
                        <div class="upload-zone" id="uploadZone">
                            <i class="fa fa-cloud-upload"></i>
                            <div class="upload-text">将ZIP文件拖拽到此处，或点击选择文件</div>
                            <div class="upload-hint">仅支持 .zip 格式，最大 50MB</div>
                            <div class="file-name" id="fileName"></div>
                        </div>
                        <input type="file" id="fileInput" name="package" accept=".zip" style="display:none;">
                    </div>
                </div>
            </div>
        </div>

        <div class="btn-submit-wrap">
            <button type="button" class="layui-btn" lay-submit lay-filter="btnSubmit"><i class="fa fa-paper-plane"></i> 提交应用</button>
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

    var developerSlug = '{{ strtolower($developer->username ?? "") }}';
    var $appIdPrefix = $('#appIdPrefix');
    var $fieldAppName = $('#fieldAppName');
    var $fieldAppId = $('#fieldAppId');
    var $appIdPreview = $('#appIdPreview');

    if (developerSlug) {
        $appIdPrefix.text(developerSlug + '.');
    }

    $fieldAppName.on('input', function() {
        var appName = $(this).val().trim();
        var fullAppId = developerSlug ? developerSlug + '.' + appName : appName;
        $fieldAppId.val(fullAppId);
        $appIdPreview.text(fullAppId);
    });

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
            url: '/market/developer/api/upload-avatar',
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
                    url: '/market/developer/api/upload-avatar',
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

    $.get('/market/developer/api/categories', function(res){
        if(res.code === 0){
            (res.data || []).forEach(function(c){
                $('#fieldCategory').append('<option value="'+c.id+'">'+c.name+'</option>');
            });
            form.render('select');
        }
    });

    $.get('/market/developer/api/apps', function(res){
        if(res.code === 0 && res.data && res.data.developer){
            var dev = res.data.developer;
            if(dev.company && !$('input[name="author"]').val()){
                $('input[name="author"]').val(dev.company);
            }
            if(dev.url && !$('input[name="author_url"]').val()){
                $('input[name="author_url"]').val(dev.url);
            }
        }
    });

    var isFree = true;
    form.on('switch(isFreeSwitch)', function(obj){
        isFree = obj.elem.checked;
        if(isFree){
            $('#priceInputWrap').removeClass('show');
        } else {
            $('#priceInputWrap').addClass('show');
        }
    });

    var uploadZone = $('#uploadZone');
    var fileInput = $('#fileInput');
    var selectedFile = null;

    uploadZone.on('click', function(){
        fileInput.click();
    });

    fileInput.on('change', function(){
        if(this.files && this.files[0]){
            handleFile(this.files[0]);
        }
    });

    uploadZone.on('dragover', function(e){
        e.preventDefault();
        e.stopPropagation();
        uploadZone.addClass('drag-over');
    });

    uploadZone.on('dragleave', function(e){
        e.preventDefault();
        e.stopPropagation();
        uploadZone.removeClass('drag-over');
    });

    uploadZone.on('drop', function(e){
        e.preventDefault();
        e.stopPropagation();
        uploadZone.removeClass('drag-over');
        if(e.originalEvent.dataTransfer.files && e.originalEvent.dataTransfer.files[0]){
            handleFile(e.originalEvent.dataTransfer.files[0]);
        }
    });

    function handleFile(file){
        if(!file.name.toLowerCase().endsWith('.zip')){
            layer.msg('仅支持ZIP格式文件', {icon:2});
            return;
        }
        if(file.size > 50 * 1024 * 1024){
            layer.msg('文件大小不能超过50MB', {icon:2});
            return;
        }
        selectedFile = file;
        $('#fileName').text(file.name).show();
        uploadZone.find('.upload-text').text('文件已选择，点击可重新选择');
    }

    var params = new URLSearchParams(window.location.search);
    var reSubmitAppId = params.get('app_id');
    if (reSubmitAppId) {
        if (reSubmitAppId.indexOf('.') !== -1) {
            var parts = reSubmitAppId.split('.');
            $fieldAppName.val(parts.slice(1).join('.')).prop('readonly', false);
        } else {
            $fieldAppName.val(reSubmitAppId).prop('readonly', true);
        }
        $fieldAppId.val(reSubmitAppId);
        $appIdPreview.text(reSubmitAppId);
    }

    form.on('submit(btnSubmit)', function(data){
        if(!selectedFile){
            layer.msg('请上传应用包', {icon:2});
            return false;
        }

        var formData = new FormData($('#submitForm')[0]);
        formData.delete('package');
        formData.append('package', selectedFile);
        formData.set('is_free', isFree ? 1 : 0);
        if(isFree){
            formData.delete('price');
        }
        // 附加截图数据
        formData.delete('screenshots');
        screenshotUrls.forEach(function(url) {
            formData.append('screenshots[]', url);
        });

        var loadIdx = layer.load();
        $.ajax({
            url: '/market/developer/submit',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(res){
                layer.close(loadIdx);
                if(res.code === 0){
                    layer.msg('提交成功', {icon:1}, function(){
                        window.location.href = '/market/developer/apps';
                    });
                } else {
                    layer.msg(res.message || '提交失败', {icon:2});
                }
            },
            error: function(){
                layer.close(loadIdx);
                layer.msg('请求失败', {icon:2});
            }
        });
        return false;
    });
});
</script>
</body>
</html>
