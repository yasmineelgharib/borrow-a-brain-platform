<?php
/**
 * User Profile, Avatar Upload, Password Update & Senior Subject Expertise CRUD
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$user       = require_login();
$pdo        = get_pdo();
$uid        = (int)$user['id'];
$pageTitle  = 'My Profile';
$activePage = 'profile';

$allSubjects = $pdo->query('SELECT id, code, name, academic_year FROM subjects ORDER BY academic_year ASC, code ASC')->fetchAll();

$expertise = [];
if (in_array($user['role'], ['senior', 'admin'], true)) {
    $expStmt = $pdo->prepare("
        SELECT e.id, e.grade_or_level, e.note, s.id AS subject_id, s.code, s.name
        FROM expertise e
        JOIN subjects s ON s.id = e.subject_id
        WHERE e.user_id = ?
        ORDER BY s.academic_year ASC, s.code ASC
    ");
    $expStmt->execute([$uid]);
    $expertise = $expStmt->fetchAll();
}

require __DIR__ . '/includes/header.php';
?>

<section class="container">
  <div class="page-header">
    <div style="display: flex; align-items: center; gap: 1rem;">
      <?= render_avatar($user, 'avatar-lg') ?>
      <div>
        <h1 style="margin-bottom: 0.2rem;"><?= e($user['name']) ?></h1>
        <p style="margin-bottom: 0;">
          <?= e($user['email']) ?> &bull; <?= e(ucfirst($user['role'])) ?> &bull; <?= e(format_year((int)$user['academic_year'])) ?>
        </p>
      </div>
    </div>
  </div>

  <div class="tabs-nav" data-tabs>
    <button type="button" class="tab-btn active" data-tab="profile-info">Profile &amp; Avatar</button>
    <?php if (in_array($user['role'], ['senior', 'admin'], true)): ?>
      <button type="button" class="tab-btn" data-tab="expertise">My Subject Expertise (<?= count($expertise) ?>)</button>
    <?php endif; ?>
    <button type="button" class="tab-btn" data-tab="security">Change Password</button>
  </div>

  <div id="profile-info" class="tab-panel active">
    <div class="glass-card" style="max-width: 680px;">
      <h2>Update Campus Profile</h2>
      <form action="<?= e(url('handlers/profile_handler.php')) ?>" method="POST" enctype="multipart/form-data" data-validate="true" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update_profile">

        <div class="grid-2">
          <div class="form-group">
            <label for="prof-name">Full Name</label>
            <input type="text" id="prof-name" name="name" class="form-control" value="<?= e($user['name']) ?>" required minlength="2" maxlength="100">
            <span class="form-error" aria-live="polite"></span>
          </div>

          <div class="form-group">
            <label for="prof-year">Academic Year</label>
            <select id="prof-year" name="academic_year" class="form-control" required>
              <?php for ($y = 1; $y <= 4; $y++): ?>
                <option value="<?= $y ?>" <?= ((int)$user['academic_year'] === $y) ? 'selected' : '' ?>>
                  <?= e(format_year($y)) ?>
                </option>
              <?php endfor; ?>
            </select>
          </div>
        </div>

        <div class="form-group">
          <label for="prof-bio">Bio</label>
          <textarea id="prof-bio" name="bio" class="form-control" maxlength="1000"><?= e((string)($user['bio'] ?? '')) ?></textarea>
        </div>

        <div class="form-group">
          <label for="prof-avatar">Profile Picture (Optional, JPG/PNG/WebP &le; 2 MB)</label>
          <input type="file" id="prof-avatar" name="avatar" class="form-control" accept="image/jpeg,image/png,image/webp">
          <?php if (!empty($user['avatar_path'])): ?>
            <label style="display: inline-flex; align-items: center; gap: 0.4rem; margin-top: 0.6rem; font-weight: 500; cursor: pointer;">
              <input type="checkbox" name="remove_avatar" value="1"> Remove current picture (use initials avatar)
            </label>
          <?php endif; ?>
        </div>

        <button type="submit" class="btn btn-primary">Save Profile</button>
      </form>
    </div>
  </div>

  <?php if (in_array($user['role'], ['senior', 'admin'], true)): ?>
  <div id="expertise" class="tab-panel">
    <div class="grid-2">
      <div class="glass-card">
        <h2>Add Subject Expertise</h2>
        <form action="<?= e(url('handlers/expertise_handler.php')) ?>" method="POST" data-validate="true" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="add">

          <div class="form-group">
            <label for="exp-subject">Subject</label>
            <select id="exp-subject" name="subject_id" class="form-control" required>
              <?php foreach ($allSubjects as $sub): ?>
                <option value="<?= (int)$sub['id'] ?>"><?= e($sub['code'] . ' — ' . $sub['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="exp-grade">Grade or Proficiency Level</label>
            <input type="text" id="exp-grade" name="grade_or_level" class="form-control" placeholder="e.g., A+ (97%) or Lab Mentor" required maxlength="60">
            <span class="form-error" aria-live="polite"></span>
          </div>

          <div class="form-group">
            <label for="exp-note">How You Can Help (Optional)</label>
            <input type="text" id="exp-note" name="note" class="form-control" placeholder="e.g., Trees, DP, and past exam sheets" maxlength="255">
          </div>

          <button type="submit" class="btn btn-primary">Add Expertise</button>
        </form>
      </div>

      <div class="glass-card">
        <h2>Listed Expertise</h2>
        <?php if (empty($expertise)): ?>
          <div class="empty-state">
            <p style="margin-bottom: 0;">No subjects added yet. Add your strongest courses so juniors can request your mentorship.</p>
          </div>
        <?php else: ?>
          <div class="stack-sm">
            <?php foreach ($expertise as $exp): ?>
              <div style="padding: 0.9rem; border-radius: 12px; background: rgba(255,255,255,0.03); border: 1px solid var(--border-glass);">
                <div class="card-header-flex">
                  <div>
                    <span class="badge badge-code"><?= e($exp['code']) ?></span>
                    <strong><?= e($exp['name']) ?></strong>
                    <div style="margin-top: 0.25rem; font-size: 0.86rem; color: var(--teal);"><?= e($exp['grade_or_level']) ?></div>
                    <?php if (!empty($exp['note'])): ?>
                      <p style="margin: 0.25rem 0 0; font-size: 0.86rem;"><?= e($exp['note']) ?></p>
                    <?php endif; ?>
                  </div>
                  <div style="display: flex; gap: 0.4rem;">
                    <button type="button" class="btn btn-secondary btn-sm btn-edit-expertise"
                      data-id="<?= (int)$exp['id'] ?>"
                      data-subject="<?= e($exp['code'] . ' — ' . $exp['name']) ?>"
                      data-grade="<?= e($exp['grade_or_level']) ?>"
                      data-note="<?= e((string)($exp['note'] ?? '')) ?>"
                    >Edit</button>
                    <form action="<?= e(url('handlers/expertise_handler.php')) ?>" method="POST" class="inline-form">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="expertise_id" value="<?= (int)$exp['id'] ?>">
                      <button type="submit" class="btn btn-danger btn-sm" data-confirm="Remove this subject from your expertise?">Remove</button>
                    </form>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <div id="security" class="tab-panel">
    <div class="glass-card" style="max-width: 520px;">
      <h2>Change Password</h2>
      <form action="<?= e(url('handlers/profile_handler.php')) ?>" method="POST" data-validate="true" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="change_password">

        <div class="form-group">
          <label for="cur-pass">Current Password</label>
          <input type="password" id="cur-pass" name="current_password" class="form-control" required>
          <span class="form-error" aria-live="polite"></span>
        </div>

        <div class="form-group">
          <label for="new-pass">New Password</label>
          <input type="password" id="new-pass" name="new_password" class="form-control" required minlength="8">
          <span class="form-error" aria-live="polite"></span>
        </div>

        <div class="form-group">
          <label for="conf-pass">Confirm New Password</label>
          <input type="password" id="conf-pass" name="confirm_password" class="form-control" required minlength="8" data-match="#new-pass">
          <span class="form-error" aria-live="polite"></span>
        </div>

        <button type="submit" class="btn btn-primary">Update Password</button>
      </form>
    </div>
  </div>
</section>

<?php if (in_array($user['role'], ['senior', 'admin'], true)): ?>
<div id="edit-expertise-modal" class="modal-overlay" role="dialog" aria-modal="true">
  <div class="modal-box">
    <div class="modal-header">
      <h2 style="margin-bottom: 0;">Edit Subject Expertise</h2>
      <button type="button" class="modal-close" data-modal-close>&times;</button>
    </div>
    <p id="edit-exp-subject-label" style="color: var(--electric-blue); font-weight: 600;"></p>
    <form action="<?= e(url('handlers/expertise_handler.php')) ?>" method="POST" data-validate="true" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="expertise_id" id="edit-exp-id" value="">

      <div class="form-group">
        <label for="edit-exp-grade">Grade or Proficiency Level</label>
        <input type="text" id="edit-exp-grade" name="grade_or_level" class="form-control" required maxlength="60">
        <span class="form-error" aria-live="polite"></span>
      </div>

      <div class="form-group">
        <label for="edit-exp-note">Note</label>
        <input type="text" id="edit-exp-note" name="note" class="form-control" maxlength="255">
      </div>

      <div style="display: flex; gap: 0.75rem; justify-content: flex-end;">
        <button type="button" class="btn btn-ghost" data-modal-close>Cancel</button>
        <button type="submit" class="btn btn-primary">Save Changes</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
