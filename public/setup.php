<?php
/**
 * CmsPro 单文件在线安装引导器
 *
 * 职责（与 install.php 职责分离，互不混淆），Tab 分步执行：
 *   步骤 1：环境预检
 *   步骤 2：vendor 部署（下载 vendor.zip → 解压到站点根目录 vendor/）
 *   步骤 3：程序包部署（获取最新版本 → 下载程序包（不含 vendor）→ 解压到站点根目录）
 *   步骤 4：完成 → 引导访问 install.php 完成传统安装（数据库配置、管理员账号等 12 步流程）
 *
 * 使用方式：将本文件上传到站点 public 目录（虚拟主机也可直接放站点根目录），浏览器访问，全程 Ajax 分步执行。
 *          两种位置均可正确识别站点根并完成部署，无需移动文件。
 * 安全提示：部署完成后请及时删除本文件。
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

// 引导器自身版本号（在线版；版本服务器发布更高版本时执行自我升级）
define('SETUP_VERSION', '1.0.4');


if (version_compare(PHP_VERSION, '8.3.0', '<')) {
    header('HTTP/1.1 500 Internal Server Error');
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>PHP 版本过低</title></head><body style="display:flex;justify-content:center;align-items:center;height:100vh;margin:0;font-family:sans-serif;background:#f5f5f5"><div style="text-align:center;padding:40px;background:#fff;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,0.1)"><h1 style="color:#F53F3F">PHP 版本过低</h1><p>CmsPro 需要 PHP 8.3.0 或更高版本，当前版本：<strong>' . PHP_VERSION . '</strong></p></div></body></html>';
    exit;
}

/**
 * 输出整页提示并终止执行（安装锁拦截等场景共用）。
 *
 * @param string $title     页面标题
 * @param string $innerHtml 卡片内部 HTML（调用方负责转义动态内容）
 */
function setupExitPage(string $title, string $innerHtml): void
{
    $bodyStyle = 'display:flex;justify-content:center;align-items:center;height:100vh;margin:0;font-family:sans-serif;background:#f5f5f5';
    $cardStyle = 'text-align:center;padding:40px;background:#fff;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,.1)';
    echo '<!DOCTYPE html><html lang="zh-CN"><head><meta charset="utf-8"><title>' . $title . '</title></head>'
        . '<body style="' . $bodyStyle . '"><div style="' . $cardStyle . '">' . $innerHtml . '</div></body></html>';
    exit;
}

/**
 * 位置自适应：本文件可放在站点 public/ 目录，也可放在站点根目录（虚拟主机无法指定
 * 运行目录时的常见位置），两种位置都能正确识别站点根，无需迁移自身。
 *
 * public/ 场景：ROOT_PATH 取上级目录，PUBLIC_PATH 即当前目录；
 * 根目录场景：ROOT_PATH 即当前目录，PUBLIC_PATH 指向 public/ 子目录。
 * 两种场景下 storage/ 均位于站点根，与 public/install.php 的路径口径一致。
 */
$isPublicDir = strtolower(basename(__DIR__)) === 'public';

define('ROOT_PATH', $isPublicDir ? dirname(__DIR__) : __DIR__);
define('STORAGE_PATH', ROOT_PATH . '/storage');
define('PUBLIC_PATH', $isPublicDir ? __DIR__ : __DIR__ . '/public');
define('LOG_PATH', STORAGE_PATH . '/logs');
define('PROGRAM_ZIP_FILE', STORAGE_PATH . '/installer/program.zip');
define('VENDOR_ZIP_FILE', STORAGE_PATH . '/installer/vendor.zip');
// vendor 包下载地址兜底值：优先查询版本服务接口动态解析（resolveVendorZipUrl），接口不可用时回退此静态地址
define('VENDOR_ZIP_URL_FALLBACK', 'http://www.cmspro.cn/uploads/vendor.zip');
// 兼容旧引用（日志/模板），实际下载不再直接使用该常量
define('VENDOR_ZIP_URL', VENDOR_ZIP_URL_FALLBACK);
// 版本服务接口中的依赖包标识（与 install.php 共用）
define('VENDOR_PACKAGE_KEY', 'composer-vendor');
// 依赖包地址解析缓存（1 小时有效，与 install.php 共用同一文件，便于两个安装器互相复用）
define('VENDOR_SOURCE_CACHE_FILE', STORAGE_PATH . '/installer/vendor_source.json');
// prepare 阶段独立进度文件（与 install.php 的 install_progress.json 互不干扰）
define('PREPARE_PROGRESS_FILE', STORAGE_PATH . '/installer/prepare_progress.json');
// 版本服务器地址（内置写死，前端不展示、不可修改）
define('DEFAULT_UPSTREAM_URL', 'https://www.cmspro.cn');

// ==================== 安装锁检查（与 install.php 口径一致） ====================
// storage/installed.lock 由 install.php 安装完成后生成；锁存在说明系统已完成安装，
// 本引导器任何功能（页面与 Ajax）都不应再执行，防止覆盖已安装站点的文件。
if (file_exists(STORAGE_PATH . '/installed.lock')) {
    header('HTTP/1.1 403 Forbidden');
    setupExitPage('系统已安装',
        '<h1 style="color:#165DFF;font-size:20px">系统已安装</h1>'
        . '<p style="color:#4e5969;font-size:14px;margin-top:8px">CmsPro 系统已经安装完成，无需再次部署，请直接访问站点。</p>'
        . '<p style="color:#86909c;font-size:13px;margin-top:8px">如确需重新部署，请删除 <code>storage/installed.lock</code> 文件后重试；部署完成后请及时删除本文件。</p>');
}

/**
 * 根目录 index.php 转发器模板。
 * 仅当主机运行目录被指向项目根时写入，见 ensureRootEntry()。
 */
define('ROOT_INDEX_TEMPLATE', <<<'ROOT_INDEX'
<?php
/**
 * 站点根目录入口转发器（由 setup.php 自动生成，请勿手动修改）
 *
 * 适用场景：主机不允许把运行目录指向 public/，且要求根目录存在 index 文件。
 * 真实入口与全部业务逻辑位于 public/index.php，程序升级时本文件无需同步。
 */

if (!file_exists(__DIR__ . '/storage/installed.lock')) {
    $https = strtolower((string) ($_SERVER['HTTPS'] ?? ''));
    $isHttps = ($https !== '' && $https !== 'off') || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
    $host = $_SERVER['HTTP_HOST'] ?? ($_SERVER['SERVER_NAME'] ?? 'localhost');
    $dir = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/'))), '/');
    header('Location: ' . ($isHttps ? 'https://' : 'http://') . $host . $dir . '/public/install.php', true, 302);
    exit;
}

require __DIR__ . '/public/index.php';

ROOT_INDEX);

/**
 * .htaccess 伪静态模板（Apache / LiteSpeed 生效）。
 *
 * 结构与 Rewrite/.htaccess（public 场景）一致，仅核心重写区不同：运行目录为
 * 项目根时资源请求先映射到 public/ 下（RewriteRule ^(.+)$ public/$1），
 * 映射不到的请求交 index.php，由 Laravel 路由判定。
 *
 * 不下发 Options 指令：部分主机 AllowOverride 不含 Options，一旦下发会导致整站 500。
 */
define('HTACCESS_TEMPLATE', <<<'HTACCESS'
<IfModule mod_rewrite.c>
    RewriteEngine On

    # 保留 Authorization 头（部分 Apache + CGI 组合会丢弃）
    RewriteCond %{HTTP:Authorization} .
    RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]

    # --------------------------
    # 禁止访问隐藏文件（允许 .well-known）
    # --------------------------
    RewriteRule (^|/)\.well-known - [L]
    RewriteRule (^|/)\. - [F,L]

    # --------------------------
    # 上传目录禁止执行 PHP（FilesMatch 只匹配文件名不含路径，故必须用 RewriteRule）
    # --------------------------
    RewriteRule ^(public/)?[Uu]ploads/.*\.php$ - [F,L]

    # --------------------------
    # 静态资源映射到 public/（运行目录为项目根，资源实际存放于 public/ 下）
    # --------------------------
    # 真实文件直接输出：运行目录已是 public/（其下无 public 子目录），
    # 或显式请求 /public/ 下的文件。项目根的 .env、vendor/、composer.json 不在放行范围。
    RewriteCond %{DOCUMENT_ROOT}/public !-d [OR]
    RewriteCond %{REQUEST_URI} /public/.+
    RewriteCond %{REQUEST_FILENAME} -f
    RewriteRule ^ - [L]

    # 资源请求映射到 public/。必须带 -f 条件：文件不存在时不打标记，
    # 落到下面的前端控制器由 PHP 兜底 404；排除 .php 以防执行非预期脚本。
    RewriteCond %{DOCUMENT_ROOT}/public/$1 -f
    RewriteCond $1 !\.php$
    RewriteRule ^(.+)$ public/$1 [E=CMSPRO_ASSET:1,L]

    # --------------------------
    # Laravel URL 重写（所有其余请求转发到 index.php）
    # --------------------------
    # 用标记而非 !-f 限定：项目根下 composer.json、config/ 都是真实文件，
    # 用 !-f 会被 Apache 直接输出造成信息泄露。
    RewriteCond %{ENV:CMSPRO_ASSET} !=1
    RewriteRule ^ index.php [L,QSA]
</IfModule>

# --------------------------
# 静态资源长期缓存（30 天）。ExpiresDefault 已输出等效 Cache-Control，无需 mod_headers；
# 必须用 IfModule 包裹：模块未加载时裸写指令会导致整站 500
# --------------------------
<IfModule mod_expires.c>
    <FilesMatch "\.(js|css|png|jpg|jpeg|gif|ico|svg|woff|woff2|ttf|eot)$">
        ExpiresActive On
        ExpiresDefault "access plus 30 days"
    </FilesMatch>
</IfModule>

HTACCESS);

if (!is_dir(LOG_PATH)) {
    @mkdir(LOG_PATH, 0755, true);
}

// ==================== 工具函数 ====================

function log_message(string $message, string $level = 'info'): void
{
    $timestamp = date('Y-m-d H:i:s');
    @file_put_contents(LOG_PATH . '/setup_' . date('Y-m-d') . '.log', "[{$timestamp}] [{$level}] {$message}\n", FILE_APPEND);
}

// ==================== 入口文件与伪静态（按 Web 服务类型与运行目录生成） ====================

/**
 * 路径相等比较：Windows 文件系统大小写不敏感，Linux 下严格比较。
 *
 * @param string $a 绝对路径 A
 * @param string $b 绝对路径 B
 */
function isSamePath(string $a, string $b): bool
{
    return DIRECTORY_SEPARATOR === '\\' ? strcasecmp($a, $b) === 0 : $a === $b;
}

/**
 * 判断 $child 是否等于 $parent 或位于 $parent 之下。
 *
 * @param string $child  待判定的绝对路径
 * @param string $parent 基准目录绝对路径
 */
function isPathUnder(string $child, string $parent): bool
{
    $length = strlen($parent);
    if ($length === 0 || !isSamePath(substr($child, 0, $length), $parent)) {
        return false;
    }
    // 完全相等，或紧随一个目录分隔符（避免 /www/html2 被误判为 /www/html 的子路径）
    $rest = substr($child, $length);
    return $rest === '' || $rest[0] === DIRECTORY_SEPARATOR || $rest[0] === '/';
}

/**
 * 识别 Web 服务类型，判断是否支持 .htaccess 伪静态。
 *
 * LiteSpeed 完全兼容 Apache 的 .htaccess 与 mod_rewrite 语法，故与 Apache 同等对待；
 * Nginx 不自动读取项目规则文件，IIS 则通过安装 URL Rewrite 后读取 web.config。
 *
 * @return array{software: string, family: string, htaccess: bool, mod_rewrite: string}
 *         family 取值 apache|litespeed|nginx|iis|other|unknown；mod_rewrite 取值
 *         yes|no|unknown（主机禁用 apache_get_modules 时无法确定，返回 unknown）
 */
function detectWebServer(): array
{
    $software = trim((string) ($_SERVER['SERVER_SOFTWARE'] ?? ''));
    if ($software === '') {
        $fromEnv = getenv('SERVER_SOFTWARE');
        $software = is_string($fromEnv) ? trim($fromEnv) : '';
    }
    $lower = strtolower($software);

    $family = 'unknown';
    if (str_contains($lower, 'litespeed')) {
        $family = 'litespeed';
    } elseif (str_contains($lower, 'apache') || ($software === '' && function_exists('apache_get_modules'))) {
        // SERVER_SOFTWARE 被隐藏时，退化为凭 apache 专有函数判断
        $family = 'apache';
    } elseif (str_contains($lower, 'nginx')) {
        $family = 'nginx';
    } elseif (str_contains($lower, 'iis') || str_contains($lower, 'microsoft')) {
        $family = 'iis';
    } elseif ($software !== '') {
        $family = 'other';
    }

    $modRewrite = 'unknown';
    if (($family === 'apache' || $family === 'litespeed') && function_exists('apache_get_modules')) {
        $modules = @apache_get_modules();
        if (is_array($modules)) {
            $modRewrite = in_array('mod_rewrite', $modules, true) ? 'yes' : 'no';
        }
    }

    return [
        'software' => $software === '' ? '未识别' : $software,
        'family' => $family,
        'htaccess' => $family === 'apache' || $family === 'litespeed',
        'mod_rewrite' => $modRewrite,
    ];
}

/**
 * 判断当前运行目录（DOCUMENT_ROOT）相对项目的位置，决定 .htaccess 应该写在哪里。
 *
 * @return string 'public'：运行目录已指向 public/，写 public/.htaccess；
 *                'root'：运行目录是项目根，或项目部署在 DOCUMENT_ROOT 的子目录下
 *                （如 /htdocs/sub），对外入口仍是项目根，写根目录 .htaccess；
 *                'unknown'：DOCUMENT_ROOT 缺失或与项目路径无关（CLI 等），不生成文件
 */
function detectDocRootScene(): string
{
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath((string) $_SERVER['DOCUMENT_ROOT']) : false;
    $publicPath = realpath(PUBLIC_PATH);
    $rootPath = realpath(ROOT_PATH);
    if ($docRoot === false || $publicPath === false || $rootPath === false) {
        return 'unknown';
    }

    if (isSamePath($docRoot, $publicPath)) {
        return 'public';
    }

    return isPathUnder($rootPath, $docRoot) ? 'root' : 'unknown';
}

/**
 * 写入单个自动生成的文件：内容一致则跳过，已存在他人内容则不覆盖。
 *
 * @param string $path    目标文件绝对路径
 * @param string $content 模板内容
 * @param string $label   日志与界面展示用的文件名称
 * @return array{ok: bool, message: string} ok 为 false 仅在写入失败（目录不可写）时出现；
 *         「已存在他人内容」不视为失败，仅在 message 中提示人工核对
 */
