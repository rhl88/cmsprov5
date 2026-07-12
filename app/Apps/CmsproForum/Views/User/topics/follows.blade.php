<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>我的关注</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
    .follow-tabs {
        margin-bottom: 0;
    }
    .follow-section {
        padding: 15px;
    }
    .follow-item {
        display: inline-block;
        background: #fff;
        border: 1px solid #e8e8e8;
        border-radius: 6px;
        padding: 15px 20px;
        margin: 8px;
        text-align: center;
        min-width: 150px;
        transition: box-shadow 0.3s;
        vertical-align: top;
    }
    .follow-item:hover {
        box-shadow: 0 2px 12px rgba(0,0,0,0.1);
    }
    .follow-item .follow-icon {
        font-size: 32px;
        margin-bottom: 8px;
    }
    .follow-item .follow-name {
        font-size: 14px;
        color: #333;
        margin-bottom: 6px;
        word-break: break-all;
    }
    .follow-item .follow-desc {
        font-size: 12px;
        color: #999;
        margin-bottom: 10px;
    }
    .follow-item .unfollow-btn {
        font-size: 12px;
    }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-body" style="padding:0">
            <div class="layui-tab layui-tab-brief follow-tabs" lay-filter="followTab">
                <ul class="layui-tab-title">
                    <li class="layui-this">关注用户</li>
                    <li>关注版块</li>
                    <li>关注标签</li>
                </ul>
                <div class="layui-tab-content">
                    <div class="layui-tab-item layui-show">
                        <div class="follow-section" id="userFollows">
                            <div style="text-align:center;color:#999;padding:40px">加载中...</div>
                        </div>
                    </div>
                    <div class="layui-tab-item">
                        <div class="follow-section" id="categoryFollows">
                            <div style="text-align:center;color:#999;padding:40px">加载中...</div>
                        </div>
                    </div>
                    <div class="layui-tab-item">
                        <div class="follow-section" id="tagFollows">
                            <div style="text-align:center;color:#999;padding:40px">加载中...</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['jquery', 'layer', 'element'], function() {
    var $ = layui.jquery;
    var layer = layui.layer;
    var element = layui.element;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    // 加载关注列表
    $.get('/user/cmspro/forum/api/follows', function(res) {
        if (res.code === 0 && res.data) {
            renderFollows('userFollows', res.data.users || [], 'user');
            renderFollows('categoryFollows', res.data.categories || [], 'category');
            renderFollows('tagFollows', res.data.tags || [], 'tag');
        } else {
            $('#userFollows, #categoryFollows, #tagFollows').html(
                '<div style="text-align:center;color:#999;padding:40px">加载失败</div>'
            );
        }
    });

    function renderFollows(containerId, items, type) {
        var $container = $('#' + containerId);
        if (items.length === 0) {
            $container.html('<div style="text-align:center;color:#999;padding:40px">暂无关注</div>');
            return;
        }
        var html = '';
        var iconMap = {
            user: 'fa-user',
            category: 'fa-folder-open',
            tag: 'fa-tag'
        };
        var colorMap = {
            user: '#1e9fff',
            category: '#16b777',
            tag: '#ffb800'
        };
        $.each(items, function(i, item) {
            html += '<div class="follow-item">';
            html += '<div class="follow-icon"><i class="fa ' + iconMap[type] + '" style="color:' + colorMap[type] + '"></i></div>';
            html += '<div class="follow-name">' + (item.name || item.title || '') + '</div>';
            html += '<div class="follow-desc">' + (item.description || item.email || '') + '</div>';
            html += '<button class="layui-btn layui-btn-xs layui-btn-danger unfollow-btn" data-type="' + type + '" data-id="' + item.id + '">取消关注</button>';
            html += '</div>';
        });
        $container.html(html);
    }

    // 取消关注
    $(document).on('click', '.unfollow-btn', function() {
        var $btn = $(this);
        var type = $btn.data('type');
        var id = $btn.data('id');
        layer.confirm('确定要取消关注？', { icon: 3, title: '操作提示' }, function(index) {
            layer.close(index);
            var loading = layer.load();
            $.ajax({
                url: '/user/cmspro/forum/api/follows/' + type + '/' + id,
                type: 'DELETE',
                dataType: 'json',
                success: function(res) {
                    layer.close(loading);
                    if (res.code === 0) {
                        layer.msg('已取消关注', { icon: 1, time: 1000 });
                        $btn.closest('.follow-item').fadeOut(300, function() { $(this).remove(); });
                    } else {
                        layer.msg(res.message || '操作失败', { icon: 2 });
                    }
                },
                error: function() {
                    layer.close(loading);
                    layer.msg('请求失败', { icon: 2 });
                }
            });
        });
    });
});
</script>
</body>
</html>
