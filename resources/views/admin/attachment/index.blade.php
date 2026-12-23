<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>附件管理</title>
    <link rel="stylesheet" href="{{ asset('CmsProUi/component/pear/css/pear.css') }}">
    <link rel="stylesheet" href="{{ asset('CmsProUi/font-awesome/4.7.0/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/variables.css') }}">
    <link rel="stylesheet" href="{{ asset('Admin/css/reset.css') }}">
    <style>
    .attachment-wrap { display: flex; align-items: flex-start; gap: 12px; height: auto; min-height: calc(100vh - 60px); }
    .group-panel-toggle { position: sticky; top: 12px; align-self: flex-start; height: calc(100vh - 36px); min-height: 200px; margin-left: -12px;width: 16px; min-width: 16px; background: #fff; border-radius: 4px; display: flex; align-items: center; justify-content: center; cursor: pointer; color: #999; transition: background .2s; }
    .group-panel-toggle:hover { color: #16b777; }
    .group-panel { position: sticky; top: 12px; align-self: flex-start; width: 220px; min-width: 220px; height: calc(100vh - 36px); max-height: calc(100vh - 36px); overflow: hidden; background: #fff; border-radius: 6px; display: flex; flex-direction: column; }
    .group-panel.collapsed { display: none; }
    .group-panel .panel-header { padding: 12px 15px; border-bottom: 1px solid #f0f0f0; font-weight: 600; font-size: 14px; display: flex; justify-content: space-between; align-items: center; white-space: nowrap; }
    .group-panel .panel-header .add-btn { cursor: pointer; color: #16b777; font-size: 18px; }
    .group-panel .panel-header { cursor: pointer; user-select: none; }
    .group-panel .panel-header .toggle-arrow { font-size: 13px; color: #999; }
    .group-panel.collapsed .header-text, .group-panel.collapsed .panel-header .add-btn { display: none; }
    .group-panel.collapsed .panel-body { display: none; }
    .group-panel .panel-body { flex: 1; overflow-y: auto; padding: 8px 0; }
    .group-item { padding: 9px 15px; cursor: pointer; display: flex; justify-content: space-between; align-items: center; font-size: 13px; color: #333; transition: background .2s; }
    .group-item:hover { background: #f6f6f6; }
    .group-item.active { background: #e8f5e9; color: #16b777; font-weight: 500; }
    .group-item .group-name { display: flex; align-items: center; gap: 6px; flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .group-item .group-name i { font-size: 14px; color: #999; }
    .group-item .group-count { color: #999; font-size: 12px; margin-right: 4px; }
    .group-item .group-ops { display: none; gap: 4px; }
    .group-item:hover .group-ops { display: flex; }
    .group-item:hover .group-count { display: none; }
    .group-item .group-ops i { font-size: 13px; color: #999; padding: 2px; }
    .group-item .group-ops i:hover { color: #16b777; }
    .content-panel { flex: 1; display: flex; flex-direction: column; gap: 12px; min-width: 0; }
    .upload-zone { border: 2px dashed #ddd; border-radius: 8px; padding: 30px; text-align: center; cursor: pointer; transition: border-color .2s, background .2s; }
    .upload-zone:hover, .upload-zone.dragover { border-color: #16b777; background: #f0faf2; }
    .upload-zone i { font-size: 48px; color: #16b777; display: block; margin-bottom: 10px; }
    .upload-zone p { color: #999; font-size: 13px; }
    .upload-zone .upload-hint { font-size: 12px; color: #bbb; margin-top: 6px; }
    .upload-file-list { margin-top: 12px; max-height: 200px; overflow-y: auto; }
    .upload-file-item { display: flex; align-items: center; justify-content: space-between; padding: 6px 10px; background: #f9f9f9; border-radius: 4px; margin-bottom: 4px; font-size: 13px; }
    .upload-file-item .file-name { flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .upload-file-item .file-size { color: #999; margin-left: 10px; }
    .upload-file-item .file-remove { color: #ff5722; cursor: pointer; margin-left: 10px; }
    .upload-file-item .file-progress { flex: 1; margin: 0 10px; min-width: 120px; }
    .upload-file-item .progress-bar { height: 6px; background: #e8e8e8; border-radius: 3px; overflow: hidden; }
    .upload-file-item .progress-bar .progress-inner { height: 100%; width: 0; background: #16b777; transition: width .2s; }
    .upload-file-item .progress-text { font-size: 12px; color: #999; margin-left: 10px; white-space: nowrap; }
    .upload-file-item .status-text { font-size: 12px; margin-left: 10px; white-space: nowrap; color: #999; }
    .upload-file-item .status-text.done { color: #16b777; }
    .upload-file-item .status-text.paused, .upload-file-item .status-text.fail { color: #ff5722; }
    .upload-file-item .resume-btn { font-size: 12px; color: #16b777; cursor: pointer; margin-left: 10px; white-space: nowrap; }
    .upload-total-bar { margin-top: 10px; padding: 8px 10px; background: #f0faf2; border-radius: 4px; font-size: 13px; color: #333; }
    .upload-total-bar .total-text { display: flex; justify-content: space-between; }
    .upload-total-bar .progress-bar { height: 8px; background: #dceee0; border-radius: 4px; overflow: hidden; margin-top: 6px; }
    .upload-total-bar .progress-bar .progress-inner { height: 100%; width: 0; background: #16b777; transition: width .2s; }
    /* 上传弹窗（表格化新样式）：与替换弹窗共用的 .upload-zone/.upload-file-list 旧样式互不影响 */
    .upload-toolbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
    .upload-toolbar .toolbar-left { display: flex; align-items: center; }
    .upload-dropzone { border: 2px dashed #ddd; border-radius: 8px; min-height: 240px; display: flex; flex-direction: column; align-items: center; justify-content: center; color: #999; font-size: 14px; transition: border-color .2s, background .2s; }
    .upload-dropzone:hover, .upload-dropzone.dragover { border-color: #16b777; background: #f0faf2; }
    .upload-dropzone .drop-limit { margin-top: 12px; font-size: 12px; color: #bbb; line-height: 22px; text-align: left; }
    .upload-list-wrap { display: none; border: 2px dashed #ddd; border-radius: 8px; overflow: hidden; }
    .upload-list-wrap.dragover { border-color: #16b777; background: #f0faf2; }
    .upload-list-wrap .list-scroll { max-height: 280px; overflow-y: auto; }
    .upload-stats { display: none; padding: 8px 12px; background: #f0faf2; color: #16b777; font-size: 13px; }
    .upload-stats .stat-divider { display: inline-block; width: 1px; height: 12px; background: #b7e3c2; margin: 0 10px; vertical-align: middle; }
    .upload-table { width: 100%; border-collapse: collapse; font-size: 13px; }
    .upload-table th, .upload-table td { padding: 8px 12px; text-align: left; border-bottom: 1px solid #f0f0f0; }
    .upload-table th { background: #fafafa; color: #666; font-weight: 500; white-space: nowrap; }
    .upload-table .col-name .file-ico { color: #999; margin-right: 6px; }
    .upload-table .col-name .name-text { display: inline-block; max-width: 260px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; vertical-align: middle; }
    .upload-table .col-size { color: #999; width: 90px; white-space: nowrap; }
    .upload-table .col-status { width: 110px; white-space: nowrap; color: #999; }
    .upload-table .col-status.done { color: #16b777; }
    .upload-table .col-status.fail { color: #ff5722; }
    .upload-table .col-op { width: 70px; white-space: nowrap; }
    .upload-table .col-op .op-link { color: #16b777; cursor: pointer; }
    .upload-table .row-done td { background: #f0faf2; }
    .upload-table.all-done .col-op { display: none; }
    .upload-footer { display: flex; align-items: center; justify-content: space-between; gap: 12px; text-align: right; padding-top: 10px; border-top: 1px solid #f0f0f0; margin-top: 12px; }
    .upload-footer .footer-actions { white-space: nowrap; }
    /* 图片压缩开关：仅在浏览器支持 WebP 且系统白名单允许 webp 时显示 */
    .compress-bar { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; color: #555; cursor: pointer; user-select: none; }
    .compress-bar input[type=checkbox] { width: 14px; height: 14px; margin: 0; accent-color: #16b777; cursor: pointer; }
    .compress-bar .compress-tip { color: #999; font-size: 12px; }
    .upload-table .col-size .size-orig { color: #bbb; text-decoration: line-through; }
    .att-preview { width: 36px; height: 36px; object-fit: cover; border-radius: 4px; border: 1px solid #eee; }
    .att-file-icon { width: 36px; height: 36px; display: flex; align-items: center; justify-content: center; border-radius: 4px; background: #f5f5f5; color: #999; font-size: 20px; }
    .att-name { display: flex; align-items: center; gap: 8px; }
    .att-name span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 200px; }
    .category-tag { display: inline-block; padding: 1px 6px; border-radius: 3px; font-size: 12px; }
    .category-tag.image { background: #e8f5e9; color: #4caf50; }
    .category-tag.file { background: #e3f2fd; color: #2196f3; }
    .category-tag.video { background: #fff3e0; color: #ff9800; }
    .upload-config-bar { background: #fff; border-radius: 6px; padding: 12px 16px; margin-bottom: 12px; display: flex; flex-wrap: wrap; gap: 16px; align-items: center; font-size: 13px; }
    .upload-config-bar .cfg-title { font-weight: 600; color: #333; margin-right: 4px; }
    .upload-config-bar .cfg-item { display: flex; align-items: center; gap: 4px; color: #666; }
    .upload-config-bar .cfg-item .cfg-label { color: #999; }
    .upload-config-bar .cfg-item .cfg-value { color: #16b777; font-weight: 500; }
    .upload-config-bar .cfg-item .cfg-exts { color: #888; font-size: 12px; max-width: 280px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .upload-config-bar .cfg-divider { width: 1px; height: 24px; background: #eee; }
    .upload-config-bar .hash-status { display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 10px; font-size: 12px; }
    .upload-config-bar .hash-status.on { background: #e8f5e9; color: #4caf50; }
    .upload-config-bar .hash-status.off { background: #f5f5f5; color: #999; }
</style>
    @include('admin.partials.permission-script')
</head>
<body>
<div class="pear-container" style="padding: 12px;">
    <div class="attachment-wrap">
        <div class="group-panel collapsed">
            <div class="panel-header">
                <span class="header-text"><i class="fa fa-folder-open-o"></i> 分组列表</span>
                <i class="layui-icon layui-icon-add-1 add-btn" id="addGroupBtn" title="新增分组"></i>
            </div>
            <div class="panel-body" id="groupList"></div>
        </div>
        <div class="group-panel-toggle" id="groupPanelToggle" title="展开/收起分组面板">
            <i class="fa fa-chevron-right"></i>
        </div>

        <div class="content-panel">
            <div class="layui-card">
                <div class="layui-card-body">
                    <form class="layui-form" action="" id="searchForm">
                        <div class="layui-inline">
                            <div class="layui-input-inline">
                                <input type="text" name="keyword" placeholder="文件名" class="layui-input">
                            </div>
                        </div>
                        <div class="layui-inline">
                            <div class="layui-input-inline" style="width:120px;">
                                <input type="text" name="app_id" placeholder="应用ID" class="layui-input">
                            </div>
                        </div>
                        <div class="layui-inline">
                            <div class="layui-input-inline" style="width:120px;">
                                <input type="text" name="user_id" placeholder="用户ID/用户名" class="layui-input">
                            </div>
                        </div>
                        <div class="layui-inline">
                            <div class="layui-input-inline">
                                <select name="category">
                                    <option value="">全部类型</option>
                                    <option value="image">图片</option>
                                    <option value="file">文件</option>
                                    <option value="video">视频</option>
                                </select>
                            </div>
                        </div>
                        <div class="layui-inline">
                            <div class="layui-input-inline" style="width:120px;">
                                <input type="text" name="start_date" id="startDate" placeholder="开始日期" class="layui-input">
                            </div>
                        </div>
                        <div class="layui-inline">
                            <div class="layui-input-inline" style="width:120px;">
                                <input type="text" name="end_date" id="endDate" placeholder="结束日期" class="layui-input">
                            </div>
                        </div>
                        <div class="layui-inline">
                            <button class="layui-btn layui-btn-md" lay-submit lay-filter="att-query">
                                <i class="layui-icon layui-icon-search"></i> 查询
                            </button>
                            <button type="reset" class="layui-btn layui-btn-md layui-btn-primary" id="resetBtn">
                                <i class="layui-icon layui-icon-refresh"></i> 重置
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="upload-config-bar" id="uploadConfigBar">
                <span class="cfg-title">上传配置</span>
                <div class="cfg-item"><span class="cfg-label">图片：</span><span class="cfg-value" id="cfgImgSize">-</span><span class="cfg-exts" id="cfgImgExts"></span></div>
                <div class="cfg-divider"></div>
                <div class="cfg-item"><span class="cfg-label">文件：</span><span class="cfg-value" id="cfgFileSize">-</span><span class="cfg-exts" id="cfgFileExts"></span></div>
                <div class="cfg-divider"></div>
                <div class="cfg-item"><span class="cfg-label">视频：</span><span class="cfg-value" id="cfgVideoSize">-</span><span class="cfg-exts" id="cfgVideoExts"></span></div>
                <div class="cfg-divider"></div>
                <div class="cfg-item"><span class="cfg-label">去重：</span><span class="hash-status on" id="cfgHashStatus"><i class="fa fa-check-circle"></i> 开启</span></div>
            </div>

            <div class="layui-card" style="flex:1; display:flex; flex-direction:column;">
                <div class="layui-card-body" style="flex:1; display:flex; flex-direction:column;">
                    <table id="att-table" lay-filter="att-table"></table>
                </div>
            </div>
        </div>
    </div>

    <script type="text/html" id="att-toolbar">
        <button class="layui-btn layui-btn-sm" lay-event="upload" data-permission="admin.attachment.upload">
            <i class="layui-icon layui-icon-upload"></i> 上传附件
        </button>
        <button class="layui-btn layui-btn-sm layui-btn-warm" lay-event="moveGroup">
            <i class="fa fa-folder-open"></i> 移动分组
        </button>
        <button class="layui-btn layui-btn-danger layui-btn-sm" lay-event="batchRemove" data-permission="admin.attachment.batch-delete">
            <i class="layui-icon layui-icon-delete"></i> 批量删除
        </button>
        <button class="layui-btn layui-btn-sm layui-btn-normal batch-select-btn" lay-event="batchSelect" style="display:none;">
            <i class="layui-icon layui-icon-ok"></i> 批量选择
        </button>
    </script>

    @verbatim
    <script type="text/html" id="att-name-tpl">
        <div class="att-name">
            {{# if(d.category === 'image' && d.url) { }}
            <img src="{{ d.url }}{{# if(d.hash){ }}?v={{ d.hash }}{{# } }}" class="att-preview" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
            <div class="att-file-icon" style="display:none;"><i class="layui-icon layui-icon-picture"></i></div>
            {{# } else if(d.category === 'video') { }}
            <div class="att-file-icon"><i class="layui-icon layui-icon-video"></i></div>
            {{# } else { }}
            <div class="att-file-icon"><i class="layui-icon layui-icon-file"></i></div>
            {{# } }}
            <span title="{{ d.name }}">{{ d.name }}</span>
        </div>
    </script>
    @endverbatim

    @verbatim
    <script type="text/html" id="att-category-tpl">
        <span class="category-tag {{ d.category }}">{{# if(d.category === 'image'){ }}图片{{# } else if(d.category === 'video'){ }}视频{{# } else { }}文件{{# } }}</span>
    </script>
    @endverbatim

    @verbatim
    <script type="text/html" id="att-size-tpl">
        {{# if(d.size < 1024){ }}{{ d.size }}B{{# } else if(d.size < 1024*1024){ }}{{ (d.size/1024).toFixed(1) }}KB{{# } else { }}{{ (d.size/1024/1024).toFixed(1) }}MB{{# } }}
    </script>
    @endverbatim

    @verbatim
    <script type="text/html" id="att-group-tpl">
        {{# if(d.attachment_group){ }}{{ d.attachment_group.name }}{{# } else { }}<span style="color:#999">未分组</span>{{# } }}
    </script>
    @endverbatim

    @verbatim
    <script type="text/html" id="att-bar">
        <div class="layui-btn-container">
            <a class="layui-btn layui-btn-xs layui-btn-normal picker-select-btn" lay-event="select" style="display:none;">选择</a>
            <a class="layui-btn layui-btn-xs" lay-event="preview">预览</a>
            <a class="layui-btn layui-btn-xs layui-btn-normal" lay-event="download">下载</a>
            <a class="layui-btn layui-btn-xs layui-btn-primary" lay-event="replace" data-permission="admin.attachment.upload">替换</a>
            <a class="layui-btn layui-btn-xs layui-btn-warm" lay-event="copyUrl">复制</a>
            <a class="layui-btn layui-btn-xs layui-btn-danger" lay-event="del" data-permission="admin.attachment.destroy">删除</a>
        </div>
    </script>
    @endverbatim
</div>
<script src="{{ asset('CmsProUi/component/layui/layui.js') }}"></script>
<script src="{{ asset('CmsProUi/component/pear/pear.js') }}"></script>
<script src="{{ asset('CmsProUi/component/cmspro-image/cmspro-image.js') }}?v=1.1.0"></script>
<script>
    layui.use(['table', 'form', 'jquery', 'laydate', 'layer'], function() {
        var table = layui.table;
        var form = layui.form;
        var $ = layui.jquery;
        var laydate = layui.laydate;
        var layer = layui.layer;

        // 原生 XHR（分片上传）与 jQuery 共用同一份 CSRF token
        window.csrf_token = '{{ csrf_token() }}';

        $.ajaxSetup({
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
            statusCode: {
                401: function() {
                    layer.msg('登录已过期，请重新登录', {icon: 2, time: 1500}, function() {
                        window.location.href = '/admin/login?redirect=' + encodeURIComponent(window.location.pathname + window.location.search);
                    });
                }
            }
        });

        // 根据权限隐藏工具栏按钮
        $('#att-toolbar [data-permission]').each(function() {
            if (!window.hasPermission || !window.hasPermission($(this).data('permission'))) {
                $(this).hide();
            }
        });

        // 分组面板默认收起，点击标题栏展开/收起（新增分组按钮不触发展收）
        // 单点绑定：用 JS 直接控制内联样式，避免重复绑定与外置 CSS 依赖
        var $groupPanel = $('.group-panel');
        var $toggleBar = $('#groupPanelToggle');
        var $toggleIcon = $toggleBar.find('i');
        function setGroupCollapsed(collapsed) {
            $groupPanel.toggleClass('collapsed', collapsed);
            // 完全收起/展开分组面板：收起时整条隐藏，右侧铺满
            $groupPanel.css('display', collapsed ? 'none' : '');
            $toggleIcon.removeClass('fa-chevron-right fa-chevron-left');
            $toggleIcon.addClass(collapsed ? 'fa-chevron-right' : 'fa-chevron-left');
        }
        setGroupCollapsed(true); // 默认收起
        $('#groupPanelToggle').on('click', function() {
            setGroupCollapsed(!$groupPanel.hasClass('collapsed'));
        });

        var currentGroupId = '';
        var isPickerMode = location.search.indexOf('picker=1') !== -1;

        if (isPickerMode) {
            $('.picker-select-btn').show();
        }

        laydate.render({ elem: '#startDate' });
        laydate.render({ elem: '#endDate' });

        loadGroups();

        function loadGroups() {
            $.get('/api/admin/attachment-groups', function(res) {
                if (res.code !== 0) return;
                var html = '<div class="group-item' + (currentGroupId === '' ? ' active' : '') + '" data-id="">'
                    + '<div class="group-name"><i class="fa fa-files-o"></i> 全部附件</div></div>';
                html += '<div class="group-item' + (currentGroupId === '0' ? ' active' : '') + '" data-id="0">'
                    + '<div class="group-name"><i class="fa fa-star-o"></i> 未分组</div></div>';
                var groups = res.data || [];
                for (var i = 0; i < groups.length; i++) {
                    var g = groups[i];
                    html += '<div class="group-item' + (currentGroupId == g.id ? ' active' : '') + '" data-id="' + g.id + '">'
                        + '<div class="group-name"><i class="fa fa-folder-o"></i> ' + g.name + '</div>'
                        + '<span class="group-count">' + (g.attachments_count || 0) + '</span>'
                        + '<div class="group-ops">'
                        + '<i class="fa fa-edit" data-action="edit" data-id="' + g.id + '" data-name="' + g.name + '" data-desc="' + (g.description || '') + '" title="编辑"></i>'
                        + '<i class="fa fa-trash-o" data-action="del" data-id="' + g.id + '" data-name="' + g.name + '" title="删除"></i>'
                        + '</div></div>';
                }
                $('#groupList').html(html);
                bindGroupEvents();
            });
        }

        function bindGroupEvents() {
            $('.group-item').on('click', function(e) {
                if ($(e.target).closest('.group-ops').length) return;
                currentGroupId = $(this).data('id') + '';
                $('.group-item').removeClass('active');
                $(this).addClass('active');
                table.reload('att-table', { where: { group_id: currentGroupId }, page: { curr: 1 } });
            });

            $('.group-ops i').on('click', function(e) {
                e.stopPropagation();
                var action = $(this).data('action');
                var id = $(this).data('id');
                if (action === 'edit') {
                    openGroupForm(id, $(this).data('name'), $(this).data('desc'));
                } else if (action === 'del') {
                    deleteGroup(id, $(this).data('name'));
                }
            });
        }

        $('#addGroupBtn').on('click', function() { openGroupForm(null, '', ''); });

        function openGroupForm(id, name, desc) {
            var isEdit = !!id;
            layer.open({
                type: 1,
                title: isEdit ? '编辑分组' : '新增分组',
                area: ['380px', '240px'],
                content: '<form class="layui-form" style="padding:20px;" lay-filter="groupForm">'
                    + '<div class="layui-form-item"><label class="layui-form-label">名称</label>'
                    + '<div class="layui-input-block"><input type="text" name="name" value="' + (name || '') + '" class="layui-input" placeholder="分组名称" lay-verify="required"></div></div>'
                    + '<div class="layui-form-item"><label class="layui-form-label">描述</label>'
                    + '<div class="layui-input-block"><input type="text" name="description" value="' + (desc || '') + '" class="layui-input" placeholder="分组描述（可选）"></div></div>'
                    + '<div class="layui-form-item" style="text-align:right;margin-top:16px;">'
                    + '<button type="button" class="layui-btn layui-btn-primary" id="groupCancelBtn">取消</button> '
                    + '<button type="button" class="layui-btn" id="groupSubmitBtn">确定</button></div></form>',
                success: function(layero) {
                    form.render(null, 'groupForm');
                    layero.find('#groupCancelBtn').on('click', function() { layer.closeAll(); });
                    layero.find('#groupSubmitBtn').on('click', function() {
                        var gName = layero.find('input[name=name]').val().trim();
                        var gDesc = layero.find('input[name=description]').val().trim();
                        if (!gName) { layer.msg('请输入分组名称', { icon: 5 }); return; }
                        var url = isEdit ? '/api/admin/attachment-groups/' + id : '/api/admin/attachment-groups';
                        var method = isEdit ? 'PUT' : 'POST';
                        $.ajax({
                            url: url, type: method, dataType: 'json',
                            contentType: 'application/json',
                            data: JSON.stringify({ name: gName, description: gDesc }),
                            success: function(res) {
                                if (res.code === 0) {
                                    layer.msg(isEdit ? '更新成功' : '创建成功', { icon: 1, time: 1000 });
                                    layer.closeAll();
                                    loadGroups();
                                } else {
                                    layer.msg(res.message || '操作失败', { icon: 2 });
                                }
                            },
                            error: function() { layer.msg('请求失败', { icon: 2 }); }
                        });
                    });
                }
            });
        }

        function deleteGroup(id, name) {
            layer.confirm('确定删除分组"' + name + '"？分组下的附件将移至"未分组"', { icon: 3, title: '操作提示' }, function(index) {
                layer.close(index);
                $.ajax({
                    url: '/api/admin/attachment-groups/' + id, type: 'DELETE', dataType: 'json',
                    success: function(res) {
                        if (res.code === 0) {
                            layer.msg('删除成功', { icon: 1, time: 1000 });
                            if (currentGroupId == id) { currentGroupId = ''; }
                            loadGroups();
                            table.reload('att-table');
                        } else {
                            layer.msg(res.message || '删除失败', { icon: 2 });
                        }
                    },
                    error: function() { layer.msg('请求失败', { icon: 2 }); }
                });
            });
        }

        var cols = [[
            { type: 'checkbox', fixed: 'left' },
            { title: 'ID', field: 'id', align: 'center', width: 70, sort: true },
            { title: '文件', field: 'name', align: 'center', minWidth: 200, templet: '#att-name-tpl' },
            { title: '大小', field: 'size', align: 'center', width: 100, templet: '#att-size-tpl' },
            { title: '类型', field: 'category', align: 'center', width: 80, templet: '#att-category-tpl' },
            { title: '应用ID', field: 'app_id', align: 'center', width: 110, templet: function(d) { return d.app_id || '-'; } },
            { title: '上传人', field: 'uploader_name', align: 'center',  templet: function(d) {
                if (!d.uploader_name) { return '-'; }
                return d.uploader_type_label ? d.uploader_name + ' (' + d.uploader_type_label + ')' : d.uploader_name;
            }},
            { title: 'IP', field: 'ip', align: 'center', width: 130 },
            { title: '渠道', field: 'channel', align: 'center', width: 90 },
            { title: '上传时间', field: 'create_time', align: 'center', width: 170 },
            { title: '操作', toolbar: '#att-bar', align: 'center', width: 320, fixed: 'right' }
        ]];

        table.render({
            elem: '#att-table',
            url: '/api/admin/attachments',
            request: { pageName: 'page', limitName: 'per_page' },
            page: { layout: ['count', 'prev', 'page', 'next', 'limit'], groups: 5, limit: 20, limits: [10, 20, 50, 100] },
            cols: cols,
            skin: false,
            toolbar: '#att-toolbar',
            defaultToolbar: [{ title: '刷新', layEvent: 'refresh', icon: 'layui-icon-refresh' }, 'filter', 'print', 'exports'],
            where: { group_id: currentGroupId },
            parseData: function(res) {
                return {
                    "code": res.code === 0 ? 0 : 1,
                    "msg": res.message || "",
                    "count": res.data && res.data.pagination ? res.data.pagination.total : 0,
                    "data": res.data ? res.data.items : []
                };
            },
            done: function() {
                if (isPickerMode) {
                    $('.picker-select-btn').show();
                    $('.batch-select-btn').show();
                }
                // 根据权限隐藏行内操作按钮
                $('td [data-permission]').each(function() {
                    if (!window.hasPermission || !window.hasPermission($(this).data('permission'))) {
                        $(this).hide();
                    }
                });
            }
        });

        form.on('submit(att-query)', function(data) {
            data.field.group_id = currentGroupId;
            table.reload('att-table', { where: data.field, page: { curr: 1 } });
            return false;
        });

        $('#resetBtn').on('click', function() {
            currentGroupId = '';
            $('.group-item').removeClass('active');
            $('.group-item').first().addClass('active');
            setTimeout(function() { table.reload('att-table', { where: {}, page: { curr: 1 } }); }, 50);
        });

        table.on('toolbar(att-table)', function(obj) {
            if (obj.event === 'upload') { openUploadDialog(); }
            else if (obj.event === 'moveGroup') { openMoveGroupDialog(); }
            else if (obj.event === 'batchRemove') { batchRemove(); }
            else if (obj.event === 'batchSelect') { batchSelect(); }
            else if (obj.event === 'refresh') { table.reload('att-table'); }
        });

        table.on('tool(att-table)', function(obj) {
            var d = obj.data;
            if (obj.event === 'select') { selectFile(d); }
            else if (obj.event === 'preview') { previewFile(d); }
            else if (obj.event === 'download') { downloadFile(d); }
            else if (obj.event === 'replace') { replaceFile(d); }
            else if (obj.event === 'copyUrl') { copyUrl(d); }
            else if (obj.event === 'del') { removeFile(obj); }
        });

        // 双击行：预览文件并展示文件信息
        table.on('rowDouble(att-table)', function(obj) {
            showFileDetail(obj.data);
        });

        var uploadConfig = null;

        function loadUploadConfig(callback) {
            if (uploadConfig) { callback(uploadConfig); return; }
            $.get('/api/admin/attachments/upload-config', function(res) {
                if (res.code === 0) {
                    uploadConfig = res.data;
                    renderUploadConfigBar(res.data);
                }
                callback(uploadConfig || {});
            }).fail(function() { callback({}); });
        }

        function renderUploadConfigBar(cfg) {
            $('#cfgImgSize').text((cfg.image_max_size_mb || 0) + 'MB');
            $('#cfgImgExts').text((cfg.image_extensions || []).join(','));
            $('#cfgFileSize').text((cfg.file_max_size_mb || 0) + 'MB');
            $('#cfgFileExts').text((cfg.file_extensions || []).join(','));
            $('#cfgVideoSize').text((cfg.video_max_size_mb || 0) + 'MB');
            $('#cfgVideoExts').text((cfg.video_extensions || []).join(','));
            var $hash = $('#cfgHashStatus');
            if (cfg.hash_check) {
                $hash.removeClass('off').addClass('on').html('<i class="fa fa-check-circle"></i> 开启');
            } else {
                $hash.removeClass('on').addClass('off').html('<i class="fa fa-times-circle"></i> 关闭');
            }
        }

        loadUploadConfig(function() {});

        // ===== 大文件分片上传：常量与工具 =====
        var CHUNK_API_INIT = '/api/admin/attachments/chunk/init';
        var CHUNK_API_UPLOAD = '/api/admin/attachments/chunk/upload';
        var CHUNK_API_COMPLETE = '/api/admin/attachments/chunk/complete';
        var CHUNK_CONCURRENCY = 3;   // 并发分片数：过高会触发浏览器同域连接限制并挤占其他请求
        var CHUNK_MAX_RETRY = 3;     // 单片失败重试次数，退避 1s / 2s / 4s

        // 每个文件的上传上下文，供进度渲染与暂停/继续复用
        var uploadItems = [];
        var uploadRunning = false;
        var uploadRunSeq = 0;   // 上传队列运行序号：关闭弹窗即自增，使仍在跑的旧队列失效
        var uploadCfg = null;   // 上传设置缓存（文件图标按扩展名分类用）
        var uploadStatsMode = '';   // 统计条模式：'' 隐藏 / 'running' 上传中 / 'done' 完成
        var uploadStartedAt = 0;    // 本轮上传开始时间戳（毫秒），完成统计的耗时基准
        var uploadEndedAt = 0;      // 本轮上传结束时间戳（毫秒）

        function formatBytes(bytes) {
            if (!bytes) return '0B';
            var units = ['B', 'KB', 'MB', 'GB'];
            var i = 0, value = bytes;
            while (value >= 1024 && i < units.length - 1) { value /= 1024; i++; }
            return (i === 0 ? value : value.toFixed(1)) + units[i];
        }

        function formatSpeed(bytesPerSecond) {
            return bytesPerSecond > 0 ? formatBytes(bytesPerSecond) + '/s' : '-';
        }

        /**
         * FNV-1a 32 位哈希（字符串输入）
         *
         * 乘法用移位加法实现，避免 JS 数值精度丢失；每步 >>> 0 保持无符号 32 位。
         */
        function fnv1aText(text, seed) {
            var hash = seed >>> 0;
            for (var i = 0; i < text.length; i++) {
                hash ^= text.charCodeAt(i);
                hash = (hash + ((hash << 1) + (hash << 4) + (hash << 7) + (hash << 8) + (hash << 24))) >>> 0;
            }
            return hash >>> 0;
        }

        /** FNV-1a 32 位哈希（字节输入），以上一次的 hash 作为种子续算 */
        function fnv1aBytes(bytes, seed) {
            var hash = seed >>> 0;
            for (var i = 0; i < bytes.length; i++) {
                hash ^= bytes[i];
                hash = (hash + ((hash << 1) + (hash << 4) + (hash << 7) + (hash << 8) + (hash << 24))) >>> 0;
            }
            return hash >>> 0;
        }

        function toHex8(value) {
            return ('00000000' + value.toString(16)).slice(-8);
        }

        /**
         * 计算文件标识（identifier）：32 位十六进制
         *
         * 输入 = 文件名 + 字节数 + 首 1MB 内容 + 尾 1MB 内容。只读首尾各 1MB，
         * 不读全文件——200MB 文件全量哈希在浏览器侧需数十秒，体验不可接受。
         * 用 4 个不同种子的 FNV-1a 拼成 128 位，碰撞概率对本场景足够低；
         * 服务端另以 meta.json 的 name + size 二次比对，碰撞时作废旧会话重建。
         * 输出仅含 [a-f0-9]，正好满足服务端 upload_id 白名单。
         */
        async function calcFileIdentifier(file) {
            var MB = 1048576;
            var headSize = Math.min(MB, file.size);
            var tailSize = Math.min(MB, Math.max(0, file.size - headSize));
            var head = new Uint8Array(await file.slice(0, headSize).arrayBuffer());
            var tail = tailSize > 0
                ? new Uint8Array(await file.slice(file.size - tailSize).arrayBuffer())
                : new Uint8Array(0);

            var prefix = file.name + '|' + file.size + '|';
            var seeds = [0x811c9dc5, 0x01000193, 0x9e3779b9, 0x85ebca6b];
            var hex = '';
            for (var i = 0; i < seeds.length; i++) {
                var hash = fnv1aText(prefix, seeds[i]);
                hash = fnv1aBytes(head, hash);
                hash = fnv1aBytes(tail, hash);
                hex += toHex8(hash);
            }
            return hex;
        }

        /**
         * JSON 表单请求（init / complete 用）
         *
         * 走 jQuery 以自动继承 $.ajaxSetup 的 X-CSRF-TOKEN；显式声明 dataType: 'json'
         * 使响应恒为对象，避免调用方到处判空。
         */
        function postForm(url, data) {
            return new Promise(function (resolve, reject) {
                $.ajax({
                    url: url, type: 'POST', data: data, dataType: 'json',
                    success: function (res) { resolve(res); },
                    error: function (xhr) {
                        var msg = xhr.responseJSON && xhr.responseJSON.message;
                        reject(new Error(msg || ('请求失败（HTTP ' + xhr.status + '）')));
                    }
                });
            });
        }

        /**
         * 原生 XHR 分片上传（带上传进度）
         *
         * 必须手动补三个请求头：
         * - X-CSRF-TOKEN：原生 XHR 不经过 $.ajaxSetup，缺它会被 CSRF 中间件拒绝；
         * - X-Requested-With / Accept：缺它们时 Laravel 的 expectsJson() 为假，
         *   参数校验失败会返回 302 重定向而非 JSON，前端拿到空响应无从提示。
         */
        function postChunk(url, formData, onProgress, item) {
            return new Promise(function (resolve, reject) {
                var xhr = new XMLHttpRequest();
                if (item) item.xhr = xhr;   // 供行级「取消」中断当前分片请求
                xhr.open('POST', url, true);
                xhr.setRequestHeader('X-CSRF-TOKEN', window.csrf_token);
                xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
                xhr.setRequestHeader('Accept', 'application/json');
                xhr.upload.onprogress = function (event) {
                    if (event.lengthComputable) onProgress(event.loaded);
                };
                xhr.onload = function () {
                    var res = null;
                    try { res = JSON.parse(xhr.responseText); } catch (err) { res = null; }
                    if (xhr.status >= 200 && xhr.status < 300 && res && res.code === 0) {
                        resolve(res);
                    } else {
                        reject(new Error((res && res.message) || ('请求失败（HTTP ' + xhr.status + '）')));
                    }
                };
                xhr.onerror = function () { reject(new Error('网络异常，请检查连接后重试')); };
                xhr.ontimeout = function () { reject(new Error('请求超时')); };
                xhr.send(formData);
            });
        }

        /** 第 index 片的字节数（末片通常不足一整片） */
        function chunkBytesOf(item, index) {
            var start = index * item.chunkSize;
            return Math.max(0, Math.min(item.chunkSize, item.file.size - start));
        }

        /** 已传字节 = 各片已收字节之和（并发时各片只更新自己的槽位，避免重复计数） */
        function sumLoaded(item) {
            var total = 0;
            for (var key in item.loadedMap) {
                if (Object.prototype.hasOwnProperty.call(item.loadedMap, key)) total += item.loadedMap[key];
            }
            return total;
        }

        /** 内部状态 → 参考图展示文案的映射（上传中拼百分比） */
        function statusTextOf(item, percent) {
            switch (item.status) {
                case '压缩中': return '压缩中';
                case '上传中': return '上传中(' + percent + '%)';
                case '合并中': return '合并中';
                case '已完成': return '上传成功';
                case '已暂停': return '已暂停';
                case '失败': return '上传失败';
                default: return '等待上传';   // 等待中、计算校验中
            }
        }

        /** 状态列配色：成功绿、暂停/失败红、其余灰 */
        function statusClassOf(item) {
            if (item.status === '已完成') return 'done';
            if (item.status === '已暂停' || item.status === '失败') return 'fail';
            return '';
        }

        /** 操作列：已完成无操作；已暂停可续传；失败可移除；其余可取消 */
        function renderRowOp($row, item) {
            var html = '';
            if (item.status === '已暂停') {
                html = '<span class="op-link resume-btn" data-key="' + item.key + '">续传</span>';
            } else if (item.status === '失败') {
                html = '<span class="op-link file-cancel" data-key="' + item.key + '">移除</span>';
            } else if (item.status !== '已完成') {
                html = '<span class="op-link file-cancel" data-key="' + item.key + '">取消</span>';
            }
            $row.find('.col-op').html(html);
        }

        /** 刷新单个文件的表格行（状态文案、行高亮、操作列），并联动统计条 */
        function renderProgress(item) {
            var $row = $('#uploadFileList tr[data-key="' + item.key + '"]');
            if (!$row.length) { renderStatsBar(); return; }

            var loaded = sumLoaded(item);
            var percent = item.file.size > 0
                ? Math.min(100, Math.floor(loaded / item.file.size * 100)) : 0;

            $row.find('.col-status')
                .attr('class', 'col-status ' + statusClassOf(item))
                .text(statusTextOf(item, percent));
            $row.toggleClass('row-done', item.status === '已完成');
            renderRowOp($row, item);

            renderStatsBar();
        }

        /** 数值展示：最多保留 3 位小数并去掉末尾 0（如 8.124、23.11、4.33） */
        function trimNum(value) {
            return String(parseFloat(Number(value).toFixed(3)));
        }

        function statItem(label, value) {
            return '<span class="stat-item">' + label + ': ' + value + '</span>';
        }

        function statDivider() {
            return '<span class="stat-divider"></span>';
        }

        /**
         * 顶部统计条（参考图3/图4）：
         * 上传中 → 总进度 | 正在上传 | 上传速度 | 预计耗时；
         * 完成   → 上传大小 | 共耗时 | 平均上传速度 | 上传成功个数
         */
        function renderStatsBar() {
            var $bar = $('#uploadStatsBar');
            if (!$bar.length) return;
            if (!uploadStatsMode) { $bar.hide().empty(); return; }

            var loaded = 0, total = 0, speed = 0, doneCount = 0, doneBytes = 0;
            uploadItems.forEach(function (item) {
                total += item.file.size;
                loaded += item.status === '已完成' ? item.file.size : sumLoaded(item);
                if (item.status === '已完成') { doneCount++; doneBytes += item.file.size; }
                speed += item.speed || 0;
            });

            var html;
            if (uploadStatsMode === 'running') {
                var percent = total > 0 ? (loaded / total * 100).toFixed(2) : '0.00';
                var remain = speed > 0 ? trimNum((total - loaded) / speed) + '秒' : '-';
                html = statItem('总进度', percent + '%') + statDivider()
                    + statItem('正在上传', '(' + doneCount + '/' + uploadItems.length + ')') + statDivider()
                    + statItem('上传速度', trimNum(speed / 1048576) + ' MB/s') + statDivider()
                    + statItem('预计耗时', remain);
            } else {
                var span = (uploadEndedAt - uploadStartedAt) / 1000;
                var avg = span > 0 ? doneBytes / span : 0;
                html = statItem('上传大小', (doneBytes / 1048576).toFixed(2) + ' MB') + statDivider()
                    + statItem('共耗时', trimNum(span) + '秒') + statDivider()
                    + statItem('平均上传速度', trimNum(avg / 1048576) + ' MB/s') + statDivider()
                    + statItem('上传成功', doneCount + '个');
            }
            $bar.html(html).show();
        }

        /**
         * 按扩展名取该文件的体积上限（KB）
         *
         * 提到外层作用域是因为三个地方都要用：选文件阶段的前置校验、
         * 取消压缩时的超限提示、上传前压缩的目标体积计算。
         */
        function getMaxSizeForExt(ext, c) {
            c = c || {};
            if ((c.image_extensions || []).indexOf(ext) !== -1) return c.image_max_size || 0;
            if ((c.video_extensions || []).indexOf(ext) !== -1) return c.video_max_size || 0;
            if ((c.file_extensions || []).indexOf(ext) !== -1) return c.file_max_size || 0;
            return 0;
        }

        /**
         * 图片压缩开关的可用性判定
         *
         * 两个前置条件缺一不可：
         * 1. 浏览器能编码 WebP（否则压缩必然失败，开关没有意义）；
         * 2. 系统图片白名单包含 webp（否则压缩后的文件会被服务端 validateFile 直接拒绝）。
         * 任一不满足就隐藏开关，上传行为与改造前完全一致。
         */
        function initCompressOption(cfg) {
            var $bar = $('#compressBar');
            if (!$bar.length) return;

            var supported = !!(window.CmsProImage && CmsProImage.isSupported());
            var allowed = ((cfg && cfg.image_extensions) || []).indexOf('webp') !== -1;

            if (!supported || !allowed) {
                $bar.hide();
                // 隐藏的同时必须置为「未勾选 + 禁用」，否则 isCompressEnabled()
                // 仍会读到 checked=true，导致不支持 WebP 的环境照样走压缩
                $('#compressEnabled').prop('checked', false).prop('disabled', true);
                return;
            }

            $bar.show();
            $('#compressEnabled').prop('checked', true);
        }

        /**
         * 取消勾选时提示：已加入列表的图片是按「压缩后可通过」放行的，
         * 取消后其中超限的文件会退回原始体积，上传阶段将被服务端拒绝
         */
        function bindCompressToggle() {
            $('#compressEnabled').on('change', function () {
                if (this.checked) return;

                var oversized = uploadItems.filter(function (item) {
                    var ext = (item.file.name.split('.').pop() || '').toLowerCase();
                    var maxKB = getMaxSizeForExt(ext, uploadCfg || {});
                    return maxKB > 0 && item.file.size > maxKB * 1024;
                });

                if (oversized.length) {
                    layer.msg('取消压缩后，' + oversized.length + ' 个超过大小限制的文件将无法上传', { icon: 0, time: 3000 });
                }
            });
        }

        /** 按扩展名归类文件图标：图片 / 视频 / 其他 */
        function fileIconClass(name) {
            var ext = (name.split('.').pop() || '').toLowerCase();
            var cfg = uploadCfg || {};
            if ((cfg.image_extensions || []).indexOf(ext) !== -1) return 'fa-file-image-o';
            if ((cfg.video_extensions || []).indexOf(ext) !== -1) return 'fa-file-video-o';
            return 'fa-file-o';
        }

        /** 列表是否「全部已完成」（完成态隐藏操作列、footer 只留继续上传） */
        function isAllDone() {
            return uploadItems.length > 0 && uploadItems.every(function (item) {
                return item.status === '已完成';
            });
        }

        /**
         * 底部按钮显隐：
         * 上传中只显示「取消」；全部完成只显示「继续上传」；
         * 其余状态显示「开始上传」（有暂停项时文案为「重试失败项」）
         */
        function renderFooter() {
            var hasPaused = uploadItems.some(function (item) { return item.status === '已暂停'; });
            var allDone = isAllDone();

            $('#cancelUpload').toggle(uploadRunning);
            $('#resumeUpload').toggle(!uploadRunning && (hasPaused || allDone));
            $('#submitUpload').toggle(!uploadRunning && !allDone)
                .text(hasPaused ? '重试失败项' : '开始上传');
        }

        /** 大小列：压缩生效时展示「原大小 → 压缩后大小」，让用户直接看到收益 */
        function sizeCellHtml(item) {
            if (item.originalSize && item.originalSize > item.file.size) {
                return '<span class="size-orig">' + formatBytes(item.originalSize) + '</span> → '
                    + formatBytes(item.file.size);
            }
            return formatBytes(item.file.size);
        }

        /**
         * 重绘上传弹窗主体：空列表显示拖拽区，有文件显示统计条 + 表格
         *
         * 上传中禁止清空列表，避免正在传的分片写入已删除的上下文；
         * 行级「取消」仍可中断单个文件。
         */
        function renderFileList() {
            var hasFiles = uploadItems.length > 0;
            $('#uploadZone').toggle(!hasFiles);
            $('#uploadListWrap').toggle(hasFiles);
            $('#clearListBtn').toggleClass('layui-btn-disabled', !hasFiles).prop('disabled', !hasFiles);
            $('#uploadTable').toggleClass('all-done', isAllDone());

            var html = '';
            uploadItems.forEach(function (item) {
                html += '<tr data-key="' + item.key + '">'
                    + '<td class="col-name"><i class="fa ' + fileIconClass(item.file.name) + ' file-ico"></i>'
                    + '<span class="name-text" title="' + escapeHtml(item.file.name) + '">'
                    + escapeHtml(item.file.name) + '</span></td>'
                    + '<td class="col-size">' + sizeCellHtml(item) + '</td>'
                    + '<td class="col-status">等待上传</td>'
                    + '<td class="col-op"></td>'
                    + '</tr>';
            });
            $('#uploadFileList').html(html);

            uploadItems.forEach(function (item) { renderProgress(item); });
            if (!hasFiles && uploadStatsMode !== 'running') { uploadStatsMode = ''; renderStatsBar(); }
            renderFooter();
        }

        /**
         * 并发池：最多 limit 个任务同时跑，任一任务抛错即停止派发新任务
         *
         * 已发出的请求不中断（浏览器无法取消已发出的分片而不浪费），
         * 但不再派发后续分片，尽快进入「已暂停」态等待用户续传。
         */
        async function runPool(tasks, limit) {
            var cursor = 0;
            var failure = null;

            async function worker() {
                while (cursor < tasks.length && failure === null) {
                    var current = cursor++;
                    try {
                        await tasks[current]();
                    } catch (err) {
                        failure = err;
                    }
                }
            }

            var workers = [];
            var count = Math.min(limit, tasks.length);
            for (var i = 0; i < count; i++) workers.push(worker());
            await Promise.all(workers);

            if (failure !== null) throw failure;
        }

        /**
         * 速度采样：滑动窗口（最近 3 秒）字节差 / 时间差，避免瞬时值抖动
         */
        function createSpeedMeter() {
            var samples = [];
            return function (loaded) {
                var now = Date.now();
                samples.push({ t: now, b: loaded });
                while (samples.length > 2 && now - samples[0].t > 3000) samples.shift();
                var span = (now - samples[0].t) / 1000;
                return span > 0.2 ? Math.max(0, (loaded - samples[0].b) / span) : 0;
            };
        }

        /**
         * 单片上传，失败自动重试（退避 1s / 2s / 4s）
         *
         * 重试是断点续传体验的关键：网络抖动导致的单片失败不应让整个文件重来。
         * 服务端对同一序号幂等覆盖，因此「上一次其实已成功但响应丢失」也安全。
         */
        async function sendChunkWithRetry(item, index) {
            var start = index * item.chunkSize;
            var blob = item.file.slice(start, start + item.chunkSize);
            var delay = 1000;

            for (var attempt = 1; attempt <= CHUNK_MAX_RETRY; attempt++) {
                // 行级取消：不再派发/重试该文件的分片，交由队列 catch 统一移除
                if (item.cancelled) throw new Error('已取消上传');
                try {
                    var formData = new FormData();
                    formData.append('_token', window.csrf_token);
                    formData.append('upload_id', item.uploadId);
                    formData.append('chunk_index', String(index));
                    formData.append('chunk', blob, 'chunk_' + index + '.part');

                    await postChunk(CHUNK_API_UPLOAD, formData, function (loaded) {
                        // 单片已传字节不得超过该片实际大小，否则总进度会虚高甚至超过 100%；
                        // 取高水位保证重试时总进度只前进不后退（规格要求进度持续递增）
                        item.loadedMap[index] = Math.max(
                            item.loadedMap[index] || 0,
                            Math.min(loaded, chunkBytesOf(item, index))
                        );
                        item.speed = item.speedMeter(sumLoaded(item));
                        renderProgress(item);
                    }, item);

                    item.loadedMap[index] = chunkBytesOf(item, index);
                    item.speed = item.speedMeter(sumLoaded(item));
                    renderProgress(item);
                    return;
                } catch (err) {
                    if (item.cancelled || attempt === CHUNK_MAX_RETRY) throw err;
                    renderProgress(item);
                    await new Promise(function (resolve) { setTimeout(resolve, delay); });
                    delay *= 2;
                }
            }
        }

        /**
         * 走原有单请求通道（use_chunk = false 时的分支，行为与改造前完全一致）
         */
        function uploadByLegacy(item, groupId, appId) {
            var formData = new FormData();
            formData.append('_token', window.csrf_token);
            formData.append('files[]', item.file);
            if (groupId) formData.append('group_id', groupId);
            if (appId) formData.append('app_id', appId);

            return new Promise(function (resolve, reject) {
                $.ajax({
                    url: '/api/admin/attachments/upload', type: 'POST', data: formData,
                    processData: false, contentType: false, dataType: 'json',
                    xhr: function () {
                        var xhr = new XMLHttpRequest();
                        item.xhr = xhr;   // 供行级「取消」中断单请求上传
                        xhr.upload.onprogress = function (event) {
                            if (event.lengthComputable) {
                                item.loadedMap[0] = event.loaded;
                                item.speed = item.speedMeter(event.loaded);
                                renderProgress(item);
                            }
                        };
                        return xhr;
                    },
                    success: function (res) {
                        if (res.code !== 0 || res.data.failed_count > 0) {
                            var reason = (res.data.failed && res.data.failed[0]) ? res.data.failed[0].message : res.message;
                            reject(new Error(reason || '上传失败'));
                            return;
                        }
                        item.loadedMap[0] = item.file.size;
                        renderProgress(item);
                        resolve(res);
                    },
                    error: function (xhr) { reject(new Error('上传失败（HTTP ' + xhr.status + '）')); }
                });
            });
        }

        /**
         * 分片通道：init 取权威片数 → 只传缺失片 → complete 合并入库
         *
         * init 返回的 uploaded 数组即「服务端已收片序号」，因此刷新页面后重新选择
         * 同一文件会自动跳过已传部分——续传能力完全由服务端 identifier 提供，
         * 不依赖 localStorage（File 对象无法跨刷新持久化，存了也拿不回文件）。
         */
        async function uploadByChunk(item, initRes, groupId, appId) {
            var data = initRes.data;
            item.uploadId = data.upload_id;
            item.chunkSize = data.chunk_size;
            item.totalChunks = data.total_chunks;
            item.loadedMap = {};

            data.uploaded.forEach(function (index) {
                item.loadedMap[index] = chunkBytesOf(item, index);
            });
            renderProgress(item);

            var pending = [];
            for (var index = 0; index < data.total_chunks; index++) {
                if (data.uploaded.indexOf(index) === -1) pending.push(index);
            }

            if (pending.length > 0) {
                item.status = '上传中';
                renderProgress(item);
                var tasks = pending.map(function (chunkIndex) {
                    return function () { return sendChunkWithRetry(item, chunkIndex); };
                });
                await runPool(tasks, CHUNK_CONCURRENCY);
            }

            item.status = '合并中';
            item.speed = 0;
            renderProgress(item);

            // 用户在合并前关闭弹窗或行级取消即视为放弃：不再调用 complete，避免已放弃的文件继续入库
            if (item.cancelled) throw new Error('已取消上传');
            if (item.runId !== uploadRunSeq) throw new Error('已取消上传');

            var completeRes = await postForm(CHUNK_API_COMPLETE, {
                _token: window.csrf_token, upload_id: item.uploadId, name: item.file.name,
                group_id: groupId || '', app_id: appId || ''
            });

            if (!completeRes || completeRes.code !== 0 || completeRes.data.failed_count > 0) {
                var reason = (completeRes && completeRes.data && completeRes.data.failed && completeRes.data.failed[0])
                    ? completeRes.data.failed[0].message
                    : ((completeRes && completeRes.message) || '合并失败');
                throw new Error(reason);
            }

            item.loadedMap = { 0: item.file.size };
            return completeRes;
        }

        /** 压缩策略：页面只做策略选择，具体编码由通用组件 CmsProImage 完成 */
        var COMPRESS_QUALITY = 0.75;
        var COMPRESS_MIN_BYTES = 200 * 1024;

        /** 当前上传弹窗是否启用了图片压缩（开关存在且被勾选） */
        function isCompressEnabled() {
            var $el = $('#compressEnabled');
            return $el.length > 0 && !$el.prop('disabled') && $el.prop('checked');
        }

        /**
         * 上传前压缩：只对勾选且可压缩的图片生效，任何失败都回退原文件
         *
         * 压缩必须发生在 calcFileIdentifier 与 chunk init 之前：后续的
         * identifier、size、name、通道判定全部只读 item.file，在这里替换一次
         * 即可让整条链路自洽，无需改动上传 API。
         */
        async function compressItemIfNeeded(item) {
            if (!isCompressEnabled() || !window.CmsProImage) return;
            if (!CmsProImage.isCompressible(item.file)) return;

            item.status = '压缩中';
            item.speed = 0;
            renderProgress(item);

            var limitKB = (uploadCfg && uploadCfg.image_max_size) || 0;
            var result = null;

            try {
                result = await CmsProImage.compress(item.file, {
                    quality: COMPRESS_QUALITY,
                    minBytes: COMPRESS_MIN_BYTES,
                    maxBytes: limitKB > 0 ? limitKB * 1024 : 0,
                    rename: true
                });
            } catch (err) {
                result = null;   // 组件内部已兜底，这里再兜一层，绝不让压缩阻断上传
            }

            if (result) {
                item.originalSize = item.originalSize || result.originalSize;
                if (result.compressed) item.file = result.file;
                item.compressNote = result.reason;
            }

            // 压缩后立即刷新该行的大小列（renderProgress 只更新状态列）
            var $row = $('#uploadFileList tr[data-key="' + item.key + '"]');
            if ($row.length) $row.find('.col-size').html(sizeCellHtml(item));

            // 压缩后仍超限：提前失败，避免把注定被服务端拒绝的文件传上去
            if (result && result.reason === 'too-large') {
                throw new Error('压缩后仍超过大小限制（' + formatBytes(result.outputSize) + '）');
            }

            renderProgress(item);
        }

        /**
         * 处理单个文件：先压缩（可选），再 init 由服务端判定通道，最后走对应通道
         */
        async function processItem(item, groupId, appId) {
            await compressItemIfNeeded(item);

            item.status = '计算校验中';
            item.speedMeter = createSpeedMeter();
            item.speed = 0;
            item.loadedMap = {};
            renderProgress(item);

            item.identifier = await calcFileIdentifier(item.file);

            // 计算校验期间被行级取消：不再进入 init 与上传阶段
            if (item.cancelled) throw new Error('已取消上传');

            item.status = '等待中';
            renderProgress(item);

            var initRes = await postForm(CHUNK_API_INIT, {
                _token: window.csrf_token, name: item.file.name,
                size: String(item.file.size), identifier: item.identifier
            });

            if (!initRes || initRes.code !== 0) {
                throw new Error((initRes && initRes.message) || '初始化失败');
            }

            // 通道判定唯一真相源在服务端：小文件仍走原单请求上传，行为零变化
            return initRes.data.use_chunk
                ? await uploadByChunk(item, initRes, groupId, appId)
                : await uploadByLegacy(item, groupId, appId);
        }

        /**
         * 串行处理待传文件（一个完成再下一个）
         *
         * 串行而非并行：并发切片会让浏览器同时持有多个大 Blob，内存峰值过高。
         * 单文件内部已用 3 路并发分片跑满带宽，串行不会明显拖慢整体。
         */
        async function runUploadQueue() {
            var runId = ++uploadRunSeq;
            var groupId = currentGroupId;   // 本页分组来自左侧分组树，空串表示未分组
            var appId = '';                 // 本页无应用维度
            var pendingItems = uploadItems.filter(function (item) {
                return item.status !== '已完成';
            });

            if (!pendingItems.length) { layer.msg('没有需要上传的文件', { icon: 0 }); return; }

            uploadRunning = true;
            uploadStartedAt = Date.now();
            uploadStatsMode = 'running';
            renderFileList();

            var successList = [], failedList = [];
            for (var i = 0; i < pendingItems.length; i++) {
                if (runId !== uploadRunSeq) return;
                var item = pendingItems[i];
                // 行级取消或已被移出列表的文件直接跳过
                if (item.cancelled || uploadItems.indexOf(item) === -1) continue;
                try {
                    item.runId = runId;
                    await processItem(item, groupId, appId);
                    item.status = '已完成';
                    item.speed = 0;
                    renderProgress(item);
                    successList.push(item.file.name);
                } catch (err) {
                    // 行级取消：静默移除该文件，不计入失败
                    if (item.cancelled) {
                        uploadItems = uploadItems.filter(function (it) { return it.key !== item.key; });
                        renderFileList();
                        continue;
                    }
                    // 分片通道失败转「已暂停」（可续传）；单请求通道失败即「失败」
                    item.status = item.uploadId ? '已暂停' : '失败';
                    item.speed = 0;
                    item.error = err.message || '上传失败';
                    renderProgress(item);
                    failedList.push({ name: item.file.name, reason: item.error });
                }
            }

            if (runId !== uploadRunSeq) return;
            uploadRunning = false;
            uploadEndedAt = Date.now();
            // 全部完成切「完成统计」（参考图4）；有暂停/失败则隐藏统计条等待用户处置
            uploadStatsMode = isAllDone() ? 'done' : '';
            renderFileList();
            finishUpload(successList, failedList);
        }

        /**
         * 收尾：全部成功不再自动关窗，保留完成统计与「继续上传」（参考图4）；
         * 有暂停/失败项时保留弹窗供续传或重试。列表刷新照常执行。
         */
        function finishUpload(successList, failedList) {
            // 全部被取消时无任何入库变化，不提示
            if (successList.length === 0 && failedList.length === 0) return;

            table.reload('att-table');
            loadGroups();

            if (failedList.length === 0) {
                layer.msg('上传成功', { icon: 1, time: 1500 });
                return;
            }

            var hasPaused = uploadItems.some(function (item) { return item.status === '已暂停'; });
            if (hasPaused) {
                layer.msg(failedList.length + ' 个文件上传中断，可点击「继续上传」从断点续传', { icon: 2, time: 4000 });
                return;
            }

            var names = failedList.map(function (item) {
                return item.name + '（' + item.reason + '）';
            }).join('；');
            layer.msg('部分文件上传失败：' + names, { icon: 2, time: 4000 });
        }

        /** 拖拽区限制描述：按「系统设置 → 上传设置」动态拼接（图片/文件/视频三行） */
        function buildDropHint(cfg) {
            var rows = [
                { label: '图片', exts: cfg.image_extensions, size: cfg.image_max_size_mb },
                { label: '文件', exts: cfg.file_extensions, size: cfg.file_max_size_mb },
                { label: '视频', exts: cfg.video_extensions, size: cfg.video_max_size_mb }
            ];
            var html = '';
            rows.forEach(function (row) {
                if (!row.exts || !row.exts.length) return;
                html += '<p>' + row.label + '最大' + (row.size || 0) + 'MB（'
                    + row.exts.join(', ') + '）</p>';
            });
            return html ? '<div class="drop-limit">' + html + '</div>' : '';
        }

        function openUploadDialog() {
            loadUploadConfig(function(cfg) {
                // 弹窗结构（参考图1-4）：工具栏（上传文件/清空列表）
                // + 空态拖拽区 / 文件表格（统计条 + 列表）+ 底部操作按钮
                var content = '<div style="padding:16px 20px;">'
                    + '<div class="upload-toolbar">'
                    + '<div class="toolbar-left">'
                    + '<button type="button" class="layui-btn layui-btn-sm layui-btn-normal" id="pickFileBtn">上传文件</button>'
                    + '</div>'
                    + '<button type="button" class="layui-btn layui-btn-sm layui-btn-primary layui-btn-disabled" id="clearListBtn" disabled>清空列表</button>'
                    + '</div>'
                    + '<div class="upload-dropzone" id="uploadZone"><span>请将需要上传的文件/文件夹拖到此处</span>'
                    + buildDropHint(cfg) + '</div>'
                    + '<div class="upload-list-wrap" id="uploadListWrap">'
                    + '<div class="upload-stats" id="uploadStatsBar"></div>'
                    + '<div class="list-scroll">'
                    + '<table class="upload-table" id="uploadTable">'
                    + '<thead><tr><th>文件名</th><th class="col-size">文件大小</th>'
                    + '<th class="col-status">上传状态</th><th class="col-op">操作</th></tr></thead>'
                    + '<tbody id="uploadFileList"></tbody>'
                    + '</table></div></div>'
                    + '<input type="file" id="fileInput" multiple style="display:none;">'
                    + '<div class="upload-footer">'
                    + '<label class="compress-bar" id="compressBar" title="勾选后先在浏览器本地压缩为 WebP，压缩失败或没有收益时自动改用原文件上传">'
                    + '<input type="checkbox" id="compressEnabled" checked>'
                    + '<span>图片压缩</span>'
                    + '<span class="compress-tip">WEBP · 质量 75%</span>'
                    + '</label>'
                    + '<div class="footer-actions">'
                    + '<button type="button" class="layui-btn layui-btn-sm layui-btn-primary" id="cancelUpload" style="display:none;">取消</button> '
                    + '<button type="button" class="layui-btn layui-btn-sm" id="resumeUpload" style="display:none;">继续上传</button> '
                    + '<button type="button" class="layui-btn layui-btn-sm layui-btn-normal" id="submitUpload">开始上传</button>'
                    + '</div>'
                    + '</div></div>';

                uploadItems = [];
                uploadRunning = false;
                uploadCfg = cfg;
                uploadStatsMode = '';
                uploadStartedAt = 0;
                uploadEndedAt = 0;

                layer.open({
                    type: 1, title: '上传附件', area: ['660px', '600px'],
                    content: content,
                    success: function(layero) {
                        var $zone = $('#uploadZone');
                        var $listWrap = $('#uploadListWrap');
                        var $input = $('#fileInput');

                        // 图片压缩开关：能力与白名单双判定，不满足则整条隐藏
                        initCompressOption(cfg);
                        bindCompressToggle();

                        // 拖放：空态拖拽区与文件列表容器都接受投放（参考图1/图2），支持文件夹
                        function bindDrop($el) {
                            $el.on('dragover', function(e) { e.preventDefault(); $el.addClass('dragover'); });
                            $el.on('dragleave drop', function(e) { e.preventDefault(); $el.removeClass('dragover'); });
                            $el.on('drop', function(e) {
                                e.preventDefault();
                                collectDroppedFiles(e.originalEvent.dataTransfer, addFiles);
                            });
                        }
                        bindDrop($zone);
                        bindDrop($listWrap);

                        $('#pickFileBtn').on('click', function() { $input.trigger('click'); });
                        $input.on('change', function() {
                            addFiles(this.files);
                            this.value = '';
                        });

                        // 清空列表：仅空态可用（有文件且未在上传时），上传中禁止以免破坏在传上下文
                        $('#clearListBtn').on('click', function () {
                            if (uploadRunning) { layer.msg('上传进行中，请先取消上传', { icon: 0 }); return; }
                            if (!uploadItems.length) return;
                            uploadItems = [];
                            uploadStatsMode = '';
                            renderFileList();
                        });

                        /**
                         * 读取拖放内容：优先走 DataTransferItem 的目录条目（支持文件夹递归），
                         * 浏览器不支持时退化为 dataTransfer.files（仅平铺文件）
                         */
                        function collectDroppedFiles(dataTransfer, callback) {
                            var items = dataTransfer.items;
                            if (!items || !items.length || !items[0].webkitGetAsEntry) {
                                callback(dataTransfer.files);
                                return;
                            }
                            var entries = [];
                            for (var i = 0; i < items.length; i++) {
                                var entry = items[i].webkitGetAsEntry();
                                if (entry) entries.push(entry);
                            }
                            var collected = [];
                            (async function () {
                                for (var j = 0; j < entries.length; j++) {
                                    await collectEntryFiles(entries[j], collected);
                                }
                                callback(collected);
                            })();
                        }

                        /** 递归读取目录条目，收集其中全部普通文件 */
                        async function collectEntryFiles(entry, collected) {
                            if (entry.isFile) {
                                var file = await new Promise(function (resolve) { entry.file(resolve); });
                                collected.push(file);
                                return;
                            }
                            if (!entry.isDirectory) return;
                            var reader = entry.createReader();
                            // readEntries 单次最多返回 100 条，必须循环读到空数组为止
                            for (;;) {
                                var batch = await new Promise(function (resolve) { reader.readEntries(resolve); });
                                if (!batch.length) break;
                                for (var k = 0; k < batch.length; k++) {
                                    await collectEntryFiles(batch[k], collected);
                                }
                            }
                        }

                        /**
                         * 收集待传文件，并按当前上传设置做与后端一致的前置体积校验
                         *
                         * 前端校验只为尽早提示，后端 init 与 AttachmentService::upload() 仍会
                         * 各自独立校验，不依赖前端结论。
                         */
                        function addFiles(files) {
                            var compressOn = isCompressEnabled() && !!window.CmsProImage;
                            for (var i = 0; i < files.length; i++) {
                                var file = files[i];
                                var ext = (file.name.split('.').pop() || '').toLowerCase();
                                var maxSizeMB = getMaxSizeForExt(ext, cfg) / 1024; // 该函数返回 KB，统一换算为 MB
                                // 勾选压缩且该文件可压缩时，体积校验推迟到压缩之后：
                                // 否则 8MB 的手机原图会在选文件阶段就被拒，压缩根本没有机会执行
                                var deferSizeCheck = compressOn && CmsProImage.isCompressible(file);
                                if (!deferSizeCheck && maxSizeMB && file.size > maxSizeMB * 1024 * 1024) {
                                    layer.msg('文件 ' + file.name + ' 超过大小限制（最大 ' + maxSizeMB + 'MB）', { icon: 2 });
                                    continue;
                                }
                                uploadItems.push({
                                    key: 'f' + Date.now() + '_' + i + '_' + uploadItems.length,
                                    file: file,
                                    originalSize: file.size,   // 压缩前的体积，用于展示「原大小 → 压缩后」
                                    status: '等待中',
                                    identifier: '', uploadId: '', chunkSize: 0, totalChunks: 0,
                                    loadedMap: {}, speed: 0, error: '',
                                    speedMeter: createSpeedMeter(),
                                    cancelled: false,   // 行级「取消」标记
                                    xhr: null           // 当前在途请求，取消时 abort
                                });
                            }
                            renderFileList();
                        }

                        // 取消：上传进行中需二次确认，避免误点丢失已传数据
                        $('#cancelUpload').on('click', function () {
                            if (uploadRunning) {
                                layer.confirm('上传未完成，确定放弃？', { icon: 3, title: '提示' }, function (index) {
                                    layer.close(index);
                                    layer.closeAll();
                                });
                                return;
                            }
                            layer.closeAll();
                        });

                        // 继续上传：完成态（参考图4）清空列表开启新一轮；
                        // 暂停态对「已暂停」文件重新 init，服务端返回已收片序号，只补传缺失部分
                        $('#resumeUpload').on('click', function () {
                            if (uploadRunning) return;
                            if (isAllDone()) {
                                uploadItems = [];
                                uploadStatsMode = '';
                                renderFileList();
                                return;
                            }
                            runUploadQueue();
                        });

                        $('#submitUpload').on('click', function () {
                            if (uploadRunning) return;
                            if (!uploadItems.length) { layer.msg('请选择要上传的文件', { icon: 0 }); return; }
                            runUploadQueue();
                        });

                        // 事件委托：行级「取消/移除」——上传中中止当前请求并打取消标记
                        //（由队列 catch 统一移除）；未开始上传的直接从列表移除
                        $('#uploadFileList').on('click', '.file-cancel', function () {
                            var key = String($(this).data('key'));
                            var target = null;
                            uploadItems.forEach(function (it) { if (it.key === key) target = it; });
                            if (!target || target.status === '已完成') return;
                            if (target.status === '上传中' || target.status === '合并中' || target.status === '计算校验中') {
                                target.cancelled = true;
                                if (target.xhr) { try { target.xhr.abort(); } catch (err) { /* 忽略 */ } }
                            } else {
                                uploadItems = uploadItems.filter(function (it) { return it.key !== key; });
                                renderFileList();
                            }
                        });

                        // 事件委托：行内「续传」直接续传队列
                        $('#uploadFileList').on('click', '.resume-btn', function () {
                            if (!uploadRunning) runUploadQueue();
                        });

                        // 有进行中的上传时拦截页面关闭，防止误刷新导致重传
                        $(window).on('beforeunload.attachmentUpload', function () {
                            return uploadRunning ? '上传尚未完成，确定离开此页面？' : undefined;
                        });
                    },
                    end: function () {
                        // 弹窗关闭即让仍在跑的旧队列失效，避免它关掉下次打开的弹窗
                        uploadRunSeq++;
                        uploadRunning = false;
                        $(window).off('beforeunload.attachmentUpload');
                    }
                });
            });
        }

        function selectFile(d) {
            sessionStorage.setItem('selectedAttachmentUrl', d.url);
            var parentIndex = parent.layer.getFrameIndex(window.name);
            parent.layer.close(parentIndex);
        }

        // 批量选择（picker 模式）：将选中附件 URL 以 JSON 数组写入 selectedAttachmentUrls 后关闭弹窗
        function batchSelect() {
            var checkData = table.checkStatus('att-table').data;
            if (checkData.length === 0) { layer.msg('未选中数据', { icon: 3 }); return; }
            var urls = [];
            for (var i = 0; i < checkData.length; i++) {
                if (checkData[i].url) { urls.push(checkData[i].url); }
            }
            sessionStorage.setItem('selectedAttachmentUrls', JSON.stringify(urls));
            var parentIndex = parent.layer.getFrameIndex(window.name);
            parent.layer.close(parentIndex);
        }

        function previewFile(d) {
            if (d.category === 'image') {
                layer.open({
                    type: 1, title: d.name, area: ['auto', 'auto'],
                    maxWidth: 900, maxHeight: 600,
                    content: '<div style="padding:10px;text-align:center;"><img src="' + d.url + (d.hash ? '?v=' + d.hash : '') + '" style="max-width:860px;max-height:560px;"></div>'
                });
            } else if (d.category === 'video') {
                layer.open({
                    type: 1, title: d.name, area: ['680px', '440px'],
                    content: '<div style="padding:10px;text-align:center;"><video src="' + d.url + '" controls style="max-width:640px;max-height:400px;"></video></div>'
                });
            } else {
                window.open(d.url, '_blank');
            }
        }

        // 双击预览：图片/视频/音频在线预览，其它类型展示链接地址
        function showFileDetail(d) {
            var ext = String(d.extension || (d.name || '').split('.').pop() || '').toLowerCase();
            var audioExts = ['mp3', 'wav', 'ogg', 'aac', 'flac', 'm4a', 'wma', 'opus'];
            var isImage = d.category === 'image';
            var isVideo = d.category === 'video';
            var isAudio = !isImage && !isVideo && audioExts.indexOf(ext) !== -1;
            var typeText = isImage ? '图片' : isVideo ? '视频' : isAudio ? '音频' : '文件';
            var src = d.url + (d.hash ? '?v=' + d.hash : '');
            var previewHtml;

            if (isImage) {
                previewHtml = '<div style="padding:10px;text-align:center;background:#fafafa;border-radius:4px;">'
                    + '<img src="' + escapeHtml(src) + '" style="max-width:100%;max-height:360px;" onerror="this.style.display=\'none\'"></div>';
            } else if (isVideo) {
                previewHtml = '<div style="padding:10px;text-align:center;background:#fafafa;border-radius:4px;">'
                    + '<video src="' + escapeHtml(src) + '" controls style="max-width:100%;max-height:360px;"></video></div>';
            } else if (isAudio) {
                previewHtml = '<div style="padding:18px 16px;background:#fafafa;border-radius:4px;">'
                    + '<audio src="' + escapeHtml(src) + '" controls style="width:100%;"></audio></div>';
            } else {
                previewHtml = '<div style="padding:16px;background:#fafafa;border-radius:4px;font-size:13px;color:#666;word-break:break-all;">'
                    + '该类型文件不支持在线预览，可使用链接地址访问：<a href="' + escapeHtml(src) + '" target="_blank" style="color:#16b777;">' + escapeHtml(d.url) + '</a></div>';
            }

            var size = Number(d.size) || 0;
            var sizeStr = size < 1024 ? size + 'B' : size < 1048576 ? (size / 1024).toFixed(1) + 'KB' : (size / 1048576).toFixed(1) + 'MB';
            var uploader = d.uploader_name ? d.uploader_name + (d.uploader_type_label ? ' (' + d.uploader_type_label + ')' : '') : '-';
            var groupName = d.attachment_group && d.attachment_group.name ? d.attachment_group.name : '未分组';

            var rows = [
                ['文件名称', escapeHtml(d.name) || '-'],
                ['文件类型', typeText],
                ['文件大小', sizeStr],
                ['应用ID', escapeHtml(d.app_id) || '-'],
                ['上传人', escapeHtml(uploader)],
                ['渠道', escapeHtml(d.channel) || '-'],
                ['分组', escapeHtml(groupName)],
                ['IP', escapeHtml(d.ip) || '-'],
                ['上传时间', escapeHtml(d.create_time) || '-'],
                ['文件地址', '<a href="' + escapeHtml(src) + '" target="_blank" style="color:#16b777;word-break:break-all;">' + escapeHtml(d.url) + '</a>']
            ];
            var infoHtml = '';
            for (var i = 0; i < rows.length; i++) {
                infoHtml += '<div style="display:flex;padding:8px 2px;border-bottom:1px dashed #eef0f2;font-size:13px;">'
                    + '<div style="flex:0 0 90px;color:#999;">' + rows[i][0] + '</div>'
                    + '<div style="flex:1;min-width:0;color:#333;word-break:break-all;">' + rows[i][1] + '</div></div>';
            }

            layer.open({
                type: 1, title: '文件预览', area: ['760px', '640px'],
                content: '<div style="padding:16px;">' + previewHtml + '<div style="margin-top:12px;">' + infoHtml + '</div></div>'
            });
        }

        // 点击文件列缩略图：图片类型弹出预览层（.att-preview 仅图片渲染，委托绑定兼容表格重载）
        $(document).on('click', '.att-preview', function() {
            var $img = $(this);
            var name = $img.closest('.att-name').find('span').attr('title') || '图片预览';
            layer.open({
                type: 1, title: name, area: ['auto', 'auto'],
                maxWidth: 900, maxHeight: 600,
                content: '<div style="padding:10px;text-align:center;"><img src="' + $img.attr('src') + '" style="max-width:860px;max-height:560px;"></div>'
            });
        });

        function downloadFile(d) {
            var xhr = new XMLHttpRequest();
            xhr.open('GET', d.url, true);
            xhr.responseType = 'blob';
            xhr.onload = function() {
                if (xhr.status === 401) {
                    layer.msg('登录已过期，请重新登录', {icon: 2, time: 1500}, function() {
                        window.location.href = '/admin/login?redirect=' + encodeURIComponent(window.location.pathname + window.location.search);
                    });
                    return;
                }
                if (xhr.status === 200) {
                    var blob = xhr.response;
                    var link = document.createElement('a');
                    link.href = window.URL.createObjectURL(blob);
                    link.download = d.name;
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                    window.URL.revokeObjectURL(link.href);
                    layer.msg('下载成功', { icon: 1, time: 1000 });
                } else {
                    layer.msg('下载失败', { icon: 2 });
                }
            };
            xhr.onerror = function() { layer.msg('下载失败', { icon: 2 }); };
            xhr.send();
        }

        function escapeHtml(text) {
            return String(text == null ? '' : text)
                .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
        }

        // 替换附件文件：保持附件 ID 与 URL 不变，仅允许同类型替换
        function replaceFile(d) {
            loadUploadConfig(function(cfg) {
                var category = d.category;
                var exts = category === 'image' ? (cfg.image_extensions || [])
                    : category === 'video' ? (cfg.video_extensions || [])
                    : category === 'file' ? (cfg.file_extensions || []) : null;
                if (!exts) {
                    layer.msg('该附件类型不支持替换', { icon: 5 });
                    return;
                }
                var maxSizeMB = category === 'image' ? (cfg.image_max_size_mb || 0)
                    : category === 'video' ? (cfg.video_max_size_mb || 0) : (cfg.file_max_size_mb || 0);
                var maxMB = maxSizeMB > 0 ? maxSizeMB : '不限';
                var typeLabel = category === 'image' ? '图片' : category === 'video' ? '视频' : '文件';
                var replaceTarget = null;
                var originalTarget = null;
                var compressInfo = null;
                var compressSeq = 0;

                // 输出格式跟随原附件扩展名：webp 附件输出 webp、jpg 输出 jpeg、png 输出 png。
                // 框架的替换语义是「覆盖写原物理文件、URL 保持不变」，所以绝不能换成别的扩展名。
                var extFormats = { jpg: 'jpeg', jpeg: 'jpeg', jfif: 'jpeg', png: 'png', webp: 'webp' };
                var targetExt = String(d.extension || (String(d.name || '').indexOf('.') > 0 ? d.name.split('.').pop() : '') || '').toLowerCase();
                var compressFormat = extFormats[targetExt] || null;

                // 图片压缩控件：仅图片类别且输出格式可编码时显示，默认开启
                var compressHtml = (category === 'image' && compressFormat)
                    ? '<div style="display:flex;align-items:center;gap:10px;font-size:13px;color:#666;margin-bottom:10px;">'
                        + '<label style="display:flex;align-items:center;gap:6px;cursor:pointer;margin:0;">'
                        + '<input type="checkbox" id="replaceCompressToggle" checked style="margin:0;"> 图片压缩</label>'
                        + '<span style="color:#999;">输出保持 .' + targetExt + '，质量 75%</span>'
                        + '</div>'
                    : '';

                var content = '<div style="padding:20px;">'
                    + '<div style="background:#f8f9fa;border:1px solid #eef0f2;border-radius:4px;padding:10px 12px;font-size:13px;color:#666;margin-bottom:12px;">'
                    + '<div style="margin-bottom:4px;word-break:break-all;"><span style="color:#999;">原文件：</span>' + escapeHtml(d.name) + '</div>'
                    + '<div style="word-break:break-all;"><span style="color:#999;">链接：</span>' + escapeHtml(d.url) + '（替换后保持不变）</div></div>'
                    + compressHtml
                    + '<div class="upload-zone" id="replaceZone" style="position:relative;">'
                    + '<input type="file" id="replaceInput" style="position:absolute;top:0;left:0;width:100%;height:100%;opacity:0;cursor:pointer;z-index:1;">'
                    + '<div style="pointer-events:none;position:relative;z-index:0;">'
                    + '<i class="layui-icon layui-icon-upload"></i>'
                    + '<p>点击选择要替换的文件</p>'
                    + '<p class="upload-hint">仅支持' + typeLabel + '（' + exts.join(', ') + '），最大' + maxMB + 'MB</p>'
                    + '</div></div>'
                    + '<div class="upload-file-list" id="replaceFileList"></div>'
                    + '<div style="text-align:right;margin-top:16px;">'
                    + '<button type="button" class="layui-btn layui-btn-primary" id="replaceCancelBtn">取消</button> '
                    + '<button type="button" class="layui-btn layui-btn-primary" id="replaceMoreBtn" style="display:none;">继续添加</button> '
                    + '<button type="button" class="layui-btn" id="replaceSubmitBtn" disabled>确认替换</button></div></div>';

                layer.open({
                    type: 1, title: '替换附件', area: ['520px', '460px'], content: content,
                    success: function(layero) {
                        var $zone = layero.find('#replaceZone');
                        var $input = layero.find('#replaceInput');
                        var $list = layero.find('#replaceFileList');
                        var $submit = layero.find('#replaceSubmitBtn');
                        var $more = layero.find('#replaceMoreBtn');
                        var $toggle = layero.find('#replaceCompressToggle');

                        // 选择文件后隐藏替换选择区，通过「继续添加」再次调起文件选择
                        $more.on('click', function() { $input[0].click(); });

                        $toggle.on('change', function() {
                            if (!$toggle.prop('checked')) {
                                compressInfo = null;
                                replaceTarget = originalTarget;
                                renderTarget();
                                return;
                            }
                            if (originalTarget) { maybeCompress(); }
                        });

                        $input.on('change', function() { chooseFile(this.files); this.value = ''; });
                        $zone.on('dragover', function(e) { e.preventDefault(); $zone.addClass('dragover'); });
                        $zone.on('dragleave drop', function(e) { e.preventDefault(); $zone.removeClass('dragover'); });
                        $zone.on('drop', function(e) {
                            e.preventDefault();
                            chooseFile(e.originalEvent.dataTransfer.files);
                        });

                        function formatSize(size) {
                            return size < 1024 ? size + 'B' : size < 1048576 ? (size / 1024).toFixed(1) + 'KB' : (size / 1048576).toFixed(1) + 'MB';
                        }

                        function chooseFile(files) {
                            if (!files || files.length === 0) { return; }
                            var f = files[0];
                            var ext = f.name.split('.').pop().toLowerCase();
                            if (exts.indexOf(ext) === -1) {
                                layer.msg('仅支持 ' + exts.join(', ') + ' 格式', { icon: 5 });
                                return;
                            }
                            if (maxSizeMB > 0 && f.size > maxSizeMB * 1024 * 1024) {
                                layer.msg('文件大小超过限制（最大' + maxMB + 'MB）', { icon: 5 });
                                return;
                            }
                            originalTarget = f;
                            replaceTarget = f;
                            compressInfo = null;
                            renderTarget();
                            maybeCompress();
                        }

                        // 把压缩结果的扩展名改回原附件扩展名，保证服务端记录的 extension 与路径后缀一致
                        function forceExtension(file, ext) {
                            if (!file || !ext) { return file; }
                            var name = String(file.name || 'image');
                            var index = name.lastIndexOf('.');
                            var next = (index > 0 ? name.slice(0, index) : name) + '.' + ext;
                            if (next === name) { return file; }
                            try {
                                return new File([file], next, { type: file.type || '' });
                            } catch (err) {
                                return file;
                            }
                        }

                        // 浏览器端压缩：输出格式跟随原附件；不支持、无收益、异常一律回退原文件
                        function maybeCompress() {
                            if (!$toggle.length || !$toggle.prop('checked') || !originalTarget) { return; }
                            if (typeof CmsProImage === 'undefined' || !compressFormat) { return; }

                            var seq = ++compressSeq;
                            $submit.prop('disabled', true);
                            $list.html('<div style="font-size:12px;color:#999;padding:6px 0;">正在压缩…</div>');

                            CmsProImage.compress(originalTarget, { format: compressFormat, quality: 0.75 }).then(function(result) {
                                if (seq !== compressSeq || !originalTarget) { return; }
                                if (result.compressed) {
                                    replaceTarget = forceExtension(result.file, targetExt);
                                    compressInfo = { from: result.originalSize, to: result.outputSize };
                                } else {
                                    replaceTarget = originalTarget;
                                    compressInfo = null;
                                }
                                renderTarget();
                            }).catch(function() {
                                if (seq !== compressSeq) { return; }
                                replaceTarget = originalTarget;
                                compressInfo = null;
                                renderTarget();
                            });
                        }

                        function renderTarget() {
                            // 已选文件时隐藏替换选择区，显示「继续添加」
                            var hasTarget = !!replaceTarget;
                            $zone.toggle(!hasTarget);
                            $more.toggle(hasTarget);
                            if (!replaceTarget) {
                                $list.html('');
                                $submit.prop('disabled', true);
                                return;
                            }
                            var gain = compressInfo && compressInfo.to > 0 && compressInfo.from > 0
                                ? ' <span style="color:#16b777;">← ' + formatSize(compressInfo.from) + '，省 ' + Math.round((1 - compressInfo.to / compressInfo.from) * 100) + '%</span>'
                                : '';
                            $list.html('<div class="upload-file-item"><span class="file-name">' + escapeHtml(replaceTarget.name) + '</span>'
                                + '<span class="file-size">' + formatSize(replaceTarget.size) + gain + '</span>'
                                + '<i class="fa fa-times file-remove" id="replaceFileRemove"></i></div>');
                            $list.find('#replaceFileRemove').on('click', function() {
                                originalTarget = null;
                                replaceTarget = null;
                                compressInfo = null;
                                compressSeq++;
                                renderTarget();
                            });
                            $submit.prop('disabled', false);
                        }

                        layero.find('#replaceCancelBtn').on('click', function() { layer.closeAll(); });

                        $submit.on('click', function() {
                            if (!replaceTarget) { return; }
                            $submit.prop('disabled', true).text('替换中...');
                            var formData = new FormData();
                            formData.append('_token', '{{ csrf_token() }}');
                            // Laravel 不解析 multipart 的 PUT 请求体，用 POST + _method 伪装成 PUT
                            formData.append('_method', 'PUT');
                            formData.append('file', replaceTarget);
                            $.ajax({
                                url: '/api/admin/attachments/' + d.id + '/replace',
                                type: 'POST', data: formData,
                                processData: false, contentType: false,
                                success: function(res) {
                                    if (res.code === 0) {
                                        layer.closeAll();
                                        layer.msg('替换成功', { icon: 1, time: 1200 });
                                        table.reload('att-table');
                                        loadGroups();
                                    } else {
                                        layer.msg(res.message || '替换失败', { icon: 2 });
                                        $submit.prop('disabled', false).text('确认替换');
                                    }
                                },
                                error: function(xhr) {
                                    var msg = (xhr.responseJSON && xhr.responseJSON.message) || '替换请求失败';
                                    layer.msg(msg, { icon: 2 });
                                    $submit.prop('disabled', false).text('确认替换');
                                }
                            });
                        });
                    }
                });
            });
        }

        function copyUrl(d) {
            var url = d.url;
            if (navigator.clipboard) {
                navigator.clipboard.writeText(url).then(function() {
                    layer.msg('已复制链接', { icon: 1, time: 1000 });
                });
            } else {
                var input = document.createElement('input');
                input.value = url;
                document.body.appendChild(input);
                input.select();
                document.execCommand('copy');
                document.body.removeChild(input);
                layer.msg('已复制链接', { icon: 1, time: 1000 });
            }
        }

        function removeFile(obj) {
            layer.confirm('确定删除该附件？删除后无法恢复！', { icon: 3, title: '操作提示' }, function(index) {
                layer.close(index);
                $.ajax({
                    url: '/api/admin/attachments/destroy', type: 'DELETE', dataType: 'json',
                    contentType: 'application/json', data: JSON.stringify({ ids: [obj.data.id] }),
                    success: function(res) {
                        if (res.code === 0) {
                            // 服务端口径已区分「只删记录」与「删文件」：仍有其他记录共享该文件时
                            // 文件会被保留，直接把服务端文案透出，避免用户误以为磁盘已释放
                            layer.msg(res.message || '删除成功', { icon: 1, time: 1500 }, function() {
                                table.reload('att-table');
                                loadGroups();
                            });
                        } else {
                            layer.msg(res.message || '删除失败', { icon: 2 });
                        }
                    },
                    error: function() { layer.msg('请求失败', { icon: 2 }); }
                });
            });
        }

        function batchRemove() {
            var checkData = table.checkStatus('att-table').data;
            if (checkData.length === 0) { layer.msg('未选中数据', { icon: 3 }); return; }
            var ids = checkData.map(function(item) { return item.id; });
            layer.confirm('确定删除选中的 ' + ids.length + ' 个附件？', { icon: 3, title: '操作提示' }, function(index) {
                layer.close(index);
                $.ajax({
                    url: '/api/admin/attachments/destroy', type: 'DELETE', dataType: 'json',
                    contentType: 'application/json', data: JSON.stringify({ ids: ids }),
                    success: function(res) {
                        if (res.code === 0) {
                            // 同 removeFile：批量删除同样可能只删记录而保留共享文件，透出服务端说明
                            layer.msg(res.message || '删除成功', { icon: 1, time: 1500 }, function() {
                                table.reload('att-table');
                                loadGroups();
                            });
                        } else {
                            layer.msg(res.message || '删除失败', { icon: 2 });
                        }
                    },
                    error: function() { layer.msg('请求失败', { icon: 2 }); }
                });
            });
        }

        function openMoveGroupDialog() {
            var checkData = table.checkStatus('att-table').data;
            if (checkData.length === 0) { layer.msg('未选中数据', { icon: 3 }); return; }
            var ids = checkData.map(function(item) { return item.id; });

            $.get('/api/admin/attachment-groups', function(res) {
                if (res.code !== 0) return;
                var groups = res.data || [];
                var options = '<option value="">移至未分组</option>';
                for (var i = 0; i < groups.length; i++) {
                    options += '<option value="' + groups[i].id + '">' + groups[i].name + '</option>';
                }
                layer.open({
                    type: 1, title: '移动到分组（已选' + ids.length + '个）', area: ['360px', '200px'],
                    content: '<form class="layui-form" style="padding:20px;" lay-filter="moveGroupForm">'
                        + '<div class="layui-form-item"><label class="layui-form-label">目标分组</label>'
                        + '<div class="layui-input-block"><select name="group_id">' + options + '</select></div></div>'
                        + '<div class="layui-form-item" style="text-align:right;margin-top:16px;">'
                        + '<button type="button" class="layui-btn layui-btn-primary" id="moveCancelBtn">取消</button> '
                        + '<button type="button" class="layui-btn" id="moveSubmitBtn">确定</button></div></form>',
                    success: function(layero) {
                        form.render('select', 'moveGroupForm');
                        layero.find('#moveCancelBtn').on('click', function() { layer.closeAll(); });
                        layero.find('#moveSubmitBtn').on('click', function() {
                            var groupId = layero.find('select[name=group_id]').val() || null;
                            $.ajax({
                                url: '/api/admin/attachments/move-group', type: 'PUT', dataType: 'json',
                                contentType: 'application/json',
                                data: JSON.stringify({ ids: ids, group_id: groupId }),
                                success: function(res) {
                                    if (res.code === 0) {
                                        layer.msg('移动成功', { icon: 1, time: 1000 });
                                        layer.closeAll();
                                        table.reload('att-table');
                                        loadGroups();
                                    } else {
                                        layer.msg(res.message || '移动失败', { icon: 2 });
                                    }
                                },
                                error: function() { layer.msg('请求失败', { icon: 2 }); }
                            });
                        });
                    }
                });
            });
        }

    });
</script>
</body>
</html>