function writeGeneratedFile(string $path, string $content, string $label): array
{
    if (is_file($path)) {
        $existing = (string) @file_get_contents($path);

        if ($existing === $content) {
            return ['ok' => true, 'message' => '已存在且为最新'];
        }

        log_message("{$label} 已存在且非本模板内容，未覆盖：{$path}", 'warning');
        return ['ok' => true, 'message' => '已存在其他内容，未覆盖（需手动核对）'];
    }

    // 父目录不存在时先创建（如根目录场景下写 public/.htaccess 时 public/ 尚未解压）
    if (!is_dir(dirname($path))) {
        @mkdir(dirname($path), 0755, true);
    }

    if (@file_put_contents($path, $content) === false) {
        log_message("{$label} 生成失败（目录不可写）：{$path}", 'error');
        return ['ok' => false, 'message' => '生成失败：根目录不可写'];
    }

    log_message("{$label} 已生成：{$path}");
    return ['ok' => true, 'message' => '已生成'];
}

/**
 * 运行目录为 public/ 时的处理：只需生成 public/.htaccess 前端控制器规则。
 *
 * @param array{htaccess: bool, family: string} $web detectWebServer() 的返回值
 * @return array{needed: bool, failed: bool, detail: string}
 */
function ensurePublicEntry(array $web): array
{
    if (!$web['htaccess']) {
        return ['needed' => true, 'failed' => false,
            'detail' => '运行目录为 public/；Web 服务 ' . $web['software'] . ' 不解析 .htaccess，请在主机面板配置伪静态'];
    }

    $file = writeGeneratedFile(PUBLIC_PATH . '/.htaccess', HTACCESS_TEMPLATE, 'public/.htaccess');
    return ['needed' => true, 'failed' => !$file['ok'], 'detail' => 'public/.htaccess：' . $file['message']];
}

/**
 * 运行目录为项目根（或项目位于 DOCUMENT_ROOT 子目录）时的处理：生成根 index.php 转发器；
 * .htaccess 仅在 Apache / LiteSpeed 下生成，nginx / IIS 的规则通过「查看伪静态」从 Rewrite/ 模板获取。
 *
 * 背景：部分免费/共享主机不允许把运行目录指向 public/，且会检测根目录是否存在
 * index.php / index.html，缺失即报错；同时 asset() 生成的资源 URL 不带 public/
 * 前缀（如 /Admin/css/other/login.css），需要伪静态把请求映射到 public/ 下。
 *
 * @param array{htaccess: bool, family: string} $web detectWebServer() 的返回值
 * @return array{needed: bool, failed: bool, detail: string}
 */
function ensureRootEntry(array $web): array
{
    $index = writeGeneratedFile(ROOT_PATH . '/index.php', ROOT_INDEX_TEMPLATE, '根入口 index.php');
    $detail = ['index.php：' . $index['message']];
    $failed = !$index['ok'];

    // 仅生成根入口转发器(转发 public/index.php,访问路径与部署位置无关);
    // .htaccess 仅在 Apache/LiteSpeed 环境生成(其它 Web 服务不解析 .htaccess,
    // 其伪静态规则通过「查看伪静态」读取程序包 Rewrite/ 目录模板配置到面板生效)
    $htaccess = ['ok' => true, 'message' => '当前 Web 服务不解析 .htaccess,跳过生成'];
    if ($web['htaccess']) {
        $htaccess = writeGeneratedFile(ROOT_PATH . '/.htaccess', HTACCESS_TEMPLATE, 'Apache .htaccess');
    }
    $detail[] = '.htaccess：' . $htaccess['message'];
    $failed = $failed || !$htaccess['ok'];
    if (!$web['htaccess']) {
        // 非 Apache 系(nginx/IIS 等)不读取 .htaccess,.htaccess 仅作规则参考
        $detail[] = '当前 Web 服务不解析 .htaccess';
        $detail[] = '请通过「查看伪静态」获取规则并配置到主机面板';
    }

    return ['needed' => true, 'failed' => $failed, 'detail' => implode('；', $detail)];
}

/**
 * 生成入口文件与伪静态规则（幂等），按运行目录位置决定写入位置：
 *   public  运行目录已指向 public/  → 写 public/.htaccess
 *   root    运行目录为项目根或其上层 → 写根 index.php 与 Apache / IIS / Nginx 规则
 *   unknown 无法识别（CLI、DOCUMENT_ROOT 与项目路径无关）→ 不生成任何文件
 *
 * .htaccess 仅在 Apache / LiteSpeed 下生成；根模式生成根入口转发器，nginx / IIS 规则从 Rewrite/ 模板获取。
 * 幂等策略：内容一致时不重复写入；已存在非模板内容时不覆盖，避免破坏主机默认页或自定义规则。
 *
 * @return array{scene: string, needed: bool, failed: bool, detail: string, web: array}
 */
function ensureEntryFiles(): array
{
    $web = detectWebServer();
    $scene = detectDocRootScene();

    $result = match ($scene) {
        'public' => ensurePublicEntry($web),
        'root' => ensureRootEntry($web),
        default => ['needed' => false, 'failed' => false,
            'detail' => '无法识别运行目录（DOCUMENT_ROOT 缺失或与项目路径无关），已跳过'],
    };

    return ['scene' => $scene, 'web' => $web] + $result;
}

// 每次加载 setup.php 都确保入口文件与伪静态规则就绪（幂等；无法识别运行目录时不产生任何文件）
ensureEntryFiles();

/**
 * 写入 prepare 阶段进度（下载期间供前端轮询展示实时大小）。
 *
 * @param array  $steps   步骤列表 [[name, status, message?], ...]
 * @param string $done    完成标记：'' 未完成 / 'success' / 'failed'
 * @param string $context 进度所属 Tab：'vendor' / 'program'（前端按 context 渲染对应列表）
 */
function writePrepareProgress(array $steps, string $done = '', string $context = ''): void
{
    $data = [
        'steps' => $steps,
        'done' => $done,
        'context' => $context,
        'timestamp' => time(),
    ];
    @file_put_contents(PREPARE_PROGRESS_FILE, json_encode($data, JSON_UNESCAPED_UNICODE), LOCK_EX);
}

/**
 * 读取 prepare 进度，文件不存在或已过期（600s）返回 null。
 */
function readPrepareProgress(): ?array
{
    if (!file_exists(PREPARE_PROGRESS_FILE)) {
        return null;
    }
    $data = json_decode((string) file_get_contents(PREPARE_PROGRESS_FILE), true);
    if (!is_array($data) || time() - ($data['timestamp'] ?? 0) > 600) {
        return null;
    }
    return $data;
}

function clearPrepareProgress(): void
{
    if (file_exists(PREPARE_PROGRESS_FILE)) {
        @unlink(PREPARE_PROGRESS_FILE);
    }
}

/**
 * 发起 GET 请求并解析 JSON 响应。
 *
 * @return array|null 解析后的数组，请求失败或响应非 JSON 时返回 null
 */
function httpGetJson(string $url, int $timeout = 15): ?array
{
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => $timeout,
            'header' => "Accept: application/json\r\n",
            'ignore_errors' => true,
            'follow_location' => 1,
        ],
        'ssl' => ['verify_peer' => false, 'verify_peer_name' => false],
    ]);
    $body = @file_get_contents($url, false, $context);
    if ($body === false) {
        return null;
    }
    $data = json_decode($body, true);
    return is_array($data) ? $data : null;
}

/**
 * 获取版本服务器上的最新已发布版本信息。
 */
function fetchLatestVersion(string $upstreamUrl): array
{
    $url = $upstreamUrl . '/api/versionsvr/latest';
    $json = httpGetJson($url);
    if ($json === null) {
        return ['success' => false, 'message' => '无法连接版本服务器：' . $url . '，请检查地址与网络连通性'];
    }
    if (empty($json['data']) || !is_array($json['data'])) {
        return ['success' => false, 'message' => $json['message'] ?? '版本服务器返回异常，请稍后重试'];
    }
    $data = $json['data'];
    $releaseDate = (string) ($data['release_date'] ?? '');
    // 版本服务器可能返回 ISO 8601 时间，统一归一化为 Y-m-d H:i:s
    if ($releaseDate !== '' && ($ts = strtotime($releaseDate)) !== false) {
        $releaseDate = date('Y-m-d H:i:s', $ts);
    }
    return [
        'success' => true,
        'version' => (string) ($data['version'] ?? ''),
        'build' => (string) ($data['build'] ?? ''),
        'changelog' => (string) ($data['changelog'] ?? ''),
        'release_date' => $releaseDate,
        'require_php' => (string) ($data['require']['php'] ?? ''),
    ];
}

/**
 * 在线版自我升级检查：请求版本服务器最新已发布的在线版 setup.php，
 * 若版本高于本文件 SETUP_VERSION 则下载升级包并覆盖自身，成功后输出提示页并自动刷新；
 * 服务器不可达、无新版本、下载或覆盖失败时一律静默跳过，不影响正常引导流程。
 */
function selfUpgradeCheck(): void
{
    $latest = httpGetJson(DEFAULT_UPSTREAM_URL . '/api/versionsvr/setup/latest', 5);
    if ($latest === null || empty($latest['data']) || !is_array($latest['data'])) {
        return;
    }
    $latestVersion = (string) ($latest['data']['version'] ?? '');
    $downloadUrl = (string) ($latest['data']['download_url'] ?? '');
    if ($latestVersion === '' || $downloadUrl === ''
        || !preg_match('/^[0-9A-Za-z.\-]+$/', $latestVersion)
        || version_compare($latestVersion, SETUP_VERSION, '<=')) {
        return;
    }

    // 下载升级包（zip 压缩的 setup.php，包体较小，短超时即可）
    $context = stream_context_create([
        'http' => ['method' => 'GET', 'timeout' => 60, 'follow_location' => 1, 'ignore_errors' => true],
    ]);
    $data = @file_get_contents(DEFAULT_UPSTREAM_URL . $downloadUrl, false, $context);
    if ($data === false || strlen($data) < 100) {
        return;
    }

    if (!is_dir(STORAGE_PATH . '/installer')) {
        @mkdir(STORAGE_PATH . '/installer', 0755, true);
    }
    $zipFile = STORAGE_PATH . '/installer/setup_upgrade.zip';
    if (@file_put_contents($zipFile, $data) === false) {
        return;
    }

    // 解压提取 setup.php 内容并做基本校验
    $zip = new \ZipArchive();
    $newCode = false;
    if ($zip->open($zipFile, \ZipArchive::CHECKCONS) === true) {
        $index = $zip->locateName('setup.php', \ZipArchive::FL_NOCASE);
        if ($index === false) {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                if (strcasecmp(basename((string) $zip->getNameIndex($i)), 'setup.php') === 0) {
                    $index = $i;
                    break;
                }
            }
        }
        if ($index !== false) {
            $newCode = $zip->getFromIndex($index);
        }
        $zip->close();
    }
    @unlink($zipFile);

    if ($newCode === false || strpos((string) $newCode, '<?php') !== 0
        || strpos((string) $newCode, 'SETUP_VERSION') === false) {
        return; // 包内容异常：跳过本次升级
    }

    $tmpFile = __FILE__ . '.new';
    // 直接覆盖写入当前文件（PHP 已将脚本读入内存，覆盖自身不影响本次请求，
    // 下次访问即运行新版本）。此前的「先删自己再 rename」方案在 Windows 上
    // rename 二次失败时会把 setup.php 删成 404（站点直接失联），已废弃。
    // 覆盖失败（文件被杀毒等瞬时锁定）时退回「rename 重试」链，
    // 重试期间保留原文件可用，重试仍失败则放弃本次升级（不删自己）。
    if (@file_put_contents(__FILE__, $newCode) !== false) {
        @unlink($tmpFile);
        selfUpgradeFinish($latestVersion);
    }
    if (@file_put_contents($tmpFile, $newCode) === false) {
        return;
    }
    for ($attempt = 0; $attempt < 3; $attempt++) {
        if (@rename($tmpFile, __FILE__)) {
            selfUpgradeFinish($latestVersion);
        }
        sleep(1);
    }
    // rename 重试仍失败:保留原文件与临时文件,放弃本次升级(不删自己)
    @unlink($tmpFile);
}

/**
 * 自升级完成:失效 OPcache 并输出提示页(浏览器自动刷新后即运行新版本)。
 */
function selfUpgradeFinish(string $newVersion): void
{
    if (function_exists('opcache_invalidate')) {
        @opcache_invalidate(__FILE__, true);
    }

    $newVersionEscaped = htmlspecialchars($newVersion, ENT_QUOTES, 'UTF-8');
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="zh-CN"><head><meta charset="utf-8">'
        . '<meta http-equiv="refresh" content="2">'
        . '<title>引导器升级完成</title></head>'
        . '<body style="font-family:-apple-system,\'Segoe UI\',Arial,sans-serif;background:#f2f3f5;display:flex;align-items:center;justify-content:center;height:100vh;margin:0">'
        . '<div style="background:#fff;border-radius:8px;box-shadow:0 4px 20px rgba(0,0,0,.08);padding:32px 48px;text-align:center">'
        . '<h1 style="color:#00B42A;font-size:20px;margin:0 0 12px">&#10004; 安装引导器已自动升级</h1>'
        . '<p style="color:#4e5969;font-size:14px;margin:0">已升级到 v' . $newVersionEscaped . '，页面正在刷新（<a href="setup.php" style="color:#165DFF">立即刷新</a>）</p>'
        . '</div></body></html>';
    exit;
}

/**
 * 校验 ZIP 文件有效性（存在且可通过一致性检查）。
 */
function isZipFileValid(string $path): bool
{
    if (!file_exists($path) || filesize($path) < 100) {
        return false;
    }
    $zip = new \ZipArchive();
    if ($zip->open($path, \ZipArchive::CHECKCONS) !== true) {
        return false;
    }
    $zip->close();
    return true;
}

/**
 * 递归删除目录（用于临时目录与旧 vendor 的清理）。
 */
function deleteDirectory(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }
    $items = new \RecursiveIteratorIterator(
        new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
        \RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($items as $item) {
        $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
    }
    @rmdir($dir);
}

/**
 * 移动目录：优先 rename（同盘瞬间完成），跨盘时退化为递归复制。
 */
function moveDirectory(string $src, string $dest): bool
{
    if (@rename($src, $dest)) {
        return true;
    }
    if (!is_dir($dest)) {
        @mkdir($dest, 0755, true);
    }
    $items = new \RecursiveIteratorIterator(
        new \RecursiveDirectoryIterator($src, \FilesystemIterator::SKIP_DOTS),
        \RecursiveIteratorIterator::SELF_FIRST
    );
    foreach ($items as $item) {
        $target = $dest . '/' . $items->getSubPathName();
        if ($item->isDir()) {
            if (!is_dir($target) && !@mkdir($target, 0755, true)) {
                return false;
            }
        } elseif (!@copy($item->getPathname(), $target)) {
            return false;
        }
    }
    return true;
}

