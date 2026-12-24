# CMSPRO v5.x 介绍

<p align="center">
  <strong>模块化 · 应用化 · AI 原生的企业级管理系统</strong><br>
  <sub>基于 Laravel 13 + PHP 8.3，核心精简，能力按需扩展</sub>
</p>

<p align="center">
  <a href="https://www.cmspro.cn">官方网站</a> •
  <a href="https://www.cmspro.cn/help/2">安装教程</a> •
  <a href="https://www.cmspro.cn/apps">应用市场</a> •
  <a href="https://www.cmspro.cn/license">商业授权</a> •
  <a href="#界面预览">界面预览</a> •
  <a href="#核心特性">核心特性</a> •
  <a href="#快速开始">快速开始</a>
</p>

---

CMSPRO（思普科创 / 德品网络）是一套基于 **Laravel 13** 构建的**模块化、应用化企业级管理系统**。系统采用「**精简核心 + 插件化应用生态 + AI 能力中台**」架构，核心只保留必要的管理与基础设施能力，内容建站、社区、商城、支付、AI、微信公众号、行业业务与运维工具均以独立应用按需安装、启用、升级与卸载。

它不是把所有功能塞进一个后台的传统 CMS，而是一个可持续扩展的数字化应用平台：从官网、内容或单个行业应用开始，随业务增长逐步组合出完整的网站、会员、交易、AI 与行业系统，无需更换系统底座。

| 当前版本 | 应用规模 | 技术基线 | 交付形态 |
| --- | --- | --- | --- |
| **v5.1.23** | 135 个带 `manifest.json` 的应用（133 个独立 Git 仓库） | Laravel 13.24 / PHP ^8.3 / MySQL / Redis（推荐） | 源码部署、在线安装、SaaS、WebOS 桌面、小程序、版本服务端 / 客户端 |

> 应用数量随仓库演进会发生变化，以当前 `app/Apps/` 目录与各应用 `manifest.json` 为准。

## 界面预览

> 截图来自 `Cmsprohome` 应用资源，分为「传统后台」与「WebOS 模式」；WebOS 提供 **PC 模式、手机模式、平板模式** 三套响应式界面，适配桌面与移动终端。

| 传统后台 | WebOS PC 模式 | WebOS 移动端（手机 / 平板） |
|:---:|:---:|:---:|
| ![传统后台界面 1](docs/screenshots/admin/admin1.webp) | ![WebOS PC 模式界面 1](docs/screenshots/webos/pc/1.webp) | ![WebOS 手机模式界面 40](docs/screenshots/webos/phone/40.webp) |
| ![传统后台界面 2](docs/screenshots/admin/admin2.webp) | ![WebOS PC 模式界面 2](docs/screenshots/webos/pc/2.webp) | ![WebOS 平板模式界面 60](docs/screenshots/webos/pad/60.webp) |
| ![传统后台界面 9](docs/screenshots/admin/admin9.webp) | ![WebOS PC 模式界面 3](docs/screenshots/webos/pc/3.webp) | ![WebOS 手机模式界面 41](docs/screenshots/webos/phone/41.webp) |

<details>
<summary>传统后台界面截图（27 张）</summary>

