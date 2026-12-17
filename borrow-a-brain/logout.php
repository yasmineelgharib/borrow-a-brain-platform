<?php
/**
 * Logout Endpoint
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
    redirect('index.php');
}

logout_user();

session_start();
set_flash('info', 'You have signed out safely.');
redirect('login.php');
