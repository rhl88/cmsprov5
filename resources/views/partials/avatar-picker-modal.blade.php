{{--
    框架内置「更换头像」弹窗组件（预设头像库 + 上传入口）

    由框架账号页（resources/views/user/account/index.blade.php 与
    resources/views/admin/account/index.blade.php）在自身脚本之后 include，
    点击页面头像（#avatarWrap）弹出 layer 当前页面层：
      - 风格页签一行显示，超出宽度时显示 < > 左右切换按钮；
      - 图案网格中每个风格的首个位置固定为「上传」按钮，触发宿主页隐藏文件域
        （#avatarFile），沿用宿主页既有上传接口与回显逻辑；
      - 点击图案即保存：将图案相对路径随宿主页表单字段一并提交到 saveUrl
        （前台 /api/user/profile / 后台 /api/admin/account/profile），
        成功后更新 #avatarImg 并关闭弹窗。

    可用变量：
      - $currentAvatar  当前头像相对路径（可为空）
      - $uploadInput    宿主页隐藏文件域选择器（如 '#avatarFile'）
      - $saveUrl        头像保存接口（PUT）
    预设库资源：public/CmsProUi/img/avatars/（风格名_序号.svg|png，框架内置，
    图案清单与 CmsproForum 应用预设头像库一致）。
--}}
@php
    // 数据库存相对路径（规范：应用路径字段一律存相对路径），可直接作为 img src
    $pickerBase = '/CmsProUi/img/avatars/';
    // 预设头像风格页签：[风格标识, 图片扩展名, 图案总数, 中文页签名]
    // 标识/扩展名/总数与 public/CmsProUi/img/avatars/ 下预设库文件一一对应
    $avatarStyles = [
        ['dylan', '.svg', 48, '默认'],
        ['qq', '.png', 105, '经典'],
        ['qq_hd', '.png', 87, '高清'],
        ['adventurer', '.svg', 48, '冒险'],
        ['adventurer-neutral', '.svg', 48, '中性冒险'],
        ['avataaars', '.svg', 48, '平涂'],
        ['avataaars-neutral', '.svg', 48, '中性平涂'],
        ['big-ears', '.svg', 48, '大耳'],
        ['big-ears-neutral', '.svg', 48, '中性大耳'],
        ['big-smile', '.svg', 48, '大笑'],
        ['bottts', '.svg', 48, '机械'],
        ['bottts-neutral', '.svg', 48, '中性机械'],
        ['croodles', '.svg', 48, '涂鸦'],
        ['croodles-neutral', '.svg', 48, '中性涂鸦'],
        ['fun-emoji', '.svg', 48, '表情'],
        ['glass', '.svg', 48, '玻璃'],
        ['icons', '.svg', 48, '图标'],
        ['identicon', '.svg', 48, '色块'],
        ['initials', '.svg', 48, '首字母'],
        ['lorelei', '.svg', 48, '线条'],
        ['lorelei-neutral', '.svg', 48, '中性线条'],
        ['micah', '.svg', 48, '多彩'],
        ['miniavs', '.svg', 48, '迷你'],
        ['notionists', '.svg', 48, '素描'],
        ['notionists-neutral', '.svg', 48, '中性素描'],
        ['open-peeps', '.svg', 48, '手绘'],
        ['personas', '.svg', 48, '人物'],
        ['pixel-art', '.svg', 48, '像素'],
        ['pixel-art-neutral', '.svg', 48, '中性像素'],
        ['rings', '.svg', 48, '色环'],
        ['shapes', '.svg', 48, '几何'],
        ['thumbs', '.svg', 48, '拇指'],
        ['toon-head', '.svg', 48, '卡通'],
    ];
    // 当前头像来源解析：预设库路径（含历史论坛应用路径）→ [风格, 序号]；其余（上传/空）→ 默认风格
    $presetStyle = '';
    $presetSeed = '';
    // 风格名允许下划线（预设库含 qq_hd 高清风格），与后端保存校验规则保持一致
    if ($currentAvatar && preg_match('#img/avatars/([a-z0-9_-]+)_(\d+)\.(svg|png)$#i', (string) $currentAvatar, $apmMatches)) {
        $presetStyle = $apmMatches[1];
        $presetSeed = $apmMatches[2];
    }
