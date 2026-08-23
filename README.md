# CmsPro v5.x 介绍

<p align="center">
  <strong>模块化企业级内容管理系统</strong>
</p>

<p align="center">
  <a href="#技术栈">技术栈</a> •
  <a href="#特性">特性</a> •
  <a href="#快速开始">快速开始</a> •
  <a href="#文档">文档</a> •
  <a href="#版本管理">版本管理</a> •
  <a href="#项目结构">项目结构</a> •
</p>

---

CmsPro v5 是一套基于 Laravel 框架构建的**模块化企业级 CMS 系统**。采用「核心框架 + 应用插件」的架构设计，支持通过应用商店动态安装/卸载功能模块，并通过内置的版本管理系统实现生产环境的平滑升级。

## 📜许可说明
> ⚠️源码公开，**非标准开源软件**
- ✅个人非商业：免费无限制使用、学习修改
- 💼企业/商用/建站外包：**必须购买商业授权**
- ❗禁止移除系统版权标识
商业授权：https://www.cmspro.cn/license
完整协议见 [LICENSE.md](LICENSE.md)

## 技术栈

| 类别 | 技术 | 版本 |
|------|------|------|
| 后端框架 | [Laravel](https://laravel.com) | ^13.+ |
| 运行语言 | PHP | ^8.3 |
| 数据库 | MySQL | 8.0+ |
| 应用容器 | Laravel Octane + Workerman | ^2.17 / ^5.2 |
| 实时通信 | Laravel Reverb（WebSocket） | ^1.11 |
| API 认证 | Laravel Sanctum | ^4.3 |
| 前端 UI | Layui + Pear Admin | - |
| 模板引擎 | Blade（Laravel 内置） | - |
| 认证方案 | Session 双 Guard（admin / web）+ Sanctum Token | - |
| 依赖管理 | Composer | - |

## 特性

- **模块化架构** — 应用放在 `app/Apps/` 目录下，每个应用独立包含控制器、模型、视图、路由和迁移
- **多端架构** — 后台管理端、用户前台、官网展示端三端分离，菜单按终端类型（admin / user / home）隔离
- **应用商店（Appstore）** — 应用的安装、卸载、启用、禁用，一站式管理，支持在线购买授权
- **版本管理（Versionmgr）** — 版本检测、升级包部署、自动回滚
- **版本服务端（Versionsvr）** — 版本发布管理、公开 API、升级包分发
- **钩子系统（Hook）** — 应用间通过 Hook 解耦扩展，无需侵入核心代码
- **RBAC 权限系统** — 用户 → 角色 → 权限 → 菜单四级授权
- **前台用户体系** — 独立的前台用户、用户组、扩展字段与第三方账号绑定
- **内容管理** — 内容模型 + 字段设计器，支持自定义内容类型
- **数据库管理面板** — 表结构查看、字段编辑、数据备份恢复
- **升级包体系** — `upgrade:build` 命令自动收集变更，生成标准 ZIP 升级包

## 快速开始

### 环境要求

- PHP >= 8.3
- MySQL >= 8.0（或 MariaDB >= 10.3）
- Composer >= 2.x
- Redis >= 5.0（可选，用于缓存与队列）
- 扩展：BCMath、Ctype、Fileinfo、JSON、Mbstring、OpenSSL、PDO、Tokenizer、XML

### 安装

参见图文安装教程：[图文安装教程](https://www.cmspro.cn/help/2)


## 项目结构

```
code/
├── app/
│   ├── Apps/                  # 应用模块（Appstore/Payment/Friendlink 等）
│   ├── Console/Commands/      # Artisan 命令（BuildUpgrade/DeployUpgrade 等）
│   ├── Enums/                 # 枚举类
│   ├── Http/
│   │   ├── Controllers/       # 控制器（Admin 视图控制器 + Api 控制器）
│   │   ├── Middleware/        # 中间件（权限检查、操作日志）
│   │   └── Requests/          # 表单验证请求类
│   ├── Models/                # Eloquent 模型
│   ├── Providers/             # 服务提供者
│   ├── Services/              # 业务逻辑服务层
│   └── helpers.php            # 全局辅助函数
├── config/                    # 配置文件
├── database/migrations/       # 系统级数据库迁移
├── public/                    # Web 入口
├── resources/views/           # Blade 视图模板
├── routes/                    # 路由定义
```
