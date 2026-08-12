-- IncomePilo.one Database Schema
-- Version: 1.0.0

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";

-- --------------------------------------------------------

CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(100) NOT NULL,
  `username` VARCHAR(50) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `avatar` VARCHAR(255) DEFAULT NULL,
  `referral_code` VARCHAR(20) NOT NULL,
  `referred_by` INT UNSIGNED DEFAULT NULL,
  `email_verified` TINYINT(1) NOT NULL DEFAULT 0,
  `verification_token` VARCHAR(64) DEFAULT NULL,
  `reset_token` VARCHAR(64) DEFAULT NULL,
  `reset_expires` DATETIME DEFAULT NULL,
  `balance` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `pending_balance` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `referral_balance` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `bonus_balance` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_earned` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_withdrawn` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_referrals` INT NOT NULL DEFAULT 0,
  `active_referrals` INT NOT NULL DEFAULT 0,
  `referral_earned` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `daily_checkin_streak` INT NOT NULL DEFAULT 0,
  `last_checkin` DATE DEFAULT NULL,
  `last_spin` DATE DEFAULT NULL,
  `daily_spins_extra` INT NOT NULL DEFAULT 0,
  `tasks_completed_today` INT NOT NULL DEFAULT 0,
  `last_task_date` DATE DEFAULT NULL,
  `role` ENUM('user','admin') NOT NULL DEFAULT 'user',
  `status` ENUM('active','suspended','banned') NOT NULL DEFAULT 'active',
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` TEXT DEFAULT NULL,
  `two_factor_enabled` TINYINT(1) NOT NULL DEFAULT 0,
  `two_factor_secret` VARCHAR(255) DEFAULT NULL,
  `last_login` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `referral_code` (`referral_code`),
  KEY `referred_by` (`referred_by`),
  KEY `status` (`status`),
  KEY `role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

CREATE TABLE `transactions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `type` ENUM('deposit','withdrawal','task_earning','referral_earning','bonus','checkin','spin','withdrawal_fee','adjustment') NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `balance_before` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `balance_after` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `wallet` ENUM('main','pending','referral','bonus') NOT NULL DEFAULT 'main',
  `description` VARCHAR(255) DEFAULT NULL,
  `reference` VARCHAR(100) DEFAULT NULL,
  `status` ENUM('completed','pending','reversed','failed') NOT NULL DEFAULT 'completed',
  `admin_note` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `type` (`type`),
  KEY `status` (`status`),
  KEY `created_at` (`created_at`),
  CONSTRAINT `fk_transactions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

CREATE TABLE `tasks` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(200) NOT NULL,
  `description` TEXT NOT NULL,
  `instructions` TEXT DEFAULT NULL,
  `type` ENUM('visit','install','register','survey','screenshot','social','custom') NOT NULL DEFAULT 'visit',
  `url` VARCHAR(500) DEFAULT NULL,
  `reward` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `require_proof` TINYINT(1) NOT NULL DEFAULT 0,
  `max_completions` INT NOT NULL DEFAULT 0,
  `current_completions` INT NOT NULL DEFAULT 0,
  `expiry_date` DATETIME DEFAULT NULL,
  `difficulty` ENUM('easy','medium','hard') NOT NULL DEFAULT 'easy',
  `status` ENUM('active','inactive','expired') NOT NULL DEFAULT 'active',
  `created_by` INT UNSIGNED DEFAULT NULL,
  `daily_limit` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `status` (`status`),
  KEY `type` (`type`),
  CONSTRAINT `fk_tasks_admin` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

CREATE TABLE `task_completions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `task_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `proof` TEXT DEFAULT NULL,
  `proof_file` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `reward_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `admin_note` TEXT DEFAULT NULL,
  `completed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `reviewed_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `task_id` (`task_id`),
  KEY `user_id` (`user_id`),
  KEY `status` (`status`),
  CONSTRAINT `fk_completions_task` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_completions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

CREATE TABLE `ptc_ads` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(200) NOT NULL,
  `url` VARCHAR(500) NOT NULL,
  `duration` INT NOT NULL DEFAULT 30,
  `reward` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `daily_clicks` INT NOT NULL DEFAULT 0,
  `max_clicks_per_user` INT NOT NULL DEFAULT 1,
  `total_clicks` INT NOT NULL DEFAULT 0,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `status` (`status`),
  CONSTRAINT `fk_ptc_admin` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

