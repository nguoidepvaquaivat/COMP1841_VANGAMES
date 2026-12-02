<?php
declare(strict_types=1);
function authStart(): void { if(session_status()!==PHP_SESSION_ACTIVE){session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax']);session_start();} }
function currentUser(): ?array { authStart(); return $_SESSION['user']??null; }
function requireLogin(): array { $user=currentUser(); if($user===null){header('Location: login.php?required=1',true,303);exit;} return $user; }
function requireAdmin(): array { $user=requireLogin(); if($user['role']!=='admin'){http_response_code(403);exit('Admin access required.');} return $user; }
function loginUser(array $user): void { authStart();session_regenerate_id(true);$_SESSION['user']=['id'=>(int)$user['id'],'username'=>$user['username'],'email'=>$user['email'],'role'=>$user['role']]; }
function logoutUser(): void { authStart();$_SESSION=[];session_destroy(); }

function csrfToken(): string
{
    authStart();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_token'];
}

function isValidCsrfToken(?string $token): bool
{
    authStart();
    $expected = $_SESSION['csrf_token'] ?? null;
    return is_string($expected) && is_string($token) && hash_equals($expected, $token);
}

function requireCsrfToken(): void
{
    if (!isValidCsrfToken($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Invalid or expired form token. Please go back and try again.');
    }
}

function denyAccess(string $message = 'You do not have permission to do that.'): never
{
    http_response_code(403);
    exit($message);
}

function reviewerIdForUser(PDO $pdo, array $user): int
{
    if (empty($user['email'])) {
        $account = $pdo->prepare('SELECT username, email FROM users WHERE id = :id');
        $account->execute([':id' => $user['id']]);
        $storedUser = $account->fetch();
        if ($storedUser === false) {
            denyAccess('Your account could not be found.');
        }
        $user['username'] = $storedUser['username'];
        $user['email'] = $storedUser['email'];
    }
    $find = $pdo->prepare('SELECT id FROM reviewer WHERE email = :email LIMIT 1');
    $find->execute([':email' => $user['email'] ?? '']);
    $reviewerId = $find->fetchColumn();
    if ($reviewerId !== false) {
        return (int) $reviewerId;
    }

    $create = $pdo->prepare('INSERT INTO reviewer (display_name, email) VALUES (:name, :email)');
    $create->execute([':name' => $user['username'], ':email' => $user['email']]);
    return (int) $pdo->lastInsertId();
}
