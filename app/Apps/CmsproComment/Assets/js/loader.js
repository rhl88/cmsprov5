/**
 * CmsPro 评论组件动态加载器
 *
 * 使用方式：在页面中插入以下代码即可加载评论框
 * <div id="cmspro-comment"></div>
 * <script src="https://yourdomain.com/apps/cmspro.comment/js/loader.js" data-target-type="Content" data-target-id="123"></script>
 *
 * 支持的 data 属性：
 *   data-target-type   - 目标类型（必填），如 Content、Topic、Page
 *   data-target-id     - 目标ID（必填）
 *   data-container     - 容器选择器，默认 #cmspro-comment
 *   data-per-page      - 每页评论数，默认 20
 *   data-max-depth     - 最大嵌套深度，默认 3
 *   data-enable-like   - 启用点赞，默认 true
 *   data-enable-dislike - 启用点踩，默认 false
 *   data-enable-anonymous - 允许匿名评论，默认 false
 *   data-login-url     - 登录页面地址，默认 /user/login
 */
(function () {
    'use strict';

    // 获取当前 script 标签（loader.js 自身）
    var scripts = document.getElementsByTagName('script');
    var currentScript = scripts[scripts.length - 1];

    // 从 script 标签的 src 推导资源基础路径
    // loader.js 位于 /apps/cmspro.comment/js/loader.js
    var src = currentScript.src || '';
    var jsDir = src.substring(0, src.lastIndexOf('/')); // .../js
    var assetsDir = jsDir.substring(0, jsDir.lastIndexOf('/')); // .../cmspro.comment
    var siteOrigin = src.substring(0, src.indexOf('/', 8)); // https://domain

    // API 基础路径：/api/comment
    var apiBase = siteOrigin + '/api/comment';

    // 读取 data 属性配置
    var targetType = currentScript.getAttribute('data-target-type');
    var targetId = currentScript.getAttribute('data-target-id');
    var container = currentScript.getAttribute('data-container') || '#cmspro-comment';
    var perPage = parseInt(currentScript.getAttribute('data-per-page'), 10) || 20;
    var maxDepth = parseInt(currentScript.getAttribute('data-max-depth'), 10) || 3;
    var enableLike = currentScript.getAttribute('data-enable-like') !== 'false';
    var enableDislike = currentScript.getAttribute('data-enable-dislike') === 'true';
    var enableAnonymous = currentScript.getAttribute('data-enable-anonymous') === 'true';
    var loginUrl = currentScript.getAttribute('data-login-url') || '/user/login';

    if (!targetType || !targetId) {
        console.error('CmsPro Comment: 缺少必填参数 data-target-type 或 data-target-id');
        return;
    }

    // 资源 URL
    var cssUrl = assetsDir + '/css/comment.css';
    var jsUrl = assetsDir + '/js/comment.js';

    // 加载 CSS
    function loadCss(callback) {
        // 避免重复加载
        if (document.querySelector('link[href="' + cssUrl + '"]')) {
            if (callback) callback();
            return;
        }
        var link = document.createElement('link');
        link.rel = 'stylesheet';
        link.href = cssUrl;
        link.onload = function () {
            if (callback) callback();
        };
        link.onerror = function () {
            console.error('CmsPro Comment: CSS 加载失败 - ' + cssUrl);
        };
        document.head.appendChild(link);
    }

    // 加载 JS
    function loadJs(callback) {
        // 避免重复加载
        if (window.CmsproComment) {
            if (callback) callback();
            return;
        }
        var script = document.createElement('script');
        script.src = jsUrl;
        script.onload = function () {
            if (callback) callback();
        };
        script.onerror = function () {
            console.error('CmsPro Comment: JS 加载失败 - ' + jsUrl);
        };
        document.head.appendChild(script);
    }

    // 确保容器存在
    function ensureContainer() {
        var el = document.querySelector(container);
        if (!el) {
            // 自动创建容器
            var div = document.createElement('div');
            div.id = container.replace('#', '');
            currentScript.parentNode.insertBefore(div, currentScript);
        }
    }

    // 初始化评论组件
    function initComment() {
        if (!window.CmsproComment) {
            console.error('CmsPro Comment: comment.js 未加载成功');
            return;
        }

        window.CmsproComment.init({
            container: container,
            targetType: targetType,
            targetId: parseInt(targetId, 10),
            apiBase: apiBase,
            perPage: perPage,
            maxDepth: maxDepth,
            enableLike: enableLike,
            enableDislike: enableDislike,
            enableAnonymous: enableAnonymous,
            loginUrl: loginUrl
        });
    }

    // 按顺序加载资源并初始化
    ensureContainer();
    loadCss(function () {
        loadJs(function () {
            initComment();
        });
    });
})();
