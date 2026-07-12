<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>用户中心 - 站点配置</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">站点配置</div>
        <div class="layui-card-body">
            <form class="layui-form" lay-filter="setting-form">
                <div class="layui-form-item">
                    <label class="layui-form-label">站点角色</label>
                    <div class="layui-input-inline">
                        <select name="site_role" lay-filter="site_role">
                            <option value="master">主站</option>
                            <option value="slave">从站</option>
                        </select>
                    </div>
                    <div class="layui-form-mid layui-word-aux">切换后需刷新缓存生效</div>
                </div>

                <!-- 主站配置 -->
                <div id="master-config">
                    <div class="layui-form-item">
                        <label class="layui-form-label">自动授权</label>
                        <div class="layui-input-inline">
                            <input type="checkbox" name="auto_approve" lay-skin="switch" lay-text="开启|关闭" value="1">
                        </div>
                        <div class="layui-form-mid layui-word-aux">从站请求授权时自动批准</div>
                    </div>
                    <div class="layui-form-item">
                        <label class="layui-form-label">全量同步</label>
                        <div class="layui-input-inline">
                            <input type="checkbox" name="sync_on_login" lay-skin="switch" lay-text="开启|关闭" value="1">
                        </div>
                        <div class="layui-form-mid layui-word-aux">用户登录时触发全量数据同步</div>
                    </div>
                    <div class="layui-form-item">
                        <label class="layui-form-label">推送重试</label>
                        <div class="layui-input-inline">
                            <input type="number" name="webhook_retry" placeholder="重试次数" class="layui-input" min="0" max="10">
                        </div>
                        <div class="layui-form-mid layui-word-aux">推送失败后Webhook重试的最大重试次数</div>
                    </div>
                </div>

                <!-- 从站配置 -->
                <div id="slave-config" style="display:none;">
                    <div class="layui-form-item">
                        <label class="layui-form-label">主站地址</label>
                        <div class="layui-input-inline" style="width:360px;">
                            <input type="text" name="master_url" placeholder="https://master.example.com" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-form-item">
                        <label class="layui-form-label">应用ID</label>
                        <div class="layui-input-inline" style="width:360px;">
                            <input type="text" name="master_app_id" placeholder="uc_xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-form-item">
                        <label class="layui-form-label">应用密钥</label>
                        <div class="layui-input-inline" style="width:360px;">
                            <input type="password" name="master_app_secret" placeholder="从主站获取的应用密钥" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-form-item">
                        <label class="layui-form-label">数据同步</label>
                        <div class="layui-input-inline">
                            <input type="checkbox" name="sync_enabled" lay-skin="switch" lay-text="开启|关闭" value="1">
                        </div>
                    </div>
                    <div class="layui-form-item">
                        <label class="layui-form-label">同步类型</label>
                        <div class="layui-input-inline">
                            <select name="sync_types">
                                <option value="all">全部</option>
                                <option value="user">用户数据</option>
                                <option value="points">积分数据</option>
                                <option value="finance">财务数据</option>
                            </select>
                        </div>
                    </div>
                    <div class="layui-form-item">
                        <label class="layui-form-label"></label>
                        <div class="layui-input-inline">
                            <button type="button" class="layui-btn layui-btn-warm" id="btn-test-connection">
                                <i class="layui-icon layui-icon-connection"></i> 连接测试
                            </button>
                        </div>
                    </div>
                </div>

                <div class="layui-form-item">
                    <div class="layui-input-block">
                        <button class="layui-btn" lay-submit lay-filter="setting-save">
                            <i class="layui-icon layui-icon-ok"></i> 保存配置
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
    layui.use(['form', 'jquery'], function() {
        var form = layui.form;
        var $ = layui.jquery;

        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            }
        });

        // 切换主站/从站配置区域
        function toggleConfig(role) {
            if (role === 'master') {
                $('#master-config').show();
                $('#slave-config').hide();
            } else {
                $('#master-config').hide();
                $('#slave-config').show();
            }
        }

        // 加载配置数据
        $.get('/admin/cmspro/usercenter/api/setting', function(res) {
            if (res.code === 0 && res.data) {
                var data = res.data;
                form.val('setting-form', {
                    site_role: data.site_role || 'master',
                    auto_approve: data.auto_approve === '1',
                    sync_on_login: data.sync_on_login === '1',
                    webhook_retry: data.webhook_retry || '3',
                    master_url: data.master_url || '',
                    master_app_id: data.master_app_id || '',
                    master_app_secret: data.master_app_secret || '',
                    sync_enabled: data.sync_enabled === '1',
                    sync_types: data.sync_types || 'all'
                });
                toggleConfig(data.site_role || 'master');
                form.render();
            }
        });

        // 监听站点角色切换
        form.on('select(site_role)', function(data) {
            toggleConfig(data.value);
        });

        // 保存配置
        form.on('submit(setting-save)', function(data) {
            var field = data.field;
            // 处理开关字段：未勾选时不提交值
            if (!field.auto_approve) field.auto_approve = '0';
            if (!field.sync_on_login) field.sync_on_login = '0';
            if (!field.sync_enabled) field.sync_enabled = '0';

            var loading = layer.load();
            $.ajax({
                url: '/admin/cmspro/usercenter/api/setting',
                type: 'PUT',
                dataType: 'json',
                data: field,
                success: function(res) {
                    layer.close(loading);
                    if (res.code === 0) {
                        layer.msg(res.message || '保存成功', { icon: 1, time: 2000 });
                    } else {
                        layer.msg(res.message || '保存失败', { icon: 2, time: 2000 });
                    }
                },
                error: function() {
                    layer.close(loading);
                    layer.msg('请求失败', { icon: 2, time: 2000 });
                }
            });
            return false;
        });

        // 连接测试
        $('#btn-test-connection').on('click', function() {
            var field = form.val('setting-form');
            if (!field.master_url) {
                layer.msg('请先填写主站地址', { icon: 0, time: 1500 });
                return;
            }
            var loading = layer.load();
            $.ajax({
                url: '/admin/cmspro/usercenter/api/test-connection',
                type: 'POST',
                dataType: 'json',
                data: {
                    master_url: field.master_url,
                    master_app_id: field.master_app_id,
                    master_app_secret: field.master_app_secret
                },
                success: function(res) {
                    layer.close(loading);
                    if (res.code === 0) {
                        layer.msg(res.message || '连接成功', { icon: 1, time: 2000 });
                    } else {
                        layer.msg(res.message || '连接失败', { icon: 2, time: 3000 });
                    }
                },
                error: function() {
                    layer.close(loading);
                    layer.msg('请求失败', { icon: 2, time: 2000 });
                }
            });
        });
    });
</script>
</body>
</html>
