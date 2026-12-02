<?php
declare(strict_types=1);

function totalJokes(PDO $pdo): int
{
    $query = $pdo->prepare('SELECT COUNT(*) FROM joke');
    $query->execute();
    return (int) $query->fetchColumn();
}

function totalReviews(PDO $pdo): int
{
    return (int) $pdo->query('SELECT COUNT(*) FROM review WHERE is_hidden = 0')->fetchColumn();
}

function escapeHtml(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
