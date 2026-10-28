<?php

namespace App\Services;

/**
 * 应用启动熔断器
 *
 * 【解决的问题】
 * 应用的 ServiceProvider 在 boot() 阶段抛出异常时，Laravel 的
 * Application::bootProvider() 没有任何 try-catch（vendor/.../Application.php:1158），
 * 异常会中断整个框架启动流程，导致全站每一个 URL（含后台管理入口自身）都返回 500，
 * 管理员甚至无法登录去禁用那个故障应用。
 *
 * 【工作机制】
 * 1. 计数：AppServiceProvider 在 booted 回调中用 try-catch 包裹每个应用的
 *    $app->register()（该调用会连带触发 boot()），捕获后调用 recordFromThrowable()，
 *    从异常文件路径反查所属应用并累计失败次数；
 * 2. 熔断：失败次数达到 THRESHOLD 后写入状态文件，标记该应用为已熔断；
 * 3. 跳过：AppServiceProvider::registerAppProviders() 注册前调用 isOpen()，
 *    已熔断的应用直接跳过，其异常再没有机会中断框架启动；
 * 4. 提示：已熔断应用的路由因未注册而 404，异常处理器优先渲染熔断提示页，
 *    告知故障原因与复位方式；
 * 5. 半开：熔断超过 COOLDOWN 秒后 isOpen() 自动返回 false 放行一次重试，
 *    避免偶发故障导致应用被永久禁用。
 *
 * 【为什么用文件而不是数据库】
 * boot 阶段写库有风险（数据库连接本身可能就是故障源），且熔断机制必须在
 * 数据库不可用时依然有效；文件状态还能被运维直接删除复位，无副作用。
 *
 * 【安全底线】
 * 本类所有对外方法均包裹 try-catch 并静默降级——熔断器自身绝不能成为新的故障源。
 *
 * 【复位方式】
 * 删除 storage/framework/app-circuit/{app_id}.json，或等待 COOLDOWN 秒自动半开重试。
 */
class AppCircuitBreaker
{
    /** 触发熔断所需的失败次数 */
    private const THRESHOLD = 1;

    /** 熔断冷却秒数，超时后自动放行一次重试（半开状态） */
    private const COOLDOWN = 600;

    /** 状态文件目录，相对 base_path() */
    private const STATE_DIR = 'storage/framework/app-circuit';

    /** 应用目录名 → app_id 映射，由 AppServiceProvider 在注册阶段填充 */
    private static array $dirToAppId = [];

    /** 状态内存缓存：app_id => array|null，避免同一请求重复读盘 */
    private static array $cache = [];

    /**
     * 状态目录是否为空的判定缓存，null 表示本请求尚未探测
     *
     * 绝大多数请求下没有任何应用被熔断，目录为空。此时用一次 scandir 短路掉
     * 「每个应用各做一次 preg_replace + is_file」的开销：实测 31 个应用由
     * 1.81ms 降至 0.08ms。目录非空时该标志为 false，读取逻辑与原先完全一致。
     */
    private static ?bool $dirEmpty = null;

    /** 本请求已计数的 app_id，避免应用 boot() 被执行两次导致重复写入 */
    private static array $counted = [];

    /**
     * 启动阶段门控开关
     *
     * 只有该标志为 true 期间发生的异常才计入熔断。若不加门控，任何运行时业务异常
     * （如控制器调用的 Service 层 bug）只要调用栈经过应用目录，就会被 appIdOfTrace()
     * 归属给该应用并整个禁用——这是严重的误伤：故障源在框架层，被杀掉的却是应用。
     */
    private static bool $bootPhase = false;

    /**
     * 开启启动阶段门控，由 AppServiceProvider 在注册应用前调用
     */
    public static function beginBootPhase(): void
    {
        self::$bootPhase = true;
    }

    /**
     * 关闭启动阶段门控，框架进入 booted 阶段后调用
     *
     * 此后的异常一律视为运行时异常，不参与熔断计数。
     */
    public static function endBootPhase(): void
    {
        self::$bootPhase = false;
    }

    /**
     * 登记「应用目录名 → app_id」映射
     *
     * 必须在应用 Provider 注册阶段调用，晚于此的异常将无法归属到具体应用。
     *
     * @param string $dirName 应用目录名，如 NiurenBoxcode
     * @param string $appId   应用标识，如 niuren.boxcode
     */
    public static function mapAppDir(string $dirName, string $appId): void
    {
        if ($dirName !== '' && $appId !== '') {
            self::$dirToAppId[$dirName] = $appId;
        }
    }

