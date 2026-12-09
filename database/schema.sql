-- WISATARA (Wisata Nusantara) MySQL Schema
-- Source: DATASET IYANDKK.xlsx (21,779 Google Maps Reviews, 475 Beaches, 24 Provinces, 2013-2025)

CREATE DATABASE IF NOT EXISTS `wisatara_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `wisatara_db`;

DROP TABLE IF EXISTS `reviews`;
DROP TABLE IF EXISTS `beaches`;

CREATE TABLE `beaches` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `province` VARCHAR(120) NOT NULL,
  `province_uncertain` TINYINT(1) NOT NULL DEFAULT 0,
  `lat` DECIMAL(10, 6) NOT NULL,
  `lng` DECIMAL(10, 6) NOT NULL,
  `coord_source` VARCHAR(60) NOT NULL DEFAULT 'province_coastal_zone',
  `review_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `avg_rating` DECIMAL(4, 2) NOT NULL DEFAULT 0.00,
  `pos_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `neu_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `neg_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `split_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `pos_pct` DECIMAL(5, 2) NOT NULL DEFAULT 0.00,
  `neu_pct` DECIMAL(5, 2) NOT NULL DEFAULT 0.00,
  `neg_pct` DECIMAL(5, 2) NOT NULL DEFAULT 0.00,
  `dominant_sentiment` ENUM('Positive', 'Neutral', 'Negative', 'Split') NOT NULL DEFAULT 'Neutral',
  `image_path` VARCHAR(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_beach_province` (`name`, `province`),
  KEY `idx_province` (`province`),
  KEY `idx_avg_rating` (`avg_rating`),
  KEY `idx_review_count` (`review_count`),
  KEY `idx_dominant` (`dominant_sentiment`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `reviews` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `number_id` INT UNSIGNED NOT NULL,
  `beach_id` INT UNSIGNED NOT NULL,
  `beach_name` VARCHAR(255) NOT NULL,
  `province` VARCHAR(120) NOT NULL,
  `published_at` DATETIME NULL,
  `review_year` SMALLINT UNSIGNED NULL,
  `review_text` TEXT NOT NULL,
  `clean_review` TEXT NOT NULL,
  `rating` TINYINT UNSIGNED NOT NULL,
  `ann_1` VARCHAR(20) NOT NULL DEFAULT '',
  `ann_2` VARCHAR(20) NOT NULL DEFAULT '',
  `ann_3` VARCHAR(20) NOT NULL DEFAULT '',
  `all_agree` VARCHAR(20) NOT NULL DEFAULT '',
  `major_vote` VARCHAR(20) NOT NULL DEFAULT '',
  `sentiment_label` ENUM('Positive', 'Neutral', 'Negative', 'Split') NOT NULL,
  `province_uncertain` TINYINT(1) NOT NULL DEFAULT 0,
  `topic_kebersihan` TINYINT(1) NOT NULL DEFAULT 0,
  `topic_parkir` TINYINT(1) NOT NULL DEFAULT 0,
  `topic_akses` TINYINT(1) NOT NULL DEFAULT 0,
  `topic_kuliner` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_beach_id` (`beach_id`),
  KEY `idx_province` (`province`),
  KEY `idx_year` (`review_year`),
  KEY `idx_sentiment` (`sentiment_label`),
  KEY `idx_rating` (`rating`),
  KEY `idx_topics` (`topic_kebersihan`, `topic_parkir`, `topic_akses`, `topic_kuliner`),
  CONSTRAINT `fk_reviews_beach` FOREIGN KEY (`beach_id`) REFERENCES `beaches` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
