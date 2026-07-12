<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>积分账户管理</title>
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
                        <input type="text" name="keyword" placeholder="用户名/昵称" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline">
                        <select name="status">
                            <option value="">全部状态</option>
                            <option value="1">正常</option>
                            <option value="0">冻结</option>
                        </select>
                    </div>
                </div>
                <div class="layui-inline">
                    <button class="layui-btn layui-btn-md" lay-submit lay-filter="account-query">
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
            <table id="account-table" lay-filter="account-table"></table>
        </div>
    </div>

    @verbatim
    <script type="text/html" id="account-status-tpl">
        {{# if(d.status == 1){ }}
        <span class="layui-badge layui-bg-green">正常</span>
        {{# } else { }}
        <span class="layui-badge layui-bg-red">冻结</span>
        {{# } }}
    </script>
    @endverbatim

    <script type="text/html" id="account-bar">
        <div class="layui-btn-container">
            <a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="adjust">调整</a>
        </div>
    </script>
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

        $.get('/admin/points/api/types/all', function(typeRes) {
            var typeList = typeRes.data || [];

            var fixedCols = [
                { title: 'ID', field: 'id', align: 'center', width: 80, sort: true },
                { title: '用户名', field: 'username', align: 'center', minWidth: 120 },
                { title: '昵称', field: 'nickname', align: 'center', minWidth: 120 }
            ];

            var dynamicCols = typeList.map(function(t) {
                return {
                    title: t.name + '(' + (t.unit || '') + ')',
                    field: 'score_' + t.code,
                    align: 'center',
                    width: 140
                };
            });

            var actionCols = [
                { title: '状态', field: 'status', align: 'center', width: 100, templet: '#account-status-tpl' },
                { title: '操作', toolbar: '#account-bar', align: 'center', width: 100, fixed: 'right' }
            ];

            var allCols = fixedCols.concat(dynamicCols).concat(actionCols);

            table.render({
                elem: '#account-table',
                url: '/admin/points/api/accounts',
                page: {
                    layout: ['count', 'prev', 'page', 'next', 'limit'],
                    groups: 5,
                    limit: 20,
                    limits: [10, 20, 50, 100]
                },
                cols: [allCols],
                skin: false,
                defaultToolbar: [{
                    title: '刷新',
                    layEvent: 'refresh',
                    icon: 'layui-icon-refresh'
                }, 'filter', 'print', 'exports'],
                parseData: function(res) {
                    var list = [];
                    if (res.code === 0 && res.data) {
                        var items = res.data.items || [];
                        $.each(items, function(i, item) {
                            var row = {
                                id: item.id,
                                user_id: item.user_id,
                                username: item.username,
                                nickname: item.nickname,
                                status: item.status
                            };
                            if (item.balances) {
                                $.each(item.balances, function(j, b) {
                                    row['score_' + b.code] = b.balance + ' ' + (b.unit || '');
                                });
                            }
                            list.push(row);
                        });
                    }
                    return {
                        "code": res.code === 0 ? 0 : 1,
                        "msg": res.message || "",
                        "count": res.data && res.data.pagination ? res.data.pagination.total : 0,
                        "data": list
                    };
                }
            });
        });

        form.on('submit(account-query)', function(data) {
            table.reload('account-table', { where: data.field, page: { curr: 1 } });
            return false;
        });

        table.on('toolbar(account-table)', function(obj) {
            if (obj.event === 'refresh') {
                table.reload('account-table');
            }
        });

        table.on('tool(account-table)', function(obj) {
            if (obj.event === 'adjust') {
                layer.open({
                    type: 2,
                    title: '积分调整 - ' + obj.data.username,
                    shade: 0.1,
                    area: ['500px', '450px'],
                    content: '/admin/points/accounts/adjust?user_id=' + obj.data.user_id
                });
            }
        });
    });
</script>
</body>
</html>
