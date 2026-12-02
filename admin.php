<?php
declare(strict_types=1);
require __DIR__ . '/includes/Auth.php';
$user = requireAdmin();
require __DIR__ . '/includes/DatabaseConnection.php';
require __DIR__ . '/includes/Notifications.php';

$notice = '';
$isAsyncRequest = str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrfToken();
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'add_genre') {
        $name = trim((string) ($_POST['name'] ?? ''));
        if ($name !== '') {
            $stmt = $pdo->prepare('INSERT IGNORE INTO genre (name) VALUES (:name)');
            $stmt->execute([':name' => $name]);
            $notice = 'Genre saved.';
        }
    } elseif ($action === 'save_game') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $game = [
            'title' => trim((string) ($_POST['title'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'release_year' => filter_var($_POST['release_year'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1950, 'max_range' => 2100]]),
            'developer' => trim((string) ($_POST['developer'] ?? '')),
            'image_path' => trim((string) ($_POST['image_path'] ?? '')),
        ];
        $genreIds = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['genre_ids'] ?? [])), static fn (int $genreId): bool => $genreId > 0)));
        if ($game['title'] !== '' && $game['description'] !== '' && $game['release_year'] !== false && $game['developer'] !== '' && $game['image_path'] !== '') {
            $validGenreIds = array_map('intval', array_column($pdo->query('SELECT id FROM genre')->fetchAll(), 'id'));
            $genreIds = array_values(array_intersect($genreIds, $validGenreIds));
            $pdo->beginTransaction();
            if ($id !== false) {
                $game['id'] = $id;
                $stmt = $pdo->prepare('UPDATE game SET title=:title, description=:description, release_year=:release_year, developer=:developer, image_path=:image_path WHERE id=:id');
                $stmt->execute($game);
                $gameId = $id;
            } else {
                $stmt = $pdo->prepare('INSERT INTO game (title,description,release_year,developer,image_path) VALUES (:title,:description,:release_year,:developer,:image_path)');
                $stmt->execute($game);
                $gameId = (int) $pdo->lastInsertId();
            }
            $pdo->prepare('DELETE FROM game_genre WHERE game_id=:game_id')->execute([':game_id' => $gameId]);
            $linkGenre = $pdo->prepare('INSERT INTO game_genre (game_id,genre_id) VALUES (:game_id,:genre_id)');
            foreach ($genreIds as $genreId) { $linkGenre->execute([':game_id' => $gameId, ':genre_id' => $genreId]); }
            $pdo->commit();
            $notice = $id !== false ? 'Game updated.' : 'Game created.';
        } else { $notice = 'Complete every game field.'; }
    } elseif ($action === 'delete_game') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id !== false) { $pdo->prepare('DELETE FROM game WHERE id=:id')->execute([':id' => $id]); $notice = 'Game deleted.'; }
    } elseif ($action === 'user_status') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $status = $_POST['status'] ?? '';
        if ($id !== false && in_array($status, ['active', 'disabled'], true) && $id !== (int) $user['id']) {
            $pdo->prepare('UPDATE users SET status=:status WHERE id=:id AND role="member"')->execute([':status' => $status, ':id' => $id]);
            $notice = 'Member status updated.';
        }
    } elseif ($action === 'request_status') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $status = $_POST['status'] ?? '';
        if ($id !== false && in_array($status, ['Pending', 'In Progress', 'Resolved', 'Rejected'], true)) {
            $pdo->beginTransaction();
            updateRequestStatusWithNotification($pdo, (int) $id, $status);
            $pdo->commit();
            $notice = 'Request status updated.';
        }
    } elseif ($action === 'delete_request') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id !== false) {
            $pdo->prepare('DELETE FROM contact_request WHERE id=:id')->execute([':id' => $id]);
            $notice = 'Support request deleted.';
        }
    } elseif ($action === 'review_visibility') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $visibility = $_POST['visibility'] ?? '';
        if ($id !== false && in_array($visibility, ['hide', 'show'], true)) {
            $stmt = $pdo->prepare('UPDATE review SET is_hidden = :is_hidden WHERE id = :id');
            $stmt->execute([':is_hidden' => $visibility === 'hide' ? 1 : 0, ':id' => $id]);
            $notice = $visibility === 'hide' ? 'Review hidden from the community.' : 'Review is visible to the community again.';
        }
    } elseif ($action === 'delete_review') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id !== false) {
            $pdo->prepare('DELETE FROM review WHERE id = :id')->execute([':id' => $id]);
            $notice = 'Review permanently deleted.';
        }
    }
}

