;
/* ============================================================================
 * CMSPRO Windows XP Online —— 后台桌面图标注入（补丁脚本 r1, guard: xpdesk-style）
 *
 * 从 localStorage('xp.desktopIcons') 读取后台配置的桌面图标列表，
 * 通过 window.__xpDeskIcons.items() 暴露给产物内的桌面渲染逻辑。
 *
 * 产物在桌面 sys 数组中展开 ...window.__xpDeskIcons.items(iconRenderer, openApp)
 * - iconRenderer：由产物传入，用 JSX 运行时创建 img 元素
 * - openApp：由产物传入（k 函数），用于打开窗口
 *
 * 支持三类图标：
 *   frame → 以无边框 iframe 窗口打开指定页面（保留标题栏拖动/最大化/最小化/关闭）
 *   web   → 以 IE 浏览器打开指定网址
 *   path  → 以资源管理器打开指定桌面路径
 * ==========================================================================*/
(function () {
  if (window.__xpDeskIcons) { return; }

  var DATA_KEY = 'xp.desktopIcons';

  /** 读取后台下发的桌面图标数据，解析失败返回空数组 */
  function loadData() {
    try {
      var raw = window.localStorage.getItem(DATA_KEY);
      if (!raw) { return []; }
      var arr = JSON.parse(raw);
      return Array.isArray(arr) ? arr : [];
    } catch (err) {
      return [];
    }
  }

  /**
   * 生成桌面图标数组，供产物内桌面渲染展开
   * @param {Function} iconRenderer 接受 icon_url，返回 React 元素（img）
   * @param {Function} openApp 产物内 openApp(app, props, title)
   * @returns {Array} 桌面图标条目数组
   */
  function items(iconRenderer, openApp) {
    var data = loadData();
    return data.map(function (item) {
      var key = 'desk:' + item.id;
      var label = String(item.name || '');
      var icon = iconRenderer ? iconRenderer(item.icon_url || '') : null;
      var target = String(item.target || '');

      return {
        key: key,
        label: label,
        icon: icon,
        system: false,
        open: function () {
          var type = String(item.type || 'frame');
          var w = Number(item.window_width) || 0;
          var h = Number(item.window_height) || 0;
          var props = {};

          if (type === 'frame') {
            props.src = target;
            if (w > 0) { props.w = w; }
            if (h > 0) { props.h = h; }
            openApp('xpframe', props, label);
          } else if (type === 'web') {
            props.url = target;
            openApp('ie', props, label);
          } else if (type === 'path') {
            props.path = [target];
            openApp('explorer', props, label);
          }
        }
      };
    });
  }

  window.__xpDeskIcons = { items: items };
})();
