# CmsPro-版本管理应用文档

> 版本：v1.1.3 | 创建日期：2026-08-12
> 适用系统：CmsPro v5.0.0+
> 应用 ID：`versionmgr`

---

## 一、应用概述

版本管理应用是 CmsPro 系统内置的系统级应用，负责系统版本的检查、升级、回滚与修复的完整生命周期管理。它运行在需要被升级的 CmsPro 站点上（客户端角色），通过与部署在 `v5.cmspro.cn` 的「版本服务」（`versionsvr`）应用交互，获取最新版本信息、升级路径和升级包，完成系统在线升级。

### 核心能力

- **版本检查**：对接远程版本服务，获取最新版本、构建号与更新日志，并计算当前版本到目标版本的升级路径
- **升级管理**：通过本地/远程升级包执行分步升级（备份 → 应用代码 → 执行迁移 → 删除文件 → 执行脚本 → 更新版本记录），支持自动回滚
- **回滚**：基于升级前创建的备份包（代码 + 数据库）将系统恢复到上一版本
- **版本修复**：下载目标版本完整程序包，与本地文件逐一比对（大小 + SHA256），按需选择差异文件修复，可执行附带迁移
- **升级包管理**：支持本地上传升级包（zip，含 `upgrade.json` 校验），升级包内容严格校验（版本号格式、文件路径、受保护文件）
- **跳过版本**：可忽略指定版本的升级提醒
- **升级历史**：完整记录每次升级的时间、操作人、结果、备份路径

### 适用范围

- CmsPro v5.0.0+ 系统站点（需要远程版本服务配合）
- 支持 PHP 8.3+ 环境
- 升级过程需要 `exec`、`mysqldump`/`mysql` 命令行工具（不可用时自动降级为 Laravel 方式备份/恢复）

---

## 二、功能说明

应用在后台「版本管理」菜单下提供 4 个功能页面，同时注册了「用户登录后」动作钩子。

### 2.1 菜单结构（manifest.json）

| 菜单标题 | 路径 | 菜单编码 | 排序 |
|----------|------|----------|------|
| 版本管理（父级，`parent: 1`） | - | - | 99 |
| ├ 版本总览 | `/admin/versionmgr` | `admin_versionmgr` | 1 |
| ├ 升级管理 | `/admin/versionmgr/packages` | `admin_versionmgr_packages` | 2 |
| ├ 版本修复 | `/admin/versionmgr/repair` | `admin_versionmgr_repair` | 4 |
| └ 升级历史 | `/admin/versionmgr/history` | `admin_versionmgr_history` | 5 |

### 2.2 权限结构（manifest.json）

| 权限编码 | 权限名称 | 说明 |
|----------|----------|------|
| `versionmgr.manage` | 版本管理 | 访问版本管理模块 |
| `versionmgr.check` | 版本检查 | 检查远程最新版本 |
| `versionmgr.upgrade` | 执行升级 | 启动升级任务 |
| `versionmgr.rollback` | 回滚版本 | 回滚到上一版本 |
| `versionmgr.package.upload` | 上传升级包 | 本地上传升级包 |
| `versionmgr.package.delete` | 删除升级包 | 删除升级包记录与文件 |
| `versionmgr.repair` | 版本修复 | 执行版本修复流程 |

### 2.3 页面说明

- **版本总览**（`DashboardController@index`）：展示当前系统版本、构建号、安装时间与更新日志（更新日志动态拉取自版本服务，本地无记录时显示占位符）；更新日志以 Markdown 渲染，「当前版本」最多显示 2 行、「新版本可用」最多显示 1 行，超出时显示「查看详情」按钮并在弹层中查看完整内容
- **升级管理**（`PackageController@index/upload`）：展示升级包列表（含远程下载与本地导入），列表更新日志仅单行截断显示，操作列提供「详情」按钮在弹层中查看完整更新信息（Markdown 渲染）；支持上传 zip 升级包、手动删除、按包执行升级
- **版本修复**（`RepairController@index`）：展示当前版本信息，提供「检查远程最新版本 → 下载完整程序包 → 对比差异文件 → 勾选修复 → 执行修复」的完整流程；最新版本更新日志以 Markdown 渲染，仅单行截断显示，超出时显示「查看详情」按钮并在弹层中查看完整内容
- **升级历史**（`HistoryController@index`）：分页展示历史升级记录，支持按版本号、升级结果筛选

### 2.4 钩子（Hooks.php）

注册动作钩子 `user.after_login`（优先级 10），当前实现为空方法，预留管理员登录后的扩展点。

---

## 三、技术架构

### 3.1 技术栈

