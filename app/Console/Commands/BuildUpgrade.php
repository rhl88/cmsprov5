<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class BuildUpgrade extends Command
{
    protected $signature = 'upgrade:build
                            {to_version : 目标版本号，如 5.1.0}
                            {--from= : 源版本号，不指定则自动检测}
                            {--type=minor : 版本类型：patch|minor|major}
                            {--desc= : 版本描述}
                            {--from-commit= : 从指定 git commit 开始收集变更}
                            {--dry-run : 仅输出变更清单，不生成文件}
                            {--force : 跳过交互确认，已存在时自动覆盖}';

    protected $description = '生成代码升级包（cmspro格式），与VersionManager应用对齐';

    private string $codeRoot;
    private string $upgradeRoot;

    private array $excludePatterns = [
        '.env', '.env.*',
        'vendor/', 'node_modules/',
        'storage/logs/', 'storage/framework/cache/', 'storage/framework/sessions/',
        'public/Uploads/',
        '*.log', '.git/',
        'storage/upgrades/',
        'composer.lock',
    ];

    private array $protectedFiles = [
        '.env', '.env.production', '.env.backup',
        'config/auth.php',
        'config/sanctum.php',
        'database/database.sqlite',
    ];

    public function handle(): int
    {
        $this->codeRoot = base_path();
        $this->upgradeRoot = storage_path('upgrades');

        $toVersion = $this->argument('to_version');
        $fromVersion = $this->option('from') ?? $this->detectFromVersion();
        $type = $this->option('type');
        $description = $this->option('desc') ?? '';
        $fromCommit = $this->option('from-commit');
        $dryRun = $this->option('dry-run');
        $force = $this->option('force');

        if (!$this->validateVersion($toVersion)) {
            $this->error("目标版本号格式无效：{$toVersion}，应为语义化版本号如 5.1.0");
            return self::FAILURE;
        }

        if (!$this->validateVersion($fromVersion)) {
            $this->error("源版本号格式无效：{$fromVersion}");
            return self::FAILURE;
        }

        if (!in_array($type, ['patch', 'minor', 'major'])) {
            $this->error("版本类型无效：{$type}，应为 patch|minor|major");
            return self::FAILURE;
        }

        $build = date('Ymd');
        $packageName = "cmspro-{$fromVersion}-to-{$toVersion}";

        $this->info("正在构建升级包 {$packageName}...");
        $this->info("源版本：{$fromVersion} → 目标版本：{$toVersion}");
        $this->info("构建号：{$build}");

        $changes = $this->collectChanges($fromCommit);

        if (empty($changes['added']) && empty($changes['modified']) && empty($changes['deleted'])) {
            $this->warn('未检测到任何代码变更，升级包为空。');
            return self::FAILURE;
        }

        $this->info(sprintf(
            '变更统计：新增 %d | 修改 %d | 删除 %d',
            count($changes['added']),
            count($changes['modified']),
            count($changes['deleted'])
        ));

        if (!$this->validateFilePaths(array_merge($changes['added'], $changes['modified'], $changes['deleted']))) {
            $this->error('文件路径安全校验失败，终止构建。');
            return self::FAILURE;
        }

        if ($dryRun) {
            $this->displayChanges($changes, $fromVersion, $toVersion);
            return self::SUCCESS;
        }

        $packageDir = $this->upgradeRoot . "/{$packageName}";

        if (File::isDirectory($packageDir)) {
            if ($force || $this->confirm("升级包目录 {$packageDir} 已存在，是否覆盖？")) {
                File::deleteDirectory($packageDir);
            } else {
                $this->info('已取消。');
                return self::SUCCESS;
            }
        }

        $this->createPackageStructure($packageDir);
        $this->copyCategorizedFiles($packageDir, $changes);
        $this->collectMigrations($packageDir, $changes);
        $this->generateScripts($packageDir);
        $this->generateUpgradeJson($packageDir, $fromVersion, $toVersion, $build, $type, $description, $changes);
        $this->generatePackageChangelog($packageDir, $fromVersion, $toVersion, $build, $description, $changes);
        $this->generateDevChangelog($fromVersion, $toVersion, $build, $changes);
        $zipPath = $this->createZipPackage($packageDir, $packageName);
        $this->writeChecksum($packageDir, $zipPath);
        $this->autoBackup($packageDir, $toVersion, $changes);

        $this->finalValidation($packageDir, $changes);

        $this->info("升级包构建完成：{$packageName}.zip");

        return self::SUCCESS;
    }

    private function detectFromVersion(): string
    {
        if (!File::isDirectory($this->upgradeRoot)) {
            return config('app.version', '0.0.0');
        }

        $packages = collect(File::directories($this->upgradeRoot))
            ->map(fn($dir) => basename($dir))
            ->filter(fn($name) => preg_match('/^cmspro-[\d.]+-to-([\d.]+)$/', $name, $m))
            ->map(fn($name) => [
                'name' => $name,
                'to' => preg_replace('/^cmspro-[\d.]+-to-([\d.]+)$/', '$1', $name),
            ])
            ->sortByDesc(fn($item) => version_compare($item['to'], '0.0.0'))
            ->values();

        $latest = $packages->first();
        return $latest ? $latest['to'] : config('app.version', '0.0.0');
    }

    private function validateVersion(string $version): bool
    {
        return (bool) preg_match('/^\d+\.\d+\.\d+$/', $version);
    }

    private function collectChanges(?string $fromCommit): array
    {
        $changes = ['added' => [], 'modified' => [], 'deleted' => []];

        if ($fromCommit) {
            $output = $this->execGitCommand("git diff --name-status {$fromCommit} HEAD");
        } else {
            $output = $this->execGitCommand('git diff --name-status HEAD~1 HEAD');
            if (empty(trim($output))) {
                $output = $this->execGitCommand('git status --short');
            }
        }

        if (empty(trim($output))) {
            return $changes;
        }

        foreach (explode("\n", trim($output)) as $line) {
            if (empty(trim($line))) continue;

            $status = substr(trim($line), 0, 1);
            $file = trim(substr(trim($line), 1));

            if (empty($file) || $this->shouldExclude($file)) continue;

            $relativePath = $this->normalizePath($file);

            match (strtoupper($status)) {
                'A' => $changes['added'][] = $relativePath,
                'M' => $changes['modified'][] = $relativePath,
                'D' => $changes['deleted'][] = $relativePath,
                'R', 'C' => $changes['added'][] = $relativePath,
                default => $changes['modified'][] = $relativePath,
            };
        }

        $changes['added'] = array_unique($changes['added']);
        $changes['modified'] = array_unique($changes['modified']);
        $changes['deleted'] = array_unique($changes['deleted']);

        return $changes;
    }

    private function execGitCommand(string $command): string
    {
        $cwd = $this->codeRoot;
        if (PHP_OS_FAMILY === 'Windows') {
            $fullCmd = "cd /d \"{$cwd}\" && {$command} 2>nul";
        } else {
            $fullCmd = "cd \"{$cwd}\" && {$command} 2>/dev/null";
        }

        exec($fullCmd, $lines, $result);
        return implode("\n", $lines);
    }

    private function shouldExclude(string $file): bool
    {
        foreach ($this->excludePatterns as $pattern) {
            if (str_starts_with($pattern, '*.')) {
                if (str_ends_with($file, substr($pattern, 1))) return true;
            } elseif (str_ends_with($pattern, '/')) {
                if (str_starts_with($file, $pattern) || str_contains($file, '/' . $pattern)) return true;
            } else {
                if ($file === $pattern || str_starts_with($file . '/', $pattern)) return true;
            }
        }
        return false;
    }

    private function normalizePath(string $path): string
    {
        $path = str_replace('\\', '/', $path);
        $prefix = 'code/';
        if (str_starts_with($path, $prefix)) {
            $path = substr($path, strlen($prefix));
        }
        return ltrim($path, '/');
    }

    private function validateFilePaths(array $paths): bool
    {
        $valid = true;

        foreach ($paths as $relativePath) {
            if (str_contains($relativePath, '..')) {
                $this->error("路径穿越检测失败：{$relativePath}");
                $valid = false;
            }

            if (str_starts_with($relativePath, '/')) {
                $this->error("绝对路径检测失败：{$relativePath}");
                $valid = false;
            }

            if (str_contains($relativePath, "\0")) {
                $this->error("空字节检测失败：{$relativePath}");
                $valid = false;
            }

            if (in_array($relativePath, $this->protectedFiles)) {
                $this->error("敏感文件保护：{$relativePath} 禁止纳入升级包");
                $valid = false;
            }
        }

        return $valid;
    }

    private function displayChanges(array $changes, string $from, string $to): void
    {
        $this->newLine();
        $this->info("=== 变更清单（dry-run）===");
        $this->info("升级包名称：cmspro-{$from}-to-{$to}.zip");
        $this->newLine();

        if (!empty($changes['added'])) {
            $this->warn('新增文件（files/add/）：');
            foreach ($changes['added'] as $file) $this->line("  + {$file}");
        }

        if (!empty($changes['modified'])) {
            $this->newLine();
            $this->warn('修改文件（files/modify/）：');
            foreach ($changes['modified'] as $file) $this->line("  M {$file}");
        }

        if (!empty($changes['deleted'])) {
            $this->newLine();
            $this->warn('删除文件（files/delete/ 声明）：');
            foreach ($changes['deleted'] as $file) $this->line("  - {$file}");
        }
    }

    private function createPackageStructure(string $packageDir): void
    {
        $dirs = [
            $packageDir . '/files/add',
            $packageDir . '/files/modify',
            $packageDir . '/files/delete',
            $packageDir . '/migrations',
            $packageDir . '/scripts',
        ];

        foreach ($dirs as $dir) File::ensureDirectoryExists($dir);

        $this->info('目录结构已创建（add/modify/delete/migrations/scripts）');
    }

    private function copyCategorizedFiles(string $packageDir, array $changes): void
    {
        $copied = 0;

        foreach ($changes['added'] as $relativePath) {
            $sourcePath = $this->codeRoot . '/' . $relativePath;
            $destPath = $packageDir . '/files/add/' . $relativePath;

            if (!File::exists($sourcePath)) {
                $this->warn("新增文件不存在，跳过：{$relativePath}");
                continue;
            }

            File::ensureDirectoryExists(dirname($destPath));
            File::copy($sourcePath, $destPath);
            $copied++;
        }

        foreach ($changes['modified'] as $relativePath) {
            $sourcePath = $this->codeRoot . '/' . $relativePath;
            $destPath = $packageDir . '/files/modify/' . $relativePath;

            if (!File::exists($sourcePath)) {
                $this->warn("修改文件不存在，跳过：{$relativePath}");
                continue;
            }

            File::ensureDirectoryExists(dirname($destPath));
            File::copy($sourcePath, $destPath);
            $copied++;
        }

        $this->info("已复制 {$copied} 个变更文件到 files/add/ 和 files/modify/");
    }

    private function collectMigrations(string $packageDir, array $changes): void
    {
        $migrationFiles = [];
        $appMigrations = [];

        foreach (array_merge($changes['added'], $changes['modified']) as $relativePath) {
            if (preg_match('#^database/migrations/(.+\.php)$#', $relativePath, $m)) {
                $migrationFiles[] = [
                    'source' => $this->codeRoot . '/database/migrations/' . $m[1],
                    'name' => $m[1],
                    'dest' => $packageDir . '/migrations/' . $m[1],
                ];
            }

            if (preg_match('#^app/Apps/([^/]+)/Migrations/(.+\.php)$#', $relativePath, $m)) {
                $appName = $m[1];
                $fileName = $m[2];
                $appMigrations[] = [
                    'source' => $this->codeRoot . '/app/Apps/' . $appName . '/Migrations/' . $fileName,
                    'name' => $fileName,
                    'dest' => $packageDir . '/migrations/' . $fileName,
                    'app' => $appName,
                ];
            }
        }

        $allMigrations = array_merge($migrationFiles, $appMigrations);

        if (empty($allMigrations)) {
            $this->info('无数据库迁移文件');
            return;
        }

        $copied = 0;
        foreach ($allMigrations as $migration) {
            if (File::exists($migration['source'])) {
                File::ensureDirectoryExists(dirname($migration['dest']));
                File::copy($migration['source'], $migration['dest']);
                $copied++;
            }
        }

        $this->info("已收集 {$copied} 个迁移文件到 migrations/（系统级 " . count($migrationFiles) . '，应用级 ' . count($appMigrations) . '）');
    }

    private function generateScripts(string $packageDir): void
    {
        $beforeScript = <<<'PHP'
<?php
echo "升级前检查开始...\n";
$requiredPhp = '8.3';
if (version_compare(PHP_VERSION, $requiredPhp, '<')) {
    echo "错误：PHP 版本要求 >= {$requiredPhp}，当前 " . PHP_VERSION . "\n";
    exit(1);
}
echo "升级前检查完成\n";
PHP;

        $afterScript = <<<'PHP'
<?php
echo "升级后处理开始...\n";
echo "缓存清理和重建将由 VersionManager 统一执行\n";
echo "升级后处理完成\n";
PHP;

        File::put($packageDir . '/scripts/before_upgrade.php', $beforeScript);
        File::put($packageDir . '/scripts/after_upgrade.php', $afterScript);

        $this->info('升级脚本模板已生成（before_upgrade.php / after_upgrade.php）');
    }

    private function generateUpgradeJson(
        string $packageDir,
        string $fromVersion,
        string $toVersion,
        string $build,
        string $type,
        string $description,
        array $changes
    ): void {
        $hasBefore = File::exists($packageDir . '/scripts/before_upgrade.php');
        $hasAfter = File::exists($packageDir . '/scripts/after_upgrade.php');

        $migrationFiles = [];
        $migrationsDir = $packageDir . '/migrations';
        if (File::isDirectory($migrationsDir)) {
            $migrationFiles = collect(File::allFiles($migrationsDir))
                ->map(fn($f) => $f->getFilename())
                ->sort()
                ->values()
                ->toArray();
        }

        $upgradeJson = [
            'from_version' => $fromVersion,
            'to_version' => $toVersion,
            'build' => $build,
            'release_date' => date('Y-m-d'),
            'changelog' => $description,
            'require' => ['php' => '>=8.3'],
            'files' => [
                'add' => array_values($changes['added']),
                'modify' => array_values($changes['modified']),
                'delete' => array_values($changes['deleted']),
            ],
            'migrations' => $migrationFiles,
            'has_before_script' => $hasBefore,
            'has_after_script' => $hasAfter,
            'estimated_size' => '',
            'checksum' => '',
        ];

        File::put(
            $packageDir . '/upgrade.json',
            json_encode($upgradeJson, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
        );

        $this->info('upgrade.json 已生成');
    }

    private function generatePackageChangelog(
        string $packageDir,
        string $fromVersion,
        string $toVersion,
        string $build,
        string $description,
        array $changes
    ): void {
        $content = "# CmsPro {$toVersion} 更新日志\n\n";
        $content .= "> 发布日期：" . date('Y-m-d') . "\n";
        $content .= "> 构建版本：{$build}\n";
        $content .= "> 升级要求：CmsPro = {$fromVersion} | PHP >= 8.3\n\n";

        if ($description) {
            $content .= "## 概述\n\n{$description}\n\n";
        }

        if (!empty($changes['added'])) {
            $content .= "## 新增文件\n\n";
            foreach ($changes['added'] as $f) $content .= "- `{$f}`\n";
            $content .= "\n";
        }

        if (!empty($changes['modified'])) {
            $content .= "## 修改文件\n\n";
            foreach ($changes['modified'] as $f) $content .= "- `{$f}`\n";
            $content .= "\n";
        }

        if (!empty($changes['deleted'])) {
            $content .= "## 删除文件\n\n";
            foreach ($changes['deleted'] as $f) $content .= "- `{$f}`\n";
            $content .= "\n";
        }

        $content .= "## 升级说明\n\n";
        $content .= "- 通过 VersionManager 应用或 artisan upgrade:deploy 执行升级\n";
        $content .= "- 升级过程会自动备份数据库和受影响的代码文件\n";
        $content .= "- 如遇问题可使用 rollback 命令回滚到 {$fromVersion}\n";

        File::put($packageDir . '/changelog.md', $content);
        $this->info('包内 changelog.md 已生成');
    }

    private function generateDevChangelog(string $from, string $to, string $build, array $changes): void
    {
        $changelogDir = $this->upgradeRoot . '/changelog';
        File::ensureDirectoryExists($changelogDir);

        $content = "# cmspro-{$from}-to-{$to} 开发变更记录\n\n";
        $content .= "> 存档时间：" . date('Y-m-d H:i:s') . "\n";
        $content .= "> 构建号：{$build}\n\n";

        $content .= "## 文件变更统计\n\n";
        $content .= "| 类型 | 数量 |\n|------|------|\n";
        $content .= "| 新增 (add) | " . count($changes['added']) . " |\n";
        $content .= "| 修改 (modify) | " . count($changes['modified']) . " |\n";
        $content .= "| 删除 (delete) | " . count($changes['deleted']) . " |\n\n";

        if (!empty($changes['added'])) {
            $content .= "## 新增文件完整列表\n\n";
            foreach ($changes['added'] as $f) $content .= "- {$f}\n";
            $content .= "\n";
        }

        if (!empty($changes['modified'])) {
            $content .= "## 修改文件列表\n\n";
            foreach ($changes['modified'] as $f) $content .= "- {$f}\n";
            $content .= "\n";
        }

        if (!empty($changes['deleted'])) {
            $content .= "## 删除文件列表\n\n";
            foreach ($changes['deleted'] as $f) $content .= "- {$f}\n";
            $content .= "\n";
        }

        File::put($changelogDir . "/cmspro-{$from}-to-{$to}.md", $content);
        $this->info("开发侧 changelog 已生成：changelog/cmspro-{$from}-to-{$to}.md");
    }

    private function createZipPackage(string $packageDir, string $packageName): string
    {
        $zipPath = $this->upgradeRoot . "/{$packageName}.zip";

        if (File::exists($zipPath)) File::delete($zipPath);

        $zip = new \ZipArchive();
        $result = $zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);

        if ($result !== true) {
            $this->error("无法创建ZIP文件：{$zipPath}（错误码：{$result}）");
            return '';
        }

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($packageDir, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($files as $file) {
            $filePath = $file->getRealPath();
            $relativePath = substr($filePath, strlen($packageDir) + 1);
            $relativePath = str_replace('\\', '/', $relativePath);
            $zip->addFile($filePath, $relativePath);
        }

        $zip->close();

        return $zipPath;
    }

    private function writeChecksum(string $packageDir, string $zipPath): void
    {
        if (empty($zipPath) || !File::exists($zipPath)) return;

        $hash = hash_file('sha256', $zipPath);
        $checksum = "sha256:{$hash}";

        $jsonPath = $packageDir . '/upgrade.json';
        $data = json_decode(File::get($jsonPath), true);
        $data['checksum'] = $checksum;
        $data['estimated_size'] = $this->formatBytes(filesize($zipPath));

        File::put($jsonPath, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        $size = $this->formatBytes(filesize($zipPath));
        $this->info("ZIP 打包完成：{$size}");
        $this->info("SHA256 校验值：{$checksum}");
    }

    private function autoBackup(string $packageDir, string $toVersion, array $changes): void
    {
        $backupDir = $this->upgradeRoot . '/backups';
        File::ensureDirectoryExists($backupDir);

        $timestamp = date('Ymd_His');
        $backupFile = $backupDir . "/pre_{$toVersion}_{$timestamp}.json";

        $backupData = [
            'version' => $toVersion,
            'from_package' => basename($packageDir),
            'backup_time' => date('Y-m-d H:i:s'),
            'files' => [],
        ];

        $targets = array_merge($changes['modified'], $changes['deleted']);
        foreach ($targets as $relativePath) {
            $fullPath = $this->codeRoot . '/' . $relativePath;
            if (File::exists($fullPath)) {
                $backupData['files'][$relativePath] = base64_encode(File::get($fullPath));
            }
        }

        File::put($backupFile, json_encode($backupData, JSON_UNESCAPED_SLASHES));
        $this->info("开发侧备份已保存：backups/pre_{$toVersion}_{$timestamp}.json");
    }

    private function finalValidation(string $packageDir, array $changes): void
    {
        $this->info('--- 最终校验 ---');
        $errors = [];

        $upgradeJsonPath = $packageDir . '/upgrade.json';
        if (!File::exists($upgradeJsonPath)) {
            $errors[] = 'upgrade.json 不存在';
        } else {
            $json = json_decode(File::get($upgradeJsonPath), true);
            $requiredFields = ['from_version', 'to_version', 'build', 'release_date', 'changelog', 'files', 'checksum'];
            foreach ($requiredFields as $field) {
                if (!isset($json[$field])) $errors[] = "upgrade.json 缺少必填字段: {$field}";
            }
        }

        foreach ($changes['added'] as $f) {
            if (!File::exists($packageDir . '/files/add/' . $f)) {
                $errors[] = "files/add/ 缺少: {$f}";
            }
        }

        foreach ($changes['modified'] as $f) {
            if (!File::exists($packageDir . '/files/modify/' . $f)) {
                $errors[] = "files/modify/ 缺少: {$f}";
            }
        }

        if (!empty($errors)) {
            $this->warn('校验发现以下问题：');
            foreach ($errors as $err) $this->warn("  - {$err}");
        } else {
            $this->info('所有校验项通过 ✓');
        }
    }

    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }
        return round($bytes, 2) . ' ' . $units[$i];
    }
}
