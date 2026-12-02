<?php
declare(strict_types=1);

require __DIR__ . '/../config.php';

try {
    week4Pdo();
    $message = 'Database connection established.';
} catch (PDOException $error) {
    error_log('Week 4 PDO connection: ' . $error->getMessage());
    http_response_code(503);
    $message = 'Database connection failed. Start MySQL in XAMPP and try again.';
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>PDO connection - Week 4</title>
</head>
<body>
    <p><?= escapeHtml($message) ?></p>
</body>
</html>