- PHP 8.3+ / Laravel 框架
- MySQL 数据库（`create_time`/`update_time` 时间戳字段）
- 基于 Laravel ServiceProvider 自动注册路由与视图
- `Cache` 锁（`system_upgrade`）与文件锁（`upgrade.lock`）保障升级任务互斥
- 与远程版本服务通过 HTTP（Guzzle `Http` 门面）交互，关闭 SSL 校验（`verify => false`）

### 3.2 目录结构

```
Versionmgr/
├── ServiceProvider.php      # 注册 /admin/versionmgr 前缀路由与 versionmgr:: 视图
├── Install.php              # 安装/卸载/升级时执行迁移、初始化系统版本记录
├── Hooks.php                # 注册 user.after_login 钩子（预留）
├── manifest.json            # 应用清单（菜单/权限/版本）
├── Routes/web.php           # 后台路由（web + auth:admin 中间件）
├── Controllers/             # Dashboard / Version / Package / Repair / History 控制器
├── Services/                # VersionCheck / Upgrade / Package / Backup / Repair 服务
├── Support/
│   └── AppPathHelper.php    # 应用内置路径解析助手（自足，兼容旧版本框架）
├── Jobs/UpgradeJob.php      # 升级队列任务（当前升级改为同步执行，任务类保留）
├── Models/                  # SystemVersion / UpgradePackage / SkipRecord
├── Migrations/              # 建表迁移（表注释 DDL 仅 MySQL 驱动执行）
├── Tests/                   # 应用级测试（PHPUnit，sqlite 内存库兼容）
└── Views/                   # dashboard / package / repair / history 视图
```

### 3.3 关键服务说明

#### VersionCheckService（版本检查）
- 从 `config('apps.market.api_url')` 读取版本服务地址，调用 `/api/versionsvr/latest`、`/api/versionsvr/steps`、`/api/versionsvr/changelogs` 获取版本信息
- 版本信息按 `apps.market.cache_ttl`（默认 3600 秒）缓存；changelog 按 5 分钟缓存
- `calculateUpgradePath()` 依据远程升级步骤与本地升级包（`source: local/remote`）组装升级路径
- `skipVersion()` 写入跳过记录（`app_versionmgr_skip_record`），`is_skipped` 用于前端提示

#### UpgradeService（升级）
- `ensureAppSelfUpToDate()`：升级前校验应用自身版本——`versionmgr` 在应用市场存在新版本时，`startUpgrade()` 与 `upgradeByPackage()` 均返回 `60020` 拦截系统升级（市场未启用/不可达时放行，不因外部依赖故障阻塞升级）；仪表盘收到 `60020` 后**不跳转应用管理**，改为提示后调用 `POST /api/self-upgrade` 在后台直接升级本应用，成功后自动继续本次系统升级（重试时带 `selfRetry` 标记，避免反复提示形成循环）
- **版本口径**：判断是否有更新时取「安装记录 `apps.version`」与「磁盘 `manifest.json` 版本」中的较高值（`SelfUpgradeService::codeVersion()`）。本地开发/手工替换代码时安装记录常落后于磁盘，若只比安装记录会误判为需要升级；自升级接口另有防回退保护——本地代码版本不低于市场包时直接跳过升级（`60021`），避免用市场旧包覆盖本地已更新的代码
- `startUpgrade()`：自动升级，未指定目标版本时取最新版本，同步分步执行整个升级路径
- `upgradeByPackage()`：按升级包 ID 手动升级，服务端强制校验禁止降级；同版本（含同构建号）允许「重新执行」，用于修复已升级系统或应用重建后的同版本升级包，前端二次确认后覆盖执行（任务中记录 `reupgrade`/`reupgrade_record_id`，失败回滚时保留原当前版本记录，不回退系统版本号）
- 单步升级流程（`executeUpgradeStep()`）：
  1. 定位升级包（`findByVersions`）
  2. 解压升级包，校验 `upgrade.json` 版本号与升级路径一致
  3. 执行升级前脚本（`scripts/before_upgrade.php`，可调用闭包）
  4. `BackupService::createBackup()` 备份代码文件与**系统数据表**（mysqldump 指定表清单，降级用 Laravel 流式备份）——升级包携带的迁移只改动系统表，应用表（`app_{应用id}_` 前缀）的业务数据不纳入备份
  5. 应用代码文件（`files/add`、`files/modify`），含目录/文件可写性诊断
  6. 执行数据库迁移（`migrations/` 目录，跳过已执行迁移，检测 SQLSTATE 错误；以绝对路径 + `--realpath` 调用 `migrate`——Windows 下路径为反斜杠形式，按相对路径剥离前缀会因分隔符不匹配失效，导致迁移被静默跳过；并检测 `Nothing to migrate` 输出，存在待执行迁移却被跳过时显式抛异常触发回滚）
  7. 删除文件（`files/delete`）
  8. 执行升级后脚本（`scripts/after_upgrade.php`）
  9. 更新系统版本记录（`updateOrCreate`，version+build 唯一），清理缓存
  10. 同步 `.env` 的 `APP_VERSION` 为目标版本（`syncEnvAppVersion()`，失败抛异常触发回滚），并 `config:clear` 清除配置缓存——安装时版本号固化在 `.env`，`config('app.version')` 优先读取该值，升级包不携带 `.env`，不同步会导致应用安装的版本依赖检测读到旧版本
