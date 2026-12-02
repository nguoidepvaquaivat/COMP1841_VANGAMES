USE vangames;

ALTER TABLE game
  ADD COLUMN IF NOT EXISTS popularity_likes INT UNSIGNED NOT NULL DEFAULT 0;

UPDATE game
SET popularity_likes = CASE title
  WHEN 'Elden Ring' THEN 24863
  WHEN 'Cyberpunk 2077' THEN 19347
  WHEN 'Stardew Valley' THEN 17428
  WHEN 'Minecraft' THEN 42176
  WHEN 'Hades' THEN 15692
  WHEN 'Hollow Knight' THEN 20981
  WHEN 'Baldur''s Gate 3' THEN 38654
  WHEN 'The Legend of Zelda: Tears of the Kingdom' THEN 27843
  WHEN 'Forza Horizon 5' THEN 18632
  WHEN 'Spiritfarer' THEN 7824
  WHEN 'Play Together' THEN 6391
  WHEN 'Cooking Mama' THEN 11689
  WHEN 'Overcooked! 2' THEN 14973
  WHEN 'Unpacking' THEN 9835
  WHEN 'A Little to the Left' THEN 8642
  WHEN 'PlateUp!' THEN 12468
  WHEN 'Cooking Simulator' THEN 9356
  WHEN 'DAVE THE DIVER' THEN 26371
  WHEN 'Cult of the Lamb' THEN 22195
  ELSE popularity_likes
END;
