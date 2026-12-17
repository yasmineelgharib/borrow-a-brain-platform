<?php
/**
 * Authentication Form Handler
 * Processes registration (Junior or Senior) and login with password_hash / password_verify.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('login.php');
}

$action = (string)($_POST['action'] ?? '');

if ($action === 'register') {
    require_csrf('register.php');

    $name     = trim((string)($_POST['name'] ?? ''));
    $email    = strtolower(trim((string)($_POST['email'] ?? '')));
    $role     = (string)($_POST['role'] ?? 'junior');
    $year     = (int)($_POST['academic_year'] ?? 1);
    $bio      = trim((string)($_POST['bio'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['confirm_password'] ?? '');

    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        set_flash('error', 'Full name must be between 2 and 100 characters.');
        redirect('register.php');
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
        set_flash('error', 'Please enter a valid university email address.');
        redirect('register.php');
    }

    if (!in_array($role, ['junior', 'senior'], true)) {
        set_flash('error', 'Please choose either Junior or Senior role.');
        redirect('register.php');
    }

    if ($role === 'junior' && ($year < 1 || $year > 2)) {
        $year = 1;
    }
    if ($role === 'senior' && ($year < 3 || $year > 4)) {
        $year = 3;
    }

    if (mb_strlen($password) < 8) {
        set_flash('error', 'Password must be at least 8 characters long.');
        redirect('register.php');
    }

    if ($password !== $confirm) {
        set_flash('error', 'Password confirmation does not match.');
        redirect('register.php');
    }

    if (mb_strlen($bio) > 600) {
        set_flash('error', 'Bio cannot exceed 600 characters.');
        redirect('register.php');
    }

    $pdo = get_pdo();

    $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $check->execute([$email]);
    if ($check->fetch()) {
        set_flash('error', 'An account with this email already exists.');
        redirect('register.php');
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);

    $insert = $pdo->prepare(
        'INSERT INTO users (name, email, password_hash, role, academic_year, bio)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $insert->execute([$name, $email, $hash, $role, $year, $bio !== '' ? $bio : null]);

    $newUserId = (int)$pdo->lastInsertId();
    login_user([
        'id'   => $newUserId,
        'role' => $role,
    ]);

    set_flash('success', 'Welcome to Borrow a Brain, ' . $name . '! Your campus account is ready.');
    redirect('dashboard.php');
}

if ($action === 'login') {
    require_csrf('login.php');

    $email    = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        set_flash('error', 'Please enter both your email and password.');
        redirect('login.php');
    }

    $pdo = get_pdo();
    $stmt = $pdo->prepare('SELECT id, name, password_hash, role FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        set_flash('error', 'Invalid email or password.');
        redirect('login.php');
    }

    login_user($user);

    set_flash('success', 'Welcome back, ' . $user['name'] . '!');
    if ($user['role'] === 'admin') {
        redirect('admin.php');
    }
    redirect('dashboard.php');
}

set_flash('error', 'Unknown authentication action.');
redirect('login.php');
