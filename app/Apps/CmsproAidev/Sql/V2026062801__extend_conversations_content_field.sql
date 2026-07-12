-- ============================================================================
-- 数据库变更脚本
-- ============================================================================
-- 版本号: V2026062801
-- 变更描述: 扩展 app_cmspro_aidev_conversations.content 字段容量
-- 影响表: app_cmspro_aidev_conversations
-- 变更类型: DDL (字段类型变更)
-- 创建日期: 2026-06-28
-- 关联需求: 用户通过 @文件名 引用大文件时，message 内容超过 text(64KB) 限制
-- 预计执行时间: < 1秒（表数据量为 0）
-- 风险等级: 低
-- ============================================================================

-- ---------- 前置检查 ----------
-- 确认表存在
SELECT COUNT(*) AS table_exists
FROM information_schema.tables
WHERE table_schema = DATABASE()
  AND table_name = 'app_cmspro_aidev_conversations';

-- 确认当前字段类型
SELECT column_name, data_type, character_maximum_length
FROM information_schema.columns
WHERE table_schema = DATABASE()
  AND table_name = 'app_cmspro_aidev_conversations'
  AND column_name = 'content';

-- ---------- 正向变更 ----------
-- text(64KB) → mediumText(16MB)
-- 注意：MySQL ALTER TABLE 修改字段类型会锁表，但本表数据量为 0，锁表时间可忽略
ALTER TABLE `app_cmspro_aidev_conversations`
    MODIFY COLUMN `content` MEDIUMTEXT NOT NULL COMMENT '消息内容';

-- ---------- 数据验证 ----------
SELECT column_name, data_type, character_maximum_length
FROM information_schema.columns
WHERE table_schema = DATABASE()
  AND table_name = 'app_cmspro_aidev_conversations'
  AND column_name = 'content';
-- 预期输出：data_type = 'mediumtext', character_maximum_length = 16777215

-- ---------- 回滚方案 ----------
-- 如需回滚，执行以下 SQL：
-- ⚠️ 警告：若 content 字段有超过 64KB 的数据，回滚会导致数据截断
-- ALTER TABLE `app_cmspro_aidev_conversations`
--     MODIFY COLUMN `content` TEXT NOT NULL COMMENT '消息内容';
