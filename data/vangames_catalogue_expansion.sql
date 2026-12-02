USE vangames;

INSERT IGNORE INTO genre (name) VALUES ('Cooking'), ('Cozy');

INSERT IGNORE INTO game (title, description, release_year, developer, image_path) VALUES
('PlateUp!', 'Cook, serve, and build the restaurant of your dreams in this chaotic cooperative roguelite.', 2022, 'It''s Happening', 'https://cdn.cloudflare.steamstatic.com/steam/apps/1599600/library_600x900.jpg'),
('Cooking Simulator', 'Run a professional kitchen and master more than eighty recipes in a detailed cooking sandbox.', 2019, 'Big Cheese Studio', 'https://cdn.cloudflare.steamstatic.com/steam/apps/641320/library_600x900.jpg'),
('DAVE THE DIVER', 'Explore the Blue Hole by day and run a bustling sushi restaurant by night.', 2023, 'MINTROCKET', 'https://cdn.cloudflare.steamstatic.com/steam/apps/1868140/library_600x900.jpg'),
('Cult of the Lamb', 'Build a loyal community of woodland followers in a dark and charming action adventure.', 2022, 'Massive Monster', 'https://cdn.cloudflare.steamstatic.com/steam/apps/1313140/library_600x900.jpg');

INSERT IGNORE INTO game_genre (game_id, genre_id)
SELECT game.id, genre.id FROM game CROSS JOIN genre WHERE
  (game.title = 'PlateUp!' AND genre.name IN ('Cooking', 'Casual', 'Simulation')) OR
  (game.title = 'Cooking Simulator' AND genre.name IN ('Cooking', 'Simulation')) OR
  (game.title = 'DAVE THE DIVER' AND genre.name IN ('Cooking', 'Adventure', 'Casual')) OR
  (game.title = 'Cult of the Lamb' AND genre.name IN ('Action', 'Adventure', 'Indie')) OR
  (game.title IN ('Unpacking', 'A Little to the Left', 'Stardew Valley') AND genre.name = 'Cozy');

