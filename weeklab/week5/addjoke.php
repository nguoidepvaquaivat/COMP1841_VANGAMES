<?php
require __DIR__ . '/includes/DatabaseConnection.php';
if (isset($_POST['joketext'])) {
    $statement = $pdo->prepare('INSERT INTO joke (joketext, jokedate) VALUES (:joketext, CURDATE())');
    $statement->execute([':joketext' => $_POST['joketext']]);
    header('Location: jokes.php'); exit;
}
ob_start(); include __DIR__ . '/templates/addjoke.html.php'; $output = ob_get_clean();
$title = 'Add a Joke'; include __DIR__ . '/templates/layout.html.php';
