<?php
require __DIR__ . '/includes/DatabaseConnection.php';
$jokes = $pdo->query('SELECT id, joketext FROM joke')->fetchAll();
ob_start(); include __DIR__ . '/templates/jokes.html.php'; $output = ob_get_clean();
$title = 'Joke List'; include __DIR__ . '/templates/layout.html.php';
