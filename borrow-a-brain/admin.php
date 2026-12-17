<?php
/**
 * Admin Management Panel
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$admin      = require_role('admin');
$pdo        = get_pdo();
$pageTitle  = 'Admin Panel';
$activePage = 'admin';

$users     = $pdo->query('SELECT id, name, email, role, academic_year, is_verified, created_at FROM users ORDER BY created_at DESC')->fetchAll();
$subjects  = $pdo->query('SELECT * FROM subjects ORDER BY academic_year ASC, semester ASC, code ASC')->fetchAll();
$questions = $pdo->query('SELECT q.id, q.title, q.status, q.created_at, u.name AS author_name, s.code AS subject_code FROM questions q JOIN users u ON u.id = q.user_id JOIN subjects s ON s.id = q.subject_id ORDER BY q.created_at DESC')->fetchAll();
$answers   = $pdo->query('SELECT a.id, a.body, a.helpful_votes, q.id AS question_id, q.title AS question_title, u.name AS author_name FROM answers a JOIN questions q ON q.id = a.question_id JOIN users u ON u.id = a.user_id ORDER BY a.created_at DESC')->fetchAll();
$reviews   = $pdo->query('SELECT r.id, r.rating, r.comment, r.created_at, j.name AS junior_name, s.name AS senior_name FROM reviews r JOIN users j ON j.id = r.junior_id JOIN users s ON s.id = r.senior_id ORDER BY r.created_at DESC')->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<section class="container">
  <div class="page-header">
    <div>
      <h1>Admin Control Center</h1>
      <p style="margin-bottom: 0;">Verify senior mentors, manage CS&amp;E subjects, and moderate platform content.</p>
    </div>
  </div>

  <div class="tabs-nav" data-tabs>
    <button type="button" class="tab-btn active" data-tab="users">Users (<?= count($users) ?>)</button>
    <button type="button" class="tab-btn" data-tab="subjects">Subjects (<?= count($subjects) ?>)</button>
    <button type="button" class="tab-btn" data-tab="moderation">Content Moderation</button>
  </div>

  <div id="users" class="tab-panel active">
    <div class="glass-card">
      <h2>Campus Users &amp; Senior Verification</h2>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Name</th>
              <th>Email</th>
              <th>Role</th>
              <th>Year</th>
              <th>Verified Senior</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($users as $u): ?>
              <tr>
                <td><strong><?= e($u['name']) ?></strong></td>
                <td><?= e($u['email']) ?></td>
                <td>
                  <?php if ((int)$u['id'] !== (int)$admin['id']): ?>
                    <form action="<?= e(url('handlers/admin_handler.php')) ?>" method="POST" style="display: flex; gap: 0.4rem; align-items: center;">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="update_role">
                      <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                      <select name="role" class="form-control" style="padding: 0.3rem 0.5rem; width: auto;">
                        <?php foreach (['junior', 'senior', 'admin'] as $r): ?>
                          <option value="<?= $r ?>" <?= $u['role'] === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
                        <?php endforeach; ?>
                      </select>
                      <button type="submit" class="btn btn-ghost btn-sm">Save</button>
                    </form>
                  <?php else: ?>
                    <span class="badge badge-top-helper">Admin (You)</span>
                  <?php endif; ?>
                </td>
                <td>Year <?= (int)$u['academic_year'] ?></td>
                <td>
                  <?php if ($u['role'] === 'senior'): ?>
                    <form action="<?= e(url('handlers/admin_handler.php')) ?>" method="POST" class="inline-form">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="toggle_verify">
                      <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                      <button type="submit" class="btn btn-sm <?= ((int)$u['is_verified'] === 1) ? 'btn-success' : 'btn-ghost' ?>">
                        <?= ((int)$u['is_verified'] === 1) ? '&#10003; Verified' : 'Verify' ?>
                      </button>
                    </form>
                  <?php else: ?>
                    <span style="color: var(--text-muted);">&mdash;</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if ((int)$u['id'] !== (int)$admin['id']): ?>
                    <form action="<?= e(url('handlers/admin_handler.php')) ?>" method="POST" class="inline-form">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="delete_user">
                      <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                      <button type="submit" class="btn btn-danger btn-sm" data-confirm="Delete user <?= e($u['name']) ?>?">Delete</button>
                    </form>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div id="subjects" class="tab-panel">
    <div class="grid-2">
      <div class="glass-card">
        <h2>Add New Subject</h2>
        <form action="<?= e(url('handlers/admin_handler.php')) ?>" method="POST" data-validate="true" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="add_subject">

          <div class="form-group">
            <label for="subj-name">Subject Name</label>
            <input type="text" id="subj-name" name="name" class="form-control" placeholder="e.g., Computer Networks" required>
            <span class="form-error" aria-live="polite"></span>
          </div>

          <div class="grid-3">
            <div class="form-group">
              <label for="subj-code">Code</label>
              <input type="text" id="subj-code" name="code" class="form-control" placeholder="CSE310" required>
              <span class="form-error" aria-live="polite"></span>
            </div>
            <div class="form-group">
              <label for="subj-year">Year</label>
              <select id="subj-year" name="academic_year" class="form-control">
                <option value="1">1st Year</option>
                <option value="2">2nd Year</option>
                <option value="3">3rd Year</option>
                <option value="4">4th Year</option>
              </select>
            </div>
            <div class="form-group">
              <label for="subj-sem">Semester</label>
              <select id="subj-sem" name="semester" class="form-control">
                <option value="1">Sem 1</option>
                <option value="2">Sem 2</option>
              </select>
            </div>
          </div>

          <button type="submit" class="btn btn-primary">Add Subject</button>
        </form>
      </div>

      <div class="glass-card">
        <h2>CS&amp;E Subjects List</h2>
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>Code</th>
                <th>Name</th>
                <th>Year/Sem</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($subjects as $s): ?>
                <tr>
                  <td><span class="badge badge-code"><?= e($s['code']) ?></span></td>
                  <td><?= e($s['name']) ?></td>
                  <td>Y<?= (int)$s['academic_year'] ?> / S<?= (int)$s['semester'] ?></td>
                  <td style="white-space: nowrap;">
                    <button type="button" class="btn btn-secondary btn-sm btn-edit-subject"
                      data-id="<?= (int)$s['id'] ?>"
                      data-name="<?= e($s['name']) ?>"
                      data-code="<?= e($s['code']) ?>"
                      data-year="<?= (int)$s['academic_year'] ?>"
                      data-semester="<?= (int)$s['semester'] ?>"
                    >Edit</button>
                    <form action="<?= e(url('handlers/admin_handler.php')) ?>" method="POST" class="inline-form">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="delete_subject">
                      <input type="hidden" name="subject_id" value="<?= (int)$s['id'] ?>">
                      <button type="submit" class="btn btn-danger btn-sm" data-confirm="Delete subject <?= e($s['code']) ?>?">Delete</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <div id="moderation" class="tab-panel">
    <div class="stack-md">
      <div class="glass-card">
        <h2>Questions Moderation</h2>
        <div class="table-wrap">
          <table class="data-table">
            <thead><tr><th>Subject</th><th>Title</th><th>Author</th><th>Action</th></tr></thead>
            <tbody>
              <?php foreach ($questions as $q): ?>
                <tr>
                  <td><span class="badge badge-code"><?= e($q['subject_code']) ?></span></td>
                  <td><a href="<?= e(url('question-detail.php?id=' . (int)$q['id'])) ?>"><?= e($q['title']) ?></a></td>
                  <td><?= e($q['author_name']) ?></td>
                  <td>
                    <form action="<?= e(url('handlers/admin_handler.php')) ?>" method="POST" class="inline-form">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="delete_question">
                      <input type="hidden" name="question_id" value="<?= (int)$q['id'] ?>">
                      <button type="submit" class="btn btn-danger btn-sm" data-confirm="Remove this question?">Remove</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="glass-card">
        <h2>Answers Moderation</h2>
        <div class="table-wrap">
          <table class="data-table">
            <thead><tr><th>Question</th><th>Answer Excerpt</th><th>Author</th><th>Action</th></tr></thead>
            <tbody>
              <?php foreach ($answers as $a): ?>
                <tr>
                  <td><a href="<?= e(url('question-detail.php?id=' . (int)$a['question_id'])) ?>"><?= e(mb_strimwidth($a['question_title'], 0, 45, '...')) ?></a></td>
                  <td><?= e(mb_strimwidth($a['body'], 0, 75, '...')) ?></td>
                  <td><?= e($a['author_name']) ?></td>
                  <td>
                    <form action="<?= e(url('handlers/admin_handler.php')) ?>" method="POST" class="inline-form">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="delete_answer">
                      <input type="hidden" name="answer_id" value="<?= (int)$a['id'] ?>">
                      <button type="submit" class="btn btn-danger btn-sm" data-confirm="Remove this answer?">Remove</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="glass-card">
        <h2>Reviews Moderation</h2>
        <div class="table-wrap">
          <table class="data-table">
            <thead><tr><th>Junior &rarr; Senior</th><th>Rating</th><th>Comment</th><th>Action</th></tr></thead>
            <tbody>
              <?php foreach ($reviews as $r): ?>
                <tr>
                  <td><?= e($r['junior_name']) ?> &rarr; <strong><?= e($r['senior_name']) ?></strong></td>
                  <td><?= (int)$r['rating'] ?>/5</td>
                  <td><?= e(mb_strimwidth($r['comment'], 0, 80, '...')) ?></td>
                  <td>
                    <form action="<?= e(url('handlers/admin_handler.php')) ?>" method="POST" class="inline-form">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="delete_review">
                      <input type="hidden" name="review_id" value="<?= (int)$r['id'] ?>">
                      <button type="submit" class="btn btn-danger btn-sm" data-confirm="Remove this review?">Remove</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</section>

<div id="edit-subject-modal" class="modal-overlay" role="dialog" aria-modal="true">
  <div class="modal-box">
    <div class="modal-header">
      <h2 style="margin-bottom: 0;">Edit Subject</h2>
      <button type="button" class="modal-close" data-modal-close>&times;</button>
    </div>
    <form action="<?= e(url('handlers/admin_handler.php')) ?>" method="POST" data-validate="true" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update_subject">
      <input type="hidden" name="subject_id" id="edit-subj-id" value="">

      <div class="form-group">
        <label for="edit-subj-name">Subject Name</label>
        <input type="text" id="edit-subj-name" name="name" class="form-control" required>
        <span class="form-error" aria-live="polite"></span>
      </div>

      <div class="grid-3">
        <div class="form-group">
          <label for="edit-subj-code">Code</label>
          <input type="text" id="edit-subj-code" name="code" class="form-control" required>
          <span class="form-error" aria-live="polite"></span>
        </div>
        <div class="form-group">
          <label for="edit-subj-year">Year</label>
          <select id="edit-subj-year" name="academic_year" class="form-control">
            <option value="1">1st Year</option>
            <option value="2">2nd Year</option>
            <option value="3">3rd Year</option>
            <option value="4">4th Year</option>
          </select>
        </div>
        <div class="form-group">
          <label for="edit-subj-sem">Semester</label>
          <select id="edit-subj-sem" name="semester" class="form-control">
            <option value="1">Sem 1</option>
            <option value="2">Sem 2</option>
          </select>
        </div>
      </div>

      <div style="display: flex; gap: 0.75rem; justify-content: flex-end;">
        <button type="button" class="btn btn-ghost" data-modal-close>Cancel</button>
        <button type="submit" class="btn btn-primary">Save Subject</button>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
