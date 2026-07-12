<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>医生表单</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<style>
    .layui-form-label { padding: 9px 4px; width: unset; }
    .layui-input, .layui-textarea { width: 98%; }
    .dept-tags { padding: 9px 0; }
    .dept-tags .layui-btn { margin: 2px; }
    .image-upload-wrap { display: flex; align-items: center; gap: 10px; }
    .image-upload-wrap .preview-img { width: 60px; height: 60px; object-fit: cover; border: 1px solid #e6e6e6; border-radius: 4px; display: none; }
    .image-upload-wrap .preview-img.active { display: block; }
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
                            <label class="layui-form-label">所属机构</label>
                            <div class="layui-input-block">
                                <select id="institution_id" name="institution_id" lay-verify="required" lay-reqText="请选择机构" lay-filter="institution_id" lay-search>
                                    <option value="">请选择</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="layui-col-md6">
                        <div class="layui-form-item">
                            <label class="layui-form-label">姓名</label>
                            <div class="layui-input-block">
                                <input type="text" id="name" name="name" lay-verify="required" lay-reqText="姓名不能为空" placeholder="请输入医生姓名" class="layui-input" autocomplete="off">
                            </div>
                        </div>
                    </div>
                    <div class="layui-col-md6">
                        <div class="layui-form-item">
                            <label class="layui-form-label">编码</label>
                            <div class="layui-input-block">
                                <input type="text" id="code" name="code" placeholder="医生编码" class="layui-input" autocomplete="off">
                            </div>
                        </div>
                    </div>
                    <div class="layui-col-md6">
                        <div class="layui-form-item">
                            <label class="layui-form-label">头像</label>
                            <div class="layui-input-block">
                                <div class="image-upload-wrap">
                                    <input type="hidden" id="avatar" name="avatar" value="">
                                    <img id="avatarPreview" class="preview-img" src="" alt="">
                                    <button type="button" class="layui-btn layui-btn-sm" id="chooseAvatarBtn"><i class="layui-icon layui-icon-upload"></i> 选择图片</button>
                                    <button type="button" class="layui-btn layui-btn-sm layui-btn-danger" id="removeAvatarBtn" style="display:none;"><i class="layui-icon layui-icon-delete"></i> 移除</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="layui-col-md6">
                        <div class="layui-form-item">
                            <label class="layui-form-label">性别</label>
                            <div class="layui-input-block">
                                <select id="gender" name="gender">
                                    <option value="0">未知</option>
                                    <option value="1">男</option>
                                    <option value="2">女</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="layui-col-md6">
                        <div class="layui-form-item">
                            <label class="layui-form-label">职称</label>
                            <div class="layui-input-block">
                                <input type="text" id="title" name="title" placeholder="如：主任医师" class="layui-input" autocomplete="off">
                            </div>
                        </div>
                    </div>
                    <div class="layui-col-md6">
                        <div class="layui-form-item">
                            <label class="layui-form-label">名医标记</label>
                            <div class="layui-input-block">
                                <input type="checkbox" id="is_expert" name="is_expert" lay-skin="switch" lay-text="名医|普通" value="1">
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
                            <label class="layui-form-label">排序</label>
                            <div class="layui-input-block">
                                <input type="number" id="sort" name="sort" value="0" class="layui-input" autocomplete="off">
                            </div>
                        </div>
                    </div>
                    <div class="layui-col-md6">
                        <div class="layui-form-item">
                            <label class="layui-form-label">专长</label>
                            <div class="layui-input-block">
                                <input type="text" id="specialty" name="specialty" placeholder="擅长领域" class="layui-input" autocomplete="off">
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
                    <div class="layui-col-md12">
                        <div class="layui-form-item">
                            <label class="layui-form-label">关联科室</label>
                            <div class="layui-input-block">
                                <div id="dept-checkboxes" class="dept-tags"></div>
                            </div>
                        </div>
                    </div>
                    <div class="layui-col-md12">
                        <div class="layui-form-item">
                            <label class="layui-form-label">简介</label>
                            <div class="layui-input-block">
                                <textarea id="introduction" name="introduction" placeholder="医生简介" class="layui-textarea"></textarea>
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
            var selectedDeptIds = [];

            $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

            var editId = new URLSearchParams(window.location.search).get('id');
            var isEdit = !!editId;

            // 头像选择
            $('#chooseAvatarBtn').on('click', function() {
                parent.layer.open({
                    type: 2,
                    title: '选择头像',
                    area: ['90%', '80%'],
                    maxmin: true,
                    success: function(layero, idx){
                        parent.layer.full(idx);
                    },
                    content: '/admin/attachment?picker=1',
                    end: function() {
                        var selectedUrl = sessionStorage.getItem('selectedAttachmentUrl');
                        if (selectedUrl) {
                            $('#avatar').val(selectedUrl);
                            $('#avatarPreview').attr('src', selectedUrl).addClass('active');
                            $('#removeAvatarBtn').show();
                            sessionStorage.removeItem('selectedAttachmentUrl');
                        }
                    }
                });
            });

            // 移除头像
            $('#removeAvatarBtn').on('click', function() {
                $('#avatar').val('');
                $('#avatarPreview').attr('src', '').removeClass('active');
                $(this).hide();
            });

            // 加载机构下拉
            $.ajax({
                url: '/admin/cmspro/appointment/api/institutions/all',
                type: 'GET', dataType: 'json',
                success: function(res) {
                    if (res.code === 0 && res.data) {
                        var html = '<option value="">请选择</option>';
                        res.data.forEach(function(item) { html += '<option value="' + item.id + '">' + item.name + '</option>'; });
                        $('#institution_id').html(html);
                        if (isEdit) { loadDoctor(); }
                        form.render('select');
                    }
                }
            });

            // 机构变更时加载科室
            form.on('select(institution_id)', function(data) {
                loadDepartments(data.value);
            });

            function loadDepartments(institutionId) {
                if (!institutionId) { $('#dept-checkboxes').html(''); return; }
                $.ajax({
                    url: '/admin/cmspro/appointment/api/departments?institution_id=' + institutionId + '&per_page=200',
                    type: 'GET', dataType: 'json',
                    success: function(res) {
                        var html = '';
                        if (res.code === 0 && res.data && res.data.items) {
                            res.data.items.forEach(function(item) {
                                var checked = selectedDeptIds.indexOf(item.id) > -1 ? ' checked' : '';
                                html += '<input type="checkbox" name="department_ids" title="' + item.name + '" value="' + item.id + '"' + checked + '>';
                            });
                        }
                        $('#dept-checkboxes').html(html);
                        form.render('checkbox');
                    }
                });
            }

            function loadDoctor() {
                $.ajax({
                    url: '/admin/cmspro/appointment/api/doctors/' + editId,
                    type: 'GET', dataType: 'json',
                    success: function(res) {
                        if (res.code === 0 && res.data) {
                            var d = res.data;
                            $('#id').val(d.id);
                            $('#name').val(d.name);
                            $('#code').val(d.code);
                            $('#gender').val(d.gender);
                            $('#title').val(d.title);
                            $('#specialty').val(d.specialty);
                            $('#introduction').val(d.introduction);
                            $('#sort').val(d.sort);
                            $('#institution_id').val(d.institution_id);
                            // 回填头像
                            if (d.avatar) {
                                $('#avatar').val(d.avatar);
                                $('#avatarPreview').attr('src', d.avatar).addClass('active');
                                $('#removeAvatarBtn').show();
                            }
                            if (d.is_expert == 1) { $('#is_expert').prop('checked', true); }
                            if (d.is_featured == 1) { $('#is_featured').prop('checked', true); }
                            if (d.status == 1) { $('#status').prop('checked', true); } else { $('#status').prop('checked', false); }
                            // 收集已关联科室
                            if (d.departments) {
                                selectedDeptIds = d.departments.map(function(dd) { return dd.department_id; });
                            }
                            loadDepartments(d.institution_id);
                            form.render();
                        }
                    }
                });
            }

            form.on('submit(save)', function(data) {
                var url = isEdit ? '/admin/cmspro/appointment/api/doctors/' + editId : '/admin/cmspro/appointment/api/doctors';
                var method = isEdit ? 'PUT' : 'POST';
                data.field.is_expert = data.field.is_expert ? 1 : 0;
                data.field.is_featured = data.field.is_featured ? 1 : 0;
                data.field.status = data.field.status ? 1 : 0;
                // 收集科室ID
                var deptIds = [];
                $('input[name="department_ids"]:checked').each(function() { deptIds.push(parseInt($(this).val())); });
                data.field.department_ids = deptIds;
                $.ajax({
                    url: url, type: method, dataType: 'json', contentType: 'application/json',
                    data: JSON.stringify(data.field),
                    success: function(res) {
                        if (res.code === 0) {
                            layer.msg(isEdit ? '编辑成功' : '新增成功', { icon: 1, time: 1000 }, function() {
                                var index = parent.layer.getFrameIndex(window.name);
                                parent.layer.close(index);
                                parent.table.reload('doctor-table');
                            });
                        } else { layer.msg(res.message || '操作失败', { icon: 2, time: 1500 }); }
                    },
                    error: function() { layer.msg('请求失败', { icon: 2, time: 1500 }); }
                });
                return false;
            });
        });
    </script>
</body>
</html>