| :---: | :---: | :---: |
| ![传统后台界面 admin1](docs/screenshots/admin/admin1.webp) | ![传统后台界面 admin2](docs/screenshots/admin/admin2.webp) | ![传统后台界面 admin3](docs/screenshots/admin/admin3.webp) |
| ![传统后台界面 admin4](docs/screenshots/admin/admin4.webp) | ![传统后台界面 admin5](docs/screenshots/admin/admin5.webp) | ![传统后台界面 admin6](docs/screenshots/admin/admin6.webp) |
| ![传统后台界面 admin7](docs/screenshots/admin/admin7.webp) | ![传统后台界面 admin8](docs/screenshots/admin/admin8.webp) | ![传统后台界面 admin9](docs/screenshots/admin/admin9.webp) |
| ![传统后台界面 admin10](docs/screenshots/admin/admin10.webp) | ![传统后台界面 admin11](docs/screenshots/admin/admin11.webp) | ![传统后台界面 admin12](docs/screenshots/admin/admin12.webp) |
| ![传统后台界面 admin13](docs/screenshots/admin/admin13.webp) | ![传统后台界面 admin14](docs/screenshots/admin/admin14.webp) | ![传统后台界面 admin15](docs/screenshots/admin/admin15.webp) |
| ![传统后台界面 admin16](docs/screenshots/admin/admin16.webp) | ![传统后台界面 admin17](docs/screenshots/admin/admin17.webp) | ![传统后台界面 admin18](docs/screenshots/admin/admin18.webp) |
| ![传统后台界面 admin19](docs/screenshots/admin/admin19.webp) | ![传统后台界面 admin20](docs/screenshots/admin/admin20.webp) | ![传统后台界面 admin21](docs/screenshots/admin/admin21.webp) |
| ![传统后台界面 admin22](docs/screenshots/admin/admin22.webp) | ![传统后台界面 admin23](docs/screenshots/admin/admin23.webp) | ![传统后台界面 admin24](docs/screenshots/admin/admin24.webp) |
| ![传统后台界面 admin25](docs/screenshots/admin/admin25.webp) | ![传统后台界面 admin26](docs/screenshots/admin/admin26.webp) | ![传统后台界面 admin27](docs/screenshots/admin/admin27.webp) |

</details>

### WebOS 模式

WebOS 是 CMSPRO 的桌面化管理界面：菜单变成应用窗口与桌面图标，权限、菜单与数据仍由框架统一管理，支持多窗口、任务栏、开始菜单、托盘与桌面图标自由排布，让后台管理拥有接近桌面操作系统的体验。

<details>
<summary>WebOS PC 模式截图（34 张）</summary>

| :---: | :---: | :---: |
| ![WebOS PC 模式界面 1](docs/screenshots/webos/pc/1.webp) | ![WebOS PC 模式界面 2](docs/screenshots/webos/pc/2.webp) | ![WebOS PC 模式界面 3](docs/screenshots/webos/pc/3.webp) |
| ![WebOS PC 模式界面 4](docs/screenshots/webos/pc/4.webp) | ![WebOS PC 模式界面 5](docs/screenshots/webos/pc/5.webp) | ![WebOS PC 模式界面 6](docs/screenshots/webos/pc/6.webp) |
| ![WebOS PC 模式界面 7](docs/screenshots/webos/pc/7.webp) | ![WebOS PC 模式界面 8](docs/screenshots/webos/pc/8.webp) | ![WebOS PC 模式界面 9](docs/screenshots/webos/pc/9.webp) |
| ![WebOS PC 模式界面 10](docs/screenshots/webos/pc/10.webp) | ![WebOS PC 模式界面 11](docs/screenshots/webos/pc/11.webp) | ![WebOS PC 模式界面 12](docs/screenshots/webos/pc/12.webp) |
| ![WebOS PC 模式界面 13](docs/screenshots/webos/pc/13.webp) | ![WebOS PC 模式界面 14](docs/screenshots/webos/pc/14.webp) | ![WebOS PC 模式界面 15](docs/screenshots/webos/pc/15.webp) |
| ![WebOS PC 模式界面 16](docs/screenshots/webos/pc/16.webp) | ![WebOS PC 模式界面 17](docs/screenshots/webos/pc/17.webp) | ![WebOS PC 模式界面 18](docs/screenshots/webos/pc/18.webp) |
| ![WebOS PC 模式界面 19](docs/screenshots/webos/pc/19.webp) | ![WebOS PC 模式界面 20](docs/screenshots/webos/pc/20.webp) | ![WebOS PC 模式界面 21](docs/screenshots/webos/pc/21.webp) |
| ![WebOS PC 模式界面 22](docs/screenshots/webos/pc/22.webp) | ![WebOS PC 模式界面 23](docs/screenshots/webos/pc/23.webp) | ![WebOS PC 模式界面 24](docs/screenshots/webos/pc/24.webp) |
| ![WebOS PC 模式界面 25](docs/screenshots/webos/pc/25.webp) | ![WebOS PC 模式界面 26](docs/screenshots/webos/pc/26.webp) | ![WebOS PC 模式界面 27](docs/screenshots/webos/pc/27.webp) |
| ![WebOS PC 模式界面 28](docs/screenshots/webos/pc/28.webp) | ![WebOS PC 模式界面 29](docs/screenshots/webos/pc/29.webp) | ![WebOS PC 模式界面 30](docs/screenshots/webos/pc/30.webp) |
| ![WebOS PC 模式界面 31](docs/screenshots/webos/pc/31.webp) | ![WebOS PC 模式界面 32](docs/screenshots/webos/pc/32.webp) | ![WebOS PC 模式界面 33](docs/screenshots/webos/pc/33.webp) |
| ![WebOS PC 模式界面 34](docs/screenshots/webos/pc/34.webp) |  |  |

