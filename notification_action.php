<?php
declare(strict_types=1);

require __DIR__ . '/includes/Auth.php';
$user = requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
requireCsrfToken();
require __DIR__ . '/includes/DatabaseConnection.php';

$pdo->prepare('UPDATE user_notification SET is_read = 1 WHERE user_id = :user_id AND is_read = 0')
    ->execute([':user_id' => (int) $user['id']]);

header('Content-Type: application/json; charset=utf-8');
echo json_encode(['ok' => true]);
