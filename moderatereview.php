<?php
declare(strict_types=1);

require __DIR__ . '/includes/Auth.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

requireCsrfToken();
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$action = (string) ($_POST['action'] ?? '');
if ($id === false || !in_array($action, ['hide', 'delete'], true)) {
    http_response_code(400);
    exit('Invalid review action.');
}

require __DIR__ . '/includes/DatabaseConnection.php';
try {
    if ($action === 'hide') {
        $statement = $pdo->prepare('UPDATE review SET is_hidden = 1 WHERE id = :id');
        $statement->execute([':id' => $id]);
        $result = 'hidden';
    } else {
        $statement = $pdo->prepare('DELETE FROM review WHERE id = :id');
        $statement->execute([':id' => $id]);
        $result = 'removed';
    }
    header('Location: reviews.php?moderated=' . $result, true, 303);
    exit;
} catch (PDOException $error) {
    error_log('Review moderation: ' . $error->getMessage());
    http_response_code(503);
    exit('Unable to moderate this review.');
}
