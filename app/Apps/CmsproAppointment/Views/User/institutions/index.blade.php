<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>机构浏览</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">机构浏览</div>
        <div class="layui-card-body">
            <form class="layui-form" lay-filter="searchForm">
                <div class="layui-row layui-col-space10">
                    <div class="layui-col-md3">
                        <input type="text" name="keyword" placeholder="搜索机构名称" class="layui-input">
                    </div>
                    <div class="layui-col-md2">
                        <select name="type" lay-filter="type">
                            <option value="">全部类型</option>
                            <option value="1">综合医院</option>
                            <option value="2">专科医院</option>
                            <option value="3">社区卫生</option>
                            <option value="4">诊所</option>
                        </select>
                    </div>
                    <div class="layui-col-md2">
                        <select name="level" lay-filter="level">
                            <option value="">全部等级</option>
                            <option value="三甲">三甲</option>
                            <option value="三乙">三乙</option>
                            <option value="二甲">二甲</option>
                            <option value="二乙">二乙</option>
                        </select>
                    </div>
                    <div class="layui-col-md2">
                        <button class="layui-btn" lay-submit lay-filter="search"><i class="fa fa-search"></i> 搜索</button>
                        <button type="reset" class="layui-btn layui-btn-primary"><i class="fa fa-refresh"></i> 重置</button>
                    </div>
                </div>
            </form>
            <table id="institutionTable" lay-filter="institutionTable"></table>
        </div>
    </div>
</div>

<script type="text/html" id="typeTpl">
@verbatim
{{# if(d.type === 1){ }}<span class="layui-badge layui-bg-blue">综合医院</span>{{# } }}
{{# if(d.type === 2){ }}<span class="layui-badge layui-bg-green">专科医院</span>{{# } }}
{{# if(d.type === 3){ }}<span class="layui-badge layui-bg-orange">社区卫生</span>{{# } }}
{{# if(d.type === 4){ }}<span class="layui-badge">诊所</span>{{# } }}
@endverbatim
</script>

<script type="text/html" id="featuredTpl">
@verbatim
{{# if(d.is_featured === 1){ }}<span class="layui-badge layui-bg-red">推荐</span>{{# } else { }}<span class="layui-badge layui-bg-gray">普通</span>{{# } }}
@endverbatim
</script>

<script type="text/html" id="actionTpl">
@verbatim
<a class="layui-btn layui-btn-xs" lay-event="detail">查看详情</a>
<a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="doctors">查看医生</a>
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

    table.render({
        elem: '#institutionTable',
        url: '/api/user/cmspro/appointment/institutions',
        page: true,
        cols: [[
            {field: 'id', title: 'ID', width: 80, sort: true},
            {field: 'name', title: '机构名称', minWidth: 200},
            {field: 'type', title: '类型', width: 110, templet: '#typeTpl'},
            {field: 'level', title: '等级', width: 80},
            {field: 'region_name', title: '地区', width: 150},
            {field: 'phone', title: '电话', width: 130},
            {field: 'is_featured', title: '推荐', width: 80, templet: '#featuredTpl'},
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

    form.on('submit(search)', function(data){
        table.reload('institutionTable', { where: data.field, page: {curr: 1} });
        return false;
    });

    table.on('tool(institutionTable)', function(obj){
        var data = obj.data;
        if(obj.event === 'detail'){
            layer.open({
                type: 2,
                title: data.name,
                area: ['600px', '500px'],
                content: '/user/cmspro/appointment/institutions?detail=' + data.id
            });
        } else if(obj.event === 'doctors'){
            parent.PearAdmin.changePage({
                id: 'appointment-doctors-inst-' + data.id,
                title: data.name + ' - 医生列表',
                url: '/user/cmspro/appointment/doctors?institution_id=' + data.id,
                type: '_iframe',
                close: true
            });
        }
    });
});
</script>
</body>
</html>
