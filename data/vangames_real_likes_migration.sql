-- VANGAMES: Like totals are now calculated only from real rows in game_like.
-- No member accounts or demo likes are created by this migration.
USE `vangames`;

-- Clears the legacy display-only baseline. The application no longer reads this column.
UPDATE `game`
SET `popularity_likes` = 0;
