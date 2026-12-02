<?php
declare(strict_types=1);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    $title = 'Method not allowed';
    $output = '<p class="errors">Use the Delete button next to a joke.</p>';
    require __DIR__ . '/templates/layout.html.php';
    exit;
}

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) {
    http_response_code(400);
    $title = 'Invalid joke';
    $output = '<p class="errors">Select a valid joke to delete.</p>';
    require __DIR__ . '/templates/layout.html.php';
    exit;
}

try {
    require __DIR__ . '/includes/DatabaseConnection.php';
    $sql = 'DELETE FROM joke WHERE id = :id';
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    header('Location: jokes.php', true, 303);
    exit;
} catch (PDOException $error) {
    error_log('Week 5 delete joke: ' . $error->getMessage());
    http_response_code(503);
    $title = 'An error has occurred';
    $output = '<p class="errors">Unable to delete the joke. Start MySQL in XAMPP and try again.</p>';
    require __DIR__ . '/templates/layout.html.php';
}
