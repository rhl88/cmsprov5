<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');

if (version_compare(PHP_VERSION, '8.3.0', '<')) {
    header('HTTP/1.1 500 Internal Server Error');
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>PHP 版本过低</title></head><body style="display:flex;justify-content:center;align-items:center;height:100vh;margin:0;font-family:sans-serif;background:#f5f5f5"><div style="text-align:center;padding:40px;background:#fff;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,0.1)"><h1 style="color:#F53F3F">PHP 版本过低</h1><p>CmsPro 需要 PHP 8.3.0 或更高版本，当前版本：<strong>' . PHP_VERSION . '</strong></p></div></body></html>';
    exit;
}

// 安装器页面内嵌在线检测脚本，禁止浏览器/代理缓存，避免更新后仍执行旧版检测逻辑
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

/**
 * 系统预装应用清单：随系统安装后自动安装并启用，同时标记为系统应用（不可卸载）。
 *
 * 分片执行模式下每个应用独占一个安装步骤，避免单请求耗时过长。
 *
 * 仅版本管理（versionmgr）为系统必需；其余预装应用由专版安装包内的
 * storage/installer/edition.json 决定（见 editionPreinstallApps），清单已由
 * 打包端按 manifest 依赖拓扑排序，依赖应用排在被依赖应用之后。
 * 标准安装包无此文件时只装版本管理。
 *
 * @return string[] 应用 ID 列表，顺序即安装顺序
 */
function systemApps(): array
{
    return array_values(array_unique(array_merge(
        ['versionmgr'],
        editionPreinstallApps()
    )));
}

/**
 * 专版预装应用清单：读取打包时写入的 storage/installer/edition.json。
 *
 * 标准安装包不含此文件，返回空数组即沿用默认系统应用清单；
 * 文件缺失、格式非法或应用 ID 不合法时同样回退为空，保证标准流程不受影响。
 *
 * @return string[]
 */
function editionPreinstallApps(): array
{
    return editionAppIds('preinstall');
}

/**
 * 专版桌面快捷方式应用清单：读取 edition.json 的 desktop 字段（预装子集）。
 *
 * 安装完成后由 WebOS 工作区为管理员创建对应桌面图标；无 WebOS 时该步骤自动跳过。
 *
 * @return string[]
 */
function editionDesktopApps(): array
{
    return editionAppIds('desktop');
}

/**
 * 读取专版清单（storage/installer/edition.json）中指定字段的应用 ID 列表。
 *
 * 文件缺失、格式非法或应用 ID 不合法时返回空数组，保证标准流程不受影响。
 *
 * @return string[]
 */
function editionAppIds(string $key): array
{
    $file = STORAGE_PATH . '/installer/edition.json';
    if (! is_file($file)) {
        return [];
    }

    $data = json_decode((string) file_get_contents($file), true);
    $ids = is_array($data) && isset($data[$key]) && is_array($data[$key]) ? $data[$key] : [];

    $result = [];
    foreach ($ids as $id) {
        if (is_string($id) && preg_match('/^[a-z0-9][a-z0-9._-]*$/', $id) && ! in_array($id, $result, true)) {
            $result[] = $id;
        }
    }

    return $result;
}

/**
 * 系统数据填充 Seeder 清单：顺序必须与 database/seeders/DatabaseSeeder.php 一致。
 *
 * 存在数据依赖：AdminUserSeeder 依赖角色记录，ConfigItemSeeder 依赖配置分组，
 * 调整顺序前须同步确认 DatabaseSeeder::run()。
 *
 * @return array<int, array{0: string, 1: string}> [[中文步骤名, Seeder 类名], ...]
 */
function systemSeeders(): array
{
    return [
        ['角色', 'AdminRoleSeeder'],
        ['权限', 'AdminPermissionSeeder'],
        ['终端菜单', 'AdminMenuTerminalSeeder'],
        ['后台菜单', 'AdminMenuSeeder'],
        ['管理员', 'AdminUserSeeder'],
        ['用户组', 'UserGroupSeeder'],
        ['配置分组', 'ConfigGroupSeeder'],
        ['配置项', 'ConfigItemSeeder'],
        ['内容模型', 'ContentSeeder'],
        ['内容标签', 'ContentTagSeeder'],
    ];
}

/**
 * 安装步骤计划表：步骤名与处理函数的唯一来源。
 *
 * 每行结构为 [步骤名, 处理函数, 附加参数（可选）]，索引即分片执行的步骤号。
 * TOTAL_INSTALL_STEPS 由本表推导，前端步骤名也由本表注入，增删步骤只需改这里，
 * 不必再同步修改任何硬编码的步骤序号。
 *
 * 处理函数统一接收安装配置作为第一个参数（无参函数亦可直接传入，PHP 会忽略多余实参），
 * 返回 void 表示成功，返回 ['status' => ..., 'message' => ...] 表示自定义结果。
 *
 * @return array<int, array{0: string, 1: callable-string, 2?: string}>
 */
function installPlan(): array
{
    $plan = [
        ['生成 .env 配置文件', 'stepGenerateEnv'],
        ['生成 APP_KEY', 'stepGenerateAppKey'],
        ['生成站点识别码', 'stepGenerateSiteKey'],
        ['测试数据库连接', 'stepTestDatabase'],
        ['初始化数据库表结构', 'stepImportSchema'],
    ];

    // 数据填充按 Seeder 逐个成步：整包 db:seed 在低配主机上可能超过网关/进程超时
    // 被掐断而返回 HTTP 500，拆成单 Seeder 后每个请求只做一件小事，失败也能精确定位。
    foreach (systemSeeders() as [$label, $seeder]) {
        $plan[] = ['填充数据 · ' . $label, 'stepSeedDatabase', $seeder];
    }

    $plan[] = ['同步数据库结构', 'stepRunMigrations'];

    // 每个系统应用独占一步，避免单请求耗时过长（cmspro.aidev 约需 50 秒）
    foreach (systemApps() as $appId) {
        $plan[] = ['安装应用 ' . $appId, 'stepInstallSystemApp', $appId];
    }

    // 「生成安装锁」必须排在最后一步：写锁之后，本脚本顶层的 lock 检查会拦截一切
    // 后续请求并返回 403。若其后还有步骤，该步骤的请求将永远无法进入 POST 处理器，
    // 前端只会看到一个与真实原因无关的「HTTP 403」而误判为安装中断。
    return array_merge($plan, [
        ['标记系统应用', 'stepMarkSystemApps'],
        ['初始化终端菜单', 'stepInitTerminalMenus'],
        ['创建管理员账号', 'stepCreateAdmin'],
        ['开启 WebOS 后台首页直达', 'stepEnableWebosAdminHome'],
        ['创建桌面快捷方式', 'stepCreateDesktopShortcuts'],
        ['上报站点到应用市场', 'stepReportSite'],
        ['生成根目录入口', 'stepGenerateRootEntry'],
        ['生成安装锁', 'stepWriteInstallLock'],
    ]);
}

/**
 * 安装步骤名称清单（0-based 索引即分片执行的步骤号）。
 *
 * @return string[]
 */
function installStepNames(): array
{
    return array_map(static fn(array $item) => $item[0], installPlan());
}

define('ROOT_PATH', dirname(__DIR__));
define('PUBLIC_PATH', __DIR__);
define('STORAGE_PATH', ROOT_PATH . '/storage');
define('ARTISAN_PATH', ROOT_PATH . '/artisan');
define('LOCK_FILE', STORAGE_PATH . '/installed.lock');
define('LOG_PATH', STORAGE_PATH . '/logs');
define('PROGRESS_FILE', STORAGE_PATH . '/install_progress.json');
// 安装总步骤数，由 installStepNames() 推导，避免与实际步骤数量不一致
define('TOTAL_INSTALL_STEPS', count(installStepNames()));
// Composer 依赖在线获取：与 setup.php 使用同一缓存路径，两个安装器可互相复用已下载的包
define('VENDOR_ZIP_FILE', STORAGE_PATH . '/installer/vendor.zip');
// 依赖包下载地址兜底值：优先查询版本服务接口动态解析（resolveVendorZipUrl），接口不可用时回退此静态地址
define('VENDOR_ZIP_URL_FALLBACK', 'http://www.cmspro.cn/uploads/vendor.zip');
// 兼容旧引用（日志/模板/旧断点文件），实际下载不再直接使用该常量
define('VENDOR_ZIP_URL', VENDOR_ZIP_URL_FALLBACK);
// 版本服务接口中的依赖包标识（install.php 与 setup.php 共用）
define('VENDOR_PACKAGE_KEY', 'composer-vendor');
// 依赖包地址解析缓存（1 小时有效）：分片下载由多个请求组成，避免每个分片都查一次接口，也避免地址中途变化导致断点指纹错乱
define('VENDOR_SOURCE_CACHE_FILE', STORAGE_PATH . '/installer/vendor_source.json');
// 分片下载断点指纹文件（记录远端包 total/ETag/Last-Modified，与 setup.php 同名可互相续传）
define('VENDOR_ZIP_META_FILE', STORAGE_PATH . '/installer/vendor_download_meta.json');
// 依赖部署独立进度文件（与安装进度 install_progress.json 互不干扰）
define('VENDOR_PROGRESS_FILE', STORAGE_PATH . '/installer/vendor_progress.json');
// 应用市场服务端地址，用于安装成功后自动上报站点
// 注意：旧域名 v5.cmspro.cn 已 308 永久重定向到 www.cmspro.cn，此处必须填写重定向后的最终地址
define('MARKET_API_URL', 'https://www.cmspro.cn');

if (!is_dir(LOG_PATH)) {
    mkdir(LOG_PATH, 0755, true);
}

if (file_exists(LOCK_FILE)) {
    header('HTTP/1.1 403 Forbidden');
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>系统已安装</title></head><body style="display:flex;justify-content:center;align-items:center;height:100vh;margin:0;font-family:sans-serif;background:#f5f5f5"><div style="text-align:center;padding:40px;background:#fff;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,0.1)"><h1 style="color:#165DFF">系统已安装</h1><p>CmsPro 系统已经安装完成，如需重新安装，请删除 <code>storage/installed.lock</code> 文件后重试。</p></div></body></html>';
    exit;
}

function log_message(string $message, string $level = 'info'): void
{
    $timestamp = date('Y-m-d H:i:s');
    $entry = "[{$timestamp}] [{$level}] {$message}\n";
    // 只保留按日滚动的这份：storage/logs/install_YYYY-MM-DD.log，与 setup.php 的 setup_*.log 同口径。
    // 早期版本还双写 public/install_debug.log —— public 目录可被 Web 直接访问，安装日志含数据库
    // 主机、库名、管理员账号等敏感信息，且每次运行生成两份内容完全相同的文件，故移除。
    file_put_contents(LOG_PATH . '/install_' . date('Y-m-d') . '.log', $entry, FILE_APPEND | LOCK_EX);
}

/**
 * 归类 POST 请求的 action：键名即 action 名，清单集中一处维护。
 *
 * 早期用嵌套三元逐个 isset 判断，后续新增的接口（依赖包分片下载、伪静态探测、
 * 证书下载等 12 个）没同步进判断链，日志里大量 action=unknown 实际都是已知请求。
 * 改为清单匹配后，新增分支只需在这里补一个键名，不会再退化成 unknown。
 *
 * @param array $post $_POST
 * @return string 命中的 action 键名；整表提交返回 install_form；未匹配返回 unknown
 */
function detectPostAction(array $post): string
{
    static $knownActions = [
        'run_install_step',
        'test_db',
        'test_redis',
        'env_check',
        'check_db_data',
        'generate_htaccess',
        'rewrite_check_pass',
        'rewrite_check_fail',
        'probe404',
        'prepare_vendor_download',
        'download_vendor_chunk',
        'finish_vendor_download',
        'download_vendor',
        'extract_vendor',
        'vendor_status',
        'get_vendor_progress',
        'download_ca_cert',
    ];

    foreach ($knownActions as $action) {
        if (isset($post[$action])) {
            return $action;
        }
    }

    // 第 4 步整表提交：不带独立 action 键，靠配置字段判定
    if (isset($post['admin_username'], $post['db_host'])) {
        return 'install_form';
    }

    return 'unknown';
}

/**
 * 写入安装进度到 JSON 文件。
 *
 * 分片执行模式下前端进度直接取自每步响应，本文件仅用于运维诊断：
 * 请求异常中断时可据此确认服务端实际执行到哪一步。
 *
 * @param array $steps     步骤列表 [[name, status, message?], ...]
 * @param int   $current   当前步骤索引（0-based）
 * @param bool  $done      安装是否完成
 * @param bool  $success   安装是否成功
 */
function writeProgress(array $steps, int $current, bool $done = false, bool $success = false): void
{
    $data = [
        'steps' => $steps,
        'current' => $current,
        'total' => TOTAL_INSTALL_STEPS,
        'done' => $done,
        'success' => $success,
        'timestamp' => time(),
    ];
    file_put_contents(PROGRESS_FILE, json_encode($data, JSON_UNESCAPED_UNICODE), LOCK_EX);
}

/**
 * 清理进度文件。
 */
function clearProgress(): void
{
    if (file_exists(PROGRESS_FILE)) {
        unlink(PROGRESS_FILE);
    }
}

// ==================== Composer 依赖在线获取（与 setup.php 同源逻辑，保持本文件可独立部署） ====================

/**
 * 写入依赖部署进度（下载期间供前端轮询展示实时大小）。
 *
 * @param array  $steps 步骤列表 [[name, status, message?], ...]
 * @param string $done  完成标记：'' 未完成 / 'success' / 'failed'
 */
function writeVendorProgress(array $steps, string $done = ''): void
{
    $dir = dirname(VENDOR_PROGRESS_FILE);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $data = ['steps' => $steps, 'done' => $done, 'timestamp' => time()];
    @file_put_contents(VENDOR_PROGRESS_FILE, json_encode($data, JSON_UNESCAPED_UNICODE), LOCK_EX);
}

/**
 * 读取依赖部署进度，文件不存在或已过期（600 秒）返回 null。
 */
function readVendorProgress(): ?array
{
    if (!file_exists(VENDOR_PROGRESS_FILE)) {
        return null;
    }
    $data = json_decode((string) file_get_contents(VENDOR_PROGRESS_FILE), true);
    if (!is_array($data) || time() - ($data['timestamp'] ?? 0) > 600) {
        return null;
    }
    return $data;
}

/**
 * 标记依赖下载失败：进度列表首项置为 error 并写入完成标记，前端据此停止轮询。
 *
 * @return array{success: false, message: string}
 */
function vendorDownloadFailed(array $steps, string $message): array
{
    $steps[0]['status'] = 'error';
    $steps[0]['message'] = $message;
    writeVendorProgress($steps, 'failed');
    log_message('Composer 依赖包下载失败：' . $message, 'error');
    return ['success' => false, 'message' => '下载失败：' . $message];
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
 * 普通文件。检测到反斜杠条目时改为逐条目归一化解压。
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
 * cURL 流式下载到文件，每 1MB 更新一次进度供前端轮询。
 *
 * @param array $steps 进度步骤数组（引用写入）
 * @return array{success: bool, message?: string}
 */
function downloadFileWithCurl(string $url, string $tmpFile, array &$steps): array
{
    $fp = @fopen($tmpFile, 'wb');
    if (!$fp) {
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
        CURLOPT_XFERINFOFUNCTION => function ($ch, $dlTotal, $dlNow) use (&$steps, &$lastWriteBytes) {
            if ($dlNow - $lastWriteBytes >= 1048576 || ($dlTotal > 0 && $dlNow >= $dlTotal)) {
                $lastWriteBytes = $dlNow;
                // 供前端轮询时在按钮上实时显示下载百分比（回退整体下载通道）
                $steps[0]['percent'] = $dlTotal > 0 ? (int) floor($dlNow / $dlTotal * 100) : 0;
                $steps[0]['message'] = sprintf('已下载 %.1f MB%s', $dlNow / 1048576, $dlTotal > 0 ? sprintf(' / %.1f MB', $dlTotal / 1048576) : '');
                writeVendorProgress($steps);
            }
            return 0;
        },
    ]);
    $execOk = curl_exec($ch);
    $httpCode = intval(curl_getinfo($ch, CURLINFO_RESPONSE_CODE));
    $error = '';
    if (!$execOk) {
        $error = 'cURL 错误：' . curl_error($ch) . '（#' . curl_errno($ch) . '）';
    } elseif ($httpCode !== 200) {
        $error = '服务器返回 HTTP ' . $httpCode;
    }
    curl_close($ch);
    fclose($fp);

    return $error === '' ? ['success' => true] : ['success' => false, 'message' => $error];
}

/**
 * cURL 不可用时退化为 file_get_contents 下载（需 allow_url_fopen）。
 *
 * @return array{success: bool, message?: string}
 */
function downloadFileWithStream(string $url, string $tmpFile): array
{
    $context = stream_context_create([
        'http' => ['method' => 'GET', 'timeout' => 1800, 'follow_location' => 1, 'ignore_errors' => true],
        'ssl' => ['verify_peer' => false, 'verify_peer_name' => false],
    ]);
    $body = @file_get_contents($url, false, $context);
    if ($body === false) {
        return ['success' => false, 'message' => 'cURL 不可用且 file_get_contents 失败（请检查 allow_url_fopen 与 disable_functions 配置）'];
    }
    if (@file_put_contents($tmpFile, $body) === false) {
        return ['success' => false, 'message' => '无法写入临时文件，请检查 storage/ 目录写入权限'];
    }
    return ['success' => true];
}

/**
 * 校验下载产物：错误响应常为 JSON/HTML 文本，需识别并给出可定位的提示。
 *
 * @return string 校验通过返回空串，否则返回错误描述
 */
function verifyZipPayload(string $tmpFile): string
{
    $headTrim = ltrim((string) @file_get_contents($tmpFile, false, null, 0, 512));
    if ($headTrim !== '' && ($headTrim[0] === '{' || $headTrim[0] === '<')) {
        $json = json_decode($headTrim, true);
        return isset($json['message']) || isset($json['msg'])
            ? '服务器返回错误：' . ($json['message'] ?? $json['msg'])
            : '下载地址返回的不是有效的 ZIP 文件（请检查地址是否正确）';
    }
    return isZipFileValid($tmpFile) ? '' : '下载的文件不是有效的 ZIP 包';
}

// ==================== Range 分片下载（断点续传） ====================
//
// 整体下载是单次长 HTTP 请求，php-fpm / nginx / 主机面板的请求超时都会中途掐断，
// 且失败后从头重下。分片下载由前端循环驱动单片 Range 短请求，任意环节超时只损失
// 当前分片，重试从断点字节继续，已下载内容始终有效（与 setup.php 通道一致）。

/**
 * 按 PHP 环境智能决定分片大小：默认 2MB，执行时间受限时降为 1MB。
 */
function calcVendorChunkSize(): int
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
 * 查询版本服务依赖包接口，解析 vendor.zip 的首选与回退下载地址。
 *
 * - preferred：接口 download_url（对象存储/CDN，服务端按「下载优先 CDN」302 跳转）
 * - fallback：接口 fallback_url（版本服务本站本地流，支持 Range 续传）
 * - 接口不可达、依赖包未发布或字段缺失时，两者都回退 VENDOR_ZIP_URL_FALLBACK
 *
 * 结果写入 storage/installer/vendor_source.json（1 小时有效）：分片下载的
 * 初始探测与后续每个分片请求是独立的 PHP 请求，必须共享同一个地址，
 * 否则地址抖动会让断点指纹失效、拼接出损坏包。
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
    $endpoint = rtrim(MARKET_API_URL, '/') . '/api/versionsvr/dependencies';
    $json = vendorHttpGetJson($endpoint);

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
        return rtrim(MARKET_API_URL, '/') . $url;
    }

    return $url;
}

/**
 * GET 一个 JSON 接口（依赖包地址解析专用）：短超时、失败静默返回 null，不影响安装流程。
 */
