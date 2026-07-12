<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ASR配置</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
        .install-pre {
            background: #f6f8fa;
            padding: 12px 15px;
            border-radius: 4px;
            overflow-x: auto;
            font-family: Consolas, Monaco, monospace;
            font-size: 13px;
            color: #24292e;
            margin: 8px 0;
            line-height: 1.6;
        }
        .install-pre code { background: none; padding: 0; color: inherit; }
        .install-step { margin-bottom: 12px; padding-left: 4px; }
        .install-step .step-num {
            display: inline-block;
            min-width: 22px;
            height: 22px;
            line-height: 22px;
            text-align: center;
            background: #1E9FFF;
            color: #fff;
            border-radius: 50%;
            font-size: 12px;
            margin-right: 8px;
            vertical-align: middle;
        }
        .install-step .step-text { display: inline-block; vertical-align: middle; width: calc(100% - 36px); }
        .install-warn {
            background: #fff7e6;
            border-left: 3px solid #ffb800;
            padding: 10px 15px;
            margin: 10px 0;
            color: #8c6d1f;
            font-size: 13px;
            border-radius: 0 4px 4px 0;
        }
        .install-info {
            background: #e8f4ff;
            border-left: 3px solid #1E9FFF;
            padding: 10px 15px;
            margin: 10px 0;
            color: #1a5276;
            font-size: 13px;
            border-radius: 0 4px 4px 0;
        }
        .install-code-inline {
            background: #f0f0f0;
            padding: 2px 6px;
            border-radius: 3px;
            font-family: Consolas, Monaco, monospace;
            font-size: 12px;
            color: #c7254e;
        }
        .install-table { width: 100%; border-collapse: collapse; margin: 8px 0; font-size: 13px; }
        .install-table th, .install-table td { border: 1px solid #e6e6e6; padding: 8px 12px; text-align: left; }
        .install-table th { background: #f2f2f2; font-weight: 600; }
        .install-table code { background: #f0f0f0; padding: 2px 6px; border-radius: 3px; color: #c7254e; font-size: 12px; }
    </style>
</head>
<body>
<div class="pear-container">

    <div class="layui-card">
        <div class="layui-card-header">
            <i class="fa fa-heartbeat"></i> 服务实时状态
            <button type="button" class="layui-btn layui-btn-sm layui-btn-normal" style="float:right;margin-top:8px;" id="refreshStatusBtn">
                <i class="fa fa-refresh"></i> 刷新
            </button>
        </div>
        <div class="layui-card-body">
            <div id="statusOnline" style="@if(empty($status)) display:none; @endif">
                <div class="layui-row layui-col-space15">
                    <div class="layui-col-md3">
                        <div class="layui-bg-blue" style="padding:15px;border-radius:5px;color:#fff;">
                            <div style="font-size:12px;opacity:.8;">进程 PID</div>
                            <div style="font-size:22px;font-weight:bold;" id="statusPid">{{ $status['pid'] ?? '-' }}</div>
                        </div>
                    </div>
                    <div class="layui-col-md3">
                        <div class="layui-bg-green" style="padding:15px;border-radius:5px;color:#fff;">
                            <div style="font-size:12px;opacity:.8;">内存占用</div>
                            <div style="font-size:22px;font-weight:bold;"><span id="statusMemory">{{ $status['memory_mb'] ?? '-' }}</span> MB</div>
                        </div>
                    </div>
                    <div class="layui-col-md3">
                        <div class="layui-bg-orange" style="padding:15px;border-radius:5px;color:#fff;">
                            <div style="font-size:12px;opacity:.8;">当前模型</div>
                            <div style="font-size:22px;font-weight:bold;" id="statusModel">{{ $status['current_model'] ?? '-' }}</div>
                        </div>
                    </div>
                    <div class="layui-col-md3">
                        <div class="layui-bg-gray" style="padding:15px;border-radius:5px;color:#fff;">
                            <div style="font-size:12px;opacity:.8;">推理设备</div>
                            <div style="font-size:22px;font-weight:bold;" id="statusDevice">{{ $status['device'] ?? '-' }}</div>
                        </div>
                    </div>
                </div>
                @if(!empty($runningConfig))
                <div style="margin-top:15px;color:#666;font-size:13px;">
                    模型目录：{{ $runningConfig['model_root'] ?? '-' }} ｜ 量化模式：{{ $runningConfig['compute_type'] ?? '-' }} ｜ VAD：{{ !empty($runningConfig['vad_filter']) ? '开启' : '关闭' }} ｜ Beam Size：{{ $runningConfig['beam_size'] ?? '-' }} ｜ 监听：{{ $runningConfig['host'] ?? '-' }}:{{ $runningConfig['port'] ?? '-' }}
                </div>
                @endif
            </div>
            <div id="statusOffline" style="@if(!empty($status)) display:none; @endif padding:20px;text-align:center;color:#999;">
                <i class="fa fa-exclamation-triangle" style="font-size:32px;"></i>
                <p style="margin-top:10px;">ASR服务未启动或不可达，请先切换到「ASR 安装」Tab 按教程部署 Python 服务，再回到「ASR 配置」填入服务地址</p>
            </div>
        </div>
    </div>

    <div class="layui-tab layui-tab-brief" lay-filter="asrTab">
        <ul class="layui-tab-title">
            <li class="layui-this"><i class="fa fa-cog"></i> ASR 配置</li>
            <li><i class="fa fa-book"></i> ASR 安装</li>
        </ul>
        <div class="layui-tab-content">

            <div class="layui-tab-item layui-show">
                <div class="layui-card">
                    <div class="layui-card-header"><i class="fa fa-cog"></i> ASR 配置</div>
                    <div class="layui-card-body">
                        <form class="layui-form" lay-filter="asrConfigForm" style="max-width:680px;">
                            <div class="layui-form-item">
                                <label class="layui-form-label">API地址</label>
                                <div class="layui-input-block">
                                    <input type="text" name="api_url" value="{{ $dbConfig->api_url ?? '' }}" required lay-verify="required" lay-reqtext="请输入ASR服务地址" class="layui-input" placeholder="如 http://127.0.0.1:8000">
                                </div>
                            </div>

                            <div class="layui-form-item">
                                <label class="layui-form-label">转写模型</label>
                                <div class="layui-input-block">
                                    <select name="model_name" lay-verify="required" lay-reqtext="请选择模型">
                                        @foreach($modelList as $m)
                                        <option value="{{ $m }}" {{ ($dbConfig->model_name ?? '') === $m ? 'selected' : '' }}>{{ $m }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="layui-form-item">
                                <label class="layui-form-label">VAD静音过滤</label>
                                <div class="layui-input-block" style="padding-top:10px;">
                                    <input type="checkbox" name="vad_filter" value="1" lay-skin="switch" lay-text="开启|关闭" {{ !empty($dbConfig->vad_filter) ? 'checked' : '' }}>
                                    <span style="margin-left:10px;color:#999;font-size:13px;">开启后可加速长音频处理</span>
                                </div>
                            </div>

                            <div class="layui-form-item">
                                <label class="layui-form-label">Beam Size</label>
                                <div class="layui-input-block">
                                    <input type="number" name="beam_size" value="{{ $dbConfig->beam_size ?? 5 }}" min="1" max="10" required lay-verify="required|number" class="layui-input" placeholder="1-10，精度越高越准但越慢">
                                </div>
                            </div>

                            <div class="layui-form-item">
                                <label class="layui-form-label">语言代码</label>
                                <div class="layui-input-block">
                                    <input type="text" name="language" value="{{ $dbConfig->language ?? 'zh' }}" required lay-verify="required" class="layui-input" placeholder="如 zh / en / ja">
                                </div>
                            </div>

                            <div class="layui-form-item">
                                <label class="layui-form-label">超时时间(秒)</label>
                                <div class="layui-input-block">
                                    <input type="number" name="timeout" value="{{ $dbConfig->timeout ?? 300 }}" min="10" max="3600" required lay-verify="required|number" class="layui-input" placeholder="请求超时秒数，长音频建议300以上">
                                </div>
                            </div>

                            <div class="layui-form-item">
                                <div class="layui-input-block">
                                    <button type="button" class="layui-btn" id="saveBtn"><i class="fa fa-save"></i> 保存并同步</button>
                                    <button type="button" class="layui-btn layui-btn-normal" id="testBtn"><i class="fa fa-plug"></i> 测试连接</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="layui-tab-item">
                <div class="layui-card">
                    <div class="layui-card-header"><i class="fa fa-info-circle"></i> 概述</div>
                    <div class="layui-card-body">
                        <p style="color:#666;line-height:1.8;font-size:14px;">
                            本应用配套独立的本地 Python ASR 推理服务，基于 <strong>Faster-Whisper + FastAPI</strong> 实现。Laravel 端不启动 Python 服务，由部署方独立运行，两者通过 HTTP 对接。
                        </p>
                        <div class="install-info">
                            <i class="fa fa-exclamation-circle"></i> 服务脚本位于应用目录内：<span class="install-code-inline">app/Apps/CmsproVideoanalysis/PythonAsr/</span>，已内置一键部署脚本，无需手动安装 Python 依赖。
                        </div>
                        <div style="margin-top:10px;">
                            <table class="install-table">
                                <thead>
                                    <tr><th style="width:200px;">文件</th><th>用途</th></tr>
                                </thead>
                                <tbody>
                                    <tr><td><code>install.bat</code> / <code>install.sh</code></td><td>一键部署：自动检测并安装 Python 3.12 + ffmpeg + 创建 venv + 安装依赖</td></tr>
                                    <tr><td><code>download_model.bat</code> / <code>download_model.sh</code></td><td>下载 medium 模型（走国内镜像）</td></tr>
                                    <tr><td><code>start.bat</code> / <code>start.sh</code></td><td>启动 ASR 服务</td></tr>
                                    <tr><td><code>asr_server.py</code></td><td>ASR 服务主程序（FastAPI + Faster-Whisper）</td></tr>
                                    <tr><td><code>.env.example</code> / <code>.env</code></td><td>配置文件（MODEL_ROOT / DEVICE / BIND_HOST 等）</td></tr>
                                    <tr><td><code>requirements.txt</code></td><td>Python 依赖清单</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="layui-card">
                    <div class="layui-card-header"><i class="fa fa-cubes"></i> 环境要求</div>
                    <div class="layui-card-body">
                        <table class="install-table">
                            <thead>
                                <tr><th style="width:180px;">依赖项</th><th>说明</th></tr>
                            </thead>
                            <tbody>
                                <tr><td>Python</td><td>3.10 及以上版本</td></tr>
                                <tr><td>ffmpeg</td><td>音频解码依赖，必须安装并加入系统 PATH</td></tr>
                                <tr><td>faster-whisper 模型</td><td>tiny / base / small / medium 任选其一（16G 内存推荐 medium）</td></tr>
                                <tr><td>Python 依赖包</td><td>faster-whisper、fastapi、uvicorn、python-multipart、python-dotenv、psutil</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="layui-card">
                    <div class="layui-card-header"><i class="fa fa-windows"></i> Windows 一键部署（推荐）</div>
                    <div class="layui-card-body">
                        <div class="install-info">
                            <i class="fa fa-magic"></i> 应用目录已内置自动部署脚本，按顺序执行以下 3 个脚本即可完成全部部署：
                        </div>

                        <div class="install-step">
                            <span class="step-num">1</span>
                            <span class="step-text"><strong>运行 install.bat</strong>（自动检测并安装 Python 3.12 + ffmpeg + 创建 venv + 安装依赖）</span>
                            <pre class="install-pre"><code>cd {{ base_path('app/Apps/CmsproVideoanalysis/PythonAsr') }}
install.bat</code></pre>
                            <div class="install-note">脚本会自动用 winget 安装缺失的 Python 3.12 和 ffmpeg，安装后需关闭窗口重新运行。可能需要运行 2 次：第 1 次安装 ffmpeg，第 2 次创建 venv + 安装依赖。</div>
                        </div>

                        <div class="install-step">
                            <span class="step-num">2</span>
                            <span class="step-text"><strong>运行 download_model.bat</strong>（下载 medium 模型约 1.5GB，走国内镜像）</span>
                            <pre class="install-pre"><code>download_model.bat</code></pre>
                            <div class="install-note">模型下载至 .env 中 MODEL_ROOT 指定的目录（默认 D:/ai_models/medium）。</div>
                        </div>

                        <div class="install-step">
                            <span class="step-num">3</span>
                            <span class="step-text"><strong>运行 start.bat</strong>（启动 ASR 服务）</span>
                            <pre class="install-pre"><code>start.bat</code></pre>
                            <div class="install-note">看到 <span class="install-code-inline">Uvicorn running on http://127.0.0.1:8000</span> 表示启动成功，窗口需保持打开。</div>
                        </div>

                        <div class="install-step">
                            <span class="step-num">4</span>
                            <span class="step-text">回到「ASR 配置」Tab，填入 <span class="install-code-inline">http://127.0.0.1:8000</span>，点击「保存并同步」并测试连接</span>
                        </div>
                    </div>
                </div>

                <div class="layui-card">
                    <div class="layui-card-header"><i class="fa fa-linux"></i> Linux 服务器部署</div>
                    <div class="layui-card-body">
                        <div class="install-info">
                            <i class="fa fa-magic"></i> 应用目录已内置自动部署脚本，按顺序执行即可：
                        </div>

                        <div class="install-step">
                            <span class="step-num">1</span>
                            <span class="step-text"><strong>运行 install.sh</strong>（自动检测 Python/ffmpeg，缺失自动 apt/yum 安装，创建 venv + 安装依赖）</span>
                            <pre class="install-pre"><code>cd {{ base_path('app/Apps/CmsproVideoanalysis/PythonAsr') }}
bash install.sh</code></pre>
                            <div class="install-note">脚本会自动安装 ffmpeg（apt/yum），创建 venv，安装依赖，生成 .env。结尾会询问是否安装 systemd 托管服务。也可将本目录拷贝到任意位置（如 <span class="install-code-inline">/opt/asr</span>）后运行。</div>
                        </div>

                        <div class="install-step">
                            <span class="step-num">2</span>
                            <span class="step-text"><strong>运行 download_model.sh</strong>（下载 medium 模型约 1.5GB，走国内镜像）</span>
                            <pre class="install-pre"><code>bash download_model.sh</code></pre>
                            <div class="install-note">脚本自动读取 .env 中 MODEL_ROOT 配置值，下载至 <span class="install-code-inline">&lt;MODEL_ROOT&gt;/medium</span>（默认 <span class="install-code-inline">/opt/ai_models/medium</span>）。</div>
                        </div>

                        <div class="install-step">
                            <span class="step-num">3</span>
                            <span class="step-text"><strong>启动服务</strong>（前台调试用 start.sh，生产环境用 systemd）</span>
                            <pre class="install-pre"><code># 前台调试
bash start.sh

# 生产环境（install.sh 已安装 systemd 时）
sudo systemctl start asr
sudo systemctl status asr</code></pre>
                        </div>

                        <div class="install-step">
                            <span class="step-num">4</span>
                            <span class="step-text">回到「ASR 配置」Tab，填入 <span class="install-code-inline">http://127.0.0.1:8000</span>（同机部署）或服务器 IP，保存测试连接</span>
                        </div>

                        <div class="install-warn" style="margin-top:15px;">
                            <i class="fa fa-info-circle"></i> 若 install.sh 未自动安装 systemd，可手动创建 <span class="install-code-inline">/etc/systemd/system/asr.service</span>（以下 <span class="install-code-inline">/opt/asr</span> 为示例路径，请按实际部署目录替换）：
                        </div>
                        <pre class="install-pre"><code>[Unit]
Description=FasterWhisper ASR Service
After=network.target

[Service]
User=www-data
WorkingDirectory=/opt/asr
ExecStart=/opt/asr/venv/bin/uvicorn asr_server:app --host 0.0.0.0 --port 8000 --workers 1
Restart=always

[Install]
WantedBy=multi-user.target</code></pre>
                        <pre class="install-pre"><code>systemctl daemon-reload
systemctl enable asr
systemctl start asr</code></pre>
                    </div>
                </div>

                <div class="layui-card">
                    <div class="layui-card-header"><i class="fa fa-plug"></i> 接口说明</div>
                    <div class="layui-card-body">
                        <table class="install-table">
                            <thead>
                                <tr><th style="width:80px;">方法</th><th style="width:200px;">路径</th><th>用途</th></tr>
                            </thead>
                            <tbody>
                                <tr><td>POST</td><td><code>/transcribe</code></td><td>业务转写（multipart 上传音频 file 字段 + lang 字段）</td></tr>
                                <tr><td>GET</td><td><code>/admin/config</code></td><td>获取当前运行配置</td></tr>
                                <tr><td>POST</td><td><code>/admin/update_param</code></td><td>更新推理参数（vad_filter / beam_size）</td></tr>
                                <tr><td>POST</td><td><code>/admin/switch_model</code></td><td>切换模型（自动重载）</td></tr>
                                <tr><td>GET</td><td><code>/admin/status</code></td><td>获取服务实时状态（PID / 内存 / 模型 / 设备）</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="layui-card">
                    <div class="layui-card-header"><i class="fa fa-warning"></i> 注意事项</div>
                    <div class="layui-card-body">
                        <div class="install-warn"><i class="fa fa-exclamation-triangle"></i> 无 CUDA 显卡固定 <span class="install-code-inline">DEVICE=cpu</span>，无需安装 CUDA 驱动</div>
                        <div class="install-warn"><i class="fa fa-exclamation-triangle"></i> 模型文件必须存放 SSD，机械硬盘加载缓慢</div>
                        <div class="install-warn"><i class="fa fa-exclamation-triangle"></i> 16G 整机内存推荐 <span class="install-code-inline">medium</span> 模型，禁用 <span class="install-code-inline">large-v3</span>（内存溢出）</div>
                        <div class="install-warn"><i class="fa fa-exclamation-triangle"></i> uvicorn 固定 <span class="install-code-inline">--workers 1</span>，多进程会翻倍占用内存</div>
                        <div class="install-warn"><i class="fa fa-exclamation-triangle"></i> Linux 下 systemd 运行用户 <span class="install-code-inline">www-data</span> 需要模型文件夹读写权限</div>
                        <div class="install-warn"><i class="fa fa-exclamation-triangle"></i> Windows 路径用正斜杠 <span class="install-code-inline">D:/ai_models</span>，不要用反斜杠</div>
                    </div>
                </div>
            </div>

        </div>
    </div>

</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'jquery', 'layer', 'element'], function(){
    var form = layui.form, $ = layui.jquery, layer = layui.layer, element = layui.element;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
        statusCode: {
            401: function() { window.location.href = '/admin/login'; }
        }
    });

    form.render();
    element.render('tab', 'asrTab');

    $('#saveBtn').on('click', function(){
        var apiUrl = $('input[name="api_url"]').val();
        if (!apiUrl) { layer.msg('请填写API地址', {icon:0}); return; }

        var data = {
            api_url:    apiUrl,
            model_name: $('select[name="model_name"]').val(),
            vad_filter: $('input[name="vad_filter"]').is(':checked') ? 1 : 0,
            beam_size:  $('input[name="beam_size"]').val(),
            language:   $('input[name="language"]').val(),
            timeout:    $('input[name="timeout"]').val()
        };

        var loadIdx = layer.load(1, {shade:[0.3,'#000']});
        $.ajax({
            url: '/api/admin/cmspro/videoanalysis/asr/save',
            type: 'POST',
            contentType: 'application/json',
            data: JSON.stringify(data),
            success: function(res){
                layer.close(loadIdx);
                if (res.code === 0) {
                    layer.msg(res.message, {icon:1});
                    refreshStatus();
                } else {
                    layer.msg(res.message || '保存失败', {icon:2});
                }
            },
            error: function(){
                layer.close(loadIdx);
                layer.msg('请求失败', {icon:2});
            }
        });
    });

    $('#testBtn').on('click', function(){
        var loadIdx = layer.load(1, {shade:[0.3,'#000']});
        $.ajax({
            url: '/api/admin/cmspro/videoanalysis/asr/test',
            type: 'POST',
            success: function(res){
                layer.close(loadIdx);
                if (res.code === 0) {
                    layer.msg('连接成功', {icon:1});
                    refreshStatus();
                } else {
                    layer.msg(res.message || '连接失败', {icon:2});
                }
            },
            error: function(){
                layer.close(loadIdx);
                layer.msg('请求失败', {icon:2});
            }
        });
    });

    $('#refreshStatusBtn').on('click', refreshStatus);

    function refreshStatus(){
        $.ajax({
            url: '/api/admin/cmspro/videoanalysis/asr/status',
            type: 'GET',
            success: function(res){
                if (res.code === 0 && res.data) {
                    $('#statusPid').text(res.data.pid);
                    $('#statusMemory').text(res.data.memory_mb);
                    $('#statusModel').text(res.data.current_model);
                    $('#statusDevice').text(res.data.device);
                    $('#statusOnline').show();
                    $('#statusOffline').hide();
                } else {
                    $('#statusOnline').hide();
                    $('#statusOffline').show();
                }
            }
        });
    }
});
</script>
</body>
</html>
