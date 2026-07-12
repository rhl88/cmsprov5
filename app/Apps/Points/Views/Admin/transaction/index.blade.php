<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>积分流水</title>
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
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <input type="text" name="keyword" placeholder="用户名" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <select name="points_type_id" id="search_type_id">
                            <option value="">全部类型</option>
                        </select>
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <select name="change_type">
                            <option value="">全部变动</option>
                            <option value="1">收入</option>
                            <option value="2">支出</option>
                        </select>
                    </div>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-md" lay-submit lay-filter="transaction-query">
                        <i class="layui-icon layui-icon-search"></i> 查询
                    </button>
                    <button type="reset" class="layui-btn layui-btn-md layui-btn-primary">
                        <i class="layui-icon layui-icon-refresh"></i> 重置
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="layui-card">
        <div class="layui-card-body">
            <table id="transaction-table" lay-filter="transaction-table"></table>
        </div>
    </div>

    @verbatim
    <script type="text/html" id="change-type-tpl">
        {{# if(d.change_type === 1){ }}
        <span class="layui-badge layui-bg-green">+{{ d.amount }}</span>
        {{# } else { }}
        <span class="layui-badge layui-bg-red">{{ d.amount }}</span>
        {{# } }}
    </script>
    @endverbatim
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
    layui.use(['table', 'form', 'jquery'], function() {
        var table = layui.table;
        var form = layui.form;
        var $ = layui.jquery;

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        });

        $.get('/admin/points/api/types/all', function(r) {
            if (r.code === 0 && r.data) {
                var list = r.data || [];
                var h = '<option value="">全部类型</option>';
                $.each(list, function(i, t) {
                    h += '<option value="' + t.id + '">' + t.name + '</option>';
                });
                $('#search_type_id').html(h);
                form.render('select');
            }
        });

        var cols = [[
            { title: 'ID', field: 'id', align: 'center', width: 80, sort: true },
            { title: '用户名', field: 'username', align: 'center', width: 120 },
            { title: '积分类型', field: 'points_type_name', align: 'center', width: 120 },
            { title: '变动数量', field: 'amount', align: 'center', width: 110, templet: '#change-type-tpl' },
            { title: '变动前余额', field: 'balance_before', align: 'center', width: 120 },
            { title: '变动后余额', field: 'balance_after', align: 'center', width: 120 },
            { title: '变动类型', field: 'change_type', align: 'center', width: 100, templet: function(d) {
                if (d.change_type === 1) return '<span style="color:#16b777">收入</span>';
                return '<span style="color:#ff5722">支出</span>';
            }},
            { title: '来源', field: 'source_name', align: 'center', width: 100 },
            { title: '描述', field: 'description', align: 'center', minWidth: 160 },
            { title: '时间', field: 'create_time', align: 'center', width: 170, sort: true }
        ]];

        table.render({
            elem: '#transaction-table',
            url: '/admin/points/api/transactions',
            page: {
                layout: ['count', 'prev', 'page', 'next', 'limit'],
                groups: 5,
                limit: 20,
                limits: [10, 20, 50, 100]
            },
            cols: cols,
            skin: false,
            defaultToolbar: [{
                title: '刷新',
                layEvent: 'refresh',
                icon: 'layui-icon-refresh'
            }, 'filter', 'print', 'exports'],
            parseData: function(res) {
                return {
                    "code": res.code === 0 ? 0 : 1,
                    "msg": res.message || "",
                    "count": res.data && res.data.pagination ? res.data.pagination.total : 0,
                    "data": res.data ? res.data.items : []
                };
            }
        });

        form.on('submit(transaction-query)', function(data) {
            table.reload('transaction-table', { where: data.field, page: { curr: 1 } });
            return false;
        });

        table.on('toolbar(transaction-table)', function(obj) {
            if (obj.event === 'refresh') {
                table.reload('transaction-table');
            }
        });
    });
</script>
</body>
</html>
