<?php
declare(strict_types=1);

function startVisitorSession(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
    if (!isset($_SESSION['visitor_key'])) { $_SESSION['visitor_key'] = bin2hex(random_bytes(16)); }
}

function visitorKey(): string { startVisitorSession(); return (string) $_SESSION['visitor_key']; }

function h(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