function vendorHttpGetJson(string $url): ?array
{
    if (function_exists('curl_init') && function_exists('curl_exec')) {
        $ch = curl_init($url);
        if ($ch === false) {
            return null;
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        if (!is_string($body) || $code !== 200) {
            return null;
        }
        $data = json_decode($body, true);

        return is_array($data) ? $data : null;
    }

    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => 8,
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
 * 探测远端 ZIP 元信息：总大小、是否支持 Range、断点指纹。
 *
 * 用 GET Range: bytes=0-0 而非 HEAD 探测：部分网关对 HEAD 忽略 Range 头返回 200
 * 全量头，会造成「支持断点续传」的误判；GET 请求的 206 才是真实结论。
 *
 * @return array{success: bool, range?: bool, total?: int, fingerprint?: string, message?: string}
 */
function remoteVendorZipMeta(string $url): array
{
    $ch = curl_init($url);
    if ($ch === false) {
        return ['success' => false, 'message' => '无法初始化 cURL'];
    }
    curl_setopt_array($ch, [
        CURLOPT_HTTPHEADER => ['Range: bytes=0-0'],
        CURLOPT_HEADER => true,
        CURLOPT_RETURNTRANSFER => true,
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

    // 206 = 支持 Range 断点续传；200 = 不支持（前端回退整体下载，无断点能力）
    $rangeSupported = $httpCode === 206;
    $total = 0;
    if ($rangeSupported && isset($headers['content-range'])) {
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
 * 解析分片下载续传状态：以断点指纹判断本地 .tmp 是否可信。
 *
 * 无有效指纹、指纹不匹配（远端包已更新）、本地大小超出远端总大小时清零重下，
 * 其余情况从本地实际大小续传。校验后无条件写入最新指纹记录供下次比对。
 *
 * @return array{downloaded: int, cleared: bool}
 */
function resolveVendorResumeState(array $meta): array
{
    $tmpFile = VENDOR_ZIP_FILE . '.tmp';
    clearstatcache(true, $tmpFile);
    $localSize = is_file($tmpFile) ? (int) filesize($tmpFile) : 0;
    $oldMeta = is_file(VENDOR_ZIP_META_FILE) ? json_decode((string) file_get_contents(VENDOR_ZIP_META_FILE), true) : null;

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

    $dir = dirname(VENDOR_ZIP_META_FILE);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    @file_put_contents(VENDOR_ZIP_META_FILE, json_encode(['fingerprint' => $fingerprint, 'total' => $total]), LOCK_EX);

    return ['downloaded' => min($localSize, $total), 'cleared' => $cleared];
}

/**
 * 下载单个 Range 分片并流式追加写入本地 .tmp 文件。
 *
 * 本地 .tmp 恒为「已收到的有效 206 数据」的连续前缀：非 206 响应体一律回滚到
 * 本片起点，网络中断留下的部分字节仍有效，因此断点可直接以本地实际大小继续。
 *
 * @return array{success: bool, downloaded?: int, total?: int, resync?: bool, busy?: bool, http_code?: int, message?: string}
 */
function downloadVendorRangeChunk(string $url, string $tmpFile, int $offset, int $length, int $total): array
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

    $dir = dirname($tmpFile);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }

    $fp = @fopen($tmpFile, 'ab');
    if (!$fp) {
        return ['success' => false, 'downloaded' => $offset,
            'message' => '无法写入临时文件，请检查 storage/ 目录写入权限'];
    }

    // 并发互斥：刷新页面后旧页面的分片请求可能仍在写盘，两路同时追加会交错损坏数据
    if (!flock($fp, LOCK_EX | LOCK_NB)) {
        fclose($fp);
        clearstatcache(true, $tmpFile);
        return ['success' => false, 'busy' => true,
            'downloaded' => is_file($tmpFile) ? (int) filesize($tmpFile) : 0,
            'message' => '检测到另一分片请求正在写入，自动等待其完成后继续'];
    }

    $expected = min($length, $total - $offset);
    $received = 0;
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_HTTPHEADER => ['Range: bytes=' . $offset . '-' . ($offset + $length - 1)],
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_WRITEFUNCTION => function ($ch, $data) use ($fp, &$received) {
            $len = strlen($data);
            if (fwrite($fp, $data) !== $len) {
                return -1;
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
        return ['success' => false, 'downloaded' => $offset + $received, 'message' => $errMessage];
    }
    if ($received !== $expected) {
        return ['success' => false, 'downloaded' => $offset + $received,
            'message' => '分片数据不完整（收到 ' . $received . ' / 预期 ' . $expected . ' 字节）'];
    }

    return ['success' => true, 'downloaded' => $offset + $received, 'total' => $total];
}

/**
 * 分片下载收尾：校验大小与 ZIP 有效性后把 .tmp 落位为正式依赖包。
 *
 * 幂等：可重复调用；失败不删除 .tmp，保留断点供修复后继续。
 *
 * @return array{success: bool, finished?: bool, downloaded?: int, resync?: bool, size?: int, message?: string}
 */
function finishVendorChunkedDownload(int $total): array
{
    if (is_file(VENDOR_ZIP_FILE) && (int) filesize(VENDOR_ZIP_FILE) === $total && isZipFileValid(VENDOR_ZIP_FILE)) {
        return ['success' => true, 'finished' => true, 'downloaded' => $total,
            'size' => $total, 'message' => '下载完成'];
    }

    $tmpFile = VENDOR_ZIP_FILE . '.tmp';
    clearstatcache(true, $tmpFile);
    $size = is_file($tmpFile) ? (int) filesize($tmpFile) : 0;
    if ($size !== $total) {
        return ['success' => false, 'downloaded' => $size,
            'message' => '文件大小校验失败（本地 ' . $size . ' / 远端 ' . $total . ' 字节），将继续断点下载'];
    }

    // 与整体下载通道一致的双重校验：先看响应头残留（错误 JSON/HTML），再验 ZIP 一致性
    $headTrim = ltrim((string) @file_get_contents($tmpFile, false, null, 0, 512));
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

    if (!@rename($tmpFile, VENDOR_ZIP_FILE)) {
        return ['success' => false, 'downloaded' => $size,
            'message' => '文件落位失败，请检查目录写入权限'];
    }

    $steps = [
        ['name' => '下载依赖包', 'status' => 'success', 'message' => sprintf('下载完成（%.1f MB）', $total / 1048576)],
        ['name' => '解压部署 vendor', 'status' => 'pending'],
    ];
    writeVendorProgress($steps);
    log_message('Composer 依赖包分片下载完成：' . VENDOR_ZIP_FILE . '（' . $total . ' 字节，断点续传通道）');

    return ['success' => true, 'finished' => true, 'downloaded' => $total, 'size' => $total, 'message' => '下载完成'];
}

/**
 * 在线下载 Composer 依赖包到 storage/installer/vendor.zip（已缓存有效包则直接复用）。
 *
 * @return array{success: bool, message: string, size?: int, reused?: bool}
 */
function downloadVendorZip(string $url): array
{
    $steps = [
        ['name' => '下载依赖包', 'status' => 'running', 'message' => '正在连接服务器...'],
        ['name' => '解压部署 vendor', 'status' => 'pending'],
    ];

    $dir = dirname(VENDOR_ZIP_FILE);
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
        return ['success' => false, 'message' => '无法创建 storage/installer/ 目录，请检查写入权限'];
    }

    // 已有有效包则复用（含 setup.php 下载过的包）
    if (isZipFileValid(VENDOR_ZIP_FILE)) {
        $steps[0]['status'] = 'success';
        $steps[0]['message'] = sprintf('已缓存（%.1f MB），直接复用', filesize(VENDOR_ZIP_FILE) / 1048576);
        writeVendorProgress($steps);
        return ['success' => true, 'message' => '依赖包已缓存，无需重复下载', 'reused' => true];
    }
    if (file_exists(VENDOR_ZIP_FILE)) {
        @unlink(VENDOR_ZIP_FILE);
    }

    writeVendorProgress($steps);
    $tmpFile = VENDOR_ZIP_FILE . '.tmp';
    $result = (function_exists('curl_init') && function_exists('curl_exec'))
        ? downloadFileWithCurl($url, $tmpFile, $steps)
        : downloadFileWithStream($url, $tmpFile);
    if (!$result['success']) {
        @unlink($tmpFile);
        return vendorDownloadFailed($steps, $result['message'] ?? '未知错误');
    }

    $verifyError = verifyZipPayload($tmpFile);
    if ($verifyError !== '') {
        @unlink($tmpFile);
        return vendorDownloadFailed($steps, $verifyError);
    }

    if (!@rename($tmpFile, VENDOR_ZIP_FILE)) {
        @unlink($tmpFile);
        return vendorDownloadFailed($steps, '无法保存依赖包，请检查 storage/ 目录写入权限');
    }
    $size = filesize(VENDOR_ZIP_FILE);
    $steps[0]['status'] = 'success';
    $steps[0]['message'] = sprintf('下载完成（%.1f MB）', $size / 1048576);
    writeVendorProgress($steps);
    log_message('Composer 依赖包下载完成：' . VENDOR_ZIP_FILE . '（' . $size . ' 字节，来源 ' . $url . '）');

    return ['success' => true, 'message' => '依赖包下载完成', 'size' => $size];
}

/**
 * 探测依赖包结构：是否以 vendor/ 为顶层目录。
 *
 * @return bool|null true=含 vendor/ 顶层目录；false=顶层即 vendor 内容；null=结构异常（无 autoload.php）
 */
function detectVendorZipTopDir(string $zipFile): ?bool
{
    $zip = new \ZipArchive();
    if ($zip->open($zipFile) !== true) {
        return null;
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

    if ($hasVendorTop) {
        return true;
    }
    return $hasRootAutoload ? false : null;
}

/**
 * 解压依赖包并部署到站点根目录 vendor/（覆盖已有目录）。
 *
 * @param bool $hasVendorTop 包内是否含 vendor/ 顶层目录
 * @return bool 是否部署成功
 */
function deployVendorZip(bool $hasVendorTop, string $targetDir, string $tmpDir): bool
{
    $zip = new \ZipArchive();
    if ($zip->open(VENDOR_ZIP_FILE) !== true) {
        return false;
    }

    if (!$hasVendorTop) {
        // 包顶层即 vendor 内容：直接解压到目标目录
        if (!is_dir($targetDir) && !@mkdir($targetDir, 0755, true)) {
            $zip->close();
            return false;
        }
        $ok = extractZipNormalized($zip, $targetDir);
        $zip->close();
        return $ok;
    }

    // 包内含 vendor/ 顶层目录：先解压到临时目录，再整体移动覆盖
    if (is_dir($tmpDir)) {
        deleteDirectory($tmpDir);
    }
    $ok = extractZipNormalized($zip, $tmpDir);
    $zip->close();
    if (!$ok) {
        return false;
    }
    if (is_dir($targetDir)) {
        deleteDirectory($targetDir);
    }
    if (!moveDirectory($tmpDir . '/vendor', $targetDir)) {
        return false;
    }
    deleteDirectory($tmpDir);
    return true;
}

/**
 * 解压部署依赖包到站点根目录 vendor/，自适应两种包结构。
 *
 * @return array{success: bool, message: string}
 */
function extractVendorZip(): array
{
    if (!file_exists(VENDOR_ZIP_FILE)) {
        return ['success' => false, 'message' => '依赖包不存在，请先下载'];
    }
    if (!isZipFileValid(VENDOR_ZIP_FILE)) {
        return ['success' => false, 'message' => '依赖包已损坏，请删除 storage/installer/vendor.zip 后重新下载'];
    }

    $hasVendorTop = detectVendorZipTopDir(VENDOR_ZIP_FILE);
    if ($hasVendorTop === null) {
        return ['success' => false, 'message' => '依赖包结构异常：未找到 autoload.php，请确认打包方式'];
    }

    $targetDir = ROOT_PATH . '/vendor';
    $tmpDir = STORAGE_PATH . '/installer/vendor_extract';
    if (!deployVendorZip($hasVendorTop, $targetDir, $tmpDir)) {
        return ['success' => false, 'message' => '解压部署失败：请检查 storage/ 与站点根目录写入权限'];
    }
    if (!file_exists($targetDir . '/autoload.php')) {
        return ['success' => false, 'message' => 'vendor 部署不完整：缺少 autoload.php'];
    }

    $steps = [
        ['name' => '下载依赖包', 'status' => 'success', 'message' => sprintf('%.1f MB', filesize(VENDOR_ZIP_FILE) / 1048576)],
        ['name' => '解压部署 vendor', 'status' => 'success', 'message' => '已部署到站点根目录'],
    ];
    writeVendorProgress($steps, 'success');
    log_message('Composer 依赖部署完成：' . $targetDir);

    return ['success' => true, 'message' => 'Composer 依赖部署完成'];
}

/**
 * 判断路径是否在 open_basedir 允许范围内
 *
 * open_basedir 限制下访问受限路径会触发 PHP 告警并污染 JSON 响应，
 * 读写 php.ini 等站点外文件前需先预检。
 */
function pathWithinOpenBasedir(string $path): bool
{
    $openBasedir = ini_get('open_basedir');
    if ($openBasedir === '' || $openBasedir === false) {
        return true;
    }

    foreach (array_filter(explode(PATH_SEPARATOR, $openBasedir)) as $dir) {
        if (str_starts_with($path, rtrim($dir, '/\\') . DIRECTORY_SEPARATOR)) {
            return true;
        }
    }

    return false;
}

/**
 * 通过实际发起 HTTPS 请求验证当前环境 CA 证书可用性
 *
 * 直接验证「证书验证能力」本身，无需枚举各平台 CA 文件路径：
 * - 请求成功：当前环境具备可用 CA
 * - SSL/TLS 类错误：证书验证失败，缺少可用 CA（如 ini 未配置且系统无默认证书）
 * - 网络/DNS/超时类错误：无法判定 CA 状态，不应误报缺 CA
 *
 * @return array{state:string, detail:string}  state: ok | no_ca | network | no_curl
 */
function verifyHttpsCa(): array
{
    if (! function_exists('curl_init') || ! function_exists('curl_exec')) {
        return ['state' => 'no_curl', 'detail' => 'cURL 扩展不可用，无法发起 HTTPS 请求'];
    }

    $ch = curl_init(MARKET_API_URL);
    curl_setopt_array($ch, [
        CURLOPT_NOBODY         => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS      => 2,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT        => 5,
        CURLOPT_USERAGENT      => 'CmsPro-Installer CA Check',
    ]);
    curl_exec($ch);
    $errno = curl_errno($ch);
    $error = (string) curl_error($ch);
    curl_close($ch);

    if ($errno === 0) {
        return ['state' => 'ok', 'detail' => 'HTTPS 请求验证通过'];
    }

    // SSL/TLS 类错误码（cURL 标准值，用字面量规避不同 PHP 构建常量注册差异）：
    // 35 TLS 握手失败 / 51 远端证书校验失败 / 60 缺少本地 CA / 77 CA 文件读取失败 / 90 pinned key 不匹配
    // 以上错误 TCP 均已连通，仅证书验证失败 → 缺少可用 CA
    if (in_array($errno, [35, 51, 60, 77, 90], true)) {
        return ['state' => 'no_ca', 'detail' => $error];
    }

    return ['state' => 'network', 'detail' => $error];
}

// Apache/LiteSpeed 伪静态模板(与 setup.php 同款,CMSPro 标准 Apache 规则)。
// Apache 每次请求都会读取 .htaccess,写入后立即生效,无需重载 Web 服务。
define('HTACCESS_TEMPLATE', <<<'HTACCESS'
<IfModule mod_rewrite.c>
    RewriteEngine On

    # 保留 Authorization 头（部分 Apache + CGI 组合会丢弃）
    RewriteCond %{HTTP:Authorization} .
    RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]

    # 禁止访问隐藏文件（允许 .well-known）
    RewriteRule (^|/)\.well-known - [L]
    RewriteRule (^|/)\. - [F,L]

    # 上传目录禁止执行 PHP
    RewriteRule ^(public/)?[Uu]ploads/.*\.php$ - [F,L]

    # Laravel URL 重写（所有其余请求转发到 index.php）
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteRule ^ index.php [L,QSA]
</IfModule>

# --------------------------
# 静态资源长期缓存（30 天）
# --------------------------
<IfModule mod_expires.c>
    <FilesMatch "\.(js|css|png|jpg|jpeg|gif|ico|svg|woff|woff2|ttf|eot)$">
        ExpiresActive On
        ExpiresDefault "access plus 30 days"
    </FilesMatch>
</IfModule>

HTACCESS);

/**
 * 根目录 index.php 转发器模板（仅当运行目录为项目根时写入）。
 *
 * 背景：部分主机不允许把运行目录指向 public/，安装器需通过 /public/install.php 访问。
 * 安装完成后站点根目录缺少入口文件，访问根路径会 403 或目录列表；
 * 本转发器把根路径请求交给 public/index.php，未安装时引导回安装器。
 */
define('ROOT_INDEX_TEMPLATE', <<<'ROOT_INDEX'
<?php
/**
 * 站点根目录入口转发器（由安装程序自动生成，请勿手动修改）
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
 * 根目录 .htaccess 伪静态模板（Apache / LiteSpeed 生效，与 setup.php 同款）。
 *
 * 运行目录为项目根时，静态资源先映射到 public/ 下，映射不到的请求交 index.php，
 * 由 Laravel 路由判定。不下发 Options 指令：部分主机 AllowOverride 不含 Options，
 * 一旦下发会导致整站 500。
 */
define('ROOT_HTACCESS_TEMPLATE', <<<'HTACCESS'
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

// Web 服务类型识别(伪静态检测门槛与探测引导共用)
function webserverType(): string
{
    $software = trim((string) ($_SERVER['SERVER_SOFTWARE'] ?? ''));
    $lower = strtolower($software);
    if (str_contains($lower, 'litespeed')) {
        return 'litespeed';
    }
    if (str_contains($lower, 'apache')) {
        return 'apache';
    }
    if (str_contains($lower, 'nginx')) {
        return 'nginx';
    }
    if ($lower !== '' && (str_contains($lower, 'iis') || str_contains($lower, 'microsoft'))) {
        return 'iis';
    }
    return 'unknown';
}

/**
 * 路径相等比较：Windows 文件系统大小写不敏感，Linux 下严格比较。
 */
function isSamePath(string $a, string $b): bool
{
    return DIRECTORY_SEPARATOR === '\\' ? strcasecmp($a, $b) === 0 : $a === $b;
}

/**
 * 判断 $child 是否等于 $parent 或位于 $parent 之下。
 *
 * 末尾补目录分隔符再比较，避免 /www/html2 被误判为 /www/html 的子路径。
 */
function isPathUnder(string $child, string $parent): bool
{
    $length = strlen($parent);
    if ($length === 0 || !isSamePath(substr($child, 0, $length), $parent)) {
        return false;
    }
    $rest = substr($child, $length);

    return $rest === '' || $rest[0] === DIRECTORY_SEPARATOR || $rest[0] === '/';
}

/**
 * 判断运行目录相对项目的位置，决定是否需要生成根目录入口。
 *
 * @return string 'public'  运行目录已指向 public/，无需根入口；
 *                'root'    运行目录为项目根或其上层（安装器通过 /public/install.php 访问）；
 *                'unknown' DOCUMENT_ROOT 缺失或与项目路径无关（CLI 等）
 */
function detectRootScene(): string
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
 * 写入自动生成的文件（幂等）：内容一致跳过；已存在他人内容不覆盖；目录不可写返回失败。
 *
 * @return array{ok: bool, message: string} ok 为 false 仅表示写入失败
 */
function writeGeneratedFile(string $path, string $content, string $label): array
{
    if (is_file($path)) {
        if ((string) @file_get_contents($path) === $content) {
            return ['ok' => true, 'message' => '已存在且为最新'];
        }

        log_message("{$label} 已存在且非本模板内容，未覆盖：{$path}", 'warning');

        return ['ok' => true, 'message' => '已存在其他内容，未覆盖（需手动核对）'];
    }

    if (@file_put_contents($path, $content) === false) {
        log_message("{$label} 生成失败（目录不可写）：{$path}", 'error');

        return ['ok' => false, 'message' => '生成失败：目录不可写'];
    }

    log_message("{$label} 已生成：{$path}");

    return ['ok' => true, 'message' => '已生成'];
}

// 伪静态与 404 响应实测是否已通过(浏览器实测通过后由前端调用 action 写入标记)。
// Apache/LiteSpeed 自动读取程序包内置 public/.htaccess,伪静态开箱即用,恒为已通过。
function rewriteCheckPassed(): bool
{
    if (in_array(webserverType(), ['apache', 'litespeed'], true)) {
        return true;
    }

    return is_file(STORAGE_PATH . '/rewrite_check.pass');
}

function checkEnvironment()
{
    $errors = [];
    $warnings = [];
    $items = [];

    // Web 服务与 SQL 版本要求置于检测项最前，便于快速判断环境是否可用
    $serverSoftware = trim((string) ($_SERVER['SERVER_SOFTWARE'] ?? ''));
    $webserver = webserverType();

    $items[] = ['name' => 'Web 服务', 'require' => '—', 'current' => $serverSoftware !== '' ? $serverSoftware : '未识别', 'status' => $serverSoftware !== '' ? 'success' : 'warning'];

    // SQL 服务端版本需数据库账号才能连接获取，环境检测阶段仅展示要求，真实版本在安装配置的连接测试中检测
    $items[] = ['name' => 'SQL 版本', 'require' => 'MySQL ≥ 5.7.8 / MariaDB ≥ 10.3', 'current' => '配置数据库后自动检测', 'status' => 'success'];

    if (version_compare(PHP_VERSION, '8.3.0', '<')) {
        $errors[] = 'PHP 版本过低，需要 PHP 8.3.0 或更高版本（当前：' . PHP_VERSION . '）';
        $items[] = ['name' => 'PHP 版本', 'require' => '≥ 8.3.0', 'current' => PHP_VERSION, 'status' => 'error'];
    } else {
        $items[] = ['name' => 'PHP 版本', 'require' => '≥ 8.3.0', 'current' => PHP_VERSION, 'status' => 'success'];
    }

    $vendorAutoload = ROOT_PATH . '/vendor/autoload.php';
    if (!file_exists($vendorAutoload)) {
        $errors[] = 'Composer 依赖未安装，请在服务器上执行 composer install 后重新检测或点击右侧在线安装';
        $items[] = ['name' => 'Composer 依赖', 'require' => '已安装', 'current' => '未安装（请在服务器执行 composer install）', 'status' => 'error'];
    } else {
        $pailProvider = ROOT_PATH . '/vendor/laravel/pail/src/PailServiceProvider.php';
        if (!file_exists($pailProvider)) {
            $errors[] = '开发依赖不完整（Pail 缺失），请在服务器上执行 composer install 后重新检测';
            $items[] = ['name' => '开发依赖(Pail)', 'require' => '已安装', 'current' => '未安装（请在服务器执行 composer install）', 'status' => 'error'];
        } else {
            $items[] = ['name' => 'Composer 依赖', 'require' => '已安装', 'current' => '已安装', 'status' => 'success'];
        }
    }

    // 伪静态：Apache/LiteSpeed 自动读取程序包内置 public/.htaccess，开箱即用；
    // nginx/IIS/未知环境依赖站点级配置（面板伪静态），交由下一步浏览器在线实测。
    if ($webserver === 'apache' || $webserver === 'litespeed') {
        $items[] = ['name' => '伪静态', 'require' => '自动生效', 'current' => 'Apache/LiteSpeed 自动读取程序包内置 public/.htaccess，无需手动配置', 'status' => 'success'];
    } else {
        $items[] = ['name' => '伪静态', 'require' => '已生效', 'current' => '将在下一步「伪静态检测」中由浏览器在线实测', 'status' => 'warning'];
        if ($serverSoftware !== '') {
            $warnings[] = '伪静态与 404 响应展示将在下一步「伪静态检测」中由浏览器在线实测，实测通过后方可进入安装配置';
        }
    }

    $requiredExtensions = [
        'ctype' => 'Ctype 字符类型检测',
        'curl' => 'cURL HTTP 客户端',
        'fileinfo' => '文件信息检测',
        'filter' => '数据过滤',
        'gd' => 'GD 图像处理',
        'hash' => '哈希算法',
        'json' => 'JSON 解析',
        'mbstring' => '多字节字符串处理',
        'openssl' => 'OpenSSL 加密',
        'pdo' => 'PDO 数据库抽象层',
        'pdo_mysql' => 'PDO MySQL 驱动',
        'session' => 'Session 会话管理',
        'tokenizer' => 'PHP Tokenizer',
        'zip' => 'ZIP 压缩/解压',
    ];

    foreach ($requiredExtensions as $ext => $desc) {
        if (!extension_loaded($ext)) {
            $errors[] = "缺少必要扩展：{$ext}（{$desc}）";
            $items[] = ['name' => "扩展 {$ext}", 'require' => '已加载', 'current' => '未加载', 'status' => 'error'];
        } else {
            $items[] = ['name' => "扩展 {$ext}", 'require' => '已加载', 'current' => '已加载', 'status' => 'success'];
        }
    }

    // 可选扩展（缺失时警告，不阻断安装）
    $optionalExtensions = [
        'redis' => 'Redis 缓存驱动（推荐安装：可显著提升 Session/缓存/队列性能，未安装将自动降级为文件驱动）',
    ];

    foreach ($optionalExtensions as $ext => $desc) {
        if (!extension_loaded($ext)) {
            $warnings[] = "可选扩展未安装：{$ext}（{$desc}）";
            $items[] = ['name' => "扩展 {$ext}", 'require' => '建议安装', 'current' => '未安装', 'status' => 'warning'];
        } else {
            $items[] = ['name' => "扩展 {$ext}", 'require' => '建议安装', 'current' => '已安装', 'status' => 'success'];
        }
    }

    // 检测 Composer 运行必需的 PHP 函数
    $disabledFunctions = array_map('trim', explode(',', ini_get('disable_functions')));
    $disabledFunctions = array_filter($disabledFunctions);

    // 核心必用函数（缺失则 Composer/Laravel 无法运行）
    $criticalFunctions = [
        'getenv' => '环境变量读取（Composer/Laravel 必需）',
        'file_get_contents' => '文件读取（Composer 读写依赖文件）',
        'file_put_contents' => '文件写入（Composer 生成缓存/锁文件）',
        'fopen' => '文件打开（Composer 下载/读写包文件）',
        'fread' => '文件读取（Composer 读取流数据）',
        'fwrite' => '文件写入（Composer 写入流数据）',
        'mkdir' => '创建目录（Composer 解压依赖必备）',
        'rmdir' => '删除目录（Composer 清理缓存）',
        'unlink' => '删除文件（Composer 清理临时文件）',
        'rename' => '重命名文件（Composer 原子操作）',
        'json_decode' => 'JSON 解析（Composer 解析配置文件）',
        'json_encode' => 'JSON 生成（Composer 生成锁文件）',
        'stream_socket_client' => '网络连接（Composer 访问 Packagist 仓库）',
        'gzopen' => 'GZ 解压（Composer 解压压缩包）',
        'gzdecode' => 'GZ 解码（Composer 解压 .tar.gz）',
    ];

    foreach ($criticalFunctions as $func => $desc) {
        if (in_array($func, $disabledFunctions)) {
            $errors[] = "核心函数被禁用：{$func}（{$desc}），请在 php.ini 的 disable_functions 中移除";
            $items[] = ['name' => "函数 {$func}()", 'require' => '可用', 'current' => '已禁用（' . $desc . '）', 'status' => 'error'];
        } else {
            $items[] = ['name' => "函数 {$func}()", 'require' => '可用', 'current' => '可用', 'status' => 'success'];
        }
    }

    // 强烈建议可用的函数（缺失会警告/部分功能失效）
    $recommendedFunctions = [
        'putenv' => '环境变量写入（phpdotenv 适配器，禁用时自动跳过，不影响安装与运行）',
        'proc_open' => '进程调用（Composer 执行 git/hg/svn 拉取源码）',
        'popen' => '进程调用（Composer 备用进程通道）',
        'shell_exec' => 'Shell 执行（Composer 调用系统命令）',
        'exec' => '命令执行（Composer 执行外部程序）',
        'symlink' => '软链接（Laravel storage/public 链接）',
        'stat' => '文件状态（Composer 缓存校验）',
        'filemtime' => '修改时间（Composer 缓存判断）',
        'filesize' => '文件大小（Composer 包完整性检查）',
        'curl_exec' => 'cURL 请求（Composer 备用网络通道）',
        'tempnam' => '临时文件（Composer 缓存目录）',
        'sys_get_temp_dir' => '临时目录（Composer 缓存路径）',
        'hash' => '哈希计算（Composer 包完整性校验）',
        'md5_file' => 'MD5 校验（Composer 包文件校验）',
        'sha1_file' => 'SHA1 校验（Composer 包文件校验）',
        'fsockopen' => '网络连接（Composer 备用网络通道）',
        'parse_url' => 'URL 解析（Composer 仓库地址解析）',
        'basename' => '路径处理（Composer 文件路径解析）',
        'dirname' => '目录处理（Composer 路径解析）',
        'realpath' => '真实路径（Composer 路径规范化）',
        'Phar::mapPhar' => 'Phar 支持（Composer 本体为 phar 格式）',
    ];

    foreach ($recommendedFunctions as $func => $desc) {
        // Phar::mapPhar 是类方法，特殊处理
        if ($func === 'Phar::mapPhar') {
            $isDisabled = !class_exists('Phar') || !method_exists('Phar', 'mapPhar');
        } else {
            $isDisabled = in_array($func, $disabledFunctions);
        }
        if ($isDisabled) {
            $warnings[] = "建议函数不可用：{$func}（{$desc}），部分功能可能受限";
            $items[] = ['name' => "函数 {$func}()", 'require' => '可用', 'current' => '不可用（' . $desc . '）', 'status' => 'warning'];
        } else {
            $items[] = ['name' => "函数 {$func}()", 'require' => '可用', 'current' => '可用', 'status' => 'success'];
        }
    }

    // 检测 Composer 运行必需的 PHP 函数 --END

    // 检测 CA 证书：实际发起 HTTPS 请求验证（安装流程自身外呼已关闭验证，结果不阻断安装）
    $ca = verifyHttpsCa();
    if ($ca['state'] === 'ok') {
        $items[] = ['name' => 'CA 证书', 'require' => '建议配置', 'current' => '验证通过（HTTPS 请求正常）', 'status' => 'success'];
    } elseif ($ca['state'] === 'network') {
        $warnings[] = '无法连接 ' . MARKET_API_URL . '，CA 证书状态无法验证（网络不可达，不代表本机缺少 CA）';
        $items[] = ['name' => 'CA 证书', 'require' => '建议配置', 'current' => '无法验证（网络不可达）', 'status' => 'warning'];
    } elseif ($ca['state'] === 'no_curl') {
        $warnings[] = 'cURL 扩展不可用，无法验证 CA 证书状态';
        $items[] = ['name' => 'CA 证书', 'require' => '建议配置', 'current' => '无法验证（cURL 不可用）', 'status' => 'warning'];
    } else {
        $warnings[] = 'HTTPS 证书验证失败（' . $ca['detail'] . '），缺少可用 CA 证书，安装后系统外呼 HTTPS 请求将失败';
        $items[] = ['name' => 'CA 证书', 'require' => '建议配置', 'current' => 'HTTPS 证书验证失败', 'status' => 'warning'];
    }

    $writableDirs = [
        '项目根目录（.env 写入）' => ROOT_PATH,
        'storage/' => STORAGE_PATH,
        'bootstrap/cache/' => ROOT_PATH . '/bootstrap/cache',
    ];

    foreach ($writableDirs as $label => $dir) {
        if (!is_writable($dir)) {
            $errors[] = "目录不可写：{$label}";
            $items[] = ['name' => "目录权限 {$label}", 'require' => '可写', 'current' => '不可写', 'status' => 'error'];
        } else {
            $items[] = ['name' => "目录权限 {$label}", 'require' => '可写', 'current' => '可写', 'status' => 'success'];
        }
    }

    $envPath = ROOT_PATH . '/.env';
    if (file_exists($envPath)) {
        $warnings[] = '.env 文件已存在，安装将覆盖该文件';
        $items[] = ['name' => '.env 文件', 'require' => '不存在', 'current' => '已存在（将被覆盖）', 'status' => 'warning'];
    } else {
        $items[] = ['name' => '.env 文件', 'require' => '不存在', 'current' => '不存在', 'status' => 'success'];
    }

    // 检测包自动发现缓存（composer install 后应自动生成）
        $packagesCache = ROOT_PATH . '/bootstrap/cache/packages.php';
        if (!file_exists($packagesCache)) {
            $warnings[] = 'Laravel 包自动发现缓存缺失（bootstrap/cache/packages.php），请确认 composer install 已完整执行';
            $items[] = ['name' => '包自动发现缓存', 'require' => '存在', 'current' => '缺失', 'status' => 'warning'];
        } else {
            $items[] = ['name' => '包自动发现缓存', 'require' => '存在', 'current' => '存在', 'status' => 'success'];
        }

    return ['errors' => $errors, 'warnings' => $warnings, 'items' => $items, 'ca_state' => $ca['state'],
        'rewrite_probe' => [
            'webserver' => $webserver,
            'software' => $serverSoftware !== '' ? $serverSoftware : '未识别',
            'skip' => $webserver === 'apache' || $webserver === 'litespeed',
            // 随机路径：避免缓存/历史路由干扰，且只在「伪静态生效」时才会被转交给 PHP
            'probe_path' => 'cmspro-rewrite-probe-' . bin2hex(random_bytes(4)),
            'nginx_rule' => "location / {\n    try_files \$uri /index.php?\$query_string;\n}",
            'iis_hint' => 'IIS 请确认站点已部署 web.config 伪静态（程序包 Rewrite/web.config.txt），并检查其中的 httpErrors 配置——IIS 的 httpErrors errorMode 同样会把应用的 404 响应替换为服务器错误页',
        ],
    ];
}

/**
 * 解析数据库服务端版本，判断是否达到建议的最低版本。
 *
 * 安装器只做提示，不强制阻断。MySQL 5.7.8 起才支持 JSON 列，
 * 低于该版本时数据库结构初始化仍可能失败，仅建议用于体验测试。
 *
 * @param string $serverVersion PDO::ATTR_SERVER_VERSION 返回值
 * @return array{label: string, version: string, minimum: string, supported: bool}
 */
function databaseVersionInfo(string $serverVersion): array
{
    $isMariaDB = stripos($serverVersion, 'mariadb') !== false;
    // MariaDB 兼容握手可能带 5.5.5- 前缀，需要先去掉再取版本号
    $normalized = preg_replace('/^5\.5\.5-/', '', $serverVersion);
    if (preg_match('/\d+\.\d+\.\d+/', $normalized, $matches)) {
        $normalized = $matches[0];
    }

    return [
        'label' => $isMariaDB ? 'MariaDB' : 'MySQL',
        'version' => $normalized,
        'minimum' => $isMariaDB ? '10.3' : '5.7.8',
        'supported' => version_compare($normalized, $isMariaDB ? '10.3.0' : '5.7.8', '>='),
    ];
}

/**
 * 测试数据库连接，成功时一并返回服务端版本。
 *
 * @return array{ok: bool, version?: string, message?: string}
 */
function testDatabaseConnection(string $host, string $port, string $database, string $username, string $password)
{
    try {
        $dsn = "mysql:host={$host};port={$port};dbname={$database}";
        $pdo = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5,
        ]);
        $version = (string) $pdo->getAttribute(PDO::ATTR_SERVER_VERSION);
        $pdo = null;
        return ['ok' => true, 'version' => $version];
    } catch (PDOException $e) {
        return ['ok' => false, 'message' => $e->getMessage()];
    }
}

/**
 * 检查数据库是否已有数据（表或记录）
 * @return array{has_data: bool, tables: array<string,int>, table_count: int, total_rows: int}
 */
function checkDatabaseData(string $host, string $port, string $database, string $username, string $password)
{
    try {
        $dsn = "mysql:host={$host};port={$port};dbname={$database}";
        $pdo = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5,
        ]);

        // 获取所有用户创建的表（排除系统临时表）
        $stmt = $pdo->prepare(
            "SELECT TABLE_NAME, TABLE_ROWS FROM information_schema.TABLES "
            . "WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE' "
            . "ORDER BY TABLE_NAME"
        );
        $stmt->execute([$database]);
        $tables = [];
        $totalRows = 0;

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $tableName = $row['TABLE_NAME'];
            $rowCount = intval($row['TABLE_ROWS']);
            $tables[$tableName] = $rowCount;
            $totalRows += $rowCount;
        }

        $tableCount = count($tables);
        // 存在任何数据表即视为有数据（无论表中是否有记录）
        $hasData = $tableCount > 0;

        $pdo = null;

        return [
            'has_data' => $hasData,
            'tables' => $tables,
            'table_count' => $tableCount,
            'total_rows' => $totalRows,
        ];
    } catch (PDOException $e) {
        return [
            'has_data' => false,
            'tables' => [],
            'table_count' => 0,
            'total_rows' => 0,
            'error' => $e->getMessage(),
        ];
    }
}

function importSchemaSql(string $host, string $port, string $database, string $username, string $password, bool $cleanReinstall = false)
{
    $sqlFile = ROOT_PATH . '/public/install.sql';
    if (!file_exists($sqlFile)) {
        log_message('建表脚本文件不存在：' . $sqlFile, 'error');
        return ['success' => false, 'message' => '建表脚本文件不存在：install.sql'];
    }

    $sqlContent = file_get_contents($sqlFile);
    if ($sqlContent === false) {
        log_message('无法读取建表脚本文件', 'error');
        return ['success' => false, 'message' => '无法读取建表脚本文件'];
    }

    log_message('开始执行建表脚本，文件大小：' . strlen($sqlContent) . ' 字节');

    try {
        $dsn = "mysql:host={$host};port={$port};dbname={$database}";
        $pdo = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4",
        ]);
        log_message('PDO 连接数据库成功：' . $database);

        // 清空重装模式：先删除所有现有表
        if ($cleanReinstall) {
            log_message('清空重装模式：开始批量删除所有现有表');
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
            $stmt = $pdo->prepare(
                "SELECT TABLE_NAME FROM information_schema.TABLES "
                . "WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE'"
            );
            $stmt->execute([$database]);
            $tablesToDrop = $stmt->fetchAll(PDO::FETCH_COLUMN);
            if (!empty($tablesToDrop)) {
                // 批量删表优化：单条 DROP TABLE 一次删除所有表
                // 原逐张删除 33 张表耗时约 10 秒，合并后 < 0.5 秒
                $quoted = array_map(fn($t) => '`' . str_replace('`', '', $t) . '`', $tablesToDrop);
                $pdo->exec('DROP TABLE IF EXISTS ' . implode(',', $quoted));
                foreach ($tablesToDrop as $table) {
                    log_message("已删除表：{$table}");
                }
            }
            $droppedCount = count($tablesToDrop);
            log_message("清空重装完成：共删除 {$droppedCount} 张表");
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        }

        $sqlContent = str_replace(["\r\n", "\r"], "\n", $sqlContent);
        $parts = explode(";\n", $sqlContent);
        $total = 0;
        $executed = 0;
        $skipped = 0;

        foreach ($parts as $part) {
            $lines = explode("\n", $part);
            $sqlLines = [];
            foreach ($lines as $line) {
                $trimmed = trim($line);
                if ($trimmed === '' || preg_match('/^(--|\/\*)/', $trimmed)) {
                    continue;
                }
                $sqlLines[] = $trimmed;
            }
            $statement = implode(' ', $sqlLines);
            if (strlen($statement) < 10) {
                $skipped++;
                continue;
            }
            if (preg_match('/^(SET|USE)\s/i', $statement)) {
                try {
                    $pdo->exec($statement);
                    $skipped++;
                } catch (PDOException $ex) {
                    log_message("跳过 SET/USE 语句失败（可忽略）：" . substr($statement, 0, 80), 'warning');
                    $skipped++;
                }
                continue;
            }
            $total++;
            $preview = substr($statement, 0, 100);
            try {
                $pdo->exec($statement);
                $executed++;
                log_message("SQL[{$total}] OK: {$preview}...");
            } catch (PDOException $ex) {
                log_message("SQL[{$total}] FAIL: {$preview}... 错误：" . $ex->getMessage(), 'error');
                throw $ex;
            }
        }

        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        $pdo = null;

        log_message("建表脚本执行完成：共解析 {$total} 条有效SQL，全部成功，跳过 {$skipped} 条");
        return ['success' => true];
    } catch (PDOException $e) {
        log_message('建表脚本执行异常：' . $e->getMessage(), 'error');
        return ['success' => false, 'message' => $e->getMessage()];
    }
}

