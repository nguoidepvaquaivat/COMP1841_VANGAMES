<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("This script can only run in Terminal.\n");
}

if ($argc !== 3) {
    exit("Usage: php create_admin.php <username> <email>\n");
}

$username = trim($argv[1]);
$email = trim($argv[2]);
if ($username === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    exit("Provide a valid username and email.\n");
}

if (function_exists('readline')) {
    $password = readline('Admin password (minimum 12 characters): ');
} else {
    fwrite(STDOUT, 'Admin password (minimum 12 characters): ');
    $password = fgets(STDIN);
    $password = $password === false ? '' : rtrim($password, "\r\n");
}
if (strlen($password) < 12) {
    exit("Password must be at least 12 characters.\n");
}

require __DIR__ . '/includes/DatabaseConnection.php';
$check = $pdo->prepare('SELECT id FROM users WHERE username = :username OR email = :email');
$check->execute([':username' => $username, ':email' => $email]);
if ($check->fetch() !== false) {
    exit("An account with that username or email already exists. No role was changed.\n");
}

$insert = $pdo->prepare('INSERT INTO users (username, email, password_hash, role) VALUES (:username, :email, :password_hash, "admin")');
$insert->execute([':username' => $username, ':email' => $email, ':password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
echo "Admin account created. Sign in through login.php.\n";
