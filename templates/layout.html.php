<!doctype html>
<?php
require_once __DIR__ . '/../includes/Auth.php';
$layoutPage = basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'index.php'));
$layoutUser = currentUser();
$headerNotifications = [];
$unreadNotifications = 0;
if ($layoutUser !== null && $layoutUser['role'] === 'member') {
    try {
        require_once __DIR__ . '/../includes/DatabaseConnection.php';
        $notificationQuery = $pdo->prepare('SELECT id, title, message, is_read, created_at FROM user_notification WHERE user_id = :user_id ORDER BY created_at DESC LIMIT 6');
        $notificationQuery->execute([':user_id' => (int) $layoutUser['id']]);
        $headerNotifications = $notificationQuery->fetchAll();
        $unreadNotifications = count(array_filter($headerNotifications, static fn (array $notification): bool => !(bool) $notification['is_read']));
    } catch (Throwable $error) {
        // The notification migration may not have been applied yet; the header must still render.
        $headerNotifications = [];
    }
}
?>
<html lang="en" data-theme="dark"<?= $layoutPage === 'admin.php' ? ' data-bs-theme="dark"' : '' ?>>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="VANGAMES is a game discovery and community review platform for finding, rating and saving favourite games.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <?php if ($layoutPage !== 'admin.php'): ?><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" media="print" data-deferred-stylesheet integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous"><?php endif; ?>
    <?php if ($layoutPage === 'admin.php'): ?><link href="https://cdn.jsdelivr.net/npm/@tabler/core@1.7.0/dist/css/tabler.min.css" rel="stylesheet"><?php endif; ?>
    <link rel="stylesheet" href="assets/css/jokes.css">
    <link rel="stylesheet" href="assets/css/vangames-extra.css">
    <link rel="stylesheet" href="assets/css/vangames-features.css">
    <link rel="stylesheet" href="assets/css/contact-polish.css">
    <link rel="stylesheet" href="assets/css/controls-polish.css">
    <link rel="stylesheet" href="assets/css/form-system.css">
    <link rel="stylesheet" href="assets/css/filter-panels.css?v=2">
    <link rel="stylesheet" href="assets/css/account-menu.css?v=2">
    <link rel="stylesheet" href="assets/css/nav-position.css">
    <link rel="stylesheet" href="assets/css/review-polish.css">
    <link rel="stylesheet" href="assets/css/admin-dashboard.css?v=2">
    <link rel="stylesheet" href="assets/css/review-composer.css?v=1">
    <link rel="stylesheet" href="assets/css/blue-theme.css?v=47">
  <link rel="stylesheet" href="assets/css/steam-inspired.css?v=152">
    <?php if ($layoutPage === 'admin.php'): ?><link rel="stylesheet" href="assets/css/admin-tabler.css?v=8"><?php endif; ?>
    <title><?= htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></title>
