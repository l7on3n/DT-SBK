<?php
declare(strict_types=1);

require_once __DIR__ . '/connection.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function escapeHtml(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function requireLogin(): void
{
    if (!isset($_SESSION['account_id'])) {
        header('Location: login.php');
        exit;
    }
}

function requireAdmin(): void
{
    requireLogin();
    if ($_SESSION['role'] !== 'Admin') {
        http_response_code(403);
        exit('You do not have permission to access this page.');
    }
}

function csrfToken(): string
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(): void
{
    $submitted = $_POST['csrf_token'] ?? '';
    if (!is_string($submitted) || !hash_equals(csrfToken(), $submitted)) {
        http_response_code(403);
        exit('Invalid form token. Reload the page and try again.');
    }
}
