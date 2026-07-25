-- 小兔口算成长记 v2.2.0 → v2.2.1 升级脚本
-- 功能：每日喂食目标机制重构（软目标 + 碎片翻倍奖励）

ALTER TABLE `app_cmspro_rabbitmath_daily_stats`
ADD COLUMN `target_achieved` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '今日喂食目标是否达成 0未达成 1已达成' AFTER `bonus_claimed`,
ADD COLUMN `target_achieved_at` TIMESTAMP NULL COMMENT '目标达成时间' AFTER `target_achieved`;
