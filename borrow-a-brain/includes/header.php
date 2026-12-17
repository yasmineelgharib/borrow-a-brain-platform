<?php
/**
 * Shared HTML5 Document Head & Responsive Glassmorphic Navbar
 */

declare(strict_types=1);

$authUser   = current_user();
$flash      = get_flash();
$activePage = $activePage ?? '';
$docTitle   = isset($pageTitle) && $pageTitle !== ''
    ? $pageTitle . ' | ' . APP_NAME
    : APP_NAME . ' — ' . APP_TAGLINE;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <meta name="base-url" content="<?= e(BASE_URL) ?>">
  <title><?= e($docTitle) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body>
  <div class="bg-orb bg-orb-1" aria-hidden="true"></div>
  <div class="bg-orb bg-orb-2" aria-hidden="true"></div>

  <header class="site-header">
    <div class="container nav-inner">
      <a href="<?= e(url('index.php')) ?>" class="brand-logo" aria-label="Borrow a Brain Home">
        <span class="brand-icon" aria-hidden="true">
          <svg viewBox="0 0 40 40" width="36" height="36" fill="none" xmlns="http://www.w3.org/2000/svg">
            <defs>
              <linearGradient id="brainGrad" x1="4" y1="4" x2="36" y2="36" gradientUnits="userSpaceOnUse">
                <stop offset="0%" stop-color="#38bdf8"/>
                <stop offset="55%" stop-color="#14b8a6"/>
                <stop offset="100%" stop-color="#ff6b4a"/>
              </linearGradient>
            </defs>
            <rect x="2" y="2" width="36" height="36" rx="10" fill="rgba(56,189,248,0.12)" stroke="url(#brainGrad)" stroke-width="1.6"/>
            <path d="M19 11.5C16.2 11.5 14 13.4 13.7 15.8C12.1 16.4 11 17.9 11 19.8C11 21.6 12 23.1 13.5 23.8C13.8 25.9 15.7 27.5 18 27.5H19V11.5Z" stroke="#38bdf8" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M21 11.5C23.8 11.5 26 13.4 26.3 15.8C27.9 16.4 29 17.9 29 19.8C29 21.6 28 23.1 26.5 23.8C26.2 25.9 24.3 27.5 22 27.5H21V11.5Z" stroke="#14b8a6" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="20" cy="18.5" r="2.6" fill="#ff6b4a"/>
            <path d="M20 7.5V9.5M14.5 9.2L15.7 10.6M25.5 9.2L24.3 10.6" stroke="#f59e0b" stroke-width="1.6" stroke-linecap="round"/>
          </svg>
        </span>
        <span class="brand-text">
          <strong>Borrow a Brain</strong>
          <small>NMU CS&amp;E</small>
        </span>
      </a>

      <button type="button" class="nav-toggle" id="nav-toggle" aria-label="Toggle navigation menu" aria-expanded="false">
        <span></span><span></span><span></span>
      </button>

      <nav class="nav-menu" id="nav-menu" aria-label="Main Navigation">
        <ul class="nav-links">
          <li><a href="<?= e(url('index.php')) ?>" class="<?= $activePage === 'home' ? 'active' : '' ?>">Home</a></li>
          <li><a href="<?= e(url('seniors.php')) ?>" class="<?= $activePage === 'seniors' ? 'active' : '' ?>">Seniors</a></li>
          <li><a href="<?= e(url('questions.php')) ?>" class="<?= $activePage === 'questions' ? 'active' : '' ?>">Q&amp;A Board</a></li>
          <li><a href="<?= e(url('leaderboard.php')) ?>" class="<?= $activePage === 'leaderboard' ? 'active' : '' ?>">Leaderboard</a></li>
          <?php if ($authUser): ?>
            <li><a href="<?= e(url('dashboard.php')) ?>" class="<?= $activePage === 'dashboard' ? 'active' : '' ?>">Dashboard</a></li>
            <li><a href="<?= e(url('mentorships.php')) ?>" class="<?= $activePage === 'mentorships' ? 'active' : '' ?>">Mentorships</a></li>
            <?php if ($authUser['role'] === 'admin'): ?>
              <li><a href="<?= e(url('admin.php')) ?>" class="nav-admin <?= $activePage === 'admin' ? 'active' : '' ?>">Admin</a></li>
            <?php endif; ?>
          <?php endif; ?>
        </ul>

        <div class="nav-actions">
          <?php if ($authUser): ?>
            <a href="<?= e(url('profile.php')) ?>" class="nav-user-pill <?= $activePage === 'profile' ? 'active' : '' ?>">
              <?= render_avatar($authUser, 'avatar-sm') ?>
              <span><?= e($authUser['name']) ?></span>
            </a>
            <form action="<?= e(url('logout.php')) ?>" method="POST" class="inline-form">
              <?= csrf_field() ?>
              <button type="submit" class="btn btn-ghost btn-sm">Logout</button>
            </form>
          <?php else: ?>
            <a href="<?= e(url('login.php')) ?>" class="btn btn-ghost btn-sm">Login</a>
            <a href="<?= e(url('register.php')) ?>" class="btn btn-primary btn-sm">Join Campus</a>
          <?php endif; ?>
        </div>
      </nav>
    </div>
  </header>

  <main class="main-content">
    <?php if ($flash): ?>
      <div class="container flash-wrap">
        <div class="alert alert-<?= e($flash['type']) ?>" role="alert">
          <span><?= e($flash['message']) ?></span>
          <button type="button" class="alert-close" aria-label="Dismiss message">&times;</button>
        </div>
      </div>
    <?php endif; ?>
