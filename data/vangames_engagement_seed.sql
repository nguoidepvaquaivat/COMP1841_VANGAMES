-- Demo engagement data for the VANGAMES coursework presentation.
-- Requires vangames_schema.sql, vangames_auth.sql and vangames_likes_migration.sql.
USE `vangames`;

-- A few short, varied reviews for titles that did not yet have community feedback.
INSERT INTO `review` (`game_id`, `reviewer_id`, `rating`, `review_text`)
SELECT 3, 3, 5, 'A cozy game that makes even small daily routines feel rewarding.'
WHERE NOT EXISTS (SELECT 1 FROM `review` WHERE `game_id` = 3 AND `reviewer_id` = 3);

INSERT INTO `review` (`game_id`, `reviewer_id`, `rating`, `review_text`)
SELECT 4, 4, 5, 'Still the best sandbox for making a world together with friends.'
WHERE NOT EXISTS (SELECT 1 FROM `review` WHERE `game_id` = 4 AND `reviewer_id` = 4);

INSERT INTO `review` (`game_id`, `reviewer_id`, `rating`, `review_text`)
SELECT 12, 5, 4, 'Simple, colourful and perfect for a relaxed cooking-game session.'
WHERE NOT EXISTS (SELECT 1 FROM `review` WHERE `game_id` = 12 AND `reviewer_id` = 5);

INSERT INTO `review` (`game_id`, `reviewer_id`, `rating`, `review_text`)
SELECT 13, 6, 5, 'Quick teamwork, funny mistakes, and just the right amount of chaos.'
WHERE NOT EXISTS (SELECT 1 FROM `review` WHERE `game_id` = 13 AND `reviewer_id` = 6);

INSERT INTO `review` (`game_id`, `reviewer_id`, `rating`, `review_text`)
SELECT 14, 7, 4, 'A quiet little game with a surprisingly personal story.'
WHERE NOT EXISTS (SELECT 1 FROM `review` WHERE `game_id` = 14 AND `reviewer_id` = 7);

INSERT INTO `review` (`game_id`, `reviewer_id`, `rating`, `review_text`)
SELECT 15, 8, 5, 'Relaxing puzzles with a lovely, tactile presentation.'
WHERE NOT EXISTS (SELECT 1 FROM `review` WHERE `game_id` = 15 AND `reviewer_id` = 8);