function generateEnvFile(array $config)
{
    $envPath = ROOT_PATH . '/.env.example';
    $content = '';

    if (file_exists($envPath)) {
        $content = file_get_contents($envPath);
    }

    // 根据用户选择决定是否使用 Redis 驱动
    $useRedis = !($config['skip_redis'] ?? false);
    $sessionDriver = $useRedis ? 'redis' : 'file';
    $cacheStore = $useRedis ? 'redis' : 'file';
    $queueConnection = $useRedis ? 'redis' : 'sync';

    // 仅对含特殊字符（空格、#、$、引号、反斜杠等）的值加双引号，
    // 常规值不加引号——避免部分 PHP 环境下带引号的 .env 值被原样读取导致配置不生效
    $envQuote = function ($value) {
        if ($value === '' || preg_match('/^[A-Za-z0-9_\-.\/@:]+$/', $value)) {
            return $value;
        }
        return '"' . addcslashes($value, '"\\$') . '"';
    };

    // 根据 APP_URL 提取域名，生成唯一的 Session Cookie 名称
    // 避免同一主域名的多站点（HTTP/HTTPS混合）之间 Cookie 冲突导致无法登录
    $appUrlHost = parse_url($config['app_url'], PHP_URL_HOST) ?: 'localhost';
    $cookieSuffix = str_replace(['.', '-'], '_', $appUrlHost);
    $sessionCookie = 'cmspro_session_' . $cookieSuffix;

    // 从 config/app.php 读取版本号，写入 .env 供 system_version() 辅助函数使用
    $appVersion = '5.0.1';
    $appConfigPath = ROOT_PATH . '/config/app.php';
    if (file_exists($appConfigPath)) {
        $appConfigContent = file_get_contents($appConfigPath);
        if (preg_match("/'version'\s*=>\s*(?:env\s*\(\s*'[^']+'\s*,\s*)?'([^']+)'(?:\s*\))?/", $appConfigContent, $m)) {
            $appVersion = $m[1];
        }
    }

    $replacements = [
        'APP_NAME' => $config['app_name'],
        'APP_ENV' => 'production',
        'APP_DEBUG' => 'false',
        'APP_URL' => $config['app_url'],
        'APP_VERSION' => $appVersion,
        'DB_CONNECTION' => 'mysql',
        'DB_HOST' => $config['db_host'],
        'DB_PORT' => $config['db_port'],
        'DB_DATABASE' => $config['db_database'],
        'DB_USERNAME' => $config['db_username'],
        'DB_PASSWORD' => $config['db_password'],
        'REDIS_HOST' => $config['redis_host'],
        'REDIS_PASSWORD' => $config['redis_password'] ?: 'null',
        'REDIS_PORT' => $config['redis_port'],
        'CACHE_STORE' => $cacheStore,
        'SESSION_DRIVER' => $sessionDriver,
        'SESSION_COOKIE' => $sessionCookie,
        'QUEUE_CONNECTION' => $queueConnection,
        'MAIL_MAILER' => 'log',
        'LOG_CHANNEL' => 'stack',
        'LOG_STACK' => 'daily',
        'LOG_LEVEL' => 'error',
    ];

    foreach ($replacements as $key => $value) {
        $content = preg_replace(
            "/^{$key}=.*/m",
            "{$key}=" . $envQuote($value),
            $content
        );
    }

    if (empty($content)) {
        // Redis 密码为空时写 null（不带引号），Laravel 会识别为 PHP null
        $redisPass = empty($config['redis_password']) ? 'null' : $envQuote($config['redis_password']);
        $content = "APP_NAME=" . $envQuote($config['app_name']) . "\n"
            . "APP_ENV=production\n"
            . "APP_KEY=\n"
            . "APP_DEBUG=false\n"
            . "APP_URL=" . $envQuote($config['app_url']) . "\n"
            . "APP_VERSION=" . $envQuote($appVersion) . "\n\n"
            . "APP_LOCALE=zh_CN\n"
            . "APP_FALLBACK_LOCALE=zh_CN\n"
            . "APP_MAINTENANCE_DRIVER=file\n\n"
            . "BCRYPT_ROUNDS=12\n\n"
            . "DB_CONNECTION=mysql\n"
            . "DB_HOST=" . $envQuote($config['db_host']) . "\n"
            . "DB_PORT=" . $envQuote($config['db_port']) . "\n"
            . "DB_DATABASE=" . $envQuote($config['db_database']) . "\n"
            . "DB_USERNAME=" . $envQuote($config['db_username']) . "\n"
            . "DB_PASSWORD=" . $envQuote($config['db_password']) . "\n\n"
            . "SESSION_DRIVER=" . $envQuote($sessionDriver) . "\n"
            . "SESSION_LIFETIME=120\n"
            . "SESSION_ENCRYPT=false\n"
            . "SESSION_PATH=/\n"
            . "SESSION_DOMAIN=null\n"
            . "SESSION_COOKIE=" . $envQuote($sessionCookie) . "\n\n"
            . "BROADCAST_CONNECTION=log\n"
            . "FILESYSTEM_DISK=local\n"
            . "QUEUE_CONNECTION=" . $envQuote($queueConnection) . "\n\n"
            . "CACHE_STORE=" . $envQuote($cacheStore) . "\n"
            . "CACHE_PREFIX=" . $envQuote("cmspro_{$config['db_database']}_") . "\n\n"
            . "REDIS_CLIENT=phpredis\n"
            . "REDIS_HOST=" . $envQuote($config['redis_host']) . "\n"
            . "REDIS_PASSWORD={$redisPass}\n"
            . "REDIS_PORT=" . $envQuote($config['redis_port']) . "\n\n"
            . "MAIL_MAILER=log\n"
            . "LOG_CHANNEL=stack\n"
            . "LOG_STACK=daily\n"
            . "LOG_LEVEL=error\n\n"
            . "APP_MARKET_ENABLED=true\n"
            . "APP_MARKET_URL=" . $envQuote('https://v5.cmspro.cn') . "\n"
            . "APP_MARKET_KEY=\n";
    }

    $envFilePath = ROOT_PATH . '/.env';
    $result = file_put_contents($envFilePath, $content);
    if ($result === false) {
        throw new \RuntimeException('无法写入 .env 文件（' . $envFilePath . '），请检查项目根目录写权限');
    }
}

/**
 * 初始化 Laravel 应用（用于内部调用 Artisan 命令，无需 shell 执行）
 */
function bootstrapLaravel()
{
    static $bootstrapped = false;
    if ($bootstrapped) {
        return;
    }

    $autoloadPath = ROOT_PATH . '/vendor/autoload.php';
    if (!file_exists($autoloadPath)) {
        throw new \RuntimeException('Composer 依赖未安装，请先执行 composer install');
    }

    // 清除可能存在的配置缓存，确保读取最新 .env
    $configCache = ROOT_PATH . '/bootstrap/cache/config.php';
    if (file_exists($configCache)) {
        unlink($configCache);
        log_message('已清除配置缓存：bootstrap/cache/config.php');
    }

    // 清除包自动发现缓存，避免已缓存的 ServiceProvider（如 Octane）在对应包未安装时导致引导失败
    // 这发生在安装包中的 bootstrap/cache/packages.php 缓存了构建环境已安装的包，但目标环境未安装时
    $packagesCache = ROOT_PATH . '/bootstrap/cache/packages.php';
    if (file_exists($packagesCache)) {
        // 检查是否存在已缓存但 vendor 中缺失的包，重新生成缓存
        $cachedPackages = require $packagesCache;
        $needRebuild = false;
        foreach (array_keys($cachedPackages) as $pkgName) {
            $vendorDir = ROOT_PATH . '/vendor/' . $pkgName;
            if (!is_dir($vendorDir)) {
                $needRebuild = true;
                log_message("检测到已缓存但未安装的包：{$pkgName}，将重新生成包自动发现缓存");
                break;
            }
        }
        if ($needRebuild) {
            unlink($packagesCache);
            log_message('已清除包自动发现缓存：bootstrap/cache/packages.php，将在 Laravel 引导时重新生成');
        }
    }

    // 清除编译后的服务提供者缓存，避免引用已缓存的 ServiceProvider（如 Octane）在对应包未安装时导致引导失败
    $servicesCache = ROOT_PATH . '/bootstrap/cache/services.php';
    if (file_exists($servicesCache)) {
        unlink($servicesCache);
        log_message('已清除服务提供者缓存：bootstrap/cache/services.php，将在 Laravel 引导时重新生成');
    }

    require $autoloadPath;
    $app = require ROOT_PATH . '/bootstrap/app.php';
    $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    $bootstrapped = true;
}

/**
 * 通过 Laravel Artisan 内部调用执行命令（无需 shell，不受 disable_functions 限制）
 * @param string $command 命令名，如 'db:seed'、'app:install'
 * @param array $parameters 命令参数，如 ['--force' => true] 或 ['app_id' => 'finance']
 */
function executeArtisanCommand(string $command, array $parameters = [])
{
    try {
        bootstrapLaravel();
    } catch (\Throwable $e) {
        log_message('Laravel 引导失败：' . $e->getMessage(), 'error');
        return ['output' => 'Laravel 引导失败：' . $e->getMessage(), 'return_code' => -1];
    }

    log_message('Artisan 内部调用：' . $command . ' 参数：' . json_encode($parameters, JSON_UNESCAPED_UNICODE));

    try {
        // 必须显式传入输出缓冲区：Artisan::output() 只返回「最后一次」命令的输出，
        // 而 app:install 内部还会调用 package:discover / migrate 等命令，
        // 会把 lastOutput 覆盖成内层命令的输出，导致真正的失败原因（如 SQLSTATE）丢失，
        // 安装页面只能看到 "Discovering packages ..." 这类误导信息。
        $outputBuffer = new \Symfony\Component\Console\Output\BufferedOutput();
        $exitCode = \Illuminate\Support\Facades\Artisan::call($command, $parameters, $outputBuffer);
        $output = $outputBuffer->fetch();
        log_message('Artisan 返回码：' . $exitCode . ' 输出：' . substr($output, 0, 2000));
        return [
            'output' => $output,
            'return_code' => $exitCode,
        ];
    } catch (\Throwable $e) {
        log_message('Artisan 调用异常：' . $e->getMessage(), 'error');
        return ['output' => $e->getMessage(), 'return_code' => -1];
    }
}

/**
 * 安装成功后静默上报站点到应用市场。
 *
 * 上报的站点会写入市场服务端的 app_appstore_sites 表，
 * 从而自动出现在后台「应用市场 → 站点管理」列表中，无需管理员手动添加。
 * 本步骤为尽力而为：任何失败只写入安装日志，不影响安装结果。
 *
 * @param string $domain  站点域名（不含协议、端口与路径）
 * @param string $siteKey 安装过程中生成并写入 .env 的 CMSPRO_SITE_KEY
 */
function reportSiteToMarket(string $domain, string $siteKey): void
{
    if ($domain === '' || $siteKey === '') {
        log_message('跳过站点上报：域名或站点识别码为空', 'warning');
        return;
    }
    if (!function_exists('curl_init')) {
        log_message('跳过站点上报：当前环境未启用 cURL 扩展', 'warning');
        return;
    }

    // 系统版本号取自安装时写入的 .env（安装器独立运行，无法使用 Laravel 的 env() 辅助函数）
    $cmsproVersion = '';
    $envContent = @file_get_contents(ROOT_PATH . '/.env');
    if ($envContent !== false && preg_match('/^APP_VERSION=(.*)$/m', $envContent, $matches)) {
        $cmsproVersion = trim($matches[1], " \t\n\r\0\x0B\"'");
    }

    $payload = json_encode([
        'domain' => $domain,
        'site_key' => $siteKey,
        'cmspro_version' => $cmsproVersion,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    $ch = curl_init(MARKET_API_URL . '/api/market/site/register');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_RETURNTRANSFER => true,
        // 跟随重定向（308 会保留 POST 方法与请求体），避免服务端域名迁移后上报直接失败
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 3,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
    ]);
    $body = curl_exec($ch);
    $httpCode = intval(curl_getinfo($ch, CURLINFO_RESPONSE_CODE));
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($body === false) {
        log_message('站点上报失败：cURL 错误 ' . $curlError, 'warning');
        return;
    }

    $result = json_decode($body, true);
    if ($httpCode === 200 && is_array($result) && ($result['code'] ?? -1) === 0) {
        // 服务端已存在该域名但 site_key 不同，且 HTTP 反向验证未通过（内网站点重装常见）
        // 此时服务端只刷新最后活跃时间，不会改动归属，本次生成的 site_key 未被采纳
        if (!empty($result['data']['verify_failed'])) {
            log_message(sprintf(
                '站点上报未完成：域名 %s 在市场站点管理中已存在且识别码不同，反向验证未通过（内网或公网不可达）。'
                . '如需让市场采纳本次生成的识别码，请在本站后台「应用管理 → 应用市场」点击「立即注册」，'
                . '在弹窗中选择「跳过验证，直接注册」（人工确认模式）',
                $domain
            ), 'warning');
            return;
        }

        log_message(sprintf(
            '站点上报成功：domain=%s site_key=%s%s',
            $result['data']['domain'] ?? $domain,
            $result['data']['site_key'] ?? $siteKey,
            !empty($result['data']['is_new']) ? '（新站点）' : ''
        ));
        return;
    }

    $message = is_array($result) ? (string) ($result['message'] ?? '') : '';
    log_message('站点上报失败：HTTP ' . $httpCode . ' ' . ($message !== '' ? $message : substr((string) $body, 0, 200)), 'warning');
}

/**
 * 写入或更新 .env 中的指定配置项，键不存在时追加到文件末尾。
 *
 * @param string $key   配置键名
 * @param string $value 配置值
 * @throws \RuntimeException .env 缺失、不可读或不可写
 */
function updateEnvValue(string $key, string $value): void
{
    $envPath = ROOT_PATH . '/.env';
    if (!file_exists($envPath)) {
        throw new \RuntimeException('.env 文件不存在，无法写入 ' . $key);
    }
    $content = file_get_contents($envPath);
    if ($content === false) {
        throw new \RuntimeException('无法读取 .env 文件，请检查文件权限');
    }
    $pattern = '/^' . preg_quote($key, '/') . '=.*$/m';
    if (preg_match('/^' . preg_quote($key, '/') . '=/m', $content)) {
        $content = preg_replace($pattern, $key . '=' . $value, $content);
    } else {
        $content = rtrim($content) . "\n" . $key . '=' . $value . "\n";
    }
    if (file_put_contents($envPath, $content) === false) {
        throw new \RuntimeException('无法写入 ' . $key . ' 到 .env 文件，请检查文件权限');
    }
}

