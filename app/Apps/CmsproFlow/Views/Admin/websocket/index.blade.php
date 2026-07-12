<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WebSocket 服务配置 - CmsproFlow</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .ws-code-block {
            background: #1e1e1e;
            color: #d4d4d4;
            font-family: "Consolas", "Courier New", monospace;
            font-size: 13px;
            line-height: 1.6;
            padding: 12px 16px;
            margin: 8px 0;
            border-radius: 4px;
            overflow-x: auto;
            white-space: pre;
            border: 1px solid #333;
        }
        .ws-doc-fieldset { margin-bottom: 18px; padding: 15px 20px; border: 1px solid #e6e6e6; border-radius: 4px; }
        .ws-doc-fieldset legend { font-size: 15px; font-weight: 600; color: #1890ff; padding: 0 8px; }
        .ws-doc-fieldset p { margin: 8px 0; }
        .ws-doc-fieldset ul { margin: 8px 0; padding-left: 22px; }
        .ws-doc-fieldset li { margin: 4px 0; }
        .ws-doc-fieldset code { background: #f0f0f0; color: #c7254e; padding: 2px 6px; border-radius: 3px; font-family: "Consolas", monospace; font-size: 90%; }
        .ws-doc-fieldset b { color: #333; }
        .ws-doc-warn { color: #FFB800; }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="layui-tab layui-tab-brief" lay-filter="wsTab">
        <ul class="layui-tab-title">
            <li class="layui-this">基本信息</li>
            <li>Workerman 部署指南</li>
        </ul>
        <div class="layui-tab-content" style="padding:15px 0;">
            <!-- Tab 1: 基本信息 -->
            <div class="layui-tab-item layui-show">
                <!-- 服务状态卡片 -->
                <div class="layui-card">
                    <div class="layui-card-header">服务状态</div>
                    <div class="layui-card-body">
                        <table class="layui-table" lay-size="lg" style="margin:0;">
                            <tr>
                                <td style="width:140px;">当前状态</td>
                                <td style="width:240px;" id="statusBadge"><span class="layui-badge layui-bg-gray">已停止</span></td>
                                <td style="width:140px;">PID</td>
                                <td id="statusPid">-</td>
                            </tr>
                            <tr>
                                <td>监听地址</td>
                                <td id="statusListen">-</td>
                                <td>进程数</td>
                                <td id="statusProcess">-</td>
                            </tr>
                            <tr>
                                <td>Workerman</td>
                                <td colspan="3" id="workermanStatus">-</td>
                            </tr>
                        </table>
                        <div style="margin-top:15px;">
                            <button type="button" class="layui-btn" id="btnStart"><i class="fa fa-play"></i> 启动服务</button>
                            <button type="button" class="layui-btn layui-btn-danger" id="btnStop"><i class="fa fa-stop"></i> 停止服务</button>
                            <button type="button" class="layui-btn layui-btn-primary" id="btnRefresh"><i class="fa fa-refresh"></i> 刷新状态</button>
                        </div>
                    </div>
                </div>

                <!-- 配置表单卡片 -->
                <div class="layui-card">
                    <div class="layui-card-header">服务配置</div>
                    <div class="layui-card-body">
                        <form class="layui-form" action="" lay-filter="configForm">
                            <!-- WebSocket 服务设置分组 -->
                            <fieldset class="layui-elem-field ws-doc-fieldset">
                                <legend>WebSocket 服务设置</legend>
                                <div class="layui-form-item">
                                    <div class="layui-inline">
                                        <label class="layui-form-label">监听地址</label>
                                        <div class="layui-input-inline">
                                            <input type="text" name="ws_host" class="layui-input" placeholder="0.0.0.0" autocomplete="off">
                                        </div>
                                    </div>
                                    <div class="layui-inline">
                                        <label class="layui-form-label">监听端口</label>
                                        <div class="layui-input-inline">
                                            <input type="number" name="ws_port" class="layui-input" placeholder="8000" autocomplete="off">
                                        </div>
                                    </div>
                                    <div class="layui-inline">
                                        <label class="layui-form-label">进程数</label>
                                        <div class="layui-input-inline">
                                            <input type="number" name="ws_process_count" class="layui-input" placeholder="1" min="1" autocomplete="off">
                                        </div>
                                    </div>
                                </div>
                            </fieldset>

                            <!-- 在线执行设置分组 -->
                            <fieldset class="layui-elem-field ws-doc-fieldset">
                                <legend>在线执行设置</legend>
                                <div class="layui-form-item">
                                    <div class="layui-inline">
                                        <label class="layui-form-label">节点超时(秒)</label>
                                        <div class="layui-input-inline">
                                            <input type="number" name="node_timeout" class="layui-input" placeholder="60" min="1" autocomplete="off">
                                        </div>
                                    </div>
                                    <div class="layui-inline">
                                        <label class="layui-form-label">流程超时(秒)</label>
                                        <div class="layui-input-inline">
                                            <input type="number" name="flow_timeout" class="layui-input" placeholder="600" min="1" autocomplete="off">
                                        </div>
                                    </div>
                                    <div class="layui-inline">
                                        <label class="layui-form-label">最大并发</label>
                                        <div class="layui-input-inline">
                                            <input type="number" name="max_concurrent" class="layui-input" placeholder="5" min="1" autocomplete="off">
                                        </div>
                                    </div>
                                </div>
                            </fieldset>

                            <div class="layui-form-item">
                                <div class="layui-input-block">
                                    <button type="submit" class="layui-btn" lay-submit lay-filter="saveConfig"><i class="fa fa-save"></i> 保存配置</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Tab 2: Workerman 部署指南 -->
            <div class="layui-tab-item">
                <div class="layui-card">
                    <div class="layui-card-header"><i class="fa fa-book"></i> Workerman 安装与部署</div>
                    <div class="layui-card-body" style="line-height:1.8;font-size:14px;">
                        <blockquote class="layui-elem-quote" style="border-left-color:#1890ff;">
                            <b>Workerman</b> 是一款高性能的 PHP 异步socket框架，用于支撑本应用的 WebSocket 实时通信。
                            未安装时上方"服务状态"卡片会显示红色"未安装"徽章，需先完成安装才能启动 WS 服务。
                        </blockquote>

                        <fieldset class="layui-elem-field ws-doc-fieldset">
                            <legend>1. 环境要求</legend>
                            <ul>
                                <li>PHP &gt;= 8.3（需包含 <code>pcntl</code>、<code>posix</code> 扩展）</li>
                                <li>Linux/Unix 推荐；Windows 仅支持开发调试，生产环境请使用 Linux</li>
                                <li>已启用 CmsproFlow 应用，并完成数据库迁移</li>
                            </ul>
                            <p style="color:#999;margin-top:8px;">检查扩展：在命令行执行 <code>php -m</code>，确认列表中包含 <code>pcntl</code> 和 <code>posix</code>。</p>
                        </fieldset>

                        <fieldset class="layui-elem-field ws-doc-fieldset">
                            <legend>2. 安装 Workerman</legend>
                            <p>在项目根目录（<code>{{ base_path() }}</code>）执行：</p>
                            <pre class="ws-code-block">composer require workerman/workerman</pre>
                            <p style="margin-top:8px;">安装完成后刷新本页，"服务状态"卡片中的 Workerman 徽章会变为绿色"已安装"。</p>
                        </fieldset>

                        <fieldset class="layui-elem-field ws-doc-fieldset">
                            <legend>3. 启动 / 停止 / 重启 / 状态</legend>
                            <p>本应用提供 Artisan 命令 <code>flow:ws</code> 管理服务：</p>
                            <pre class="ws-code-block"># 启动（前台调试模式，可看到实时日志）
php artisan flow:ws start

# 启动（Linux 后台守护进程模式）
php artisan flow:ws start --daemon

# 停止
php artisan flow:ws stop

# 重启
php artisan flow:ws restart

# 查看运行状态
php artisan flow:ws status</pre>
                            <p style="margin-top:8px;">也可通过本页上方"启动服务 / 停止服务"按钮在 Web 端操作（后台会调用上述命令）。</p>
                        </fieldset>

                        <fieldset class="layui-elem-field ws-doc-fieldset">
                            <legend>4. Linux 生产环境部署</legend>
                            <p><b>方式一：Systemd 服务（推荐）</b></p>
                            <p>创建服务文件 <code>/etc/systemd/system/cmspro-flow-ws.service</code>（请将 <code>/path/to/cmspro/code</code> 替换为实际项目路径，<code>www</code> 替换为实际运行用户）：</p>
                            <pre class="ws-code-block">[Unit]
Description=CmsproFlow WebSocket Service
After=network.target

[Service]
Type=forking
User=www
Group=www
WorkingDirectory=/path/to/cmspro/code
ExecStart=/usr/bin/php artisan flow:ws start --daemon
ExecStop=/usr/bin/php artisan flow:ws stop
Restart=on-failure
RestartSec=5

[Install]
WantedBy=multi-user.target</pre>
                            <p>启用并启动：</p>
                            <pre class="ws-code-block">systemctl daemon-reload
systemctl enable cmspro-flow-ws
systemctl start cmspro-flow-ws
systemctl status cmspro-flow-ws</pre>

                            <p style="margin-top:12px;"><b>方式二：Supervisor 进程守护</b></p>
                            <p>创建配置文件 <code>/etc/supervisor/conf.d/cmspro-flow-ws.conf</code>（同样需替换路径与用户）：</p>
                            <pre class="ws-code-block">[program:cmspro-flow-ws]
command=php artisan flow:ws start
directory=/path/to/cmspro/code
user=www
autostart=true
autorestart=true
startsecs=3
stderr_logfile=/var/log/cmspro-flow-ws.err.log
stdout_logfile=/var/log/cmspro-flow-ws.out.log</pre>
                            <p>加载并启动：</p>
                            <pre class="ws-code-block">supervisorctl reread
supervisorctl update
supervisorctl start cmspro-flow-ws</pre>
                        </fieldset>

                        <fieldset class="layui-elem-field ws-doc-fieldset">
                            <legend>5. Windows 开发环境</legend>
                            <p>Windows 不支持 <code>--daemon</code> 守护进程模式，仅能以前台方式运行：</p>
                            <pre class="ws-code-block">cd {{ base_path() }}
php artisan flow:ws start</pre>
                            <p style="color:#FFB800;margin-top:8px;"><i class="fa fa-warning"></i> Windows 仅建议用于开发调试，生产环境请部署在 Linux 上。</p>
                        </fieldset>

                        <fieldset class="layui-elem-field ws-doc-fieldset">
                            <legend>6. 防火墙与端口放行</legend>
                            <p>WS 服务默认监听 <code>0.0.0.0:8000</code>，需放行对应端口：</p>
                            <pre class="ws-code-block"># CentOS / RHEL
firewall-cmd --permanent --add-port=8000/tcp
firewall-cmd --reload

# Ubuntu / Debian
ufw allow 8000/tcp

# 宝塔面板：安全 → 放行端口 8000</pre>
                            <p style="margin-top:8px;">如需通过 Nginx 反向代理 WebSocket（推荐生产环境），在 server 配置中添加：</p>
                            <pre class="ws-code-block">location /ws {
    proxy_pass http://127.0.0.1:8000;
    proxy_http_version 1.1;
    proxy_set_header Upgrade $http_upgrade;
    proxy_set_header Connection "upgrade";
    proxy_set_header Host $host;
    proxy_set_header X-Real-IP $remote_addr;
    proxy_read_timeout 600s;
}</pre>
                        </fieldset>

                        <fieldset class="layui-elem-field ws-doc-fieldset">
                            <legend>7. 常见问题</legend>
                            <p><b>Q: 启动报错 "Class 'Workerman\Worker' not found"？</b></p>
                            <p>A: 未安装 Workerman，执行 <code>composer require workerman/workerman</code>。</p>

                            <p style="margin-top:8px;"><b>Q: 启动报错 "pcntl_signal() not found"？</b></p>
                            <p>A: PHP 缺少 pcntl 扩展。Linux 编译 PHP 时加 <code>--enable-pcntl</code>；Windows 不支持 pcntl，仅能用于调试。</p>

                            <p style="margin-top:8px;"><b>Q: 启动报错 "Address already in use"？</b></p>
                            <p>A: 端口被占用。执行 <code>php artisan flow:ws stop</code> 停止旧进程，或修改本页"监听端口"配置后重启。</p>

                            <p style="margin-top:8px;"><b>Q: 服务启动但客户端连不上？</b></p>
                            <p>A: 1) 检查防火墙是否放行端口；2) 检查云服务器安全组；3) 若用 Nginx 反代，确认反代配置正确。</p>

                            <p style="margin-top:8px;"><b>Q: Web 端点击"启动服务"没反应？</b></p>
                            <p>A: Web 端启动依赖 PHP 进程拥有执行命令行权限，部分环境可能受限。建议直接 SSH 登录服务器执行 <code>php artisan flow:ws start --daemon</code>。</p>
                        </fieldset>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
    layui.use(['form', 'layer', 'element', 'jquery'], function(){
        var form = layui.form;
        var layer = layui.layer;
        var element = layui.element;
        var $ = layui.jquery;
        var refreshTimer = null;

        // 全局AJAX设置：CSRF令牌 + 登录超时自动跳转
        $.ajaxSetup({
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            statusCode: {
                401: function(){
                    layer.msg('登录已过期，请重新登录', {icon:2,time:1500}, function(){
                        top.location.href='/admin/login';
                    });
                }
            }
        });

        // 加载配置表单数据
        function loadConfig(){
            $.get('/admin/cmspro/flow/websocket/config', function(res){
                if(res.code === 0){
                    var c = res.data;
                    $('input[name="ws_host"]').val(c.ws_host);
                    $('input[name="ws_port"]').val(c.ws_port);
                    $('input[name="ws_process_count"]').val(c.ws_process_count);
                    $('input[name="node_timeout"]').val(c.node_timeout);
                    $('input[name="flow_timeout"]').val(c.flow_timeout);
                    $('input[name="max_concurrent"]').val(c.max_concurrent);
                } else {
                    layer.msg(res.message || res.msg || '加载配置失败', {icon:2});
                }
            });
        }

        // 刷新服务状态
        function refreshStatus(){
            $.get('/admin/cmspro/flow/websocket/status', function(res){
                if(res.code === 0){
                    var d = res.data;
                    // 更新状态徽章与PID
                    if(d.status === 'running'){
                        $('#statusBadge').html('<span class="layui-badge layui-bg-green">运行中</span>');
                        $('#statusPid').text(d.pid);
                    } else {
                        $('#statusBadge').html('<span class="layui-badge layui-bg-gray">已停止</span>');
                        $('#statusPid').text('-');
                    }
                    // 更新监听信息与进程数
                    $('#statusListen').text(d.host + ':' + d.port);
                    $('#statusProcess').text(d.process_count);
                    // 更新 Workerman 安装状态
                    if(d.workerman_installed){
                        $('#workermanStatus').html('<span class="layui-badge layui-bg-green">已安装</span>');
                    } else {
                        $('#workermanStatus').html('<span class="layui-badge layui-bg-red">未安装</span> <small class="layui-bg-gray" style="padding:2px 6px;border-radius:2px;">请执行 composer require workerman/workerman</small>');
                    }
                }
            });
        }

        // 保存配置
        form.on('submit(saveConfig)', function(data){
            $.post('/admin/cmspro/flow/websocket/config', data.field, function(res){
                layer.msg(res.message || res.msg || '保存成功', {icon: res.code===0?1:2});
                if(res.code === 0){
                    refreshStatus();
                }
            });
            return false;
        });

        // 启动服务
        $('#btnStart').click(function(){
            var btn = $(this);
            btn.attr('disabled', true).addClass('layui-btn-disabled');
            $.post('/admin/cmspro/flow/websocket/start', function(res){
                layer.msg(res.message || res.msg || '操作完成', {icon: res.code===0?1:2});
                btn.attr('disabled', false).removeClass('layui-btn-disabled');
                setTimeout(refreshStatus, 1000);
            }).fail(function(){
                btn.attr('disabled', false).removeClass('layui-btn-disabled');
            });
        });

        // 停止服务
        $('#btnStop').click(function(){
            var btn = $(this);
            btn.attr('disabled', true).addClass('layui-btn-disabled');
            $.post('/admin/cmspro/flow/websocket/stop', function(res){
                layer.msg(res.message || res.msg || '操作完成', {icon: res.code===0?1:2});
                btn.attr('disabled', false).removeClass('layui-btn-disabled');
                setTimeout(refreshStatus, 1000);
            }).fail(function(){
                btn.attr('disabled', false).removeClass('layui-btn-disabled');
            });
        });

        // 手动刷新状态
        $('#btnRefresh').click(function(){
            refreshStatus();
            layer.msg('已刷新', {icon:1, time:800});
        });

        // 初始化：加载配置 + 刷新状态
        loadConfig();
        refreshStatus();
        // 自动刷新状态：每 5 秒一次
        refreshTimer = setInterval(refreshStatus, 5000);
    });
</script>
</body>
</html>