CREATE TABLE `ptc_clicks` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ad_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `clicked_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ad_id` (`ad_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `fk_ptc_clicks_ad` FOREIGN KEY (`ad_id`) REFERENCES `ptc_ads` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ptc_clicks_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

CREATE TABLE `shortlinks` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(200) NOT NULL,
  `url` VARCHAR(500) NOT NULL,
  `destination_url` VARCHAR(500) NOT NULL,
  `reward` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `wait_time` INT NOT NULL DEFAULT 15,
  `max_clicks` INT NOT NULL DEFAULT 0,
  `current_clicks` INT NOT NULL DEFAULT 0,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

CREATE TABLE `shortlink_clicks` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `shortlink_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `clicked_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `shortlink_id` (`shortlink_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `fk_sl_clicks_link` FOREIGN KEY (`shortlink_id`) REFERENCES `shortlinks` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sl_clicks_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

CREATE TABLE `withdrawals` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `net_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `payment_method` ENUM('bank','usdt_trc20','btc','eth','ltc') NOT NULL,
  `payment_details` JSON NOT NULL,
  `status` ENUM('pending','approved','rejected','paid') NOT NULL DEFAULT 'pending',
  `admin_note` TEXT DEFAULT NULL,
  `processed_by` INT UNSIGNED DEFAULT NULL,
  `processed_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `status` (`status`),
  CONSTRAINT `fk_withdrawals_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_withdrawals_admin` FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

CREATE TABLE `deposits` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `method` VARCHAR(50) NOT NULL,
  `reference` VARCHAR(100) DEFAULT NULL,
  `status` ENUM('pending','completed','failed') NOT NULL DEFAULT 'pending',
  `admin_note` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `fk_deposits_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

CREATE TABLE `spin_rewards` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `label` VARCHAR(50) NOT NULL,
  `type` ENUM('cash','bonus','referral_boost','free_spin','no_reward') NOT NULL,
  `value` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `probability` DECIMAL(5,2) NOT NULL DEFAULT 10.00,
  `color` VARCHAR(7) NOT NULL DEFAULT '#FF6B6B',
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

CREATE TABLE `spin_history` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `reward_id` INT UNSIGNED DEFAULT NULL,
  `reward_label` VARCHAR(50) DEFAULT NULL,
  `reward_type` VARCHAR(30) DEFAULT NULL,
  `reward_value` DECIMAL(10,2) DEFAULT 0.00,
  `spun_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `fk_spin_history_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

CREATE TABLE `notifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `message` TEXT NOT NULL,
  `type` ENUM('info','success','warning','error','announcement') NOT NULL DEFAULT 'info',
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `link` VARCHAR(500) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `is_read` (`is_read`),
  CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

CREATE TABLE `announcements` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(200) NOT NULL,
  `message` TEXT NOT NULL,
  `type` ENUM('info','warning','maintenance','promotion') NOT NULL DEFAULT 'info',
  `target` ENUM('all','selected') NOT NULL DEFAULT 'all',
  `target_users` JSON DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `is_active` (`is_active`),
  CONSTRAINT `fk_announcements_admin` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

CREATE TABLE `banners` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(200) NOT NULL,
  `code` TEXT NOT NULL,
  `position` ENUM('header','sidebar','between_tasks','dashboard','profile','footer','popup') NOT NULL DEFAULT 'header',
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `position` (`position`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

CREATE TABLE `settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` TEXT DEFAULT NULL,
  `setting_group` VARCHAR(50) NOT NULL DEFAULT 'general',
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`),
  KEY `setting_group` (`setting_group`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

CREATE TABLE `audit_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `action` VARCHAR(100) NOT NULL,
  `details` TEXT DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `action` (`action`),
  CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

CREATE TABLE `daily_checkins` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `checkin_date` DATE NOT NULL,
  `streak` INT NOT NULL DEFAULT 1,
  `bonus_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_day` (`user_id`, `checkin_date`),
  KEY `checkin_date` (`checkin_date`),
  CONSTRAINT `fk_daily_checkins_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `daily_bonuses` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `day_number` INT NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  PRIMARY KEY (`id`),
  UNIQUE KEY `day_number` (`day_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

CREATE TABLE `referral_settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` TEXT DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

CREATE TABLE `offerwall_providers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(50) NOT NULL,
  `api_key` VARCHAR(255) DEFAULT NULL,
  `api_secret` VARCHAR(255) DEFAULT NULL,
  `widget_id` VARCHAR(100) DEFAULT NULL,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'inactive',
  `config` JSON DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

CREATE TABLE `site_pages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(200) NOT NULL,
  `slug` VARCHAR(200) NOT NULL,
  `content` LONGTEXT NOT NULL,
  `meta_title` VARCHAR(200) DEFAULT NULL,
  `meta_description` VARCHAR(300) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

-- Default settings
INSERT INTO `settings` (`setting_key`, `setting_value`, `setting_group`) VALUES
('site_name', 'IncomePilo.one', 'general'),
('site_url', 'https://incomepilo.one', 'general'),
('site_logo', 'assets/images/logo.png', 'general'),
('site_description', 'Modern web-based earning platform', 'general'),
('site_email', 'admin@incomepilo.one', 'general'),
('site_currency', 'NGN', 'general'),
('currency_symbol', '₦', 'general'),
('maintenance_mode', '0', 'general'),
('maintenance_message', 'We are currently performing maintenance. Please check back later.', 'general'),
('contact_email', 'support@incomepilo.one', 'contact'),
('contact_phone', '', 'contact'),
('contact_address', '', 'contact'),
('smtp_host', '', 'email'),
('smtp_port', '587', 'email'),
('smtp_user', '', 'email'),
('smtp_pass', '', 'email'),
('smtp_from_name', 'IncomePilo', 'email'),
('smtp_from_email', 'noreply@incomepilo.one', 'email'),
('smtp_encryption', 'tls', 'email'),
('min_withdrawal', '1000', 'payment'),
('max_withdrawal', '500000', 'payment'),
('withdrawal_fee_percent', '5', 'payment'),
('withdrawal_fee_fixed', '100', 'payment'),
('welcome_bonus', '500', 'earning'),
('daily_checkin_base', '20', 'earning'),
('daily_checkin_increment', '10', 'earning'),
('max_checkin_streak', '30', 'earning'),
('referral_bonus', '200', 'referral'),
('referral_commission_percent', '10', 'referral'),
('max_referral_reward', '50000', 'referral'),
('max_spins_per_day', '5', 'earning'),
('captcha_site_key', '', 'security'),
('captcha_secret_key', '', 'security'),
('max_login_attempts', '5', 'security'),
('lockout_duration', '15', 'security'),
('require_email_verification', '1', 'security'),
('allow_registration', '1', 'general'),
('meta_title', 'IncomePilo.one - Earn Money Online', 'seo'),
('meta_description', 'Join IncomePilo.one to earn money by completing tasks, watching ads, and more.', 'seo'),
('meta_keywords', 'earn money online, tasks, ads, earning platform', 'seo'),
('facebook_url', '', 'social'),
('twitter_url', '', 'social'),
('instagram_url', '', 'social'),
('telegram_url', '', 'social'),
('youtube_url', '', 'social'),
('whatsapp_url', '', 'social'),
('google_adsense_slot', '', 'adsense');

-- Default referral settings
INSERT INTO `referral_settings` (`setting_key`, `setting_value`) VALUES
('bonus_amount', '200'),
('commission_percent', '10'),
('max_reward', '50000'),
('qualification_deposit', '0'),
('qualification_task', '0');

-- Default daily bonuses
INSERT INTO `daily_bonuses` (`day_number`, `amount`) VALUES
(1, 20), (2, 30), (3, 40), (4, 50), (5, 60),
(6, 70), (7, 100), (8, 80), (9, 90), (10, 150),
(11, 100), (12, 110), (13, 120), (14, 200), (15, 130),
(16, 140), (17, 150), (18, 160), (19, 170), (20, 250),
(21, 180), (22, 190), (23, 200), (24, 210), (25, 300),
(26, 220), (27, 230), (28, 240), (29, 250), (30, 500);

-- Default spin rewards
INSERT INTO `spin_rewards` (`label`, `type`, `value`, `probability`, `color`) VALUES
('₦10', 'cash', 10.00, 20.00, '#4CAF50'),
('₦25', 'cash', 25.00, 15.00, '#2196F3'),
('₦50', 'cash', 50.00, 10.00, '#9C27B0'),
('₦100', 'cash', 100.00, 5.00, '#FF9800'),
('₦500', 'cash', 500.00, 1.00, '#F44336'),
('Bonus ₦20', 'bonus', 20.00, 15.00, '#E91E63'),
('Bonus ₦50', 'bonus', 50.00, 8.00, '#00BCD4'),
('Free Spin', 'free_spin', 0.00, 10.00, '#FFC107'),
('No Reward', 'no_reward', 0.00, 15.00, '#9E9E9E'),
('2x Referral', 'referral_boost', 0.00, 1.00, '#795548');

-- Default offerwall providers
INSERT INTO `offerwall_providers` (`name`, `slug`, `status`) VALUES
('CPX Research', 'cpx', 'inactive'),
('BitLabs', 'bitlabs', 'inactive'),
('AdGate Media', 'adgate', 'inactive'),
('OfferToro', 'offertoro', 'inactive'),
('Lootably', 'lootably', 'inactive');

COMMIT;
