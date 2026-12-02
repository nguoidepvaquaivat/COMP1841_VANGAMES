USE vangames;

ALTER TABLE game
  ADD COLUMN IF NOT EXISTS popularity_likes INT UNSIGNED NOT NULL DEFAULT 0;

INSERT IGNORE INTO genre (name) VALUES ('Battle Royale'), ('MOBA');

INSERT IGNORE INTO game (title, description, release_year, developer, image_path) VALUES
('PUBG: BATTLEGROUNDS', 'Drop in, loot up, and survive an ever-shrinking battleground in the iconic multiplayer battle royale.', 2017, 'KRAFTON, Inc.', 'https://cdn.cloudflare.steamstatic.com/steam/apps/578080/library_600x900.jpg'),
('Garena Liên Quân Mobile', 'Join fast 5v5 matches, choose a hero, and work with your team to destroy the enemy base.', 2016, 'TiMi Studio Group', 'images/lien-quan-mobile-cover.png');

INSERT IGNORE INTO game_genre (game_id, genre_id)
SELECT game.id, genre.id FROM game CROSS JOIN genre WHERE
  (game.title = 'PUBG: BATTLEGROUNDS' AND genre.name IN ('Action', 'Battle Royale')) OR
  (game.title = 'Garena Liên Quân Mobile' AND genre.name IN ('Action', 'MOBA'));

UPDATE game
SET popularity_likes = CASE title
  WHEN 'PUBG: BATTLEGROUNDS' THEN 45281
  WHEN 'Garena Liên Quân Mobile' THEN 38964
  ELSE popularity_likes
END
WHERE title IN ('PUBG: BATTLEGROUNDS', 'Garena Liên Quân Mobile');

UPDATE game
SET image_path = 'images/lien-quan-mobile-cover.png'
WHERE title = 'Garena Liên Quân Mobile';
