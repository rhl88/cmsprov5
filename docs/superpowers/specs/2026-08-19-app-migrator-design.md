# 一键迁移应用（CmsproMigrator）设计文档

> 版本：1.0.0 | 更新日期：2026-08-19
> 应用 ID：`cmspro.migrator` | 应用名称：一键迁移

## 一、背景与目标

在旧系统安装本应用生成迁移包，在新系统安装本应用导入迁移包，实现旧系统数据与文件的完整一键迁移。

**已确认的需求边界**（用户确认于 2026-08-19）：

| 决策点 | 结论 |
|--------|------|
| app_id | `cmspro.migrator`（目录名 `CmsproMigrator`，表前缀 `app_cmspro_migrator_`，路由前缀 `/admin/cmspro/migrator`） |
| 传输方式 | **两种都要**：导出包下载/上传 + 网络直连拉取 |
| 迁移范围 | 数据库全量数据 + `public/uploads` + `app/Apps` 代码 + `public/apps` 资源 |
| 导入策略 | **覆盖式**（导入前清空对应表和目录，完全以旧系统数据为准） |

## 二、总体架构（方案 A：统一包格式 + 双通道）

无论哪种传输方式，旧系统都先生成同一格式的「迁移包」：

- **导出包方式**：旧系统生成加密迁移包 → 下载 → 新系统上传导入
- **直连方式**：新系统凭令牌通过 API 分块拉取同一个包 → 导入

打包、校验、导入逻辑完全复用，仅传输通道不同。凭证（拉取令牌）掌握在接收端，旧系统暴露面最小。

```
旧系统（导出端）                       新系统（导入端）
┌──────────────────────┐             ┌──────────────────────┐
│ ① 预检（空间/环境/设置）│             │ ① 预检（空间/包校验）  │
│ ② 导出 Job 生成迁移包  │──下载/上传──▶│ 接收 zip 落盘         │
│    （队列异步+进度轮询）│             │                      │
│    同一个包 + pull_token│──API分块拉取─▶│ 直连拉取+sha256校验   │
│ ③ 自动删包/兜期清理    │             │ ② 自动备份当前系统     │
└──────────────────────┘             │ ③ 恢复SQL+重加密+覆盖文件│
                                     │ ④ 校验报告+自动删包/回滚 │
                                     └──────────────────────┘
```

## 三、迁移包格式（两种通道共用）

```
storage/app_migrator/packages/migrate_20260819xxxxxx.zip
├── manifest.json            # 源站版本/表清单/文件统计/加密清单引用/签名
├── database/                # SQL 分卷（复用 DatabaseBackupHelper）
│   ├── volume_manifest.json
│   ├── db_backup.sql
│   └── db_backup.part2.sql ...
├── encrypt_map/             # 加密字段清单（按表：行 id + 列名）
│   └── {table}.json
├── uploads.zip              # public/uploads 完整内容
├── apps_code.zip            # app/Apps 代码（排除 .git / .env）
└── public_apps.zip          # public/apps 资源副本
```

- **表范围**：全量表（含 `migrations` 保证应用迁移记录一致），跳过运行时表：`sessions / cache / cache_locks / jobs / job_batches / failed_jobs / password_reset_tokens / personal_access_tokens`
- **加密字段处理**：复用 `KeyMigrationService` 的识别逻辑（`eyJpdiI6` 前缀）。导出时解密为明文写入 SQL 并记录 `encrypt_map/{table}.json`；导入端执行 SQL 后按清单用**新系统 APP_KEY 重新加密**
- **包安全**：zip AES-256 加密（`ZipArchive::setEncryptionName`），包密码由导出端生成、界面展示，导入时需输入；manifest 含 sha256 签名

## 四、前置预检模块（任务启动的硬性门槛，用户强制要求）

**所有检查与设置操作必须在备份任务正式启动前完成，确保备份过程不受中断地完整执行。**

### 4.1 空间预测算法（保守估算）

