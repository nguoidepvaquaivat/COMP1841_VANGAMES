USE vangames;

INSERT INTO review (game_id, reviewer_id, rating, review_text)
SELECT game.id, reviewer.id, 5, review_seed.review_text
FROM (
  SELECT 'PUBG: BATTLEGROUNDS' AS game_title, 1 AS reviewer_id, 'Tense matches, smart map design, and every final circle feels earned.' AS review_text
  UNION ALL SELECT 'PUBG: BATTLEGROUNDS', 4, 'Still one of the most satisfying battle royale games to play with friends.'
  UNION ALL SELECT 'PUBG: BATTLEGROUNDS', 6, 'A great mix of tactics, teamwork, and memorable clutch moments.'
  UNION ALL SELECT 'Garena Liên Quân Mobile', 3, 'Fast 5v5 matches with a huge hero roster and plenty of room for teamwork.'
  UNION ALL SELECT 'Garena Liên Quân Mobile', 5, 'Easy to pick up, competitive to master, and always fun with a full squad.'
  UNION ALL SELECT 'Garena Liên Quân Mobile', 7, 'A polished mobile MOBA with quick games and lots of strategic choices.'
) AS review_seed
INNER JOIN game ON game.title = review_seed.game_title
INNER JOIN reviewer ON reviewer.id = review_seed.reviewer_id
WHERE NOT EXISTS (
  SELECT 1 FROM review existing_review
  WHERE existing_review.game_id = game.id AND existing_review.reviewer_id = reviewer.id
);