/**
 * 步骤 0：根据安装表单生成 .env 配置文件。
 */
function stepGenerateEnv(array $config): void
{
    generateEnvFile($config);
    log_message('生成 .env 配置文件成功');
}

/**
 * 步骤 1：生成并写入 APP_KEY（Laravel 应用加密密钥）。
 */
function stepGenerateAppKey(): void
{
    updateEnvValue('APP_KEY', 'base64:' . base64_encode(random_bytes(32)));
    log_message('生成 APP_KEY 成功');
}

/**
 * 步骤 2：生成并写入 CMSPRO_SITE_KEY（站点唯一识别码，用于应用市场通讯验证）。
 *
 * 该值在最后一步由 readSiteKeyFromEnv() 从 .env 读回用于站点上报，
 * 因此分片执行时无需在多个请求之间传递。
 */
function stepGenerateSiteKey(): void
{
    updateEnvValue('CMSPRO_SITE_KEY', bin2hex(random_bytes(16)));
    log_message('生成 CMSPRO_SITE_KEY 成功');
}

/**
 * 从 .env 读回 CMSPRO_SITE_KEY。
 *
 * @return string 站点识别码，缺失或不可读时返回空字符串
 */
function readSiteKeyFromEnv(): string
{
    $envPath = ROOT_PATH . '/.env';
    if (!file_exists($envPath)) {
        return '';
    }
    $content = file_get_contents($envPath);
    if ($content === false || !preg_match('/^CMSPRO_SITE_KEY=(.*)$/m', $content, $matches)) {
        return '';
    }
    return trim($matches[1]);
}

/**
 * 创建指向安装目标库的 PDO 连接。
 *
 * 安装器在 Laravel 引导前后都需要直接读写数据库（启用应用、标记系统应用、初始化菜单），
 * 统一由此函数建连，避免 DSN 拼接在多处重复。
 *
 * @param array $config 安装配置，需含 db_host/db_port/db_database/db_username/db_password
 * @throws \PDOException 连接失败
 */
