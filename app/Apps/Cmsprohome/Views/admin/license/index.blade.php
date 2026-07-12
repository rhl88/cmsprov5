<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>授权管理</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">
            <span>授权域名管理</span>
        </div>
        <div class="layui-card-body">
            <!-- 搜索筛选栏 -->
            <form class="layui-form" action="">
                <div class="layui-inline">
                    <div class="layui-input-inline" style="width: 250px;">
                        <input type="text" id="searchKeyword" name="keyword"
                               placeholder="域名/客户名称" autocomplete="off" class="layui-input">
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline" style="width: 150px;">
                        <select id="searchLicenseType" name="license_type" lay-search>
                            <option value="">全部类型</option>
                            <option value="企业版">企业版</option>
                            <option value="专业版">专业版</option>
                            <option value="个人版">个人版</option>
                        </select>
                    </div>
                </div>
                <div class="layui-inline">
                    <div class="layui-input-inline" style="width: 120px;">
                        <select id="searchStatus" name="status">
                            <option value="">全部状态</option>
                            <option value="1">启用</option>
                            <option value="0">禁用</option>
                        </select>
                    </div>
                </div>
                <div class="layui-inline">
                    <button type="button" class="layui-btn layui-btn-normal" onclick="doSearch()">
                        <i class="layui-icon layui-icon-search"></i> 搜索
                    </button>
                    <button type="button" class="layui-btn layui-btn-warm" onclick="resetSearch()">
                        <i class="layui-icon layui-icon-refresh"></i> 重置
                    </button>
                    <button type="button" class="layui-btn" onclick="addLicense()">
                        <i class="layui-icon layui-icon-add-1"></i> 新增授权
                    </button>
                </div>
            </form>

            <!-- 数据表格 -->
            <table id="licenseTable" lay-filter="licenseTable"></table>
        </div>
    </div>
</div>

<!-- 操作列工具条模板 -->
<script type="text/html" id="tableToolbar">
@verbatim
<div class="layui-btn-container">
    <a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="edit">编辑</a>
    <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="delete">删除</a>
</div>
@endverbatim
</script>

