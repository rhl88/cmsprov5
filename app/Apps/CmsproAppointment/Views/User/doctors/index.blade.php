<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>名医浏览</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">名医浏览</div>
        <div class="layui-card-body">
            <form class="layui-form" lay-filter="searchForm">
                <div class="layui-row layui-col-space10">
                    <div class="layui-col-md3">
                        <input type="text" name="keyword" placeholder="搜索医生姓名/专长" class="layui-input">
                    </div>
                    <div class="layui-col-md2">
                        <select name="institution_id" lay-filter="institution">
                            <option value="">全部机构</option>
                        </select>
                    </div>
                    <div class="layui-col-md2">
                        <select name="title" lay-filter="title">
                            <option value="">全部职称</option>
                            <option value="主任医师">主任医师</option>
                            <option value="副主任医师">副主任医师</option>
                            <option value="主治医师">主治医师</option>
                            <option value="住院医师">住院医师</option>
                        </select>
                    </div>
                    <div class="layui-col-md2">
                        <input type="checkbox" name="is_expert" value="1" lay-skin="primary" title="仅名医">
                    </div>
                    <div class="layui-col-md2">
                        <button class="layui-btn" lay-submit lay-filter="search"><i class="fa fa-search"></i> 搜索</button>
                        <button type="reset" class="layui-btn layui-btn-primary"><i class="fa fa-refresh"></i> 重置</button>
                    </div>
                </div>
            </form>
            <table id="doctorTable" lay-filter="doctorTable"></table>
        </div>
    </div>
</div>

<script type="text/html" id="expertTpl">
@verbatim
{{# if(d.is_expert === 1){ }}<span class="layui-badge layui-bg-red">名医</span>{{# } }}
{{# if(d.is_featured === 1){ }}<span class="layui-badge layui-bg-orange">推荐</span>{{# } }}
@endverbatim
</script>

<script type="text/html" id="genderTpl">
@verbatim
{{# if(d.gender === 1){ }}男{{# } else if(d.gender === 2){ }}女{{# } else { }}未知{{# } }}
@endverbatim
</script>

<script type="text/html" id="actionTpl">
@verbatim
<a class="layui-btn layui-btn-xs" lay-event="detail">查看详情</a>
<a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="calendar">出诊日历</a>
@endverbatim
</script>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form'], function(){
    var table = layui.table;
    var form = layui.form;
    var $ = layui.jquery;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    // 加载机构列表
    $.get('/api/user/cmspro/appointment/institutions', { per_page: 100 }, function(res){
        if(res.code === 0 && res.data && res.data.items){
            var html = '<option value="">全部机构</option>';
            res.data.items.forEach(function(item){
                html += '<option value="'+ item.id +'">'+ item.name +'</option>';
            });
            $('select[name=institution_id]').html(html);
            form.render('select');
        }
    });

    // URL参数中的机构ID
    var urlParams = new URLSearchParams(window.location.search);
    var preInstitutionId = urlParams.get('institution_id');

    table.render({
        elem: '#doctorTable',
        url: '/api/user/cmspro/appointment/doctors',
        where: preInstitutionId ? { institution_id: preInstitutionId } : {},
        page: true,
        cols: [[
            {field: 'id', title: 'ID', width: 80, sort: true},
            {field: 'name', title: '姓名', width: 100},
            {field: 'gender', title: '性别', width: 70, templet: '#genderTpl'},
            {field: 'title', title: '职称', width: 110},
            {field: 'specialty', title: '专长', minWidth: 180},
            {field: 'is_expert', title: '标签', width: 120, templet: '#expertTpl'},
            {title: '操作', width: 180, toolbar: '#actionTpl'}
        ]],
        parseData: function(res){
            return {
                "code": res.code === 0 ? 0 : 1,
                "msg": res.message,
                "count": res.data && res.data.pagination ? res.data.pagination.total : 0,
                "data": res.data && res.data.items ? res.data.items : []
            };
        }
    });

    if(preInstitutionId){
        $('select[name=institution_id]').val(preInstitutionId);
        form.render('select');
    }

    form.on('submit(search)', function(data){
        table.reload('doctorTable', { where: data.field, page: {curr: 1} });
        return false;
    });

    table.on('tool(doctorTable)', function(obj){
        var data = obj.data;
        if(obj.event === 'detail'){
            $.get('/api/user/cmspro/appointment/doctors/' + data.id, function(res){
                if(res.code === 0){
                    var d = res.data;
                    var instName = d.institution ? d.institution.name : '-';
                    var depts = d.doctor_departments ? d.doctor_departments.map(function(dd){ return dd.department ? dd.department.name : ''; }).join('、') : '-';
                    var html = '<div style="padding:20px;">';
                    html += '<p><strong>姓名：</strong>'+ d.name +'</p>';
                    html += '<p><strong>职称：</strong>'+ d.title +'</p>';
                    html += '<p><strong>所属机构：</strong>'+ instName +'</p>';
                    html += '<p><strong>科室：</strong>'+ depts +'</p>';
                    html += '<p><strong>专长：</strong>'+ (d.specialty || '-') +'</p>';
                    html += '<p><strong>简介：</strong>'+ (d.introduction || '-') +'</p>';
                    html += '</div>';
                    layer.open({ type: 1, title: d.name + ' - 医生详情', area: ['500px', '400px'], content: html });
                }
            });
        } else if(obj.event === 'calendar'){
            layer.open({
                type: 2,
                title: data.name + ' - 出诊日历',
                area: ['700px', '500px'],
                content: '/user/cmspro/appointment/doctors?calendar=' + data.id
            });
        }
    });
});
</script>
</body>
</html>