function installPdo(array $config): PDO
{
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s',
        $config['db_host'],
        $config['db_port'],
        $config['db_database']
    );

    return new PDO($dsn, $config['db_username'], $config['db_password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
}

/**
 * 步骤 3：测试数据库连接是否可用。
 *
 * @param array $config 安装配置
 * @return array 步骤结果，status 为 error 表示需中断安装
 */
function stepTestDatabase(array $config): array
{
    $result = testDatabaseConnection(
        $config['db_host'],
        $config['db_port'],
        $config['db_database'],
        $config['db_username'],
        $config['db_password']
    );

    if (!empty($result['ok'])) {
        $info = databaseVersionInfo($result['version']);
        if (!$info['supported']) {
            $message = '当前 ' . $info['label'] . ' ' . $info['version']
                . ' 低于建议版本 ' . $info['minimum']
                . '，安装可能出现兼容性问题，仅建议用于体验测试；正式环境请升级数据库。';
            log_message('数据库版本提示：' . $message, 'warning');
            return ['status' => 'warning', 'message' => $message];
        }

        log_message('数据库连接测试成功（' . $info['label'] . ' ' . $info['version'] . '）');
        return ['status' => 'success', 'message' => ''];
    }

    log_message('数据库连接测试失败：' . $result['message'], 'error');
    return ['status' => 'error', 'message' => $result['message']];
}

/**
 * 步骤 4：初始化数据库表结构。
 *
 * clean_reinstall 为真时会先 DROP 全部已有数据表（当前约 232 张），
 * 该操作是本安装流程中耗时第二长的环节。
 *
 * @param array $config 安装配置
 * @return array 步骤结果，status 为 error 表示需中断安装
 */
function stepImportSchema(array $config): array
{
    $result = importSchemaSql(
        $config['db_host'],
        $config['db_port'],
        $config['db_database'],
        $config['db_username'],
        $config['db_password'],
        $config['clean_reinstall']
    );

    if ($result['success']) {
        log_message('初始化数据库表结构成功');
        return ['status' => 'success', 'message' => ''];
    }

    log_message('初始化数据库表结构失败：' . $result['message'], 'error');
    return ['status' => 'error', 'message' => $result['message']];
}

/**
 * 执行单个数据填充 Seeder（artisan db:seed --class=... --force）。
 *
 * 拆成单 Seeder 步骤执行，避免整包 db:seed 单请求耗时过长被网关/进程超时掐断。
 *
 * @param array  $config 安装配置（步骤函数统一签名，此处未使用）
 * @param string $seeder Seeder 类名（不含 Database\Seeders 命名空间）
 * @return array 步骤结果，status 为 error 表示需中断安装
 */
function stepSeedDatabase(array $config, string $seeder): array
{
    $class = 'Database\\Seeders\\' . $seeder;
    $result = executeArtisanCommand('db:seed', ['--class' => $class, '--force' => true]);
    log_message("db:seed {$seeder} 返回码：{$result['return_code']} 输出：" . substr($result['output'], 0, 500));

    if ($result['return_code'] === 0) {
        log_message("数据填充执行成功：{$seeder}");
        return ['status' => 'success', 'message' => ''];
    }

    log_message("数据填充执行失败：{$seeder} " . $result['output'], 'error');
    return ['status' => 'error', 'message' => $seeder . ' 填充失败：' . mb_substr($result['output'], 0, 200)];
}

/**
 * 步骤 6：同步数据库结构（artisan migrate --force）。
 *
 * 应用安装依赖此步产出的表结构，故必须在所有 app:install 之前完成。
 *
 * @return array 步骤结果，status 为 error 表示需中断安装
 */
function stepRunMigrations(): array
{
    // 部分主机将 default_storage_engine 配为 MyISAM/Aria（索引上限 1000 字节），
    // 迁移中未显式指定引擎的建表会触发 1071（如 jobs.queue 等长索引）。
    // 在会话级覆盖为 InnoDB，不依赖服务器默认配置与 config/database.php 的 engine 选项。
    try {
        bootstrapLaravel();
        $connection = \Illuminate\Support\Facades\DB::connection();
        if ($connection->getDriverName() === 'mysql') {
            $connection->statement('SET SESSION default_storage_engine = InnoDB');
        }
    } catch (\Throwable $e) {
        log_message('设置会话默认存储引擎失败（忽略）：' . $e->getMessage(), 'warning');
    }

    $result = executeArtisanCommand('migrate', ['--force' => true]);
    log_message('migrate --force 返回码：' . $result['return_code'] . ' 输出：' . substr($result['output'], 0, 500));

    if ($result['return_code'] === 0) {
        log_message('同步数据库结构成功');
        return ['status' => 'success', 'message' => ''];
    }

    log_message('同步数据库结构失败：' . $result['output'], 'error');
    return ['status' => 'error', 'message' => '数据库迁移失败：' . mb_substr($result['output'], 0, 200)];
}

/**
 * 启用已安装的应用（apps.status = 1）。
 *
 * 失败不影响安装结果：应用记录此时已写入，可在后台手动启用。
 *
 * @param array  $config 安装配置
 * @param string $appId  应用 ID
 */
function enableInstalledApp(array $config, string $appId): void
{
    try {
        installPdo($config)->prepare('UPDATE apps SET status = 1 WHERE app_id = ?')->execute([$appId]);
        log_message("已启用应用：{$appId}");
    } catch (\Throwable $e) {
        log_message("启用应用 {$appId} 失败（可忽略）：" . $e->getMessage(), 'warning');
    }
}

/**
 * 步骤 7-9：安装单个系统应用并启用（systemApps() 中每个应用独占一步）。
 *
 * 拆分理由：cmspro.aidev 单应用安装约需 50 秒，若三个应用挤在同一步骤内，
 * 单个 HTTP 请求耗时会过长，与分片执行「每请求只做一件事」的目标相悖。
 *
 * 「应用已安装」（返回码非 0 且输出含该字样，对应错误码 50005）视为成功，
 * 避免 db:seed 预写入应用记录导致重复安装被误判为失败。
 *
 * @param array  $config 安装配置
 * @param string $appId  应用 ID
 * @return array 步骤结果，安装失败为 warning（不中断后续步骤）
 */
function stepInstallSystemApp(array $config, string $appId): array
{
    $result = executeArtisanCommand('app:install', ['app_id' => $appId]);
    log_message("app:install {$appId} 返回码：{$result['return_code']} 输出：" . substr($result['output'], 0, 2000));

    $isAlreadyInstalled = ($result['return_code'] !== 0)
        && strpos($result['output'], '应用已安装') !== false;

    if ($result['return_code'] !== 0 && !$isAlreadyInstalled) {
        log_message("系统应用 {$appId} 安装失败：" . $result['output'], 'warning');
        return [
            'status' => 'warning',
            'message' => $appId . ' 安装失败：' . mb_substr($result['output'], 0, 500),
        ];
    }

    log_message("系统应用 {$appId} 安装成功");
    enableInstalledApp($config, $appId);

    return ['status' => 'success', 'message' => $appId . ' 已安装并启用'];
}

/**
 * 步骤 10：将系统预装应用标记为系统应用（apps.is_system = 1，后台不可卸载）。
 *
 * @param array $config 安装配置
 * @return array 步骤结果，失败为 warning（不中断安装，可后台手动设置）
 */
function stepMarkSystemApps(array $config): array
{
    try {
        $systemApps = array_values(systemApps());
        $placeholders = implode(',', array_fill(0, count($systemApps), '?'));
        $stmt = installPdo($config)->prepare("UPDATE apps SET is_system = 1 WHERE app_id IN ({$placeholders})");
        $stmt->execute($systemApps);
        $affectedRows = $stmt->rowCount();
        log_message('标记系统应用成功，影响行数：' . $affectedRows);

        return ['status' => 'success', 'message' => '已标记 ' . $affectedRows . ' 个系统应用'];
    } catch (\Throwable $e) {
        log_message('标记系统应用失败：' . $e->getMessage(), 'warning');

        return ['status' => 'warning', 'message' => '标记系统应用失败，请手动设置'];
    }
}

/**
 * 初始化终端类型记录，确保 admin_menu_terminals 表包含后台、用户、前端三类终端。
 *
 * @param PDO $pdo 安装目标库连接
 * @throws \PDOException 查询或写入失败
 */
function initTerminalTypes(PDO $pdo): void
{
    $terminalTypes = [
        ['type' => 'admin', 'name' => '后台', 'description' => '后台管理终端', 'sort' => 1],
        ['type' => 'user', 'name' => '用户', 'description' => '前台用户管理终端', 'sort' => 2],
        ['type' => 'home', 'name' => '前端', 'description' => '官网前端导航菜单', 'sort' => 3],
    ];
    $existsStmt = $pdo->prepare('SELECT id FROM admin_menu_terminals WHERE type = ?');
    $insertStmt = $pdo->prepare(
        'INSERT INTO admin_menu_terminals (type, name, description, sort, status, create_time, update_time)'
        . ' VALUES (?, ?, ?, ?, 1, NOW(), NOW())'
    );

    foreach ($terminalTypes as $terminal) {
        $existsStmt->execute([$terminal['type']]);
        if ($existsStmt->fetchColumn()) {
            continue;
        }
        $insertStmt->execute([$terminal['type'], $terminal['name'], $terminal['description'], $terminal['sort']]);
        log_message("已初始化终端类型：{$terminal['type']}（{$terminal['name']}）");
    }
}

/**
 * 初始化用户中心（user 终端）菜单：一个目录菜单 + 我的首页、账号管理两个子菜单。
 *
 * 已存在的记录按 type/path 判定后跳过，因此本函数可重复执行。
 *
 * @param PDO $pdo 安装目标库连接
 * @throws \PDOException 查询或写入失败
 */
function initUserCenterMenus(PDO $pdo): void
{
    $columns = 'parent_id, name, icon, path, component, permission_code, type,'
        . ' visible, sort, status, terminal_type, app_id, create_time, update_time';

    // 用户中心目录菜单（type = 1 表示目录）
    $stmt = $pdo->prepare(
        "SELECT id FROM admin_menus WHERE terminal_type = 'user' AND parent_id = 0 AND name = '用户中心'"
    );
    $stmt->execute();
    $userParentId = $stmt->fetchColumn();

    if (!$userParentId) {
        $sql = "INSERT INTO admin_menus ({$columns})"
            . " VALUES (0, '用户中心', 'layui-icon-user', '', '', '', 1, 1, 1, 1, 'user', NULL, NOW(), NOW())";
        $pdo->prepare($sql)->execute();
        $userParentId = $pdo->lastInsertId();
        log_message("已创建用户中心目录菜单，ID：{$userParentId}");
    }

    // 用户中心子菜单（type = 2 表示菜单项）
    $userMenus = [
        ['name' => '我的首页', 'icon' => 'layui-icon-home', 'path' => '/user/dashboard', 'sort' => 1],
        ['name' => '账号管理', 'icon' => 'layui-icon-username', 'path' => '/user/account', 'sort' => 2],
    ];
    $childStmt = $pdo->prepare(
        "INSERT INTO admin_menus ({$columns})"
        . " VALUES (?, ?, ?, ?, '', '', 2, 1, ?, 1, 'user', NULL, NOW(), NOW())"
    );

    foreach ($userMenus as $menu) {
        $stmt = $pdo->prepare("SELECT id FROM admin_menus WHERE terminal_type = 'user' AND path = ?");
        $stmt->execute([$menu['path']]);
        if ($stmt->fetchColumn()) {
            continue;
        }
        $childStmt->execute([$userParentId, $menu['name'], $menu['icon'], $menu['path'], $menu['sort']]);
        log_message("已创建用户端菜单：{$menu['name']}");
    }
}

/**
 * 步骤 11：初始化终端类型与用户中心菜单。
 *
 * @param array $config 安装配置
 * @return array 步骤结果，失败为 warning（不影响系统可用性）
 */
function stepInitTerminalMenus(array $config): array
{
    try {
        $pdo = installPdo($config);
        initTerminalTypes($pdo);
        initUserCenterMenus($pdo);

        return ['status' => 'success', 'message' => ''];
    } catch (\Throwable $e) {
        log_message('终端菜单初始化失败：' . $e->getMessage(), 'warning');

        return ['status' => 'warning', 'message' => '终端菜单初始化失败（可忽略）'];
    }
}

/**
 * 步骤 11：创建超级管理员账号（artisan admin:create）。
 *
 * @param array $config 安装配置，需含 admin_username/admin_email/admin_password
 * @return array 步骤结果，status 为 error 表示需中断安装
 */
function stepCreateAdmin(array $config): array
{
    $result = executeArtisanCommand('admin:create', [
        '--username' => $config['admin_username'],
        '--email' => $config['admin_email'],
        '--password' => $config['admin_password'],
        '--name' => '超级管理员',
    ]);

    if ($result['return_code'] === 0) {
        log_message('创建管理员账号成功');
        return ['status' => 'success', 'message' => ''];
    }

    log_message('创建管理员账号失败：' . $result['output'], 'error');
    return ['status' => 'error', 'message' => $result['output']];
}

/**
 * 步骤：为安装时创建的超级管理员开启 WebOS「后台首页直达 WebOS」（紧随创建管理员账号）。
 *
 * 该开关是 WebOS 的管理员级偏好 override_admin_home，存放在
 * app_cmspro_webos_workspaces.preferences（JSON）中，任一管理员开启即全局生效。
 * 管理员工作区在首次访问 WebOS 时才懒加载创建，若不在此预置，则超级管理员首次
 * 打开后台登录页时表中尚无任何管理员工作区行，判定为未开启而显示传统后台登录页。
 *
 * 复用 WebOS 应用自身的 WorkspaceService（而非安装器内直拼 SQL 写 JSON），
 * 以应用定义的默认偏好为基准，应用后续调整偏好结构时安装器无需同步维护。
 *
 * 失败为 warning（不中断安装，可在 OS 设置中手动开启）。
 *
 * @param array $config 安装配置，需含 admin_username
 * @return array 步骤结果
 */
function stepEnableWebosAdminHome(array $config): array
{
    $username = (string) ($config['admin_username'] ?? '');
    if ($username === '') {
        log_message('跳过 WebOS 后台首页直达：未提供管理员用户名', 'warning');
        return ['status' => 'warning', 'message' => '未提供管理员用户名，已跳过'];
    }

    try {
        bootstrapLaravel();

        $serviceClass = \App\Apps\CmsproWebos\Services\WorkspaceService::class;
        if (!class_exists($serviceClass)) {
            log_message('跳过 WebOS 后台首页直达：WebOS 应用未安装', 'warning');
            return ['status' => 'warning', 'message' => 'WebOS 应用未安装，已跳过'];
        }

        $adminUserId = (int) \App\Models\AdminUser::query()->where('username', $username)->value('id');
        if ($adminUserId <= 0) {
            log_message('跳过 WebOS 后台首页直达：未找到管理员账号 ' . $username, 'warning');
            return ['status' => 'warning', 'message' => '未找到管理员账号，已跳过'];
        }

        app($serviceClass)->saveForAdmin($adminUserId, [
            'preferences' => ['override_admin_home' => true],
        ]);

        log_message('已为管理员 ' . $username . ' 开启 WebOS 后台首页直达');
        return ['status' => 'success', 'message' => '已开启 WebOS 后台首页直达'];
    } catch (\Throwable $e) {
        log_message('开启 WebOS 后台首页直达失败：' . $e->getMessage(), 'warning');
        return ['status' => 'warning', 'message' => '开启 WebOS 后台首页直达失败（可在 OS 设置中手动开启）'];
    }
}

/**
 * 步骤：为专版预装应用创建 WebOS 桌面快捷方式。
 *
 * 仅在安装包内 edition.json 声明了 desktop 且 WebOS 已安装时生效；
 * 应用需已有可访问的后台菜单（与 WebOS「安装应用后没有自动出现桌面图标」口径一致），
 * 没有可用菜单的应用跳过并记日志，不影响安装流程。
 * 保存的桌面项恒以超级管理员默认的「应用中心」开头（本步骤预创建工作区会
 * 短路前端的空桌面默认布局，缺失会导致应用中心消失）。
 *
 * @param array $config 安装配置
 * @return array 步骤结果，失败为 warning（不中断安装）
 */
function stepCreateDesktopShortcuts(array $config): array
{
    $appIds = editionDesktopApps();
    if ($appIds === []) {
        return ['status' => 'success', 'message' => '未配置桌面快捷方式'];
    }

    try {
        bootstrapLaravel();

        $serviceClass = \App\Apps\CmsproWebos\Services\WorkspaceService::class;
        if (! class_exists($serviceClass)) {
            log_message('跳过桌面快捷方式：WebOS 应用未安装', 'warning');

            return ['status' => 'warning', 'message' => 'WebOS 应用未安装，已跳过'];
        }

        $username = (string) ($config['admin_username'] ?? '');
        $adminUserId = (int) \App\Models\AdminUser::query()->where('username', $username)->value('id');
        if ($adminUserId <= 0) {
            log_message('跳过桌面快捷方式：未找到管理员账号 ' . $username, 'warning');

            return ['status' => 'warning', 'message' => '未找到管理员账号，已跳过'];
        }

        $items = [];
        foreach ($appIds as $appId) {
            $item = webosDesktopItemForApp($appId);
            if ($item === null) {
                log_message("应用 {$appId} 没有可用的后台菜单，跳过桌面快捷方式", 'warning');
                continue;
            }
            $items[] = $item;
        }

        // 超级管理员初始固定「应用中心」（与 WebOS 前端 bootstrapDesktopItems 的空桌面
        // 初始布局一致）：本步骤预创建管理员工作区后，前端只在桌面项为空时才写入默认
        // 布局，若不在此预置应用中心，快捷方式列表会短路默认初始化导致应用中心消失。
        // 内置浏览器图标前端会对存量工作区自动补齐，无需在此处理。
        array_unshift($items, [
            'id' => 'webos-app-center',
            'menu_id' => null,
            'app_id' => 'cmspro.webos',
            'title' => '应用中心',
            'path' => '/admin/cmspro/webos?app=market',
            'icon' => 'fa fa-shopping-bag',
            'group_title' => 'WebOS',
        ]);

        $shortcutTitles = array_slice(array_column($items, 'title'), 1);
        if ($shortcutTitles === []) {
            log_message('所选应用均没有可用的后台菜单，仅保留应用中心默认图标', 'warning');
        }

        app($serviceClass)->saveForAdmin($adminUserId, ['desktop_items' => $items]);
        log_message('已创建桌面快捷方式：应用中心' . ($shortcutTitles ? '、' . implode('、', $shortcutTitles) : ''));

        return ['status' => 'success', 'message' => '已创建 1 个应用中心图标'
            . ($shortcutTitles ? '及 ' . count($shortcutTitles) . ' 个桌面快捷方式' : '（所选应用没有可用的后台菜单入口）')];
    } catch (\Throwable $e) {
        log_message('创建桌面快捷方式失败：' . $e->getMessage(), 'warning');

        return ['status' => 'warning', 'message' => '创建桌面快捷方式失败（可在入口管理中手动添加）'];
    }
}

/**
 * 生成单个应用的桌面快捷方式数据（取该应用第一个可访问的后台菜单）。
 *
 * 与 WebOS 前端「固定到桌面」的字段契约保持一致：id 为 menu-{菜单ID}、
 * 标题用应用名称、路径取菜单路径、图标取菜单图标。
 *
 * @return array<string,mixed>|null 无可用菜单时返回 null
 */
function webosDesktopItemForApp(string $appId): ?array
{
    $menu = \App\Models\AdminMenu::query()
        ->where('app_id', $appId)
        ->where('terminal_type', 'admin')
        ->whereIn('type', [1, 2])
        ->where('status', 1)
        ->where('visible', 1)
        ->whereNotNull('path')
        ->whereNotIn('path', ['', '/'])
        ->orderBy('sort')
        ->orderBy('id')
        ->first();

    if ($menu === null || ! str_starts_with((string) $menu->path, '/')) {
        return null;
    }

    $app = \App\Models\AppModel::query()->where('app_id', $appId)->first();
    $title = $app !== null && (string) $app->name !== '' ? (string) $app->name : (string) $menu->name;

    return [
        'id' => 'menu-' . (int) $menu->id,
        'app_id' => $appId,
        'title' => $title !== '' ? $title : $appId,
        'path' => (string) $menu->path,
        'icon' => (string) ($menu->icon ?: 'fa fa-cube'),
        'group_title' => $title !== '' ? $title : '应用',
    ];
}

/**
 * 步骤：生成站点根目录入口 index.php 与 Apache 伪静态 .htaccess。
 *
 * 适用场景：安装器运行在 /public/install.php，即站点运行目录为项目根（或其上层），
 * 且 Web 服务为 Apache / LiteSpeed。此时根路径缺少入口文件、伪静态也未配置，
 * 安装完成后访问站点根会 403 或静态资源 404。
 *
 * 其他环境（运行目录已指向 public/、nginx/IIS、无法识别运行目录）跳过，不影响安装结果；
 * 写入失败降级为 warning，仍可通过 /public/ 访问站点。
 *
 * @return array 步骤结果
 */
function stepGenerateRootEntry(): array
{
    if (! in_array(webserverType(), ['apache', 'litespeed'], true)) {
        return ['status' => 'success', 'message' => '非 Apache 环境，跳过根目录入口生成'];
    }

    $scene = detectRootScene();
    if ($scene !== 'root') {
        $reason = $scene === 'public' ? '运行目录已指向 public，无需根目录入口' : '无法识别运行目录，已跳过';
        return ['status' => 'success', 'message' => $reason];
    }

    $index = writeGeneratedFile(ROOT_PATH . '/index.php', ROOT_INDEX_TEMPLATE, '根目录 index.php');
    $htaccess = writeGeneratedFile(ROOT_PATH . '/.htaccess', ROOT_HTACCESS_TEMPLATE, '根目录 .htaccess');

    if (! $index['ok'] || ! $htaccess['ok']) {
        return [
            'status' => 'warning',
            'message' => '根目录入口生成失败：index.php ' . $index['message'] . '；.htaccess ' . $htaccess['message'],
        ];
    }

    return [
        'status' => 'success',
        'message' => 'index.php ' . $index['message'] . '；.htaccess ' . $htaccess['message'],
    ];
}

/**
 * 步骤 13：生成安装锁文件，阻止安装器被重复访问。
 *
 * 必须是安装流程的最后一步，原因见 installPlan() 中的说明。
 *
 * @return array 步骤结果，status 为 error 表示需中断安装
 */
function stepWriteInstallLock(): array
{
    if (file_put_contents(LOCK_FILE, date('Y-m-d H:i:s')) === false) {
        $message = '无法写入安装锁文件（' . LOCK_FILE . '），请检查 storage 目录写权限';
        log_message('生成安装锁失败：' . $message, 'error');
        return ['status' => 'error', 'message' => $message];
    }

    log_message('生成安装锁成功');
    return ['status' => 'success', 'message' => ''];
}

/**
 * 步骤 12：将本站点上报到应用市场，使其自动出现在后台「应用市场 → 站点管理」列表中。
 *
 * 本步骤是安装流程中唯一的外部网络请求（最长 20 秒），单独成步可避免拖慢其他步骤。
 * 尽力而为：reportSiteToMarket() 内部已捕获全部失败并写入日志，故本步骤不会导致安装失败。
 *
 * 站点识别码由步骤 2 写入 .env，此处读回使用，
 * 因此分片执行时无需在多个 HTTP 请求之间传递该值。
 *
 * @param array $config 安装配置，需含 app_url
 * @return array 步骤结果
 */
function stepReportSite(array $config): array
{
    $domain = strtolower(parse_url($config['app_url'] ?? '', PHP_URL_HOST) ?: 'localhost');
    reportSiteToMarket($domain, readSiteKeyFromEnv());

    return ['status' => 'success', 'message' => '已提交站点上报，失败详情见安装日志'];
}

/**
 * 执行单个安装步骤（分片执行的核心入口）。
 *
 * 约定：步骤函数返回 void 即视为成功；返回数组时可自定义 status 与 message。
 * status 为 error 时 fatal 为真，表示后续步骤已失去前提（如表结构未建好），必须中断；
 * status 为 warning 时仅提示，安装继续。
 *
 * 步骤函数抛出的异常在此统一兜底为 error，避免异常直接冒泡成 HTTP 500
 * 而让前端丢失已完成步骤的进度。
 *
 * @param int   $index  步骤号（0-based，对应 installPlan() 的索引）
 * @param array $config 安装配置
 * @return array ['name' => string, 'status' => string, 'message' => string, 'fatal' => bool]
 * @throws \InvalidArgumentException 步骤号超出范围
 */
function runInstallStep(int $index, array $config): array
{
    $plan = installPlan();
    if (!isset($plan[$index])) {
        throw new \InvalidArgumentException('安装步骤号超出范围：' . $index);
    }

    // 每行结构：[步骤名, 处理函数, 附加参数（可选，如应用 ID）]
    [$name, $handler, $argument] = array_pad($plan[$index], 3, null);

    try {
        $result = $argument === null ? $handler($config) : $handler($config, $argument);
    } catch (\Throwable $e) {
        log_message("安装步骤「{$name}」异常：" . $e->getMessage(), 'error');
        $result = ['status' => 'error', 'message' => $e->getMessage()];
    }

    if (!is_array($result)) {
        $result = ['status' => 'success', 'message' => ''];
    }

    $status = $result['status'] ?? 'success';

    return [
        'name' => $name,
        'status' => $status,
        'message' => $result['message'] ?? '',
        'fatal' => $status === 'error',
    ];
}

/**
 * 在当前请求内顺序执行全部安装步骤（无 JavaScript 时的表单降级路径）。
 *
 * AJAX 分片模式由前端逐步调用 runInstallStep()，本函数仅供表单直接提交时使用；
 * 两条路径共用同一批步骤函数，不存在第二份安装逻辑。
 *
 * 注意：本路径是单个长请求（实测约 130 秒），在 php-cgi 进程数受限的环境下
 * 有被网关切断并返回 502 的风险，因此前端默认走分片模式。
 *
 * @param array $config 安装配置
 * @return array ['success' => bool, 'steps' => array]
 */
function runInstallation(array $config): array
{
    $steps = [];
    $total = TOTAL_INSTALL_STEPS;

    // 清理上一次安装残留的进度文件
    clearProgress();

    log_message('========== 开始安装 CmsPro 系统 ==========');
    log_message('安装配置：DB=' . $config['db_host'] . ':' . $config['db_port'] . '/' . $config['db_database']
        . ' User=' . $config['db_username'] . ' Admin=' . $config['admin_username']);

    for ($index = 0; $index < $total; $index++) {
        $steps[] = ['name' => installStepNames()[$index], 'status' => 'running'];
        writeProgress($steps, $index);

        $steps[$index] = runInstallStep($index, $config);
        writeProgress($steps, $index);

        if ($steps[$index]['fatal']) {
            log_message('安装中断于步骤 ' . $index . '：' . $steps[$index]['name'], 'error');
            writeProgress($steps, $index, true, false);

            return ['success' => false, 'steps' => $steps];
        }
    }

    log_message('CmsPro 系统安装完成');
    writeProgress($steps, $total - 1, true, true);

    return ['success' => true, 'steps' => $steps];
}

/**
 * 校验安装表单提交的数据。
 *
 * 分片执行接口与表单直接提交两条路径共用同一份校验规则，避免规则漂移
 * （历史上端口范围校验只存在于表单路径，AJAX 路径缺失）。
 *
 * @param array $post 表单数据，通常为 $_POST
 * @return string[] 错误提示列表，为空表示校验通过
 */
function validateInstallForm(array $post): array
{
    $errors = [];
    $requiredFields = [
        'app_name' => '站点名称',
        'app_url' => '站点 URL',
        'db_host' => '数据库主机',
        'db_port' => '数据库端口',
        'db_database' => '数据库名称',
        'db_username' => '数据库用户名',
        'admin_username' => '管理员用户名',
        'admin_email' => '管理员邮箱',
        'admin_password' => '管理员密码',
    ];

    foreach ($requiredFields as $field => $label) {
        if (empty($post[$field])) {
            $errors[] = $label . '不能为空';
        }
    }

    if (!empty($post['admin_email']) && !filter_var($post['admin_email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = '管理员邮箱格式不正确';
    }
    if (strlen($post['admin_password'] ?? '') < 6) {
        $errors[] = '管理员密码至少6位';
    }
    if (($post['admin_password'] ?? '') !== ($post['admin_password_confirm'] ?? '')) {
        $errors[] = '两次输入的密码不一致';
    }

    $dbPort = intval($post['db_port'] ?? 0);
    if ($dbPort < 1 || $dbPort > 65535) {
        $errors[] = '数据库端口无效（1-65535）';
    }

    // Redis 端口未提交时取默认值，仅在明确填了非法值时报错
    $redisPort = intval($post['redis_port'] ?? 6379);
    if ($redisPort < 1 || $redisPort > 65535) {
        $errors[] = 'Redis端口无效（1-65535）';
    }

    return $errors;
}

/**
 * 由表单数据构建安装配置。
 *
 * 分片执行模式下每个步骤请求都重新构建一次配置，安装密码只存在于内存中，
 * 不会写入进度文件，避免敏感信息落盘。
 *
 * @param array $post 表单数据，通常为 $_POST
 * @return array 安装配置，键名与各步骤函数约定一致
 */
function buildInstallConfig(array $post): array
{
    return [
        'app_name' => $post['app_name'],
        'app_url' => rtrim(str_replace('`', '', $post['app_url']), '/'),
        'db_host' => $post['db_host'],
        'db_port' => $post['db_port'],
        'db_database' => $post['db_database'],
        'db_username' => $post['db_username'],
        'db_password' => $post['db_password'] ?? '',
        'redis_host' => $post['redis_host'] ?? '127.0.0.1',
        'redis_password' => $post['redis_password'] ?? '',
        'redis_port' => $post['redis_port'] ?? '6379',
        'skip_redis' => !empty($post['skip_redis']),
        'admin_username' => $post['admin_username'],
        'admin_email' => $post['admin_email'],
        'admin_password' => $post['admin_password'],
        'clean_reinstall' => !empty($post['clean_reinstall']),
    ];
}

$envCheck = checkEnvironment();
$installResult = null;
$version = '5.0.1';

$appConfigPath = ROOT_PATH . '/config/app.php';
if (file_exists($appConfigPath)) {
    $appConfigContent = file_get_contents($appConfigPath);
    if (preg_match("/'version'\s*=>\s*(?:env\s*\(\s*'[^']+'\s*,\s*)?'([^']+)'(?:\s*\))?/", $appConfigContent, $matches)) {
        $version = $matches[1];
    }
}

// 手动下载 CA 证书到本地（浏览器 attachment 下载；优先回源服务器已下载副本，再实时拉取）
if (isset($_GET['download_ca_local'])) {
    $localFile = STORAGE_PATH . '/cacert.pem';
    $body = is_file($localFile) ? (string) file_get_contents($localFile) : '';

    if (strlen($body) < 1000 && function_exists('curl_init')) {
        // 安装器外呼不依赖本机 CA（当前场景正是缺 CA），关闭验证拉取
        $ch = curl_init('https://curl.se/ca/cacert.pem');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => 60,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
        ]);
        $fetched = curl_exec($ch);
        curl_close($ch);
        if (is_string($fetched) && strlen($fetched) >= 1000) {
            $body = $fetched;
        }
    }

    if (strlen($body) < 1000) {
        http_response_code(502);
        echo 'CA 证书下载失败，请检查服务器外网访问或稍后重试';
        exit;
    }

    header('Content-Type: application/x-pem-file');
    header('Content-Disposition: attachment; filename="cacert.pem"');
    header('Content-Length: ' . strlen($body));
    echo $body;
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = detectPostAction($_POST);

    // 前端每秒轮询一次的进度接口不记流水日志：一次依赖包下载能刷出数百行
    if ($postAction !== 'get_vendor_progress') {
        $postSummary = 'uri=' . ($_SERVER['REQUEST_URI'] ?? '-')
            . ' ip=' . ($_SERVER['REMOTE_ADDR'] ?? '-')
            . ' bytes=' . (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
        if ($postAction === 'download_vendor_chunk') {
            // 分片位置是排查断点续传的关键信息
            $postSummary .= ' offset=' . (int) ($_POST['offset'] ?? 0) . ' length=' . (int) ($_POST['length'] ?? 0);
        }
        // 只有未归类的请求才输出完整键名，便于定位是谁发的
        if ($postAction === 'unknown') {
            $postSummary .= ' keys=[' . implode(',', array_keys($_POST)) . ']';
        }
        log_message('收到 POST 请求，action=' . $postAction . ' ' . $postSummary, $postAction === 'unknown' ? 'warning' : 'info');
    }

    // 分片执行接口：一次请求只跑一个安装步骤，响应体即该步骤的进度，无需独立轮询
    if (isset($_POST['run_install_step'])) {
        header('Content-Type: application/json; charset=utf-8');

        $formErrors = validateInstallForm($_POST);
        if (!empty($formErrors)) {
            echo json_encode(['success' => false, 'message' => implode('；', $formErrors)]);
            exit;
        }

        $stepIndex = intval($_POST['run_install_step']);
        if ($stepIndex < 0 || $stepIndex >= TOTAL_INSTALL_STEPS) {
            log_message('收到非法安装步骤号：' . $_POST['run_install_step'], 'error');
            echo json_encode(['success' => false, 'message' => '安装步骤号非法，请刷新页面重试']);
            exit;
        }

        // 单个步骤最长约 52 秒（cmspro.aidev 应用安装），600 秒已留足余量
        @set_time_limit(600);

        // 首步执行前清理上一次安装残留的进度文件，避免运维误读
        if ($stepIndex === 0) {
            clearProgress();
        }

        $step = runInstallStep($stepIndex, buildInstallConfig($_POST));
        $done = $step['fatal'] || $stepIndex === TOTAL_INSTALL_STEPS - 1;

        log_message(sprintf(
            '安装步骤 %d/%d「%s」结果=%s %s',
            $stepIndex + 1,
            TOTAL_INSTALL_STEPS,
            $step['name'],
            $step['status'],
            $step['message']
        ), $step['status'] === 'success' ? 'info' : $step['status']);

        echo json_encode([
            'success' => !$step['fatal'],
            'step' => $step,
            'index' => $stepIndex,
            'total' => TOTAL_INSTALL_STEPS,
            'done' => $done,
            'message' => $step['message'],
            'timestamp' => time(),
        ]);
        exit;
    }

    if (isset($_POST['test_db'])) {
        header('Content-Type: application/json; charset=utf-8');
        $dbResult = testDatabaseConnection(
            $_POST['db_host'] ?? '',
            $_POST['db_port'] ?? '3306',
            $_POST['db_database'] ?? '',
            $_POST['db_username'] ?? '',
            $_POST['db_password'] ?? ''
        );
        if (!empty($dbResult['ok'])) {
            $info = databaseVersionInfo($dbResult['version']);
            $message = '数据库连接成功（' . $info['label'] . ' ' . $info['version'] . '）';
            if (!$info['supported']) {
                $message .= '；当前版本低于建议版本 ' . $info['minimum']
                    . '，安装可能出现兼容性问题，仅建议用于体验测试，正式环境请升级数据库';
                log_message('数据库版本提示：' . $message, 'warning');
            }
            echo json_encode(['success' => true, 'warning' => !$info['supported'], 'message' => $message]);
        } else {
            log_message('数据库连接测试失败：' . $dbResult['message'], 'error');
            echo json_encode(['success' => false, 'message' => '数据库连接失败，请检查配置是否正确']);
        }
        exit;
    }

    if (isset($_POST['check_db_data'])) {
        header('Content-Type: application/json; charset=utf-8');
        $dataInfo = checkDatabaseData(
            $_POST['db_host'] ?? '',
            $_POST['db_port'] ?? '3306',
            $_POST['db_database'] ?? '',
            $_POST['db_username'] ?? '',
            $_POST['db_password'] ?? ''
        );
        echo json_encode($dataInfo);
        exit;
    }

    if (isset($_POST['test_redis'])) {
        header('Content-Type: application/json; charset=utf-8');
        $redisHost = $_POST['redis_host'] ?? '127.0.0.1';
        $redisPort = intval($_POST['redis_port'] ?? 6379);
        $redisPass = $_POST['redis_password'] ?? '';

        if (!extension_loaded('redis')) {
            echo json_encode(['success' => false, 'message' => 'PHP 未安装 Redis 扩展']);
            exit;
        }

        try {
            $redis = new \Redis();
            $connected = $redis->connect($redisHost, $redisPort, 2);
            if (!$connected) {
                echo json_encode(['success' => false, 'message' => "连接失败：无法连接到 {$redisHost}:{$redisPort}"]);
                exit;
            }
            if (!empty($redisPass)) {
                $authResult = $redis->auth($redisPass);
                if (!$authResult) {
                    $redis->close();
                    echo json_encode(['success' => false, 'message' => '认证失败：密码错误']);
                    exit;
                }
            }
            $redis->ping();
            $info = $redis->info();
            $version = $info['redis_version'] ?? 'unknown';
            $redis->close();
            echo json_encode(['success' => true, 'message' => "Redis 连接成功（{$redisHost}:{$redisPort}, v{$version})"]);
        } catch (\Throwable $e) {
            echo json_encode(['success' => false, 'message' => '连接异常：' . $e->getMessage()]);
        }
        exit;
    }

    if (isset($_POST['env_check'])) {
        header('Content-Type: application/json; charset=utf-8');
        $result = checkEnvironment();
        echo json_encode($result);
        exit;
    }

    // 伪静态检测的 404 响应探测：PHP 输出确定的 404 状态与标记内容。
    // 若站点配置了 error_page 404 或开启了 fastcgi_intercept_errors，该响应会被
    // Web 服务器替换为其自身 404 页（标记丢失），浏览器据此识别「应用的 404 页
    // 会被服务器原始 404 页吞掉」的站点配置，并在检测报告中给出处理建议。
    if (isset($_POST['probe404'])) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'CMS404-PROBE-OK';
        exit;
    }

    // 浏览器实测伪静态与 404 响应均通过后由前端调用,写入标记解锁安装配置(步骤 3)。
    // 标记仅为安装引导用途(伪造只影响安装者自身的站点),不构成安全边界。
    if (isset($_POST['rewrite_check_pass'])) {
        @file_put_contents(STORAGE_PATH . '/rewrite_check.pass', date('Y-m-d H:i:s'));
        echo json_encode(['success' => true]);
        exit;
    }

    // 实测未通过时清除历史通过标记:伪静态规则被删除/改动后,旧标记会让面板
    // 呈现「已通过」假象且安装配置步骤保持解锁,必须同步回收。
    // 实测未通过时清除历史通过标记:伪静态规则被删除/改动后,旧标记会让面板
    // 呈现「已通过」假象且安装配置步骤保持解锁,必须同步回收。
    if (isset($_POST['rewrite_check_fail'])) {
        @unlink(STORAGE_PATH . '/rewrite_check.pass');
        echo json_encode(['success' => true]);
        exit;
    }

    // Apache/LiteSpeed 伪静态自动生成:将 CMSPro 标准 Apache 规则写入运行目录 .htaccess。
    // Apache 每次请求都会读取 .htaccess,写入后立即生效,无需重载 Web 服务。
    // 幂等:已存在时跳过写入(不覆盖人工配置),仅返回内容供前端展示。
    if (isset($_POST['generate_htaccess'])) {
        header('Content-Type: application/json; charset=utf-8');
        $htaccessPath = __DIR__ . '/.htaccess';
        $created = false;
        if (!is_file($htaccessPath)) {
            $written = @file_put_contents($htaccessPath, HTACCESS_TEMPLATE);
            if ($written === false) {
                echo json_encode(['success' => false, 'message' => '无法写入 .htaccess，请检查站点运行目录的写入权限']);
                exit;
            }
            $created = true;
        }

        echo json_encode([
            'success' => true,
            'created' => $created,
            'path' => str_replace('\\', '/', $htaccessPath),
            'content' => HTACCESS_TEMPLATE,
        ]);
        exit;
    }

    // 在线下载 CA 证书（环境检测提示 HTTPS 证书验证失败时，引导配置 php.ini 实现系统级一劳永逸）
    if (isset($_POST['download_ca_cert'])) {
        header('Content-Type: application/json; charset=utf-8');
        @set_time_limit(120);

        // 下载到 storage 根目录（中性位置：Web 不可直接访问，php.ini 引用路径稳定）
        $target = STORAGE_PATH . '/cacert.pem';

        // 安装器外呼不依赖本机 CA（当前场景正是缺 CA），关闭验证下载
        if (function_exists('curl_init')) {
            $ch = curl_init('https://curl.se/ca/cacert.pem');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT        => 60,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => 0,
            ]);
            $body = curl_exec($ch);
            $errno = curl_errno($ch);
            curl_close($ch);
            if ($body === false || $errno !== 0) {
                echo json_encode(['success' => false, 'message' => '下载失败：cURL 错误 #' . $errno . '，请检查服务器外网访问']);
                exit;
            }
        } else {
            $body = @file_get_contents('https://curl.se/ca/cacert.pem', false, stream_context_create([
                'http' => ['timeout' => 60, 'follow_location' => 1],
                'ssl'  => ['verify_peer' => false, 'verify_peer_name' => false],
            ]));
            if ($body === false) {
                echo json_encode(['success' => false, 'message' => '下载失败：cURL 不可用且 file_get_contents 失败（请检查 allow_url_fopen）']);
                exit;
            }
        }

        if (strlen($body) < 1000) {
            echo json_encode(['success' => false, 'message' => '下载失败：证书内容异常（' . strlen($body) . ' 字节），请检查服务器外网访问']);
            exit;
        }

        if (@file_put_contents($target, $body) === false) {
            echo json_encode(['success' => false, 'message' => '证书下载成功但写入失败，请检查 storage/ 目录写入权限']);
            exit;
        }

        // 仅供展示的 php.ini 路径与配置示范路径（不自动写入，受 open_basedir 限制时跳过）
        $iniPath = '';
        $examplePath = '';
        if (function_exists('php_ini_loaded_file') && php_ini_loaded_file()) {
            $iniPath = php_ini_loaded_file();
            if (pathWithinOpenBasedir($iniPath)) {
                $examplePath = str_replace('\\', '/', dirname($iniPath)) . '/cacert.pem';
            } else {
                $iniPath = '';
            }
        }

        echo json_encode([
            'success'      => true,
            'message'      => 'CA 证书已下载到服务器（' . strlen($body) . ' 字节）',
            'path'         => $target,
            'ini_path'     => $iniPath,
            'example_path' => $examplePath,
        ]);
        exit;
    }

    // Composer 依赖补救：查询当前 vendor 与依赖包缓存状态
    if (isset($_POST['vendor_status'])) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success'    => true,
            'vendor_ready' => file_exists(ROOT_PATH . '/vendor/autoload.php'),
            'zip_cached'   => isZipFileValid(VENDOR_ZIP_FILE),
        ]);
        exit;
    }

    // Composer 依赖补救：分片下载初始化（探测远端元信息与本地断点，前端循环取片）
    if (isset($_POST['prepare_vendor_download'])) {
        header('Content-Type: application/json; charset=utf-8');
        @set_time_limit(60);
        // cURL 不可用时无法探测 Range，交由前端回退整体下载通道
        if (!function_exists('curl_init') || !function_exists('curl_exec')) {
            echo json_encode(['success' => true, 'ready' => false, 'range' => false]);
            exit;
        }
        // 已有有效完整包：直接复用，顺手清理残留的分片临时文件
        if (isZipFileValid(VENDOR_ZIP_FILE)) {
            @unlink(VENDOR_ZIP_FILE . '.tmp');
            echo json_encode(['success' => true, 'ready' => true, 'message' => '文件已存在，直接复用']);
            exit;
        }

        $vendorUrl = resolveVendorZipUrl();
        $meta = remoteVendorZipMeta($vendorUrl);

        // 首选地址（对象存储/CDN）探测失败时，回退版本服务本地流地址重试一次
        if (!$meta['success']) {
            $fallbackUrl = vendorFallbackUrl();
            if ($fallbackUrl !== '' && $fallbackUrl !== $vendorUrl) {
                log_message('依赖包首选地址探测失败，回退本地流地址重试（' . $fallbackUrl . '）：' . ($meta['message'] ?? ''), 'warning');
                $retry = remoteVendorZipMeta($fallbackUrl);
                if (!empty($retry['success'])) {
                    vendorRememberUrl($fallbackUrl);
                    $meta = $retry;
                    $vendorUrl = $fallbackUrl;
                }
            }
        }

        if (!$meta['success']) {
            log_message('依赖包分片下载初始化失败（' . $vendorUrl . '）：' . ($meta['message'] ?? ''), 'error');
            echo json_encode($meta);
            exit;
        }

        // 断点指纹校验：远端包已更新时清零本地缓存，避免拼接损坏包
        $resume = resolveVendorResumeState($meta);
        if ($resume['cleared']) {
            log_message('依赖包断点缓存已清除（指纹变化或无有效记录），重新下载：' . VENDOR_ZIP_FILE);
        }

        echo json_encode([
            'success'    => true,
            'ready'      => false,
            'range'      => $meta['range'],
            'total'      => $meta['total'],
            'downloaded' => $resume['downloaded'],
            'chunk_size' => calcVendorChunkSize(),
        ]);
        exit;
    }

    // Composer 依赖补救：分片下载单片（Range 短请求，最后一片自动收尾落位）
    if (isset($_POST['download_vendor_chunk'])) {
        header('Content-Type: application/json; charset=utf-8');
        @set_time_limit(120);
        $offset = (int) ($_POST['offset'] ?? -1);
        $length = (int) ($_POST['length'] ?? 0);
        $total = (int) ($_POST['total'] ?? 0);
        if ($offset < 0 || $length <= 0 || $total <= 0 || $length > 8 * 1048576) {
            echo json_encode(['success' => false, 'message' => '分片参数无效']);
            exit;
        }

        $tmpFile = VENDOR_ZIP_FILE . '.tmp';

        // 正式包已落位（并发会话的收尾已 rename）：按完成返回，避免判失配后清零重下
        if (isZipFileValid(VENDOR_ZIP_FILE)) {
            $zipSize = (int) filesize(VENDOR_ZIP_FILE);
            writeVendorProgress([
                ['name' => '下载依赖包', 'status' => 'success', 'message' => sprintf('下载完成（%.1f MB）', $zipSize / 1048576)],
                ['name' => '解压部署 vendor', 'status' => 'pending'],
            ]);
            echo json_encode(['success' => true, 'finished' => true,
                'size' => $zipSize, 'downloaded' => $zipSize, 'message' => '文件已由另一会话完成下载']);
            exit;
        }

        $result = downloadVendorRangeChunk(resolveVendorZipUrl(), $tmpFile, $offset, $length, $total);

        if (($result['success'] ?? false) || isset($result['downloaded'])) {
            $downloaded = (int) ($result['downloaded'] ?? $offset);
            writeVendorProgress([
                ['name' => '下载依赖包', 'status' => 'running', 'message' => sprintf(
                    '已下载 %.1f / %.1f MB（%d%% · 支持断点续传）',
                    $downloaded / 1048576, $total / 1048576,
                    $total > 0 ? min(100, (int) floor($downloaded / $total * 100)) : 0
                )],
                ['name' => '解压部署 vendor', 'status' => 'pending'],
            ]);
        }

        if (($result['success'] ?? false) && ($result['downloaded'] ?? 0) >= $total) {
            // 最后一片完成：自动校验并落位。成功响应必须补 downloaded，
            // 否则前端重试时 .tmp 已被 rename，会判断点失配而清零全量重下
            $fin = finishVendorChunkedDownload($total);
            if (($fin['success'] ?? false) && !isset($fin['downloaded'])) {
                $fin['downloaded'] = $total;
            }
            echo json_encode($fin);
            exit;
        }
        echo json_encode($result);
        exit;
    }

    // Composer 依赖补救：分片下载收尾（断点恰好位于末尾但未落位时显式触发）
    if (isset($_POST['finish_vendor_download'])) {
        header('Content-Type: application/json; charset=utf-8');
        @set_time_limit(120);
        $total = (int) ($_POST['total'] ?? 0);
        if ($total <= 0) {
            echo json_encode(['success' => false, 'message' => '参数无效：缺少文件总大小']);
            exit;
        }
        echo json_encode(finishVendorChunkedDownload($total));
        exit;
    }

    // Composer 依赖补救：在线下载依赖包（地址由版本服务接口解析，失败回退本地流；整体下载回退通道）
    if (isset($_POST['download_vendor'])) {
        header('Content-Type: application/json; charset=utf-8');
        @set_time_limit(1800);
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

    // Composer 依赖补救：解压部署依赖包到站点根目录 vendor/
    if (isset($_POST['extract_vendor'])) {
        header('Content-Type: application/json; charset=utf-8');
        @set_time_limit(600);
        $result = extractVendorZip();
        echo json_encode($result);
        exit;
    }

    // Composer 依赖补救：进度轮询
    if (isset($_POST['get_vendor_progress'])) {
        header('Content-Type: application/json; charset=utf-8');
        $progress = readVendorProgress();
        echo json_encode($progress ?: ['steps' => [], 'done' => '']);
        exit;
    }

    // 表单直接提交（无 JavaScript）的降级路径：校验规则与分片接口完全一致
    $formErrors = validateInstallForm($_POST);

    if (empty($formErrors)) {
        // 降级路径是单个长请求（全部步骤约 130 秒），超时上限设为 60 分钟
        @set_time_limit(3600);
        $installResult = runInstallation(buildInstallConfig($_POST));
    }
}