</head>
<?php $currentPage = basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'index.php')); ?>
<?php
$csrfField = '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">';
$output = preg_replace('/(<form\\b[^>]*\\bmethod\\s*=\\s*(["\'])post\\2[^>]*>)/i', '$1' . $csrfField, $output) ?? $output;
?>
<body class="page-<?= htmlspecialchars(pathinfo($currentPage, PATHINFO_FILENAME), ENT_QUOTES, 'UTF-8') ?>">
    <a class="skip-link" href="#main-content">Skip to content</a>
    <header class="site-header">
        <a class="brand" href="index.php" aria-label="VANGAMES home"><span class="brand-mark" aria-hidden="true">V</span> VANGAMES</a>
        <button class="menu-toggle" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="side-menu"><span></span><span></span><span></span></button>
        <nav class="side-menu" id="side-menu" aria-label="Main navigation">
            <div class="side-menu__head"><span>VANGAMES</span><button class="menu-close" type="button" aria-label="Close menu">×</button></div>
            <ul>
                <li><a href="index.php"<?= $currentPage === 'index.php' ? ' class="active" aria-current="page"' : '' ?>>Home</a></li>
                <li><a href="games.php"<?= in_array($currentPage, ['games.php', 'game.php'], true) ? ' class="active" aria-current="page"' : '' ?>>Explore games</a></li>
                <li><a href="reviews.php"<?= in_array($currentPage, ['reviews.php', 'addreview.php', 'editreview.php'], true) ? ' class="active" aria-current="page"' : '' ?>>Community reviews</a></li>
                <li><a href="library.php"<?= $currentPage === 'library.php' ? ' class="active" aria-current="page"' : '' ?>>My Library</a></li>
                <li><a href="contact.php"<?= $currentPage === 'contact.php' ? ' class="active" aria-current="page"' : '' ?>>Contact</a></li>
                <li class="side-menu__label">Browse by genre</li>
                <li><a class="side-menu__genre" href="games.php?category=Cooking">Cooking</a></li>
                <li><a class="side-menu__genre" href="games.php?category=Action">Action</a></li>
                <li><a class="side-menu__genre" href="games.php?category=Adventure">Adventure</a></li>
                <li><a class="side-menu__genre" href="games.php?category=Casual">Casual &amp; cozy</a></li>
                <li><a class="side-menu__genre" href="games.php?category=Puzzle">Puzzle</a></li>
            </ul>
        </nav>
        <form class="header-search" role="search" action="games.php" method="get" autocomplete="off">
            <input type="search" name="q" aria-label="Search games" placeholder="Search games..." autocomplete="off" value="<?= $currentPage === 'games.php' ? htmlspecialchars(trim((string) ($_GET['q'] ?? '')), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') : '' ?>">
            <button type="submit" aria-label="Search games"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"></circle><path d="m16 16 5 5"></path></svg></button>
        </form>
        <div class="header-actions"><?php if ($layoutUser !== null): ?><?php if ($layoutUser['role'] === 'member'): ?><div class="notification-menu" data-notification-menu data-csrf-token="<?= htmlspecialchars(csrfToken(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><button class="notification-trigger" type="button" aria-label="Notifications" aria-expanded="false"><svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"></path><path d="M10 21h4"></path></svg><?php if ($unreadNotifications > 0): ?><b class="notification-badge"><?= $unreadNotifications > 9 ? '9+' : $unreadNotifications ?></b><?php endif; ?></button><div class="notification-dropdown" hidden><div class="notification-dropdown__head"><strong>Notifications</strong><?php if ($unreadNotifications > 0): ?><span><?= $unreadNotifications ?> new</span><?php endif; ?></div><?php if ($headerNotifications === []): ?><p class="notification-empty">No updates yet.</p><?php else: ?><?php foreach ($headerNotifications as $notification): ?><article class="notification-item<?= $notification['is_read'] ? '' : ' is-unread' ?>"><strong><?= htmlspecialchars($notification['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong><p><?= htmlspecialchars($notification['message'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p><time datetime="<?= htmlspecialchars($notification['created_at'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars(date('d/m/Y H:i', strtotime($notification['created_at'])), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></time></article><?php endforeach; ?><?php endif; ?></div></div><?php endif; ?><details class="account-menu"><summary><span class="account-avatar"><?= htmlspecialchars(strtoupper(substr($layoutUser['username'], 0, 1))) ?></span><span><?= htmlspecialchars($layoutUser['username']) ?></span></summary><div class="account-dropdown"><p><?= htmlspecialchars($layoutUser['role']) ?></p><?php if ($layoutUser['role'] === 'admin'): ?><a href="admin.php">Admin Dashboard</a><?php endif; ?><a class="logout-menu" href="logout.php">Logout</a></div></details><?php else: ?><a class="header-review-button" href="login.php">Sign In</a><?php endif; ?></div>
    </header>
    <div class="menu-scrim" aria-hidden="true"></div>
    <main id="main-content"><?php if ($currentPage !== 'index.php'): ?><div class="page-back-row"><button class="page-back" type="button" data-back-fallback="index.php"><span aria-hidden="true">←</span> Back</button></div><?php endif; ?><?= $output ?></main>
    <footer class="site-footer"><span><b class="footer-mark" aria-hidden="true">V</b> VANGAMES</span><span>Game discovery and reviews, built from the COMP1841 Jokes CRUD foundation. <a href="credits.php">Credits</a></span></footer>
    <section class="cookie-notice" hidden aria-label="Cookie settings">
        <div><strong>Cookie settings</strong><p>VANGAMES uses essential cookies to keep your sign-in and preferences working.</p></div>
        <div class="cookie-notice__actions"><button type="button" data-cookie-choice="essential">Essential only</button><button type="button" data-cookie-choice="accepted">Accept</button></div>
    </section>
<script src="vangames.js?v=33"></script>
<?php if ($layoutPage === 'admin.php'): ?><script src="https://cdn.jsdelivr.net/npm/@tabler/core@1.7.0/dist/js/tabler.min.js"></script><?php endif; ?>
</body>
</html>
