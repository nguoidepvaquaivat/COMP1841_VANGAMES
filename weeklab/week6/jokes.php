<?php
require __DIR__.'/includes/DatabaseConnection.php';
$result=$pdo->query('SELECT joke.id, joketext, jokedate, author.name AS authorname, author.email FROM joke LEFT JOIN author ON joke.authorid = author.id ORDER BY joke.id DESC')->fetchAll();
ob_start(); include __DIR__.'/templates/jokes.html.php'; $output=ob_get_clean(); $title='Joke List'; include __DIR__.'/templates/layout.html.php';
