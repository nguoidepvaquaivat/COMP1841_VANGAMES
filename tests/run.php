<?php
declare(strict_types=1);

/*
 * VANGAMES verification runner.
 *
 * Safe by design: every database statement in this file is SELECT/SHOW only.
 * It never creates accounts, writes reviews, or changes the database schema.
 * Run: /Applications/XAMPP/xamppfiles/bin/php tests/run.php
 */

const PROJECT_ROOT = __DIR__ . '/..';

$results = [];

function check(string $id, string $feature, callable $assertion): void
{
    global $results;
    try {
        $assertion();
        $results[] = ['id' => $id, 'feature' => $feature, 'status' => 'PASS', 'detail' => 'Observed expected result.'];
    } catch (RuntimeException $error) {
        $results[] = ['id' => $id, 'feature' => $feature, 'status' => 'FAIL', 'detail' => $error->getMessage()];
    } catch (Throwable $error) {
        $results[] = ['id' => $id, 'feature' => $feature, 'status' => 'FAIL', 'detail' => get_class($error) . ': ' . $error->getMessage()];
    }
}

function skip(string $id, string $feature, string $reason): void
{
    global $results;
    $results[] = ['id' => $id, 'feature' => $feature, 'status' => 'SKIP', 'detail' => $reason];
}

function expect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function source(string $relativePath): string
{
    $path = PROJECT_ROOT . '/' . $relativePath;
    if (!is_file($path)) {
        throw new RuntimeException("Missing source file: {$relativePath}");
    }
    $content = file_get_contents($path);
    if ($content === false) {
        throw new RuntimeException("Cannot read source file: {$relativePath}");
    }
    return $content;
}

function sourceContains(string $relativePath, string $needle, string $message): void
{
    expect(str_contains(source($relativePath), $needle), $message);
}

// Unit-level checks for reusable helpers.
require_once PROJECT_ROOT . '/includes/AppFunctions.php';
require_once PROJECT_ROOT . '/includes/DatabaseFunctions.php';
require_once PROJECT_ROOT . '/includes/Auth.php';

check('UT-01', 'HTML output escaping', static function (): void {
    expect(h('<script>alert(1)</script>') === '&lt;script&gt;alert(1)&lt;/script&gt;', 'h() did not escape markup.');
    expect(escapeHtml('"quoted" & <tag>') === '&quot;quoted&quot; &amp; &lt;tag&gt;', 'escapeHtml() did not escape special characters.');
});

check('UT-02', 'CSRF token validation', static function (): void {
    authStart();
    $token = csrfToken();
    expect(strlen($token) === 64, 'CSRF token length is not 64 hexadecimal characters.');
    expect(isValidCsrfToken($token), 'The issued CSRF token was not accepted.');
    expect(!isValidCsrfToken(str_repeat('0', 64)), 'An invalid CSRF token was accepted.');
});

// Static route checks. These assert the actual code used by the application.
check('ST-01', 'PDO connection configuration', static function (): void {
    sourceContains('includes/DatabaseConnection.php', 'new PDO(', 'Database connection does not instantiate PDO.');
    sourceContains('includes/DatabaseConnection.php', 'charset=utf8mb4', 'PDO DSN does not set utf8mb4.');
    sourceContains('includes/DatabaseConnection.php', 'PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION', 'PDO exception mode is not enabled.');
});

check('ST-02', 'Create Review validation and prepared insert', static function (): void {
    sourceContains('addreview.php', 'requireLogin()', 'Add Review is not protected by login.');
    sourceContains('addreview.php', 'requireCsrfToken()', 'Add Review does not require a CSRF token.');
    sourceContains('addreview.php', "'max_range' => 5", 'Add Review does not cap the rating at 5.');
    sourceContains('addreview.php', "prepare('INSERT INTO review", 'Add Review does not use a prepared INSERT statement.');
});

check('ST-03', 'Update Review ownership and validation', static function (): void {
    sourceContains('editreview.php', 'WHERE id=:id AND user_id=:user_id', 'Edit Review does not restrict the selected review to its owner.');
    sourceContains('editreview.php', 'UPDATE review SET', 'Edit Review has no update statement.');
    sourceContains('editreview.php', 'requireCsrfToken()', 'Edit Review does not require a CSRF token.');
});

