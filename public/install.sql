-- CmsPro v5 核心系统表结构
-- 字符集: utf8mb4 / 排序规则: utf8mb4_unicode_ci / 引擎: InnoDB

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ==================== Laravel 迁移追踪表 ====================
CREATE TABLE IF NOT EXISTS `migrations` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `migration` VARCHAR(255) NOT NULL,
    `batch` INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==================== 系统核心表 ====================

-- 前台用户表
CREATE TABLE IF NOT EXISTS `users` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL DEFAULT '',
    `email` VARCHAR(100) DEFAULT NULL,
    `phone` VARCHAR(20) DEFAULT NULL,
    `password` VARCHAR(255) NOT NULL DEFAULT '',
    `nickname` VARCHAR(50) DEFAULT NULL,
    `avatar` VARCHAR(255) DEFAULT NULL,
    `gender` TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0-未知 1-男 2-女',
    `birthday` DATE DEFAULT NULL,
    `signature` VARCHAR(255) DEFAULT NULL,
    `group_id` BIGINT UNSIGNED DEFAULT NULL COMMENT '关联user_groups表',
    `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '0-禁用 1-启用',
    `email_verified_at` TIMESTAMP NULL DEFAULT NULL,
    `phone_verified_at` TIMESTAMP NULL DEFAULT NULL,
    `last_login_at` TIMESTAMP NULL DEFAULT NULL,
    `last_login_ip` VARCHAR(45) DEFAULT NULL,
    `login_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `remember_token` VARCHAR(100) DEFAULT NULL,
    `create_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `update_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `users_username_unique` (`username`),
    UNIQUE KEY `users_email_unique` (`email`),
    KEY `users_status_index` (`status`),
    KEY `users_group_id_index` (`group_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='前台用户表';

-- 后台管理员表
CREATE TABLE IF NOT EXISTS `admin_users` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `name` VARCHAR(50) DEFAULT NULL,
    `email` VARCHAR(100) DEFAULT NULL,
    `phone` VARCHAR(20) DEFAULT NULL,
    `avatar` VARCHAR(255) DEFAULT NULL,
    `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '0-禁用 1-启用',
    `last_login_at` TIMESTAMP NULL DEFAULT NULL,
    `last_login_ip` VARCHAR(45) DEFAULT NULL,
    `login_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `password_changed_at` TIMESTAMP NULL DEFAULT NULL,
    `create_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `update_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `admin_users_username_unique` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='后台管理员表';

-- 后台角色表
CREATE TABLE IF NOT EXISTS `admin_roles` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(50) NOT NULL,
    `code` VARCHAR(50) NOT NULL,
    `description` VARCHAR(255) DEFAULT NULL,
    `parent_id` BIGINT UNSIGNED DEFAULT NULL,
    `sort` INT UNSIGNED NOT NULL DEFAULT 0,
    `status` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `create_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `update_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `admin_roles_code_unique` (`code`),
    KEY `admin_roles_parent_id_index` (`parent_id`),
    KEY `admin_roles_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='后台角色表';

-- 后台权限表
CREATE TABLE IF NOT EXISTS `admin_permissions` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `code` VARCHAR(100) NOT NULL,
    `module` VARCHAR(50) DEFAULT NULL,
    `app_id` VARCHAR(50) DEFAULT NULL COMMENT 'NULL表示系统权限',
    `status` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `create_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `update_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `admin_permissions_code_unique` (`code`),
    KEY `admin_permissions_module_index` (`module`),
    KEY `admin_permissions_app_id_index` (`app_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='后台权限表';

-- 后台菜单表
CREATE TABLE IF NOT EXISTS `admin_menus` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `parent_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `name` VARCHAR(50) NOT NULL,
    `icon` VARCHAR(100) DEFAULT NULL,
    `path` VARCHAR(255) DEFAULT NULL,
    `component` VARCHAR(255) DEFAULT NULL,
    `permission_code` VARCHAR(100) DEFAULT NULL,
    `type` TINYINT UNSIGNED NOT NULL DEFAULT 2 COMMENT '1-目录 2-菜单 3-按钮',
    `visible` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `sort` INT UNSIGNED NOT NULL DEFAULT 0,
    `status` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `terminal_type` VARCHAR(20) NOT NULL DEFAULT 'admin',
    `app_id` VARCHAR(50) DEFAULT NULL COMMENT 'NULL表示系统菜单',
    `create_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `update_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY `admin_menus_parent_id_index` (`parent_id`),
    KEY `admin_menus_terminal_type_index` (`terminal_type`),
    KEY `admin_menus_app_id_index` (`app_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='后台菜单表';

-- 菜单终端类型表
CREATE TABLE IF NOT EXISTS `admin_menu_terminals` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `type` VARCHAR(20) NOT NULL,
    `name` VARCHAR(50) NOT NULL,
    `description` VARCHAR(255) DEFAULT NULL,
    `sort` INT UNSIGNED NOT NULL DEFAULT 0,
    `status` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `create_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `update_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `admin_menu_terminals_type_unique` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='菜单终端类型表';

-- 管理员-角色关联表
CREATE TABLE IF NOT EXISTS `admin_user_roles` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED NOT NULL COMMENT '关联admin_users表',
    `role_id` BIGINT UNSIGNED NOT NULL COMMENT '关联admin_roles表',
    `create_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `update_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `admin_user_roles_user_role_unique` (`user_id`, `role_id`),
    KEY `admin_user_roles_role_id_index` (`role_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='管理员-角色关联表';

-- 角色-权限关联表
CREATE TABLE IF NOT EXISTS `admin_role_permissions` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `role_id` BIGINT UNSIGNED NOT NULL COMMENT '关联admin_roles表',
    `permission_id` BIGINT UNSIGNED NOT NULL COMMENT '关联admin_permissions表',
    `create_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `update_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `admin_role_permissions_role_permission_unique` (`role_id`, `permission_id`),
    KEY `admin_role_permissions_permission_id_index` (`permission_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='角色-权限关联表';

-- 角色-菜单关联表
CREATE TABLE IF NOT EXISTS `admin_role_menus` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `role_id` BIGINT UNSIGNED NOT NULL COMMENT '关联admin_roles表',
    `menu_id` BIGINT UNSIGNED NOT NULL COMMENT '关联admin_menus表',
    `create_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `update_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `admin_role_menus_role_menu_unique` (`role_id`, `menu_id`),
    KEY `admin_role_menus_menu_id_index` (`menu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='角色-菜单关联表';

-- 操作日志表
CREATE TABLE IF NOT EXISTS `admin_operation_logs` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED DEFAULT NULL COMMENT '关联admin_users表',
    `module` VARCHAR(50) DEFAULT NULL,
    `action` VARCHAR(50) DEFAULT NULL,
    `method` VARCHAR(10) DEFAULT NULL,
    `path` VARCHAR(500) DEFAULT NULL,
    `params` TEXT DEFAULT NULL,
    `ip` VARCHAR(45) DEFAULT NULL,
    `user_agent` VARCHAR(500) DEFAULT NULL,
    `status` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `error_message` TEXT DEFAULT NULL,
    `create_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `update_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY `admin_operation_logs_user_id_index` (`user_id`),
    KEY `admin_operation_logs_module_index` (`module`),
    KEY `admin_operation_logs_create_time_index` (`create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='操作日志表';

-- ==================== 配置模块 ====================

-- 配置分组表
CREATE TABLE IF NOT EXISTS `config_groups` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(50) NOT NULL,
    `code` VARCHAR(50) NOT NULL,
    `app_id` VARCHAR(50) DEFAULT NULL COMMENT 'NULL表示系统配置组',
    `sort` INT UNSIGNED NOT NULL DEFAULT 0,
    `status` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `create_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `update_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `config_groups_code_unique` (`code`),
    KEY `config_groups_app_id_index` (`app_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='配置分组表';

-- 配置项表
CREATE TABLE IF NOT EXISTS `config_items` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `group_id` BIGINT UNSIGNED NOT NULL COMMENT '关联config_groups表',
    `name` VARCHAR(100) NOT NULL,
    `code` VARCHAR(150) NOT NULL,
    `value` TEXT NULL,
    `type` VARCHAR(20) NOT NULL DEFAULT 'text' COMMENT 'text/switch/select/image/number/textarea/password',
    `options` JSON DEFAULT NULL,
    `tips` VARCHAR(255) DEFAULT NULL,
    `sort` INT UNSIGNED NOT NULL DEFAULT 0,
    `status` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `create_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `update_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `config_items_group_code_unique` (`group_id`, `code`),
    KEY `config_items_group_id_index` (`group_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='配置项表';

-- ==================== 附件模块 ====================

-- 附件表
CREATE TABLE IF NOT EXISTS `attachments` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED DEFAULT NULL,
    `name` VARCHAR(255) NOT NULL,
    `path` VARCHAR(500) NOT NULL,
    `url` VARCHAR(500) DEFAULT NULL,
    `mime_type` VARCHAR(100) DEFAULT NULL,
    `extension` VARCHAR(10) DEFAULT NULL,
    `size` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `hash` VARCHAR(64) DEFAULT NULL,
    `disk` VARCHAR(20) NOT NULL DEFAULT 'local',
    `category` VARCHAR(50) DEFAULT NULL,
    `group_id` BIGINT UNSIGNED DEFAULT NULL,
    `status` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `create_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `update_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY `attachments_user_id_index` (`user_id`),
    KEY `attachments_hash_index` (`hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='附件表';

-- 附件分组表
CREATE TABLE IF NOT EXISTS `attachment_groups` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(50) NOT NULL,
    `code` VARCHAR(50) NOT NULL,
    `description` VARCHAR(255) DEFAULT NULL,
    `sort` INT UNSIGNED NOT NULL DEFAULT 0,
    `status` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `create_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `update_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `attachment_groups_code_unique` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='附件分组表';

-- ==================== 内容管理模块 ====================

-- 内容模型表
CREATE TABLE IF NOT EXISTS `content_models` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(50) NOT NULL,
    `alias` VARCHAR(50) DEFAULT NULL,
    `description` VARCHAR(255) DEFAULT NULL,
    `table_name` VARCHAR(50) DEFAULT NULL,
    `sort` INT UNSIGNED NOT NULL DEFAULT 0,
    `status` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `is_default` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `field_config` JSON DEFAULT NULL,
    `create_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `update_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='内容模型表';

-- 内容模型字段表
CREATE TABLE IF NOT EXISTS `content_model_fields` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `model_id` BIGINT UNSIGNED NOT NULL COMMENT '关联content_models表',
    `name` VARCHAR(50) NOT NULL,
    `field` VARCHAR(50) NOT NULL,
    `type` VARCHAR(20) NOT NULL DEFAULT 'varchar',
    `length` INT UNSIGNED DEFAULT NULL,
    `decimal_precision` INT UNSIGNED DEFAULT NULL,
    `default_value` VARCHAR(255) DEFAULT NULL,
    `form_type` VARCHAR(30) DEFAULT NULL,
    `form_config` JSON DEFAULT NULL,
    `sort` INT UNSIGNED NOT NULL DEFAULT 0,
    `status` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `create_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `update_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY `content_model_fields_model_id_index` (`model_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='内容模型字段表';

-- 内容分类表
CREATE TABLE IF NOT EXISTS `content_categories` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `parent_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `model_id` BIGINT UNSIGNED DEFAULT NULL COMMENT '关联content_models表',
    `name` VARCHAR(100) NOT NULL,
    `icon` VARCHAR(100) DEFAULT NULL,
    `image` VARCHAR(255) DEFAULT NULL,
    `description` VARCHAR(500) DEFAULT NULL,
    `sort` INT UNSIGNED NOT NULL DEFAULT 0,
    `status` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `create_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `update_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY `content_categories_parent_id_index` (`parent_id`),
    KEY `content_categories_model_id_index` (`model_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='内容分类表';

-- 内容表
CREATE TABLE IF NOT EXISTS `contents` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `category_id` BIGINT UNSIGNED DEFAULT NULL,
    `model_id` BIGINT UNSIGNED DEFAULT NULL,
    `title` VARCHAR(255) NOT NULL DEFAULT '',
    `content` LONGTEXT DEFAULT NULL,
    `summary` VARCHAR(500) DEFAULT NULL,
    `image` VARCHAR(255) DEFAULT NULL,
    `author` VARCHAR(50) DEFAULT NULL,
    `source` VARCHAR(100) DEFAULT NULL,
    `publish_at` TIMESTAMP NULL DEFAULT NULL,
    `pv` INT UNSIGNED NOT NULL DEFAULT 0,
    `sort` INT UNSIGNED NOT NULL DEFAULT 0,
    `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '0-草稿 1-已发布 2-已下架',
    `user_id` BIGINT UNSIGNED DEFAULT NULL,
    `create_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `update_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY `contents_category_id_index` (`category_id`),
    KEY `contents_status_index` (`status`),
    KEY `contents_create_time_index` (`create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='内容表';

-- ==================== 用户模块 ====================

-- 前台用户组表
CREATE TABLE IF NOT EXISTS `user_groups` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(50) NOT NULL,
    `code` VARCHAR(50) NOT NULL,
    `description` VARCHAR(255) DEFAULT NULL,
    `icon` VARCHAR(50) DEFAULT NULL,
    `color` VARCHAR(20) DEFAULT NULL,
    `is_default` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `sort` INT UNSIGNED NOT NULL DEFAULT 0,
    `status` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `create_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `update_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `user_groups_code_unique` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='前台用户组表';

-- 第三方登录绑定表
CREATE TABLE IF NOT EXISTS `user_third_party` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` BIGINT UNSIGNED NOT NULL COMMENT '关联users表',
    `platform` VARCHAR(20) NOT NULL COMMENT 'github/wechat等',
    `open_id` VARCHAR(100) NOT NULL,
    `union_id` VARCHAR(100) DEFAULT NULL,
    `nickname` VARCHAR(50) DEFAULT NULL,
    `avatar` VARCHAR(255) DEFAULT NULL,
    `access_token` VARCHAR(500) DEFAULT NULL,
    `refresh_token` VARCHAR(500) DEFAULT NULL,
    `expires_at` TIMESTAMP NULL DEFAULT NULL,
    `raw_data` JSON DEFAULT NULL,
    `create_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `update_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `user_third_party_platform_openid_unique` (`platform`, `open_id`),
    KEY `user_third_party_user_id_index` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='第三方登录绑定表';

-- ==================== 应用管理模块 ====================

-- 应用表
CREATE TABLE IF NOT EXISTS `apps` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `app_id` VARCHAR(50) NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `description` VARCHAR(255) DEFAULT NULL,
    `version` VARCHAR(20) NOT NULL DEFAULT '1.0.0',
    `author` VARCHAR(100) DEFAULT NULL,
    `icon` VARCHAR(255) DEFAULT NULL,
    `path` VARCHAR(255) DEFAULT NULL,
    `status` TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0-已安装 1-已启用 2-已禁用',
    `is_system` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `manifest` JSON DEFAULT NULL,
    `install_time` TIMESTAMP NULL DEFAULT NULL,
    `create_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `update_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `apps_app_id_unique` (`app_id`),
    KEY `apps_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='应用表';

-- 应用依赖关系表
CREATE TABLE IF NOT EXISTS `app_dependencies` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `app_id` VARCHAR(50) NOT NULL,
    `depend_app_id` VARCHAR(50) NOT NULL,
    `depend_version` VARCHAR(20) DEFAULT NULL,
    `create_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `update_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `app_dependencies_app_depend_unique` (`app_id`, `depend_app_id`),
    KEY `app_dependencies_depend_app_id_index` (`depend_app_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='应用依赖关系表';

-- 应用操作日志表
CREATE TABLE IF NOT EXISTS `app_operation_logs` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `app_id` VARCHAR(50) NOT NULL,
    `operation` VARCHAR(20) NOT NULL COMMENT 'install/uninstall/enable/disable/upgrade',
    `version_from` VARCHAR(20) DEFAULT NULL,
    `version_to` VARCHAR(20) DEFAULT NULL,
    `operator_id` BIGINT UNSIGNED DEFAULT NULL,
    `result` TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'success/failed',
    `error_message` TEXT DEFAULT NULL,
    `detail` JSON DEFAULT NULL,
    `create_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `update_time` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY `app_operation_logs_app_id_index` (`app_id`),
    KEY `app_operation_logs_create_time_index` (`create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='应用操作日志表';

-- 应用备份表
CREATE TABLE IF NOT EXISTS `app_backups` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `app_id` VARCHAR(100) NOT NULL COMMENT '应用ID',
    `app_name` VARCHAR(100) NOT NULL COMMENT '应用名称',
    `app_version` VARCHAR(50) NOT NULL DEFAULT '' COMMENT '备份时应用版本',
    `backup_type` VARCHAR(20) NOT NULL DEFAULT 'full' COMMENT '备份类型：full=完整备份',
    `file_path` VARCHAR(500) NOT NULL DEFAULT '' COMMENT '备份文件路径',
    `file_size` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '备份文件大小(字节)',
    `db_tables` JSON DEFAULT NULL COMMENT '备份的数据库表列表',
    `status` TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT '状态：0=失败 1=成功',
    `operator_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '操作人ID',
    `error_message` VARCHAR(500) NOT NULL DEFAULT '' COMMENT '错误信息',
    `create_time` DATETIME DEFAULT NULL COMMENT '创建时间',
    `update_time` DATETIME DEFAULT NULL COMMENT '更新时间',
    KEY `app_backups_app_id_index` (`app_id`),
    KEY `app_backups_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='应用备份表';

SET FOREIGN_KEY_CHECKS = 1;

-- 预插入迁移记录：install.sql 已包含的表/列变更，避免 migrate 重复执行冲突
INSERT INTO `migrations` (`migration`, `batch`) VALUES
('2026_06_01_000001_add_status_to_admin_permissions', 1),
('2026_06_16_000001_add_remember_token_to_users_table', 1),
('2026_06_18_000001_create_app_backups_table', 1);