</details>

<details>
<summary>WebOS 手机模式截图（12 张）</summary>

| :---: | :---: | :---: | :---: |
| ![WebOS 手机模式界面 40](docs/screenshots/webos/phone/40.webp) | ![WebOS 手机模式界面 41](docs/screenshots/webos/phone/41.webp) | ![WebOS 手机模式界面 42](docs/screenshots/webos/phone/42.webp) | ![WebOS 手机模式界面 43](docs/screenshots/webos/phone/43.webp) |
| ![WebOS 手机模式界面 44](docs/screenshots/webos/phone/44.webp) | ![WebOS 手机模式界面 45](docs/screenshots/webos/phone/45.webp) | ![WebOS 手机模式界面 46](docs/screenshots/webos/phone/46.webp) | ![WebOS 手机模式界面 47](docs/screenshots/webos/phone/47.webp) |
| ![WebOS 手机模式界面 48](docs/screenshots/webos/phone/48.webp) | ![WebOS 手机模式界面 49](docs/screenshots/webos/phone/49.webp) | ![WebOS 手机模式界面 50](docs/screenshots/webos/phone/50.webp) | ![WebOS 手机模式界面 51](docs/screenshots/webos/phone/51.webp) |

</details>

<details>
<summary>WebOS 平板模式截图（34 张）</summary>

