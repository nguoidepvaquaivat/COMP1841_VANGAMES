<?php
declare(strict_types=1);
require __DIR__ . '/includes/DatabaseConnection.php';
require __DIR__ . '/includes/AppFunctions.php';
require __DIR__ . '/includes/Auth.php';

$savedGames = [];
$likedGames = [];
$user = currentUser();
if ($user !== null) {
    $stmt = $pdo->prepare('SELECT game_id FROM library_item WHERE user_id = :user_id');
    $stmt->execute([':user_id' => $user['id']]);
    $savedGames = array_map('intval', array_column($stmt->fetchAll(), 'game_id'));
    $stmt = $pdo->prepare('SELECT game_id FROM game_like WHERE user_id = :user_id');
    $stmt->execute([':user_id' => $user['id']]);
    $likedGames = array_map('intval', array_column($stmt->fetchAll(), 'game_id'));
}
$gameSql = "SELECT game.id,game.title,game.release_year,game.image_path,GROUP_CONCAT(DISTINCT genre.name ORDER BY genre.name SEPARATOR ', ') AS genres,COALESCE(ROUND(AVG(review.rating),1),0) AS average_rating,(SELECT COUNT(*) FROM game_like WHERE game_like.game_id=game.id) AS like_count FROM game LEFT JOIN game_genre ON game.id=game_genre.game_id LEFT JOIN genre ON genre.id=game_genre.genre_id LEFT JOIN review ON review.game_id=game.id AND review.is_hidden=0 GROUP BY game.id ORDER BY FIELD(game.title, 'Elden Ring', 'Cooking Mama', 'Baldur''s Gate 3', 'Overcooked! 2', 'Hades', 'Unpacking', 'Cyberpunk 2077', 'A Little to the Left') = 0, FIELD(game.title, 'Elden Ring', 'Cooking Mama', 'Baldur''s Gate 3', 'Overcooked! 2', 'Hades', 'Unpacking', 'Cyberpunk 2077', 'A Little to the Left'), game.id";
$games = $pdo->query($gameSql)->fetchAll();
$featuredGames = array_slice($games, 0, 5);
$recommendedGames = array_slice($games, 5, 5);
$promoGames = array_slice($games, 4, 3);
$leaderboardGames = $pdo->query('SELECT game.id, game.title, game.image_path, ROUND(AVG(review.rating), 1) AS average_rating, COUNT(review.id) AS review_count FROM game INNER JOIN review ON review.game_id = game.id AND review.is_hidden = 0 GROUP BY game.id HAVING COUNT(review.id) > 0 ORDER BY average_rating DESC, review_count DESC, game.title LIMIT 5')->fetchAll();
$gameCount = count($games);
$reviewCount = (int) $pdo->query('SELECT COUNT(*) FROM review WHERE is_hidden = 0')->fetchColumn();
$memberCount = (int) $pdo->query('SELECT COUNT(*) FROM users WHERE status="active"')->fetchColumn();
$title = 'VANGAMES | Discover your next world';
ob_start();
require __DIR__ . '/templates/home.html.php';
$output = ob_get_clean();
require __DIR__ . '/templates/layout.html.php';