- 任一步骤失败自动触发 `executeRollback()`：从备份恢复代码与**系统表数据**（应用表数据保持原样）、标记失败记录、恢复上一版本状态，并同步 `.env` 的 `APP_VERSION` 为回滚目标版本；备份路径在创建后即写入任务（`backup_path`），回滚优先使用本次备份，同版本重跑失败时保留重跑前的当前版本记录（`restoreReupgradeRecord()`）
- `rollback()`：手动回滚，基于当前版本 `backup_path` 恢复代码与系统表数据（数据库恢复用 mysql 命令导入，非 MySQL 驱动走 `DB::unprepared`），完成后同步 `.env` 的 `APP_VERSION` 为回滚目标版本
- 任务状态写入 `storage/app_versionmgr/upgrade_task.json`，`getUpgradeStatus()` 供前端轮询（含进度百分比）
- 升级锁：`Cache::lock('system_upgrade', 3600)`，异常残留通过 `forceClearUpgradeLock()` 兜底清理（`database` 驱动下同时清理 `cache_locks`/`cache` 表记录；`redis` 驱动下通过 `lock()->forceRelease()` 走 lockConnection 释放，避免普通缓存连接与锁连接库不一致导致清不掉）

#### PackageService（升级包管理）
- `uploadPackage()`：本地 zip 上传至 `storage/app_versionmgr/packages/`，校验：
  - 上传文件先落盘为临时文件，`upgrade.json` 校验通过后才改为正式文件名，同名覆盖上传时非法包不会破坏已有有效升级包
  - 包内必须存在 `upgrade.json`（含 `from_version`、`to_version`、`build`，版本号格式 `\d+.\d+.\d+`）
  - 可选 `checksum` 字段（`sha256:` 前缀）与实际文件 SHA256 比对
  - 文件路径禁止包含 `..`，禁止覆盖 `.env`、`config/auth.php`、`config/database.php`
  - 同版本升级包重复上传时按 `from_version + to_version` 覆盖更新记录；旧文件与本次上传文件为同一路径时不再删除（避免删除后读取文件大小触发 `filesize(): stat failed`），文件大小在覆盖前取值
- `downloadRemotePackage()`：按下载地址获取远程升级包并同样校验入库（`source: remote`）；`download_url` 为相对路径时自动基于 `apps.market.api_url` 拼接完整地址（与版本服务域名解耦）
- `getPackageList()`：列表的 changelog 统一从版本服务动态拉取（覆盖本地压缩包内乱码内容）
- 删除升级包时若存在升级任务（`upgrade.lock`）则拒绝删除

#### BackupService（备份/恢复）
- 备份目录：`storage/app_versionmgr/backups/backup_{version}_{timestamp}/`，最终打包为 zip 并保留最近 5 份
- 备份范围＝**系统表**（`getSystemTables()`）：库内全部表排除应用数据表（统一前缀 `app_{应用id}_`）；框架自身的 `app_backups`、`app_dependencies`、`app_operation_logs` 虽以 `app_` 开头但属系统表，保留在范围内。按前缀整体排除（而非按 `apps` 表登记的应用清单反推），已卸载/手工残留的应用表（如 `app_niuren_miniapp_*`）同样会被排除。线上样本：全库 625 张表 → 系统表 37 张
- 代码备份：备份 `modify`/`delete` 列表文件
- 数据库备份：`mysqldump` 显式指定系统表清单（`--single-transaction --quick --no-tablespaces`），进度按系统表合计大小换算；`exec` 不可用、非 MySQL 驱动或导出失败时降级为 Laravel 流式导出（只遍历系统表，每批 500 行）
- 备份包内 `backup_manifest.json` 记录 `db_scope: system` 与 `db_tables`（表清单），作为恢复范围的可信来源
- 恢复：`restoreFromBackup()` 恢复代码（含删除新增文件）、`restoreDatabase()` 恢复系统表数据。恢复前校验 manifest 范围标记，**未声明系统表范围的旧版全量库备份会被跳过**（避免用全量备份覆盖应用业务数据），日志记录 `未声明系统表备份范围，跳过数据库恢复`

