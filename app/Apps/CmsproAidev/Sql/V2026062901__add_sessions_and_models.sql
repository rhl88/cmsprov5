-- ============================================================
-- 升级包：新增 sessions 和 models 表，扩展 conversations 表
-- 版本：V2026062901
-- 日期：2026-06-29
-- 说明：参考 Trae 对话交互特性，支持多会话、多模型、思考过程、图片输入
-- ============================================================

-- ------------------------------------------------------------
-- 1. 前置检查
-- ------------------------------------------------------------

SET @sessions_exists = (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'app_cmspro_aidev_sessions');
SET @models_exists = (SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'app_cmspro_aidev_models');

-- ------------------------------------------------------------
-- 2. 创建 sessions 表
-- ------------------------------------------------------------

SET @sql = IF(@sessions_exists = 0,
    'CREATE TABLE app_cmspro_aidev_sessions (
        id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        project_id  BIGINT UNSIGNED NOT NULL COMMENT ''关联项目ID'',
        title       VARCHAR(200) NOT NULL DEFAULT ''新会话'' COMMENT ''会话标题'',
        parent_id   BIGINT UNSIGNED NULL COMMENT ''Fork来源会话ID'',
        model_id    BIGINT UNSIGNED NULL COMMENT ''默认模型配置ID'',
        status      TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT ''1-活跃 0-归档'',
        create_time TIMESTAMP NULL,
        update_time TIMESTAMP NULL,
        INDEX idx_project_id (project_id),
        INDEX idx_parent_id (parent_id)
    ) COMMENT ''AI开发会话表''',
    'SELECT ''sessions 表已存在，跳过'' AS msg'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ------------------------------------------------------------
-- 3. 创建 models 表
-- ------------------------------------------------------------

SET @sql = IF(@models_exists = 0,
    'CREATE TABLE app_cmspro_aidev_models (
        id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name            VARCHAR(100) NOT NULL COMMENT ''显示名称'',
        provider        VARCHAR(20) NOT NULL DEFAULT ''openai'' COMMENT ''提供商'',
        api_key         TEXT NULL COMMENT ''API密钥（加密存储）'',
        api_base        VARCHAR(500) NULL COMMENT ''API基础URL'',
        model           VARCHAR(100) NOT NULL COMMENT ''模型标识'',
        max_tokens      INT UNSIGNED NOT NULL DEFAULT 4000 COMMENT ''最大Token数'',
        temperature     DECIMAL(2,1) NOT NULL DEFAULT 0.7 COMMENT ''创造性参数'',
        supports_vision TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT ''是否支持图片'',
        is_default      TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT ''是否默认'',
        status          TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT ''状态'',
        create_time     TIMESTAMP NULL,
        update_time     TIMESTAMP NULL
    ) COMMENT ''AI模型配置表''',
    'SELECT ''models 表已存在，跳过'' AS msg'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ------------------------------------------------------------
-- 4. 扩展 conversations 表
-- ------------------------------------------------------------

-- 检查并添加 session_id 字段
SET @col_exists = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'app_cmspro_aidev_conversations' AND column_name = 'session_id');
SET @sql = IF(@col_exists = 0,
    'ALTER TABLE app_cmspro_aidev_conversations ADD COLUMN session_id BIGINT UNSIGNED NULL AFTER project_id COMMENT ''关联会话ID''',
    'SELECT ''session_id 字段已存在'' AS msg'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 检查并添加 model 字段
SET @col_exists = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'app_cmspro_aidev_conversations' AND column_name = 'model');
SET @sql = IF(@col_exists = 0,
    'ALTER TABLE app_cmspro_aidev_conversations ADD COLUMN model VARCHAR(100) NULL AFTER role COMMENT ''使用的模型名称''',
    'SELECT ''model 字段已存在'' AS msg'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 检查并添加 thinking_content 字段
SET @col_exists = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'app_cmspro_aidev_conversations' AND column_name = 'thinking_content');
SET @sql = IF(@col_exists = 0,
    'ALTER TABLE app_cmspro_aidev_conversations ADD COLUMN thinking_content MEDIUMTEXT NULL AFTER content COMMENT ''思考过程''',
    'SELECT ''thinking_content 字段已存在'' AS msg'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 检查并添加 input_images 字段
SET @col_exists = (SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'app_cmspro_aidev_conversations' AND column_name = 'input_images');
SET @sql = IF(@col_exists = 0,
    'ALTER TABLE app_cmspro_aidev_conversations ADD COLUMN input_images JSON NULL AFTER generated_files COMMENT ''用户上传的图片路径''',
    'SELECT ''input_images 字段已存在'' AS msg'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ------------------------------------------------------------
-- 5. 数据迁移：为每个项目创建默认会话
-- ------------------------------------------------------------

INSERT INTO app_cmspro_aidev_sessions (project_id, title, parent_id, model_id, status, create_time, update_time)
SELECT p.id, '默认会话', NULL, NULL, 1, NOW(), NOW()
FROM app_cmspro_aidev_projects p
WHERE NOT EXISTS (
    SELECT 1 FROM app_cmspro_aidev_sessions s WHERE s.project_id = p.id
);

-- 将旧消息归入默认会话
UPDATE app_cmspro_aidev_conversations c
INNER JOIN app_cmspro_aidev_sessions s ON c.project_id = s.project_id
SET c.session_id = s.id
WHERE c.session_id IS NULL;

-- ------------------------------------------------------------
-- 6. 数据验证
-- ------------------------------------------------------------

SELECT 'sessions 表记录数' AS item, COUNT(*) AS count FROM app_cmspro_aidev_sessions
UNION ALL
SELECT 'models 表记录数', COUNT(*) FROM app_cmspro_aidev_models
UNION ALL
SELECT '无 session_id 的消息数', COUNT(*) FROM app_cmspro_aidev_conversations WHERE session_id IS NULL;

-- ------------------------------------------------------------
-- 回滚方案（如需回滚，执行以下语句）：
-- ALTER TABLE app_cmspro_aidev_conversations DROP COLUMN session_id, DROP COLUMN model, DROP COLUMN thinking_content, DROP COLUMN input_images;
-- DROP TABLE app_cmspro_aidev_sessions;
-- DROP TABLE app_cmspro_aidev_models;
-- ------------------------------------------------------------
