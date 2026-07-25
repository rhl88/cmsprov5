-- 小兔口算成长记 v2.2.0 → v2.2.1 升级脚本
-- 功能：每日喂食目标机制重构（软目标 + 碎片翻倍奖励）

-- 1. 应用表变更：daily_stats 新增目标达成字段
ALTER TABLE `app_cmspro_rabbitmath_daily_stats`
ADD COLUMN `target_achieved` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '今日喂食目标是否达成 0未达成 1已达成' AFTER `bonus_claimed`,
ADD COLUMN `target_achieved_at` TIMESTAMP NULL COMMENT '目标达成时间' AFTER `target_achieved`;

-- 2. 系统表变更：扩展 config_items.code 字段长度
--    原因：app_cmspro_rabbitmath_target_bonus_fragment_multiplier（53字符）超出 varchar(50) 限制
--    审批：用户已确认（2026-07-25），选择 VARCHAR(150) 留更大余量（基于 188 个配置项长度分析）
--    回滚：ALTER TABLE `config_items` MODIFY COLUMN `code` VARCHAR(50) NOT NULL;
ALTER TABLE `config_items` MODIFY COLUMN `code` VARCHAR(150) NOT NULL;

-- 3. 新增配置项：target_bonus_fragment_multiplier（碎片翻倍倍数，默认2）
--    注意：需先确认 config_groups 表中存在 app_cmspro_rabbitmath_game_settings 组
INSERT INTO `config_items` (`code`, `name`, `value`, `group_id`, `type`, `status`, `sort`, `create_time`, `update_time`)
SELECT 'app_cmspro_rabbitmath_target_bonus_fragment_multiplier', 'target_bonus_fragment_multiplier', '2', `id`, 'number', 1, 0, NOW(), NOW()
FROM `config_groups`
WHERE `code` = 'app_cmspro_rabbitmath_game_settings'
AND NOT EXISTS (
    SELECT 1 FROM `config_items` WHERE `code` = 'app_cmspro_rabbitmath_target_bonus_fragment_multiplier'
);

-- 4. 修复 access_mode 空值（历史保存失败导致）
UPDATE `config_items` SET `value` = 'path', `update_time` = NOW()
WHERE `code` = 'app_cmspro_rabbitmath_access_mode' AND (`value` IS NULL OR `value` = '');