if ($isAsyncRequest) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok' => $notice !== '',
        'message' => $notice !== '' ? $notice : 'The update could not be completed.',
        'action' => (string) ($_POST['action'] ?? ''),
        'id' => (int) ($_POST['id'] ?? 0),
    ]);
    exit;
}

$editId = filter_var($_GET['edit_game'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$editGame = ['id' => '', 'title' => '', 'description' => '', 'release_year' => '', 'developer' => '', 'image_path' => 'images/vangames-hero.png'];
if ($editId !== false) {
    $stmt = $pdo->prepare('SELECT * FROM game WHERE id=:id'); $stmt->execute([':id' => $editId]);
    $editGame = $stmt->fetch() ?: $editGame;
}
$games = $pdo->query('SELECT id,title,release_year,developer FROM game ORDER BY title')->fetchAll();
$genres = $pdo->query('SELECT id,name FROM genre ORDER BY name')->fetchAll();
$selectedGenreIds = [];
if ($editId !== false && $editGame['id'] !== '') {
    $genreLinks = $pdo->prepare('SELECT genre_id FROM game_genre WHERE game_id=:game_id');
    $genreLinks->execute([':game_id' => $editGame['id']]);
    $selectedGenreIds = array_map('intval', array_column($genreLinks->fetchAll(), 'genre_id'));
}
$members = $pdo->query('SELECT id,username,email,status,created_at FROM users WHERE role="member" ORDER BY created_at DESC')->fetchAll();
$requests = $pdo->query('SELECT id,name,email,subject,message,delivery_status,request_status,created_at FROM contact_request ORDER BY created_at DESC')->fetchAll();
$reviewSearch = trim((string) ($_GET['review_q'] ?? ''));
$reviewStatus = (string) ($_GET['review_status'] ?? 'all');
if (!in_array($reviewStatus, ['all', 'visible', 'hidden'], true)) {
    $reviewStatus = 'all';
}
$reviewSql = 'SELECT review.id, review.rating, review.review_text, review.created_at, review.is_hidden, game.title AS game_title, reviewer.display_name FROM review INNER JOIN game ON game.id = review.game_id INNER JOIN reviewer ON reviewer.id = review.reviewer_id';
$reviewWhere = [];
$reviewParams = [];
if ($reviewSearch !== '') {
    $reviewWhere[] = '(game.title LIKE :review_search OR reviewer.display_name LIKE :review_search OR review.review_text LIKE :review_search)';
    $reviewParams[':review_search'] = '%' . $reviewSearch . '%';
}
if ($reviewStatus === 'visible') {
    $reviewWhere[] = 'review.is_hidden = 0';
} elseif ($reviewStatus === 'hidden') {
    $reviewWhere[] = 'review.is_hidden = 1';
}
if ($reviewWhere !== []) {
    $reviewSql .= ' WHERE ' . implode(' AND ', $reviewWhere);
}
$reviewSql .= ' ORDER BY review.created_at DESC, review.id DESC LIMIT 100';
$reviewStatement = $pdo->prepare($reviewSql);
$reviewStatement->execute($reviewParams);
$adminReviews = $reviewStatement->fetchAll();
$title = 'Admin Dashboard | VANGAMES';
ob_start(); ?>
<section class="form-page admin-dashboard">
<header class="admin-hero">
<div>
<p class="eyebrow">CONTROL CENTER</p>
<h1>Admin dashboard</h1>
<p>Manage catalogue, members and support requests.</p>
</div>
<span class="admin-badge">
<?= htmlspecialchars($user['username']) ?> · ADMIN</span>
</header>
<nav class="admin-nav nav" aria-label="Admin sections">
<a class="nav-link" href="#catalogue-tools">Catalogue</a>
<a class="nav-link" href="#members">Members</a>
<a class="nav-link" href="#requests">Requests</a>
<a class="nav-link" href="#review-moderation">Reviews</a>
</nav>
<?php if ($notice !== ''): ?>
<p class="success">
<?= htmlspecialchars($notice) ?>
</p>
<?php endif; ?>
<div class="admin-stats">
<div class="admin-stat card">
<strong>
<?= count($games) ?>
</strong>
<span>Games in catalogue</span>
</div>
<div class="admin-stat card">
<strong>
<?= count($members) ?>
</strong>
<span>Member accounts</span>
</div>
<div class="admin-stat card">
<strong>
<?= count($requests) ?>
</strong>
<span>Support requests</span>
</div>
</div>
<div class="admin-grid" id="catalogue-tools">
<section class="admin-panel card">
<h2>
<?= $editId !== false ? 'Edit game' : 'Add a new game' ?>
</h2>
<form class="review-form" method="post">
<input type="hidden" name="action" value="save_game">
<input type="hidden" name="id" value="<?= (int) $editGame['id'] ?>">
<label>Title<input name="title" value="<?= htmlspecialchars($editGame['title']) ?>" required>
</label>
<label>Description<textarea name="description" required>
<?= htmlspecialchars($editGame['description']) ?>
</textarea>
</label>
<label>Release year<input name="release_year" type="number" value="<?= htmlspecialchars((string) $editGame['release_year']) ?>" required>
</label>
<label>Developer<input name="developer" value="<?= htmlspecialchars($editGame['developer']) ?>" required>
</label>
<label>Cover image path<input name="image_path" value="<?= htmlspecialchars($editGame['image_path']) ?>" required>
</label>
<fieldset class="genre-picker">
<legend>Genres</legend>
<div>
<?php foreach ($genres as $genre): ?>
<label><input type="checkbox" name="genre_ids[]" value="<?= (int) $genre['id'] ?>"<?= in_array((int) $genre['id'], $selectedGenreIds, true) ? ' checked' : '' ?>><?= htmlspecialchars($genre['name']) ?></label>
<?php endforeach; ?>
</div>
</fieldset>
<button class="button button--primary">Save game</button>
</form>
</section>
<section class="admin-panel card">
<h2>Genres</h2>
<form class="review-form" method="post">
<input type="hidden" name="action" value="add_genre">
<label>New genre<input name="name" required>
</label>
<button class="button button--primary">Add genre</button>
</form>
<p class="section-copy">
<?= htmlspecialchars(implode(' · ', array_column($genres, 'name'))) ?>
</p>
</section>
</div>
<section class="admin-panel review-section admin-catalogue-panel card" id="catalogue">
<div class="admin-panel-heading"><div><p class="eyebrow">CONTENT</p><h2>Game catalogue</h2></div><span><?= count($games) ?> games</span></div>
<div class="admin-list admin-catalogue-list">
<?php foreach ($games as $game): ?>
<div class="admin-row admin-catalogue-row" data-admin-item>
<div class="admin-catalogue-meta">
<strong>
<?= htmlspecialchars($game['title']) ?>
</strong>
<small>
<?= (int) $game['release_year'] ?> · <?= htmlspecialchars($game['developer']) ?>
</small>
</div>
<form method="post">
<a class="button button--secondary" href="admin.php?edit_game=<?= (int) $game['id'] ?>">Edit</a>
<input type="hidden" name="action" value="delete_game">
<input type="hidden" name="id" value="<?= (int) $game['id'] ?>">
<button class="danger">Delete</button>
</form>
</div>
<?php endforeach; ?>
</div>
</section>
<section class="admin-panel review-section card" id="members">
<h2>Member status</h2>
<div class="admin-list">
<?php foreach ($members as $member): ?>
<div class="admin-row" data-admin-item>
<div>
<strong>
<?= htmlspecialchars($member['username']) ?>
</strong>
<small>
<?= htmlspecialchars($member['email']) ?>
</small>
</div>
<form method="post">
<input type="hidden" name="action" value="user_status">
<input type="hidden" name="id" value="<?= (int) $member['id'] ?>">
<select name="status">
<option<?= $member['status']==='active'?' selected':'' ?>>active</option>
<option<?= $member['status']==='disabled'?' selected':'' ?>>disabled</option>
</select>
<button>Update</button>
</form>
</div>
<?php endforeach; ?>
</div>
</section>
<section class="admin-panel review-section admin-moderation-panel card" id="review-moderation">
<div class="admin-panel-heading"><div><p class="eyebrow">MODERATION</p><h2>Community reviews</h2></div><span><?= count($adminReviews) ?> latest</span></div>
<form class="admin-review-filter" method="get" action="admin.php#review-moderation">
<label><span class="sr-only">Search reviews</span><input class="form-control" type="search" name="review_q" value="<?= htmlspecialchars($reviewSearch) ?>" placeholder="Search game, player or review…"></label>
<label><span class="sr-only">Review visibility</span><select class="form-select" name="review_status"><option value="all"<?= $reviewStatus === 'all' ? ' selected' : '' ?>>All reviews</option><option value="visible"<?= $reviewStatus === 'visible' ? ' selected' : '' ?>>Visible only</option><option value="hidden"<?= $reviewStatus === 'hidden' ? ' selected' : '' ?>>Hidden only</option></select></label>
<button class="btn btn-sm" type="submit">Filter</button><a class="btn btn-sm" href="admin.php#review-moderation">Clear</a>
</form>
<div class="admin-list admin-scroll-list">
<?php foreach ($adminReviews as $adminReview): ?>
<article class="admin-request admin-review-row" data-admin-item>
<header><div><strong><?= htmlspecialchars($adminReview['game_title']) ?></strong><small>By <?= htmlspecialchars($adminReview['display_name']) ?> · <?= (int) $adminReview['rating'] ?> / 5</small></div><span class="request-status"><?= (int) $adminReview['is_hidden'] === 1 ? 'Hidden' : 'Visible' ?></span></header>
<p><?= htmlspecialchars($adminReview['review_text']) ?></p>
<div class="request-actions">
<form method="post"><input type="hidden" name="action" value="review_visibility"><input type="hidden" name="id" value="<?= (int) $adminReview['id'] ?>"><input type="hidden" name="visibility" value="<?= (int) $adminReview['is_hidden'] === 1 ? 'show' : 'hide' ?>"><button type="submit"><?= (int) $adminReview['is_hidden'] === 1 ? 'Show review' : 'Hide review' ?></button></form>
<form method="post" onsubmit="return confirm('Permanently delete this review?');"><input type="hidden" name="action" value="delete_review"><input type="hidden" name="id" value="<?= (int) $adminReview['id'] ?>"><button class="danger" type="submit">Delete</button></form>
</div>
</article>
<?php endforeach; ?>
<?php if ($adminReviews === []): ?><p class="admin-empty-state">No reviews match this filter.</p><?php endif; ?>
</div>
</section>
<section class="admin-panel review-section card" id="requests">
<div class="admin-panel-heading">
<div>
<p class="eyebrow">INBOX</p>
<h2>Support requests</h2>
</div>
<span>
<?= count($requests) ?> total</span>
</div>
<div class="admin-list">
<?php foreach ($requests as $request): ?>
<article class="admin-request" data-admin-item>
<header>
<div>
<strong>
<?= htmlspecialchars($request['subject']) ?>
</strong>
<small>From <?= htmlspecialchars($request['name']) ?> · Email: <?= htmlspecialchars($request['delivery_status']) ?>
</small>
</div>
<span class="request-status">
<?= htmlspecialchars($request['request_status']) ?>
</span>
</header>
<p>
<?= htmlspecialchars($request['message']) ?>
</p>
<div class="request-actions">
<form method="post">
<input type="hidden" name="action" value="request_status">
<input type="hidden" name="id" value="<?= (int) $request['id'] ?>">
<select name="status">
<?php foreach (['Pending','In Progress','Resolved','Rejected'] as $status): ?>
<option<?= $request['request_status']===$status?' selected':'' ?>>
<?= $status ?>
</option>
<?php endforeach; ?>
</select>
<button>Update status</button>
</form>
<form method="post" onsubmit="return confirm('Delete this support request?');">
<input type="hidden" name="action" value="delete_request">
<input type="hidden" name="id" value="<?= (int) $request['id'] ?>">
<button class="danger">Delete</button>
</form>
</div>
</article>
<?php endforeach; ?>
</div>
</section>
</section>
<?php $output = ob_get_clean(); require __DIR__ . '/templates/layout.html.php';