#### RepairService（版本修复）
- 修复工作目录：`storage/app_versionmgr/repair/`，任务状态记录于 `state.json`
- 状态机：`idle → downloading → extracting → comparing → awaiting_selection → repairing → done/failed`
- 黑名单（不参与对比与修复）：`.env`、`.env.example`、`config/database.php`、`config/auth.php`、`config/app.php`、`storage/`、`vendor/`、`bootstrap/cache/`、`bootstrap/providers.php`
- `prepare()`：下载完整程序包（`/api/versionsvr/program/{version}`）→ 解压 → 自动剥离 ZIP 顶层目录 → 全量对比（大小 + SHA256），返回差异列表
- `execute()`：仅允许修复差异列表内文件，二次校验黑名单与目标路径逃逸（realpath 校验），修复前将被覆盖文件打入备份 zip（含 `_repair_manifest.json`），选中的迁移文件（`database/migrations/`）单独 staging 后执行 `migrate --force`
- 失败保留现场（extract_dir、zip_path）供诊断，可调用 cleanup 接口手动清理

### 3.4 旧版本框架兼容（自足路径解析）

> **背景**：版本管理应用常需部署在旧版本 CmsPro 系统上，以完成「旧版本 → 最新版本」的在线升级。若应用代码硬依赖较新框架才提供的类，会在升级与回滚阶段因「类不存在」直接失败，形成**升级死锁**。
>
> **已知问题（重要）**：2026-08 实例曾因旧版本框架缺少框架级 `App\Helpers\AppPathHelper` 类，导致升级下载升级包、回滚备份均报 `Class "App\Helpers\AppPathHelper" not found`，最终升级失败、无法提升到新版本框架。

本应用为规避该问题，将路径解析逻辑**内置于应用自身**，不依赖任何框架级 Helper 或版本号较新的框架能力，从而在任何旧版本系统上都能独立、正常地执行升级与回滚：

- 应用内置类：`App\Apps\Versionmgr\Support\AppPathHelper`（文件 `app/Apps/Versionmgr/Support/AppPathHelper.php`）
- 提供与新版框架一致的静态方法：
  - `storage(?string $path): ?string`：解析 storage 下相对路径；绝对路径当前环境存在则直接返回；不存在（换服务器残留旧路径）则剥取 `/storage/` 片段回退
  - `toStorageRelative(?string $path): ?string`：将 storage 下绝对路径转为入库用的相对路径
  - `isAbsolute(string $path): bool`：判断路径是否绝对路径
- 应用内所有对路径解析的引用（模型 `resolveBackupPath()` / `resolvePackagePath()`、`PackageService`、`UpgradeService`）统一使用上述内置类，**禁止引用框架级 `App\Helpers\AppPathHelper`**
- 同理，升级/回滚后同步 `.env` 的 `APP_VERSION` 也由应用内置 `UpgradeService::writeEnvAppVersion()` 自足实现，**禁止调用框架级同名 helper 函数**（框架 `app/helpers.php` 中较新版本才提供）；有静态测试（`tests/Unit/Versionmgr/EnvVersionSyncTest.php`）守护该约束

> **开发要求**：
> 1. 新增/修改版本管理应用内代码时，路径解析一律通过本应用内置 `Support\AppPathHelper`，不要引入对框架级 `App\Helpers\AppPathHelper` 的依赖，以保持对旧版本框架的兼容。
> 2. 若依赖的框架能力版本较新，需评估旧版本兼容性并提供自足实现，否则升级死锁将重演。

### 3.5 数据表（Migrations）

| 表名 | 说明 |
|------|------|
| `app_versionmgr_system_version` | 系统版本记录（version+build 唯一，status=1 为当前版本） |
| `app_versionmgr_upgrade_package` | 升级包（from_version/to_version 联合索引） |
| `app_versionmgr_skip_record` | 跳过升级记录（version+build 唯一） |

---

## 四、接口定义

后台路由统一前缀 `/admin/versionmgr`，使用 `web` + `auth:admin` 中间件。以下接口均返回 JSON。

### 4.1 版本总览与检查（VersionController）