```
峰值需求 = SQL暂存区 + 最终包体积 + 100MB 安全余量

db_size     = Σ(data_length + index_length)  -- information_schema，排除运行时表
files_size  = uploads + app/Apps + public/apps 递归统计
SQL暂存区   = db_size × 1.2                  -- INSERT 语句文本开销
最终包体积  = db_size × 0.4 + files_size × 0.95  -- SQL 压缩率高，媒体文件几乎压不动

准入条件：峰值需求 ≤ disk_free_space(storage) × 安全阈值(默认85%)
```

### 4.2 预检接口 `GET /admin/cmspro/migrator/export/precheck` 返回

```json
{
  "pass": true,
  "blockers": [],
  "disk": { "free_bytes": 53687091200, "required_peak_bytes": 3221225472 },
  "items": [
    { "name": "database", "source_bytes": 104857600, "est_stage_bytes": 125829120, "est_zip_bytes": 41943040 },
    { "name": "uploads",  "source_bytes": 2097152000, "est_zip_bytes": 1992294400 }
  ],
  "env": { "zip_extension": true, "zip_aes_support": true, "storage_writable": true },
  "settings": { "auto_delete_after_sync": true, "package_retention_hours": 72 }
}
```

### 4.3 阻止策略

- `pass=false`（空间不足 / 缺 zip 扩展 / 存储不可写 / 设置未保存）时，前端「开始备份」按钮**强制禁用**，逐项列出阻断原因与空间缺口明细
- **预检通过结果有效期 5 分钟**（Cache），超时启动任务需重新预检，防止检查后磁盘被其他任务占满

## 五、系统设置项（manifest config_groups 声明）

| code | 名称 | 类型 | 默认值 | 作用端 |
|------|------|------|--------|--------|
| `app_cmspro_migrator_auto_delete_after_sync` | 同步完成后自动删除备份包 | switch | 1 开启 | 两端：导出端包被完整拉取校验后删除；导入端导入成功后删除包 |
| `app_cmspro_migrator_package_retention_hours` | 备份包保留时长（小时） | number | 72 | 导出端兜底：超期自动清理（防下载型包滞留） |
| `app_cmspro_migrator_volume_size_mb` | SQL 分卷大小（MB） | number | 50 | 导出端 |
| `app_cmspro_migrator_space_safety_percent` | 磁盘空间安全阈值（%） | number | 85 | 两端预检 |
| `app_cmspro_migrator_import_auto_backup` | 导入前自动备份当前系统 | switch | 1 | 导入端 |
| `app_cmspro_migrator_direct_token_ttl_minutes` | 直连拉取令牌有效期（分钟） | number | 60 | 导出端 |

导出向导页内嵌设置确认步骤，可直接调整保存，保存动作完成后才放行「开始备份」。

## 六、导出流程（队列 Job 异步执行，前端轮询进度）

```mermaid
flowchart TD
    A[导出向导页] --> B[① 空间/环境预检]
    B -- pass=false --> B1[展示阻断明细 禁用启动]
    B -- pass --> C[② 设置确认与保存]
    C --> D[③ 启动导出 Job]
    D --> E[DB分卷SQL写入+加密字段解密并记录encrypt_map]
    E --> F[逐文件打包zip uploads/apps_code/public_apps]
    F --> G[AES-256加密+manifest签名+sha256]
    G --> H[status=done 展示下载链接/直连令牌]
    H --> I{auto_delete_after_sync?}
    I -- 直连拉取完成校验通过 --> J[自动删包]
    I -- 下载型 --> K[按保留时长兜底清理]
```

- Job 内 `set_time_limit(0)`，逐表分页写 SQL（复用 `DatabaseBackupHelper::streamTableDataPage` 分卷机制），进度（当前表/总表、已处理行数）写入 packages 表，前端轮询
- 导出完成生成 `pull_token`（64 位随机 hex，绑定包 ID，按设置项有效期过期）供直连拉取

## 七、导入流程（覆盖式，含导入前自动备份）

