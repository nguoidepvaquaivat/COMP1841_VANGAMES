<?php
declare(strict_types=1);

require __DIR__ . '/includes/Auth.php';
$user = requireLogin();

header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/includes/DatabaseConnection.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false]);
    exit;
}
if (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Invalid form token.']);
    exit;
}

$gameId = filter_var($_POST['game_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($gameId === false) {
    http_response_code(422);
    echo json_encode(['ok' => false]);
    exit;
}

$gameExists = $pdo->prepare('SELECT id FROM game WHERE id=:game_id');
$gameExists->execute([':game_id' => $gameId]);
if ($gameExists->fetch() === false) {
    http_response_code(404);
    echo json_encode(['ok' => false]);
    exit;
}

$existing = $pdo->prepare('SELECT 1 FROM game_like WHERE user_id=:user_id AND game_id=:game_id');
$existing->execute([':user_id' => $user['id'], ':game_id' => $gameId]);
$liked = $existing->fetch() === false;
if ($liked) {
    $pdo->prepare('INSERT INTO game_like (user_id, game_id) VALUES (:user_id, :game_id)')->execute([':user_id' => $user['id'], ':game_id' => $gameId]);
} else {
    $pdo->prepare('DELETE FROM game_like WHERE user_id=:user_id AND game_id=:game_id')->execute([':user_id' => $user['id'], ':game_id' => $gameId]);
}

$count = $pdo->prepare('SELECT COUNT(*) FROM game_like WHERE game_id=:game_id');
$count->execute([':game_id' => $gameId]);
echo json_encode(['ok' => true, 'liked' => $liked, 'like_count' => (int) $count->fetchColumn()]);