/**
 * 解压 ZIP 到目标目录，兼容 Windows 打包产生的反斜杠路径条目。
 *
 * 部分打包环境（Windows）会把 ZIP 条目名中的目录分隔符写为 "\"，违反 ZIP 规范。
 * Linux 下 ZipArchive::extractTo 不做归一化，目录结构会被压平为文件名含反斜杠的
 * 普通文件（目录条目则变成 0 字节文件）。检测到反斜杠条目时改为逐条目归一化解压。
 *
 * @param \ZipArchive $zip       已打开的 ZIP 句柄
 * @param string      $targetDir 解压目标目录
 * @return bool 是否解压成功
 */
function extractZipNormalized(\ZipArchive $zip, string $targetDir): bool
{
    $count = $zip->numFiles;
    $needNormalize = false;
    for ($i = 0; $i < $count; $i++) {
        if (str_contains((string) $zip->getNameIndex($i), '\\')) {
            $needNormalize = true;
            break;
        }
    }
    if (!$needNormalize) {
        return $zip->extractTo($targetDir);
    }

    if (!is_dir($targetDir) && !@mkdir($targetDir, 0755, true)) {
        return false;
    }
    $targetReal = rtrim(str_replace('\\', '/', (string) realpath($targetDir)), '/');

    for ($i = 0; $i < $count; $i++) {
        $name = ltrim(str_replace('\\', '/', (string) $zip->getNameIndex($i)), '/');
        if ($name === '') {
            continue;
        }
        $dest = $targetReal . '/' . $name;
        // zip-slip 防护：归一化后的路径不得越出目标目录
        if (!str_starts_with($dest, $targetReal . '/')) {
            continue;
        }
        if (str_ends_with($name, '/')) {
            if (!is_dir($dest) && !@mkdir($dest, 0755, true)) {
                return false;
            }
            continue;
        }
        $parent = dirname($dest);
        if (!is_dir($parent) && !@mkdir($parent, 0755, true)) {
            return false;
        }
        $content = $zip->getFromIndex($i);
        if ($content === false || @file_put_contents($dest, $content) === false) {
            return false;
        }
    }
    return true;
}

/**
 * 清理历史误解压产物：Linux 下反斜杠条目曾被压平为文件名含 "\" 的普通文件。
 * 此类文件名在正常流程中不可能出现（Windows 下根本无法创建），仅扫描目录第一层。
 *
 * @return int 清理的条目数量
 */
function cleanupBackslashArtifacts(string $dir): int
{
    $items = @scandir($dir);
    if ($items === false) {
        return 0;
    }
    $removed = 0;
    foreach ($items as $item) {
        if ($item === '.' || $item === '..' || !str_contains($item, '\\')) {
            continue;
        }
        $path = $dir . '/' . $item;
        if (is_dir($path) && !is_link($path)) {
            deleteDirectory($path);
        } else {
            @unlink($path);
        }
        $removed++;
    }
    return $removed;
}

// ==================== 下载与解压部署 ====================

/**
 * 通用 ZIP 下载（流式写盘，下载期间按 context 更新进度文件供前端轮询展示）。
 *
 * @param string $url       下载地址
 * @param string $targetFile 目标文件路径
 * @param array  $steps     进度步骤数组（引用写入）
 * @param int    $stepIndex 本步骤在 $steps 中的索引
 * @param string $context   进度上下文（vendor / program）
 * @return array{success: bool, message?: string, size?: int, reused?: bool}
 */
function downloadZipFile(string $url, string $targetFile, array &$steps, int $stepIndex, string $context): array
{
    $dir = dirname($targetFile);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }

    // 已有有效包则复用
    if (isZipFileValid($targetFile)) {
        return [
            'success' => true,
            'message' => '文件已存在，直接复用',
            'size' => filesize($targetFile),
            'reused' => true,
        ];
    }
    if (file_exists($targetFile)) {
        @unlink($targetFile);
    }

    writePrepareProgress($steps, '', $context);

    $tmpFile = $targetFile . '.tmp';
    $ok = false;
    $errMessage = '';

    if (function_exists('curl_init') && function_exists('curl_exec')) {
        // cURL 流式下载：XFERINFOFUNCTION 每 1MB 更新一次进度文件
        $fp = @fopen($tmpFile, 'wb');
        if (!$fp) {
            clearPrepareProgress();
            return ['success' => false, 'message' => '无法创建临时文件，请检查 storage/ 目录写入权限'];
        }
        $lastWriteBytes = 0;
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_FILE => $fp,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_NOPROGRESS => false, // 必须：PHP cURL 默认禁用进度回调，不关闭则 XFERINFOFUNCTION 永不触发
            CURLOPT_XFERINFOFUNCTION => function ($ch, $dlTotal, $dlNow) use (&$steps, &$lastWriteBytes, $stepIndex, $context) {
                if ($dlNow - $lastWriteBytes >= 1048576 || ($dlTotal > 0 && $dlNow >= $dlTotal)) {
                    $lastWriteBytes = $dlNow;
                    $steps[$stepIndex]['message'] = sprintf('已下载 %.1f MB%s', $dlNow / 1048576, $dlTotal > 0 ? sprintf(' / %.1f MB', $dlTotal / 1048576) : '');
                    writePrepareProgress($steps, '', $context);
                }
                return 0;
            },
        ]);
        $execOk = curl_exec($ch);
        $httpCode = intval(curl_getinfo($ch, CURLINFO_RESPONSE_CODE));
        if (!$execOk) {
            $errMessage = 'cURL 错误：' . curl_error($ch) . '（#' . curl_errno($ch) . '）';
        } elseif ($httpCode !== 200) {
            $errMessage = '服务器返回 HTTP ' . $httpCode;
        } else {
            $ok = true;
        }
        curl_close($ch);
        fclose($fp);
    } else {
        // cURL 不可用时退化 file_get_contents（需 allow_url_fopen）
        $context2 = stream_context_create([
            'http' => ['method' => 'GET', 'timeout' => 1800, 'follow_location' => 1, 'ignore_errors' => true],
            'ssl' => ['verify_peer' => false, 'verify_peer_name' => false],
        ]);
        $body = @file_get_contents($url, false, $context2);
        if ($body === false) {
            $errMessage = '下载失败：cURL 不可用且 file_get_contents 失败（请检查 allow_url_fopen 与 disable_functions 配置）';
        } else {
            if (@file_put_contents($tmpFile, $body) === false) {
                clearPrepareProgress();
                return ['success' => false, 'message' => '无法写入临时文件，请检查 storage/ 目录写入权限'];
            }
            $ok = true;
        }
    }

    // 下载结果校验：必须是有效 ZIP（错误响应为 JSON/HTML 文本，读取内容辅助定位问题）
    if ($ok) {
        $head = (string) @file_get_contents($tmpFile, false, null, 0, 512);
        $headTrim = ltrim($head);
        if ($headTrim !== '' && ($headTrim[0] === '{' || $headTrim[0] === '<')) {
            $json = json_decode($headTrim, true);
            $errMessage = isset($json['message']) || isset($json['msg'])
                ? '服务器返回错误：' . ($json['message'] ?? $json['msg'])
                : '下载地址返回的不是有效的 ZIP 文件（请检查地址是否正确）';
            $ok = false;
        } elseif (!isZipFileValid($tmpFile)) {
            $errMessage = '下载的文件不是有效的 ZIP 包';
            $ok = false;
        }
    }

    if (!$ok) {
        if (file_exists($tmpFile)) {
            @unlink($tmpFile);
        }
        clearPrepareProgress();
        log_message('文件下载失败（' . $url . '）：' . $errMessage, 'error');
        return ['success' => false, 'message' => '下载失败：' . $errMessage];
    }

    rename($tmpFile, $targetFile);
    $size = filesize($targetFile);
    $steps[$stepIndex]['status'] = 'success';
    $steps[$stepIndex]['message'] = sprintf('下载完成（%.1f MB）', $size / 1048576);
    writePrepareProgress($steps, '', $context);
    log_message('文件下载完成：' . $targetFile . '（' . $size . ' 字节，来源 ' . $url . '）');

    return ['success' => true, 'message' => '下载完成', 'size' => $size];
}

// ==================== Range 分片下载（断点续传） ====================
//
// 整体下载（downloadZipFile）是单次长 HTTP 请求，set_time_limit 只约束 PHP 内部，
// php-fpm request_terminate_timeout、nginx fastcgi_read_timeout、主机面板强制超时
// 都会在远端掐断请求，且失败后从头重下。分片下载参照后台上传的分片模式反向实现：
// 前端循环驱动单片 Range 短请求（默认 2MB，单片数秒完成），任意环节超时只损失当前
// 分片，重试从断点字节继续，已下载内容始终有效。

/**
 * 查询版本服务依赖包接口，解析 vendor.zip 的首选与回退下载地址。
 *
 * - preferred：接口 download_url（对象存储/CDN，服务端按「下载优先 CDN」302 跳转）
 * - fallback：接口 fallback_url（版本服务本站本地流，支持 Range 续传）
 * - 接口不可达、依赖包未发布或字段缺失时，两者都回退 VENDOR_ZIP_URL_FALLBACK
 *
 * 结果写入 storage/installer/vendor_source.json（1 小时有效，与 install.php 共用）：
 * 分片下载的初始探测与后续每个分片请求是独立的 PHP 请求，必须共享同一地址。
 *
 * @return array{preferred:string,fallback:string,source:string,time:int}
 */
function vendorResolveEndpoints(bool $refresh = false): array
{
    if (!$refresh && is_file(VENDOR_SOURCE_CACHE_FILE)) {
        $cache = json_decode((string) @file_get_contents(VENDOR_SOURCE_CACHE_FILE), true);
        if (is_array($cache) && !empty($cache['preferred']) && (int) ($cache['time'] ?? 0) > time() - 3600) {
            return [
                'preferred' => (string) $cache['preferred'],
                'fallback' => (string) ($cache['fallback'] ?? VENDOR_ZIP_URL_FALLBACK),
                'source' => (string) ($cache['source'] ?? 'cache'),
                'time' => (int) ($cache['time'] ?? time()),
            ];
        }
    }

    $preferred = '';
    $fallback = '';
    $source = 'fallback';
    $endpoint = rtrim(DEFAULT_UPSTREAM_URL, '/') . '/api/versionsvr/dependencies';
    $json = httpGetJson($endpoint, 8);

    if (is_array($json) && (int) ($json['code'] ?? -1) === 0 && isset($json['data'][VENDOR_PACKAGE_KEY]) && is_array($json['data'][VENDOR_PACKAGE_KEY])) {
        $item = $json['data'][VENDOR_PACKAGE_KEY];
        $preferred = vendorAbsoluteUrl((string) ($item['download_url'] ?? ''));
        $fallback = vendorAbsoluteUrl((string) ($item['fallback_url'] ?? ''));

        if ($preferred === '') {
            $preferred = $fallback;
        }
        if ($preferred !== '') {
            $source = 'api';
        }
    }

    if ($preferred === '') {
        $preferred = VENDOR_ZIP_URL_FALLBACK;
    }
    if ($fallback === '') {
        $fallback = VENDOR_ZIP_URL_FALLBACK;
    }

    $endpoints = ['preferred' => $preferred, 'fallback' => $fallback, 'source' => $source, 'time' => time()];
    vendorWriteEndpointCache($endpoints);

    log_message('依赖包下载地址解析完成（来源：' . $source . '）：首选 ' . $preferred . '；回退 ' . $fallback);

    return $endpoints;
}

/**
 * 首选依赖包下载地址。
 */
function resolveVendorZipUrl(bool $refresh = false): string
{
    $endpoints = vendorResolveEndpoints($refresh);

    return (string) $endpoints['preferred'];
}

/**
 * 回退依赖包下载地址（版本服务本地流），用于 CDN 通道探测/下载失败时重试。
 */
function vendorFallbackUrl(): string
{
    $endpoints = vendorResolveEndpoints(false);

    return (string) ($endpoints['fallback'] !== '' ? $endpoints['fallback'] : VENDOR_ZIP_URL_FALLBACK);
}

/**
 * 把实际生效的地址写回缓存，保证后续分片请求与首片探测使用同一地址。
 */
function vendorRememberUrl(string $url): void
{
    if ($url === '') {
        return;
    }

    $endpoints = vendorResolveEndpoints(false);
    $endpoints['preferred'] = $url;
    $endpoints['time'] = time();
    vendorWriteEndpointCache($endpoints);

    log_message('依赖包下载地址已切换为：' . $url);
}

/**
 * @param array{preferred:string,fallback:string,source:string,time:int} $endpoints
 */
function vendorWriteEndpointCache(array $endpoints): void
{
    $dir = dirname(VENDOR_SOURCE_CACHE_FILE);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    @file_put_contents(VENDOR_SOURCE_CACHE_FILE, json_encode($endpoints), LOCK_EX);
}

/**
 * 把接口返回的相对地址补全为绝对地址（服务端返回的 download_url/fallback_url 均为相对路径）。
 */
function vendorAbsoluteUrl(string $url): string
{
    $url = trim($url);
    if ($url === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $url)) {
        return $url;
    }
    if (str_starts_with($url, '//')) {
        return 'https:' . $url;
    }
    if (str_starts_with($url, '/')) {
        return rtrim(DEFAULT_UPSTREAM_URL, '/') . $url;
    }

    return $url;
}

/**
 * 解析下载目标：前端仅传 context 标识，URL 由服务端解析（vendor 查版本服务依赖包接口，program 拼程序包接口，防 SSRF）。
 *
 * @param string $context  'vendor' / 'program'
 * @param string $version  program 场景的版本号（vendor 场景忽略）
 * @return array{url: string, target: string}|{error: string} 出错时仅含 error
 */
function resolveDownloadTarget(string $context, string $version = ''): array
{
    if ($context === 'vendor') {
        return ['url' => resolveVendorZipUrl(), 'target' => VENDOR_ZIP_FILE];
    }
    if ($context === 'program') {
        $version = preg_replace('/[^0-9A-Za-z.\-]/', '', $version);
        if ($version === '') {
            return ['error' => '版本号无效，请先获取最新版本'];
        }
        return [
            'url' => DEFAULT_UPSTREAM_URL . '/api/versionsvr/program/' . rawurlencode($version),
            'target' => PROGRAM_ZIP_FILE,
        ];
    }
    return ['error' => '未知下载目标'];
}