| 方法 | 路径 | 控制器方法 | 参数 | 返回说明 |
|------|------|-----------|------|---------|
| GET | `/admin/versionmgr/api/current` | `current` | 无 | 当前版本信息：`version`、`build`、`install_time`、`changelog` |
| GET | `/admin/versionmgr/api/check` | `check` | 无 | 版本检查结果：`has_update`、`current_version`、`latest_version`、`upgrade_path`（各步骤含 `from/to/build/changelog/download_url/source`）、`is_skipped`、`packages_ready`、`changelog` |
| POST | `/admin/versionmgr/api/skip` | `skip` | `version`（必填）、`build`（必填） | 跳过指定版本提醒 |
| POST | `/admin/versionmgr/api/upgrade` | `upgrade` | `target_version`（可选，为空自动升级到最新）、`force`（可选，`1` 时强制清除残留升级锁与卡死任务后重新升级） | 启动升级：返回 `task_id`、`from_version`、`target_version`、`upgrade_path`、`status`（success/failed）；存在活跃任务且未强制时返回 60013 |
| GET | `/admin/versionmgr/api/upgrade/status` | `upgradeStatus` | 无 | 升级任务进度：`task_id`、`status`（idle/running/success/failed/rolled_back/rollback_failed）、`completed_steps`、`remaining_steps`、`progress`（0-100）、`error_message` |
| POST | `/admin/versionmgr/api/self-upgrade` | `selfUpgrade` | 无 | 升级版本管理应用自身到市场最新版（不跳转应用管理）：返回 `app_id`、`from_version`、`to_version`；失败返回 60021 |
| POST | `/admin/versionmgr/api/rollback` | `rollback` | 无 | 回滚到上一版本：`current_version`、`rollback_to`、`status` |
| GET | `/admin/versionmgr/api/upgrade-path` | `upgradePath` | `target`（目标版本） | 升级路径详情：`from_version`、`target_version`、`path`、`all_available`、`missing_packages` |

### 4.2 升级包管理（PackageController）

| 方法 | 路径 | 控制器方法 | 参数 | 返回说明 |
|------|------|-----------|------|---------|
| GET | `/admin/versionmgr/api/packages` | `list` | `from_version`、`to_version`、`source`、`per_page`（可选） | 升级包分页列表（changelog 动态拉取） |
| POST | `/admin/versionmgr/api/packages/upload` | `doUpload` | `package`（必填 file，mimes:zip，max:102400KB） | 上传校验并入库：返回升级包记录或错误（60001/60002/60005） |
| DELETE | `/admin/versionmgr/api/packages/{id}` | `delete` | 路径 `id` | 删除升级包（有升级任务时返回 60013） |
| POST | `/admin/versionmgr/api/packages/{id}/upgrade` | `upgrade` | 路径 `id` | 按升级包手动升级 |

### 4.3 版本修复（RepairController）

| 方法 | 路径 | 控制器方法 | 参数 | 返回说明 |
|------|------|-----------|------|---------|
| GET | `/admin/versionmgr/api/repair/check` | `check` | 无 | 远程最新版本对比：`current_version`、`latest_version`、`has_update`、`program_download_url` |
| POST | `/admin/versionmgr/api/repair/prepare` | `prepare` | `to_version`（必填） | 下载完整程序包并对比：返回 `diff_files`（path/status/local_size/remote_size/hash）、`diff_count` |
| POST | `/admin/versionmgr/api/repair/execute` | `execute` | `files`（必填数组，长度≥1） | 执行修复：返回 `success_count`、`failed_count`、`skipped_count`、`migration_executed`、`failed_files`、`backup_path` |
| GET | `/admin/versionmgr/api/repair/status` | `status` | 无 | 修复任务状态（state.json 内容） |
| POST | `/admin/versionmgr/api/repair/cleanup` | `cleanup` | 无 | 清理临时文件并重置状态为 idle |

### 4.4 升级历史（HistoryController）

| 方法 | 路径 | 控制器方法 | 参数 | 返回说明 |
|------|------|-----------|------|---------|
| GET | `/admin/versionmgr/api/history` | `list` | `version`、`upgrade_result`、`per_page`（可选） | 历史版本分页列表（含操作人 `operator`） |

### 4.5 错误码约定

| 错误码 | 含义 |
|--------|------|
| 60001 | 常规业务错误（升级包不存在/处理失败、启动升级失败、修复失败） |
| 60002 | 升级包格式/内容校验失败（缺 upgrade.json、字段缺失、路径非法、黑名单文件） |
| 60003 | 无法获取当前版本信息 |
| 60004 | 无可用升级版本/无法计算升级路径 |
| 60005 | 校验失败（checksum 不匹配、禁止降级） |
| 60010 | 回滚相关错误（无备份文件、无可回滚版本） |
| 60011 | 远程版本服务不可用/未启用 |
| 60012 | 升级包下载失败 |
| 60013 | 当前有升级/修复任务正在执行 |
| 60020 | 版本管理应用自身有新版本，需先升级该应用再执行系统升级（前端会就地调用 `self-upgrade` 自动升级） |
| 60021 | 版本管理应用自升级失败/无需升级（禁用失败、升级失败、恢复启用失败等，message 中含具体原因） |

