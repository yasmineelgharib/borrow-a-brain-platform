<?php
/**
 * CSRF Protection Utilities
 * Generates per-session cryptographic tokens and validates form/AJAX submissions.
 */

declare(strict_types=1);

function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string)$_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    $sessionToken = (string)($_SESSION['_csrf_token'] ?? '');
    if ($sessionToken === '') {
        return false;
    }

    $submitted = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($submitted) || $submitted === '') {
        return false;
    }

    return hash_equals($sessionToken, $submitted);
}

function require_csrf(string $fallbackRedirect = 'index.php'): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
        set_flash('error', 'Security verification failed (CSRF). Please refresh and try again.');
        redirect($fallbackRedirect);
    }
}