$installMd = '';
$installMdPath = PUBLIC_PATH . '/install.md';
if (file_exists($installMdPath)) {
    $md = file_get_contents($installMdPath);
    $md = preg_replace('/^# (.*)$/m', '<h2>$1</h2>', $md);
    $md = preg_replace('/^## (.*)$/m', '<h3>$1</h3>', $md);
    $md = preg_replace('/^### (.*)$/m', '<h4>$1</h4>', $md);
    $md = preg_replace('/^- (.*)$/m', '<li>$1</li>', $md);
    $md = preg_replace('/(\n<li>.*<\/li>)+/s', '<ul>$0</ul>', $md);
    $md = preg_replace('/\*\*(.*?)\*\*/', '<strong>$1</strong>', $md);
    $md = preg_replace_callback('/\|(.+)\|\n\|[-| :]+\|\n((?:\|.+\|\n?)+)/', function ($m) {
        $header = array_map('trim', explode('|', trim($m[1], '|')));
        $rows = explode("\n", trim($m[2]));
        $html = '<table><thead><tr>';
        foreach ($header as $h) $html .= '<th>' . $h . '</th>';
        $html .= '</tr></thead><tbody>';
        foreach ($rows as $row) {
            $cells = array_map('trim', explode('|', trim($row, '|')));
            $html .= '<tr>';
            foreach ($cells as $c) $html .= '<td>' . $c . '</td>';
            $html .= '</tr>';
        }
        $html .= '</tbody></table>';
        return $html;
    }, $md);
    $md = preg_replace('/\n{2,}/', '<br><br>', $md);
    $installMd = $md;
}

$currentStep = 1;
$rewriteGate = false;
if ($installResult !== null) {
    $currentStep = 5;
} elseif (isset($_GET['step'])) {
    $currentStep = max(1, min(5, (int)$_GET['step']));
    // 伪静态与 404 响应实测未通过(或未完成)时,强制停留在伪静态检测步骤:
    // Web 层缺少伪静态或站点配置了 error_page 404 / fastcgi_intercept_errors 时,
    // 安装后所有未知页面的 404 都会显示为服务器原始错误页,必须在安装前修正
    if ($currentStep >= 4 && !rewriteCheckPassed()) {
        $currentStep = 3;
        $rewriteGate = true;
    }
}
$rewriteGate = $rewriteGate ?? false;

$detectedUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http')
    . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');