### 4.6 调用示例

```bash
# 检查远程最新版本
GET /admin/versionmgr/api/check
# 响应
{
  "code": 0,
  "data": {
    "has_update": true,
    "current_version": "5.0.1",
    "latest_version": "5.0.7",
    "upgrade_path": [
      { "from": "5.0.1", "to": "5.0.3", "build": "2026060101",
        "changelog": "修复若干问题", "download_url": "/api/versionsvr/download/5.0.1/to/5.0.3",
        "available": true, "source": "remote" }
    ],
    "is_skipped": false,
    "packages_ready": true,
    "changelog": "5.0.3: 修复若干问题"
  }
}

# 启动升级
POST /admin/versionmgr/api/upgrade
{"target_version": "5.0.7"}

# 轮询升级状态
GET /admin/versionmgr/api/upgrade/status
# 响应
{
  "code": 0,
  "data": {
    "task_id": "upgrade_20260812_101530",
    "status": "running",
    "completed_steps": ["5.0.3"],
    "remaining_steps": ["5.0.7"],
    "progress": 50,
    "error_message": null
  }
}
```

---

## 五、操作使用指南

### 5.1 环境要求

- CmsPro v5.0.0+，PHP 8.3+
- 服务器可访问版本服务域名（`config('apps.market.api_url')`，默认 `https://v5.cmspro.cn`）
- `storage/app_versionmgr/` 目录可写（升级包、备份、修复临时文件均存放于此）
- 建议服务器安装 mysqldump / mysql 客户端（自动备份/恢复首选，不可用时应用内降级方案兜底）
- 升级/修复涉及大量文件操作，建议 `memory_limit` ≥ 512M（代码内已通过 `ini_set` 尝试提升）

### 5.2 安装

1. 在 CmsPro 后台「应用市场」安装版本管理应用
2. 安装过程执行迁移创建数据表，并初始化一条当前系统版本记录（`status=1`，来源 `config('app.version')`）
3. 确认后台出现「版本管理」菜单

### 5.3 日常操作

**检查更新**：进入「版本总览」点击检查，若存在新版本可查看升级路径与更新日志；不需要的版本可「跳过」。

**执行升级**：
1. 进入「升级管理」，系统自动检查升级包是否就绪（本地已上传或远程可下载）
2. 点击升级按钮（可指定目标版本），等待升级完成（期间会先备份代码与数据库）
3. 轮询状态直至显示成功；若失败，系统自动回滚并保留备份

**手动升级**：在升级管理页上传 zip 升级包（须含 `upgrade.json`），上传成功后点击对应升级包的「升级」。

**版本回滚**：在「升级历史」或总览页点击回滚，将当前版本恢复到上一版本（基于备份文件）。

**版本修复**：
1. 「版本修复」页点击检查远程最新版本
2. 选择目标版本点击「准备」，等待下载完整程序包并对比出差异文件
3. 勾选需要修复的文件点击「执行」（自动备份被覆盖文件，选中的迁移文件会自动执行）
4. 修复完成后如需清理临时文件可点击「清理」

---

## 六、配置参数说明

本应用无 `config_groups`（manifest.json 中未声明），运行时依赖以下全局配置项：

| 配置项 | 默认值 | 说明 |
|--------|--------|------|
| `apps.market.enabled` | 由系统配置 | 是否启用远程版本服务，未启用时版本检查/修复返回 60011 |
| `apps.market.api_url` | - | 版本服务地址（如 `https://v5.cmspro.cn`），升级包下载、步骤、changelog 接口均基于此拼接 |
| `apps.market.cache_ttl` | 3600 | 最新版本与升级路径缓存的秒数 |
| `app.version` | 5.0.1 | 系统版本号（无版本记录时的兜底值） |

---

## 七、常见问题解答

**Q1：检查版本提示「远程版本服务不可用」（60011）**
- 检查 `apps.market.enabled` 是否开启、`apps.market.api_url` 是否配置正确
- 确认服务器能访问版本服务域名（应用内 HTTP 请求关闭了 SSL 校验，但需网络可达）
- 查看日志中 `版本检查失败` 相关记录

**Q2：升级报「目录不可写」/「文件不可写」**
- 错误信息会附带目录权限、属主、PHP 用户提示，按提示执行 `chmod -R 755 {base_path}` 并调整属主为 Web 运行用户

