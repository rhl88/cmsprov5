<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>患者管理</title>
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
            <form class="layui-form" action="">
                <div class="layui-row layui-col-space10">
                    <div class="layui-col-md3">
                        <input type="text" name="keyword" placeholder="姓名/手机号/身份证/就诊卡号" class="layui-input" autocomplete="off">
                    </div>
                    <div class="layui-col-md2">
                        <select name="status">
                            <option value="">全部状态</option>
                            <option value="1">正常</option>
                            <option value="0">禁用</option>
                        </select>
                    </div>
                    <div class="layui-col-md3">
                        <button class="layui-btn layui-btn-sm" lay-submit lay-filter="search"><i class="layui-icon layui-icon-search"></i> 搜索</button>
                        <button type="reset" class="layui-btn layui-btn-primary layui-btn-sm"><i class="layui-icon layui-icon-refresh"></i> 重置</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="layui-card">
        <div class="layui-card-body">
            <table id="patient-table" lay-filter="patient-table"></table>
        </div>
    </div>

    <script type="text/html" id="patient-bar">
        <div class="layui-btn-container">
            <a class="layui-btn layui-btn-xs" lay-event="more">操作 <i class="layui-icon layui-icon-down"></i></a>
        </div>
    </script>

    @verbatim
    <script type="text/html" id="patient-gender-tpl">
        {{# if(d.gender === 1){ }}男{{# }else if(d.gender === 2){ }}女{{# }else{ }}未知{{# } }}
    </script>
    @endverbatim
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
    layui.use(['table', 'form', 'jquery', 'common', 'dropdown'], function() {
        var table = layui.table;
        var form = layui.form;
        var $ = layui.jquery;
        var dropdown = layui.dropdown;

        $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });

        var cols = [[
            { title: 'ID', field: 'id', align: 'center', sort: true },
            { title: '姓名', field: 'name', align: 'center' },
            { title: '性别', field: 'gender', align: 'center', templet: '#patient-gender-tpl' },
            { title: '年龄', field: 'age', align: 'center' },
            { title: '手机号', field: 'phone', align: 'center' },
            { title: '身份证', field: 'id_card', align: 'center' },
            { title: '就诊卡号', field: 'medical_card_no', align: 'center' },
            { title: '创建时间', field: 'create_time', align: 'center' },
            { title: '操作', toolbar: '#patient-bar', align: 'center', fixed: 'right' }
        ]];

        var inst = table.render({
            elem: '#patient-table',
            url: '/admin/cmspro/appointment/api/patients',
            page: { layout: ['count', 'prev', 'page', 'next', 'limit'], groups: 5, limit: 20, limits: [10, 20, 50, 100] },
            cols: cols, skin: false,
            defaultToolbar: [{ title: '刷新', layEvent: 'refresh', icon: 'layui-icon-refresh' }, 'filter', 'print', 'exports'],
            parseData: function(res) {
                return {
                    "code": res.code === 0 ? 0 : 1,
                    "msg": res.message || "",
                    "count": res.data && res.data.pagination ? res.data.pagination.total : 0,
                    "data": res.data ? res.data.items : []
                };
            }
        });

        form.on('submit(search)', function(data) {
            table.reload('patient-table', { where: data.field, page: { curr: 1 } });
            return false;
        });

        table.on('tool(' + inst.config.id + ')', function(obj) {
            if (obj.event === 'more') {
                dropdown.render({
                    elem: this, show: true, align: 'right',
                    data: [{ title: '详情', id: 'detail' }],
                    click: function(menudata) {
                        if (menudata.id === 'detail') {
                            $.ajax({
                                url: '/admin/cmspro/appointment/api/patients/' + obj.data.id,
                                type: 'GET', dataType: 'json',
                                success: function(res) {
                                    if (res.code === 0 && res.data) {
                                        var d = res.data;
                                        var html = '<div style="padding:15px;">';
                                        html += '<p><b>姓名：</b>' + (d.name || '-') + '</p>';
                                        html += '<p><b>性别：</b>' + (d.gender === 1 ? '男' : d.gender === 2 ? '女' : '未知') + '</p>';
                                        html += '<p><b>年龄：</b>' + (d.age || '-') + '</p>';
                                        html += '<p><b>手机号：</b>' + (d.phone || '-') + '</p>';
                                        html += '<p><b>身份证：</b>' + (d.id_card || '-') + '</p>';
                                        html += '<p><b>就诊卡号：</b>' + (d.medical_card_no || '-') + '</p>';
                                        html += '<p><b>地址：</b>' + (d.address || '-') + '</p>';
                                        html += '<p><b>创建时间：</b>' + (d.create_time || '-') + '</p>';
                                        html += '<hr><h4>预约记录</h4>';
                                        if (d.appointments && d.appointments.length > 0) {
                                            html += '<table class="layui-table" lay-size="sm"><thead><tr><th>预约日期</th><th>医生</th><th>状态</th></tr></thead><tbody>';
                                            d.appointments.forEach(function(a) {
                                                var statusMap = { 0: '待确认', 1: '已确认', 2: '已到诊', 3: '就诊中', 4: '已完成', 5: '已过期', 6: '爽约', 7: '已取消' };
                                                html += '<tr><td>' + (a.appointment_date || '-') + '</td><td>' + (a.doctor ? a.doctor.name : '-') + '</td><td>' + (statusMap[a.status] || '-') + '</td></tr>';
                                            });
                                            html += '</tbody></table>';
                                        } else { html += '<p>暂无预约记录</p>'; }
                                        html += '</div>';
                                        layer.open({ type: 1, title: '患者详情：' + d.name, shade: 0.1, area: ['600px', '500px'], content: html });
                                    }
                                }
                            });
                        }
                    }
                });
            }
        });
    });
</script>
</body>
</html>
