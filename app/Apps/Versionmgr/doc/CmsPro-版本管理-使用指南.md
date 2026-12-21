# CmsPro-版本管理-使用指南

> 版本：1.0.0 | 更新日期：2026-08-13
> 应用版本：1.0.7 | 应用 ID：versionmgr

---

## 一、环境要求

| 项目 | 要求 |
|------|------|
| CmsPro 版本 | v5.0.0 及以上 |
| PHP 版本 | >= 8.3 |
| 数据库 | MySQL |
| 网络 | 服务器可访问版本服务域名（`config('apps.market.api_url')`，默认 `https://v5.cmspro.cn`） |
| 目录权限 | `storage/app_versionmgr/` 目录可写（升级包、备份、修复临时文件均存放于此） |
| 系统工具 | 建议安装 mysqldump / mysql 客户端（自动备份/恢复首选，不可用时应用内降级方案兜底） |
| 内存 | 建议 `memory_limit` ≥ 512M（代码内已通过 `ini_set` 尝试提升） |

---

## 二、安装

### 2.1 安装步骤

1. 在 CmsPro 后台「应用市场」安装版本管理应用。
2. 安装过程执行迁移创建数据表，并初始化一条当前系统版本记录（`status=1`，来源 `config('app.version')`）。
3. 确认后台出现「版本管理」菜单。

### 2.2 升级与卸载

- **升级**：在应用管理执行升级，触发 `Install@upgrade` 执行迁移。
- **卸载**：后台卸载应用触发 `Install@uninstall`，回滚迁移并删除数据表。卸载前请确认不再需要历史数据。
- **重要**：执行系统版本升级前，版本管理应用会先校验自身是否为最新——若应用市场存在该应用的新版本，系统升级会被拦截（错误码 `60020`），仪表盘会**直接在后台自动升级版本管理应用**（禁用 → 从市场升级 → 启用）并在完成后自动继续系统升级，无需跳转「应用管理」；若自动升级失败，可到「应用管理」中手动升级（禁用 → 升级 → 启用）后重试。判断版本时取安装记录与本地 `manifest.json` 的较高值，本地代码版本不低于市场包时会跳过自动升级，避免覆盖本地更新的代码。

---

## 三、功能验证

### 3.1 后台验证

| 菜单 | 路径 | 验证要点 |
|------|------|----------|
| 版本总览 | `/admin/versionmgr` | 展示当前系统版本、构建号、安装时间与更新日志 |
| 升级管理 | `/admin/versionmgr/packages` | 展示升级包列表，支持上传 zip 升级包、手动删除、按包执行升级 |
| 版本修复 | `/admin/versionmgr/repair` | 检查远程最新版本 → 下载完整程序包 → 对比差异文件 → 勾选修复 → 执行修复 |
| 升级历史 | `/admin/versionmgr/history` | 分页展示历史升级记录，支持按版本号、升级结果筛选 |

### 3.2 用户端/前端验证

本应用为纯后台应用，无用户端/前端页面。

### 3.3 API 验证

#### 版本总览与检查（前缀 `/admin/versionmgr/api`）

| 方法 | 路径 | 说明 |
|------|------|------|
| GET | `/current` | 当前版本信息 |
| GET | `/check` | 版本检查结果（`has_update`、`upgrade_path`、`is_skipped`、`packages_ready`） |
| POST | `/skip` | 跳过指定版本提醒（`version`、`build`） |
| POST | `/upgrade` | 启动升级（`target_version` 可选） |
| GET | `/upgrade/status` | 升级任务进度（`status`、`progress`、`error_message`） |
| POST | `/rollback` | 回滚到上一版本 |
| GET | `/upgrade-path` | 升级路径详情（`target`） |

#### 升级包管理（前缀 `/admin/versionmgr/api`）

| 方法 | 路径 | 说明 |
|------|------|------|
| GET | `/packages` | 升级包分页列表 |
| POST | `/packages/upload` | 上传升级包（zip，含 `upgrade.json`） |
| DELETE | `/packages/{id}` | 删除升级包 |
| POST | `/packages/{id}/upgrade` | 按升级包手动升级 |

#### 版本修复（前缀 `/admin/versionmgr/api`）

| 方法 | 路径 | 说明 |
|------|------|------|
| GET | `/repair/check` | 远程最新版本对比 |
| POST | `/repair/prepare` | 下载完整程序包并对比（`to_version`） |
| POST | `/repair/execute` | 执行修复（`files` 数组） |
| GET | `/repair/status` | 修复任务状态 |
| POST | `/repair/cleanup` | 清理临时文件并重置状态 |

#### 升级历史（前缀 `/admin/versionmgr/api`）

| 方法 | 路径 | 说明 |
|------|------|------|
| GET | `/history` | 历史版本分页列表（`version`、`upgrade_result`、`per_page`） |

### 3.4 日常操作流程

**检查更新**：进入「版本总览」点击检查，若存在新版本可查看升级路径与更新日志；不需要的版本可「跳过」。

**执行升级**：
1. 进入「升级管理」，系统自动检查升级包是否就绪（本地已上传或远程可下载）。
2. 点击升级按钮（可指定目标版本），等待升级完成（期间会先备份代码与数据库）。
3. 轮询状态直至显示成功；若失败，系统自动回滚并保留备份。

