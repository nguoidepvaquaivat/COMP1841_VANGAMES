<?php
require __DIR__.'/includes/DatabaseConnection.php';
if(isset($_POST['joketext'])){$pdo->prepare('INSERT INTO joke (joketext,jokedate,authorid) VALUES (:joketext,CURDATE(),:authorid)')->execute([':joketext'=>$_POST['joketext'],':authorid'=>(int)$_POST['authorid']]);header('Location:jokes.php');exit;}
$authors=$pdo->query('SELECT id,name FROM author ORDER BY name')->fetchAll(); ob_start();include __DIR__.'/templates/addjoke.html.php';$output=ob_get_clean();$title='Add a Joke';include __DIR__.'/templates/layout.html.php';
