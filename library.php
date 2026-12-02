<?php
declare(strict_types=1);
require __DIR__ . '/includes/Auth.php';
$user = requireLogin();

require __DIR__ . '/includes/DatabaseConnection.php';
require __DIR__ . '/includes/AppFunctions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrfToken();
    $gameId = filter_var($_POST['game_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $action = $_POST['action'] ?? '';
    $returnTo = ($_POST['return_to'] ?? '') === 'index.php' ? 'index.php' : 'library.php';
    if ($gameId !== false) {
        if ($action === 'add') {
            $stmt = $pdo->prepare('INSERT IGNORE INTO library_item (visitor_key, user_id, game_id) VALUES (:key, :user_id, :game_id)');
            $stmt->execute([':key' => 'user-' . $user['id'], ':user_id' => $user['id'], ':game_id' => $gameId]);
        } elseif ($action === 'remove') {
            $stmt = $pdo->prepare('DELETE FROM library_item WHERE user_id = :user_id AND game_id = :game_id');
            $stmt->execute([':user_id' => $user['id'], ':game_id' => $gameId]);
        }
    }
    header('Location: ' . $returnTo, true, 303);
    exit;
}
$stmt = $pdo->prepare('SELECT game.*, (SELECT COUNT(*) FROM game_like WHERE game_like.game_id=game.id) AS like_count FROM library_item INNER JOIN game ON game.id = library_item.game_id WHERE library_item.user_id = :user_id ORDER BY library_item.created_at DESC');
$stmt->execute([':user_id' => $user['id']]);
$games = $stmt->fetchAll();
$likedStatement = $pdo->prepare('SELECT game_id FROM game_like WHERE user_id=:user_id');
$likedStatement->execute([':user_id' => $user['id']]);
$likedGames = array_map('intval', array_column($likedStatement->fetchAll(), 'game_id'));
$title = 'My Library | VANGAMES';
ob_start(); require __DIR__ . '/templates/library.html.php'; $output = ob_get_clean();
require __DIR__ . '/templates/layout.html.php';