| :---: | :---: | :---: |
| ![WebOS 平板模式界面 60](docs/screenshots/webos/pad/60.webp) | ![WebOS 平板模式界面 61](docs/screenshots/webos/pad/61.webp) | ![WebOS 平板模式界面 62](docs/screenshots/webos/pad/62.webp) |
| ![WebOS 平板模式界面 63](docs/screenshots/webos/pad/63.webp) | ![WebOS 平板模式界面 64](docs/screenshots/webos/pad/64.webp) | ![WebOS 平板模式界面 65](docs/screenshots/webos/pad/65.webp) |
| ![WebOS 平板模式界面 66](docs/screenshots/webos/pad/66.webp) | ![WebOS 平板模式界面 67](docs/screenshots/webos/pad/67.webp) | ![WebOS 平板模式界面 68](docs/screenshots/webos/pad/68.webp) |
| ![WebOS 平板模式界面 69](docs/screenshots/webos/pad/69.webp) | ![WebOS 平板模式界面 70](docs/screenshots/webos/pad/70.webp) | ![WebOS 平板模式界面 71](docs/screenshots/webos/pad/71.webp) |
| ![WebOS 平板模式界面 72](docs/screenshots/webos/pad/72.webp) | ![WebOS 平板模式界面 73](docs/screenshots/webos/pad/73.webp) | ![WebOS 平板模式界面 74](docs/screenshots/webos/pad/74.webp) |
| ![WebOS 平板模式界面 75](docs/screenshots/webos/pad/75.webp) | ![WebOS 平板模式界面 76](docs/screenshots/webos/pad/76.webp) | ![WebOS 平板模式界面 77](docs/screenshots/webos/pad/77.webp) |
| ![WebOS 平板模式界面 78](docs/screenshots/webos/pad/78.webp) | ![WebOS 平板模式界面 79](docs/screenshots/webos/pad/79.webp) | ![WebOS 平板模式界面 80](docs/screenshots/webos/pad/80.webp) |
| ![WebOS 平板模式界面 81](docs/screenshots/webos/pad/81.webp) | ![WebOS 平板模式界面 82](docs/screenshots/webos/pad/82.webp) | ![WebOS 平板模式界面 83](docs/screenshots/webos/pad/83.webp) |
| ![WebOS 平板模式界面 84](docs/screenshots/webos/pad/84.webp) | ![WebOS 平板模式界面 85](docs/screenshots/webos/pad/85.webp) | ![WebOS 平板模式界面 86](docs/screenshots/webos/pad/86.webp) |
| ![WebOS 平板模式界面 87](docs/screenshots/webos/pad/87.webp) | ![WebOS 平板模式界面 88](docs/screenshots/webos/pad/88.webp) | ![WebOS 平板模式界面 89](docs/screenshots/webos/pad/89.webp) |
| ![WebOS 平板模式界面 90](docs/screenshots/webos/pad/90.webp) | ![WebOS 平板模式界面 91](docs/screenshots/webos/pad/91.webp) | ![WebOS 平板模式界面 92](docs/screenshots/webos/pad/92.webp) |
| ![WebOS 平板模式界面 93](docs/screenshots/webos/pad/93.webp) |  |  |

</details>

## 核心特性

### 真正的应用化架构

每个应用都是完整业务单元，而不是零散插件：

```text
app/Apps/{AppName}/
├── manifest.json          # 名称 / 版本 / 依赖 / 菜单 / 权限 / 配置 / 路由 / 终端
├── Controllers/           # Admin / Home / User / AdminApi 等控制器
├── Models/                # 应用模型
├── Services/              # 业务服务
├── Routes/                # 应用路由
├── Views/                 # 后台、前台、用户端视图
├── Migrations/            # 应用级数据库迁移（幂等）
├── Tests/                 # 应用功能与验收测试
├── doc/                   # 特性清单、使用指南、扩展指南
└── .exportignore          # 发布排除规则
```

- **独立目录与命名空间**：`app/Apps/{AppName}/`，应用代码与框架核心解耦；
- **独立声明**：`manifest.json` 统一声明应用元数据、权限、菜单、配置、依赖与路由；
- **独立数据**：应用表统一使用 `app_` 前缀，迁移随应用安装 / 升级独立执行；
- **独立版本与文档**：多数应用拥有独立 Git 仓库、版本号、`doc/` 文档与应用测试；
- **松耦合协作**：应用间通过 Hook 与公共 Service 复用能力，避免直接侵入核心代码。

### 精简核心，按需组合

框架核心只负责公共基础设施：账号与 RBAC、多终端菜单、系统配置、动态内容模型、附件与媒体、日志与通知、应用安装 / 启用 / 升级 / 卸载、应用市场与版本升级。

- 不安装不需要的应用，系统保持轻量；
- 应用可在线安装、启用、禁用、卸载、升级、备份与修复；
- 支持应用故障熔断、路由冲突检测，避免单个应用影响整站；
- 小项目可以从官网与内容开始，大项目可逐步扩展到论坛、商城、支付、AI 与行业系统。

### AI 能力中台

CMSPRO 将 AI 作为平台级能力，而不是外挂功能：

