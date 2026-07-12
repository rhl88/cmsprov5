<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>IP归属地查询</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div class="pear-container">
    @if(!$configured)
    <div class="layui-card">
        <div class="layui-card-body" style="text-align:center;padding:60px 20px;">
            <i class="fa fa-exclamation-circle" style="font-size:48px;color:#FFB800;"></i>
            <h2 style="margin:20px 0 10px;">IP库未配置</h2>
            <p style="color:#666;">请先在「系统设置 → IP归属地设置」中填写数据库密钥，密钥从<a href="https://cz88.net" target="_blank" style="color:#1E9FFF;">纯真官网</a>获取。</p>
        </div>
    </div>
    @else
    <div class="layui-card">
        <div class="layui-card-header">IP归属地查询</div>
        <div class="layui-card-body">
            <form class="layui-form" lay-filter="queryForm">
                <div class="layui-form-item">
                    <div class="layui-inline">
                        <label class="layui-form-label">IP地址</label>
                        <div class="layui-input-inline" style="width:300px;">
                            <input type="text" name="ip" id="ipInput" placeholder="请输入IPv4或IPv6地址" class="layui-input" lay-verify="required">
                        </div>
                        <button class="layui-btn" lay-submit lay-filter="doQuery"><i class="fa fa-search"></i> 查询</button>
                    </div>
                </div>
            </form>

            <div id="resultPanel" style="display:none;margin-top:20px;">
                <table class="layui-table" lay-skin="line">
                    <colgroup>
                        <col width="120">
                        <col>
                    </colgroup>
                    <tbody>
                        <tr><td style="font-weight:bold;">IP地址</td><td id="resIp"></td></tr>
                        <tr><td style="font-weight:bold;">IP版本</td><td id="resVersion"></td></tr>
                        <tr><td style="font-weight:bold;">国家</td><td id="resCountry"></td></tr>
                        <tr><td style="font-weight:bold;">区域</td><td id="resRegion"></td></tr>
                        <tr><td style="font-weight:bold;">省份</td><td id="resProvince"></td></tr>
                        <tr><td style="font-weight:bold;">城市</td><td id="resCity"></td></tr>
                        <tr><td style="font-weight:bold;">运营商</td><td id="resIsp"></td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="layui-card" style="margin-top:15px;">
        <div class="layui-card-header">批量查询</div>
        <div class="layui-card-body">
            <div class="layui-form-item">
                <div class="layui-inline">
                    <label class="layui-form-label">IP列表</label>
                    <div class="layui-input-inline" style="width:400px;">
                        <textarea name="batchIps" id="batchIps" placeholder="每行一个IP地址" class="layui-textarea" style="height:120px;"></textarea>
                    </div>
                    <button class="layui-btn layui-btn-normal" id="batchQueryBtn"><i class="fa fa-search-plus"></i> 批量查询</button>
                </div>
            </div>
            <table id="batchResultTable" lay-filter="batchResultTable" style="display:none;"></table>
        </div>
    </div>
    @endif
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'layer', 'table', 'jquery'], function(){
    var form = layui.form;
    var layer = layui.layer;
    var table = layui.table;
    var $ = layui.jquery;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    // 单个查询
    form.on('submit(doQuery)', function(data){
        var ip = data.field.ip.trim();
        if(!ip) return false;

        $.post('/admin/cmspro/iplocation/api/search', {ip: ip}, function(res){
            if(res.code === 0){
                var d = res.data;
                $('#resIp').text(d.ip);
                $('#resVersion').text(d.version);
                $('#resCountry').text(d.country || '-');
                $('#resRegion').text(d.region || '-');
                $('#resProvince').text(d.province || '-');
                $('#resCity').text(d.city || '-');
                $('#resIsp').text(d.isp || '-');
                $('#resultPanel').show();
            } else {
                layer.msg(res.message || '查询失败', {icon: 2});
            }
        }).fail(function(xhr){
            var res = xhr.responseJSON || {};
            layer.msg(res.message || '查询失败', {icon: 2});
        });

        return false;
    });

    // 批量查询
    $('#batchQueryBtn').on('click', function(){
        var text = $('#batchIps').val().trim();
        if(!text){
            layer.msg('请输入IP地址列表', {icon: 0});
            return;
        }

        var ips = text.split('\n').map(function(s){return s.trim();}).filter(function(s){return s.length > 0;});
        if(ips.length === 0){
            layer.msg('请输入有效的IP地址', {icon: 0});
            return;
        }

        if(ips.length > 100){
            layer.msg('单次批量查询不超过100个IP', {icon: 0});
            return;
        }

        var results = [];
        var completed = 0;

        ips.forEach(function(ip){
            $.post('/admin/cmspro/iplocation/api/search', {ip: ip}, function(res){
                if(res.code === 0){
                    results.push(res.data);
                } else {
                    results.push({ip: ip, country: '', region: '', province: '', city: '', isp: '', version: ''});
                }
                completed++;
                if(completed === ips.length){
                    renderBatchResult(results);
                }
            }).fail(function(){
                results.push({ip: ip, country: '查询失败', region: '', province: '', city: '', isp: '', version: ''});
                completed++;
                if(completed === ips.length){
                    renderBatchResult(results);
                }
            });
        });
    });

    function renderBatchResult(data){
        $('#batchResultTable').show();
        table.render({
            elem: '#batchResultTable',
            data: data,
            cols: [[
                {field: 'ip', title: 'IP地址', width: 180},
                {field: 'version', title: '版本', width: 80},
                {field: 'country', title: '国家', width: 100},
                {field: 'province', title: '省份', width: 120},
                {field: 'city', title: '城市', width: 120},
                {field: 'isp', title: '运营商'}
            ]]
        });
    }
});
</script>
</body>
</html>