/**
 * 分片下载断点指纹文件路径（记录远端包的 total / ETag / Last-Modified）。
 *
 * 断点续传前比对指纹：远端包已更新（指纹或大小变化）时清零本地 .tmp 重下，
 * 避免新旧数据拼接出损坏包。
 */
function chunkMetaFile(string $context): string
{
    return STORAGE_PATH . '/installer/' . $context . '_download_meta.json';
}

/**
 * 解析分片下载的续传状态：以断点指纹判断本地 .tmp 是否可信。
 *
 * 无有效指纹记录（首次下载或历史残留）、指纹不匹配（远端包已更新）、本地大小
 * 超过远端总大小（异常态）→ 清零重下；其余情况从本地实际大小续传。
 * 校验后无条件写入最新指纹记录，供下次比对。
 *
 * @return array{downloaded: int, cleared: bool} downloaded 为可信断点位置
 */
function resolveResumeState(string $context, string $targetFile, array $meta): array
{
    $tmpFile = $targetFile . '.tmp';
    $metaFile = chunkMetaFile($context);
    clearstatcache(true, $tmpFile);
    $localSize = is_file($tmpFile) ? (int) filesize($tmpFile) : 0;
    $oldMeta = is_file($metaFile) ? json_decode((string) file_get_contents($metaFile), true) : null;

    $fingerprint = (string) ($meta['fingerprint'] ?? '');
    $total = (int) ($meta['total'] ?? 0);
    $trusted = is_array($oldMeta)
        && ($oldMeta['fingerprint'] ?? '') === $fingerprint
        && (int) ($oldMeta['total'] ?? 0) === $total;

    $cleared = false;
    if ($localSize > 0 && (!$trusted || $localSize > $total)) {
        @unlink($tmpFile);
        $localSize = 0;
        $cleared = true;
    }

    // 指纹记录必须落盘成功，否则下次比对恒为「无记录」造成每次清零重下
    $dir = dirname($metaFile);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    @file_put_contents($metaFile, json_encode(['fingerprint' => $fingerprint, 'total' => $total]), LOCK_EX);

    return ['downloaded' => min($localSize, $total), 'cleared' => $cleared];
}

/**
 * 按 PHP 环境智能决定分片大小。
 *
 * 默认 2MB：35MB 的 vendor 包约 18 个请求，远低于版本服务器 60 次/分钟限流；
 * max_execution_time 受限（≤60s）或 set_time_limit 被禁用时降为 1MB，
 * 慢速链路下单片也能在数秒内完成，稳压任何环节的超时配置。
 */
function calcChunkSize(): int
{
    $size = 2 * 1048576;
    $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));
    $setTimeLimitUsable = function_exists('set_time_limit') && !in_array('set_time_limit', $disabled, true);
    $maxExec = (int) ini_get('max_execution_time');
    if (!$setTimeLimitUsable || ($maxExec > 0 && $maxExec <= 60)) {
        $size = 1048576;
    }
    return $size;
}

/**
 * 探测远端 ZIP 元信息：总大小、是否支持 Range、断点指纹。
 *
 * 用 GET Range: bytes=0-0 而非 HEAD 探测：实测部分网关对 HEAD 忽略 Range 头
 * 返回 200 全量头，造成「支持断点续传」的误判；GET 请求的 206 才是真实结论。
 *
 * @return array{success: bool, range?: bool, total?: int, fingerprint?: string, message?: string}
 */
function remoteZipMeta(string $url): array
{
    $ch = curl_init($url);
    if ($ch === false) {
        return ['success' => false, 'message' => '无法初始化 cURL'];
    }
    curl_setopt_array($ch, [
        CURLOPT_HTTPHEADER => ['Range: bytes=0-0'],
        CURLOPT_HEADER => true,          // 需要响应头解析 Content-Range / ETag
        CURLOPT_RETURNTRANSFER => true,  // 必须：缺省时 curl_exec 会把响应直接输出到页面
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
    ]);
    $raw = curl_exec($ch);
    if ($raw === false) {
        $message = '连接下载服务器失败：' . curl_error($ch) . '（#' . curl_errno($ch) . '）';
        curl_close($ch);
        return ['success' => false, 'message' => $message];
    }
    $httpCode = intval(curl_getinfo($ch, CURLINFO_RESPONSE_CODE));
    $headerSize = intval(curl_getinfo($ch, CURLINFO_HEADER_SIZE));
    curl_close($ch);

    if ($httpCode !== 206 && $httpCode !== 200) {
        return ['success' => false, 'message' => '下载服务器返回 HTTP ' . $httpCode];
    }

    $headers = [];
    foreach (explode("\r\n", substr((string) $raw, 0, $headerSize)) as $line) {
        if (strpos($line, ':') !== false) {
            [$name, $value] = explode(':', $line, 2);
            $headers[strtolower(trim($name))] = trim($value);
        }
    }

    // 206 = 支持 Range 断点续传；200 = 不支持（回退整体下载，无断点能力）
    $rangeSupported = $httpCode === 206;
    $total = 0;
    if ($rangeSupported && isset($headers['content-range'])) {
        // Content-Range: bytes 0-0/36988378 → 取斜杠后的总大小
        if (preg_match('#/\s*(\d+)\s*$#', $headers['content-range'], $m)) {
            $total = (int) $m[1];
        }
    } elseif (!$rangeSupported) {
        $total = (int) ($headers['content-length'] ?? 0);
    }
    if ($total <= 0) {
        return ['success' => false, 'message' => '无法获取远端文件大小'];
    }

    return [
        'success' => true,
        'range' => $rangeSupported,
        'total' => $total,
        'fingerprint' => ($headers['etag'] ?? '') . '|' . ($headers['last-modified'] ?? ''),
    ];
}

/**
 * 下载单个 Range 分片并流式追加写入本地 .tmp 文件。
 *
 * 本地 .tmp 的内容恒为「已收到的有效 206 数据」的连续前缀：206 之外的响应体
 * （错误 JSON/HTML）一律回滚到本片起点，网络中断留下的部分字节也是有效数据，
 * 因此断点续传可直接以本地实际大小继续，无需校验中间段。
 *
 * @param int    $offset 本片起始字节（允许小于本地实际大小：本地超前时自动以实际位置继续）
 * @param int    $length 请求片长（末片可被服务端截断到实际剩余）
 * @param int    $total  远端文件总大小
 * @return array{success: bool, downloaded?: int, total?: int, resync?: bool, message?: string}
 *         失败时 downloaded 为本地实际断点（部分成功的数据已落盘）；resync 表示本地
 *         断点落后于请求位置（如远端包变更被清零），前端应从 0 重新开始
 */
function downloadRangeChunk(string $url, string $tmpFile, int $offset, int $length, int $total): array
{
    clearstatcache(true, $tmpFile);
    $localSize = is_file($tmpFile) ? (int) filesize($tmpFile) : 0;

    if ($localSize < $offset) {
        return ['success' => false, 'resync' => true, 'downloaded' => $localSize,
            'message' => '本地断点落后于请求位置（' . $localSize . ' < ' . $offset . '），已请求从头重下'];
    }
    if ($localSize > $offset) {
        // 断点超前：上一个请求中断留下的部分数据有效，直接从实际位置继续
        $offset = $localSize;
    }

    // 目标目录不存在时先创建（全新站点 storage/installer/ 尚未生成，口径与整体下载通道一致）
    $dir = dirname($tmpFile);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }

    $fp = @fopen($tmpFile, 'ab');
    if (!$fp) {
        return ['success' => false, 'downloaded' => $offset,
            'message' => '无法写入临时文件，请检查 storage/ 目录写入权限'];
    }

    // 并发互斥：下载中刷新页面/新开标签后，旧页面的分片请求可能仍在服务端写盘（单片
    // 最长 60s）。两路 cURL 同时追加同一文件会交错损坏数据——大小可能恰好到位但 ZIP
    // 校验失败，收尾时清零全量重下。持锁期间新请求立即返回 busy，由前端等待重试，
    // 写入在锁内严格串行；断点超前修正吸收新旧会话的 offset 差异。
    if (!flock($fp, LOCK_EX | LOCK_NB)) {
        fclose($fp);
        clearstatcache(true, $tmpFile);
        return ['success' => false, 'busy' => true,
            'downloaded' => is_file($tmpFile) ? (int) filesize($tmpFile) : 0,
            'message' => '检测到另一分片请求正在写入，自动等待其完成后继续'];
    }

    $expected = min($length, $total - $offset);   // 末片通常不足一整片
    $received = 0;
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_HTTPHEADER => ['Range: bytes=' . $offset . '-' . ($offset + $length - 1)],
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT => 60,       // 单片短请求，60s 兜底即可，正常数秒完成
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_RETURNTRANSFER => true,  // 响应体已由 WRITEFUNCTION 写盘，此开关防意外输出
        CURLOPT_WRITEFUNCTION => function ($ch, $data) use ($fp, &$received) {
            $len = strlen($data);
            if (fwrite($fp, $data) !== $len) {
                return -1;   // 写盘失败：中止传输（返回非请求字节数即中断）
            }
            $received += $len;
            return $len;
        },
    ]);
    $execOk = curl_exec($ch);
    $httpCode = intval(curl_getinfo($ch, CURLINFO_RESPONSE_CODE));
    $errMessage = $execOk ? '' : 'cURL 错误：' . curl_error($ch) . '（#' . curl_errno($ch) . '）';
    curl_close($ch);
    fclose($fp);

    // 非 206 响应（限流 429、服务端 5xx 等）：响应体可能已写盘，回滚到本片起点防止污染断点
    if ($execOk && $httpCode !== 206) {
        if (($rollback = @fopen($tmpFile, 'cb')) !== false) {
            ftruncate($rollback, $offset);
            fclose($rollback);
            $received = 0;
        }
        return ['success' => false, 'downloaded' => $offset, 'http_code' => $httpCode,
            'message' => '分片下载返回 HTTP ' . $httpCode . ($httpCode === 429 ? '（下载请求触发限流，将自动退避重试）' : '')];
    }
    if (!$execOk) {
        // 网络层失败：已落盘的部分字节有效，断点前进到实际位置
        return ['success' => false, 'downloaded' => $offset + $received, 'message' => $errMessage];
    }
    if ($received !== $expected) {
        // 206 但字节数不足：链路中途断开，同上保留部分数据
        return ['success' => false, 'downloaded' => $offset + $received,
            'message' => '分片数据不完整（收到 ' . $received . ' / 预期 ' . $expected . ' 字节）'];
    }

    return ['success' => true, 'downloaded' => $offset + $received, 'total' => $total];
}

/**
 * 分片下载通道的进度步骤模板（与整体下载通道的 steps 结构保持一致，
 * 供 prepare_progress.json 写入与解压阶段展示复用）。
 */
function chunkProgressSteps(string $context, string $message): array
{
    if ($context === 'vendor') {
        return [
            ['name' => '下载 vendor 包', 'status' => 'running', 'message' => $message],
            ['name' => '解压部署 vendor', 'status' => 'pending'],
        ];
    }
    return [
        ['name' => '获取最新版本', 'status' => 'success'],
        ['name' => '下载程序包', 'status' => 'running', 'message' => $message],
        ['name' => '解压部署程序包', 'status' => 'pending'],
    ];
}

/**
 * 分片下载收尾：校验大小与 ZIP 有效性后，把 .tmp 落位为正式包文件。
 *
 * 幂等：可重复调用（重复断点后重入、finish_download action），失败不删除 .tmp，
 * 保留断点供修复后继续。
 */
function finishChunkedDownload(string $context, string $targetFile, string $tmpFile, int $total): array
{
    // 幂等完成态：收尾曾被中断但正式包已完整落位(或重复收尾)时,直接确认完成,
    // 避免旧版前端因响应缺 downloaded 而重试、触发 resync 从头重下
    if (is_file($targetFile) && (int) filesize($targetFile) === $total && isZipFileValid($targetFile)) {
        return ['success' => true, 'finished' => true, 'downloaded' => $total,
            'size' => $total, 'message' => '下载完成'];
    }

    clearstatcache(true, $tmpFile);
    $size = is_file($tmpFile) ? (int) filesize($tmpFile) : 0;
    if ($size !== $total) {
        return ['success' => false, 'downloaded' => $size,
            'message' => '文件大小校验失败（本地 ' . $size . ' / 远端 ' . $total . ' 字节），将继续断点下载'];
    }

    // 与整体下载通道一致的双重校验：先看响应头残留（错误 JSON/HTML），再验 ZIP 一致性
    $head = (string) @file_get_contents($tmpFile, false, null, 0, 512);
    $headTrim = ltrim($head);
    if ($headTrim !== '' && ($headTrim[0] === '{' || $headTrim[0] === '<')) {
        @unlink($tmpFile);
        return ['success' => false, 'downloaded' => 0, 'resync' => true,
            'message' => '下载内容不是有效的 ZIP 文件（已清除缓存，请重新下载）'];
    }
    if (!isZipFileValid($tmpFile)) {
        @unlink($tmpFile);
        return ['success' => false, 'downloaded' => 0, 'resync' => true,
            'message' => '下载的文件不是有效的 ZIP 包（已清除缓存，请重新下载）'];
    }

    if (!@rename($tmpFile, $targetFile)) {
        return ['success' => false, 'downloaded' => $size,
            'message' => '文件落位失败，请检查目录写入权限'];
    }

    $steps = chunkProgressSteps($context, sprintf('下载完成（%.1f MB）', $total / 1048576));
    foreach ($steps as &$step) {
        if (isset($step['status']) && $step['status'] === 'running') {
            $step['status'] = 'success';
        }
    }
    unset($step);
    writePrepareProgress($steps, '', $context);
    log_message('文件分片下载完成：' . $targetFile . '（' . $total . ' 字节，断点续传通道）');

    return ['success' => true, 'finished' => true, 'size' => $total, 'message' => '下载完成'];
}

/**
 * 步骤 2：下载 vendor 包。
 */
function downloadVendorZip(string $url): array
{
    $steps = [
        ['name' => '下载 vendor 包', 'status' => 'running', 'message' => '正在连接服务器...'],
        ['name' => '解压部署 vendor', 'status' => 'pending'],
    ];
    return downloadZipFile($url, VENDOR_ZIP_FILE, $steps, 0, 'vendor');
}

/**
 * 步骤 2：解压部署 vendor 到站点根目录 vendor/。
 * 自适应两种包结构：zip 内含 vendor/ 顶层目录，或 zip 顶层即 vendor 内容（autoload.php 在根）。
 */
