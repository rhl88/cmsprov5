@extends('petgarden::layouts.app')

@section('title', '班级宠物 - 家园共育宠物园')

@section('content')
<div class="ai-header">
    <div class="header-title">🐾 班级宠物</div>
    <div class="header-user">
        <span>{{ $teacher ? $teacher->name : '老师' }}</span>
        <a href="/pet/logout" style="color:#fff;font-size:13px;">退出</a>
    </div>
</div>

<div class="ai-content">
    <div class="ai-card">
        <div class="ai-card-title">
            <span class="card-icon">🐾</span> 班级宠物列表
            <button type="button" class="ai-btn ai-btn-primary" style="float:right;font-size:13px;padding:4px 12px;" id="add-pet-btn">添加宠物</button>
        </div>
        <div id="pet-list" style="margin-top:12px;">
            <p style="color:var(--ai-text-muted);text-align:center;padding:20px 0;">加载中...</p>
        </div>
    </div>
</div>

<div class="ai-footer">
    <div class="ai-tab-bar">
        <a class="ai-tab-item" href="/pet/teacher">
            <span class="tab-icon">🏠</span>
            <span>首页</span>
        </a>
        <a class="ai-tab-item active" href="/pet/teacher/pets">
            <span class="tab-icon">🐾</span>
            <span>宠物</span>
        </a>
        <a class="ai-tab-item" href="javascript:;">
            <span class="tab-icon">💬</span>
            <span>消息</span>
        </a>
        <a class="ai-tab-item" href="javascript:;">
            <span class="tab-icon">👤</span>
            <span>我的</span>
        </a>
    </div>
</div>
@endsection

@push('scripts')
<script>
    layui.use(['jquery', 'layer'], function() {
        var $ = layui.jquery;
        var layer = layui.layer;

        function loadPets() {
            $.ajax({
                url: '/pet/teacher/api/pets',
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    if (res.code === 0) {
                        var items = res.data.items || [];
                        var html = '';
                        if (items.length === 0) {
                            html = '<p style="color:var(--ai-text-muted);text-align:center;padding:20px 0;">暂无宠物，点击右上角添加</p>';
                        } else {
                            items.forEach(function(pet) {
                                html += '<div class="ai-pet-card" style="cursor:pointer;" onclick="location.href=\'/pet/teacher/pets/' + pet.id + '\'">' +
                                    '<div class="ai-pet-avatar">' + (pet.image ? '<img src="' + pet.image + '" style="width:60px;height:60px;border-radius:50%;">' : '🐾') + '</div>' +
                                    '<div class="ai-pet-name">' + pet.name + '</div>' +
                                    '<div class="ai-pet-level">Lv.' + pet.level + '</div>' +
                                    '<div style="margin-top:8px;font-size:12px;color:var(--ai-text-light);">主人：' + (pet.student ? pet.student.name : '-') + '</div>' +
                                    '</div>';
                            });
                        }
                        $('#pet-list').html(html);
                    }
                }
            });
        }

        // 添加宠物弹窗
        $('#add-pet-btn').on('click', function() {
            layer.open({
                type: 1,
                title: '添加宠物',
                shade: 0.3,
                area: ['90%', '500px'],
                content: '<form class="layui-form" lay-filter="add-pet-form" style="padding:15px;">' +
                    '<div class="ai-form-group"><label>宠物名称</label><input type="text" name="name" placeholder="请输入宠物名称" class="layui-input"></div>' +
                    '<div class="ai-form-group"><label>宠物类型</label><select name="type_id" id="pet-type-select"><option value="">请选择</option></select></div>' +
                    '<div class="ai-form-group"><label>所属学生</label><select name="student_id" id="student-select"><option value="">请选择</option></select></div>' +
                    '<button type="button" class="ai-btn ai-btn-primary" id="submit-add-pet" style="width:100%;margin-top:16px;">确认添加</button>' +
                    '</form>',
                success: function() {
                    // 加载宠物类型
                    $.ajax({
                        url: '/admin/cmspro/petgarden/api/pet-types?status=1&per_page=100',
                        type: 'GET',
                        dataType: 'json',
                        success: function(res) {
                            var items = (res.data && res.data.items) || [];
                            items.forEach(function(t) {
                                $('#pet-type-select').append('<option value="' + t.id + '">' + t.name + '</option>');
                            });
                            layui.form.render('select');
                        }
                    });
                    // 加载班级学生
                    $.ajax({
                        url: '/pet/teacher/api/students',
                        type: 'GET',
                        dataType: 'json',
                        success: function(res) {
                            var items = (res.data && res.data.items) || res.data || [];
                            items.forEach(function(s) {
                                $('#student-select').append('<option value="' + s.id + '">' + s.name + '</option>');
                            });
                            layui.form.render('select');
                        }
                    });
                }
            });

            $(document).on('click', '#submit-add-pet', function() {
                var name = $('input[name=name]').val();
                var typeId = $('select[name=type_id]').val();
                var studentId = $('select[name=student_id]').val();

                if (!name || !typeId || !studentId) {
                    layer.msg('请填写完整信息', { icon: 0, time: 1500 });
                    return;
                }

                $.ajax({
                    url: '/pet/teacher/api/pets',
                    type: 'POST',
                    dataType: 'json',
                    contentType: 'application/json',
                    data: JSON.stringify({ name: name, type_id: parseInt(typeId), student_id: parseInt(studentId) }),
                    success: function(res) {
                        if (res.code === 0) {
                            layer.msg('添加成功', { icon: 1, time: 1000 }, function() {
                                layer.closeAll();
                                loadPets();
                            });
                        } else {
                            layer.msg(res.message || '添加失败', { icon: 2, time: 1500 });
                        }
                    },
                    error: function() {
                        layer.msg('请求失败', { icon: 2, time: 1500 });
                    }
                });
            });
        });

        loadPets();
    });
</script>
@endpush