```mermaid
flowchart TD
    A[导入向导页] --> B{来源}
    B -- 上传 --> C[接收zip落盘]
    B -- 直连 --> C2[凭令牌分块拉取+sha256校验]
    C & C2 --> D[输入包密码 解密解压]
    D --> E[① 导入端预检: 空间+manifest+签名]
    E -- fail --> E1[阻断 展示原因]
    E -- pass --> F[② 自动备份当前系统 DB+文件]
    F --> G[③ streamRestore恢复SQL: 表存在TRUNCATE+INSERT 不存在CREATE]
    G --> H[④ encrypt_map用本站APP_KEY重加密]
    H --> I[⑤ 覆盖uploads/public/apps/app/Apps目录]
    I --> J[⑥ 重建缓存 Artisan::call cache:clear等]
    J --> K[⑦ 校验: 表行数对比+文件数对比 → 迁移报告]
    K --> L{导入成功?}
    L -- 是 --> M[自动删包 若开关开启] --> N[提示: sessions未迁移 请用旧系统账号重新登录]
    L -- 否 --> O[展示失败项 支持从②的备份回滚]
```

## 八、直连拉取机制

- 导出完成后生成 `pull_token`（64 位随机 hex，绑定包 ID，按设置项有效期过期）
- 新系统导入页填「旧系统地址 + 令牌」→ 依次调用：
  - `POST /api/apps/migrator/pull/info` → 包元信息 + 分块清单（4MB/块，含每块 sha256）
  - `POST /api/apps/migrator/pull/chunk` → 流式输出二进制块
  - `POST /api/apps/migrator/pull/complete` → 导出端标记已拉取 → 触发自动删包（开关开启时）
- 路由走 home 端（无登录态，令牌即凭证），单独 `throttle:240,1`；令牌一次性（complete 后失效）

## 九、数据表（表前缀 `app_cmspro_migrator_`，含 create_time/update_time）

**packages**（导出任务）：id、status(pending/checking/packaging/done/failed)、file_path、file_size、password_hint_hash、pull_token、pull_token_expires_at、pulled_at、stats(json)、progress(json)、auto_delete(快照)、error_message、create_time、update_time

**imports**（导入任务）：id、source(文件名或URL)、mode(upload/pull)、status、precheck(json)、report(json)、backup_path、error_message、create_time、update_time

## 十、目录结构（应用内）

```
app/Apps/CmsproMigrator/
├── Composer/            # （无，走框架自动加载）
├── Config/app.php       # 默认配置
├── Controllers/
│   ├── Admin/           # ExportController / ImportController / SettingController
│   └── HomeApi/         # PullApiController（直连拉取）
├── Jobs/
│   ├── ExportPackageJob.php
│   └── ImportPackageJob.php
├── Migrations/          # packages / imports 建表
├── Models/              # Package / ImportLog
├── Routes/
│   ├── admin.php
│   └── home-api.php
├── Services/
│   ├── PrecheckService.php       # 空间预测与环境检查
│   ├── PackageExportService.php  # 打包（SQL+文件+加密清单）
│   ├── PackageImportService.php  # 导入（恢复+重加密+覆盖+校验）
│   ├── PullTokenService.php      # 令牌与分块
│   └── SizeEstimator.php         # 空间估算（MySQL/sqlite 双驱动抽象）
├── Tests/
│   ├── Unit/
│   └── Feature/
├── Views/Admin/
│   ├── export.blade.php
│   └── import.blade.php
├── doc/                 # 三类应用文档
├── Hooks.php
├── Install.php
├── ServiceProvider.php
└── manifest.json
```

## 十一、测试策略（laravel-testing 技能，Tests/ 放应用目录）

- **Unit**：空间估算器（各组合场景）、加密字段识别/清单构建
- **Feature**：
  - 预检 API（空间不足阻断 / 设置未保存阻断）
  - 导出 Job 小数据集端到端
  - 导入流程（含 APP_KEY 不同时重加密验证、覆盖式数据一致性）
  - 令牌拉取（有效性 / 过期 / 一次性）
- **SizeEstimator 抽象**：MySQL 走 information_schema，sqlite 测试环境走文件估算实现

## 十二、用户交互流程摘要

1. 旧系统：后台「一键迁移」→ 导出页 → 预检通过 → 确认设置 → 开始备份 → 下载包（或复制直连令牌）
2. 新系统：后台「一键迁移」→ 导入页 → 上传包/填旧站地址+令牌 → 输入包密码 → 预检 → 导入 → 查看迁移报告
3. 导入成功后提示：sessions 未迁移，请用旧系统账号在新系统重新登录（密码哈希已随 users 表迁移，可直接登录）
