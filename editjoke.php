<?php
declare(strict_types=1);

$title = 'Edit joke';
$errorMessage = '';
$joke = null;
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method !== 'GET' && $method !== 'POST') {
    http_response_code(405);
    header('Allow: GET, POST');
    $errorMessage = 'Open a joke from the list to edit it.';
} else {
    $rawId = $method === 'POST' ? ($_POST['jokeid'] ?? null) : ($_GET['id'] ?? null);
    $id = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if (!is_int($id)) {
        http_response_code(400);
        $errorMessage = 'Select a valid joke to edit.';
    } else {
        try {
            require __DIR__ . '/includes/DatabaseConnection.php';
            $stmt = $pdo->prepare('SELECT id, joketext FROM joke WHERE id = :id');
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();
            $joke = $stmt->fetch();

            if ($joke === false) {
                $joke = null;
                http_response_code(404);
                $errorMessage = 'That joke no longer exists.';
            } elseif ($method === 'POST') {
                $joketext = trim((string) ($_POST['joketext'] ?? ''));

                if ($joketext === '') {
                    http_response_code(422);
                    $errorMessage = 'Please type a joke before saving.';
                    $joke['joketext'] = $joketext;
                } else {
                    $stmt = $pdo->prepare('UPDATE joke SET joketext = :joketext WHERE id = :id');
                    $stmt->bindValue(':joketext', $joketext, PDO::PARAM_STR);
                    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
                    $stmt->execute();
                    header('Location: jokes.php', true, 303);
                    exit;
                }
            }
        } catch (PDOException $error) {
            error_log('Edit joke: ' . $error->getMessage());
            http_response_code(503);
            $joke = null;
            $errorMessage = 'Unable to load or save the joke. Please check the database.';
        }
    }
}

if ($joke !== null) {
    ob_start();
    require __DIR__ . '/templates/editjoke.html.php';
    $output = ob_get_clean();
} else {
    $output = '<p class="errors">' . htmlspecialchars($errorMessage, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>';
}

require __DIR__ . '/templates/layout.html.php';
