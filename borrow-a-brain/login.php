<?php
/**
 * Login Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$pageTitle  = 'Sign In';
$activePage = 'login';

require __DIR__ . '/includes/header.php';
?>

<section class="container">
  <div class="glass-card form-card">
    <h1>Welcome Back</h1>
    <p>Sign in with your New Mansoura University email to ask questions, mentor juniors, or manage requests.</p>

    <form action="<?= e(url('handlers/auth_handler.php')) ?>" method="POST" data-validate="true" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="login">

      <div class="form-group">
        <label for="login-email">University Email</label>
        <input
          type="email"
          id="login-email"
          name="email"
          class="form-control"
          placeholder="name@nmu.edu.eg"
          required
          autocomplete="email"
        >
        <span class="form-error" aria-live="polite"></span>
      </div>

      <div class="form-group">
        <label for="login-password">Password</label>
        <input
          type="password"
          id="login-password"
          name="password"
          class="form-control"
          placeholder="Enter your password"
          required
          minlength="8"
          autocomplete="current-password"
        >
        <span class="form-error" aria-live="polite"></span>
      </div>

      <button type="submit" class="btn btn-primary btn-block">Sign In</button>
    </form>

    <p style="margin-top: 1.25rem; text-align: center; font-size: 0.92rem;">
      New to Borrow a Brain? <a href="<?= e(url('register.php')) ?>">Create a campus account</a>
    </p>

    <div style="margin-top: 1.35rem; padding: 0.95rem; border-radius: 12px; background: rgba(56,189,248,0.08); border: 1px solid rgba(56,189,248,0.22); font-size: 0.84rem;">
      <strong style="display: block; color: var(--electric-blue); margin-bottom: 0.35rem;">Seeded Demo Accounts (XAMPP Testing)</strong>
      <div>Junior: <code>salma.junior@nmu.edu.eg</code> / <code>Junior@123</code></div>
      <div>Senior: <code>youssef.senior@nmu.edu.eg</code> / <code>Senior@123</code></div>
      <div>Admin: <code>admin@nmu.edu.eg</code> / <code>Admin@123</code></div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
