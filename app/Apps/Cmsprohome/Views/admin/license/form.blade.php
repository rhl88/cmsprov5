<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $id ? '编辑授权' : '新增授权' }}</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
    <div class="layui-card">
        <div class="layui-card-body">
            <form class="layui-form" id="licenseForm" lay-filter="licenseForm">

                <!-- 授权域名 -->
                <div class="layui-form-item">
                    <label class="layui-form-label"><span class="layui-required">*</span> 授权域名</label>
                    <div class="layui-input-block">
                        <input type="text" name="domain" id="domain"
                               value="{{ $license->domain ?? '' }}"
                               placeholder="请输入域名，如：www.example.com"
                               class="layui-input" {{ $id ? 'readonly' : '' }}>
                        <div class="layui-form-mid layui-word-aux">域名不可修改，添加后锁定</div>
                    </div>
                </div>

                <!-- 授权类型 -->
                <div class="layui-form-item">
                    <label class="layui-form-label"><span class="layui-required">*</span> 授权类型</label>
                    <div class="layui-input-block">
                        <select name="license_type" id="licenseType" lay-verify="required" lay-verType="tips">
                            <option value="">请选择授权类型</option>
                            <option value="企业版" {{ ($license->license_type ?? '') === '企业版' ? 'selected' : '' }}>企业版</option>
                            <option value="专业版" {{ ($license->license_type ?? '') === '专业版' ? 'selected' : '' }}>专业版</option>
                            <option value="个人版" {{ ($license->license_type ?? '') === '个人版' ? 'selected' : '' }}>个人版</option>
                        </select>
                    </div>
                </div>

                <!-- 客户名称 -->
                <div class="layui-form-item">
                    <label class="layui-form-label"><span class="layui-required">*</span> 客户名称</label>
                    <div class="layui-input-block">
                        <input type="text" name="customer_name" id="customerName"
                               value="{{ $license->customer_name ?? '' }}"
                               placeholder="请输入客户或公司名称"
                               class="layui-input" lay-verify="required" lay-verType="tips">
                    </div>
                </div>

                <!-- 授权时间 + 到期时间（并排） -->
                <div class="layui-form-item">
                    <div class="layui-inline">
                        <label class="layui-form-label"><span class="layui-required">*</span> 授权时间</label>
                        <div class="layui-input-inline">
                            <input type="text" name="authorized_at" id="authorizedAt"
                                   value="{{ $license->authorized_at ?? date('Y-m-d H:i:s') }}"
                                   class="layui-input" lay-verify="required" lay-verType="tips"
                                   placeholder="yyyy-MM-dd HH:mm:ss" readonly>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label"><span class="layui-required">*</span> 到期时间</label>
                        <div class="layui-input-inline">
                            <input type="text" name="expires_at" id="expiresAt"
                                   value="{{ $license->expires_at ?? '' }}"
                                   class="layui-input" lay-verify="required" lay-verType="tips"
                                   placeholder="yyyy-MM-dd HH:mm:ss" readonly>
                        </div>
                    </div>
                </div>

                <!-- 状态 -->
                <div class="layui-form-item">
                    <label class="layui-form-label">状态</label>
                    <div class="layui-input-block">
                        <input type="radio" name="status" value="1" title="启用"
                               {{ !isset($license) || $license->status == 1 ? 'checked' : '' }}>
                        <input type="radio" name="status" value="0" title="禁用"
                               {{ isset($license) && $license->status == 0 ? 'checked' : '' }}>
                    </div>
                </div>

                <!-- 备注 -->
                <div class="layui-form-item layui-form-text">
                    <label class="layui-form-label">备注</label>
                    <div class="layui-input-block">
                        <textarea name="remark" placeholder="请输入备注信息（可选）"
                                  class="layui-textarea">{{ $license->remark ?? '' }}</textarea>
                    </div>
                </div>

                <!-- 提交按钮 -->
                <div class="layui-form-item" style="text-align:center;margin-top:30px">
                    <div class="layui-input-block">
                        <button class="layui-btn" lay-submit lay-filter="submitLicense">{{ $id ? '保存修改' : '提交' }}</button>
                        <button type="reset" class="layui-btn layui-btn-primary">重置</button>
                    </div>
                </div>

                @if($id)
                <input type="hidden" name="_method" value="PUT">
                @endif

            </form>
        </div>
    </div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'layer', 'laydate', 'jquery'], function(){
    var form = layui.form;
    var layer = layui.layer;
    var laydate = layui.laydate;
    var $ = layui.jquery;

    // 全局 CSRF Token 配置
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': '{{ csrf_token() }}'
        }
    });

    // 渲染授权时间选择器
    laydate.render({
        elem: '#authorizedAt',
        type: 'datetime',
        format: 'yyyy-MM-dd HH:mm:ss',
        trigger: 'click'
    });

    // 渲染到期时间选择器
    laydate.render({
        elem: '#expiresAt',
        type: 'datetime',
        format: 'yyyy-MM-dd HH:mm:ss',
        trigger: 'click',
        min: '#authorizedAt' // 到期时间不能早于授权时间
    });

    // 重新渲染表单（确保所有动态元素生效）
    form.render();

    // 监听表单提交
    form.on('submit(submitLicense)', function(data){
        var url = '';

        @if($id)
        url = '/admin/cmsprohome/api/license/{{ $id }}';
        @else
        url = '/admin/cmsprohome/api/license';
        @endif

        var loadingIndex = layer.load(2);

        $.ajax({
            url: url,
            type: 'POST',
            data: data.field,
            success: function(res){
                layer.close(loadingIndex);
                if(res.code === 0){
                    layer.msg(res.message || '保存成功', {icon: 1}, function(){
                        parent.layer.closeAll();
                        parent.layui.table.reload('licenseTable');
                    });
                } else {
                    layer.msg(res.message || '保存失败', {icon: 2});
                }
            },
            error: function(xhr){
                layer.close(loadingIndex);
                if (xhr.status === 419) {
                    layer.msg('页面已过期，正在刷新...', {icon: 2}, function(){
                        window.location.reload();
                    });
                } else if (xhr.status === 401) {
                    layer.msg('登录已过期，请重新登录', {icon: 2}, function(){
                        window.location.href = '/admin/login';
                    });
                } else {
                    layer.msg('请求异常（' + xhr.status + '），请稍后重试', {icon: 2});
                }
            }
        });

        return false;
    });
});
</script>
</body>
</html>
