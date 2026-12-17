<?php
/**
 * General View & Utility Helpers
 * Handles XSS escaping, safe URL building, flash alerts, avatars, and formatting.
 */

declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    return BASE_URL . '/' . $clean;
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function get_flash(): ?array
{
    if (empty($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $letters = '';
    foreach ($parts as $part) {
        if ($part !== '') {
            $letters .= mb_strtoupper(mb_substr($part, 0, 1, 'UTF-8'), 'UTF-8');
        }
        if (mb_strlen($letters, 'UTF-8') >= 2) {
            break;
        }
    }
    return $letters !== '' ? $letters : 'BB';
}

function render_avatar(array $user, string $sizeClass = 'avatar-md'): string
{
    $name = (string)($user['name'] ?? 'Student');
    $path = (string)($user['avatar_path'] ?? '');

    if ($path !== '' && preg_match('#^uploads/avatars/[a-zA-Z0-9._-]+$#', $path)) {
        $fullDiskPath = APP_ROOT . '/' . $path;
        if (is_file($fullDiskPath)) {
            return '<span class="avatar ' . e($sizeClass) . '"><img src="' . e(url($path)) . '" alt="' . e($name) . '"></span>';
        }
    }

    $paletteIndex = ((int)($user['id'] ?? 1)) % 4;
    return '<span class="avatar avatar-initials palette-' . $paletteIndex . ' ' . e($sizeClass) . '" aria-label="' . e($name) . '">' . e(initials($name)) . '</span>';
}

function format_year(int $year): string
{
    return match ($year) {
        1 => '1st Year (Freshman)',
        2 => '2nd Year (Sophomore)',
        3 => '3rd Year (Senior)',
        4 => '4th Year (Senior)',
        default => 'Year ' . $year,
    };
}

function time_ago(string $datetime): string
{
    $timestamp = strtotime($datetime);
    if ($timestamp === false) {
        return $datetime;
    }
    $diff = time() - $timestamp;
    if ($diff < 60) {
        return 'Just now';
    }
    if ($diff < 3600) {
        return ((int)floor($diff / 60)) . 'm ago';
    }
    if ($diff < 86400) {
        return ((int)floor($diff / 3600)) . 'h ago';
    }
    if ($diff < 604800) {
        return ((int)floor($diff / 86400)) . 'd ago';
    }
    return date('M j, Y', $timestamp);
}

function render_stars(float $rating): string
{
    $rounded = round($rating * 2) / 2;
    $html = '<span class="stars-display" aria-label="' . e(number_format($rating, 1)) . ' out of 5 stars">';
    for ($i = 1; $i <= 5; $i++) {
        $filled = $rounded >= $i ? 'filled' : ($rounded >= ($i - 0.5) ? 'half' : '');
        $html .= '<span class="star ' . $filled . '">&#9733;</span>';
    }
    $html .= '</span>';
    return $html;
}

function is_top_helper_stats(int $helpfulVotes, float $avgRating, int $reviewCount): bool
{
    return $helpfulVotes >= 3 || ($reviewCount >= 1 && $avgRating >= 4.5);
}
