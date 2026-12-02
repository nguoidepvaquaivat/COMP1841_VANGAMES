<?php
declare(strict_types=1);
require __DIR__ . '/includes/Auth.php';
$user = requireLogin();

$errorMessage = ''; $review = ['game_id' => '', 'rating' => '', 'review_text' => ''];
try {
    require __DIR__ . '/includes/DatabaseConnection.php'; require __DIR__ . '/includes/DatabaseFunctions.php';
    $games = $pdo->query('SELECT game.id, game.title, game.image_path, ROUND(AVG(review.rating), 1) AS average_rating, COUNT(review.id) AS review_count FROM game LEFT JOIN review ON review.game_id = game.id AND review.is_hidden = 0 GROUP BY game.id ORDER BY game.title')->fetchAll();
    // Khi đi từ trang chi tiết game, game_id được truyền bằng query string.
    // Chỉ chấp nhận ID thực sự có trong danh sách game hiện hữu.
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $requestedGameId = filter_var($_GET['game_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $validGameIds = array_map(static fn (array $game): int => (int) $game['id'], $games);
        if ($requestedGameId !== false && in_array((int) $requestedGameId, $validGameIds, true)) {
            $review['game_id'] = (string) $requestedGameId;
        }
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        requireCsrfToken();
        foreach (array_keys($review) as $field) { $review[$field] = trim((string) ($_POST[$field] ?? '')); }
        $gameId = filter_var($review['game_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $rating = filter_var($review['rating'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
        if ($gameId === false || $rating === false || $review['review_text'] === '') { http_response_code(422); $errorMessage = 'Choose a game and rating from 1 to 5, then write a review.'; }
        elseif (mb_strlen($review['review_text']) > 2000) { http_response_code(422); $errorMessage = 'A review can contain a maximum of 2,000 characters.'; }
        else { $reviewerId = reviewerIdForUser($pdo, $user); $stmt = $pdo->prepare('INSERT INTO review (game_id, reviewer_id, user_id, rating, review_text) VALUES (:game_id, :reviewer_id, :user_id, :rating, :review_text)'); $stmt->execute([':game_id'=>$gameId, ':reviewer_id'=>$reviewerId, ':user_id'=>$user['id'], ':rating'=>$rating, ':review_text'=>$review['review_text']]); header('Location: reviews.php?created=1', true, 303); exit; }
    }
} catch (PDOException $error) { error_log('Add review: ' . $error->getMessage()); http_response_code(503); $errorMessage = 'Unable to save the review.'; $games = []; }
$title = 'Write a Review | VANGAMES'; ob_start(); require __DIR__ . '/templates/review-form.html.php'; $output = ob_get_clean(); require __DIR__ . '/templates/layout.html.php';
