<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ isset($project) ? '编辑项目' : '新增项目' }} - 邦.藩</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-header">{{ isset($project) ? '编辑项目' : '新增项目' }}</div>
        <div class="layui-card-body">
            <form class="layui-form" lay-filter="project-form">
                <div class="layui-form-item">
                    <div class="layui-inline">
                        <label class="layui-form-label">名称 <span style="color:red">*</span></label>
                        <div class="layui-input-inline">
                            <input type="text" name="name" lay-verify="required" placeholder="码.邦"
                                   value="{{ $project->name ?? '' }}" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">拼音</label>
                        <div class="layui-input-inline">
                            <input type="text" name="pinyin" placeholder="mǎ · bāng"
                                   value="{{ $project->pinyin ?? '' }}" class="layui-input">
                        </div>
                    </div>
                </div>

                <div class="layui-form-item">
                    <div class="layui-inline">
                        <label class="layui-form-label">域名 <span style="color:red">*</span></label>
                        <div class="layui-input-inline">
                            <input type="text" name="domain" lay-verify="required" placeholder="ma.bang.fan"
                                   value="{{ $project->domain ?? '' }}" class="layui-input">
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">访问链接</label>
                        <div class="layui-input-inline">
                            <input type="text" name="href" placeholder="https://ma.bang.fan（留空则用域名）"
                                   value="{{ $project->href ?? '' }}" class="layui-input">
                        </div>
                    </div>
                </div>

                <div class="layui-form-item">
                    <label class="layui-form-label">标语 <span style="color:red">*</span></label>
                    <div class="layui-input-block">
                        <input type="text" name="tagline" lay-verify="required" placeholder="全平台软件分发平台"
                               value="{{ $project->tagline ?? '' }}" class="layui-input">
                    </div>
                </div>

                <div class="layui-form-item">
                    <label class="layui-form-label">描述 <span style="color:red">*</span></label>
                    <div class="layui-input-block">
                        <textarea name="description" lay-verify="required" placeholder="纯净分享，免费下载……"
                                  class="layui-textarea">{{ $project->description ?? '' }}</textarea>
                    </div>
                </div>

                <div class="layui-form-item">
                    <div class="layui-inline">
                        <label class="layui-form-label">图标</label>
                        <div class="layui-input-inline">
                            <select name="icon">
                                @foreach(['Package','Globe','Code','Smartphone','Monitor','Database','Cloud','Terminal','FileCode','Boxes','Layers','Rocket','Zap','BookOpen','Music','Image','Video','ShoppingBag','Wrench','Cpu','Server'] as $iconName)
                                <option value="{{ $iconName }}" {{ ($project->icon ?? 'Package') == $iconName ? 'selected' : '' }}>{{ $iconName }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="layui-inline">
                        <label class="layui-form-label">状态</label>
                        <div class="layui-input-inline">
                            <select name="status">
                                <option value="1" {{ ($project->status ?? 1) == 1 ? 'selected' : '' }}>已上线</option>
                                <option value="0" {{ ($project->status ?? 1) == 0 ? 'selected' : '' }}>敬请期待</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="layui-form-item">
                    <label class="layui-form-label">覆盖平台</label>
                    <div class="layui-input-block">
                        <input type="text" name="platforms" placeholder="以逗号分隔，如 PC,移动,Web"
                               value="{{ $project->platforms ?? 'PC,移动,Web' }}" class="layui-input">
                    </div>
                </div>

                <div class="layui-form-item">
                    <label class="layui-form-label">精选项目</label>
                    <div class="layui-input-block">
                        <input type="checkbox" name="featured" lay-skin="switch" lay-text="是|否"
                               value="1" {{ ($project->featured ?? 0) == 1 ? 'checked' : '' }}>
                        <div class="layui-form-mid layui-word-aux">精选项目将以大卡片形式突出展示</div>
                    </div>
                </div>

                <div class="layui-form-item">
                    <label class="layui-form-label">排序</label>
                    <div class="layui-input-block">
                        <input type="number" name="sort" placeholder="越小越靠前" value="{{ $project->sort ?? 0 }}" class="layui-input" style="width:120px;">
                    </div>
                </div>

                <div class="layui-form-item" style="margin-top:30px;">
                    <div class="layui-input-block">
                        <button class="layui-btn" lay-submit lay-filter="project-submit">
                            <i class="fa fa-save"></i> {{ isset($project) ? '保存修改' : '添加项目' }}
                        </button>
                        <button type="button" class="layui-btn layui-btn-primary" id="btn-cancel">取消</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'jquery', 'layer'], function(){
    var form = layui.form;
    var $ = layui.jquery;
    var layer = layui.layer;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    @if(isset($project))
    var projectId = {{ $project->id }};
    var isEdit = true;
    @else
    var isEdit = false;
    @endif

    // 提交表单
    form.on('submit(project-submit)', function(data){
        var formData = data.field;

        // 处理featured复选框
        formData.featured = formData.featured ? 1 : 0;

        var url = isEdit ? '/api/admin/bangfan/projects/' + projectId : '/api/admin/bangfan/projects';
        var method = isEdit ? 'PUT' : 'POST';

        $.ajax({
            url: url,
            type: method,
            contentType: 'application/json',
            data: JSON.stringify(formData),
            success: function(res){
                if(res.code === 0){
                    layer.msg(res.message, {icon: 1});
                    // 通知父页面刷新
                    setTimeout(function(){
                        var parentIndex = parent.layer.getFrameIndex(window.name);
                        parent.layer.close(parentIndex);
                        parent.layui.table.reload('project-table');
                    }, 800);
                } else {
                    layer.msg(res.message || '操作失败', {icon: 2});
                }
            },
            error: function(xhr){
                var msg = '请求失败';
                if(xhr.responseJSON){
                    if(xhr.responseJSON.errors){
                        var errors = xhr.responseJSON.errors;
                        msg = Object.values(errors).flat().join('; ');
                    } else {
                        msg = xhr.responseJSON.message || msg;
                    }
                }
                layer.msg(msg, {icon: 2});
            }
        });
        return false;
    });

    // 取消按钮
    $('#btn-cancel').on('click', function(){
        var parentIndex = parent.layer.getFrameIndex(window.name);
        parent.layer.close(parentIndex);
    });
});
</script>
</body>
</html>
