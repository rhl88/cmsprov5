# 便携 PHP 运行时

本目录存放捆绑的 PHP 可执行文件，供桌面端流程客户端执行代码节点。

## 文件放置

### Windows
从 https://windows.php.net/download/ 下载 **Non Thread Safe** ZIP 包，解压后将以下文件放入本目录：
- `php.exe`
- `php8.dll`（或对应版本）
- `php.ini`（本目录已有，覆盖即可）

### Linux
从 https://www.php.net/downloads.php 下载或编译 PHP CLI，将 `php` 可执行文件放入本目录，赋予执行权限：
```bash
chmod +x php
```

## 版本要求
- PHP 8.0 及以上
- 仅需 CLI 模式，无需 Web 扩展

## 安全说明
- `php.ini` 已禁用危险函数（exec、system、passthru 等）
- bridge.php 另有代码层危险函数检测，双层防护
- open_basedir 未限制（桌面端需读写临时文件和用户文件），安全依赖 disable_functions
