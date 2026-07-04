-- =====================================================
-- contacts_db - Database Setup
-- Contacts Management Panel
-- =====================================================

CREATE DATABASE IF NOT EXISTS contacts_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE contacts_db;

-- -----------------------------------------------------
-- Table: groups
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `groups` (
    `id`         INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `name`       VARCHAR(100)    NOT NULL,
    `color`      VARCHAR(7)      NOT NULL DEFAULT '#6c757d',
    `created_at` TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table: contacts
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `contacts` (
    `id`          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `first_name`  VARCHAR(100)    NOT NULL,
    `last_name`   VARCHAR(100)    NOT NULL,
    `email`       VARCHAR(255)    DEFAULT NULL,
    `address`     TEXT            DEFAULT NULL,
    `notes`       TEXT            DEFAULT NULL,
    `birthday`    DATE            DEFAULT NULL,
    `group_id`    INT UNSIGNED    DEFAULT NULL,
    `is_active`   TINYINT(1)      NOT NULL DEFAULT 1,
    `is_favorite` TINYINT(1)      NOT NULL DEFAULT 0,
    `created_at`  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_name`      (`first_name`, `last_name`),
    INDEX `idx_group`     (`group_id`),
    INDEX `idx_is_active` (`is_active`),
    CONSTRAINT `fk_contacts_group`
        FOREIGN KEY (`group_id`) REFERENCES `groups` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Table: phones
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `phones` (
    `id`           INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `contact_id`   INT UNSIGNED    NOT NULL,
    `phone_number` VARCHAR(20)     NOT NULL,
    `phone_type`   ENUM('mobile','home','work','other') NOT NULL DEFAULT 'mobile',
    `is_primary`   TINYINT(1)      NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    INDEX `idx_contact`      (`contact_id`),
    INDEX `idx_phone_number` (`phone_number`),
    CONSTRAINT `fk_phones_contact`
        FOREIGN KEY (`contact_id`) REFERENCES `contacts` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------
-- Sample data: groups
-- -----------------------------------------------------
INSERT INTO `groups` (`name`, `color`) VALUES
    ('خانواده',   '#e74c3c'),
    ('دوستان',    '#3498db'),
    ('همکاران',   '#2ecc71'),
    ('آشنایان',   '#f39c12');

-- -----------------------------------------------------
-- Sample data: contacts
-- -----------------------------------------------------
INSERT INTO `contacts` (`first_name`, `last_name`, `email`, `address`, `notes`, `birthday`, `group_id`, `is_favorite`) VALUES
    ('علی',    'احمدی',        'ali@example.com',      'تهران، خیابان ولیعصر',     'دوست قدیمی',          '1372-03-10', 2, 1),
    ('مریم',   'رضایی',        'maryam@example.com',   'اصفهان، خیابان چهارباغ',  'همکار سابق',          '1375-07-20', 3, 0),
    ('حسین',   'کریمی',        'hossein@example.com',  'مشهد، بلوار احمدآباد',    NULL,                  '1368-01-05', 4, 0),
    ('فاطمه',  'موسوی',        'fateme@example.com',   'تهران، خیابان آزادی',     'عضو خانواده',         '1380-11-15', 1, 1),
    ('رضا',    'نجفی',         'reza@example.com',     'شیراز، خیابان زند',       NULL,                  '1370-09-25', 2, 0),
    ('حسن',    'موسوی‌نژاد',  'hassan@example.com',   'تهران، میدان آزادی',      'دوست قدیمی',          '1370-05-15', 2, 0);

-- -----------------------------------------------------
-- Sample data: phones
-- -----------------------------------------------------
INSERT INTO `phones` (`contact_id`, `phone_number`, `phone_type`, `is_primary`) VALUES
    (1, '09121111111', 'mobile', 1),
    (1, '02111111111', 'home',   0),
    (2, '09122222222', 'mobile', 1),
    (3, '09133333333', 'mobile', 1),
    (3, '05138888888', 'work',   0),
    (4, '09144444444', 'mobile', 1),
    (5, '09155555555', 'mobile', 1),
    (6, '09121234567', 'mobile', 1),
    (6, '02112345678', 'home',   0);