**Q3：升级失败后如何处理**
- 升级单步失败会自动触发回滚，可通过「升级历史」查看失败原因（`error_message`、`upgrade_result`）
- 若需人工介入，备份文件位于 `storage/app_versionmgr/backups/`，可手动恢复

**Q4：提示「当前有升级任务正在执行」（60013）**
- 存在残留的升级锁或 `storage/app_versionmgr/upgrade_task.json` 任务文件
- 常见于升级异常中断（进程被杀、超时等）导致任务状态卡在 running；前端「立即升级」遇到 60013 会弹出选择框：**继续等待**（关闭对话框）或**强制升级**（携带 `force=1` 重新请求，后端跳过活跃任务检查并执行 `forceClearUpgradeLock()` 清除残留锁与任务文件后重新升级）
- 若仍异常，可手动删除 `upgrade_task.json` 及 `cache_locks` 表中 `system_upgrade` 相关记录

**Q5：升级包上传报「校验失败（checksum 不匹配）」（60005）**
- 确认 zip 文件未被修改，`upgrade.json` 中的 checksum 需为 `sha256:{文件sha256}` 或与文件一致

**Q6：修复时「准备阶段失败」**
- 失败会保留现场（`storage/app_versionmgr/repair/` 下 downloads/extracted 目录），查看日志定位后，通过「清理」接口清理，再重新准备

**Q7：版本修复提示「当前状态不允许执行修复」（60013）**
- 必须先调用 `prepare` 完成对比（状态为 `awaiting_selection`）后才能执行 `execute`

**Q8：升级/回滚报 `Class "App\Helpers\AppPathHelper" not found`？**
- 说明运行环境的旧版本框架缺少框架级 `App\Helpers\AppPathHelper` 类（该升级包依赖了新框架能力）。
- 本应用已内置自足路径助手 `App\Apps\Versionmgr\Support\AppPathHelper`，升级到本应用新版本后无需框架级类即可正常升级/回滚。
- 若仍出现，核对运行的应用是否已是新版本（含 `Support/AppPathHelper.php`），并执行 `php artisan optimize:clear` 清理缓存。

---

## 八、移动端适配（v1.1.8）

应用已在 `manifest.json` 声明 `mobile`，在 CmsPro WebOS 移动桌面中作为普通应用图标出现，点击后在应用壳 iframe 内打开：

```json
"mobile": {
  "support": true,
  "entry": "/admin/versionmgr/mobile",
  "phone": true,
  "pad": true,
  "ui": "webos-wm"
}
```

> 安装/升级时框架才会把 manifest 写入 `apps.manifest`。只改代码不升级应用，移动桌面仍按旧清单判断，不会出现图标。

### 8.1 移动端页面

| 路由 | 页面 | 能力 |
|------|------|------|
| `/admin/versionmgr/mobile` | 版本总览 | 当前版本 / Build / 安装时间；检查更新；新版本信息与更新日志；立即升级、跳过版本；升级包与历史统计；最近 3 条升级记录；根页导航（回桌面 / 桌面版入口） |
| `/admin/versionmgr/mobile/packages` | 升级包 | 全部 / 本地上传 / 远程下载筛选；包卡片（版本、Build、大小、来源、状态）；详情（Markdown 更新日志）；单包升级 / 重新执行 / 删除；上传 zip |
| `/admin/versionmgr/mobile/history` | 升级历史 | 全部 / 成功 / 失败筛选；版本、Build、升级类型、操作人、时间、错误信息；分页加载 |
| `/admin/versionmgr/mobile/repair` | 版本修复 | 当前版本信息；远程最新版本检查与更新日志；桌面端修复流程说明与入口 |

### 8.2 实现约定

- 页面只使用 WebOS 移动组件库 `wm-*`（`/apps/cmspro.webos/css/webos-mobile.css`、`webos-mobile.js`），不引入 Layui / Pear，不修改框架代码。
- 所有数据与操作复用应用现有 `/admin/versionmgr/api/*` 接口，移动端未新增后端接口。
- 升级使用 `POST /api/upgrade` 或 `POST /api/packages/{id}/upgrade`，前端同步等待并每 2.5s 轮询 `/api/upgrade/status`；网络中断时继续轮询，服务恢复后按最终状态刷新，不因请求中断直接判失败。
- 升级进度使用页面内全屏遮罩，禁止误触关闭；失败展示 `error_message` 并提供关闭。
- 版本修复涉及逐项勾选差异文件，移动端只提供远程检查与桌面端入口，实际差异勾选、执行、清理仍在桌面端完成，避免手机误操作覆盖系统文件。
- 在 WebOS 壳内通过 `WM.shell.navbar(true, 标题)` 声明本页自带 `wm-navbar`，外壳据此隐藏自己的标题栏，避免出现两个页面标题；标题变化用 `WM.shell.title()` 同步。
- 根页（版本总览）左侧关闭按钮走 `VMG.exit()`：外壳内 `webos:close` 关闭应用，独立访问跳 `/admin/cmspro/webos/mobile`；子页左侧返回用真实 `href` 指向版本总览。
- 升级包、升级历史、版本修复三页的右侧导航按钮分别为上传、刷新、桌面版入口，均为页面级操作，不下沉到外壳。

