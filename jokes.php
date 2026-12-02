<?php
declare(strict_types=1);

try {
    require __DIR__ . '/includes/DatabaseConnection.php';
    require __DIR__ . '/includes/DatabaseFunctions.php';
    $sql = 'SELECT joke.id, joke.joketext, author.`name`, author.email, category.categoryName
            FROM joke
            INNER JOIN author ON joke.authorid = author.id
            INNER JOIN category ON joke.categoryid = category.id
            ORDER BY joke.id';
    $jokes = $pdo->query($sql)->fetchAll();
    $totalJokes = totalJokes($pdo);
    $title = 'Joke list';

    ob_start();
    require __DIR__ . '/templates/jokes.html.php';
    $output = ob_get_clean();
} catch (PDOException $error) {
    error_log('Joke list: ' . $error->getMessage());
    http_response_code(503);
    $title = 'An error has occurred';
    $output = '<p class="errors">Unable to load jokes. Start MySQL in XAMPP and try again.</p>';
}

require __DIR__ . '/templates/layout.html.php';