- **AI 基座（CmsproAibase）**：统一管理供应商、密钥与模型，向任意应用提供文本生成、流式输出、工具调用、结构化输出、Embedding、重排、图像生成与 RAG 检索；
- **AI 知识库（CmsproKnowledge）**：文档接入、切分、向量索引、语义检索、关键词降级、重排、检索测试、对话测试、 Markdown 同步与对外检索服务；
- **AI 开发助手（CmsproAidev）**：通过 AI 对话生成符合 CMSPRO 规范的应用；
- **内容与运营 AI**：内容采集、改写、摘要、SEO、图片本地化、视频语音分析与 AI 分析、论坛 AI 助理、AI 静态页面构建、公众号 AI 写作与知识库问答；
- **模型服务与代理**：TokenPlan 官方模型服务、多上游聚合代理、OpenAI Compatible / Gemini / Anthropic 协议转发与故障转移。

### 多端、多形态交付

| 形态 | 说明 |
| --- | --- |
| Web 后台 | 传统 Layui + Pear Admin 后台，多终端菜单与 RBAC 权限体系 |
| WebOS 桌面 | 桌面化后台，支持 PC、手机、平板响应式体验，多窗口与任务栏 |
| Web 前台 | 官网、企业站点、博客、论坛、专题页、用户中心与在线客服 |
| 微信小程序 | 预约、儿童康复、家庭物料、小兔口算等配套小程序 |
| SaaS 多站点 | 多节点、套餐、在线支付、自助开通与站点生命周期管理 |
| 客户端 / 服务端 | 版本管理客户端、版本服务端、远程桌面 / WebSSH、本地服务拓展 |

### 全生命周期可运维

覆盖「安装 → 配置 → 使用 → 扩展 → 发布 → 升级 → 回滚 → 迁移」完整闭环：

- **安装**：可视化安装器 `public/install.php` 与免 Composer 在线安装 / 自升级 `public/setup.php`；
- **版本管理（Versionmgr）**：版本检查、在线升级、上传安装包、备份、回滚、修复与升级历史；
- **版本服务端（Versionsvr）**：版本发布、安装包、客户端发行、组件、专版、依赖包与本地服务版本管理；
- **发布工具链**：`release.php`、`build-installer.php`、`upgrade:build|deploy|rollback`；
- **迁移与维护**：`CmsproMigrator` 一键迁移、`Versionmgr` 备份回滚、`CmsproDevtool` 维护工具、`CmsproCleaner` 运行时清理。

### 开放生态与二次开发

- **统一技术栈**：Laravel 13 + PHP 8.3，降低学习与团队协作成本；
- **清晰规范**：应用目录、manifest、路由、视图、迁移、权限、配置与 Hook 约定完整；
- **可复用中台**：用户、权限、内容、附件、支付、财务、积分、短信、邮件、地图、AI、验证码、敏感词与统计能力开箱即用；
- **官方示例**：`CmsproDemo` 覆盖三终端、迁移、Hook、内容、附件、支付、积分、SSO、配置、权限、扩展字段与 AI 集成；
- **工程工具**：规则技能包、应用级测试目录、六维度验收清单、应用市场与独立版本发布体系。

### 应用生态全景

