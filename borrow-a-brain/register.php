<?php
/**
 * Registration Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$pageTitle  = 'Create Account';
$activePage = 'register';

require __DIR__ . '/includes/header.php';
?>

<section class="container">
  <div class="glass-card form-card">
    <h1>Join Borrow a Brain</h1>
    <p>Connect with NMU CS&amp;E peers. Choose whether you want guidance as a Junior or want to mentor as a Senior.</p>

    <form action="<?= e(url('handlers/auth_handler.php')) ?>" method="POST" id="register-form" data-validate="true" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="register">

      <div class="form-group">
        <label for="reg-name">Full Name</label>
        <input type="text" id="reg-name" name="name" class="form-control" placeholder="e.g., Yasmine El-Gharib" required minlength="2" maxlength="100">
        <span class="form-error" aria-live="polite"></span>
      </div>

      <div class="form-group">
        <label for="reg-email">University Email</label>
        <input type="email" id="reg-email" name="email" class="form-control" placeholder="student@nmu.edu.eg" required maxlength="150">
        <span class="form-error" aria-live="polite"></span>
      </div>

      <div class="grid-2">
        <div class="form-group">
          <label for="reg-role">Campus Role</label>
          <select id="reg-role" name="role" class="form-control" required>
            <option value="junior">Junior Student (Ask &amp; Learn)</option>
            <option value="senior">Senior Mentor (Guide &amp; Answer)</option>
          </select>
        </div>

        <div class="form-group">
          <label for="reg-year">Academic Year</label>
          <select id="reg-year" name="academic_year" class="form-control" required>
            <option value="1">1st Year (Freshman)</option>
            <option value="2">2nd Year (Sophomore)</option>
            <option value="3">3rd Year (Senior)</option>
            <option value="4">4th Year (Senior)</option>
          </select>
        </div>
      </div>

      <div class="form-group">
        <label for="reg-bio">Short Bio (Optional)</label>
        <textarea id="reg-bio" name="bio" class="form-control" rows="3" maxlength="600" placeholder="Share your track interests, favorite subjects, or what you want help with..."></textarea>
      </div>

      <div class="grid-2">
        <div class="form-group">
          <label for="reg-password">Password</label>
          <input type="password" id="reg-password" name="password" class="form-control" placeholder="Min 8 characters" required minlength="8">
          <span class="form-error" aria-live="polite"></span>
        </div>

        <div class="form-group">
          <label for="reg-confirm">Confirm Password</label>
          <input type="password" id="reg-confirm" name="confirm_password" class="form-control" placeholder="Repeat password" required minlength="8" data-match="#reg-password">
          <span class="form-error" aria-live="polite"></span>
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-block">Create Campus Account</button>
    </form>

    <p style="margin-top: 1.2rem; text-align: center; font-size: 0.92rem;">
      Already registered? <a href="<?= e(url('login.php')) ?>">Sign in here</a>
    </p>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
