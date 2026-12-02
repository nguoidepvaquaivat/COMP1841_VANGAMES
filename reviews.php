<?php
declare(strict_types=1);

try {
    require __DIR__ . '/includes/Auth.php';
    $currentUser = currentUser();
    require __DIR__ . '/includes/DatabaseConnection.php';
    require __DIR__ . '/includes/DatabaseFunctions.php';
    $reviews = $pdo->query('SELECT review.id, review.user_id, review.rating, review.review_text, review.created_at, game.id AS game_id, game.title AS game_title, game.image_path AS game_image, reviewer.display_name
        FROM review INNER JOIN game ON review.game_id = game.id INNER JOIN reviewer ON review.reviewer_id = reviewer.id WHERE review.is_hidden = 0 ORDER BY review.created_at DESC, review.id DESC')->fetchAll();
    $trendingGames = $pdo->query('SELECT game.id, game.title, game.image_path, COUNT(review.id) AS review_count, COALESCE(ROUND(AVG(review.rating), 1), 0) AS average_rating FROM game LEFT JOIN review ON review.game_id = game.id AND review.is_hidden = 0 GROUP BY game.id HAVING COUNT(review.id) > 0 ORDER BY review_count DESC, average_rating DESC, game.title LIMIT 4')->fetchAll();
    $totalReviews = totalReviews($pdo);
    $title = 'Community Reviews | VANGAMES';
    ob_start(); require __DIR__ . '/templates/reviews.html.php'; $output = ob_get_clean();
    if ($currentUser !== null && ($currentUser['role'] ?? '') === 'admin') {
        foreach ($reviews as $review) {
            $needle = '<p class="review-card__game"><span>Played</span> <a href="game.php?id=' . (int) $review['game_id'] . '">' . escapeHtml((string) $review['game_title']) . '</a></p><p>' . escapeHtml((string) $review['review_text']) . '</p><footer>';
            $moderationControls = '<span class="review-admin-label">Admin</span><form action="moderatereview.php" method="post" onsubmit="return confirm(\'Hide this review from the community?\');"><input type="hidden" name="action" value="hide"><input type="hidden" name="id" value="' . (int) $review['id'] . '"><button class="delete-link" type="submit">Hide</button></form><form action="moderatereview.php" method="post" onsubmit="return confirm(\'Permanently delete this review?\');"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="' . (int) $review['id'] . '"><button class="delete-link" type="submit">Delete</button></form>';
            $output = preg_replace('~' . preg_quote($needle, '~') . '~', $needle . $moderationControls, $output, 1) ?? $output;
        }
    }
    if (($_GET['moderated'] ?? '') === 'hidden') {
        $output = '<p class="success">Review hidden from the community.</p>' . $output;
    } elseif (($_GET['moderated'] ?? '') === 'removed') {
        $output = '<p class="success">Review permanently deleted.</p>' . $output;
    }
} catch (PDOException $error) {
    error_log('Review list: ' . $error->getMessage()); http_response_code(503); $title = 'Database unavailable';
    $output = '<p class="errors">Unable to load reviews. Check MySQL in XAMPP.</p>';
}
require __DIR__ . '/templates/layout.html.php';
