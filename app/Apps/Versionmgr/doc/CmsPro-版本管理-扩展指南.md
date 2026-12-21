# CmsPro-版本管理-扩展指南

> 版本：1.0.0 | 更新日期：2026-08-13
> 应用版本：1.0.7 | 应用 ID：versionmgr

---

## 一、概述

版本管理（Versionmgr）应用是 CmsPro 系统内置的系统级应用，负责系统版本的检查、升级、回滚与修复的完整生命周期管理。其他应用可通过其 Service 层、模型层、钩子点进行调用，实现版本信息获取、升级包校验、备份恢复等场景。

**命名空间**：`App\Apps\Versionmgr\`

---

## 二、前置检查

在调用本应用扩展接口前，请确认：

1. 本应用已安装并启用。
2. 若需使用远程版本检查/修复，需配置 `apps.market.enabled` 与 `apps.market.api_url`。
3. 升级/修复涉及大量文件操作，建议服务器 `memory_limit` ≥ 512M。

---

## 三、Service 层调用

### 3.1 服务类清单

| 服务类 | 命名空间 | 职责 |
|--------|----------|------|
| `VersionCheckService` | `App\Apps\Versionmgr\Services\VersionCheckService` | 版本检查（获取最新版本、升级路径、更新日志、跳过版本） |
| `UpgradeService` | `App\Apps\Versionmgr\Services\UpgradeService` | 升级管理（自动升级、按包升级、升级步骤执行、回滚、任务状态） |
| `PackageService` | `App\Apps\Versionmgr\Services\PackageService` | 升级包管理（上传、下载、校验、解压、删除、列表） |
| `BackupService` | `App\Apps\Versionmgr\Services\BackupService` | 备份与恢复（代码备份、数据库备份/恢复、备份清理） |
| `RepairService` | `App\Apps\Versionmgr\Services\RepairService` | 版本修复（下载完整程序包、对比差异、执行修复、状态管理） |

### 3.2 公开方法

#### VersionCheckService

| 方法 | 签名 | 说明 |
|------|------|------|
| `getCurrentVersion` | `getCurrentVersion(): array` | 获取当前版本信息 |
| `checkUpdate` | `checkUpdate(): array` | 检查远程更新 |
| `calculateUpgradePath` | `calculateUpgradePath(string $fromVersion, string $toVersion): array` | 计算升级路径 |
| `getUpgradePathDetail` | `getUpgradePathDetail(string $targetVersion): array` | 升级路径详情 |
| `fetchChangelogMap` | `fetchChangelogMap(array $versions): array` | 批量获取更新日志 |
| `skipVersion` | `skipVersion(string $version, string $build): array` | 跳过指定版本提醒 |

#### UpgradeService

| 方法 | 签名 | 说明 |
|------|------|------|
| `startUpgrade` | `startUpgrade(string $targetVersion = ''): array` | 启动自动升级 |
| `upgradeByPackage` | `upgradeByPackage(int $packageId): array` | 按升级包手动升级 |
| `executeUpgradeStep` | `executeUpgradeStep(string $taskId, int $stepIndex): bool` | 执行单个升级步骤 |
| `executeRollback` | `executeRollback(string $taskId, int $failedStepIndex): void` | 升级失败自动回滚 |
| `rollback` | `rollback(): array` | 手动回滚到上一版本 |
| `getUpgradeStatus` | `getUpgradeStatus(): array` | 获取升级任务状态 |

#### PackageService

| 方法 | 签名 | 说明 |
|------|------|------|
| `uploadPackage` | `uploadPackage(UploadedFile $file): array` | 上传升级包（含校验） |
| `downloadRemotePackage` | `downloadRemotePackage(string $downloadUrl, string $fromVersion, string $toVersion): array` | 下载远程升级包 |
| `validatePackage` | `validatePackage(string $zipPath): array` | 校验升级包 |
| `extractPackage` | `extractPackage(string $zipPath): ?array` | 解压升级包 |
| `cleanupExtract` | `cleanupExtract(string $extractDir): void` | 清理解压目录 |
| `deletePackage` | `deletePackage(int $id): array` | 删除升级包 |
| `getPackageList` | `getPackageList(array $params = []): array` | 升级包分页列表 |

#### BackupService

| 方法 | 签名 | 说明 |
|------|------|------|
| `createBackup` | `createBackup(string $version, array $upgradeJson, ?callable $onProgress = null): ?string` | 创建备份（代码 + 系统表数据，应用表不备份） |
| `restoreFromBackup` | `restoreFromBackup(string $backupZipPath, array $upgradeJson): bool` | 从备份恢复代码 |
| `restoreDatabase` | `restoreDatabase(string $backupZipPath): bool` | 从备份恢复系统表数据（无系统表范围标记的旧版全量备份会被跳过） |

#### RepairService

| 方法 | 签名 | 说明 |
|------|------|------|
| `checkLatest` | `checkLatest(): array` | 检查远程最新版本 |
| `prepare` | `prepare(string $toVersion): array` | 下载完整程序包并对比差异 |
| `execute` | `execute(array $selectedFiles): array` | 执行修复 |
| `getStatus` | `getStatus(): array` | 查询修复状态 |
| `cleanup` | `cleanup(): array` | 清理临时文件并重置状态 |

### 3.3 调用示例

```php
<?php