<!-- 状态模板 -->
@verbatim
<script type="text/html" id="statusTpl">
    {{# if(d.status === 1){ }}
    <span class="layui-badge layui-bg-green">启用</span>
    {{# } else { }}
    <span class="layui-badge">禁用</span>
    {{# } }}
</script>
@endverbatim

<!-- 授权类型模板 -->
@verbatim
<script type="text/html" id="typeTpl">
    {{# if(d.license_type === '企业版'){ }}
    <span class="layui-badge layui-bg-blue">{{ d.license_type }}</span>
    {{# } else if(d.license_type === '专业版'){ }}
    <span class="layui-badge layui-bg-orange">{{ d.license_type }}</span>
    {{# } else { }}
    <span class="layui-badge layui-bg-gray">{{ d.license_type || '-' }}</span>
    {{# } }}
</script>
@endverbatim

<!-- 到期时间模板 -->
@verbatim
<script type="text/html" id="expiresTpl">
    {{#
        var days = -1;
        if(d.expires_at){
            var now = new Date();
            var exp = new Date(d.expires_at.replace(/-/g, '/'));
            days = Math.floor((exp.getTime() - now.getTime()) / (1000 * 60 * 60 * 24));
        }
    }}
    {{# if(days < 0){ }}
    <span style="color:#999;">{{ d.expires_at }} (已过期)</span>
    {{# } else if(days <= 7){ }}
    <span style="color:#FF5722;">{{ d.expires_at }} ({{days}}天后到期)</span>
    {{# } else { }}
    <span>{{ d.expires_at }}</span>
    {{# } }}
</script>
@endverbatim

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['table', 'form', 'layer', 'jquery'], function () {
    var table = layui.table;
    var form = layui.form;
    var layer = layui.layer;
    var $ = layui.jquery;

    // 设置全局 CSRF Token
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        }
    });

    /**
     * 获取搜索参数
     */
    function getSearchParams() {
        return {
            keyword: $('#searchKeyword').val().trim(),
            license_type: $('#searchLicenseType').val(),
            status: $('#searchStatus').val()
        };
    }

    /**
     * 执行搜索
     */
    window.doSearch = function () {
        table.reload('licenseTable', {
            page: { curr: 1 },
            where: getSearchParams()
        });
    };

    /**
     * 重置搜索条件
     */
    window.resetSearch = function () {
        $('#searchKeyword').val('');
        $('#searchLicenseType').val('');
        $('#searchStatus').val('');
        form.render('select');
        doSearch();
    };

    /**
     * 新增授权（弹出表单层）
     */
    window.addLicense = function () {
        layer.open({
            type: 2,
            title: '新增授权',
            shade: 0.3,
            area: ['600px', '500px'],
            content: '/admin/cmsprohome/license/form',
            end: function () {
                table.reload('licenseTable');
            }
        });
    };

    /**
     * 编辑授权（弹出表单层）
     *
     * @param {number} id 授权记录 ID
     */
    window.editLicense = function (id) {
        layer.open({
            type: 2,
            title: '编辑授权',
            shade: 0.3,
            area: ['600px', '500px'],
            content: '/admin/cmsprohome/license/form?id=' + id,
            end: function () {
                table.reload('licenseTable');
            }
        });
    };

    /**
     * 删除授权（二次确认后执行）
     *
     * @param {number} id 授权记录 ID
     * @param {string} domain 授权域名（用于确认提示）
     */
    window.deleteLicense = function (id, domain) {
        layer.confirm(
            '确定要删除域名「' + domain + '」的授权吗？',
            { icon: 3, title: '操作提示', btn: ['确定', '取消'] },
            function (index) {
                layer.close(index);
                var loadingIdx = layer.load(1);
                $.ajax({
                    url: '/admin/cmsprohome/api/license/' + id,
                    type: 'DELETE',
                    dataType: 'json',
                    success: function (res) {
                        layer.close(loadingIdx);
                        if (res.code === 0) {
                            layer.msg(res.message || '删除成功', { icon: 1, time: 1200 }, function () {
                                table.reload('licenseTable');
                            });
                        } else {
                            layer.msg(res.message || '删除失败', { icon: 2, time: 2000 });
                        }
                    },
                    error: function () {
                        layer.close(loadingIdx);
                        layer.msg('请求失败，请稍后重试', { icon: 2, time: 2000 });
                    }
                });
            }
        );
    };

    /**
     * 批量更新状态（启用/禁用）
     *
     * @param {number} status 目标状态：1=启用，0=禁用
     * @param {string} actionName 操作名称（用于提示文案）
     */
    window.batchUpdateStatus = function (status, actionName) {
        var checkStatus = table.checkStatus('licenseTable');
        var selectedData = checkStatus.data;

        if (!selectedData || selectedData.length === 0) {
            layer.msg('请先选择要操作的记录', { icon: 3, time: 1500 });
            return;
        }

        var ids = selectedData.map(function (item) {
            return item.id;
        });

        layer.confirm(
            '确定要对选中的 ' + ids.length + ' 条记录执行' + actionName + '操作吗？',
            { icon: 3, title: '批量操作', btn: ['确定', '取消'] },
            function (index) {
                layer.close(index);
                var loadingIdx = layer.load(1);
                $.ajax({
                    url: '/admin/cmsprohome/api/license/batch-status',
                    type: 'POST',
                    dataType: 'json',
                    contentType: 'application/json',
                    data: JSON.stringify({ ids: ids, status: status }),
                    success: function (res) {
                        layer.close(loadingIdx);
                        if (res.code === 0) {
                            layer.msg(res.message || actionName + '成功', { icon: 1, time: 1200 }, function () {
                                table.reload('licenseTable');
                            });
                        } else {
                            layer.msg(res.message || actionName + '失败', { icon: 2, time: 2000 });
                        }
                    },
                    error: function () {
                        layer.close(loadingIdx);
                        layer.msg('请求失败，请稍后重试', { icon: 2, time: 2000 });
                    }
                });
            }
        );
    };

    // ==================== 渲染数据表格 ====================
    table.render({
        elem: '#licenseTable',
        url: '/admin/cmsprohome/api/license',
        page: true,
        limit: 20,
        limits: [10, 20, 50, 100],
        where: getSearchParams(),
        cols: [[
            { type: 'checkbox' },
            { field: 'id', title: 'ID', width: 60, align: 'center', sort: true },
            { field: 'domain', title: '授权域名', minWidth: 160 },
            { field: 'license_type', title: '授权类型', width: 100, align: 'center', templet: '#typeTpl' },
            { field: 'customer_name', title: '客户名称', minWidth: 140 },
            { field: 'authorized_at', title: '授权时间', width: 160, align: 'center', sort: true },
            { field: 'expires_at', title: '到期时间', width: 180, align: 'center', templet: '#expiresTpl' },
            { field: 'status', title: '状态', width: 80, align: 'center', templet: '#statusTpl' },
            { field: 'created_at', title: '创建时间', width: 160, align: 'center', sort: true },
            { title: '操作', width: 130, align: 'center', toolbar: '#tableToolbar' }
        ]],
        parseData: function (res) {
            return {
                code: res.code === 0 ? 0 : res.code,
                msg: res.message || '',
                count: res.data && res.data.total ? res.data.total : 0,
                data: res.data && res.data.data ? res.data.data : []
            };
        }
    });

    // ==================== 监听工具条事件 ====================
    table.on('tool(licenseTable)', function (obj) {
        var data = obj.data;
        if (obj.event === 'edit') {
            editLicense(data.id);
        } else if (obj.event === 'delete') {
            deleteLicense(data.id, data.domain);
        }
    });

    // 支持回车键触发搜索
    $('#searchKeyword').on('keydown', function (e) {
        if (e.keyCode === 13) {
            e.preventDefault();
            doSearch();
        }
    });
});
</script>
</body>
</html>
