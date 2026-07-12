<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>留言管理</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-body">
            <div style="margin-bottom:10px">
                <div class="layui-inline">
                    <input type="text" id="keyword" placeholder="搜索姓名/主题" class="layui-input" style="width:200px">
                </div>
                <div class="layui-inline">
                    <select id="readFilter">
                        <option value="">全部已读状态</option>
                        <option value="0">未读</option>
                        <option value="1">已读</option>
                    </select>
                </div>
                <div class="layui-inline">
                    <select id="statusFilter">
                        <option value="">全部处理状态</option>
                        <option value="0">待处理</option>
                        <option value="1">已处理</option>
                    </select>
                </div>
                <button class="layui-btn" id="searchBtn"><i class="fa fa-search"></i> 搜索</button>
                <button class="layui-btn layui-btn-primary" id="resetBtn"><i class="fa fa-refresh"></i> 重置</button>
                <button class="layui-btn layui-btn-warm" id="batchReadBtn"><i class="fa fa-envelope-open"></i> 批量标记已读</button>
            </div>
            <table id="messageTable" lay-filter="messageTable"></table>
        </div>
    </div>
</div>

@verbatim
<script type="text/html" id="statusTpl">
{{# if(d.is_read==0&&d.status!==1){ }}
<span class="layui-badge">未读</span>
{{# } else if(d.is_read==1&&d.status!==1){ }}
<span class="layui-badge layui-bg-blue">已读</span>
{{# } else if(d.status===1){ }}
<span class="layui-badge layui-bg-green">已处理</span>
{{# } }}
</script>
<script type="text/html" id="contactTpl">
{{ d.email || '' }}{{# if(d.email&&d.phone){ }} / {{# } }}{{ d.phone || '' }}
</script>
<script type="text/html" id="toolTpl">
<a class="layui-btn layui-btn-xs" lay-event="view">查看</a>
{{# if(d.status!==1){ }}
<a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="handle">处理</a>
{{# } }}
{{# if(d.is_read==0){ }}
<a class="layui-btn layui-btn-xs layui-btn-warm" lay-event="read">标记已读</a>
{{# } }}
<a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="del">删除</a>
</script>
@endverbatim

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table','form','layer','jquery'], function(){
    var $ = layui.jquery;
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

    var table = layui.table;
    var form = layui.form;
    var layer = layui.layer;

    function loadTable(){
        table.render({
            elem:'#messageTable',
            url:'/admin/cmspro/website/api/messages',
            where:{
                keyword:$('#keyword').val(),
                is_read:$('#readFilter').val(),
                status:$('#statusFilter').val()
            },
            page:true,
            limit:20,
            cols:[[
                {type:'checkbox'},
                {field:'id',title:'ID',sort:true},
                {field:'name',title:'姓名'},
                {field:'contact',title:'联系方式',templet:'#contactTpl'},
                {field:'subject',title:'主题'},
                {field:'status',title:'状态',templet:'#statusTpl'},
                {field:'create_time',title:'时间'},
                {title:'操作',align:'center',templet:'#toolTpl'}
            ]],
            parseData:function(res){
                return{
                    code:res.code===0?0:1,
                    msg:res.message||res.msg,
                    count:res.data?res.data.total:0,
                    data:res.data?res.data.data:[]
                };
            }
        });
    }

    loadTable();

    $('#searchBtn').on('click',function(){loadTable()});
    $('#keyword').on('keydown',function(e){if(e.keyCode===13)loadTable()});
    $('#resetBtn').on('click',function(){
        $('#keyword').val('');$('#readFilter').val('');$('#statusFilter').val('');
        form.render('select');loadTable();
    });

    // 批量标记已读
    $('#batchReadBtn').on('click',function(){
        var ck=table.checkStatus('messageTable');
        if(!ck.data.length) return layer.msg('请选择留言');
        var ids=ck.data.map(function(d){return d.id});
        $.ajax({url:'/admin/cmspro/website/api/messages/batch-read',method:'POST',data:JSON.stringify({ids:ids}),contentType:'application/json',success:function(r){layer.msg(r.msg||'操作成功');loadTable()}});
    });

    table.on('tool(messageTable)',function(obj){
        var d=obj.data;
        if(obj.event==='view'){
            var html='<div style="padding:20px;line-height:2;">'
                +'<p><b>姓名：</b>'+d.name+'</p>'
                +'<p><b>邮箱：</b>'+(d.email||'—')+'</p>'
                +'<p><b>电话：</b>'+(d.phone||'—')+'</p>'
                +'<p><b>主题：</b>'+d.subject+'</p>'
                +'<p><b>内容：</b>'+(d.content||'—')+'</p>'
                +'<p><b>时间：</b>'+d.create_time+'</p>'
                +'</div>';
            layer.open({type:1,title:'留言详情',area:['500px','400px'],content:html});
        }else if(obj.event==='read'){
            $.ajax({url:'/admin/cmspro/website/api/messages/'+d.id+'/read',method:'PUT',success:function(r){layer.msg(r.msg||'已标记已读');loadTable()}});
        }else if(obj.event==='handle'){
            layer.confirm('确定标记为已处理？',function(){
                $.ajax({url:'/admin/cmspro/website/api/messages/'+d.id+'/process',method:'PUT',success:function(r){layer.msg(r.msg||'已标记处理');loadTable()}});
            });
        }else if(obj.event==='del'){
            layer.confirm('确定删除此留言？',function(){
                $.ajax({url:'/admin/cmspro/website/api/messages/'+d.id,method:'DELETE',success:function(r){layer.msg(r.msg||'删除成功');loadTable()}});
            });
        }
    });
});
</script>
</body>
</html>
