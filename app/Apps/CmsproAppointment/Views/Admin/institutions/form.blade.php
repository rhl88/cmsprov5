<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>机构表单</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<style>
    .layui-form-label { padding: 9px 4px; width: unset; }
    .layui-input, .layui-textarea { width: 98%; }
    .image-upload-wrap { display: flex; align-items: flex-start; gap: 10px; }
    .image-upload-wrap .preview-img { width: 80px; height: 80px; object-fit: cover; border: 1px solid #e6e6e6; border-radius: 4px; display: none; }
    .image-upload-wrap .preview-img.active { display: block; }
    .image-upload-wrap .upload-btns { display: flex; flex-direction: column; gap: 6px; }
    .images-list { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 8px; }
    .images-list .img-item { position: relative; width: 80px; height: 80px; }
    .images-list .img-item img { width: 80px; height: 80px; object-fit: cover; border: 1px solid #e6e6e6; border-radius: 4px; }
    .images-list .img-item .remove-btn { position: absolute; top: -6px; right: -6px; width: 18px; height: 18px; background: #ff5722; color: #fff; border-radius: 50%; text-align: center; line-height: 18px; font-size: 12px; cursor: pointer; display: none; }
    .images-list .img-item:hover .remove-btn { display: block; }
    .bottom { position: fixed; bottom: 0; left: 0; width: 100%; height: 50px; line-height: 50px; background-color: #F8F8F8; border-top: 1px solid #eee; z-index: 999; }
    .button-container { position: absolute; right: 15px; }
    .bottom-placeholder { height: 60px; }
</style>
<body>
    <form class="layui-form" action="">
        <input type="hidden" id="id" name="id" value="">
        <div class="layui-row">
            <div class="layui-col-md12">
                <div class="layui-card-body layui-row">
                    <div class="layui-col-md6">
                        <div class="layui-form-item">
                            <label class="layui-form-label">名称</label>
                            <div class="layui-input-block">
                                <input type="text" id="name" name="name" lay-verify="required" lay-reqText="名称不能为空" placeholder="请输入机构名称" class="layui-input" autocomplete="off">
                            </div>
                        </div>
                    </div>
                    <div class="layui-col-md6">
                        <div class="layui-form-item">
                            <label class="layui-form-label">简称</label>
                            <div class="layui-input-block">
                                <input type="text" id="short_name" name="short_name" placeholder="请输入机构简称" class="layui-input" autocomplete="off">
                            </div>
                        </div>
                    </div>
                    <div class="layui-col-md6">
                        <div class="layui-form-item">
                            <label class="layui-form-label">类型</label>
                            <div class="layui-input-block">
                                <select id="type" name="type" lay-verify="required" lay-reqText="请选择类型">
                                    <option value="">请选择</option>
                                    <option value="1">综合医院</option>
                                    <option value="2">专科医院</option>
                                    <option value="3">中医医院</option>
                                    <option value="4">社区卫生</option>
                                    <option value="5">诊所</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="layui-col-md6">
                        <div class="layui-form-item">
                            <label class="layui-form-label">等级</label>
                            <div class="layui-input-block">
                                <input type="text" id="level" name="level" placeholder="如：三甲" class="layui-input" autocomplete="off">
                            </div>
                        </div>
                    </div>
                    <div class="layui-col-md6">
                        <div class="layui-form-item">
                            <label class="layui-form-label">Logo</label>
                            <div class="layui-input-block">
                                <div class="image-upload-wrap">
                                    <input type="hidden" name="logo" id="logo" value="">
                                    <img id="logoPreview" class="preview-img" src="" alt="">
                                    <div class="upload-btns">
                                        <button type="button" class="layui-btn layui-btn-sm" id="chooseLogoBtn"><i class="layui-icon layui-icon-upload"></i> 选择图片</button>
                                        <button type="button" class="layui-btn layui-btn-sm layui-btn-danger" id="removeLogoBtn" style="display:none"><i class="layui-icon layui-icon-delete"></i> 移除</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="layui-col-md6">
                        <div class="layui-form-item">
                            <label class="layui-form-label">电话</label>
                            <div class="layui-input-block">
                                <input type="text" id="phone" name="phone" placeholder="联系电话" class="layui-input" autocomplete="off">
                            </div>
                        </div>
                    </div>
                    <div class="layui-col-md6">
                        <div class="layui-form-item">
                            <label class="layui-form-label">地区</label>
                            <div class="layui-input-block">
                                <select id="province_code" name="province_code" lay-filter="province_code" lay-search>
                                    <option value="">请选择省份</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="layui-col-md6">
                        <div class="layui-form-item">
                            <label class="layui-form-label">城市</label>
                            <div class="layui-input-block">
                                <select id="city_code" name="city_code" lay-filter="city_code">
                                    <option value="">请选择城市</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="layui-col-md6">
                        <div class="layui-form-item">
                            <label class="layui-form-label">区县</label>
                            <div class="layui-input-block">
                                <select id="region_code" name="region_code" lay-filter="region_code">
                                    <option value="">请选择区县</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="layui-col-md6">
                        <div class="layui-form-item">
                            <label class="layui-form-label">街道</label>
                            <div class="layui-input-block">
                                <select id="street_code" name="street_code" lay-filter="street_code" lay-search>
                                    <option value="">请选择街道</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="layui-col-md12">
                        <div class="layui-form-item">
                            <label class="layui-form-label">地址</label>
                            <div class="layui-input-block">
                                <input type="text" id="address" name="address" placeholder="详细地址" class="layui-input" autocomplete="off">
                            </div>
                        </div>
                    </div>
                    <div class="layui-col-md6">
                        <div class="layui-form-item">
                            <label class="layui-form-label">经度</label>
                            <div class="layui-input-block">
                                <input type="number" id="longitude" name="longitude" step="0.000001" placeholder="经度" class="layui-input" autocomplete="off">
                            </div>
                        </div>
                    </div>
                    <div class="layui-col-md6">
                        <div class="layui-form-item">
                            <label class="layui-form-label">纬度</label>
                            <div class="layui-input-block">
                                <input type="number" id="latitude" name="latitude" step="0.000001" placeholder="纬度" class="layui-input" autocomplete="off">
                            </div>
                        </div>
                    </div>
                    <div class="layui-col-md12">
                        <div class="layui-form-item">
                            <label class="layui-form-label">机构图片</label>
                            <div class="layui-input-block">
                                <div class="image-upload-wrap">
                                    <button type="button" class="layui-btn layui-btn-sm" id="addImageBtn"><i class="layui-icon layui-icon-upload"></i> 添加图片</button>
                                </div>
                                <div class="images-list" id="imagesList"></div>
                                <input type="hidden" name="images" id="imagesInput" value="">
                            </div>
                        </div>
                    </div>
                    <div class="layui-col-md12">
                        <div class="layui-form-item">
                            <label class="layui-form-label">简介</label>
                            <div class="layui-input-block">
                                <textarea id="introduction" name="introduction" placeholder="机构简介" class="layui-textarea"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="layui-col-md6">
                        <div class="layui-form-item">
                            <label class="layui-form-label">排序</label>
                            <div class="layui-input-block">
                                <input type="number" id="sort" name="sort" value="0" class="layui-input" autocomplete="off">
                            </div>
                        </div>
                    </div>
                    <div class="layui-col-md6">
                        <div class="layui-form-item">
                            <label class="layui-form-label">推荐</label>
                            <div class="layui-input-block">
                                <input type="checkbox" id="is_featured" name="is_featured" lay-skin="switch" lay-text="是|否" value="1">
                            </div>
                        </div>
                    </div>
                    <div class="layui-col-md6">
                        <div class="layui-form-item">
                            <label class="layui-form-label">状态</label>
                            <div class="layui-input-block">
                                <input type="checkbox" id="status" name="status" lay-skin="switch" lay-text="启用|禁用" value="1" checked>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="bottom-placeholder"></div>
        <div class="bottom">
            <div class="button-container">
                <button type="submit" class="layui-btn layui-btn-normal layui-btn-sm" lay-submit lay-filter="save">
                    <i class="layui-icon layui-icon-ok"></i> 提交
                </button>
                <button type="reset" class="layui-btn layui-btn-primary layui-btn-sm">
                    <i class="layui-icon layui-icon-refresh"></i> 清空
                </button>
            </div>
        </div>
    </form>

    <script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
    <script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
    <script>
        layui.use(['form', 'jquery'], function() {
            var form = layui.form;
            var $ = layui.jquery;
            var imagesArr = [];

            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            });

            var editId = new URLSearchParams(window.location.search).get('id');
            var isEdit = !!editId;

            // 打开附件选择器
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

            // Logo 选择
            $('#chooseLogoBtn').on('click', function() {
                openAttachmentPicker('选择Logo', function(url) {
                    $('#logo').val(url);
                    $('#logoPreview').attr('src', url).addClass('active');
                    $('#removeLogoBtn').show();
                });
            });

            // Logo 移除
            $('#removeLogoBtn').on('click', function() {
                $('#logo').val('');
                $('#logoPreview').attr('src', '').removeClass('active');
                $(this).hide();
            });

            // 机构图片添加
            $('#addImageBtn').on('click', function() {
                openAttachmentPicker('选择机构图片', function(url) {
                    imagesArr.push(url);
                    renderImages();
                });
            });

            // 渲染机构图片列表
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

            // 机构图片移除
            $(document).on('click', '.images-list .remove-btn', function() {
                var idx = parseInt($(this).data('idx'));
                imagesArr.splice(idx, 1);
                renderImages();
            });

            // 区划级联加载
            function loadProvinces() {
                return $.get('/api/admin/cmspro/region/provinces').then(function(res) {
                    if (res.code === 0 && res.data) {
                        var html = '<option value="">请选择省份</option>';
                        res.data.forEach(function(item) {
                            html += '<option value="' + item.code + '">' + item.name + '</option>';
                        });
                        $('#province_code').html(html);
                        form.render('select');
                    }
                });
            }

            function loadChildren(selectId, parentCode, placeholder) {
                return $.get('/api/admin/cmspro/region/children?code=' + parentCode).then(function(res) {
                    if (res.code === 0 && res.data) {
                        var html = '<option value="">' + placeholder + '</option>';
                        res.data.forEach(function(item) {
                            html += '<option value="' + item.code + '">' + item.name + '</option>';
                        });
                        $(selectId).html(html);
                        form.render('select');
                    }
                });
            }

            // 省份变更 → 加载城市
            form.on('select(province_code)', function(data) {
                $('#city_code').html('<option value="">请选择城市</option>');
                $('#region_code').html('<option value="">请选择区县</option>');
                $('#street_code').html('<option value="">请选择街道</option>');
                if (data.value) {
                    loadChildren('#city_code', data.value, '请选择城市');
                }
                form.render('select');
            });

            // 城市变更 → 加载区县
            form.on('select(city_code)', function(data) {
                $('#region_code').html('<option value="">请选择区县</option>');
                $('#street_code').html('<option value="">请选择街道</option>');
                if (data.value) {
                    loadChildren('#region_code', data.value, '请选择区县');
                }
                form.render('select');
            });

            // 区县变更 → 加载街道
            form.on('select(region_code)', function(data) {
                $('#street_code').html('<option value="">请选择街道</option>');
                if (data.value) {
                    loadChildren('#street_code', data.value, '请选择街道');
                }
                form.render('select');
            });

            // 编辑模式：回填数据
            if (isEdit) {
                // 先加载省份选项，再回填数据
                loadProvinces().then(function() {
                    $.ajax({
                        url: '/admin/cmspro/appointment/api/institutions/' + editId,
                        type: 'GET',
                        dataType: 'json',
                        success: function(res) {
                        if (res.code === 0 && res.data) {
                            var d = res.data;
                            $('#id').val(d.id);
                            $('#name').val(d.name);
                            $('#short_name').val(d.short_name);
                            $('#type').val(d.type);
                            $('#level').val(d.level);
                            $('#address').val(d.address);
                            $('#longitude').val(d.longitude);
                            $('#latitude').val(d.latitude);
                            $('#phone').val(d.phone);
                            $('#introduction').val(d.introduction);
                            $('#sort').val(d.sort);
                            if (d.is_featured == 1) { $('#is_featured').prop('checked', true); }
                            if (d.status == 1) { $('#status').prop('checked', true); } else { $('#status').prop('checked', false); }

                            // Logo 回显
                            if (d.logo) {
                                $('#logo').val(d.logo);
                                $('#logoPreview').attr('src', d.logo).addClass('active');
                                $('#removeLogoBtn').show();
                            }

                            // 机构图片回显
                            if (d.images && Array.isArray(d.images)) {
                                imagesArr = d.images;
                                renderImages();
                            }

                            // 回填区划级联：优先用 street_code 查 path，否则用 region_code
                            var pathCode = d.street_code || d.region_code;
                            if (pathCode) {
                                $.get('/api/admin/cmspro/region/path?code=' + pathCode, function(pathRes) {
                                    if (pathRes.code === 0 && pathRes.data) {
                                        var pathData = pathRes.data;
                                        var provinceCode = '', cityCode = '', districtCode = '', streetCode = '';
                                        pathData.forEach(function(item) {
                                            if (item.level == 1) provinceCode = item.code;
                                            else if (item.level == 2) cityCode = item.code;
                                            else if (item.level == 3) districtCode = item.code;
                                            else if (item.level == 4) streetCode = item.code;
                                        });

                                        if (provinceCode) {
                                            $('#province_code').val(provinceCode);
                                            form.render('select');

                                            loadChildren('#city_code', provinceCode, '请选择城市').then(function() {
                                                if (cityCode) {
                                                    $('#city_code').val(cityCode);
                                                    form.render('select');
                                                    return loadChildren('#region_code', cityCode, '请选择区县');
                                                }
                                            }).then(function() {
                                                if (districtCode) {
                                                    $('#region_code').val(districtCode);
                                                    form.render('select');
                                                    return loadChildren('#street_code', districtCode, '请选择街道');
                                                }
                                            }).then(function() {
                                                if (d.street_code) {
                                                    $('#street_code').val(d.street_code);
                                                    form.render('select');
                                                }
                                            });
                                        }
                                    }
                                });
                            }
                            form.render();
                        }
                    }
                });
                }); // end loadProvinces().then()
            } else {
                // 新增模式：加载省份
                loadProvinces();
            }

            form.on('submit(save)', function(data) {
                var url = isEdit ? '/admin/cmspro/appointment/api/institutions/' + editId : '/admin/cmspro/appointment/api/institutions';
                var method = isEdit ? 'PUT' : 'POST';
                data.field.is_featured = data.field.is_featured ? 1 : 0;
                data.field.status = data.field.status ? 1 : 0;
                data.field.logo = $('#logo').val();
                data.field.images = imagesArr;
                // 移除辅助字段province_code/city_code，只保留region_code/street_code
                delete data.field.province_code;
                delete data.field.city_code;
                $.ajax({
                    url: url,
                    type: method,
                    dataType: 'json',
                    contentType: 'application/json',
                    data: JSON.stringify(data.field),
                    success: function(res) {
                        if (res.code === 0) {
                            layer.msg(isEdit ? '编辑成功' : '新增成功', { icon: 1, time: 1000 }, function() {
                                var index = parent.layer.getFrameIndex(window.name);
                                parent.layer.close(index);
                                parent.table.reload('institution-table');
                            });
                        } else {
                            layer.msg(res.message || '操作失败', { icon: 2, time: 1500 });
                        }
                    },
                    error: function() {
                        layer.msg('请求失败', { icon: 2, time: 1500 });
                    }
                });
                return false;
            });
        });
    </script>
</body>
</html>