function extractVendorZip(): array
{
    if (!file_exists(VENDOR_ZIP_FILE)) {
        return ['success' => false, 'message' => 'vendor 包不存在，请先下载'];
    }
    if (!isZipFileValid(VENDOR_ZIP_FILE)) {
        return ['success' => false, 'message' => 'vendor 包已损坏，请删除后重新下载'];
    }

    // 结构检测（条目名归一化后比对，兼容 Windows 打包的反斜杠条目）
    $zip = new \ZipArchive();
    if ($zip->open(VENDOR_ZIP_FILE) !== true) {
        return ['success' => false, 'message' => 'vendor 包无法打开，请重新下载'];
    }
    $hasVendorTop = false;
    $hasRootAutoload = false;
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $entryName = strtolower(str_replace('\\', '/', (string) $zip->getNameIndex($i)));
        if ($entryName === 'vendor/autoload.php') {
            $hasVendorTop = true;
        } elseif ($entryName === 'autoload.php') {
            $hasRootAutoload = true;
        }
    }
    $zip->close();
    if (!$hasVendorTop && !$hasRootAutoload) {
        return ['success' => false, 'message' => 'vendor 包结构异常：未找到 autoload.php，请确认打包方式'];
    }

    $targetDir = ROOT_PATH . '/vendor';
    $tmpDir = STORAGE_PATH . '/installer/vendor_extract';

    if ($hasVendorTop) {
        // zip 内含 vendor/ 顶层目录：解压到临时目录后整体移动
        if (is_dir($tmpDir)) {
            deleteDirectory($tmpDir);
        }
        $zip = new \ZipArchive();
        $zip->open(VENDOR_ZIP_FILE);
        $ok = extractZipNormalized($zip, $tmpDir);
        $zip->close();
        if (!$ok) {
            return ['success' => false, 'message' => '解压失败：请检查 storage/ 目录写入权限'];
        }
        // 覆盖已有 vendor：先移除旧目录再移动
        if (is_dir($targetDir)) {
            deleteDirectory($targetDir);
        }
        if (!moveDirectory($tmpDir . '/vendor', $targetDir)) {
            return ['success' => false, 'message' => 'vendor 部署失败：目录移动失败（请检查站点根目录写入权限）'];
        }
        deleteDirectory($tmpDir);
    } else {
        // zip 顶层即 vendor 内容：直接解压到目标目录
        if (!is_dir($targetDir)) {
            @mkdir($targetDir, 0755, true);
        }
        $zip = new \ZipArchive();
        $zip->open(VENDOR_ZIP_FILE);
        $ok = extractZipNormalized($zip, $targetDir);
        $zip->close();
        if (!$ok) {
            return ['success' => false, 'message' => '解压失败：请检查站点根目录写入权限'];
        }
    }

    if (!file_exists($targetDir . '/autoload.php')) {
        return ['success' => false, 'message' => 'vendor 部署不完整：缺少 autoload.php'];
    }

    // 标记进度完成（vendor 步骤两步全成功）
    $steps = [
        ['name' => '下载 vendor 包', 'status' => 'success', 'message' => sprintf('%.1f MB', filesize(VENDOR_ZIP_FILE) / 1048576)],
        ['name' => '解压部署 vendor', 'status' => 'success', 'message' => '已部署到站点根目录'],
    ];
    writePrepareProgress($steps, 'success', 'vendor');
    log_message('vendor 部署完成：' . $targetDir);
    return ['success' => true, 'message' => 'vendor 部署完成'];
}

/**
 * 步骤 3：下载程序包（不含 vendor，vendor 由步骤 2 部署）。
 */
function downloadProgramZip(string $upstreamUrl, string $version): array
{
    $steps = [
        ['name' => '获取最新版本', 'status' => 'success'],
        ['name' => '下载程序包', 'status' => 'running', 'message' => '正在连接版本服务器...'],
        ['name' => '解压部署程序包', 'status' => 'pending'],
    ];
    $url = $upstreamUrl . '/api/versionsvr/program/' . rawurlencode($version);
    return downloadZipFile($url, PROGRAM_ZIP_FILE, $steps, 1, 'program');
}

/**
 * 步骤 3：解压部署程序包到站点根目录（ROOT_PATH），并补建 storage 骨架目录。
 * 程序包为根相对结构（artisan、public/index.php、bootstrap/app.php 位于包根，不含 vendor）。
 */
function extractProgramPackage(): array
{
    if (!file_exists(PROGRAM_ZIP_FILE)) {
        return ['success' => false, 'message' => '程序包不存在，请先下载程序包'];
    }
    if (!isZipFileValid(PROGRAM_ZIP_FILE)) {
        return ['success' => false, 'message' => '程序包已损坏，请删除后重新下载'];
    }

    // vendor 前置检查（程序包不含 vendor，必须先完成步骤 2）
    if (!file_exists(ROOT_PATH . '/vendor/autoload.php')) {
        return ['success' => false, 'message' => 'vendor 尚未部署，请先完成步骤 2 的 vendor 部署'];
    }

    $zip = new \ZipArchive();
    if ($zip->open(PROGRAM_ZIP_FILE) !== true) {
        return ['success' => false, 'message' => '程序包无法打开，请重新下载'];
    }

    // 包结构校验：必须为根相对结构，且不得包含 .env（构建已排除，此处双保险）
    if ($zip->locateName('artisan', \ZipArchive::FL_NOCASE) === false) {
        $zip->close();
        return ['success' => false, 'message' => '程序包结构异常：缺少根级 artisan'];
    }
    if ($zip->locateName('.env', \ZipArchive::FL_NOCASE) !== false) {
        $zip->close();
        return ['success' => false, 'message' => '程序包异常：包含 .env 文件，已终止部署'];
    }

    // 清理历史误解压残留（反斜杠条目在 Linux 下被压平为普通文件），使重跑可自愈
    $cleaned = cleanupBackslashArtifacts(ROOT_PATH);
    if ($cleaned > 0) {
        log_message('已清理历史反斜杠误解压残留：' . $cleaned . ' 个条目');
    }

    $ok = extractZipNormalized($zip, ROOT_PATH);
    $zip->close();
    if (!$ok) {
        return ['success' => false, 'message' => '解压失败：请检查站点根目录写入权限'];
    }

    // 关键文件断言（含安装向导 install.php，部署后由用户访问完成传统安装）
    $requiredFiles = ['artisan', 'public/index.php',
        'bootstrap/app.php', 'public/install.php', 'vendor/autoload.php'];
    foreach ($requiredFiles as $rel) {
        if (!file_exists(ROOT_PATH . '/' . $rel)) {
            return ['success' => false, 'message' => '部署不完整：缺少 ' . $rel . '，请重新下载程序包'];
        }
    }

    // 补建 storage 骨架（程序包构建时排除了 storage/ 目录）
    $storageDirs = [
        STORAGE_PATH . '/framework/cache/data',
        STORAGE_PATH . '/framework/sessions',
        STORAGE_PATH . '/framework/views',
        STORAGE_PATH . '/app/public',
        STORAGE_PATH . '/logs',
        STORAGE_PATH . '/installer',
    ];
    foreach ($storageDirs as $dir) {
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
    }

    // 标记进度完成（程序包步骤三步全成功）
    $steps = [
        ['name' => '获取最新版本', 'status' => 'success'],
        ['name' => '下载程序包', 'status' => 'success', 'message' => sprintf('%.1f MB', filesize(PROGRAM_ZIP_FILE) / 1048576)],
        ['name' => '解压部署程序包', 'status' => 'success', 'message' => '已部署到站点根目录'],
    ];
    writePrepareProgress($steps, 'success', 'program');
    log_message('程序包解压部署完成：' . ROOT_PATH);
    return ['success' => true, 'message' => '程序包部署完成'];
}

/**
 * 步骤 1：环境预检（仅针对在线部署的核心能力）：
 * PHP 版本、zip/curl 或 allow_url_fopen、根目录与 storage 可写、vendor 当前状态。
 */
function precheckEnvironment(): array
{
    $errors = [];
    $warnings = [];
    $items = [];

    $items[] = ['name' => 'PHP 版本', 'require' => '≥ 8.3.0', 'current' => PHP_VERSION,
        'status' => version_compare(PHP_VERSION, '8.3.0', '<') ? 'error' : 'success'];
    if (version_compare(PHP_VERSION, '8.3.0', '<')) {
        $errors[] = 'PHP 版本过低，需要 PHP 8.3.0 或更高版本';
    }

    $zipOk = extension_loaded('zip');
    $items[] = ['name' => '扩展 zip', 'require' => '已加载', 'current' => $zipOk ? '已加载' : '未加载', 'status' => $zipOk ? 'success' : 'error'];
    if (!$zipOk) {
        $errors[] = '缺少必要扩展：zip（解压部署必需）';
    }

    $curlOk = function_exists('curl_init') && function_exists('curl_exec');
    $fopenOk = ini_get('allow_url_fopen') == '1';
    $items[] = ['name' => '下载能力', 'require' => 'curl 或 allow_url_fopen',
        'current' => $curlOk ? 'cURL 可用' : ($fopenOk ? 'allow_url_fopen 开启' : '均不可用'),
        'status' => ($curlOk || $fopenOk) ? 'success' : 'error'];
    if (!$curlOk && !$fopenOk) {
        $errors[] = 'cURL 不可用且 allow_url_fopen 未开启，无法下载程序包';
    }

    $writableChecks = [
        '站点根目录' => ROOT_PATH,
        'storage/' => STORAGE_PATH,
    ];
    foreach ($writableChecks as $label => $dir) {
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $writable = is_writable($dir);
        $items[] = ['name' => "目录权限 {$label}", 'require' => '可写', 'current' => $writable ? '可写' : '不可写', 'status' => $writable ? 'success' : 'error'];
        if (!$writable) {
            $errors[] = "目录不可写：{$label}";
        }
    }

    // vendor 当前状态（信息项：不存在不算错误，流程会部署它）
    $vendorReady = file_exists(ROOT_PATH . '/vendor/autoload.php');
    $items[] = ['name' => 'vendor 依赖', 'require' => '步骤 2 部署', 'current' => $vendorReady ? '已存在' : '未部署',
        'status' => $vendorReady ? 'success' : 'success'];

    // 入口文件与伪静态（按运行目录位置与 Web 服务自动生成；无法识别运行目录时不展示本项）
    $entry = ensureEntryFiles();
    $web = $entry['web'];

    // Web 服务类型（信息项：Nginx 需在面板应用规则，IIS 需 URL Rewrite 模块，不阻断安装）
    $webCurrent = $web['software'];
    if ($web['mod_rewrite'] === 'no') {
        $webCurrent .= '（mod_rewrite 未加载）';
    } elseif ($web['mod_rewrite'] === 'yes') {
        $webCurrent .= '（mod_rewrite 已加载）';
    }
    if (!$web['htaccess']) {
        if ($entry['scene'] === 'root' && $web['family'] === 'nginx') {
            $warnings[] = 'Nginx 不读取 .htaccess，已跳过生成；请在主机面板配置伪静态，规则可从「查看伪静态」复制';
        } elseif ($entry['scene'] === 'root' && $web['family'] === 'iis') {
            $warnings[] = 'IIS 未生成 web.config；请安装并启用 URL Rewrite 模块，再按「查看伪静态」的规则配置站点';
        } else {
            $warnings[] = 'Web 服务 ' . $web['software'] . ' 不解析 .htaccess，伪静态需在主机面板或服务端配置';
        }
    }
    $items[] = ['name' => 'Web 服务', 'require' => 'Apache / LiteSpeed 最佳', 'current' => $webCurrent,
        'status' => $web['htaccess'] ? 'success' : 'warning'];

    if ($entry['needed']) {
        $sceneLabel = $entry['scene'] === 'public' ? '运行目录 public/' : '运行目录 项目根';
        $items[] = ['name' => '入口与伪静态', 'require' => $sceneLabel,
            'current' => $entry['detail'], 'status' => $entry['failed'] ? 'error' : ($web['htaccess'] ? 'success' : 'warning')];
        if ($entry['failed']) {
            $errors[] = '入口文件生成失败，页面与静态资源可能无法正常访问';
        }
    }

    return ['errors' => $errors, 'warnings' => $warnings, 'items' => $items, 'vendor_ready' => $vendorReady];
}

// ==================== Ajax 分发 ====================

/**
 * 第四步伪静态设置向导：读取当前 Web 服务器类型对应的伪静态规则文件内容。
 *
 * 路径候选（按序）：根目录模式在项目根生成三套规则（nginx.txt / .htaccess / web.config）；
 * public 模式仅在 public/ 下生成 .htaccess（Apache / LiteSpeed）。
 * 服务器类型无法识别时回退读取 nginx.txt（国内主机最常见场景）。
 *
 * @return array{success: bool, family: string, file: string, content: string, message: string}
 */
