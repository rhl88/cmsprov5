<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>IP库管理</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div class="pear-container">
    <!-- 当前IP库状态 -->
    <div class="layui-card">
        <div class="layui-card-header">当前IP库状态</div>
        <div class="layui-card-body">
            <table class="layui-table" lay-skin="line">
                <colgroup>
                    <col width="120">
                    <col width="100">
                    <col width="120">
                    <col width="180">
                    <col>
                </colgroup>
                <thead>
                    <tr>
                        <th>数据库</th>
                        <th>状态</th>
                        <th>文件大小</th>
                        <th>最后更新时间</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>IPv4 数据库</td>
                        <td>
                            @if($status['v4']['exists'])
                                <span class="layui-badge layui-bg-green">已安装</span>
                            @else
                                <span class="layui-badge">未安装</span>
                            @endif
                        </td>
                        <td>{{ $status['v4']['size_human'] }}</td>
                        <td>{{ $status['v4']['update_time'] }}</td>
                        <td>
                            @if($status['v4']['exists'])
                            <button class="layui-btn layui-btn-xs layui-btn-danger" onclick="deleteDb('v4')"><i class="fa fa-trash"></i> 删除</button>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td>IPv6 数据库</td>
                        <td>
                            @if($status['v6']['exists'])
                                <span class="layui-badge layui-bg-green">已安装</span>
                            @else
                                <span class="layui-badge">未安装</span>
                            @endif
                        </td>
                        <td>{{ $status['v6']['size_human'] }}</td>
                        <td>{{ $status['v6']['update_time'] }}</td>
                        <td>
                            @if($status['v6']['exists'])
                            <button class="layui-btn layui-btn-xs layui-btn-danger" onclick="deleteDb('v6')"><i class="fa fa-trash"></i> 删除</button>
                            @endif
                        </td>
                    </tr>
                </tbody>
            </table>
            <p style="color:#999;font-size:12px;">存储目录：{{ $status['db_dir'] }}</p>
        </div>
    </div>

    <!-- 上传更新 -->
    <div class="layui-card" style="margin-top:15px;">
        <div class="layui-card-header">上传更新</div>
        <div class="layui-card-body">
            <form class="layui-form" lay-filter="uploadForm">
                <div class="layui-form-item">
                    <label class="layui-form-label">选择文件</label>
                    <div class="layui-input-inline" style="width:300px;">
                        <input type="file" name="czdb_file" id="czdb_file" accept=".zip" class="layui-input" style="padding:5px;">
                    </div>
                    <button class="layui-btn" id="uploadBtn" type="button"><i class="fa fa-upload"></i> 上传更新</button>
                </div>
                <div class="layui-form-item" style="margin-top:0;">
                    <div class="layui-input-block" style="margin-left:120px;">
                        <p style="color:#999;font-size:12px;">从<a href="https://cz88.net/geo-public" target="_blank" style="color:#1E9FFF;">纯真官网</a>下载ZIP压缩包后上传，系统将自动解压并验证IPv4和IPv6数据库文件。</p>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- URL下载更新 -->
    <div class="layui-card" style="margin-top:15px;">
        <div class="layui-card-header">URL下载更新</div>
        <div class="layui-card-body">
            <form class="layui-form" lay-filter="downloadForm">
                <div class="layui-form-item">
                    <label class="layui-form-label">下载地址</label>
                    <div class="layui-input-inline" style="width:500px;">
                        <input type="text" name="download_url" id="download_url" placeholder="输入纯真IP库ZIP压缩包的下载URL" class="layui-input">
                    </div>
                    <button class="layui-btn layui-btn-normal" id="downloadBtn" type="button"><i class="fa fa-download"></i> 下载更新</button>
                </div>
                <div class="layui-form-item" style="margin-top:0;">
                    <div class="layui-input-block" style="margin-left:120px;">
                        <p style="color:#999;font-size:12px;">输入从纯真官网获取的ZIP压缩包下载链接，系统将自动下载、解压并验证IPv4和IPv6数据库文件。下载可能需要较长时间，请耐心等待。</p>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- 更新说明 -->
    <div class="layui-card" style="margin-top:15px;">
        <div class="layui-card-header">更新说明</div>
        <div class="layui-card-body">
            <ul style="color:#666;line-height:2;">
                <li><strong>更新频率</strong>：纯真社区版IP库通常每周更新一次</li>
                <li><strong>获取方式</strong>：访问 <a href="https://cz88.net/geo-public" target="_blank" style="color:#1E9FFF;">纯真官网</a> 下载最新的CZDB格式文件</li>
                <li><strong>密钥要求</strong>：更新前需确保已在「系统设置 → IP归属地设置」中配置正确的数据库密钥</li>
                <li><strong>自动备份</strong>：每次更新会自动备份旧文件（保留最近3个备份），存储在 storage/app/ipdb/backup/ 目录</li>
                <li><strong>验证机制</strong>：上传/下载后会自动验证文件与密钥的匹配性，验证通过才会替换</li>
                <li><strong>BTREE模式</strong>：无需重启服务，下次查询自动使用新文件</li>
                <li><strong>MEMORY模式</strong>：更新后需重启PHP-FPM进程才能生效</li>
            </ul>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'layer', 'jquery'], function(){
    var form = layui.form;
    var layer = layui.layer;
    var $ = layui.jquery;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    // 恢复上次保存的下载地址
    var savedUrl = localStorage.getItem('iplocation_download_url');
    if(savedUrl){
        $('#download_url').val(savedUrl);
    }

    // 上传更新
    $('#uploadBtn').on('click', function(){
        var fileInput = document.getElementById('czdb_file');
        if(!fileInput.files || fileInput.files.length === 0){
            layer.msg('请选择要上传的ZIP压缩包', {icon: 0});
            return;
        }

        var file = fileInput.files[0];
        if(!file.name.toLowerCase().endsWith('.zip')){
            layer.msg('仅支持ZIP压缩包格式', {icon: 0});
            return;
        }

        var formData = new FormData();
        formData.append('file', file);

        var loadingIndex = layer.load(1, {shade: [0.3, '#000']});
        layer.msg('正在上传、解压并验证，请稍候...', {icon: 16, time: 0, shade: 0.01});

        $.ajax({
            url: '/admin/cmspro/iplocation/api/db/upload',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(res){
                layer.closeAll('loading');
                layer.closeAll('msg');
                if(res.code === 0){
                    layer.msg(res.message, {icon: 1}, function(){
                        location.reload();
                    });
                } else {
                    layer.msg(res.message, {icon: 2});
                }
            },
            error: function(xhr){
                layer.closeAll('loading');
                layer.closeAll('msg');
                var res = xhr.responseJSON || {};
                layer.msg(res.message || '上传失败', {icon: 2});
            }
        });
    });

    // URL下载更新
    $('#downloadBtn').on('click', function(){
        var url = $('#download_url').val().trim();
        if(!url){
            layer.msg('请输入下载URL', {icon: 0});
            return;
        }

        // 保存下载地址
        localStorage.setItem('iplocation_download_url', url);

        var loadingIndex = layer.load(1, {shade: [0.3, '#000']});
        layer.msg('正在下载、解压并验证，可能需要较长时间...', {icon: 16, time: 0, shade: 0.01});

        $.post('/admin/cmspro/iplocation/api/db/download', {
            url: url
        }, function(res){
            layer.closeAll('loading');
            layer.closeAll('msg');
            if(res.code === 0){
                layer.msg(res.message, {icon: 1}, function(){
                    location.reload();
                });
            } else {
                layer.msg(res.message, {icon: 2});
            }
        }).fail(function(xhr){
            layer.closeAll('loading');
            layer.closeAll('msg');
            var res = xhr.responseJSON || {};
            layer.msg(res.message || '下载失败', {icon: 2});
        });
    });

    // 删除IP库
    window.deleteDb = function(dbType){
        var label = dbType === 'v4' ? 'IPv4' : 'IPv6';
        layer.confirm('确定要删除' + label + '数据库文件吗？删除后IP查询将不可用。', {icon: 3, title:'确认删除'}, function(index){
            $.post('/admin/cmspro/iplocation/api/db/delete', {db_type: dbType}, function(res){
                if(res.code === 0){
                    layer.msg('删除成功', {icon: 1}, function(){
                        location.reload();
                    });
                } else {
                    layer.msg(res.message, {icon: 2});
                }
            });
            layer.close(index);
        });
    };
});
</script>
</body>
</html>