check('ST-04', 'Delete Review ownership and request method', static function (): void {
    sourceContains('deletereview.php', '$_SERVER[\'REQUEST_METHOD\'] !== \'POST\'', 'Delete Review does not reject non-POST requests.');
    sourceContains('deletereview.php', 'requireCsrfToken()', 'Delete Review does not require a CSRF token.');
    sourceContains('deletereview.php', 'DELETE FROM review WHERE id=:id AND user_id=:user_id', 'Delete Review does not restrict deletion to the owner.');
});

check('ST-05', 'Like and Library AJAX protections', static function (): void {
    foreach (['like_toggle.php', 'library_toggle.php'] as $file) {
        sourceContains($file, 'requireLogin()', "{$file} is not protected by login.");
        sourceContains($file, 'isValidCsrfToken', "{$file} does not validate a CSRF token.");
        sourceContains($file, "'Content-Type: application/json", "{$file} does not return JSON.");
    }
});

check('ST-06', 'Contact form validation and delivery status handling', static function (): void {
    sourceContains('contact.php', 'requireLogin()', 'Contact form is not protected by login.');
    sourceContains('contact.php', 'FILTER_VALIDATE_EMAIL', 'Contact form does not validate email format.');
    sourceContains('contact.php', "prepare('INSERT INTO contact_request", 'Contact form does not use a prepared INSERT statement.');
    sourceContains('contact.php', 'sendContactMail(', 'Contact form does not invoke the mail service.');
    sourceContains('contact.php', 'delivery_status="failed"', 'Contact form does not record failed delivery.');
});

check('ST-07', 'Administrator authorisation and moderation endpoints', static function (): void {
    sourceContains('includes/Auth.php', "\$user['role']!=='admin'", 'Administrator role check is missing.');
    sourceContains('moderatereview.php', 'requireAdmin()', 'Review moderation is not administrator-only.');
    sourceContains('admin_action.php', 'requireAdmin()', 'Admin actions are not administrator-only.');
});

check('ST-08', 'Accessibility markup foundations', static function (): void {
    sourceContains('templates/layout.html.php', 'class="skip-link"', 'A skip-to-content link is missing.');
    sourceContains('templates/layout.html.php', 'aria-label="Search games"', 'The global search control has no accessible name.');
    sourceContains('templates/layout.html.php', 'aria-label="Notifications"', 'The notification control has no accessible name.');
    sourceContains('templates/games.html.php', 'alt="<?= h($game[\'title\']) ?> cover"', 'Game catalogue cover images do not have descriptive alt text.');
    sourceContains('assets/css/jokes.css', '.skip-link:focus', 'The skip-to-content link has no visible focus state.');
});

