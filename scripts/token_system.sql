-- Token quota and whitelist system
-- Run this in the jol database

-- Add token columns to more_settings
ALTER TABLE `more_settings`
ADD COLUMN `token_quota` BIGINT NOT NULL DEFAULT '1000000' COMMENT '全局token总量限制',
ADD COLUMN `token_used` BIGINT NOT NULL DEFAULT '0' COMMENT '已使用的token数量',
ADD COLUMN `token_reset_date` DATE DEFAULT NULL COMMENT 'token使用量重置日期';

-- Create token_whitelist table for users exempt from token limits
DROP TABLE IF EXISTS `token_whitelist`;
CREATE TABLE `token_whitelist` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `user_id` VARCHAR(20) NOT NULL DEFAULT '' COMMENT '免除token限制的用户',
  `added_by` VARCHAR(20) NOT NULL DEFAULT '' COMMENT '添加者',
  `added_time` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Create token_usage_log for tracking per-user token consumption
DROP TABLE IF EXISTS `token_usage_log`;
CREATE TABLE `token_usage_log` (
  `id` BIGINT NOT NULL AUTO_INCREMENT,
  `user_id` VARCHAR(20) NOT NULL DEFAULT '',
  `tokens_used` INT NOT NULL DEFAULT '0',
  `api_endpoint` VARCHAR(100) DEFAULT '',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_date` (`user_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
