-- VANGAMES demo data: fictional sample reviews for development and coursework demonstration.
-- Safe to run repeatedly: it does not delete existing records.
USE vangames;

INSERT IGNORE INTO genre (name) VALUES
  ('Adventure'), ('Indie'), ('Racing'), ('Casual'), ('Puzzle');

INSERT IGNORE INTO game (title, description, release_year, developer, image_path) VALUES
  ('Hades', 'A fast-paced roguelike dungeon crawler inspired by Greek mythology.', 2020, 'Supergiant Games', 'https://cdn.cloudflare.steamstatic.com/steam/apps/1145360/library_600x900.jpg'),
  ('Hollow Knight', 'A hand-drawn adventure through the fallen kingdom of Hallownest.', 2017, 'Team Cherry', 'https://cdn.cloudflare.steamstatic.com/steam/apps/367520/library_600x900.jpg'),
  ('Baldur''s Gate 3', 'A party-based fantasy RPG shaped by player choices.', 2023, 'Larian Studios', 'https://cdn.cloudflare.steamstatic.com/steam/apps/1086940/library_600x900.jpg'),
  ('The Legend of Zelda: Tears of the Kingdom', 'An open-air adventure across Hyrule and its floating islands.', 2023, 'Nintendo EPD', 'https://zelda.com/assets/img/tears/keyArt_desktop.jpg'),
  ('Forza Horizon 5', 'An open-world driving festival set in vibrant Mexico.', 2021, 'Playground Games', 'https://cdn.cloudflare.steamstatic.com/steam/apps/1551360/library_600x900.jpg'),
  ('Spiritfarer', 'A cozy management game about guiding spirits to the afterlife.', 2020, 'Thunder Lotus Games', 'https://cdn.cloudflare.steamstatic.com/steam/apps/972660/library_600x900.jpg'),
  ('Play Together', 'A cheerful social life game where friends explore a colourful island, play mini-games and raise pets together.', 2021, 'HAEGIN', 'https://images.igdb.com/igdb/image/upload/t_1080p_2x/sc97ex.webp'),
  ('Cooking Mama', 'A cheerful cooking simulation built around quick recipe-making mini-games.', 2006, 'Office Create', 'https://m.media-amazon.com/images/I/71UGgj4kYJL._AC_US1400_.jpg'),
  ('Overcooked! 2', 'A fast and funny co-op cooking game where teamwork keeps the kitchen from falling apart.', 2018, 'Ghost Town Games / Team17', 'https://cdn.cloudflare.steamstatic.com/steam/apps/728880/library_600x900.jpg'),
  ('Unpacking', 'A relaxing puzzle game about unpacking possessions and making each new home feel lived in.', 2021, 'Witch Beam', 'https://cdn.cloudflare.steamstatic.com/steam/apps/1135690/library_600x900.jpg'),
  ('A Little to the Left', 'A cozy organizing puzzle game with satisfying arrangements and one mischievous cat.', 2022, 'Max Inferno', 'https://cdn.cloudflare.steamstatic.com/steam/apps/1629520/library_600x900.jpg');

INSERT IGNORE INTO game_genre (game_id, genre_id)
SELECT g.id, ge.id FROM game g CROSS JOIN genre ge
WHERE (g.title = 'Hades' AND ge.name IN ('Action', 'Indie'))
   OR (g.title = 'Hollow Knight' AND ge.name IN ('Adventure', 'Indie'))
   OR (g.title = 'Baldur''s Gate 3' AND ge.name IN ('RPG', 'Adventure'))
   OR (g.title = 'The Legend of Zelda: Tears of the Kingdom' AND ge.name IN ('Adventure', 'Action'))
   OR (g.title = 'Forza Horizon 5' AND ge.name IN ('Racing', 'Simulation'))
   OR (g.title = 'Spiritfarer' AND ge.name IN ('Simulation', 'Indie'))
   OR (g.title = 'Play Together' AND ge.name IN ('Simulation', 'Adventure'))
   OR (g.title = 'Cooking Mama' AND ge.name IN ('Simulation', 'Casual'))
   OR (g.title = 'Overcooked! 2' AND ge.name IN ('Simulation', 'Casual'))
   OR (g.title = 'Unpacking' AND ge.name IN ('Puzzle', 'Casual'))
   OR (g.title = 'A Little to the Left' AND ge.name IN ('Puzzle', 'Casual'));

INSERT IGNORE INTO reviewer (display_name, email) VALUES
  ('Mia Turner', 'mia.turner@example.invalid'),
  ('Noah Davis', 'noah.davis@example.invalid'),
  ('Linh Nguyen', 'linh.nguyen@example.invalid'),
  ('Kai Wilson', 'kai.wilson@example.invalid'),
  ('Sofia Patel', 'sofia.patel@example.invalid'),
  ('Ethan Brooks', 'ethan.brooks@example.invalid');

INSERT INTO review (game_id, reviewer_id, rating, review_text)
SELECT g.id, r.id, seed.rating, seed.review_text
FROM (
  SELECT 'Hades' AS game_title, 'mia.turner@example.invalid' AS reviewer_email, 5 AS rating, 'Fast combat, excellent music, and every run feels rewarding.' AS review_text
  UNION ALL SELECT 'Hades', 'noah.davis@example.invalid', 4, 'A polished roguelike with a story that keeps moving forward.'
  UNION ALL SELECT 'Hollow Knight', 'linh.nguyen@example.invalid', 5, 'Beautiful exploration and memorable boss encounters throughout.'
  UNION ALL SELECT 'Hollow Knight', 'kai.wilson@example.invalid', 4, 'The world design is amazing, although some fights are challenging.'
  UNION ALL SELECT 'Baldur''s Gate 3', 'sofia.patel@example.invalid', 5, 'Choices feel meaningful and the party conversations are outstanding.'
  UNION ALL SELECT 'Baldur''s Gate 3', 'ethan.brooks@example.invalid', 5, 'A huge RPG with a surprisingly personal story.'
  UNION ALL SELECT 'The Legend of Zelda: Tears of the Kingdom', 'mia.turner@example.invalid', 5, 'Creative building tools make exploration feel fresh and playful.'
  UNION ALL SELECT 'The Legend of Zelda: Tears of the Kingdom', 'linh.nguyen@example.invalid', 4, 'A wonderful adventure with a world full of small discoveries.'
  UNION ALL SELECT 'Forza Horizon 5', 'noah.davis@example.invalid', 4, 'Driving feels responsive and the festival map is fun to explore.'
  UNION ALL SELECT 'Forza Horizon 5', 'kai.wilson@example.invalid', 5, 'Great visuals, a large car collection, and easy drop-in races.'
  UNION ALL SELECT 'Spiritfarer', 'sofia.patel@example.invalid', 5, 'Gentle, emotional, and beautifully illustrated from start to finish.'
  UNION ALL SELECT 'Spiritfarer', 'ethan.brooks@example.invalid', 4, 'Relaxing management gameplay with a heartfelt story.'
) AS seed
JOIN game AS g ON g.title = seed.game_title
JOIN reviewer AS r ON r.email = seed.reviewer_email
WHERE NOT EXISTS (
  SELECT 1 FROM review AS existing_review
  WHERE existing_review.game_id = g.id
    AND existing_review.reviewer_id = r.id
    AND existing_review.review_text = seed.review_text
);
