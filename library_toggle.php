<?php
declare(strict_types=1);
require __DIR__ . '/includes/Auth.php';
$user = requireLogin();

header('Content-Type: application/json; charset=utf-8');
require __DIR__ . '/includes/DatabaseConnection.php';
require __DIR__ . '/includes/AppFunctions.php';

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

$exists = $pdo->prepare('SELECT id FROM library_item WHERE user_id = :user_id AND game_id = :game_id');
$exists->execute([':user_id' => $user['id'], ':game_id' => $gameId]);
if ($exists->fetch() !== false) {
    $delete = $pdo->prepare('DELETE FROM library_item WHERE user_id = :user_id AND game_id = :game_id');
    $delete->execute([':user_id' => $user['id'], ':game_id' => $gameId]);
    echo json_encode(['ok' => true, 'saved' => false]);
    exit;
}

$add = $pdo->prepare('INSERT INTO library_item (visitor_key, user_id, game_id) VALUES (:key, :user_id, :game_id)');
$add->execute([':key' => 'user-' . $user['id'], ':user_id' => $user['id'], ':game_id' => $gameId]);
echo json_encode(['ok' => true, 'saved' => true]);