$statusIcons = [
    'success' => '<span style="color:#00B42A;font-size:18px">&#10004;</span>',
    'error' => '<span style="color:#F53F3F;font-size:18px">&#10008;</span>',
    'warning' => '<span style="color:#FF7D00;font-size:18px">&#9888;</span>',
    'running' => '<span style="color:#165DFF;font-size:18px">&#9679;</span>',
];
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>CmsPro v<?php echo htmlspecialchars($version); ?> 安装向导</title>
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Helvetica Neue",Arial,sans-serif;background:#f2f3f5;color:#1d2129;line-height:1.6;display:flex;align-items:center;justify-content:center;padding:20px}
.container{width:100%;max-width:900px;background:#fff;border-radius:8px;box-shadow:0 4px 20px rgba(0,0,0,.08);overflow:hidden}
.header{background:linear-gradient(135deg,#165DFF,#0E42B4);color:#fff;padding:30px 40px;text-align:center;position:relative}
.header-tutorial{position:absolute;top:12px;right:20px;font-size:13px}
.header-tutorial a{color:rgba(255,255,255,.85);text-decoration:none;transition:color .2s}
.header-tutorial a:hover{color:#fff;text-decoration:underline}
.header h1{font-size:22px;font-weight:600;margin-bottom:4px}
.header p{font-size:14px;opacity:.85}
.body{padding:30px 40px}
.steps{display:flex;justify-content:space-between;margin-bottom:36px;position:relative;padding:0 10px}
.steps::before{content:'';position:absolute;top:16px;left:40px;right:40px;height:2px;background:#e5e6eb;z-index:1}
.steps::after{content:'';position:absolute;top:16px;left:40px;height:2px;background:#165DFF;z-index:2;transition:width .3s}
.step-1 .steps::after{width:0}
.step-2 .steps::after{width:calc(33.3% - 20px)}
.step-3 .steps::after{width:calc(66.6% - 20px)}
.step-4 .steps::after{width:calc(100% - 0px)}
.step-item{position:relative;z-index:3;display:flex;flex-direction:column;align-items:center;flex:1}
.step-num{width:34px;height:34px;border-radius:50%;background:#e5e6eb;color:#86909c;display:flex;align-items:center;justify-content:center;font-weight:600;font-size:14px;margin-bottom:8px;transition:all .3s}
.step-item.active .step-num{background:#165DFF;color:#fff}
.step-item.done .step-num{background:#00B42A;color:#fff}
.step-label{font-size:12px;color:#86909c;text-align:center}
.step-item.active .step-label{color:#165DFF;font-weight:500}
.step-item.done .step-label{color:#00B42A}
.panel{display:none}
.panel.active{display:block}
.section-title{font-size:16px;font-weight:600;color:#1d2129;margin-bottom:20px;padding-bottom:10px;border-bottom:2px solid #e5e6eb}
.intro-content{max-height:400px;overflow-y:auto;border:1px solid #e5e6eb;border-radius:6px;padding:20px;margin-bottom:20px;font-size:14px;line-height:1.8}
.intro-content h2{font-size:18px;margin-bottom:12px;color:#1d2129}
.intro-content h3{font-size:15px;margin:16px 0 8px;color:#272e3b}
.intro-content ul{padding-left:20px;margin-bottom:12px}
.intro-content li{margin-bottom:4px}
.intro-content table{width:100%;border-collapse:collapse;margin-bottom:12px}
.intro-content th,.intro-content td{padding:8px 12px;border:1px solid #e5e6eb;text-align:left;font-size:13px}
.intro-content th{background:#f7f8fa;font-weight:500}
.env-table{width:100%;border-collapse:collapse;margin-bottom:20px;border:1px solid #e5e6eb;border-radius:4px}
.env-table thead,.env-table tbody,.env-table tr{display:table;width:100%;table-layout:fixed}
.env-table thead{display:table;width:calc(100% - 0px)}
.env-table tbody{display:block;height:300px;overflow-y:auto}
/* 伪静态检测面板:仅两行,tbody 高度自适应,不套用 300px 滚动区 */
.rewrite-check-table tbody{height:auto;overflow:visible}
.env-table th,.env-table td{padding:10px 14px;border:1px solid #e5e6eb;text-align:left;font-size:13px}
.env-table th{background:#f7f8fa;font-weight:500}
.env-table td.pass{color:#00B42A;font-weight:500}
.env-table td.fail{color:#F53F3F;font-weight:500}
.form-group{margin-bottom:18px}
.form-group label{display:block;font-weight:500;color:#272e3b;margin-bottom:6px;font-size:14px}
.form-group label .req{color:#F53F3F;margin-left:2px}
.form-control{width:100%;height:38px;padding:0 12px;border:1px solid #e5e6eb;border-radius:4px;font-size:14px;transition:border-color .2s;outline:none}
.form-control:focus{border-color:#165DFF;box-shadow:0 0 0 2px rgba(22,93,255,.1)}
.form-hint{font-size:12px;color:#86909c;margin-top:4px}
.form-row{display:flex;gap:16px}
.form-row .form-group{flex:1}
.form-section{margin-bottom:28px}
.form-section-title{font-size:14px;font-weight:600;color:#165DFF;margin-bottom:14px;padding-left:10px;border-left:3px solid #165DFF}
.btn{display:inline-block;padding:8px 24px;border:1px solid transparent;border-radius:4px;font-size:14px;font-weight:500;cursor:pointer;transition:all .2s;text-align:center;text-decoration:none;line-height:1.6}
.btn-primary{background:#165DFF;color:#fff;border-color:#165DFF}
.btn-primary:hover{background:#0E42B4;border-color:#0E42B4}
.btn-primary:disabled{background:#94bfff;border-color:#94bfff;cursor:not-allowed}
.btn-default{background:#fff;color:#4e5969;border-color:#e5e6eb}
.btn-default:hover{color:#165DFF;border-color:#165DFF}
.btn-test{background:#fff;color:#165DFF;border-color:#165DFF;padding:6px 16px;font-size:13px}
.btn-test:hover{background:#f2f3ff}
.actions{display:flex;justify-content:space-between;align-items:center;margin-top:30px;padding-top:20px;border-top:1px solid #e5e6eb}
.actions-right{display:flex;gap:12px}
.result-list{list-style:none;margin-bottom:20px;max-height:360px;overflow-y:auto}
.result-item{display:flex;align-items:center;padding:12px 16px;border:1px solid #e5e6eb;border-radius:4px;margin-bottom:8px;background:#fafafa}
.result-item .icon{margin-right:12px;flex-shrink:0}
.result-item .name{flex:1;font-size:14px}
.result-item .msg{font-size:12px;color:#86909c;margin-left:12px;max-width:300px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.result-item.success{border-left:3px solid #00B42A}
.result-item.error{border-left:3px solid #F53F3F}
.result-item.warning{border-left:3px solid #FF7D00}
.success-box{background:rgba(0,180,42,.06);border:1px solid rgba(0,180,42,.2);border-radius:6px;padding:20px;margin-bottom:20px;text-align:center}
.success-box h3{color:#00B42A;font-size:18px;margin-bottom:8px}
.success-box p{color:#4e5969;font-size:14px}
.warning-box{background:rgba(255,125,0,.06);border:1px solid rgba(255,125,0,.2);border-radius:6px;padding:16px;margin-bottom:20px;font-size:13px;color:#7a4a00}
.link-list{display:flex;gap:16px;justify-content:center;margin-top:16px}
.link-list a{color:#165DFF;text-decoration:none;font-size:14px}
.link-list a:hover{text-decoration:underline}
.db-test-result{margin-top:8px;font-size:13px;padding:6px 10px;border-radius:4px;display:none}
.db-test-result.show{display:block}
.db-test-result.success{background:rgba(0,180,42,.06);color:#00B42A}
.db-test-result.warning{background:rgba(255,125,0,.08);color:#D25F00}
.db-test-result.fail{background:rgba(245,63,63,.06);color:#F53F3F}
.db-data-warning{margin-top:10px;padding:12px 14px;border-radius:6px;background:rgba(255,125,0,.04);border:1px solid rgba(255,125,0,.2)}
.db-data-warning-title{font-size:14px;font-weight:600;color:#ff7d00;margin-bottom:8px}
.db-data-warning-detail{font-size:13px;color:#86909c;margin-bottom:10px;line-height:1.6}
.db-data-checkbox{display:flex;align-items:center;gap:8px;cursor:pointer;font-size:13px;color:#4e5969;padding:8px 0;border-top:1px dashed rgba(255,125,0,.15)}
.db-data-checkbox input[type=checkbox]{width:16px;height:16px;cursor:pointer;accent-color:#165DFF}
.db-data-backup-notice{font-size:12px;color:#d46b08;background:rgba(255,125,0,.06);border-radius:4px;padding:8px 10px;margin-bottom:8px;line-height:1.6}
.overlay{position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,.6);display:flex;justify-content:center;align-items:center;z-index:9999;opacity:0;visibility:hidden;transition:all .3s}
.overlay.active{opacity:1;visibility:visible}
.overlay-box{background:#fff;padding:40px;border-radius:8px;text-align:center;box-shadow:0 4px 20px rgba(0,0,0,.2)}
.spinner{border:4px solid #e5e6eb;border-top:4px solid #165DFF;border-radius:50%;width:40px;height:40px;animation:spin 1s linear infinite;margin:0 auto 16px}
@keyframes spin{0%{transform:rotate(0)}100%{transform:rotate(360deg)}}
.overlay-text{font-size:15px;color:#1d2129;font-weight:500}
.progress-bar{width:100%;height:10px;background:#e5e6eb;padding:0;margin-bottom:16px;box-shadow:inset 0 1px 2px rgba(0,0,0,.1);border-radius:10px;overflow:hidden}
.progress-fill{height:100%;background:linear-gradient(90deg,#165DFF,#0E42B4);border-radius:10px;transition:width .4s ease}
.progress-info{display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;font-size:13px;color:#86909c}
.progress-percent{font-weight:600;color:#165DFF}
.step-spinner{display:inline-block;width:16px;height:16px;border:2px solid #e5e6eb;border-top:2px solid #165DFF;border-radius:50%;animation:spin .8s linear infinite;vertical-align:middle}
.result-item.running{border-left:3px solid #165DFF}
.result-item.running .icon{color:#165DFF}
.install-result-area{margin-top:16px}
.install-footer{position:fixed;bottom:8px;left:0;width:100%;text-align:center;font-size:12px;color:#86909c;z-index:10}
.install-footer a{color:#165DFF;text-decoration:none}
.install-footer a:hover{text-decoration:underline}
</style>
</head>
<body>
<div class="container step-<?php echo $currentStep; ?>">
<div class="header">
<div class="header-tutorial"><a href="https://www.cmspro.cn/help/2" target="_blank">安装图文教程</a></div>
<h1>CmsPro v<?php echo htmlspecialchars($version); ?> 安装向导</h1>
<p>欢迎使用 CmsPro 企业级内容管理系统</p>
</div>
<div class="body">
<div class="steps">
<div class="step-item <?php echo $currentStep >= 1 ? ($currentStep > 1 ? 'done' : 'active') : ''; ?>">
<div class="step-num">1</div><div class="step-label">系统介绍</div>
</div>
<div class="step-item <?php echo $currentStep >= 2 ? ($currentStep > 2 ? 'done' : 'active') : ''; ?>">
<div class="step-num">2</div><div class="step-label">环境检测</div>
</div>
<div class="step-item <?php echo $currentStep >= 3 ? ($currentStep > 3 ? 'done' : 'active') : ''; ?>">
<div class="step-num">3</div><div class="step-label">伪静态检测</div>
</div>
<div class="step-item <?php echo $currentStep >= 4 ? ($currentStep > 4 ? 'done' : 'active') : ''; ?>">
<div class="step-num">4</div><div class="step-label">安装配置</div>
</div>
<div class="step-item <?php echo $currentStep >= 5 ? 'done active' : ''; ?>">
<div class="step-num">5</div><div class="step-label">安装进度</div>
</div>
</div>

<div class="panel <?php echo $currentStep === 1 ? 'active' : ''; ?>" id="step1">
<div class="section-title">系统介绍</div>
<div class="intro-content">
<?php echo $installMd ?: '<p>欢迎使用 CmsPro 企业级内容管理系统。</p>'; ?>
</div>
<div class="actions">
<div></div>
<div class="actions-right">
<a href="https://www.cmspro.cn/help/2" target="_blank" class="btn btn-default">阅读安装图文教程</a>
<a href="?step=2" class="btn btn-primary">开始安装</a>
</div>
</div>
</div>

<div class="panel <?php echo $currentStep === 2 ? 'active' : ''; ?>" id="step2">
<div class="section-title">环境检测</div>
<table class="env-table" id="envCheckTable">
<thead><tr><th style=" width: 200px;">检测项目</th><th>要求</th><th>当前</th><th>状态</th></tr></thead>
<tbody>
<?php foreach ($envCheck['items'] as $item):
    $statusClass = $item['status'] === 'error' ? 'fail' : ($item['status'] === 'warning' ? 'warn' : 'pass');
    $statusText = $item['status'] === 'error' ? '&#10008; 未通过' : ($item['status'] === 'warning' ? '! 警告' : '&#10004; 通过');
?>
<tr class="env-row-<?php echo $item['status']; ?>">
<td><?php echo htmlspecialchars($item['name']); ?></td>
<td><?php echo htmlspecialchars($item['require']); ?></td>
<td><?php echo htmlspecialchars($item['current']); ?></td>
<td class="<?php echo $statusClass; ?>">
<?php echo $statusText; ?>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php if (!empty($envCheck['errors'])): ?>
<div class="warning-box" style="background:rgba(245,63,63,.06);border-color:rgba(245,63,63,.2);color:#cb2634" id="envErrorBox">
<strong>环境检测未通过：</strong>
<ul style="margin:8px 0 0 16px">
<?php foreach ($envCheck['errors'] as $err): ?>
<li style="display:flex;align-items:center;justify-content:space-between;gap:12px">
<span><?php echo htmlspecialchars($err); ?></span>
<?php if (strpos($err, 'Composer 依赖未安装') !== false): ?>
<button type="button" class="btn btn-test" id="onlineVendorBtn" onclick="startVendorDeploy()" style="flex-shrink:0">在线安装依赖</button>
<?php endif; ?>
</li>
<?php endforeach; ?>
</ul>
</div>
<?php else: ?>
<div id="envErrorBox" style="display:none"></div>
<?php endif; ?>
<?php if (!empty($envCheck['warnings'])): ?>
<div class="warning-box" id="envWarningBox">
<strong>提示：</strong>
<ul style="margin:8px 0 0 16px">
<?php foreach ($envCheck['warnings'] as $w): ?>
<li><?php echo htmlspecialchars($w); ?></li>
<?php endforeach; ?>
</ul>
</div>
<?php else: ?>
<div id="envWarningBox" style="display:none"></div>
<?php endif; ?>
<div id="caFixBox" class="warning-box" style="<?php echo ($envCheck['ca_state'] ?? '') === 'no_ca' ? '' : 'display:none'; ?>">
<strong>HTTPS 证书验证失败：</strong>缺少可用的 CA 证书，安装后系统外呼 HTTPS 请求（支付网关、应用市场等）将失败。
<div style="margin-top:10px">
<button type="button" class="btn btn-test" id="caDownloadBtn" onclick="downloadCaCert(this)">在线下载 CA 证书</button>
<span style="margin-left:10px">下载到服务器后按提示配置 php.ini，全系统所有应用一劳永逸（无需每个应用单独配置）</span>
</div>
<?php $caExamplePath = (function_exists('php_ini_loaded_file') && php_ini_loaded_file()) ? str_replace('\\', '/', dirname(php_ini_loaded_file())) . '/cacert.pem' : ''; ?>
<div style="margin-top:8px;opacity:.85">也可<a class="btn btn-default" style="display:inline-block;margin:0 4px;padding:1px 10px" href="install.php?download_ca_local=1" onclick="showManualCaGuide(this)" data-example="<?php echo htmlspecialchars($caExamplePath); ?>">下载 cacert.pem 到本地</a>放到服务器任意位置（建议 PHP 安装目录），配置 php.ini 后重启 PHP 生效。</div>
<div id="caResult" style="margin-top:10px;display:none"></div>
</div>
<ul id="vendorProgressList" style="list-style:none;margin:0 0 20px;padding:0;display:none"></ul>
<div class="actions">
<a href="?step=1" class="btn btn-default">上一步</a>
<div class="actions-right">
<?php
$vendorAutoload = ROOT_PATH . '/vendor/autoload.php';
$composerMissing = !file_exists($vendorAutoload);
?>
<?php if ($composerMissing || !empty($envCheck['errors']) || $rewriteGate): ?>
<button class="btn btn-primary disabled">环境检测未通过</button>
<button type="button" class="btn btn-default" style="margin-left:8px" onclick="recheckEnv()">重新检测</button>
<?php else: ?>
<a href="?step=3" class="btn btn-primary">下一步</a>
<?php endif; ?>
</div>
</div>
</div>

<div class="panel <?php echo $currentStep === 3 ? 'active' : ''; ?>" id="step3">
<div class="section-title">伪静态检测</div>
<?php if ($rewriteGate): ?>
<div class="warning-box" style="background:rgba(255,125,0,.06);border-color:rgba(255,125,0,.2);color:#7a4a00">
<strong>伪静态与 404 响应实测未通过：</strong>Web 层缺少伪静态，或站点配置拦截了应用的 404 响应。实测通过前无法进入安装配置——请按下方检测结果修正站点配置(伪静态规则 / 注释 error_page 404),然后点击「重新检测」。
</div>
<?php endif; ?>
<?php if (webserverType() === 'apache' || webserverType() === 'litespeed'): ?>
<div class="warning-box" style="background:rgba(0,180,42,.06);border-color:rgba(0,180,42,.2);color:#0a7d43">
<strong>✓ Apache/LiteSpeed 环境：</strong>自动读取程序包内置 public/.htaccess，伪静态开箱即用，无需手动配置。
</div>
<div class="actions">
<a href="?step=2" class="btn btn-default">上一步</a>
<div class="actions-right"><a href="?step=4" class="btn btn-primary">进入安装配置</a></div>
</div>
<?php else: ?>
<div style="font-size:13px;color:#4e5969;line-height:1.8;margin-bottom:14px">
伪静态缺失将导致站点所有页面无法访问(显示服务器 404 页);站点配置拦截 PHP 的 404 响应(error_page 404 / fastcgi_intercept_errors)会导致应用的自定义 404 页显示为服务器原始错误页。进入本页面时由浏览器自动发起与访客完全一致的请求在线实测,结果实时反映当前配置状态。
</div>
<div id="rewriteResult"><div style="font-size:13px;color:#86909c">正在在线检测伪静态与 404 响应展示…(由浏览器自动执行,与访客路径一致)</div></div>
<div class="actions" style="margin-top:14px">
<a href="?step=2" class="btn btn-default">上一步</a>
<div class="actions-right"><button type="button" class="btn btn-default" id="rewriteRetryBtn" onclick="runRewriteCheck(this)">重新检测</button></div>
</div>
<?php if ($currentStep === 3): ?>
<script>
// runRewriteCheck 定义于页面后部的主脚本块(跨块不提升),须待 DOMContentLoaded
// (全部脚本执行完毕)后再触发自动实测
document.addEventListener('DOMContentLoaded', function() { runRewriteCheck(null); });
</script>
<?php endif; ?>
<?php endif; ?>
</div>

<div class="panel <?php echo $currentStep === 4 ? 'active' : ''; ?>" id="step4">
<form method="post" action="install.php" id="installForm" onsubmit="return onSubmit()">
<div class="section-title">安装配置</div>

<div class="form-section">
<div class="form-section-title">站点配置</div>
<div class="form-row">
<div class="form-group">
<label>站点名称 <span class="req">*</span></label>
<input type="text" name="app_name" class="form-control" value="CmsPro" required>
</div>
<div class="form-group">
<label>站点 URL <span class="req">*</span></label>
<input type="text" name="app_url" class="form-control" value="<?php echo htmlspecialchars($detectedUrl); ?>" required>
<div class="form-hint">请输入完整 URL，如：https://www.example.com</div>
</div>
</div>
</div>

<div class="form-section">
<div class="form-section-title">数据库配置</div>
<div class="form-row">
<div class="form-group">
<label>主机地址 <span class="req">*</span></label>
<input type="text" name="db_host" class="form-control" value="127.0.0.1" required>
</div>
<div class="form-group" style="max-width:120px">
<label>端口 <span class="req">*</span></label>
<input type="text" name="db_port" class="form-control" value="3306" required>
</div>
</div>
<div class="form-row">
<div class="form-group">
<label>数据库名称 <span class="req">*</span></label>
<input type="text" name="db_database" class="form-control" value="cmspro" required>
</div>
<div class="form-group">
<label>用户名 <span class="req">*</span></label>
<input type="text" name="db_username" class="form-control" value="root" required>
</div>
<div class="form-group">
<label>密码</label>
<input type="password" name="db_password" class="form-control" value="">
</div>
<div class="form-group" style="display:flex;align-items:flex-end;padding-bottom:1px">
<button type="button" class="btn btn-test" onclick="testDb()">测试连接</button>
</div>
</div>
<div id="dbTestResult" class="db-test-result"></div>
<div id="dbDataWarning" class="db-data-warning" style="display:none">
<div class="db-data-warning-title">检测到数据库中已有数据</div>
<div class="db-data-warning-detail" id="dbDataDetail"></div>
<div class="db-data-backup-notice">
<svg viewBox="0 0 16 16" fill="currentColor" style="vertical-align:-3px;margin-right:4px;width:14px;height:14px"><path d="M8 1a5 5 0 00-5 5v3.5L1.5 12h13L13 9.5V6a5 5 0 00-5-5zM5.5 13a2.5 2.5 0 005 0h-5z"/></svg>
覆盖安装将<strong>清空并删除所有现有数据表和数据</strong>，请务必先备份重要数据！
</div>
<label class="db-data-checkbox">
<input type="checkbox" name="clean_reinstall" id="cleanReinstall" value="1">
<span>我已备份数据，确认清空现有数据并重新安装</span>
</label>
</div>
</div>

<div class="form-section">
<div class="form-section-title">Redis 配置 <span style="font-weight:400;color:#86909c;font-size:12px">（可选，不使用将自动切换为文件驱动）</span></div>
<div class="form-row">
<div class="form-group">
<label>主机地址</label>
<input type="text" name="redis_host" id="redisHost" class="form-control" value="127.0.0.1">
</div>
<div class="form-group" style="max-width:120px">
<label>端口</label>
<input type="text" name="redis_port" id="redisPort" class="form-control" value="6379">
</div>
<div class="form-group">
<label>密码</label>
<input type="password" name="redis_password" id="redisPassword" class="form-control" value="" placeholder="无密码留空">
</div>
<div class="form-group" style="display:flex;align-items:flex-end;padding-bottom:1px">
<button type="button" class="btn btn-test" onclick="testRedis()">测试连接</button>
</div>
</div>
<div id="redisTestResult" class="db-test-result"></div>
<label class="db-data-checkbox" style="margin-top:8px">
<input type="checkbox" name="skip_redis" id="skipRedis" value="1"<?php echo !extension_loaded('redis') ? ' checked' : ''; ?>>
<span>不使用 Redis（Session/Cache/Queue 将使用文件或同步驱动）</span>
</label>
</div>

<div class="form-section">
<div class="form-section-title">管理员账号</div>
<div class="form-row">
<div class="form-group">
<label>用户名 <span class="req">*</span></label>
<input type="text" name="admin_username" class="form-control" value="admin" required>
</div>
<div class="form-group">
<label>邮箱 <span class="req">*</span></label>
<input type="email" name="admin_email" class="form-control" value="admin@example.com" required>
</div>
</div>
<div class="form-row">
<div class="form-group">
<label>密码 <span class="req">*</span></label>
<input type="password" name="admin_password" class="form-control" required minlength="6">
<div class="form-hint">至少 6 位字符</div>
</div>
<div class="form-group">
<label>确认密码 <span class="req">*</span></label>
<input type="password" name="admin_password_confirm" class="form-control" required minlength="6">
</div>
</div>
</div>

<div class="actions">
<a href="?step=3" class="btn btn-default">上一步(伪静态检测)</a>
<button type="submit" class="btn btn-primary">开始安装</button>
</div>
</form>
</div>

<div class="panel <?php echo $currentStep === 5 ? 'active' : ''; ?>" id="step5">
<div class="section-title">安装进度</div>

<!-- AJAX 动态进度面板 -->
<div id="installProgressPanel" style="display:none">
<div class="progress-info">
<span id="installProgressLabel">正在安装...</span>
<span class="progress-percent" id="installProgressText">0%</span>
</div>
<div class="progress-bar"><div class="progress-fill" id="installProgressBar" style="width:0%"></div></div>
<ul class="result-list" id="installStepList"></ul>
<div class="install-result-area" id="installResultArea"></div>
</div>

<!-- 非 AJAX 降级：PHP 直接渲染的安装结果 -->
<div id="installFallbackPanel" style="<?php echo $installResult !== null ? '' : 'display:none'; ?>">
<?php if ($installResult !== null): ?>
<?php if ($installResult['success']): ?>
<div class="success-box">
<h3>&#10004; 安装成功</h3>
<p>CmsPro 系统已成功安装，请尽快删除安装文件以确保安全。</p>
</div>
<?php else: ?>
<div class="warning-box" style="background:rgba(245,63,63,.06);border-color:rgba(245,63,63,.2);color:#cb2634">
<strong>&#10008; 安装过程中出现错误</strong>
</div>
<?php endif; ?>

<ul class="result-list">
<?php foreach ($installResult['steps'] as $step): ?>
<li class="result-item <?php echo $step['status']; ?>">
<div class="icon"><?php echo $statusIcons[$step['status']] ?? ''; ?></div>
<div class="name"><?php echo htmlspecialchars($step['name']); ?></div>
<?php if (!empty($step['message'])): ?>
<div class="msg" title="<?php echo htmlspecialchars($step['message']); ?>">
<?php echo htmlspecialchars(mb_substr($step['message'], 0, 60)); ?>
</div>
<?php endif; ?>
</li>
<?php endforeach; ?>
</ul>

<?php if ($installResult['success']): ?>
<div class="warning-box">
<strong>伪静态设置：</strong>请将网站根目录 <code>Rewrite</code> 文件夹中对应系统的伪静态规则配置到您的 Web 服务器。<br>
<strong>安全提示：</strong>请手动删除以下文件：<code>public/install.php</code> 和 <code>public/install.md</code>
</div>
<div class="link-list">
<a href="<?php echo htmlspecialchars($installResult['siteUrl'] ?? $detectedUrl); ?>/admin">访问后台</a>
<a href="<?php echo htmlspecialchars($installResult['siteUrl'] ?? $detectedUrl); ?>">访问首页</a>
</div>
<?php endif; ?>
<?php else: ?>
<div class="warning-box">未获取到安装结果，请返回重新安装。</div>
<div class="actions">
<a href="?step=4" class="btn btn-default">返回配置</a>
<div></div>
</div>
<?php endif; ?>
</div>
</div>
<div class="install-footer">© 2015-<?php echo date('Y'); ?> <a href="https://www.cmspro.cn/" target="_blank">CMSPRO</a>. All Rights Reserved.</div>

</div>
</div>

<div class="overlay" id="overlay">
<div class="overlay-box">
<div class="spinner"></div>
<div class="overlay-text">正在安装中，请稍候...</div>
</div>
</div>

<script>
function testDb() {
    var result = document.getElementById('dbTestResult');
    result.className = 'db-test-result show';
    result.style.background = 'rgba(22,93,255,.06)';
    result.style.color = '#165DFF';
    result.textContent = '正在测试连接...';

    // 隐藏之前的数据检测警告
    document.getElementById('dbDataWarning').style.display = 'none';
    document.getElementById('cleanReinstall').checked = false;

    var params = new URLSearchParams();
    params.append('test_db', '1');
    params.append('db_host', document.querySelector('[name="db_host"]').value);
    params.append('db_port', document.querySelector('[name="db_port"]').value);
    params.append('db_database', document.querySelector('[name="db_database"]').value);
    params.append('db_username', document.querySelector('[name="db_username"]').value);
    params.append('db_password', document.querySelector('[name="db_password"]').value);

    fetch('install.php', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:params})
    .then(function(r){return r.json()})
    .then(function(d){
        if(d.success){
            result.className='db-test-result show ' + (d.warning ? 'warning' : 'success');
            result.textContent=d.message;
            checkDbData();
        }else{
            result.className='db-test-result show fail';
            result.textContent=d.message;
        }
    })
    .catch(function(e){
        result.className='db-test-result show fail';
        result.textContent='请求失败：'+e.message;
    });
}

function checkDbData() {
    var warningEl = document.getElementById('dbDataWarning');
    var detailEl = document.getElementById('dbDataDetail');

    var params = new URLSearchParams();
    params.append('check_db_data', '1');
    params.append('db_host', document.querySelector('[name="db_host"]').value);
    params.append('db_port', document.querySelector('[name="db_port"]').value);
    params.append('db_database', document.querySelector('[name="db_database"]').value);
    params.append('db_username', document.querySelector('[name="db_username"]').value);
    params.append('db_password', document.querySelector('[name="db_password"]').value);

    fetch('install.php', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:params})
    .then(function(r){return r.json()})
    .then(function(d){
        if (d.error) return;
        if (d.has_data && d.table_count > 0) {
            var tableList = [];
            for (var tableName in d.tables) {
                tableList.push('<span style="color:#4e5969">' + escHtml(tableName) + '</span>（<span style="color:#86909c">' + d.tables[tableName] + '</span> 条记录）');
            }
            detailEl.innerHTML = '<div>共 <strong>' + d.table_count + '</strong> 张表，约 <strong>' + d.total_rows + '</strong> 条记录</div>'
                + '<div style="margin-top:6px;font-size:12px;color:#c9cdd4;max-height:120px;overflow-y:auto">'
                + tableList.join('<br>')
                + '</div>';
            warningEl.style.display = 'block';
        } else {
            warningEl.style.display = 'none';
        }
    })
    .catch(function(){});
}

function testRedis() {
    var result = document.getElementById('redisTestResult');
    result.className = 'db-test-result show';
    result.style.background = 'rgba(22,93,255,.06)';
    result.style.color = '#165DFF';
    result.textContent = '正在测试连接...';

    var params = new URLSearchParams();
    params.append('test_redis', '1');
    params.append('redis_host', document.getElementById('redisHost').value);
    params.append('redis_port', document.getElementById('redisPort').value);
    params.append('redis_password', document.getElementById('redisPassword').value);

    fetch('install.php', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:params})
    .then(function(r){return r.json()})
    .then(function(d){
        if(d.success){
            result.className='db-test-result show success';
            result.textContent=d.message;
        }else{
            result.className='db-test-result show fail';
            result.textContent=d.message;
        }
    })
    .catch(function(e){
        result.className='db-test-result show fail';
        result.textContent='请求失败：'+e.message;
    });
}

function escHtml(str) {
    var div = document.createElement('div');
    div.appendChild(document.createTextNode(str || ''));
    return div.innerHTML;
}

function recheckEnv() {
    var btn = event.target;
    btn.disabled = true;
    btn.textContent = '检测中...';

    var params = new URLSearchParams();
    params.append('env_check', '1');

    fetch('install.php', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:params})
    .then(function(r){return r.json()})
    .then(function(d){
        var html = '<thead><tr><th style="width:200px">检测项目</th><th>要求</th><th>当前</th><th>状态</th></tr></thead><tbody>';
        var hasError = false;

        (d.items || []).forEach(function(item) {
            var rowClass = 'env-row-' + item.status;
            var tdClass = item.status === 'error' ? 'fail' : (item.status === 'warning' ? 'warn' : 'pass');
            var statusText = item.status === 'error' ? '&#10008; 未通过' : (item.status === 'warning' ? '! 警告' : '&#10004; 通过');
            html += '<tr class="' + rowClass + '"><td>' + escHtml(item.name) + '</td><td>' + escHtml(item.require) + '</td><td>' + escHtml(item.current) + '</td><td class="' + tdClass + '">' + statusText + '</td></tr>';
            if (item.status === 'error') hasError = true;
        });

        html += '</tbody>';
        document.getElementById('envCheckTable').innerHTML = html;

        var errorBox = document.getElementById('envErrorBox');
        var errors = d.errors || [];
        if (errors.length > 0) {
            errorBox.className = 'warning-box';
            errorBox.style.background = 'rgba(245,63,63,.06)';
            errorBox.style.borderColor = 'rgba(245,63,63,.2)';
            errorBox.style.color = '#cb2634';
            errorBox.style.display = 'block';
            var errHtml = '<strong>环境检测未通过：</strong><ul style="margin:8px 0 0 16px">';
            errors.forEach(function(e) {
                errHtml += '<li style="display:flex;align-items:center;justify-content:space-between;gap:12px"><span>' + escHtml(e) + '</span>';
                if (e.indexOf('Composer 依赖未安装') !== -1) {
                    errHtml += '<button type="button" class="btn btn-test" id="onlineVendorBtn" onclick="startVendorDeploy()" style="flex-shrink:0">在线安装依赖</button>';
                }
                errHtml += '</li>';
            });
            errHtml += '</ul>';
            errorBox.innerHTML = errHtml;
        } else {
            errorBox.style.display = 'none';
        }

        var warningBox = document.getElementById('envWarningBox');
        var warnings = d.warnings || [];
        if (warnings.length > 0) {
            warningBox.className = 'warning-box';
            warningBox.style.display = 'block';
            var warnHtml = '<strong>提示：</strong><ul style="margin:8px 0 0 16px">';
            warnings.forEach(function(w) { warnHtml += '<li>' + escHtml(w) + '</li>'; });
            warnHtml += '</ul>';
            warningBox.innerHTML = warnHtml;
        } else {
            warningBox.style.display = 'none';
        }

        var caFixBox = document.getElementById('caFixBox');
        if (caFixBox) {
            caFixBox.style.display = d.ca_state === 'no_ca' ? 'block' : 'none';
        }

        var actionsDiv = btn.parentElement;
        if (hasError) {
            actionsDiv.innerHTML = '<button class="btn btn-primary disabled">环境检测未通过</button><button type="button" class="btn btn-default" style="margin-left:8px" onclick="recheckEnv()">重新检测</button>';
        } else {
            actionsDiv.innerHTML = '<a href="?step=3" class="btn btn-primary">下一步(伪静态检测)</a>';
        }
    })
    .catch(function(e){
        btn.disabled = false;
        btn.textContent = '重新检测';
        alert('检测失败：' + e.message);
    });
}

// ===== 伪静态检测步骤:浏览器在线实测 =====
// 探测数据由服务端渲染时注入(env_check 同源生成):随机探测路径、Web 服务识别与规则文本。
// Apache/LiteSpeed 环境 rewriteProbe.skip=true 且面板直接呈现「自动生效」,不会走到本函数。
// 面板每次进入(step3 激活)都自动实测一次:结果实时反映当前伪静态配置,
// 通过则写入标记(解锁安装配置),失败则清除标记(锁定恢复,防止历史标记造成「已通过」假象)。
var rewriteProbe = <?php echo json_encode($envCheck['rewrite_probe'] ?? ['skip' => true, 'probe_path' => '', 'nginx_rule' => '', 'software' => '', 'webserver' => 'unknown', 'iis_hint' => '']); ?>;

function runRewriteCheck(btn) {
    var retryBtn = document.getElementById('rewriteRetryBtn');
    var manual = !!btn;
    if (manual) { btn.disabled = true; btn.textContent = '检测中...'; }
    if (retryBtn) { retryBtn.disabled = true; retryBtn.textContent = '检测中...'; }
    var rp = rewriteProbe;
    var baseDir = location.pathname.replace(/[^/]*$/, '');
    var result = document.getElementById('rewriteResult');
    // 新一轮检测:清空上一轮结果,渲染共享表格骨架(表头一次,探测行逐项追加)
    result.innerHTML = '<div style="font-size:13px;color:#86909c">正在在线检测伪静态与 404 响应展示…</div>'
        + '<table class="env-table rewrite-check-table"><thead><tr><th style="width:200px">检测项目</th><th>要求</th><th>当前</th><th>状态</th></tr></thead><tbody></tbody></table>';

    function renderRows(rows) {
        // rewrite-check-table:伪静态面板仅两行,tbody 高度自适应(区别于环境检测的 300px 滚动区);
        // row.highlight 有值时以高亮样式追加渲染(处置提示与描述文字区分)
        var tbody = result.querySelector('tbody');
        rows.forEach(function(row) {
            var tdClass = row.status === 'error' ? 'fail' : (row.status === 'warning' ? 'warn' : 'pass');
            var statusText = row.status === 'error' ? '&#10008; 未通过' : (row.status === 'warning' ? '! 警告' : '&#10004; 通过');
            var currentHtml = escHtml(row.current || '');
            if (row.highlight) {
                currentHtml += '<div style="margin-top:4px;color:#e6600c;font-weight:600">' + escHtml(row.highlight) + '</div>';
            }
            tbody.insertAdjacentHTML('beforeend', '<tr><td>' + escHtml(row.name) + '</td><td>' + escHtml(row.require) + '</td><td>' + currentHtml + '</td><td class="' + tdClass + '">' + statusText + '</td></tr>');
        });
    }
    function showRuleBox(ruleText, iisHint, isNginxPage) {
        var html = '<div class="warning-box" style="background:rgba(245,63,63,.06);border-color:rgba(245,63,63,.2);color:#cb2634"><strong>未检测到伪静态生效：</strong><div style="margin:6px 0">请在站点伪静态配置中添加以下规则并重载 Web 服务' + (isNginxPage ? '' : '(当前返回的 404 页非典型 nginx 页,请按实际 Web 服务对照配置)') + ':</div><pre style="background:rgba(0,0,0,.06);padding:8px 10px;border-radius:4px;white-space:pre-wrap;user-select:all">' + escHtml(ruleText) + '</pre>' + (iisHint ? '<div style="margin-top:6px">' + escHtml(iisHint) + '</div>' : '') + '</div>';
        result.insertAdjacentHTML('beforeend', html);
    }
    function showRetryButton() {
        // 「重新检测」常驻于面板底部 actions 行右侧,此处仅恢复其可点状态
        if (retryBtn) { retryBtn.disabled = false; retryBtn.textContent = '重新检测'; }
    }
    function unlock() {
        // 检测通过:右下角原「重新检测」按钮替换为「进入安装配置」
        if (retryBtn) {
            var enter = document.createElement('a');
            enter.href = '?step=4';
            enter.className = 'btn btn-primary';
            enter.textContent = '进入安装配置';
            retryBtn.parentNode.replaceChild(enter, retryBtn);
        }
    }
    function showApacheFail(g) {
        var html = '<div class="warning-box" style="background:rgba(245,63,63,.06);border-color:rgba(245,63,63,.2);color:#cb2634"><strong>' + escHtml(g.message || '自动生成 .htaccess 失败') + '</strong></div>';
        result.insertAdjacentHTML('beforeend', html);
    }
    function showApacheHtaccessStillFail(g) {
        var html = '<div class="warning-box" style="background:rgba(245,63,63,.06);border-color:rgba(245,63,63,.2);color:#cb2634">'
            + '<strong>已自动生成 .htaccess 伪静态文件(' + escHtml(g.path || '运行目录') + ')但仍未生效：</strong>'
            + '<div style="margin:6px 0">请依次检查：① 站点文档根目录是否为本目录 ② Apache 的 AllowOverride 是否为 All ③ mod_rewrite 模块是否启用。以下为已写入的 .htaccess 内容，可人工核对：</div>'
            + '<pre style="background:rgba(0,0,0,.06);padding:8px 10px;border-radius:4px;white-space:pre-wrap;user-select:all;max-height:260px;overflow:auto">' + escHtml(g.content || '') + '</pre></div>';
        result.insertAdjacentHTML('beforeend', html);
    }
    // 写入「伪静态已通过」标记并解锁安装配置。
    // 只要探测请求未返回 404 即视为通过(3xx 重定向同样说明请求已被转交应用处理)。
    function markRewritePass() {
        var p3 = new URLSearchParams();
        p3.append('rewrite_check_pass', '1');
        return fetch('install.php', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:p3})
            .catch(function(){});
    }
    // 探测路径请求：优先 redirect:'manual' 保留原始 3xx；个别网关/浏览器组合下
    // manual 模式会直接抛错，此时退回默认跟随模式，最终状态非 404 同样判为通过。
    function probeRewritePath() {
        return fetch(baseDir + rp.probe_path, {cache: 'no-store', redirect: 'manual'})
            .catch(function() {
                return fetch(baseDir + rp.probe_path, {cache: 'no-store'});
            });
    }
    // 探测 2:PHP 返回确定的 404 状态与标记内容,若标记被服务器替换即识别
    // error_page 404 / fastcgi_intercept_errors 的拦截配置。
    // 该结果仅作提示(警告不阻断):放行标记在进入本函数时已写入,不依赖此探测,
    // 否则探测请求被站点 302 重定向时标记永远写不进去,点击「进入安装配置」会被服务端锁回本页。
    function probe404Check() {
        markRewritePass();
        var p2 = new URLSearchParams();
        p2.append('probe404', '1');
        return fetch('install.php', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:p2})
        .then(function(r2) { return r2.text().then(function(b2) {
            var pass = b2.indexOf('CMS404-PROBE-OK') !== -1;
            // 404 被站点配置拦截为警告项(不阻碍安装继续),处置提示按当前 Web 服务区分并高亮显示
            var hint404 = rp.webserver === 'nginx' ? 'Nginx 需注释 error_page 404 xx.html 一类的配置'
                : (rp.webserver === 'apache' || rp.webserver === 'litespeed') ? 'Apache 需注释 ErrorDocument 404 一类的配置'
                : rp.webserver === 'iis' ? 'IIS 需注释 web.config 中 httpErrors 的 404 相关配置'
                : '需注释当前 Web 服务配置中的 404 相关项';
            var rows2 = [{name: '404 响应', require: '展示应用的自定义 404 页', status: pass ? 'success' : 'warning',
                current: pass ? '正常(PHP 404 响应未被站点配置拦截)' : '被站点配置拦截(error_page 404 / fastcgi_intercept_errors),应用的自定义 404 页将显示为服务器原始错误页。',
                highlight: pass ? '' : '当前站点有配置独立的 404,需要移除或注释掉(' + hint404 + ')'}];
            renderRows(rows2);
            unlock();
        })});
    }
    function restoreRetry() {
        showRetryButton();
        if (manual) { btn.disabled = false; btn.textContent = '重新检测'; }
    }
    // Apache:确保运行目录存在 .htaccess(幂等:已存在则跳过写入,不覆盖人工配置)。
    // 伪静态生效场景下静默补齐缺失文件(用户误删后的自愈),不阻塞流程。
    function ensureApacheHtaccess() {
        var pg = new URLSearchParams();
        pg.append('generate_htaccess', '1');
        return fetch('install.php', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:pg})
        .then(function(r) { return r.json(); });
    }

    // 探测 1:伪静态。请求随机路径,只要 Web 层没有返回 404 即视为伪静态已生效
    // (未知请求被转交给应用处理时可能返回 200/302 等,均说明未被 Web 层直接拒绝)。
    // 使用 redirect:'manual' 保留服务器原始重定向状态:浏览器默认会跟随 3xx,
    // 丢失真实状态码且可能落到其他页面造成误判;manual 模式下同源重定向返回
    // type=opaqueredirect、status=0,统一按「3xx 重定向」视为通过。
    probeRewritePath()
    .then(function(r) {
        var powered = r.headers.get('X-Powered-By') || '';
        return r.text().then(function(body) {
            var isNginxPage = body.indexOf('<center>404 Not Found</center>') !== -1;
            var redirected = r.type === 'opaqueredirect' || r.status === 0;
            var rows = [];
            var ok1 = redirected || r.status !== 404;
            var statusText = redirected ? '3xx 重定向' : 'HTTP ' + r.status;
            if (ok1) {
                rows.push({name: '伪静态', require: '已配置(未知请求转交 PHP)', current: '已生效(' + statusText + (powered !== '' ? '，当前 Web 服务：' + rp.software : '') + ')', status: 'success'});
            } else if (isNginxPage) {
                rows.push({name: '伪静态', require: '已配置(未知请求转交 PHP)', current: '未检测到生效(返回了 Web 服务器原始 404 页)', status: 'error'});
            } else {
                rows.push({name: '伪静态', require: '已配置', current: '未检测到生效(请求返回 HTTP 404)', status: 'error'});
            }
            renderRows(rows);

            // ===== 按 Web 服务分流 =====
            if (ok1 && (rp.webserver === 'apache' || rp.webserver === 'litespeed')) {
                // 生效场景下静默补齐缺失的 .htaccess(用户误删后的自愈),不阻塞流程
                ensureApacheHtaccess();
                probe404Check();
                return;
            }
            if (!ok1) {
                if (rp.webserver === 'apache' || rp.webserver === 'litespeed') {
                    // Apache:自动生成 .htaccess 后立即重新探测(Apache 每请求读取 .htaccess,无需重载)
                    result.innerHTML = '<div style="font-size:13px;color:#4e5969">伪静态未生效,正在自动生成 .htaccess 伪静态文件...</div>';
                    ensureApacheHtaccess()
                    .then(function(g) {
                        if (!g.success) {
                            renderRows(rows);
                            showApacheFail(g);
                            restoreRetry();
                            return;
                        }
                        return probeRewritePath()
                        .then(function(r4) {
                            var redirected4 = r4.type === 'opaqueredirect' || r4.status === 0;
                            if (redirected4 || r4.status !== 404) {
                                renderRows([{name: '伪静态', require: '已配置(未知请求转交 PHP)', current: '已生效(' + (redirected4 ? '3xx 重定向' : 'HTTP ' + r4.status) + ',已自动生成 .htaccess 伪静态文件)', status: 'success'}]);
                                probe404Check();
                                return;
                            }
                            renderRows([{name: '伪静态', require: '已配置(未知请求转交 PHP)', current: '已自动生成 .htaccess 但仍未生效(HTTP 404)', status: 'error'}]);
                            showApacheHtaccessStillFail(g);
                            restoreRetry();
                        });
                    });
                    return;
                }
                if (isNginxPage) {
                    showRuleBox(rp.nginx_rule, '', true);
                    // 程序包自带的 public/.htaccess 是 Laravel 默认伪静态(Apache 使用),
                    // nginx 不读取该文件,提示用户可删除
                    result.insertAdjacentHTML('beforeend', '<div style="font-size:12px;color:#86909c;margin-top:6px">另:程序包自带的 public/.htaccess 为 Laravel 默认伪静态(Apache 使用),nginx 不读取该文件,可删除。</div>');
                } else {
                    showRuleBox(rp.nginx_rule, rp.webserver === 'iis' ? rp.iis_hint : '', isNginxPage);
                }
                restoreRetry();
                return;
            }

            // 非 Apache 环境(nginx/IIS/未知):伪静态已生效,继续探测 2
            probe404Check();
        });
    })
    .catch(function(e) {
        renderRows([{name: '伪静态', require: '已配置', current: '探测请求失败:' + (e && e.message ? e.message : '网络异常') + ',请点击右下角「重新检测」重试', status: 'warning'}]);
        showRetryButton();
    });
}

function downloadCaCert(btn) {
    btn.disabled = true;
    btn.textContent = '下载中...';

    var params = new URLSearchParams();
    params.append('download_ca_cert', '1');

    fetch('install.php', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:params})
    .then(function(r){return r.json()})
    .then(function(d){
        if (d.success) {
            btn.textContent = '已下载 ✓';
            var box = document.getElementById('caResult');
            var serverPath = String(d.path || '').replace(/\\/g, '/');
            var html = '<div>✓ ' + escHtml(d.message) + '</div>';
            if (d.ini_path) {
                html += '<div style="margin-top:6px">请编辑 php.ini：<code>' + escHtml(d.ini_path) + '</code>，添加以下配置（路径为服务器上证书实际位置）并重启 PHP：</div>';
            } else {
                html += '<div style="margin-top:6px">请编辑 php.ini（PHP 安装目录下），添加以下配置（路径为服务器上证书实际位置）并重启 PHP：</div>';
            }
            html += '<pre style="background:rgba(0,0,0,.06);padding:8px 10px;margin-top:6px;border-radius:4px;white-space:pre-wrap;user-select:all">' + escHtml(caIniCode(serverPath)) + '</pre>';
            box.innerHTML = html;
            box.style.display = 'block';
        } else {
            btn.disabled = false;
            btn.textContent = '在线下载 CA 证书';
            alert('下载失败：' + (d.message || '未知错误'));
        }
    })
    .catch(function(e){
        btn.disabled = false;
        btn.textContent = '在线下载 CA 证书';
        alert('请求失败：' + e.message);
    });
}

function caIniCode(path) {
    return '[curl]\ncurl.cainfo = "' + path + '"\n[openssl]\nopenssl.cafile = "' + path + '"';
}

function showManualCaGuide(link) {
    var box = document.getElementById('caResult');
    var example = String(link.getAttribute('data-example') || '').replace(/\\/g, '/');
    if (!example) example = 'C:/php/cacert.pem';
    var html = '<div>✓ cacert.pem 已开始下载到本地，请将其上传到服务器（建议放在 PHP 安装目录）。</div>'
        + '<div style="margin-top:6px">在 php.ini 中添加以下配置（路径替换为证书实际存放路径），保存后重启 PHP：</div>'
        + '<pre style="background:rgba(0,0,0,.06);padding:8px 10px;margin-top:6px;border-radius:4px;white-space:pre-wrap;user-select:all">' + escHtml(caIniCode(example)) + '</pre>';
    box.innerHTML = html;
    box.style.display = 'block';
}

// ==================== Composer 依赖在线获取（步骤 2 补救） ====================
var vendorPollTimer = null;

// 在"在线安装依赖"按钮上实时显示下载百分比（两条下载通道共用）
function setVendorBtnDownloadPercent(percent) {
    var btn = document.getElementById('onlineVendorBtn');
    if (!btn) return;
    var p = Math.max(0, Math.min(100, Math.floor(Number(percent) || 0)));
    btn.textContent = '正在下载依赖包' + p + '%';
}

function renderVendorProgress(steps) {
    var listEl = document.getElementById('vendorProgressList');
    if (!listEl) return;
    listEl.style.display = 'block';
    var html = '';
    for (var i = 0; i < steps.length; i++) {
        var s = steps[i];
        var icon = '', cls = '';
        if (s.status === 'success') { icon = '&#10004;'; cls = 'success'; }
        else if (s.status === 'error') { icon = '&#10008;'; cls = 'error'; }
        else if (s.status === 'running') { icon = '<span class="step-spinner"></span>'; cls = 'running'; }
        else { icon = '&#9679;'; cls = ''; }
        html += '<li class="result-item ' + cls + '">';
        html += '<div class="icon">' + icon + '</div>';
        html += '<div class="name">' + escHtml(s.name) + '</div>';
        if (s.message) {
            html += '<div class="msg" title="' + escHtml(s.message) + '">' + escHtml(s.message.substring(0, 60)) + '</div>';
        }
        html += '</li>';
    }
    listEl.innerHTML = html;
}

function stopVendorPolling() {
    if (vendorPollTimer) { clearInterval(vendorPollTimer); vendorPollTimer = null; }
}

function startVendorPolling() {
    stopVendorPolling();
    vendorPollTimer = setInterval(function() {
        var params = new URLSearchParams();
        params.append('get_vendor_progress', '1');
        fetch('install.php', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:params})
        .then(function(r){return r.json()})
        .then(function(d){
            if (d && d.steps && d.steps.length) {
                renderVendorProgress(d.steps);
                // 优先读服务端写入的 percent；兼容旧进度数据从 "已下载 X / Y MB" 解析
                var p = d.steps[0].percent;
                if (typeof p !== 'number') {
                    var m = /已下载\s+([\d.]+)\s*MB\s*\/\s*([\d.]+)\s*MB/.exec(d.steps[0].message || '');
                    p = (m && Number(m[2]) > 0) ? Math.floor(Number(m[1]) / Number(m[2]) * 100) : 0;
                }
                setVendorBtnDownloadPercent(p);
            }
        })
        .catch(function(){});
    }, 1000);
}

// 统一 POST 辅助：分片下载与部署接口均以 flag 参数标识
function vendorPost(paramsObj) {
    var params = new URLSearchParams();
    for (var k in paramsObj) params.append(k, paramsObj[k]);
    return fetch('install.php', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:params})
        .then(function(r){return r.json()});
}

// 分片下载本地进度渲染：每片直接更新列表，不依赖服务端进度轮询
function renderVendorChunkProgress(offset, total) {
    var percent = total > 0 ? Math.min(100, Math.floor(offset / total * 100)) : 0;
    renderVendorProgress([
        {name:'下载依赖包', status:'running', message:'已下载 ' + (offset / 1048576).toFixed(1) + ' / ' + (total / 1048576).toFixed(1) + ' MB（' + percent + '% · 支持断点续传）'},
        {name:'解压部署 vendor', status:'pending'}
    ]);
    setVendorBtnDownloadPercent(percent);
}

function vendorSleep(ms) {
    return new Promise(function(resolve){ setTimeout(resolve, ms); });
}

/**
 * 分片下载主循环：单片失败退避重试，断点失配（远端包变更被清零）时从头重来，
 * 重试始终以服务端返回的实际断点位置继续，已下载字节不浪费。
 */
async function vendorDownloadChunks(total, offset, chunkSize) {
    var retry = 0, delay = 1000, busyWait = 0;

    while (true) {
        if (offset >= total) {
            // 断点已在末尾（如收尾曾被中断）：显式触发校验落位
            return vendorPost({finish_vendor_download:'1', total: total});
        }
        try {
            var r = await vendorPost({
                download_vendor_chunk: '1',
                offset: offset,
                length: Math.min(chunkSize, total - offset),
                total: total
            });
            if (!r.success) {
                if (r.resync) {
                    offset = 0;
                    retry = 0;
                    delay = 1000;
                    renderVendorChunkProgress(offset, total);
                    continue;
                }
                if (r.busy) {
                    // 服务端有另一分片请求正在写入（多为刷新页面前旧请求的尾巴）：
                    // 以返回的最新断点前进，固定间隔等待，不消耗重试配额
                    if (typeof r.downloaded === 'number' && isFinite(r.downloaded) && r.downloaded > offset) {
                        offset = r.downloaded;
                        renderVendorChunkProgress(offset, total);
                    }
                    busyWait++;
                    if (busyWait > 40) {
                        throw new Error('另一分片请求长时间未结束，请稍后重试（将从断点继续）');
                    }
                    await vendorSleep(2000);
                    continue;
                }
                // 网络中断留下的部分数据已落盘：以服务端返回的实际断点继续
                if (typeof r.downloaded === 'number' && isFinite(r.downloaded) && r.downloaded > offset) {
                    offset = r.downloaded;
                }
                var err = new Error(r.message || '分片下载失败');
                if (r.http_code === 429) err.retryDelay = 5000;
                throw err;
            }
            busyWait = 0;
            if (r.finished) {
                // 最后一片的服务端自动收尾响应：文件已校验落位，循环结束
                renderVendorChunkProgress(total, total);
                return r;
            }
            if (typeof r.downloaded !== 'number' || !isFinite(r.downloaded)) {
                throw new Error('服务端返回的分片位置无效');
            }
            offset = r.downloaded;
            retry = 0;
            delay = 1000;
            renderVendorChunkProgress(offset, total);
        } catch (err) {
            retry++;
            if (retry > 3) {
                var percent = total > 0 ? Math.floor(offset / total * 100) : 0;
                throw new Error((err && err.message ? err.message : '下载失败')
                    + '；已下载 ' + percent + '%，点击重试将从断点继续');
            }
            await vendorSleep((err && err.retryDelay) ? err.retryDelay * retry : delay);
            delay *= 2;
        }
    }
}

/**
 * 分片下载入口，返回：
 *   {success:true, reused:true}  本地已有完整包，直接复用
 *   {fallback:true}              下载服务器不支持 Range，调用方回退整体下载通道
 */
function vendorChunkedDownload() {
    return vendorPost({prepare_vendor_download:'1'})
    .then(function(p){
        if (!p.success) throw new Error(p.message || '初始化下载失败');
        if (p.ready) return {success:true, reused:true, message:p.message};
        if (!p.range) return {fallback:true};

        var total = Number(p.total);
        if (!isFinite(total) || total <= 0) throw new Error('无法获取远端文件大小，请重试');
        var chunkSize = Number(p.chunk_size);
        if (!isFinite(chunkSize) || chunkSize <= 0 || chunkSize > 8 * 1048576) chunkSize = 2 * 1048576;
        var downloaded = Number(p.downloaded);
        if (!isFinite(downloaded) || downloaded < 0) downloaded = 0;
        var offset = Math.min(downloaded, total);

        // 刷新页面重新进入时：立即渲染断点进度，再从断点字节继续
        renderVendorChunkProgress(offset, total);
        return vendorDownloadChunks(total, offset, chunkSize);
    });
}

function startVendorDeploy() {
    var btn = document.getElementById('onlineVendorBtn');
    btn.disabled = true;
    setVendorBtnDownloadPercent(0);
    renderVendorProgress([
        {name:'下载依赖包', status:'running', message:'正在连接服务器...'},
        {name:'解压部署 vendor', status:'pending'}
    ]);

    // 优先走分片下载（断点续传，免疫请求超时）；不支持 Range 时回退整体下载并启用进度轮询
    vendorChunkedDownload()
    .then(function(d){
        if (d.fallback) {
            startVendorPolling();
            return vendorPost({download_vendor:'1'}).then(function(d2){
                if (!d2.success) throw new Error(d2.message || '下载失败');
                return d2;
            });
        }
        return d;
    })
    .then(function(d){
        if (!d.success) throw new Error(d.message || '下载失败');
        stopVendorPolling();
        btn.textContent = '正在解压部署...';
        renderVendorProgress([
            {name:'下载依赖包', status:'success', message:'下载完成'},
            {name:'解压部署 vendor', status:'running'}
        ]);
        return vendorPost({extract_vendor:'1'});
    })
    .then(function(d){
        stopVendorPolling();
        if (!d.success) throw new Error(d.message || '解压部署失败');
        renderVendorProgress([
            {name:'下载依赖包', status:'success'},
            {name:'解压部署 vendor', status:'success', message:'已部署到站点根目录'}
        ]);
        btn.textContent = '依赖部署完成，正在重新检测...';
        setTimeout(function(){ location.href = 'install.php?step=2'; }, 1500);
    })
    .catch(function(e){ vendorDeployFailed(e.message); });
}

function vendorDeployFailed(msg) {
    stopVendorPolling();
    var btn = document.getElementById('onlineVendorBtn');
    btn.disabled = false;
    btn.textContent = '重试在线安装';
    renderVendorProgress([
        {name:'在线安装依赖失败', status:'error', message:msg}
    ]);
}

function onSubmit() {
    var pwd = document.querySelector('[name="admin_password"]').value;
    var confirmPwd = document.querySelector('[name="admin_password_confirm"]').value;
    if (pwd !== confirmPwd) {
        alert('两次输入的密码不一致');
        return false;
    }
    if (pwd.length < 6) {
        alert('管理员密码至少6位');
        return false;
    }

    var warningEl = document.getElementById('dbDataWarning');
    var cleanCheckbox = document.getElementById('cleanReinstall');

    // 如果警告已显示，直接根据状态判断
    if (warningEl.style.display === 'block') {
        if (!cleanCheckbox.checked) {
            alert('检测到数据库中已有数据表，如需覆盖安装请先勾选"我已备份数据，确认清空现有数据并重新安装"');
            return false;
        }
        var msg = '警告：即将清空数据库中所有现有数据表和数据！\n\n此操作不可恢复，请确认您已备份重要数据。';
        if (!confirm(msg)) {
            return false;
        }
        startAjaxInstall();
        return false;
    }

    // 警告未显示，先异步检查数据库
    var params = new URLSearchParams();
    params.append('check_db_data', '1');
    params.append('db_host', document.querySelector('[name="db_host"]').value);
    params.append('db_port', document.querySelector('[name="db_port"]').value);
    params.append('db_database', document.querySelector('[name="db_database"]').value);
    params.append('db_username', document.querySelector('[name="db_username"]').value);
    params.append('db_password', document.querySelector('[name="db_password"]').value);

    fetch('install.php', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:params})
    .then(function(r){return r.json()})
    .then(function(d){
        if (d.error || !d.has_data || d.table_count === 0) {
            startAjaxInstall();
            return;
        }
        var detailEl = document.getElementById('dbDataDetail');
        var tableList = [];
        for (var tn in d.tables) {
            tableList.push(tn + '（' + d.tables[tn] + ' 条）');
        }
        detailEl.innerHTML = '<div>共 <strong>' + d.table_count + '</strong> 张表，约 <strong>' + d.total_rows + '</strong> 条记录</div>'
            + '<div style="margin-top:6px;font-size:12px;color:#c9cdd4;max-height:120px;overflow-y:auto">'
            + tableList.join('<br>') + '</div>';
        warningEl.style.display = 'block';

        var msg1 = '检测到数据库中已有 ' + d.table_count + ' 张数据表（约 ' + d.total_rows + ' 条记录）。\n\n'
            + '覆盖安装将删除所有现有数据，请确认您已备份重要数据。\n\n是否继续安装？';
        if (!confirm(msg1)) return;
        cleanCheckbox.checked = true;
        var msg2 = '最终确认：即将清空数据库所有现有数据并重新安装！\n\n此操作不可恢复。';
        if (!confirm(msg2)) return;
        startAjaxInstall();
    })
    .catch(function(){
        startAjaxInstall();
    });

    return false;
}

function startAjaxInstall() {
    // 防止重复点击「开始安装」导致两套步骤并发执行
    if (installRunning) return;
    installRunning = true;

    setSubmitButtonEnabled(false);

    // 切换到进度面板
    document.getElementById('installProgressPanel').style.display = 'block';
    document.getElementById('installFallbackPanel').style.display = 'none';
    document.getElementById('installResultArea').innerHTML = '';

    // 切换到 step4 视图
    var panels = document.querySelectorAll('.panel');
    for (var i = 0; i < panels.length; i++) {
        panels[i].classList.remove('active');
    }
    document.getElementById('step5').classList.add('active');
    document.querySelector('.container').className = 'container step-5';

    // 更新步骤导航指示器为 step4 高亮
    var stepItems = document.querySelectorAll('.step-item');
    for (var i = 0; i < stepItems.length; i++) {
        stepItems[i].classList.remove('active', 'done');
    }
    // step1~4 = done, step5 = active
    if (stepItems.length >= 5) {
        stepItems[0].classList.add('done');
        stepItems[1].classList.add('done');
        stepItems[2].classList.add('done');
        stepItems[3].classList.add('done');
        stepItems[4].classList.add('done', 'active');
    }

    // 快照表单数据：分片模式下每个步骤请求都重新提交同一份数据，
    // 服务端因此无需保存安装配置，数据库密码不会落盘到进度文件
    installSteps = [];
    installFormParams = new URLSearchParams();
    new FormData(document.getElementById('installForm')).forEach(function(value, key) {
        installFormParams.append(key, value);
    });

    requestInstallStep(0);
}

// 安装步骤名称清单，由后端 installPlan() 注入，索引即步骤号，前后端共用同一来源
var INSTALL_STEP_NAMES = <?php echo json_encode(installStepNames(), JSON_UNESCAPED_UNICODE); ?>;
// 已执行步骤的结果列表，由前端持有，服务端保持无状态
var installSteps = [];
// 表单数据快照，每个步骤请求都重新提交
var installFormParams = null;
// 安装是否正在进行，用于拦截重复提交
var installRunning = false;

/**
 * 设置提交按钮的可用状态与文案。
 *
 * @param {boolean} enabled 为 true 时可点击并显示「开始安装」
 */
function setSubmitButtonEnabled(enabled) {
    var submitBtn = document.querySelector('#installForm button[type="submit"]');
    if (!submitBtn) return;
    submitBtn.disabled = !enabled;
    submitBtn.textContent = enabled ? '开始安装' : '安装中...';
}

/**
 * 执行第 index 个安装步骤，成功后自动推进到下一步。
 *
 * 分片执行：一次请求只跑一个步骤，响应体即该步骤的进度，无需额外轮询请求。
 * 单步最长约 52 秒（cmspro.aidev 应用安装），远低于网关超时阈值，
 * 从根本上避免了旧版同步长请求（约 130 秒）被切断而返回 502 的问题。
 *
 * @param {number} index 步骤号，0-based
 */
function requestInstallStep(index) {
    markStepRunning(index);
    installFormParams.set('run_install_step', String(index));

    fetch('install.php', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:installFormParams})
    .then(function(r){
        // 502/504 等网关错误在此暴露，避免把错误页 HTML 当成 JSON 解析
        if (!r.ok) throw new Error('HTTP ' + r.status + ' ' + r.statusText);
        return r.json();
    })
    .then(function(d){
        // 缺少 step 字段说明请求没有进入步骤执行（表单校验失败或响应异常）
        if (!d || !d.step) {
            abortInstall((d && d.message) ? d.message : '服务端返回了无法解析的响应，请查看安装日志');
            return;
        }

        installSteps[index] = d.step;

        if (d.done) {
            installRunning = false;
            renderProgress({steps: installSteps, total: d.total, done: true});
            // renderProgress 只区分「安装中/安装完成」，失败结果需单独标注
            if (!d.success) setProgressLabel('安装失败');
            showFinalResult({success: d.success});
            setSubmitButtonEnabled(true);
            return;
        }

        renderProgress({steps: installSteps, total: d.total, done: false});
        requestInstallStep(index + 1);
    })
    .catch(function(e){
        var reason = (e && e.message) ? e.message : String(e);
        abortInstall('第 ' + (index + 1) + ' 步「' + INSTALL_STEP_NAMES[index] + '」请求失败：' + reason);
    });
}

/**
 * 把指定步骤标记为「执行中」并刷新进度展示。
 *
 * @param {number} index 步骤号，0-based
 */
function markStepRunning(index) {
    installSteps[index] = {name: INSTALL_STEP_NAMES[index], status: 'running', message: ''};
    renderProgress({steps: installSteps, total: INSTALL_STEP_NAMES.length, done: false});
}

/**
 * 覆盖进度条标签文案。
 *
 * renderProgress 只区分「安装中」与「安装完成」两种文案，
 * 中断与失败场景需要单独标注，避免向用户展示与实际结果相反的提示。
 *
 * @param {string} text 标签文案
 */
function setProgressLabel(text) {
    document.getElementById('installProgressLabel').textContent = text;
}

/**
 * 中断安装：标记当前步骤失败、停止推进并如实提示用户。
 *
 * 分片模式下请求失败意味着该步骤确实已停止执行，服务端不会在后台继续，
 * 因此不能沿用旧版同步模式「安装仍在后台继续进行」的提示，否则会让用户白等。
 *
 * @param {string} reason 中断原因，输出前会做 HTML 转义
 */
function abortInstall(reason) {
    installRunning = false;

    for (var i = 0; i < installSteps.length; i++) {
        if (installSteps[i] && installSteps[i].status === 'running') {
            installSteps[i].status = 'error';
            installSteps[i].message = reason;
        }
    }

    renderProgress({steps: installSteps, total: INSTALL_STEP_NAMES.length, done: true});
    setProgressLabel('安装中断');
    showFinalResult({success: false});
    document.getElementById('installResultArea').innerHTML +=
        '<div class="warning-box" style="background:rgba(255,125,0,.06);border-color:rgba(255,125,0,.2);color:#d46b08">'
        + '<strong>安装已中断：</strong>' + escHtml(reason)
        + '<br>服务端已停止执行，请查看 <code>storage/logs</code> 下当天的安装日志确认原因，处理后重新安装。'
        + '</div>';
    setSubmitButtonEnabled(true);
}

function renderProgress(data) {
    var steps = data.steps || [];
    var total = data.total || 1;

    // 计算完成百分比
    var completedCount = 0;
    for (var i = 0; i < steps.length; i++) {
        if (steps[i].status === 'success' || steps[i].status === 'warning' || steps[i].status === 'error') {
            completedCount++;
        }
    }
    var percent = Math.round(completedCount / total * 100);

    // 更新进度条
    document.getElementById('installProgressBar').style.width = percent + '%';
    document.getElementById('installProgressText').textContent = percent + '%';

    // 更新标签：安装中显示当前正在执行的步骤名称
    var labelEl = document.getElementById('installProgressLabel');
    if (data.done) {
        labelEl.textContent = '安装完成';
    } else {
        var runningName = '';
        for (var j = 0; j < steps.length; j++) {
            if (steps[j].status === 'running') {
                runningName = steps[j].name;
                break;
            }
        }
        labelEl.textContent = runningName ? '正在执行：' + runningName : '正在安装...';
    }

    // 更新步骤列表
    var listEl = document.getElementById('installStepList');
    var html = '';
    for (var i = 0; i < steps.length; i++) {
        var s = steps[i];
        var icon = '';
        var cls = '';
        if (s.status === 'success') { icon = '&#10004;'; cls = 'success'; }
        else if (s.status === 'error') { icon = '&#10008;'; cls = 'error'; }
        else if (s.status === 'warning') { icon = '&#9888;'; cls = 'warning'; }
        else if (s.status === 'running') { icon = '<span class="step-spinner"></span>'; cls = 'running'; }
        else { icon = '&#9679;'; cls = ''; }

        html += '<li class="result-item ' + cls + '">';
        html += '<div class="icon">' + icon + '</div>';
        html += '<div class="name">' + escHtml(s.name) + '</div>';
        if (s.message) {
            html += '<div class="msg" title="' + escHtml(s.message) + '">' + escHtml(s.message.substring(0, 60)) + '</div>';
        }
        html += '</li>';
    }
    listEl.innerHTML = html;
    // 滚动到底部显示最新状态
    listEl.scrollTop = listEl.scrollHeight;
}

function showFinalResult(data) {
    var resultEl = document.getElementById('installResultArea');
    if (data.success) {
        resultEl.innerHTML = '<div class="success-box"><h3>&#10004; 安装成功</h3><p>CmsPro 系统已成功安装，请尽快删除安装文件以确保安全。</p></div>'
            + '<div class="warning-box">'
            + '<strong>伪静态设置：</strong>请将网站根目录 <code>Rewrite</code> 文件夹中对应系统的伪静态规则配置到您的 Web 服务器。<br>'
            + '<strong>安全提示：</strong>请手动删除以下文件：<code>public/install.php</code> 和 <code>public/install.md</code>'
            + '</div>'
            + '<div class="link-list"><a href="/admin">访问后台</a><a href="/">访问首页</a></div>';
    } else {
        resultEl.innerHTML = '<div class="warning-box" style="background:rgba(245,63,63,.06);border-color:rgba(245,63,63,.2);color:#cb2634"><strong>&#10008; 安装过程中出现错误</strong></div>';
    }
}
</script>
</body>
</html>