use App\Apps\Versionmgr\Services\VersionCheckService;
use App\Apps\Versionmgr\Services\UpgradeService;
use App\Apps\Versionmgr\Services\PackageService;
use App\Apps\Versionmgr\Services\BackupService;

// 通过容器解析服务
$versionCheckService = app(VersionCheckService::class);
$upgradeService = app(UpgradeService::class);

// 检查远程更新
$result = $versionCheckService->checkUpdate();
// $result = ['code' => 0, 'data' => ['has_update' => true, 'latest_version' => '5.0.7', ...]]

// 计算升级路径
$path = $versionCheckService->calculateUpgradePath('5.0.1', '5.0.7');

// 启动自动升级
$result = $upgradeService->startUpgrade('5.0.7');

// 获取升级任务状态
$status = $upgradeService->getUpgradeStatus();
```

---

## 四、钩子扩展点

本应用通过 `Hooks.php` 注册钩子：

| 钩子点 | 说明 |
|--------|------|
| `user.after_login` | 注册动作钩子（优先级 10），当前实现为空方法，预留管理员登录后的扩展点 |

---

## 五、辅助函数

本应用未提供全局辅助函数（helper）。所有扩展能力均通过 Service 层方法与模型层暴露。

**内置路径助手（应用自足，非全局）**：`App\Apps\Versionmgr\Support\AppPathHelper` 提供 `storage()` / `toStorageRelative()` / `isAbsolute()` 三个静态方法。该助手是**应用内置实现**，不依赖框架级 `App\Helpers\AppPathHelper`，确保本应用在缺失该框架类的旧版本系统上仍能正常升级/回滚。扩展或修改本应用时，路径解析一律通过此内置类完成，禁止改回框架级类依赖。

---

## 六、模型引用

本应用模型命名空间为 `App\Apps\Versionmgr\Models`：

| 模型 | 数据表 | 说明 |
|------|--------|------|
| `SystemVersion` | `app_versionmgr_system_version` | 系统版本记录（version+build 唯一，status=1 为当前版本） |
| `UpgradePackage` | `app_versionmgr_upgrade_package` | 升级包（from_version/to_version 联合索引） |
| `SkipRecord` | `app_versionmgr_skip_record` | 跳过升级记录（version+build 唯一） |

> 注意：模型日期字段通过 `$casts` 统一输出 `Y-m-d H:i:s` 格式，符合 CmsPro 日期规范。

### 模型引用示例

```php
<?php

use App\Apps\Versionmgr\Models\SystemVersion;
use App\Apps\Versionmgr\Models\UpgradePackage;

// 获取当前系统版本
$current = SystemVersion::getCurrentVersion();

// 查询指定版本的升级包
$package = UpgradePackage::findByVersions('5.0.1', '5.0.3');
```

---

## 七、注意事项

1. **远程版本服务**：版本检查/修复依赖 `apps.market.enabled` 与 `apps.market.api_url` 配置，未启用时返回错误码 60011。
2. **升级锁**：升级任务通过 `Cache::lock('system_upgrade', 3600)` 保障互斥，异常残留通过 `forceClearUpgradeLock()` 兜底清理（`redis` 驱动下走后端锁连接释放，避免清理不到残留锁）。
3. **受保护文件**：升级包与修复均禁止修改 `.env`、`config/auth.php`、`config/database.php` 等受保护文件。
4. **路径解析**：所有路径解析统一使用应用内置 `Support\AppPathHelper`，禁止依赖框架级 `App\Helpers\AppPathHelper`，以兼容缺失该类的旧版本框架。
5. **备份保留**：备份目录 `storage/app_versionmgr/backups/` 仅保留最近 5 份。
6. **日期格式**：所有日期字段通过模型 `$casts` 输出 `Y-m-d H:i:s` 格式。
7. **升级任务状态**：任务状态写入 `storage/app_versionmgr/upgrade_task.json`，供前端轮询。

---

## 八、版本与更新日志

| 版本 | 日期 | 变更内容 |
|------|------|----------|
| 1.0.7 | 2026-08-13 | 当前版本 |
| 1.0.0 | 2026-08-12 | 初始版本 |
