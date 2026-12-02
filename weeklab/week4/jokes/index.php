<?php
declare(strict_types=1);

require __DIR__ . '/../config.php';

try {
    $pdo = week4Pdo();
    $jokes = $pdo->query('SELECT joketext FROM joke ORDER BY id')->fetchAll();
} catch (PDOException $error) {
    error_log('Week 4 joke query: ' . $error->getMessage());
    http_response_code(503);
    $jokes = null;
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Jokes - Week 4</title>
</head>
<body>
    <?php if ($jokes === null): ?>
        <p>Could not read the joke table. Start MySQL in XAMPP and try again.</p>
    <?php else: ?>
        <?php foreach ($jokes as $joke): ?>
            <p><?= escapeHtml((string) $joke['joketext']) ?></p>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
