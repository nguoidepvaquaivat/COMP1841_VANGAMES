<?php
require __DIR__.'/includes/DatabaseConnection.php';
if(isset($_POST['joketext'],$_POST['id'])){$pdo->prepare('UPDATE joke SET joketext=:joketext WHERE id=:id')->execute([':joketext'=>$_POST['joketext'],':id'=>(int)$_POST['id']]);header('Location:jokes.php');exit;}
$stmt=$pdo->prepare('SELECT id,joketext FROM joke WHERE id=:id');$stmt->execute([':id'=>(int)($_GET['id']??0)]);$joke=$stmt->fetch();if(!$joke){http_response_code(404);exit('Joke not found.');}ob_start();include __DIR__.'/templates/editjoke.html.php';$output=ob_get_clean();$title='Edit Joke';include __DIR__.'/templates/layout.html.php';