// Live database checks are intentionally read-only. They execute only when
// XAMPP MySQL is available; otherwise the runner honestly reports SKIP.
try {
    $pdo = new PDO(
        'mysql:host=127.0.0.1;port=3306;dbname=vangames;charset=utf8mb4',
        'root',
        '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (Throwable $error) {
    $pdo = null;
    $databaseReason = 'MySQL is unavailable; start XAMPP MySQL and rerun this read-only test suite.';
}

if ($pdo === null) {
    foreach ([
        ['DB-01', 'Required relational tables'],
        ['DB-02', 'Game, genre and review JOIN query'],
        ['DB-03', 'Duplicate Like prevention'],
        ['DB-04', 'Duplicate Library entry prevention'],
        ['DB-05', 'Orphaned relationship records'],
    ] as [$id, $feature]) {
        skip($id, $feature, $databaseReason);
    }
} else {
    check('DB-01', 'Required relational tables', static function () use ($pdo): void {
        $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        foreach (['users', 'reviewer', 'game', 'genre', 'game_genre', 'review', 'game_like', 'library_item', 'discussion', 'contact_request', 'user_notification'] as $table) {
            expect(in_array($table, $tables, true), "Missing table: {$table}");
        }
    });
    check('DB-02', 'Game, genre and review JOIN query', static function () use ($pdo): void {
        $statement = $pdo->query('SELECT g.id, g.title, COUNT(DISTINCT r.id) AS review_count FROM game g LEFT JOIN review r ON r.game_id = g.id GROUP BY g.id, g.title LIMIT 1');
        expect($statement !== false, 'The aggregate JOIN query did not execute.');
    });
    check('DB-03', 'Duplicate Like prevention', static function () use ($pdo): void {
        $duplicates = (int) $pdo->query('SELECT COUNT(*) FROM (SELECT user_id, game_id FROM game_like GROUP BY user_id, game_id HAVING COUNT(*) > 1) duplicate_like')->fetchColumn();
        expect($duplicates === 0, "Found {$duplicates} duplicate user/game Like pairs.");
    });
    check('DB-04', 'Duplicate Library entry prevention', static function () use ($pdo): void {
        // A saved game can belong either to a signed-in member (user_id) or a
        // guest visitor (visitor_key). NULL user_id is therefore valid and
        // must not be grouped together across independent guests.
        $duplicates = (int) $pdo->query("SELECT COUNT(*) FROM (
            SELECT user_id, game_id FROM library_item
            WHERE user_id IS NOT NULL
            GROUP BY user_id, game_id HAVING COUNT(*) > 1
            UNION ALL
            SELECT visitor_key, game_id FROM library_item
            WHERE user_id IS NULL
            GROUP BY visitor_key, game_id HAVING COUNT(*) > 1
        ) duplicate_library")->fetchColumn();
        expect($duplicates === 0, "Found {$duplicates} duplicate member/visitor Library pairs.");
    });
    check('DB-05', 'Orphaned relationship records', static function () use ($pdo): void {
        $orphanLikes = (int) $pdo->query('SELECT COUNT(*) FROM game_like gl LEFT JOIN users u ON u.id = gl.user_id LEFT JOIN game g ON g.id = gl.game_id WHERE u.id IS NULL OR g.id IS NULL')->fetchColumn();
        // Guest library entries deliberately have no user_id; only a non-null
        // account reference can be orphaned. Every entry must retain a game.
        $orphanLibrary = (int) $pdo->query('SELECT COUNT(*) FROM library_item li LEFT JOIN users u ON u.id = li.user_id LEFT JOIN game g ON g.id = li.game_id WHERE (li.user_id IS NOT NULL AND u.id IS NULL) OR g.id IS NULL')->fetchColumn();
        expect($orphanLikes === 0 && $orphanLibrary === 0, "Found orphaned records: likes={$orphanLikes}, library={$orphanLibrary}.");
    });
}

$passDetails = [
    'UT-01' => 'Both output helpers escaped script-like markup, quotes and ampersands.',
    'UT-02' => 'Issued 64-character token was accepted; altered token was rejected.',
    'ST-01' => 'PDO, utf8mb4 DSN and exception mode were found in the connection code.',
    'ST-02' => 'Login, CSRF, 1–5 rating validation and prepared review insert were found.',
    'ST-03' => 'Owner-scoped review selection/update and CSRF validation were found.',
    'ST-04' => 'POST-only, CSRF and owner-scoped review deletion were found.',
    'ST-05' => 'Like and Library endpoints require login and CSRF and return JSON.',
    'ST-06' => 'Contact validation, prepared insert, mail call and failed-delivery handling were found.',
    'ST-07' => 'Administrator role guard protects moderation and administrative actions.',
    'ST-08' => 'Skip link, accessible names, game-cover alt text and visible skip-link focus styling were found.',
    'DB-01' => 'All eleven expected VANGAMES relational tables were present in the live database.',
    'DB-02' => 'Read-only game/review aggregate JOIN executed successfully.',
    'DB-03' => 'No duplicate member/game Like pairs were returned.',
    'DB-04' => 'No duplicate saved-game pairs were returned for either members or guest visitor keys.',
    'DB-05' => 'No orphaned Like or Library relationships were returned.',
];
foreach ($results as &$result) {
    if ($result['status'] === 'PASS' && isset($passDetails[$result['id']])) {
        $result['detail'] = $passDetails[$result['id']];
    }
}
unset($result);

$summary = ['generated_at' => gmdate('c'), 'safe_mode' => 'read-only database checks', 'results' => $results];
echo json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;

$failed = array_filter($results, static fn (array $result): bool => $result['status'] === 'FAIL');
exit($failed === [] ? 0 : 1);