| 能力板块 | 代表应用 | 主要能力 |
| --- | --- | --- |
| 内容与建站 | `Cmsprohome`、`CmsproWebsite`、`CmsproAicontent`、`CmsproForms`、`CmsproLingpage` | 官网、企业站点、内容模型、AI 内容生产、表单与落地页 |
| 社区与会员 | `CmsproForum`、`CmsproBlog`、`CmsproComment`、`Points`、`CmsproVipcard` | 论坛、博客、评论、积分、会员卡与用户运营 |
| 应用市场与生态 | `Appstore`、`CmsproHosting`、`CmsproGitrepo`、`CmsproDevtool` | 应用上架分发、发布包托管、双端仓库管理与开发工具 |
| 商业化与交易 | `Onlinepay`、`NiurenEpay`、`Finance`、`CmsproCoupon`、`CmsproAds` | 聚合支付、资金账户、优惠券、广告位与分销 |
| AI 能力中台 | `CmsproAibase`、`CmsproKnowledge`、`CmsproAidev`、`CmsproTokenplan`、`CmsproAiproxy` | 模型接入、知识库、开发助手、模型套餐与协议代理 |
| 微信公众号 | `CmsproWechat`、`CmsproSignin`、`CmsproTaskcenter` | 多公众号接入、菜单、素材、粉丝、消息、AI 写作与私域运营 |
| 行业解决方案 | `NiurenAppointment`、`CmsproHospital`、`CmsproHealthcheck`、`CmsproChildrehab`、`CmsproTeacherbench` | 医疗预约、医院运营、体检、儿童康复、教育与家庭场景 |
| 运维与远程 | `CmsproWebssh`、`CmsproRemotedesktop`、`CmsproTaskmgr`、`CmsproDnsmanager`、`CmsproFreessl` | WebSSH、远程桌面、任务调度、DNS、SSL、FRP 与文件管理 |
| 通信与效率 | `CmsproSmtpmail`、`CmsproUnifiedmail`、`NiurenSmssend`、`CmsproTicket`、`CmsproMaps` | 邮件、短信、工单、地图、便签与办公效率工具 |

## 技术栈