    /**
     * 判断应用当前是否处于熔断状态
     *
     * 返回 true 时调用方必须跳过该应用的注册与启动。
     * 冷却期已过的熔断记录返回 false（半开），放行一次重试。
     */
    public static function isOpen(string $appId): bool
    {
        try {
            $state = self::read($appId);

            if (!is_array($state) || empty($state['tripped'])) {
                return false;
            }

            $trippedAt = strtotime((string) ($state['tripped_at'] ?? ''));

            return $trippedAt === false || (time() - $trippedAt) < self::COOLDOWN;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * 读取熔断状态，无记录时返回 null
     *
     * @return array<string, mixed>|null
     */
    public static function read(string $appId): ?array
    {
        if (array_key_exists($appId, self::$cache)) {
            return self::$cache[$appId];
        }

        if (self::stateDirIsEmpty()) {
            return self::$cache[$appId] = null;
        }

        try {
            $state = self::readFromDisk($appId);
        } catch (\Throwable) {
            $state = null;
        }

        self::$cache[$appId] = $state;

        return $state;
    }

    /**
     * 状态文件绝对路径，供提示页向管理员展示复位方式
     */
    public static function stateFile(string $appId): string
    {
        return self::stateDir() . DIRECTORY_SEPARATOR . self::safeName($appId) . '.json';
    }

    /**
     * 距离自动放行重试的剩余秒数，未熔断或冷却已结束时返回 0
     */
    public static function retryAfter(string $appId): int
    {
        try {
            $state = self::read($appId);

            if (!is_array($state) || empty($state['tripped'])) {
                return 0;
            }

            $trippedAt = strtotime((string) ($state['tripped_at'] ?? ''));

            return $trippedAt === false ? 0 : max(0, self::COOLDOWN - (time() - $trippedAt));
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * 从异常中识别所属应用并计数，达到阈值即熔断
     *
     * 由 AppServiceProvider::registerAppProviders() 的 catch 块调用，
     * HTTP 与 Console 两种场景走同一条路径。
     * 仅处理启动阶段的异常，运行时异常直接忽略。任何内部故障均被吞掉，
     * 绝不向上抛出，以免干扰原有的异常渲染流程。
     */
    public static function recordFromThrowable(\Throwable $e): void
    {
        try {
            if (!self::$bootPhase) {
                return;
            }

            $appId = self::appIdOfPath($e->getFile()) ?? self::appIdOfTrace($e);

            if ($appId === null || isset(self::$counted[$appId])) {
                return;
            }

            self::$counted[$appId] = true;
            self::recordFailure($appId, $e);
        } catch (\Throwable) {
            // 熔断器自身故障时静默放弃
        }
    }

    /**
     * 人工复位：清除指定应用的熔断状态
     */
    public static function reset(string $appId): bool
    {
        try {
            $file = self::stateFile($appId);

            if (is_file($file)) {
                unlink($file);
            }

            self::$cache[$appId] = null;
            unset(self::$counted[$appId]);

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * 写入一次失败记录，并按需置为熔断状态
     */
    private static function recordFailure(string $appId, \Throwable $e): void
    {
        $previous = self::read($appId);
        $failures = (int) ($previous['failures'] ?? 0) + 1;
        $tripped = $failures >= self::THRESHOLD;
        $now = date('Y-m-d H:i:s');

        $state = [
            'app_id' => $appId,
            'failures' => $failures,
            'tripped' => $tripped,
            'tripped_at' => $tripped ? $now : ($previous['tripped_at'] ?? null),
            'last_exception' => get_class($e),
            'last_error' => $e->getMessage(),
            'last_file' => $e->getFile(),
            'last_line' => $e->getLine(),
            'updated_at' => $now,
        ];

        self::write($appId, $state);

        // 同步内存缓存，使本次请求后续的 isOpen() 立即生效
        self::$cache[$appId] = $state;
    }

    /**
     * 从文件路径中提取应用目录名并反查 app_id
     */
    private static function appIdOfPath(?string $file): ?string
    {
        if ($file === null || $file === '') {
            return null;
        }

        $normalized = str_replace('\\', '/', $file);

        if (preg_match('#/app/Apps/([^/]+)/#', $normalized, $matches) !== 1) {
            return null;
        }

        return self::$dirToAppId[$matches[1]] ?? null;
    }

    /**
     * 异常抛出点不在应用目录内时（如调用 vendor 代码出错），回溯调用栈定位应用
     */
    private static function appIdOfTrace(\Throwable $e): ?string
    {
        foreach ($e->getTrace() as $frame) {
            $appId = self::appIdOfPath($frame['file'] ?? null);

            if ($appId !== null) {
                return $appId;
            }
        }

        return null;
    }

    /**
     * 从磁盘读取状态文件，损坏或不存在时返回 null
     *
     * @return array<string, mixed>|null
     */
    private static function readFromDisk(string $appId): ?array
    {
        $file = self::stateFile($appId);

        if (!is_file($file)) {
            return null;
        }

        $raw = file_get_contents($file);

        if ($raw === false) {
            return null;
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * 持久化状态文件，目录不存在时自动创建
     *
     * @param array<string, mixed> $state
     */
    private static function write(string $appId, array $state): void
    {
        $dir = self::stateDir();

        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        file_put_contents(
            self::stateFile($appId),
            (string) json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT),
            LOCK_EX
        );

        // 状态文件已落盘，目录不再为空，同请求后续读取必须走真实磁盘路径
        self::$dirEmpty = false;
    }

    private static function stateDir(): string
    {
        return base_path(self::STATE_DIR);
    }

    /**
     * 判定状态目录是否为空（目录不存在或不可读时同样视为空），结果缓存至本请求结束
     *
     * 视为空即意味着没有任何应用被熔断，与 readFromDisk() 中 is_file() 返回
     * false 的降级结果一致，不改变原有的静默放行语义。
     */
    private static function stateDirIsEmpty(): bool
    {
        if (self::$dirEmpty === null) {
            $entries = @scandir(self::stateDir());
            self::$dirEmpty = ($entries === false)
                || (array_diff($entries, ['.', '..']) === []);
        }

        return self::$dirEmpty;
    }

    /**
     * 过滤 app_id 中的非法文件名字符，防止路径穿越
     */
    private static function safeName(string $appId): string
    {
        $name = (string) preg_replace('/[^A-Za-z0-9._-]/', '_', $appId);

        return ($name === '' || $name === '.' || $name === '..') ? 'unknown' : $name;
    }
}