function readRewriteRules(): array
{
    $web = detectWebServer();
    $family = $web['family'];

    // 候选顺序:程序包自带 Rewrite/ 目录的规则模板(nginx.txt/web.config.txt 需用户
    // 粘贴到面板生效)优先于站点根裸文件;Apache/LiteSpeed 自动读取 public/.htaccess
    $candidates = match ($family) {
        'nginx' => [
            [ROOT_PATH . '/Rewrite/nginx.txt', 'Rewrite/nginx.txt'],
            [ROOT_PATH . '/nginx.txt', 'nginx.txt'],
        ],
        'apache', 'litespeed' => [
            [ROOT_PATH . '/public/.htaccess', 'public/.htaccess'],
            [ROOT_PATH . '/.htaccess', '.htaccess'],
            [ROOT_PATH . '/Rewrite/.htaccess', 'Rewrite/.htaccess'],
        ],
        'iis' => [
            [ROOT_PATH . '/web.config', 'web.config'],
            [ROOT_PATH . '/public/web.config', 'public/web.config'],
            [ROOT_PATH . '/Rewrite/web.config.txt', 'Rewrite/web.config.txt'],
        ],
        default => [
            [ROOT_PATH . '/Rewrite/nginx.txt', 'Rewrite/nginx.txt'],
            [ROOT_PATH . '/nginx.txt', 'nginx.txt'],
        ],
    };

    foreach ($candidates as [$path, $label]) {
        if (is_file($path) && is_readable($path)) {
            $content = file_get_contents($path);
            if ($content !== false && trim($content) !== '') {
                return ['success' => true, 'family' => $family, 'file' => $label,
                    'content' => $content, 'message' => ''];
            }
        }
    }

    return ['success' => false, 'family' => $family, 'file' => '', 'content' => '',
        'message' => '未找到伪静态规则文件（' . $web['software'] . '），请检查项目根目录'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $action = $_POST['action'] ?? '';

    // prepare 进度轮询（下载期间读取实时已下载大小，前端按 context 渲染对应 Tab）
    if ($action === 'get_prepare_progress') {
        echo json_encode(readPrepareProgress());
        exit;
    }

    // 步骤 1：环境预检
    if ($action === 'precheck') {
        echo json_encode(precheckEnvironment());
        exit;
    }

    // 步骤 2：vendor 状态探测（vendor 是否已部署、vendor.zip 是否已缓存）
    if ($action === 'vendor_status') {
        echo json_encode([
            'success' => true,
            'vendor_ready' => file_exists(ROOT_PATH . '/vendor/autoload.php'),
            'zip_cached' => isZipFileValid(VENDOR_ZIP_FILE),
        ]);
        exit;
    }

    // 分片下载初始化：探测远端元信息与本地断点，返回分片参数（前端循环 download_chunk 用）
    if ($action === 'prepare_download') {
        set_time_limit(60);
        $target = resolveDownloadTarget($_POST['context'] ?? '', $_POST['version'] ?? '');
        if (isset($target['error'])) {
            echo json_encode(['success' => false, 'message' => $target['error']]);
            exit;
        }
        $contextName = $_POST['context'] ?? '';
        $targetFile = $target['target'];

        // 已有有效完整包：直接复用（口径与整体下载通道一致）；顺手清理残留的分片临时文件
        if (isZipFileValid($targetFile)) {
            @unlink($targetFile . '.tmp');
            echo json_encode(['success' => true, 'ready' => true, 'message' => '文件已存在，直接复用']);
            exit;
        }

        $meta = remoteZipMeta($target['url']);
        if (!$meta['success']) {
            log_message('分片下载初始化失败（' . $target['url'] . '）：' . $meta['message'], 'error');
            echo json_encode($meta);
            exit;
        }

        // 断点指纹校验：远端包已更新（指纹或总大小变化）时清零本地缓存，避免拼接损坏包
        $resume = resolveResumeState($contextName, $targetFile, $meta);
        if ($resume['cleared']) {
            log_message('断点缓存已清除（指纹变化或无有效记录），重新下载：' . $targetFile);
        }

        echo json_encode([
            'success' => true,
            'ready' => false,
            'range' => $meta['range'],
            'total' => $meta['total'],
            'downloaded' => $resume['downloaded'],
            'chunk_size' => calcChunkSize(),
        ]);
        exit;
    }

    // 分片下载单片：Range 请求流式追加写盘，最后一片完成时自动收尾落位
    if ($action === 'download_chunk') {
        set_time_limit(120);
        $target = resolveDownloadTarget($_POST['context'] ?? '', $_POST['version'] ?? '');
        if (isset($target['error'])) {
            echo json_encode(['success' => false, 'message' => $target['error']]);
            exit;
        }
        $contextName = $_POST['context'] ?? '';
        $offset = (int) ($_POST['offset'] ?? -1);
        $length = (int) ($_POST['length'] ?? 0);
        $total = (int) ($_POST['total'] ?? 0);
        if ($offset < 0 || $length <= 0 || $total <= 0 || $length > 8 * 1048576) {
            echo json_encode(['success' => false, 'message' => '分片参数无效']);
            exit;
        }

        $tmpFile = $target['target'] . '.tmp';

        // 正式包已落位（并发会话的收尾已 rename）：按完成返回，避免本地断点判失配后
        // 清零重下整个包。新会话循环据此直接结束，交由解压阶段复用正式包。
        if (isZipFileValid($target['target'])) {
            writePrepareProgress(chunkProgressSteps($contextName, sprintf('下载完成（%.1f MB）', filesize($target['target']) / 1048576)), '', $contextName);
            echo json_encode(['success' => true, 'finished' => true,
                'size' => filesize($target['target']), 'message' => '文件已由另一会话完成下载']);
            exit;
        }

        $result = downloadRangeChunk($target['url'], $tmpFile, $offset, $length, $total);

        if (($result['success'] ?? false) || isset($result['downloaded'])) {
            // 每片成功（或部分成功）后同步进度文件，与整体下载通道的展示口径一致
            $downloaded = (int) ($result['downloaded'] ?? $offset);
            writePrepareProgress(chunkProgressSteps($contextName, sprintf(
                '已下载 %.1f / %.1f MB（%d%% · 支持断点续传）',
                $downloaded / 1048576, $total / 1048576,
                $total > 0 ? min(100, (int) floor($downloaded / $total * 100)) : 0
            )), '', $contextName);
        }

        if (($result['success'] ?? false) && ($result['downloaded'] ?? 0) >= $total) {
            // 最后一片完成：自动校验并落位为正式包文件。成功响应必须补 downloaded，
            // 否则前端循环校验「分片位置无效」后重试，会因 .tmp 已 rename 被判断点
            // 失配而清零全量重下（实测「快完成又从 0」的根因）
            $fin = finishChunkedDownload($contextName, $target['target'], $tmpFile, $total);
            if (($fin['success'] ?? false) && !isset($fin['downloaded'])) {
                $fin['downloaded'] = $total;
            }
            echo json_encode($fin);
            exit;
        }
        echo json_encode($result);
        exit;
    }

    // 分片下载收尾：断点恰好位于末尾（全部分片已传完但未落位）时显式触发
    if ($action === 'finish_download') {
        set_time_limit(120);
        $target = resolveDownloadTarget($_POST['context'] ?? '', $_POST['version'] ?? '');
        if (isset($target['error'])) {
            echo json_encode(['success' => false, 'message' => $target['error']]);
            exit;
        }
        $total = (int) ($_POST['total'] ?? 0);
        if ($total <= 0) {
            echo json_encode(['success' => false, 'message' => '参数无效：缺少文件总大小']);
            exit;
        }
        echo json_encode(finishChunkedDownload($_POST['context'] ?? '', $target['target'], $target['target'] . '.tmp', $total));
        exit;
    }

    // 步骤 2：下载 vendor 包（地址由版本服务依赖包接口解析，CDN 通道失败时回退本地流）
    if ($action === 'download_vendor') {
        set_time_limit(1800);
        $vendorUrl = resolveVendorZipUrl();
        $result = downloadVendorZip($vendorUrl);
        if (empty($result['success'])) {
            $fallbackUrl = vendorFallbackUrl();
            if ($fallbackUrl !== '' && $fallbackUrl !== $vendorUrl) {
                log_message('依赖包整体下载失败，回退本地流地址重试（' . $fallbackUrl . '）：' . ($result['message'] ?? ''), 'warning');
                $retry = downloadVendorZip($fallbackUrl);
                if (!empty($retry['success'])) {
                    vendorRememberUrl($fallbackUrl);
                    $result = $retry;
                }
            }
        }
        echo json_encode($result);
        exit;
    }

    // 步骤 2：解压部署 vendor
    if ($action === 'extract_vendor') {
        set_time_limit(600);
        echo json_encode(extractVendorZip());
        exit;
    }

    // 步骤 3：获取最新版本信息（版本服务器内置写死 DEFAULT_UPSTREAM_URL，无需前端传入）
    if ($action === 'check_latest') {
        echo json_encode(fetchLatestVersion(DEFAULT_UPSTREAM_URL));
        exit;
    }

    // 步骤 3：下载完整程序包（不含 vendor，流式写盘，下载期间可轮询 get_prepare_progress；版本服务器内置写死）
    if ($action === 'download_package') {
        set_time_limit(1800);
        $version = preg_replace('/[^0-9A-Za-z.\-]/', '', $_POST['version'] ?? '');
        if ($version === '') {
            echo json_encode(['success' => false, 'message' => '版本号无效，请先获取最新版本']);
            exit;
        }
        echo json_encode(downloadProgramZip(DEFAULT_UPSTREAM_URL, $version));
        exit;
    }

    // 步骤 3：解压部署程序包到站点根目录
    if ($action === 'extract_package') {
        set_time_limit(600);
        echo json_encode(extractProgramPackage());
        exit;
    }

    // 步骤 4：伪静态设置向导（读取当前 Web 服务器对应的伪静态规则文件内容）
    if ($action === 'get_rewrite') {
        echo json_encode(readRewriteRules());
        exit;
    }

    echo json_encode(['success' => false, 'message' => '未知操作']);
    exit;
}

// 页面渲染前：在线版自我升级检查（无新版本或获取失败时静默跳过，不影响引导流程；Ajax 请求不检查）
selfUpgradeCheck();

// 完成页安装向导链接：setup.php 位于 public/ 时同目录直达，位于项目根时指向 public/install.php
$installUrl = $isPublicDir ? 'install.php' : 'public/install.php';

// 第四步「查看伪静态」按钮：Apache / LiteSpeed 自动读取 .htaccess 无需手动配置，隐藏；
// Nginx / IIS 及无法识别的服务器需手动配置伪静态，显示按钮（并带「必须设置」提示）
$showRewriteWizard = !in_array(detectWebServer()['family'], ['apache', 'litespeed'], true);

?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>CmsPro 在线安装引导</title>
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Helvetica Neue",Arial,sans-serif;background:#f2f3f5;color:#1d2129;line-height:1.6;display:flex;align-items:center;justify-content:center;padding:20px}
.container{width:100%;max-width:760px;background:#fff;border-radius:8px;box-shadow:0 4px 20px rgba(0,0,0,.08);overflow:hidden}
.header{background:linear-gradient(135deg,#165DFF,#0E42B4);color:#fff;padding:24px 40px;text-align:center}
.header h1{font-size:22px;font-weight:600;margin-bottom:4px}
.header p{font-size:14px;opacity:.85}
/* Tab 导航 */
.tabs{display:flex;border-bottom:1px solid #e5e6eb;background:#fff}
.tab{flex:1;padding:12px 8px;text-align:center;font-size:13px;font-weight:500;color:#86909c;cursor:pointer;border-bottom:2px solid transparent;transition:all .2s;user-select:none}
.tab .tab-num{display:inline-block;width:20px;height:20px;border-radius:50%;background:#e5e6eb;color:#86909c;font-size:12px;line-height:20px;margin-right:6px}
.tab.locked{cursor:not-allowed;opacity:.55}
.tab.unlocked:hover{color:#165DFF;background:rgba(22,93,255,.04)}
.tab.active{color:#165DFF;border-bottom-color:#165DFF}
.tab.active .tab-num{background:#165DFF;color:#fff}
.tab.done{color:#00B42A}
.tab.done .tab-num{background:#00B42A;color:#fff}
.body{padding:24px 40px 30px}
.tab-panel{display:none}
.tab-panel.active{display:block}
.section-title{font-size:16px;font-weight:600;color:#1d2129;margin-bottom:16px;padding-bottom:10px;border-bottom:2px solid #e5e6eb}
.form-control{width:100%;height:38px;padding:0 12px;border:1px solid #e5e6eb;border-radius:4px;font-size:14px;transition:border-color .2s;outline:none}
.form-control:focus{border-color:#165DFF;box-shadow:0 0 0 2px rgba(22,93,255,.1)}
.form-hint{font-size:12px;color:#86909c;margin-top:4px}
.btn{display:inline-block;padding:8px 24px;border:1px solid transparent;border-radius:4px;font-size:14px;font-weight:500;cursor:pointer;transition:all .2s;text-align:center;text-decoration:none;line-height:1.6}
.btn-primary{background:#165DFF;color:#fff;border-color:#165DFF}
.btn-primary:hover{background:#0E42B4;border-color:#0E42B4}
.btn-primary:disabled{background:#94bfff;border-color:#94bfff;cursor:not-allowed}
.btn-test{background:#fff;color:#165DFF;border-color:#165DFF;padding:6px 16px;font-size:13px}
.btn-test:hover{background:#f2f3ff}
.env-table{width:100%;border-collapse:collapse;margin-bottom:10px}
.env-table th,.env-table td{padding:8px 12px;border:1px solid #e5e6eb;text-align:left;font-size:13px}
.env-table th{background:#f7f8fa;font-weight:500}
.env-table td.pass{color:#00B42A;font-weight:500}
.env-table td.fail{color:#F53F3F;font-weight:500}
.env-table td.warn{color:#FF7D00;font-weight:500}
/* 「当前」列多行内容：按条目拆分为列表换行显示，避免长文本撑开表格 */
.env-table td ul.current-list{list-style:none;margin:0;padding:0;font-weight:400}
.env-table td ul.current-list li{margin:2px 0;line-height:1.5}
.result-area{margin-top:10px;font-size:13px;padding:8px 12px;border-radius:4px;display:none}
.result-area.show{display:block}
.result-area.success{background:rgba(0,180,42,.06);color:#00B42A}
.result-area.fail{background:rgba(245,63,63,.06);color:#F53F3F}
.version-card{border:1px solid #b5c8ff;background:rgba(22,93,255,.04);border-radius:6px;padding:12px 14px;font-size:13px;line-height:1.7;margin-top:10px}
/* 版本卡「更新内容」折叠：默认仅显示一行，超出隐藏，点击整块区域展开/收起 */
.changelog-wrap{margin-top:6px;color:#4e5969}
.changelog-wrap .changelog-head{display:flex;align-items:center;justify-content:space-between}
.changelog-wrap .changelog-body{overflow:hidden;max-height:1.7em}
.changelog-wrap .changelog-body.expanded{max-height:2000px}
.changelog-wrap .changelog-toggle{color:#165DFF;font-size:12px;white-space:nowrap;margin-left:8px;cursor:pointer;user-select:none}
.changelog-wrap.clickable{cursor:pointer}
.progress-list{list-style:none;margin-top:10px}
.progress-list li{display:flex;align-items:center;gap:8px;padding:8px 10px;border:1px solid #e5e6eb;border-radius:4px;margin-bottom:6px;background:#fff;font-size:13px}
.progress-list li .msg{color:#86909c;font-size:12px;margin-left:auto}
.progress-list li.success{border-left:3px solid #00B42A}
.progress-list li.running{border-left:3px solid #165DFF}
.progress-list li.pending{opacity:.6}
.step-spinner{display:inline-block;width:14px;height:14px;border:2px solid #e5e6eb;border-top:2px solid #165DFF;border-radius:50%;animation:spin .8s linear infinite;flex-shrink:0}
@keyframes spin{0%{transform:rotate(0)}100%{transform:rotate(360deg)}}
.success-box{background:rgba(0,180,42,.06);border:1px solid rgba(0,180,42,.2);border-radius:6px;padding:20px;margin-bottom:16px;text-align:center}
.success-box h3{color:#00B42A;font-size:18px;margin-bottom:8px}
.warning-box{background:rgba(255,125,0,.06);border:1px solid rgba(255,125,0,.2);border-radius:6px;padding:14px;margin-bottom:16px;font-size:13px;color:#7a4a00}
.next-actions{display:flex;gap:12px;justify-content:center;margin-top:16px}
/* 第四步：伪静态设置向导 */
.btn-ghost{background:#fff;border-color:#D0D5DD;color:#4E5969}
.btn-ghost:hover{border-color:#165DFF;color:#165DFF}
/* 「查看伪静态」按钮右上角「必须设置」角标 */
.btn-wrap{position:relative;display:inline-block}
.btn-badge{position:absolute;top:-9px;right:-16px;background:#F53F3F;color:#fff;font-size:10px;line-height:1;padding:3px 7px;border-radius:9px;font-weight:500;pointer-events:none;white-space:nowrap}
.rewrite-tutorial{color:#165DFF;text-decoration:none;font-size:13px;font-weight:400}
.rewrite-tutorial:hover{text-decoration:underline}
.rewrite-wizard{margin-top:14px;text-align:left;border:1px solid #E5E6EB;border-radius:8px;background:#F7F8FA;padding:12px 14px}
.rewrite-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;font-size:13px;font-weight:500;color:#4E5969}
.rewrite-pre{margin:0;padding:10px 12px;background:#1D2129;color:#E5E6EB;border-radius:6px;font-family:Consolas,Menlo,monospace;font-size:12px;line-height:1.6;max-height:260px;overflow:auto;white-space:pre-wrap;word-break:break-all}
.footer{text-align:center;font-size:12px;color:#86909c;padding:14px}
.footer a{color:#165DFF;text-decoration:none}
.hidden{display:none}
</style>
</head>
<body>
<div class="container">
<div class="header">
<h1>CmsPro 在线安装引导</h1>
<p>自动部署 vendor 依赖与最新完整程序包，随后引导进入安装向导</p>
</div>

<!-- Tab 导航 -->
<div class="tabs">
<div class="tab unlocked active" data-tab="precheck" id="tab-precheck"><span class="tab-num">1</span>环境预检</div>
<div class="tab locked" data-tab="vendor" id="tab-vendor"><span class="tab-num">2</span>vendor 部署</div>
<div class="tab locked" data-tab="program" id="tab-program"><span class="tab-num">3</span>程序包部署</div>
<div class="tab locked" data-tab="done" id="tab-done"><span class="tab-num">4</span>完成</div>
</div>

<div class="body">

<!-- Tab 1：环境预检 -->
<div class="tab-panel active" id="panel-precheck">
<div class="section-title">环境预检</div>
<table class="env-table hidden" id="precheckTable">
<thead><tr><th style="width:180px">检测项目</th><th>要求</th><th>当前</th><th>状态</th></tr></thead>
<tbody></tbody>
</table>
<div class="result-area" id="precheckResult"></div>
<div style="margin-top:10px;display:flex;justify-content:space-between;align-items:center">
<button type="button" class="btn btn-primary" id="btnPrecheck" onclick="runPrecheck()">开始预检</button>
<button type="button" class="btn btn-primary" id="btnNextStep" style="display:none" onclick="gotoVendorStep()">下一步</button>
</div>
</div>

<!-- Tab 2：vendor 部署 -->
<div class="tab-panel" id="panel-vendor">
<div class="section-title">vendor 部署</div>
<div style="margin-bottom:10px;font-size:13px;color:#4e5969">下载 Composer 依赖包（vendor.zip）并解压部署到站点根目录 <code>vendor/</code>。程序包不含 vendor，此步骤必须先行完成。进入本步骤后将自动检测并部署，无需手动操作。</div>
<div class="result-area" id="vendorStatusResult"></div>
<button type="button" class="btn btn-primary" id="btnVendorDeploy" style="margin-top:10px;display:none" onclick="startVendorDeploy()">下载并部署 vendor</button>
<ul class="progress-list hidden" id="vendorProgressList"></ul>
<div class="result-area" id="vendorResult"></div>
<div style="margin-top:10px;display:flex;justify-content:flex-end">
<button type="button" class="btn btn-primary" id="btnVendorNext" style="display:none" onclick="gotoProgramStep()">下一步</button>
</div>
</div>

<!-- Tab 3：程序包部署 -->
<div class="tab-panel" id="panel-program">
<div class="section-title">程序包部署</div>
<div style="margin-bottom:10px;font-size:13px;color:#4e5969">进入本步骤后将自动获取最新版本并下载部署到站点根目录，无需手动操作。</div>
<div><button type="button" class="btn btn-test" id="btnFetchLatest" onclick="fetchLatestVersion()">获取最新版本</button></div>
<div class="version-card hidden" id="versionCard"></div>
<div class="result-area" id="versionResult"></div>
<button type="button" class="btn btn-primary" id="btnDeploy" style="display:none;margin-top:10px" onclick="startProgramDeploy()">下载并部署程序包</button>
<ul class="progress-list hidden" id="programProgressList"></ul>
<div class="result-area" id="deployResult"></div>
</div>

<!-- Tab 4：完成 -->
<div class="tab-panel" id="panel-done">
<div class="success-box">
<h3>&#10004; 部署全部完成</h3>
<p>vendor 依赖与完整系统代码已部署到站点根目录。</p>
</div>
<div class="warning-box">
<strong>下一步：</strong>访问 <a href="<?php echo $installUrl; ?>" style="color:#165DFF">install.php 安装向导</a>，完成站点信息、数据库与管理员账号配置（传统安装流程）。<br>
<strong>安全提示：</strong>安装全部完成后，请手动删除 <code>setup.php</code> 与 <code>install.php</code>。
</div>
<div class="next-actions">
<a href="<?php echo $installUrl; ?>" class="btn btn-primary">进入安装向导</a>
<?php if ($showRewriteWizard): ?>
<div class="btn-wrap">
<button type="button" class="btn btn-ghost" id="btnRewriteWizard" onclick="showRewriteWizard()">查看伪静态</button>
<span class="btn-badge">必须设置</span>
</div>
<?php endif; ?>
</div>
<div id="rewriteWizardBox" class="rewrite-wizard hidden">
<div class="rewrite-head">
<span id="rewriteTitle">伪静态规则</span>
<a href="https://bbs.cmspro.cn/t/116" target="_blank" class="rewrite-tutorial">伪静态设置教程</a>
<button type="button" class="btn btn-ghost" id="btnCopyRewrite" onclick="copyRewriteRules()">复制内容</button>
</div>
<pre id="rewriteContent" class="rewrite-pre"></pre>
</div>
</div>

</div>
<div class="footer">© 2015-<?php echo date('Y'); ?> <a href="https://www.cmspro.cn/" target="_blank">CMSPRO</a>. All Rights Reserved.</div>
</div>

<script>
function escHtml(str) {
    var div = document.createElement('div');
    div.appendChild(document.createTextNode(str || ''));
    return div.innerHTML;
}

function showResult(id, type, text) {
    var el = document.getElementById(id);
    el.className = 'result-area show ' + (type === 'success' ? 'success' : 'fail');
    el.textContent = text;
}

// 「当前」列内容渲染：按中英文分号拆分为条目列表换行显示；单条内容保持纯文本
function currentHtml(text) {
    var parts = String(text || '').split(/[;；]/).map(function(s){ return s.trim(); }).filter(function(s){ return s !== ''; });
    if (parts.length <= 1) return escHtml(text);
    var html = '<ul class="current-list">';
    for (var i = 0; i < parts.length; i++) html += '<li>' + escHtml(parts[i]) + '</li>';
    return html + '</ul>';
}

function postAction(action, extra) {
    var params = new URLSearchParams();
    params.append('action', action);
    for (var k in extra || {}) params.append(k, extra[k]);
    return fetch('setup.php', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:params})
        .then(function(r){return r.json()});
}

// ==================== 第四步：伪静态设置向导 ====================
var rewriteWizardLoaded = false;

// 首次点击展开并向服务端请求规则内容；此后点击仅展开/收起
function showRewriteWizard() {
    var box = document.getElementById('rewriteWizardBox');
    if (!rewriteWizardLoaded) {
        var pre = document.getElementById('rewriteContent');
        pre.textContent = '读取中...';
        box.classList.remove('hidden');
        postAction('get_rewrite', {}).then(function(d) {
            if (d.success) {
                document.getElementById('rewriteTitle').textContent = '伪静态规则（' + d.file + ' · ' + d.family + '）';
                pre.textContent = d.content;
            } else {
                pre.textContent = d.message || '读取伪静态规则失败';
            }
            rewriteWizardLoaded = true;
        }).catch(function() {
            pre.textContent = '请求失败，请重试';
        });
        return;
    }
    box.classList.toggle('hidden');
}

// 复制伪静态规则内容到剪贴板（clipboard API 优先，失败降级 execCommand）
function copyRewriteRules() {
    var text = document.getElementById('rewriteContent').textContent;
    var btn = document.getElementById('btnCopyRewrite');
    var done = function() {
        btn.textContent = '已复制';
        setTimeout(function() { btn.textContent = '复制内容'; }, 1500);
    };
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(done, function() { fallbackCopy(text, done); });
    } else {
        fallbackCopy(text, done);
    }
}

// 剪贴板 API 不可用（http 环境等）时的降级复制
function fallbackCopy(text, done) {
    var ta = document.createElement('textarea');
    ta.value = text;
    ta.style.position = 'fixed';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.select();
    try { document.execCommand('copy'); done(); } catch (e) { /* 复制失败静默处理 */ }
    document.body.removeChild(ta);
}

// ==================== Tab 切换（顺序解锁） ====================
var TAB_ORDER = ['precheck', 'vendor', 'program', 'done'];

function switchTab(name) {
    var tab = document.getElementById('tab-' + name);
    if (!tab || tab.classList.contains('locked')) return;
    TAB_ORDER.forEach(function(t) {
        document.getElementById('tab-' + t).classList.toggle('active', t === name);
        document.getElementById('panel-' + t).classList.toggle('active', t === name);
    });
    // 进入 vendor Tab 时探测状态；进入 program Tab 时自动获取最新版本
    if (name === 'vendor' && !vendorStatusChecked) checkVendorStatus();
    if (name === 'program' && !latestVersionInfo) fetchLatestVersion();
}

// 步骤完成后自动串联：延时停留让成功提示可见，再进入下一步
function autoGotoTab(name) {
    setTimeout(function() { switchTab(name); }, 1200);
}

function unlockTab(name) {
    var tab = document.getElementById('tab-' + name);
    tab.classList.remove('locked');
    tab.classList.add('unlocked');
}

function markTabDoneSimple(name) {
    var tab = document.getElementById('tab-' + name);
    tab.classList.remove('active');
    tab.classList.add('done');
}

// ==================== 步骤 1：环境预检 ====================
var precheckPassed = false;
var vendorStatusChecked = false;
var precheckCountdownTimer = null;

// 停止「下一步」倒计时（重复预检或已进入下一步时调用，防止计时器叠加）
function stopPrecheckCountdown() {
    if (precheckCountdownTimer !== null) {
        clearInterval(precheckCountdownTimer);
        precheckCountdownTimer = null;
    }
}

// 进入 vendor 部署（手动点击「下一步」或倒计时归零时触发）
function gotoVendorStep() {
    stopPrecheckCountdown();
    switchTab('vendor');
}

// 预检通过后：「下一步」按钮显示 3 秒倒计时并自动进入，也可手动点击立即进入
function startNextStepCountdown() {
    stopPrecheckCountdown();
    var btnNext = document.getElementById('btnNextStep');
    btnNext.disabled = false;
    btnNext.style.display = 'inline-block';
    var countdown = 3;
    btnNext.textContent = '下一步 (' + countdown + 's)';
    precheckCountdownTimer = setInterval(function() {
        countdown--;
        if (countdown <= 0) {
            gotoVendorStep();
        } else {
            btnNext.textContent = '下一步 (' + countdown + 's)';
        }
    }, 1000);
}

// vendor 部署「下一步」倒计时计时器（防止计时器叠加）
var vendorCountdownTimer = null;

// 停止 vendor「下一步」倒计时
function stopVendorCountdown() {
    if (vendorCountdownTimer !== null) {
        clearInterval(vendorCountdownTimer);
        vendorCountdownTimer = null;
    }
}

// 进入程序包部署（手动点击「下一步」或倒计时归零时触发）
function gotoProgramStep() {
    stopVendorCountdown();
    switchTab('program');
}

// vendor 部署完成后：「下一步」按钮显示 3 秒倒计时并自动进入，也可手动点击立即进入
function startVendorNextCountdown() {
    stopVendorCountdown();
    var btnNext = document.getElementById('btnVendorNext');
    btnNext.disabled = false;
    btnNext.style.display = 'inline-block';
    var countdown = 3;
    btnNext.textContent = '下一步 (' + countdown + 's)';
    vendorCountdownTimer = setInterval(function() {
        countdown--;
        if (countdown <= 0) {
            gotoProgramStep();
        } else {
            btnNext.textContent = '下一步 (' + countdown + 's)';
        }
    }, 1000);
}

function runPrecheck() {
    var btn = document.getElementById('btnPrecheck');
    btn.disabled = true;
    btn.textContent = '检测中...';
    stopPrecheckCountdown();
    document.getElementById('btnNextStep').style.display = 'none';

    postAction('precheck')
    .then(function(d){
        btn.disabled = false;
        btn.textContent = '重新预检';
        var tbody = document.querySelector('#precheckTable tbody');
        var html = '';
        (d.items || []).forEach(function(item) {
            var tdClass = item.status === 'error' ? 'fail' : (item.status === 'warning' ? 'warn' : 'pass');
            var statusText = item.status === 'error' ? '&#10008; 未通过'
                : (item.status === 'warning' ? '&#9888; 注意' : '&#10004; 通过');
            html += '<tr><td>' + escHtml(item.name) + '</td><td>' + escHtml(item.require) + '</td><td>'
                + currentHtml(item.current) + '</td><td class="' + tdClass + '">' + statusText + '</td></tr>';
        });
        tbody.innerHTML = html;
        document.getElementById('precheckTable').classList.remove('hidden');

        if ((d.errors || []).length > 0) {
            precheckPassed = false;
            showResult('precheckResult', 'fail', d.errors.join('；'));
        } else {
            precheckPassed = true;
            var warns = d.warnings || [];
            showResult('precheckResult', 'success', warns.length > 0
                ? '环境预检通过（注意：' + warns.join('；') + '）'
                : '环境预检通过');
            markTabDoneSimple('precheck');
            unlockTab('vendor');
            startNextStepCountdown();
        }
    })
    .catch(function(e){
        btn.disabled = false;
        btn.textContent = '开始预检';
        showResult('precheckResult', 'fail', '请求失败：' + e.message);
    });
}

// ==================== 步骤 2：vendor 部署 ====================
var vendorDeployed = false;

// 进入 vendor Tab 自动探测：已部署则直接进入下一步；未部署则自动开始下载并部署
function checkVendorStatus() {
    showResult('vendorStatusResult', 'success', '正在检测 vendor 部署状态...');
    postAction('vendor_status')
    .then(function(d){
        vendorStatusChecked = true;
        var deployBtn = document.getElementById('btnVendorDeploy');
        if (d.vendor_ready) {
            // vendor 已就绪：标记完成后由「下一步」按钮倒计时自动进入程序包部署
            vendorDeployed = true;
            document.getElementById('vendorProgressList').classList.add('hidden');
            deployBtn.style.display = 'none';
            markTabDoneSimple('vendor');
            unlockTab('program');
            showResult('vendorStatusResult', 'success', 'vendor 已部署（vendor/autoload.php 存在）');
            startVendorNextCountdown();
        } else {
            // 未部署：自动开始下载并部署，无需用户点击
            showResult('vendorStatusResult', 'fail', 'vendor 尚未部署，正在自动下载并部署...');
            deployBtn.style.display = 'inline-block';
            startVendorDeploy();
        }
    })
    .catch(function(e){
        vendorStatusChecked = false;
        showResult('vendorStatusResult', 'fail', '检测请求失败：' + e.message);
    });
}

function startVendorDeploy() {
    var btn = document.getElementById('btnVendorDeploy');
    btn.disabled = true;
    btn.textContent = '正在下载 vendor 包...';
    vendorDeployed = false;
    document.getElementById('vendorProgressList').classList.remove('hidden');

    // 优先走分片下载（断点续传，免疫请求超时）；环境不支持 Range 时回退整体下载并启用进度轮询
    chunkedDownloadZip('vendor', '')
    .then(function(d){
        if (d.fallback) {
            startPreparePolling('vendor');
            return postAction('download_vendor').then(function(d2){
                if (!d2.success) throw new Error(d2.message || 'vendor 包下载失败');
                return d2;
            });
        }
        return d;
    })
    .then(function(d){
        if (!d.success) throw new Error(d.message || 'vendor 包下载失败');
        btn.textContent = '正在解压部署...';
        showResult('vendorResult', 'success', 'vendor 包下载完成，正在解压部署到站点根目录...');
        return postAction('extract_vendor');
    })
    .then(function(d){
        stopPreparePolling();
        if (!d.success) throw new Error(d.message || 'vendor 部署失败');
        vendorDeployed = true;
        btn.textContent = '已部署完成';
        markTabDoneSimple('vendor');
        unlockTab('program');
        // 「下一步」按钮显示 3 秒倒计时并自动进入，也可手动点击
        showResult('vendorResult', 'success', 'vendor 部署完成');
        startVendorNextCountdown();
    })
    .catch(function(e){
        stopPreparePolling();
        btn.disabled = false;
        btn.textContent = '下载并部署 vendor';
        showResult('vendorResult', 'fail', e.message);
    });
}

// ==================== 步骤 3：程序包部署 ====================
var latestVersionInfo = null;

function fetchLatestVersion() {
    var btn = document.getElementById('btnFetchLatest');
    btn.disabled = true;
    btn.textContent = '获取中...';

    postAction('check_latest')
    .then(function(d){
        btn.disabled = false;
        btn.textContent = '获取最新版本';
        var card = document.getElementById('versionCard');
        if (!d.success) {
            card.classList.add('hidden');
            document.getElementById('btnDeploy').style.display = 'none';
            showResult('versionResult', 'fail', d.message || '获取失败');
            return;
        }
        latestVersionInfo = d;
        showResult('versionResult', 'success', '已获取最新版本 v' + d.version);
        var hasChangelog = d.changelog && String(d.changelog).trim() !== '';
        var changelogHtml = hasChangelog ? escHtml(d.changelog).replace(/\n/g, '<br>') : '暂无更新说明';
        card.innerHTML =
            '<div><strong style="color:#165DFF;font-size:15px">CmsPro v' + escHtml(d.version) + '</strong>'
            + (d.build ? '<span style="color:#86909c;margin-left:8px">构建 ' + escHtml(d.build) + '</span>' : '')
            + '</div>'
            + (d.release_date ? '<div style="color:#86909c;margin-top:2px">发布时间：' + escHtml(d.release_date) + '</div>' : '')
            + '<div style="color:#86909c;margin-top:2px">PHP 要求：' + escHtml(d.require_php || '未标注') + '</div>'
            + '<div class="changelog-wrap" id="changelogWrap">'
            + '<div class="changelog-head"><strong>更新内容：</strong>'
            + (hasChangelog ? '<span class="changelog-toggle" id="changelogToggle">展开 &#9660;</span>' : '')
            + '</div>'
            + '<div class="changelog-body" id="changelogBody">' + changelogHtml + '</div></div>';
        card.classList.remove('hidden');
        // 「更新内容」默认折叠为一行：内容确有溢出时才允许点击展开（须在卡片可见后测量）
        if (hasChangelog) {
            var wrap = document.getElementById('changelogWrap');
            var body = document.getElementById('changelogBody');
            var toggle = document.getElementById('changelogToggle');
            if (body.scrollHeight > body.clientHeight + 2) {
                var expanded = false;
                wrap.classList.add('clickable');
                wrap.onclick = function() {
                    expanded = !expanded;
                    body.classList.toggle('expanded', expanded);
                    toggle.textContent = expanded ? '收起 ▲' : '展开 ▼';
                };
            } else {
                // 不足一行无溢出：隐藏展开标识，保持纯展示
                toggle.style.display = 'none';
            }
        }
        // 自动开始下载并部署程序包，无需手动点击
        startProgramDeploy();
    })
    .catch(function(e){
        btn.disabled = false;
        btn.textContent = '获取最新版本';
        showResult('versionResult', 'fail', '请求失败：' + e.message);
    });
}

function startProgramDeploy() {
    var btn = document.getElementById('btnDeploy');
    btn.disabled = true;
    btn.textContent = '正在下载程序包...';
    showResult('deployResult', 'success', '正在下载程序包，请勿关闭页面...');
    document.getElementById('programProgressList').classList.remove('hidden');

    var version = latestVersionInfo ? latestVersionInfo.version : '';

    // 优先走分片下载（断点续传，免疫请求超时）；环境不支持 Range 时回退整体下载并启用进度轮询
    chunkedDownloadZip('program', version)
    .then(function(d){
        if (d.fallback) {
            startPreparePolling('program');
            return postAction('download_package', {version: version}).then(function(d2){
                if (!d2.success) throw new Error(d2.message || '程序包下载失败');
                return d2;
            });
        }
        return d;
    })
    .then(function(d){
        if (!d.success) throw new Error(d.message || '程序包下载失败');
        btn.textContent = '正在解压部署...';
        showResult('deployResult', 'success', '程序包下载完成，正在解压部署到站点根目录...');
        return postAction('extract_package');
    })
    .then(function(d){
        stopPreparePolling();
        if (!d.success) throw new Error(d.message || '程序包部署失败');
        showResult('deployResult', 'success', '程序包部署完成，正在进入完成页...');
        markTabDoneSimple('program');
        unlockTab('done');
        // 自动切换到完成 Tab（统一延时串联）
        autoGotoTab('done');
    })
    .catch(function(e){
        stopPreparePolling();
        btn.disabled = false;
        btn.textContent = '下载并部署程序包';
        // 自动部署失败时显示按钮，供用户手动重试（重试自动从断点继续）
        btn.style.display = 'inline-block';
        showResult('deployResult', 'fail', e.message);
    });
}

// ==================== prepare 进度轮询（按 context 渲染对应 Tab 的列表） ====================
var prepareTimer = null;
var preparePolling = false;
var prepareContext = '';

function startPreparePolling(context) {
    prepareContext = context;
    if (prepareTimer !== null) return;
    prepareTimer = setInterval(function() {
        if (preparePolling) return;
        preparePolling = true;
        postAction('get_prepare_progress')
        .then(function(d){
            preparePolling = false;
            if (!d || !d.steps || d.context !== prepareContext) return;
            renderPrepareList(prepareContext + 'ProgressList', d.steps);
            if (d.done) stopPreparePolling();
        })
        .catch(function(){ preparePolling = false; });
    }, 1000);
}

function stopPreparePolling() {
    if (prepareTimer !== null) {
        clearInterval(prepareTimer);
        prepareTimer = null;
    }
    preparePolling = false;
}

function renderPrepareList(listId, steps) {
    var listEl = document.getElementById(listId);
    var html = '';
    for (var i = 0; i < steps.length; i++) {
        var s = steps[i];
        var icon = '';
        if (s.status === 'success') icon = '&#10004;';
        else if (s.status === 'running') icon = '<span class="step-spinner"></span>';
        else icon = '&#9679;';
        html += '<li class="' + s.status + '"><span>' + icon + '</span><span>' + escHtml(s.name) + '</span>'
            + (s.message ? '<span class="msg">' + escHtml(s.message) + '</span>' : '') + '</li>';
    }
    listEl.innerHTML = html;
}

// ==================== 分片下载（Range 断点续传） ====================
//
// 参照后台上传的分片模式反向实现：前端循环驱动单片 Range 短请求，单片数秒完成，
// 不会触发 php-fpm / nginx / 主机面板的请求超时；网络中断、页面刷新后重试均
// 从断点字节继续（服务端以本地 .tmp 实际大小为断点），已下载内容始终有效。

var CHUNK_DL_MAX_RETRY = 3;   // 单片失败重试次数，退避 1s/2s/4s；429 限流按 5s 基数退避

function sleep(ms) {
    return new Promise(function(resolve) { setTimeout(resolve, ms); });
}

// 分片下载本地进度渲染：每片直接更新列表，不再依赖每秒轮询 prepare_progress.json
function renderChunkProgress(context, offset, total) {
    var mb = function(v) { return (v / 1048576).toFixed(1); };
    var percent = total > 0 ? Math.min(100, Math.floor(offset / total * 100)) : 0;
    var message = '已下载 ' + mb(offset) + ' / ' + mb(total) + ' MB（' + percent + '% · 支持断点续传）';
    renderPrepareList(context + 'ProgressList', context === 'vendor'
        ? [{name: '下载 vendor 包', status: 'running', message: message},
           {name: '解压部署 vendor', status: 'pending'}]
        : [{name: '获取最新版本', status: 'success'},
           {name: '下载程序包', status: 'running', message: message},
           {name: '解压部署程序包', status: 'pending'}]);
}

/**
 * 分片下载主循环（async/await 扁平结构，与后台附件上传的分片重试同风格）：
 * 单片失败自动重试（退避），断点失配（远端包变更被清零）时自动从头重来，
 * 重试始终以服务端返回的实际断点位置继续。
 *
 * 不用 Promise 递归链：每片嵌套一层 then/catch 后，末次失败会穿透所有层
 * 逐层拼接错误文案并放大重试次数，while 循环则每轮独立捕获、线性计数。
 */
async function downloadChunksLoop(context, version, total, offset, chunkSize) {
    var retry = 0;
    var delay = 1000;
    var busyWait = 0;

    while (true) {
        if (offset >= total) {
            // 断点已在末尾（如收尾曾被中断）：显式触发校验落位
            return postAction('finish_download', {context: context, version: version || '', total: total});
        }
        try {
            var r = await postAction('download_chunk', {
                context: context, version: version || '',
                offset: offset, length: Math.min(chunkSize, total - offset), total: total
            });
            if (!r.success) {
                if (r.resync) {
                    offset = 0;
                    retry = 0;
                    delay = 1000;
                    renderChunkProgress(context, offset, total);
                    continue;
                }
                if (r.busy) {
                    // 服务端有另一分片请求正在写入（多为刷新页面前旧请求的尾巴）：
                    // 以服务端返回的最新断点前进，固定间隔等待，不消耗重试配额；
                    // 旧请求单片最长 60s，等待上限 40 次（80s）后按失败提示断点续传
                    if (typeof r.downloaded === 'number' && isFinite(r.downloaded) && r.downloaded > offset) {
                        offset = r.downloaded;
                        renderChunkProgress(context, offset, total);
                    }
                    busyWait++;
                    if (busyWait > 40) {
                        throw new Error('另一分片请求长时间未结束，请稍后重试（将从断点继续）');
                    }
                    await sleep(2000);
                    continue;
                }
                // 网络中断留下的部分数据已落盘：以服务端返回的实际断点继续，不浪费已下载字节
                if (typeof r.downloaded === 'number' && isFinite(r.downloaded) && r.downloaded > offset) {
                    offset = r.downloaded;
                }
                var err = new Error(r.message || '分片下载失败');
                if (r.http_code === 429) err.retryDelay = 5000;
                throw err;
            }
            busyWait = 0;
            if (r.finished) {
                // 最后一片的服务端自动收尾响应：文件已校验落位（响应无 downloaded），
                // 直接完成循环。若此处当无效响应重试，会因 .tmp 已 rename 消失被判
                // 断点失配而清零全量重下（实测「快完成又从 0」的根因）。
                // 进度条同步到 100%「下载完成」，随后主流程转入解压部署提示
                renderChunkProgress(context, total, total);
                return r;
            }
            if (typeof r.downloaded !== 'number' || !isFinite(r.downloaded)) {
                throw new Error('服务端返回的分片位置无效');
            }
            offset = r.downloaded;
            retry = 0;
            delay = 1000;
            renderChunkProgress(context, offset, total);
        } catch (err) {
            retry++;
            if (retry > CHUNK_DL_MAX_RETRY) {
                var percent = total > 0 ? Math.floor(offset / total * 100) : 0;
                throw new Error((err && err.message ? err.message : '下载失败')
                    + '；已下载 ' + percent + '%，点击重试将从断点继续');
            }
            var wait = (err && err.retryDelay) ? err.retryDelay * retry : delay;
            await sleep(wait);
            delay *= 2;
        }
    }
}

/**
 * 分片下载整个 ZIP（断点续传通道入口），返回：
 *   {success:true, reused:true}  本地已有完整包，直接复用
 *   {fallback:true}              下载服务器不支持 Range，调用方回退整体下载通道
 *   {success:true, finished...}  分片下载完成（服务端已校验落位）
 *
 * 服务端响应字段统一做数字归一与兜底：字段异常时按 0 / 默认值处理并显式报错，
 * 不允许 undefined 进入算术产生 NaN 污染整个循环。
 */
function chunkedDownloadZip(context, version) {
    return postAction('prepare_download', {context: context, version: version || ''})
    .then(function(p) {
        if (!p.success) throw new Error(p.message || '初始化下载失败');
        if (p.ready) return {success: true, reused: true, message: p.message};
        if (!p.range) return {fallback: true};

        var total = Number(p.total);
        if (!isFinite(total) || total <= 0) throw new Error('无法获取远端文件大小，请重试');
        var chunkSize = Number(p.chunk_size);
        if (!isFinite(chunkSize) || chunkSize <= 0 || chunkSize > 8 * 1048576) chunkSize = 2 * 1048576;
        var downloaded = Number(p.downloaded);
        if (!isFinite(downloaded) || downloaded < 0) downloaded = 0;
        var offset = Math.min(downloaded, total);

        // 刷新页面重新进入步骤时：立即渲染断点进度，再从断点字节继续
        renderChunkProgress(context, offset, total);
        return downloadChunksLoop(context, version, total, offset, chunkSize);
    });
}
</script>
</body>
</html>
