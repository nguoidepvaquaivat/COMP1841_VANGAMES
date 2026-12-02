<?php
require __DIR__ . '/includes/DatabaseConnection.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $pdo->prepare('DELETE FROM joke WHERE id = :id')->execute([':id' => (int) $_POST['id']]);
}
header('Location: jokes.php');
