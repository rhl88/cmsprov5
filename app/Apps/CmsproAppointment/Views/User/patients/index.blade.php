<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>就诊人管理</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .patient-card {
            background: #fff; border-radius: 8px; padding: 15px 20px;
            margin-bottom: 12px; border: 1px solid #e8e8e8;
            display: flex; align-items: center; justify-content: space-between;
        }
        .patient-card:hover { border-color: #1e9fff; }
        .patient-card .info { flex: 1; }
        .patient-card .info h4 { margin: 0 0 5px; font-size: 16px; }
        .patient-card .info p { margin: 0; font-size: 13px; color: #999; }
        .patient-card .actions { display: flex; gap: 8px; align-items: center; }
        .patient-card .default-badge { color: #1e9fff; font-size: 12px; }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">
            就诊人管理
            <button class="layui-btn layui-btn-sm layui-btn-normal" style="float:right;" onclick="showAddForm()"><i class="fa fa-plus"></i> 新增就诊人</button>
        </div>
        <div class="layui-card-body" id="patientList">
            <div style="text-align:center;padding:50px;color:#999;">加载中...</div>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['jquery', 'form'], function(){
    var $ = layui.jquery;
    var form = layui.form;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    loadPatients();

    function loadPatients(){
        $.get('/api/user/cmspro/appointment/patients', function(res){
            if(res.code === 0 && res.data){
                var html = '';
                if(res.data.length === 0){
                    html = '<div style="text-align:center;padding:50px;color:#999;">暂无就诊人，请点击新增</div>';
                } else {
                    res.data.forEach(function(item){
                        var genderMap = {0:'未知',1:'男',2:'女'};
                        html += '<div class="patient-card">';
                        html += '<div class="info">';
                        html += '<h4>'+ item.name;
                        if(item.is_default === 1) html += ' <span class="default-badge">[默认]</span>';
                        html += '</h4>';
                        html += '<p>'+ genderMap[item.gender] +' · '+ (item.phone || '-') +' · '+(item.id_card || '未填身份证')+'</p>';
                        html += '</div>';
                        html += '<div class="actions">';
                        if(item.is_default !== 1){
                            html += '<button class="layui-btn layui-btn-xs" onclick="setDefault('+ item.id +')">设为默认</button>';
                        }
                        html += '<button class="layui-btn layui-btn-xs layui-btn-normal" onclick="showEditForm('+ item.id +')">编辑</button>';
                        html += '<button class="layui-btn layui-btn-xs layui-btn-danger" onclick="deletePatient('+ item.id +')">删除</button>';
                        html += '</div>';
                        html += '</div>';
                    });
                }
                $('#patientList').html(html);
            }
        });
    }

    window.loadPatients = loadPatients;
});

function showAddForm(){
    showPatientForm('新增就诊人', null);
}

function showEditForm(id){
    layui.jquery.get('/api/user/cmspro/appointment/patients/' + id, function(res){
        if(res.code === 0){
            showPatientForm('编辑就诊人', res.data);
        }
    });
}

function showPatientForm(title, data){
    var d = data || {};
    var html = '<form class="layui-form" lay-filter="patientForm" style="padding:20px;">';
    html += '<div class="layui-form-item"><label class="layui-form-label">姓名</label><div class="layui-input-block"><input type="text" name="name" value="'+ (d.name||'') +'" required lay-verify="required" placeholder="请输入姓名" class="layui-input"></div></div>';
    html += '<div class="layui-form-item"><label class="layui-form-label">性别</label><div class="layui-input-block">';
    html += '<input type="radio" name="gender" value="1" title="男"'+ (d.gender===1?' checked':'') +'>';
    html += '<input type="radio" name="gender" value="2" title="女"'+ (d.gender===2?' checked':'') +'>';
    html += '<input type="radio" name="gender" value="0" title="未知"'+ (d.gender===0||!d.gender?' checked':'') +'>';
    html += '</div></div>';
    html += '<div class="layui-form-item"><label class="layui-form-label">年龄</label><div class="layui-input-block"><input type="number" name="age" value="'+ (d.age||'') +'" placeholder="请输入年龄" class="layui-input"></div></div>';
    html += '<div class="layui-form-item"><label class="layui-form-label">出生日期</label><div class="layui-input-block"><input type="date" name="birthday" value="'+ (d.birthday||'') +'" class="layui-input"></div></div>';
    html += '<div class="layui-form-item"><label class="layui-form-label">手机号</label><div class="layui-input-block"><input type="text" name="phone" value="'+ (d.phone||'') +'" required lay-verify="required" placeholder="请输入手机号" class="layui-input"></div></div>';
    html += '<div class="layui-form-item"><label class="layui-form-label">身份证号</label><div class="layui-input-block"><input type="text" name="id_card" value="'+ (d.id_card||'') +'" placeholder="请输入身份证号" class="layui-input"></div></div>';
    html += '<div class="layui-form-item"><label class="layui-form-label">地址</label><div class="layui-input-block"><input type="text" name="address" value="'+ (d.address||'') +'" placeholder="请输入地址" class="layui-input"></div></div>';
    html += '<div class="layui-form-item"><label class="layui-form-label">就诊卡号</label><div class="layui-input-block"><input type="text" name="medical_card_no" value="'+ (d.medical_card_no||'') +'" placeholder="请输入就诊卡号" class="layui-input"></div></div>';
    html += '<div class="layui-form-item" style="text-align:center;"><button type="button" class="layui-btn" onclick="submitPatientForm('+(d.id||0)+')">提交</button></div>';
    html += '</form>';

    var editIndex = layui.layer.open({
        type: 1, title: title, area: ['500px', '550px'], content: html
    });
    layui.form.render();
    window._patientEditIndex = editIndex;
}

function submitPatientForm(editId){
    var $ = layui.jquery;
    var formData = {};
    $('#patientForm').find('input[type!=radio]:checked, input[type=text], input[type=number], input[type=date]').each(function(){
        if(this.name) formData[this.name] = $(this).val();
    });
    var genderVal = $('#patientForm').find('input[name=gender]:checked').val();
    formData.gender = genderVal ? parseInt(genderVal) : 0;

    var url = editId > 0 ? '/api/user/cmspro/appointment/patients/' + editId : '/api/user/cmspro/appointment/patients';
    var method = editId > 0 ? 'PUT' : 'POST';

    $[method === 'PUT' ? 'ajax' : 'post'](url, formData, function(res){
        if(res.code === 0){
            layui.layer.msg(editId > 0 ? '更新成功' : '添加成功', {icon: 1});
            layui.layer.close(window._patientEditIndex);
            window.loadPatients();
        } else {
            layui.layer.msg(res.message || '操作失败', {icon: 2});
        }
    });
}

function setDefault(id){
    layui.jquery.post('/api/user/cmspro/appointment/patients/' + id + '/default', {}, function(res){
        if(res.code === 0){
            layui.layer.msg('设置成功', {icon: 1});
            window.loadPatients();
        } else {
            layui.layer.msg(res.message || '设置失败', {icon: 2});
        }
    });
}

function deletePatient(id){
    layui.layer.confirm('确定删除此就诊人？', function(index){
        layui.jquery.ajax({
            url: '/api/user/cmspro/appointment/patients/' + id,
            type: 'DELETE',
            success: function(res){
                if(res.code === 0){
                    layui.layer.msg('删除成功', {icon: 1});
                    window.loadPatients();
                } else {
                    layui.layer.msg(res.message || '删除失败', {icon: 2});
                }
            }
        });
        layui.layer.close(index);
    });
}
</script>
</body>
</html>
