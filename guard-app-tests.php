<?php
/**
 * 框架测试守卫：防止应用测试误入 tests/ 目录
 *
 * 检查规则（任一命中即违规，非 0 退出）：
 *   1. 路径段以 Cmspro 开头（如 tests/Unit/CmsproXxxTest.php、tests/Feature/Cmspro/XxxTest.php）
 *   2. 文件内容含 `use App\Apps\` 语句（引用应用命名空间，说明主测试对象是应用代码）
 *
 * 合法例外：Versionmgr 随框架同体发布，其测试保留在 tests/Unit/Versionmgr/，不迁移。
 * 其余应用测试一律放 app/Apps/{AppName}/Tests/，不纳入框架回归。
 *
 * 用法：composer test 前置执行，或单独运行 `php guard-app-tests.php`
 */

$base = __DIR__;
$dirs = [$base . '/tests/Unit', $base . '/tests/Feature'];
$violations = [];

foreach ($dirs as $dir) {
    if (!is_dir($dir)) {
        continue;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)
    );

    foreach ($iterator as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }

        $path = $file->getPathname();
        $relPath = str_replace('\\', '/', substr($path, strlen($base) + 1));

        // 规则1：路径段以 Cmspro 开头
        $segments = explode('/', $relPath);
        foreach ($segments as $segment) {
            $segmentNoExt = preg_replace('/\.php$/', '', $segment);
            if (preg_match('/^Cmspro/i', $segmentNoExt)) {
                $violations[] = $relPath . ' — 路径段以 Cmspro 开头';
                continue 2;
            }
        }

        // 规则2：文件内容含 use App\Apps\ 语句
        // Versionmgr 随框架同体发布，其测试保留在 tests/Unit/Versionmgr/，跳过
        if (strpos($relPath, 'Versionmgr/') !== false) {
            continue;
        }
        $content = file_get_contents($path);
        if (preg_match('/^\s*use\s+App\\\\Apps\\\\/m', $content)) {
            $violations[] = $relPath . ' — 引用 App\\Apps\\ 命名空间（应用测试）';
        }
    }
}

if (!empty($violations)) {
    fwrite(STDERR, "框架测试守卫：发现 " . count($violations) . " 个疑似应用测试误入 tests/ 目录\n");
    fwrite(STDERR, "应用测试应放在 app/Apps/{AppName}/Tests/ 目录\n\n");
    foreach ($violations as $v) {
        fwrite(STDERR, "  ✗ " . $v . "\n");
    }
    fwrite(STDERR, "\n请将上述文件迁移到对应应用目录后重试。\n");
    exit(1);
}

echo "框架测试守卫：tests/ 目录无应用测试残留 ✓\n";
exit(0);