**手动升级**：在升级管理页上传 zip 升级包（须含 `upgrade.json`），上传成功后点击对应升级包的「升级」。

**上传升级（版本总览快捷入口）**：版本总览页「当前版本」标题行右侧提供「上传升级」按钮，选择本地 zip 升级包上传成功后可直接确认并立即执行升级（复用总览页升级进度与轮询展示），主要用于版本升级测试场景，免于在升级管理页二次操作。

**重新执行（同版本重跑）**：升级包目标版本与当前系统版本一致时，按钮显示为「重新执行」，二次确认后会用该升级包覆盖当前系统文件并重新创建备份，可用于修复已升级系统或重新应用重建后的同版本升级包；执行失败会自动回滚并保留原系统版本状态。

**版本回滚**：在「升级历史」或总览页点击回滚，将当前版本恢复到上一版本（基于备份文件）。

**版本修复**：
1. 「版本修复」页点击检查远程最新版本。
2. 选择目标版本点击「准备」，等待下载完整程序包并对比出差异文件。
3. 勾选需要修复的文件点击「执行」（自动备份被覆盖文件，选中的迁移文件会自动执行）。
4. 修复完成后如需清理临时文件可点击「清理」。

---

## 四、卸载验证

1. 在后台「应用市场」卸载本应用。
2. 确认 `app_versionmgr_*` 系列数据表已被删除。
3. 确认后台「版本管理」菜单已消失。

---

## 五、目录结构

```
Versionmgr/
├── Controllers/               # Dashboard / Version / Package / Repair / History 控制器
├── Jobs/
│   └── UpgradeJob.php         # 升级队列任务（当前升级改为同步执行，任务类保留）
├── Migrations/                # 数据库迁移（3 张表）
├── Models/                    # SystemVersion / UpgradePackage / SkipRecord
├── Routes/
│   └── web.php                # 后台路由
├── Services/                  # VersionCheck / Upgrade / Package / Backup / Repair 服务
├── Views/                     # dashboard / package / repair / history 视图
├── doc/                       # 应用文档
├── Hooks.php                  # 注册 user.after_login 钩子（预留）
├── Install.php                # 安装/卸载/升级脚本
├── ServiceProvider.php        # 服务提供者
├── icon.png                   # 应用图标
└── manifest.json              # 应用清单
```

---

## 六、常见问题

**Q1：检查版本提示「远程版本服务不可用」（60011）？**
- 检查 `apps.market.enabled` 是否开启、`apps.market.api_url` 是否配置正确。
- 确认服务器能访问版本服务域名（应用内 HTTP 请求关闭了 SSL 校验，但需网络可达）。
- 查看日志中「版本检查失败」相关记录。

**Q2：升级报「目录不可写」/「文件不可写」？**
- 错误信息会附带目录权限、属主、PHP 用户提示，按提示执行 `chmod -R 755 {base_path}` 并调整属主为 Web 运行用户。

**Q3：升级失败后如何处理？**
- 升级单步失败会自动触发回滚，可通过「升级历史」查看失败原因（`error_message`、`upgrade_result`）。
- 若需人工介入，备份文件位于 `storage/app_versionmgr/backups/`，可手动恢复。

**Q4：提示「当前有升级任务正在执行」（60013）？**
- 存在残留的升级锁或 `storage/app_versionmgr/upgrade_task.json` 任务文件，常见于上次升级异常中断（进程被杀、超时等）导致任务状态卡死。
- 在版本总览页点击「立即升级」遇到该提示时，会弹出选择框：选择**继续等待**（关闭对话框，适合确有升级在进行）或**强制升级**（强制清除残留锁与卡死任务后重新发起升级，请确认没有其他管理员正在升级）。
- 若仍异常，可手动删除 `upgrade_task.json` 及 `cache_locks` 表中 `system_upgrade` 相关记录。

**Q5：升级包上传报「校验失败（checksum 不匹配）」（60005）？**
- 确认 zip 文件未被修改，`upgrade.json` 中的 checksum 需为 `sha256:{文件sha256}` 或与文件一致。

**Q6：修复时「准备阶段失败」？**
- 失败会保留现场（`storage/app_versionmgr/repair/` 下 downloads/extracted 目录），查看日志定位后，通过「清理」接口清理，再重新准备。

**Q7：版本修复提示「当前状态不允许执行修复」（60013）？**
- 必须先调用 `prepare` 完成对比（状态为 `awaiting_selection`）后才能执行 `execute`。

**Q8：升级/回滚报 `Class "App\Helpers\AppPathHelper" not found`？**
- 说明旧版本框架缺少框架级 `App\Helpers\AppPathHelper` 类。
- 本应用已内置自足路径助手 `App\Apps\Versionmgr\Support\AppPathHelper`（不依赖框架级类），将版本管理应用升级到新版本后即可正常升级/回滚。
- 若升级后仍报错，确认应用已含 `Support/AppPathHelper.php`，并执行 `php artisan optimize:clear` 清理缓存。

---

## 七、版本历史

| 版本 | 日期 | 变更内容 |
|------|------|----------|
| 1.0.7 | 2026-08-13 | 当前版本 |
| 1.0.0 | 2026-08-12 | 初始版本 |