### 8.3 验收要点

- 手机 430px / 平板 768–1199px 无横向滚动、按钮不溢出、底部不被安全区遮挡。
- `manifest.mobile.support` 为 `false` 或缺失时，移动桌面完全不显示该应用。
- 升级中刷新/断网后重新进入，能通过升级历史确认最终结果。

---

## 更新日志

| 版本 | 日期 | 更新人 | 变更内容 |
|------|------|--------|----------|
| v1.0.0 | 2026-08-12 | 开发团队 | 初始版本 |
| v1.1.1 | 2026-09-23 | 开发团队 | 修复 `runMigrations` Windows 路径失效导致升级迁移被静默跳过（改绝对路径 + `--realpath`，并检测 `Nothing to migrate` 显式失败）；新增升级前应用自身版本校验（`60020` 拦截 + 仪表盘引导前往应用管理升级）；迁移表注释 DDL 按 MySQL 驱动执行以兼容 SQLite 测试库；新增应用级测试 `UpgradeServiceSelfCheckTest` |
| v1.1.3 | 2026-11-14 | 开发团队 | 修复同版本升级包重复上传报 `filesize(): stat failed` 导致无法再次上传（临时文件校验、覆盖前取大小、新旧文件同路径时不删除）；支持同版本（含同构建号）升级包「重新执行」，前端按钮与二次确认、后端放行，同版本重跑失败回滚保留原当前版本记录并优先使用本次备份；新增应用级测试 `PackageServiceUploadTest` |
| v1.1.3 | 2026-11-16 | 开发团队 | 修复升级异常中断后任务状态卡死导致无法再次升级：新增「强制升级」能力（`POST /api/upgrade` 支持 `force=1`，跳过活跃任务检查并强制清除残留锁与任务文件），前端遇 60013 弹出「继续等待 / 强制升级」选择框；版本总览更新日志改为 Markdown 渲染并按行截断（当前版本 2 行、新版本提示 1 行），超出显示「查看详情」弹层；新增应用级测试 `UpgradeServiceForceTest` |
| v1.1.3 | 2026-11-16 | 开发团队 | 升级包列表更新日志改为单行截断显示，操作列新增「详情」按钮，弹层中以 Markdown 渲染展示完整更新信息（含源版本/目标版本/构建号） |
| v1.1.3 | 2026-11-16 | 开发团队 | 版本修复页更新日志改为 Markdown 渲染并单行截断显示，超出时显示「查看详情」弹层；顺带修正更新日志区块初始即显示的重复 style 属性问题 |
| v1.1.7 | 2026-12-10 | 开发团队 | 升级前备份与回滚范围收窄为**系统表**（排除 `app_{app_id}_` 应用数据表，框架自身 `app_backups`/`app_dependencies`/`app_operation_logs` 白名单保留），修复自动回滚从未恢复数据库的问题并接入自动/手动回滚；修复 mysqldump 表名反引号、GTID、stderr 混入 SQL 导致备份不可恢复的问题；新增 `POST /api/self-upgrade` 在后台直接升级本应用（禁用→市场升级→启用，防回退保护），仪表盘遇到 `60020` 不再跳转应用管理而是自动升级并继续系统升级（新增错误码 `60021`）；版本判断口径改为取安装记录与磁盘 manifest 较高值；新增应用级测试 `BackupServiceScopeTest`、`SelfUpgradeServiceTest` |
| v1.1.8 | 2026-12-12 | 开发团队 | 新增移动端适配：`manifest.mobile` 声明、版本总览 / 升级包 / 升级历史 / 版本修复四个移动页；复用现有 API 与 WebOS `wm-*` 组件库；升级进度遮罩与断网续查；版本修复移动端仅做检查与桌面端引导 |
| v1.1.9 | 2026-12-12 | 开发团队 | 移动端导航按 WebOS 规范分层：总览页补根页 `wm-navbar`（回桌面 / 标题 / 桌面版），子页保持独立导航；接入 `WM.shell.navbar()` 声明自带导航，外壳不再叠加标题栏，消除「升级包」双标题 |
