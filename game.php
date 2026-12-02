<?php
declare(strict_types=1);

require __DIR__ . '/includes/DatabaseConnection.php';
require __DIR__ . '/includes/AppFunctions.php';

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) { http_response_code(400); exit('Invalid game.'); }

$sort = (string) ($_GET['sort'] ?? 'newest');
$sortOrders = [
    'newest' => 'review.created_at DESC',
    'highest' => 'review.rating DESC, review.created_at DESC',
    'lowest' => 'review.rating ASC, review.created_at DESC',
];
if (!isset($sortOrders[$sort])) { $sort = 'newest'; }

$gameStatement = $pdo->prepare('SELECT game.*, GROUP_CONCAT(DISTINCT genre.name ORDER BY genre.name SEPARATOR ", ") AS genres, COALESCE((SELECT ROUND(AVG(r.rating), 1) FROM review r WHERE r.game_id = game.id AND r.is_hidden = 0), 0) AS average_rating, (SELECT COUNT(*) FROM review r WHERE r.game_id = game.id AND r.is_hidden = 0) AS review_count, (SELECT COUNT(*) FROM game_like gl WHERE gl.game_id = game.id) AS like_count, (SELECT COUNT(*) FROM review r WHERE r.game_id = game.id AND r.is_hidden = 0 AND r.rating = 5) AS rating_5, (SELECT COUNT(*) FROM review r WHERE r.game_id = game.id AND r.is_hidden = 0 AND r.rating = 4) AS rating_4, (SELECT COUNT(*) FROM review r WHERE r.game_id = game.id AND r.is_hidden = 0 AND r.rating = 3) AS rating_3, (SELECT COUNT(*) FROM review r WHERE r.game_id = game.id AND r.is_hidden = 0 AND r.rating = 2) AS rating_2, (SELECT COUNT(*) FROM review r WHERE r.game_id = game.id AND r.is_hidden = 0 AND r.rating = 1) AS rating_1 FROM game LEFT JOIN game_genre ON game.id = game_genre.game_id LEFT JOIN genre ON genre.id=game_genre.genre_id WHERE game.id = :id GROUP BY game.id');
$gameStatement->execute([':id' => $id]);
$game = $gameStatement->fetch();
if ($game === false) { http_response_code(404); exit('Game not found.'); }

$reviewsStatement = $pdo->prepare('SELECT review.*, reviewer.display_name FROM review INNER JOIN reviewer ON review.reviewer_id = reviewer.id WHERE review.game_id = :id AND review.is_hidden = 0 ORDER BY ' . $sortOrders[$sort]);
$reviewsStatement->execute([':id' => $id]);
$reviews = $reviewsStatement->fetchAll();

$title = h((string) $game['title']) . ' | VANGAMES';
ob_start();
require __DIR__ . '/templates/game.html.php';
$output = ob_get_clean();
require __DIR__ . '/templates/layout.html.php';