| 类别 | 技术 | 版本 / 说明 |
| --- | --- | --- |
| 后端框架 | [Laravel](https://laravel.com) | ^13.8（当前 13.24） |
| 运行语言 | PHP | ^8.3 |
| 数据库 | MySQL / MariaDB | MySQL 5.7+（建议 8.0+）/ MariaDB 10.3+ |
| 缓存与队列 | Redis / file / database | Redis 推荐，默认支持 Laravel Cache / Queue / Session |
| 应用容器 | Laravel Octane + Workerman | 可选，用于常驻与高性能场景 |
| 实时通信 | Laravel Reverb（WebSocket） | 后台通知、聊天与实时协作 |
| API 认证 | Laravel Sanctum | 前后台与开放 API 认证 |
| 后台前端 | Layui + Pear Admin | 传统后台与后台组件体系 |
| 模板引擎 | Blade | Laravel 内置模板引擎，官网前台渐进增强 |
| 认证方案 | Session 多 Guard + Sanctum Token | `admin` / `web` / `developer` 等独立身份体系 |

## 架构概览

```text
┌──────────────────────────────────────────────────────────────┐
│                         终端与交付层                          │
│  Web 前台 / 后台管理 / WebOS PC·手机·平板 / 小程序 / SaaS     │
│  版本客户端 / 版本服务端 / 远程运维 / 本地服务拓展             │
├──────────────────────────────────────────────────────────────┤
│                         应用生态层                            │
│  内容建站 · 社区论坛 · 微信公众号 · 商城支付 · 会员积分        │
│  AI 应用 · 行业系统 · 运维工具 · 通信协作 · 办公效率           │
│  135 个应用按需安装、启用、升级与卸载                          │
├──────────────────────────────────────────────────────────────┤
│                       公共能力中台层                          │
│  AI 基座 / 知识库 / 模型代理 · 财务 / 积分 / 会员 / 优惠券      │
│  支付聚合 · 短信 / 邮件 / 通知 · 地图 / 验证码 / 敏感词          │
├──────────────────────────────────────────────────────────────┤
│                        CMSPRO 框架核心                        │
│  RBAC 权限 · 多终端菜单 · 内容模型 · 附件 · 系统配置            │
│  应用市场 · 应用安装器 · 版本升级 · HookManager · 日志与安全    │
├──────────────────────────────────────────────────────────────┤
│                        基础运行底座                           │
│  PHP 8.3+ · Laravel 13 · MySQL · Redis · Nginx / Apache      │
│  队列 Worker · Reverb / Workerman · 本地服务                   │
└──────────────────────────────────────────────────────────────┘
```

## 快速开始

### 环境要求

- PHP >= 8.3（扩展：BCMath、Ctype、Fileinfo、JSON、Mbstring、OpenSSL、PDO、Tokenizer、XML）
- MySQL >= 5.7.8（推荐 MySQL 8.0+；或 MariaDB >= 10.3）
- Nginx 或 Apache（需按环境配置伪静态规则）
- Composer >= 2.x（源码部署时使用）
- Redis >= 5.0（可选，用于缓存、队列与会话）

### 安装

1. 准备好 PHP、数据库与 Web 服务器环境；
2. 下载安装包或上传源码到站点目录；
3. 按官方图文教程完成环境检测、数据库配置、管理员创建与应用初始化：[图文安装教程](https://www.cmspro.cn/help/2)；
4. 登录后台后，在应用市场按需安装所需应用，并按需开启 WebOS、AI 能力中台与版本管理能力。

> 详细部署、Nginx 伪静态、HTTPS、定时任务与队列配置请以官方安装教程与部署文档为准。

## 版本管理与升级

```text
Versionsvr（版本服务端）── 版本 / 安装包 / 客户端发行 / 组件 / 依赖包
        │
        ├── Versionmgr（版本管理客户端）：检查 / 升级 / 备份 / 回滚 / 修复 / 历史
        ├── public/setup.php：在线安装 / 自升级
        └── 发布工具：release.php / build-installer.php / upgrade:build|deploy|rollback
```

- 升级前后均有备份与回滚保障，生产环境可先预检再执行升级；
- 版本发布支持安装包、升级包、客户端发行、本地服务版本与依赖包管理；
- 应用拥有独立版本号与升级流程，可随框架或单独升级；
- 升级前请阅读对应版本发布说明，并按规范执行 `migrations` 与缓存清理。

## 项目结构

```text
code/
├── app/
│   ├── Apps/                  # 应用模块目录（多数应用独立 Git 维护，框架内置 Versionmgr）
│   ├── Console/Commands/      # Artisan 命令（升级包构建、部署、回滚等）
│   ├── Enums/                 # 枚举类
│   ├── Http/
│   │   ├── Controllers/       # 控制器（后台页面控制器 + API 控制器）
│   │   ├── Middleware/        # 中间件（权限、操作日志、站点状态等）
│   │   └── Requests/          # 表单验证请求类
│   ├── Models/                # Eloquent 模型
│   ├── Providers/             # 服务提供者
│   ├── Services/              # 业务服务层（应用安装、版本、市场、备份等）
│   └── helpers.php            # 全局辅助函数
├── bootstrap/                 # Laravel 启动与容器配置
├── config/                    # 框架与应用配置文件
├── database/migrations/       # 系统级数据库迁移
├── docs/screenshots/          # README 界面截图资源
├── public/                    # Web 根目录、安装器与静态资源
├── resources/views/           # Blade 视图模板
├── routes/                    # 路由定义
├── storage/                   # 运行时日志、缓存与上传
├── tests/                     # 框架级测试
├── artisan                    # Artisan 命令行入口
├── composer.json              # Composer 依赖声明
└── README.md                  # 本文件
```

## 许可说明

> ⚠️ 源码公开，**非标准开源软件**

- ✅ 个人非商业：免费无限制使用、学习修改
- 💼 企业 / 商用 / 建站外包：**必须购买商业授权**
- ❗ 禁止移除系统版权标识

商业授权：<https://www.cmspro.cn/license>  
完整协议见 [LICENSE.md](LICENSE.md)

## 相关链接

| 入口 | 地址 |
| --- | --- |
| 官方网站 | <https://www.cmspro.cn> |
| 图文安装教程 | <https://www.cmspro.cn/help/2> |
| 应用市场 | <https://www.cmspro.cn/apps> |
| 商业授权查询 | <https://www.cmspro.cn/license> |
| Gitee 仓库 | <https://gitee.com/holley/cmsprov5> |
| GitHub 仓库 | <https://github.com/rhl88/cmsprov5> |

---

<p align="center">
  <sub>CMSPRO · 思普科创（德品网络） · 让系统随业务持续生长</sub>
</p>