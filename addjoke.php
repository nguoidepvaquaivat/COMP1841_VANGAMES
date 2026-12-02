<?php
declare(strict_types=1);

$joketext = '';
$selectedAuthorId = '';
$selectedCategoryId = '';
$errorMessage = '';
$authors = [];
$categories = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $joketext = trim((string) ($_POST['joketext'] ?? ''));
    $selectedAuthorId = (string) ($_POST['authorid'] ?? '');
    $selectedCategoryId = (string) ($_POST['categoryid'] ?? '');
}

try {
    require __DIR__ . '/includes/DatabaseConnection.php';
    $authors = $pdo->query('SELECT id, `name` FROM author ORDER BY `name`, id')->fetchAll();
    $categories = $pdo->query('SELECT id, categoryName FROM category ORDER BY categoryName, id')->fetchAll();

    if ($authors === []) {
        $errorMessage = 'Add an author in phpMyAdmin before adding a joke.';
    } elseif ($categories === []) {
        $errorMessage = 'Add a category in phpMyAdmin before adding a joke.';
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $authorId = filter_var($selectedAuthorId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $categoryId = filter_var($selectedCategoryId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $validAuthorIds = array_map('intval', array_column($authors, 'id'));
        $validCategoryIds = array_map('intval', array_column($categories, 'id'));

        if ($joketext === '') {
            http_response_code(422);
            $errorMessage = 'Please type a joke before adding it.';
        } elseif ($authorId === false || !in_array($authorId, $validAuthorIds, true)) {
            http_response_code(422);
            $errorMessage = 'Please choose an author.';
        } elseif ($categoryId === false || !in_array($categoryId, $validCategoryIds, true)) {
            http_response_code(422);
            $errorMessage = 'Please choose a category.';
        } else {
            $sql = 'INSERT INTO joke (joketext, jokedate, authorid, categoryid)
                    VALUES (:joketext, CURDATE(), :authorid, :categoryid)';
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':joketext', $joketext, PDO::PARAM_STR);
            $stmt->bindValue(':authorid', $authorId, PDO::PARAM_INT);
            $stmt->bindValue(':categoryid', $categoryId, PDO::PARAM_INT);
            $stmt->execute();
            header('Location: jokes.php', true, 303);
            exit;
        }
    }
} catch (PDOException $error) {
    error_log('Add joke: ' . $error->getMessage());
    http_response_code(503);
    $errorMessage = 'Unable to load authors and categories or save the joke. Please check the database.';
}

$title = 'Add a new joke';
ob_start();
require __DIR__ . '/templates/addjoke.html.php';
$output = ob_get_clean();
require __DIR__ . '/templates/layout.html.php';
