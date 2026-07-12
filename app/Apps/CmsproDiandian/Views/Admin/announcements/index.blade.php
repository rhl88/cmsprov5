<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>公告管理</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
    .editor-toolbar {
        border: 1px solid #e0e0e0;
        border-bottom: none;
        border-radius: 4px 4px 0 0;
        background: #f8f8f8;
        padding: 8px 10px;
    }
    .editor-toolbar button {
        background: none;
        border: 1px solid #d0d0d0;
        border-radius: 3px;
        padding: 4px 10px;
        cursor: pointer;
        margin-right: 4px;
        font-size: 13px;
    }
    .editor-toolbar button:hover {
        background: #e8e8e8;
    }
    .rich-editor {
        border: 1px solid #e0e0e0;
        border-radius: 0 0 4px 4px;
        min-height: 350px;
        padding: 15px;
        outline: none;
        font-size: 14px;
        line-height: 1.8;
        background: #fff;
    }
    .rich-editor:focus {
        border-color: #1e9fff;
    }
    </style>
</head>
<body>
<div class="pear-container">
    <div class="layui-card">
        <div class="layui-card-body">
            <div class="layui-tab layui-tab-brief" lay-filter="announcementTab">
                <ul class="layui-tab-title">
                    <li class="layui-this">公告</li>
                    <li>游戏介绍</li>
                </ul>
                <div class="layui-tab-content">
                    <!-- 公告 Tab -->
                    <div class="layui-tab-item layui-show">
                        <form class="layui-form" lay-filter="announcementForm">
                            <div class="layui-form-item">
                                <label class="layui-form-label">公告内容</label>
                                <div class="layui-input-block">
                                    <textarea name="announcement" id="announcementText" placeholder="请输入公告内容" class="layui-textarea" style="height:350px"></textarea>
                                </div>
                            </div>
                            <div class="layui-form-item" style="text-align:center">
                                <button type="button" class="layui-btn" id="saveAnnouncement">
                                    <i class="fa fa-save"></i> 保存公告
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- 游戏介绍 Tab -->
                    <div class="layui-tab-item">
                        <form class="layui-form" lay-filter="gameIntroForm">
                            <div class="layui-form-item">
                                <label class="layui-form-label">游戏介绍</label>
                                <div class="layui-input-block">
                                    <div class="editor-toolbar">
                                        <button type="button" data-cmd="bold" title="加粗"><i class="fa fa-bold"></i></button>
                                        <button type="button" data-cmd="italic" title="斜体"><i class="fa fa-italic"></i></button>
                                        <button type="button" data-cmd="underline" title="下划线"><i class="fa fa-underline"></i></button>
                                        <button type="button" data-cmd="strikeThrough" title="删除线"><i class="fa fa-strikethrough"></i></button>
                                        <span style="margin:0 6px;color:#d0d0d0">|</span>
                                        <button type="button" data-cmd="insertOrderedList" title="有序列表"><i class="fa fa-list-ol"></i></button>
                                        <button type="button" data-cmd="insertUnorderedList" title="无序列表"><i class="fa fa-list-ul"></i></button>
                                        <span style="margin:0 6px;color:#d0d0d0">|</span>
                                        <button type="button" data-cmd="justifyLeft" title="左对齐"><i class="fa fa-align-left"></i></button>
                                        <button type="button" data-cmd="justifyCenter" title="居中"><i class="fa fa-align-center"></i></button>
                                        <button type="button" data-cmd="justifyRight" title="右对齐"><i class="fa fa-align-right"></i></button>
                                        <span style="margin:0 6px;color:#d0d0d0">|</span>
                                        <button type="button" data-cmd="formatBlock" data-value="h2" title="标题">H2</button>
                                        <button type="button" data-cmd="formatBlock" data-value="h3" title="副标题">H3</button>
                                        <button type="button" data-cmd="removeFormat" title="清除格式"><i class="fa fa-eraser"></i></button>
                                    </div>
                                    <div class="rich-editor" id="gameIntroEditor" contenteditable="true"></div>
                                </div>
                            </div>
                            <div class="layui-form-item" style="text-align:center">
                                <button type="button" class="layui-btn" id="saveGameIntro">
                                    <i class="fa fa-save"></i> 保存游戏介绍
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script>
layui.use(['form', 'jquery', 'layer', 'element'], function() {
    var form = layui.form;
    var $ = layui.jquery;
    var layer = layui.layer;
    var element = layui.element;

    $.ajaxSetup({
        headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
    });

    var ANNOUNCEMENT_API = '/admin/cmspro/diandian/api/announcement';
    var GAME_INTRO_API = '/admin/cmspro/diandian/api/game-intro';

    // 加载公告
    function loadAnnouncement() {
        $.get(ANNOUNCEMENT_API, function(res) {
            if (res.code === 0 && res.data) {
                $('#announcementText').val(res.data.content || res.data.announcement || '');
            }
        });
    }

    // 加载游戏介绍
    function loadGameIntro() {
        $.get(GAME_INTRO_API, function(res) {
            if (res.code === 0 && res.data) {
                $('#gameIntroEditor').html(res.data.content || res.data.game_intro || '');
            }
        });
    }

    // 保存公告
    $('#saveAnnouncement').on('click', function() {
        var content = $('#announcementText').val();
        if (!content.trim()) {
            layer.msg('公告内容不能为空', { icon: 3 });
            return;
        }
        var loading = layer.load();
        $.ajax({
            url: ANNOUNCEMENT_API,
            type: 'POST',
            data: { content: content },
            success: function(r) {
                layer.close(loading);
                if (r.code === 0) {
                    layer.msg('保存成功', { icon: 1, time: 1000 });
                } else {
                    layer.msg(r.msg || '保存失败', { icon: 2 });
                }
            },
            error: function() {
                layer.close(loading);
                layer.msg('请求失败', { icon: 2 });
            }
        });
    });

    // 保存游戏介绍
    $('#saveGameIntro').on('click', function() {
        var content = $('#gameIntroEditor').html();
        if (!content.trim()) {
            layer.msg('游戏介绍内容不能为空', { icon: 3 });
            return;
        }
        var loading = layer.load();
        $.ajax({
            url: GAME_INTRO_API,
            type: 'POST',
            data: { content: content },
            success: function(r) {
                layer.close(loading);
                if (r.code === 0) {
                    layer.msg('保存成功', { icon: 1, time: 1000 });
                } else {
                    layer.msg(r.msg || '保存失败', { icon: 2 });
                }
            },
            error: function() {
                layer.close(loading);
                layer.msg('请求失败', { icon: 2 });
            }
        });
    });

    // 富文本工具栏命令
    $('.editor-toolbar button').on('click', function() {
        var cmd = $(this).data('cmd');
        var val = $(this).data('value') || null;
        document.execCommand(cmd, false, val);
        $('#gameIntroEditor').focus();
    });

    // Tab 切换时加载对应数据
    element.on('tab(announcementTab)', function(data) {
        if (data.index === 1) {
            // 切换到游戏介绍 Tab 时加载
            if (!$('#gameIntroEditor').html().trim()) {
                loadGameIntro();
            }
        }
    });

    // 初始化加载公告
    loadAnnouncement();
});
</script>
</body>
</html>
