<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli' || $argc !== 2) { exit("Usage: php reset_password.php <username>\n"); }
require __DIR__ . '/includes/DatabaseConnection.php';
$username = trim($argv[1]);
if (function_exists('readline')) {
    $password = readline('New password (minimum 12 characters): ');
} else {
    fwrite(STDOUT, 'New password (minimum 12 characters): ');
    $password = fgets(STDIN);
    if ($password === false) {
        exit("Unable to read password.\n");
    }
    $password = rtrim($password, "\r\n");
}
if (strlen($password) < 12) { exit("Password must be at least 12 characters.\n"); }
$stmt = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE username = :username');
$stmt->execute([':hash' => password_hash($password, PASSWORD_DEFAULT), ':username' => $username]);
echo $stmt->rowCount() === 1 ? "Password reset.\n" : "Account not found.\n";
