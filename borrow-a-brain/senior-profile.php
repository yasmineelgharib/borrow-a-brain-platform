<?php
/**
 * Senior Profile Detail Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$seniorId = (int)($_GET['id'] ?? 0);
if ($seniorId <= 0) {
    redirect('seniors.php');
}

$pdo = get_pdo();

$stmt = $pdo->prepare("
    SELECT
        u.id, u.name, u.email, u.role, u.academic_year, u.bio, u.avatar_path, u.is_verified, u.created_at,
        COALESCE(rev.avg_rating, 0) AS avg_rating,
        COALESCE(rev.review_count, 0) AS review_count,
        COALESCE(ans.total_votes, 0) AS helpful_votes,
        COALESCE(ans.answer_count, 0) AS answer_count
    FROM users u
    LEFT JOIN (
        SELECT senior_id, ROUND(AVG(rating), 1) AS avg_rating, COUNT(*) AS review_count
        FROM reviews GROUP BY senior_id
    ) rev ON rev.senior_id = u.id
    LEFT JOIN (
        SELECT user_id, SUM(helpful_votes) AS total_votes, COUNT(*) AS answer_count
        FROM answers GROUP BY user_id
    ) ans ON ans.user_id = u.id
    WHERE u.id = ? AND u.role = 'senior'
    LIMIT 1
");
$stmt->execute([$seniorId]);
$senior = $stmt->fetch();

if (!$senior) {
    set_flash('error', 'Senior profile not found.');
    redirect('seniors.php');
}

$expStmt = $pdo->prepare("
    SELECT e.id, e.grade_or_level, e.note, s.id AS subject_id, s.code, s.name, s.academic_year
    FROM expertise e
    JOIN subjects s ON s.id = e.subject_id
    WHERE e.user_id = ?
    ORDER BY s.academic_year ASC, s.code ASC
");
$expStmt->execute([$seniorId]);
$expertiseList = $expStmt->fetchAll();

$allSubjects = $pdo->query('SELECT id, code, name FROM subjects ORDER BY academic_year ASC, code ASC')->fetchAll();

$revStmt = $pdo->prepare("
    SELECT r.rating, r.comment, r.created_at,
           j.id AS junior_id, j.name AS junior_name, j.avatar_path AS junior_avatar,
           s.code AS subject_code, s.name AS subject_name
    FROM reviews r
    JOIN users j ON j.id = r.junior_id
    JOIN mentorship_requests mr ON mr.id = r.mentorship_request_id
    JOIN subjects s ON s.id = mr.subject_id
    WHERE r.senior_id = ?
    ORDER BY r.created_at DESC
");
$revStmt->execute([$seniorId]);
$reviews = $revStmt->fetchAll();

$authUser = current_user();
$isTop    = is_top_helper_stats((int)$senior['helpful_votes'], (float)$senior['avg_rating'], (int)$senior['review_count']);

$pageTitle  = $senior['name'];
$activePage = 'seniors';

require __DIR__ . '/includes/header.php';
?>

<section class="container">
  <div class="page-header">
    <a href="<?= e(url('seniors.php')) ?>" class="btn btn-ghost btn-sm">&larr; Back to Seniors</a>
  </div>

  <div class="glass-card" style="margin-bottom: 1.5rem;">
    <div class="card-header-flex" style="flex-wrap: wrap;">
      <div class="senior-meta" style="margin-bottom: 0;">
        <?= render_avatar($senior, 'avatar-xl') ?>
        <div>
          <h1 style="margin-bottom: 0.25rem; font-size: 1.8rem;"><?= e($senior['name']) ?></h1>
          <p style="margin-bottom: 0.55rem;"><?= e(format_year((int)$senior['academic_year'])) ?> &bull; NMU CS&amp;E</p>
          <div class="badge-row">
            <?php if ((int)$senior['is_verified'] === 1): ?>
              <span class="badge badge-verified">&#10003; Verified Senior</span>
            <?php endif; ?>
            <?php if ($isTop): ?>
              <span class="badge badge-top-helper">&#9733; Top Helper</span>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div>
        <?php if ($authUser && (int)$authUser['id'] !== $seniorId): ?>
          <button type="button" class="btn btn-primary" data-modal-open="mentorship-modal">
            Request Mentorship
          </button>
        <?php elseif (!$authUser): ?>
          <a href="<?= e(url('login.php')) ?>" class="btn btn-primary">Sign In to Request Mentorship</a>
        <?php else: ?>
          <a href="<?= e(url('profile.php#expertise')) ?>" class="btn btn-secondary">Edit My Expertise</a>
        <?php endif; ?>
      </div>
    </div>

    <p style="margin-top: 1.25rem; color: var(--text-primary);">
      <?= nl2br(e((string)($senior['bio'] ?? 'No bio added yet.'))) ?>
    </p>

    <div class="senior-stats-row">
      <span><?= render_stars((float)$senior['avg_rating']) ?> <strong><?= number_format((float)$senior['avg_rating'], 1) ?></strong> (<?= (int)$senior['review_count'] ?> reviews)</span>
      <span>&#9650; <strong><?= (int)$senior['helpful_votes'] ?></strong> helpful votes</span>
      <span><strong><?= (int)$senior['answer_count'] ?></strong> answers posted</span>
    </div>
  </div>

  <div class="grid-2">
    <div class="glass-card">
      <h2>Subjects They Help With</h2>
      <?php if (empty($expertiseList)): ?>
        <div class="empty-state">
          <p style="margin-bottom: 0;">This senior hasn&rsquo;t listed specific subjects yet, but you can still ask for general track advice.</p>
        </div>
      <?php else: ?>
        <div class="stack-sm">
          <?php foreach ($expertiseList as $exp): ?>
            <div style="padding: 0.9rem; border-radius: 12px; background: rgba(255,255,255,0.03); border: 1px solid var(--border-glass);">
              <div class="card-header-flex">
                <div>
                  <span class="badge badge-code"><?= e($exp['code']) ?></span>
                  <strong style="margin-left: 0.35rem;"><?= e($exp['name']) ?></strong>
                </div>
                <span class="badge badge-subject"><?= e($exp['grade_or_level']) ?></span>
              </div>
              <?php if (!empty($exp['note'])): ?>
                <p style="margin: 0.45rem 0 0; font-size: 0.88rem;"><?= e($exp['note']) ?></p>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="glass-card">
      <h2>Junior Student Reviews</h2>
      <?php if (empty($reviews)): ?>
        <div class="empty-state">
          <h3>No Reviews Yet</h3>
          <p style="margin-bottom: 0;">Complete a mentorship with <?= e($senior['name']) ?> to leave the first rating!</p>
        </div>
      <?php else: ?>
        <div class="stack-sm">
          <?php foreach ($reviews as $rev): ?>
            <div style="padding: 0.95rem; border-radius: 12px; background: rgba(255,255,255,0.03); border: 1px solid var(--border-glass);">
              <div class="card-header-flex" style="margin-bottom: 0.4rem;">
                <div style="display: flex; align-items: center; gap: 0.55rem;">
                  <?= render_avatar(['id' => $rev['junior_id'], 'name' => $rev['junior_name'], 'avatar_path' => $rev['junior_avatar']], 'avatar-sm') ?>
                  <div>
                    <strong><?= e($rev['junior_name']) ?></strong>
                    <span class="badge badge-code" style="margin-left: 0.35rem;"><?= e($rev['subject_code']) ?></span>
                  </div>
                </div>
                <small style="color: var(--text-muted);"><?= e(time_ago((string)$rev['created_at'])) ?></small>
              </div>
              <div style="margin-bottom: 0.35rem;"><?= render_stars((float)$rev['rating']) ?></div>
              <p style="margin-bottom: 0; font-size: 0.92rem; color: var(--text-primary);"><?= nl2br(e($rev['comment'])) ?></p>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php if ($authUser && (int)$authUser['id'] !== $seniorId): ?>
<div id="mentorship-modal" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="mentorship-modal-title">
  <div class="modal-box">
    <div class="modal-header">
      <h2 id="mentorship-modal-title" style="margin-bottom: 0;">Request Mentorship</h2>
      <button type="button" class="modal-close" data-modal-close aria-label="Close modal">&times;</button>
    </div>
    <p style="font-size: 0.92rem;">Send a mentorship request to <strong><?= e($senior['name']) ?></strong>.</p>

    <form action="<?= e(url('handlers/mentorship_handler.php')) ?>" method="POST" data-validate="true" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">
      <input type="hidden" name="senior_id" value="<?= $seniorId ?>">

      <div class="form-group">
        <label for="req-subject">Select Subject</label>
        <select id="req-subject" name="subject_id" class="form-control" required>
          <?php
            $subjectOptions = !empty($expertiseList) ? $expertiseList : $allSubjects;
            foreach ($subjectOptions as $opt):
              $optId = (int)($opt['subject_id'] ?? $opt['id']);
          ?>
            <option value="<?= $optId ?>"><?= e($opt['code'] . ' — ' . $opt['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label for="req-message">What do you need help with?</label>
        <textarea id="req-message" name="message" class="form-control" placeholder="Explain the topic or exam prep you need help with..." required minlength="8"></textarea>
        <span class="form-error" aria-live="polite"></span>
      </div>

      <div style="display: flex; gap: 0.75rem; justify-content: flex-end;">
        <button type="button" class="btn btn-ghost" data-modal-close>Cancel</button>
        <button type="submit" class="btn btn-primary">Send Request</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
