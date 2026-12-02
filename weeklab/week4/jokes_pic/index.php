<?php
declare(strict_types=1);

require __DIR__ . '/../config.php';

try {
    $pdo = week4Pdo();
    $jokes = $pdo->query('SELECT id, joketext, jokedate FROM joke ORDER BY id')->fetchAll();
} catch (PDOException $error) {
    error_log('Week 4 joke table query: ' . $error->getMessage());
    http_response_code(503);
    $jokes = null;
}

function formatJokeDate(string $date): string
{
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    return $parsed === false ? $date : $parsed->format('D d M Y');
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Jokes with dates and pictures - Week 4</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php if ($jokes === null): ?>
        <p>Could not read the joke table. Start MySQL in XAMPP and try again.</p>
    <?php else: ?>
        <table>
            <thead><tr><th scope="col">Joke</th><th scope="col">Date</th><th scope="col">Picture</th></tr></thead>
            <tbody>
            <?php foreach ($jokes as $joke): ?>
                <?php $isKnockJoke = str_contains(strtolower((string) $joke['joketext']), 'knock'); ?>
                <tr>
                    <td><?= escapeHtml((string) $joke['joketext']) ?></td>
                    <td><?= escapeHtml(formatJokeDate((string) $joke['jokedate'])) ?></td>
                    <td><img src="images/<?= $isKnockJoke ? 'door.svg' : 'chicken.svg' ?>" alt="<?= $isKnockJoke ? 'Door illustration' : 'Chicken illustration' ?>" width="82" height="82"></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</body>
</html>
