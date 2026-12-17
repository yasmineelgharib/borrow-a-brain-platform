<?php
/**
 * Seniors Directory Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pdo        = get_pdo();
$pageTitle  = 'Senior Mentors';
$activePage = 'seniors';

$subjects = $pdo->query('SELECT id, code, name, academic_year FROM subjects ORDER BY academic_year ASC, code ASC')->fetchAll();

$seniors = $pdo->query("
    SELECT
        u.id, u.name, u.academic_year, u.bio, u.avatar_path, u.is_verified,
        COALESCE(rev.avg_rating, 0) AS avg_rating,
        COALESCE(rev.review_count, 0) AS review_count,
        COALESCE(ans.total_votes, 0) AS helpful_votes
    FROM users u
    LEFT JOIN (
        SELECT senior_id, ROUND(AVG(rating), 1) AS avg_rating, COUNT(*) AS review_count
        FROM reviews GROUP BY senior_id
    ) rev ON rev.senior_id = u.id
    LEFT JOIN (
        SELECT user_id, SUM(helpful_votes) AS total_votes
        FROM answers GROUP BY user_id
    ) ans ON ans.user_id = u.id
    WHERE u.role = 'senior'
    ORDER BY u.is_verified DESC, helpful_votes DESC, avg_rating DESC, u.name ASC
")->fetchAll();

$subStmt = $pdo->prepare(
    'SELECT s.id, s.code, s.name, e.grade_or_level
     FROM expertise e
     JOIN subjects s ON s.id = e.subject_id
     WHERE e.user_id = ?
     ORDER BY s.academic_year ASC, s.code ASC'
);

require __DIR__ . '/includes/header.php';
?>

<section class="container">
  <div class="page-header">
    <div>
      <h1>Find a Senior Mentor</h1>
      <p style="margin-bottom: 0;">Search NMU 3rd &amp; 4th-year mentors by course, track, or rating.</p>
    </div>
    <a href="<?= e(url('leaderboard.php')) ?>" class="btn btn-secondary btn-sm">View Leaderboard</a>
  </div>

  <form id="senior-filter-form" class="glass-card filter-bar" onsubmit="return false;">
    <div class="form-group" style="margin-bottom: 0;">
      <label for="senior-q">Search by Name, Topic, or Course</label>
      <input type="search" id="senior-q" class="form-control" placeholder="e.g., Data Structures, AI, Youssef...">
    </div>

    <div class="form-group" style="margin-bottom: 0;">
      <label for="senior-subject">Subject</label>
      <select id="senior-subject" class="form-control">
        <option value="0">All Subjects</option>
        <?php foreach ($subjects as $sub): ?>
          <option value="<?= (int)$sub['id'] ?>"><?= e($sub['code'] . ' — ' . $sub['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-group" style="margin-bottom: 0;">
      <label for="senior-rating">Minimum Rating</label>
      <select id="senior-rating" class="form-control">
        <option value="0">Any Rating</option>
        <option value="4">4.0+ Stars</option>
        <option value="4.5">4.5+ Stars</option>
        <option value="5">5.0 Stars</option>
      </select>
    </div>

    <button type="button" id="senior-reset-btn" class="btn btn-ghost">Reset</button>
  </form>

  <div id="seniors-grid" class="grid-3">
    <?php if (empty($seniors)): ?>
      <div class="empty-state" style="grid-column: 1 / -1;">
        <h3>No Seniors Found</h3>
        <p>Try clearing your search filters or register as a senior mentor!</p>
      </div>
    <?php else: ?>
      <?php foreach ($seniors as $sen): ?>
        <?php
          $subStmt->execute([(int)$sen['id']]);
          $senSubjects = $subStmt->fetchAll();
          $isTop = is_top_helper_stats((int)$sen['helpful_votes'], (float)$sen['avg_rating'], (int)$sen['review_count']);
        ?>
        <article class="glass-card hover-glow">
          <div class="senior-meta">
            <?= render_avatar($sen, 'avatar-md') ?>
            <div>
              <h3 style="margin-bottom: 0.15rem; font-size: 1.08rem;">
                <a href="<?= e(url('senior-profile.php?id=' . (int)$sen['id'])) ?>"><?= e($sen['name']) ?></a>
              </h3>
              <small style="color: var(--text-secondary);"><?= e(format_year((int)$sen['academic_year'])) ?></small>
            </div>
          </div>

          <div class="badge-row" style="margin-bottom: 0.75rem;">
            <?php if ((int)$sen['is_verified'] === 1): ?>
              <span class="badge badge-verified">&#10003; Verified Senior</span>
            <?php endif; ?>
            <?php if ($isTop): ?>
              <span class="badge badge-top-helper">&#9733; Top Helper</span>
            <?php endif; ?>
          </div>

          <p style="font-size: 0.9rem; margin-bottom: 0.85rem;">
            <?= e(mb_strimwidth((string)($sen['bio'] ?? 'Ready to help NMU juniors succeed!'), 0, 115, '...')) ?>
          </p>

          <div class="badge-row" style="margin-bottom: 0.9rem;">
            <?php if (empty($senSubjects)): ?>
              <span class="badge badge-subject">General Advice</span>
            <?php else: ?>
              <?php foreach ($senSubjects as $subj): ?>
                <span class="badge badge-subject" title="<?= e($subj['name']) ?>"><?= e($subj['code']) ?></span>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>

          <div class="senior-stats-row">
            <span><?= render_stars((float)$sen['avg_rating']) ?> (<?= (int)$sen['review_count'] ?>)</span>
            <span>&#9650; <?= (int)$sen['helpful_votes'] ?> votes</span>
          </div>

          <div style="margin-top: 1rem;">
            <a href="<?= e(url('senior-profile.php?id=' . (int)$sen['id'])) ?>" class="btn btn-secondary btn-sm btn-block">View Profile &amp; Request</a>
          </div>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