@endphp
<style>
    .apm-wrap { padding: 15px; }
    .apm-tabs-bar { display: flex; align-items: center; gap: 6px; margin-bottom: 12px; }
    .apm-tabs { flex: 1; min-width: 0; display: flex; flex-wrap: nowrap; gap: 6px; overflow-x: hidden; scrollbar-width: none; }
    .apm-tabs::-webkit-scrollbar { display: none; }
    .apm-tab { flex-shrink: 0; padding: 4px 10px; border: 1px solid #e6e6e6; border-radius: 999px; background: #fff; font-size: 12px; line-height: 1.5; color: #666; cursor: pointer; }
    .apm-tab:hover { border-color: #16baaa; color: #16baaa; }
    .apm-tab.is-active { background: rgba(22, 186, 170, .1); border-color: #16baaa; color: #16baaa; font-weight: 600; }
    .apm-arrow { flex-shrink: 0; width: 24px; height: 24px; padding: 0; border: 1px solid #e6e6e6; border-radius: 50%; background: #fff; color: #666; cursor: pointer; display: none; align-items: center; justify-content: center; }
    .apm-arrow .layui-icon { font-size: 12px; line-height: 1; }
    .apm-arrow:hover { border-color: #16baaa; color: #16baaa; }
    .apm-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(56px, 1fr)); gap: 8px; max-height: 400px; overflow-y: auto; padding: 2px; }
    .apm-cell { width: 100%; aspect-ratio: 1; padding: 0; border: 2px solid transparent; border-radius: 8px; background: #f6f6f6; cursor: pointer; overflow: hidden; }
    .apm-cell img { display: block; width: 100%; height: 100%; object-fit: cover; }
    .apm-cell:hover { border-color: #d2d2d2; }
    .apm-cell.is-active { border-color: #16baaa; }
    .apm-upload { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 2px; border-style: dashed; border-color: #d2d2d2; background: #fafafa; color: #666; font-size: 12px; }
    .apm-upload .layui-icon { font-size: 18px; }
    .apm-upload:hover { border-color: #16baaa; color: #16baaa; }
</style>
<script>
layui.use(['jquery', 'layer'], function() {
    var $ = layui.jquery;
    var layer = layui.layer;

    var CFG = {
        base: '{{ $pickerBase }}',
        uploadInput: '{{ $uploadInput }}',
        saveUrl: '{{ $saveUrl }}',
        styles: @json($avatarStyles),
        activeStyle: '{{ $presetStyle ?: 'dylan' }}',
        activeSeed: '{{ $presetSeed }}'
    };

    var pickerIdx = null;

    // 解析 HTTP 错误响应（含 422 字段级校验错误），提取可读提示
    // （宿主页脚本内的同名函数为其 layui.use 回调局部函数，此处独立实现同款逻辑）
    function resolveError(xhr, fallback) {
        var res = xhr.responseJSON;
        if (res) {
            if (res.errors && typeof res.errors === 'object') {
                var fieldErrors = [];
                for (var field in res.errors) {
                    if (Array.isArray(res.errors[field])) {
                        fieldErrors = fieldErrors.concat(res.errors[field]);
                    } else if (typeof res.errors[field] === 'string') {
                        fieldErrors.push(res.errors[field]);
                    }
                }
                if (fieldErrors.length > 0) {
                    return fieldErrors.join('；');
                }
            }
            if (res.data && typeof res.data === 'object') {
                var dataErrors = [];
                for (var key in res.data) {
                    if (Array.isArray(res.data[key])) {
                        dataErrors = dataErrors.concat(res.data[key]);
                    } else if (typeof res.data[key] === 'string') {
                        dataErrors.push(res.data[key]);
                    }
                }
                if (dataErrors.length > 0) {
                    return dataErrors.join('；');
                }
            }
            if (res.message) {
                return res.message;
            }
        }
        return fallback;
    }

    // 预设图案地址：风格名_序号.扩展名（相对路径，入库同款格式）
    function presetUrlOf(row, seed) {
        return CFG.base + row[0] + '_' + seed + row[1];
    }

    // 构建弹窗内容：风格页签条（< > 切换）+ 图案网格
    function buildContent() {
        var tabsHtml = '';
        CFG.styles.forEach(function(row, i) {
            tabsHtml += '<button type="button" class="apm-tab' + (row[0] === CFG.activeStyle ? ' is-active' : '') + '"'
                + ' data-index="' + i + '">' + row[3] + '</button>';
        });
        return '<div class="apm-wrap">'
            + '<div class="apm-tabs-bar">'
            +   '<button type="button" class="apm-arrow" data-dir="-1" aria-label="向左切换"><i class="layui-icon layui-icon-left"></i></button>'
            +   '<div class="apm-tabs" role="tablist" aria-label="头像风格">' + tabsHtml + '</div>'
            +   '<button type="button" class="apm-arrow" data-dir="1" aria-label="向右切换"><i class="layui-icon layui-icon-right"></i></button>'
            + '</div>'
            + '<div class="apm-grid" aria-label="预设头像列表"></div>'
            + '</div>';
    }

    // 按风格重建图案网格：首个位置固定为「上传」按钮，其后 1..N；当前头像图案高亮
    function renderGrid(row) {
        var html = '<button type="button" class="apm-cell apm-upload" title="上传头像">'
            + '<i class="layui-icon layui-icon-upload"></i><span>上传</span></button>';
        var count = parseInt(row[2], 10) || 48;
        for (var i = 1; i <= count; i++) {
            var url = presetUrlOf(row, i);
            var active = (row[0] === CFG.activeStyle && String(i) === CFG.activeSeed) ? ' is-active' : '';
            html += '<button type="button" class="apm-cell' + active + '" data-url="' + url + '"'
                + ' title="图案 ' + i + '"><img src="' + url + '" alt="头像图案 ' + i + '" loading="lazy"></button>';
        }
        $('.apm-grid').html(html);
    }

    // 页签条溢出检测：超出宽度时显示 < > 左右切换按钮
    function syncArrows() {
        var tabsEl = $('.apm-tabs')[0];
        if (!tabsEl) return;
        var overflow = tabsEl.scrollWidth > tabsEl.clientWidth;
        $('.apm-arrow').css('display', overflow ? 'flex' : 'none');
    }

    // 保存预设头像：随宿主页表单字段一并提交（后台资料接口 name 必填），成功后更新页面头像并关闭弹窗
    function saveAvatar(url) {
        var loadIdx = layer.load(2);
        var payload = {};
        $('#accountForm').serializeArray().forEach(function(item) {
            payload[item.name] = item.value;
        });
        payload.avatar = url;
        $.ajax({
            url: CFG.saveUrl,
            type: 'PUT',
            dataType: 'json',
            contentType: 'application/json',
            data: JSON.stringify(payload),
            success: function(res) {
                layer.close(loadIdx);
                if (res.code === 0) {
                    // 展示加时间戳防缓存
                    $('#avatarImg').attr('src', url + '?t=' + Date.now());
                    CFG.activeSeed = url.replace(/^.*_/, '').replace(/\.(svg|png)$/i, '');
                    closePicker();
                    layer.msg(res.message || '头像已更新', { icon: 1, time: 1000 });
                } else {
                    layer.msg(res.message || '保存失败', { icon: 2, time: 1500 });
                }
            },
            error: function(xhr) {
                layer.close(loadIdx);
                layer.msg(resolveError(xhr, '保存失败'), { icon: 2, time: 1500 });
            }
        });
    }

    function closePicker() {
        if (pickerIdx !== null) {
            layer.close(pickerIdx);
            pickerIdx = null;
        }
    }

    function bindPickerEvents() {
        // 风格页签切换：重建图案网格
        $('.apm-tab').on('click', function() {
            if ($(this).hasClass('is-active')) return;
            $('.apm-tab').removeClass('is-active');
            $(this).addClass('is-active');
            CFG.activeStyle = CFG.styles[$(this).data('index')][0];
            CFG.activeSeed = '';
            renderGrid(CFG.styles[$(this).data('index')]);
        });

        // < > 左右切换：滚动页签条并同步按钮显隐
        $('.apm-arrow').on('click', function() {
            var dir = parseInt($(this).data('dir'), 10) || 1;
            $('.apm-tabs')[0].scrollLeft += 120 * dir;
        });

        // 上传按钮 / 点击图案：事件委托到未被重建的 .apm-grid 容器。
        // renderGrid() 用 .html() 替换网格内容，切换风格 Tab 会重建全部图案节点；
        // 若直接绑定在 .apm-cell 上，重建后事件随之丢失，故改用委托保证切换后仍可点击保存。
        $('.apm-grid').on('click', '.apm-upload', function() {
            $(CFG.uploadInput).trigger('click');
        });
        $('.apm-grid').on('click', '.apm-cell:not(.apm-upload)', function() {
            saveAvatar($(this).data('url'));
        });

        $('.apm-arrow').css('display', 'none');
        syncArrows();
    }

    function openPicker() {
        if (pickerIdx !== null) return;
        var activeRow = CFG.styles.filter(function(row) { return row[0] === CFG.activeStyle; })[0] || CFG.styles[0];
        CFG.activeStyle = activeRow[0];
        pickerIdx = layer.open({
            type: 1,
            title: '更换头像',
            area: ['620px', '520px'],
            content: buildContent(),
            success: function() {
                renderGrid(activeRow);
                bindPickerEvents();
                // 初始滚动到当前风格页签
                var $active = $('.apm-tab.is-active');
                if ($active.length) {
                    $('.apm-tabs')[0].scrollLeft = $active[0].offsetLeft - 10;
                }
            },
            end: function() {
                pickerIdx = null;
            }
        });
    }

    // 点击页面头像打开弹窗（宿主页不再直接触发文件域）
    $('#avatarWrap').on('click', openPicker);
});
</script>
