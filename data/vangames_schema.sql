-- VANGAMES database created by extending the COMP1841 Jokes CRUD architecture.
-- The original COMP1841_WEEK5 database is intentionally not altered.
CREATE DATABASE IF NOT EXISTS `vangames`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `vangames`;

CREATE TABLE IF NOT EXISTS `reviewer` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `display_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_reviewer_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `genre` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(80) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_genre_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `game` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(180) NOT NULL,
  `description` TEXT NOT NULL,
  `release_year` SMALLINT UNSIGNED NOT NULL,
  `developer` VARCHAR(150) NOT NULL,
  `image_path` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_game_title` (`title`),
  KEY `idx_game_release_year` (`release_year`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `game_genre` (
  `game_id` INT UNSIGNED NOT NULL,
  `genre_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`game_id`, `genre_id`),
  CONSTRAINT `fk_game_genre_game` FOREIGN KEY (`game_id`) REFERENCES `game` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_game_genre_genre` FOREIGN KEY (`genre_id`) REFERENCES `genre` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `review` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `game_id` INT UNSIGNED NOT NULL,
  `reviewer_id` INT UNSIGNED NOT NULL,
  `rating` TINYINT UNSIGNED NOT NULL,
  `review_text` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_review_game` (`game_id`),
  KEY `idx_review_reviewer` (`reviewer_id`),
  CONSTRAINT `chk_review_rating` CHECK (`rating` BETWEEN 1 AND 5),
  CONSTRAINT `fk_review_game` FOREIGN KEY (`game_id`) REFERENCES `game` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_review_reviewer` FOREIGN KEY (`reviewer_id`) REFERENCES `reviewer` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `genre` (`id`, `name`) VALUES
  (1, 'RPG'), (2, 'Action'), (3, 'Simulation'), (4, 'Sandbox');

INSERT IGNORE INTO `game` (`id`, `title`, `description`, `release_year`, `developer`, `image_path`) VALUES
  (1, 'Elden Ring', 'A fantasy action role-playing game set in an open world.', 2022, 'FromSoftware', 'https://cdn.cloudflare.steamstatic.com/steam/apps/1245620/library_600x900.jpg'),
  (2, 'Cyberpunk 2077', 'A story-driven action game set in Night City.', 2020, 'CD Projekt Red', 'https://cdn.cloudflare.steamstatic.com/steam/apps/1091500/library_600x900.jpg'),
  (3, 'Stardew Valley', 'A farming and community life simulation game.', 2016, 'ConcernedApe', 'https://cdn.cloudflare.steamstatic.com/steam/apps/413150/library_600x900.jpg'),
  (4, 'Minecraft', 'A sandbox game focused on exploration and building.', 2011, 'Mojang Studios', 'https://ukstories.microsoft.com/wp-content/uploads/2018/04/Minecraft_Horizontal-Key-Art.jpg');

INSERT IGNORE INTO `game_genre` (`game_id`, `genre_id`) VALUES
  (1, 1), (1, 2), (2, 2), (3, 3), (4, 4);

INSERT IGNORE INTO `reviewer` (`id`, `display_name`, `email`) VALUES
  (1, 'Alex Morgan', 'alex@example.invalid'),
  (2, 'Jamie Chen', 'jamie@example.invalid');

INSERT IGNORE INTO `review` (`id`, `game_id`, `reviewer_id`, `rating`, `review_text`) VALUES
  (1, 1, 1, 5, 'An unforgettable fantasy adventure. The sense of exploration is incredible and every victory feels earned.'),
  (2, 2, 2, 4, 'Night City is atmospheric, beautiful and packed with memorable characters. Great storytelling.');
