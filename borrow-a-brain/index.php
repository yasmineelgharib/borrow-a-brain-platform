<?php
/**
 * Landing Page (Home)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pdo        = get_pdo();
$pageTitle  = 'Home';
$activePage = 'home';

$stats = [
    'seniors'     => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'senior'")->fetchColumn(),
    'questions'   => (int)$pdo->query('SELECT COUNT(*) FROM questions')->fetchColumn(),
    'subjects'    => (int)$pdo->query('SELECT COUNT(*) FROM subjects')->fetchColumn(),
    'mentorships' => (int)$pdo->query("SELECT COUNT(*) FROM mentorship_requests WHERE status = 'completed'")->fetchColumn(),
];

$featuredSeniors = $pdo->query("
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
    ORDER BY helpful_votes DESC, avg_rating DESC, u.is_verified DESC
    LIMIT 3
")->fetchAll();

$subStmt = $pdo->prepare(
    'SELECT s.code, s.name FROM expertise e JOIN subjects s ON s.id = e.subject_id WHERE e.user_id = ? LIMIT 3'
);

$recentQuestions = $pdo->query("
    SELECT q.id, q.title, q.status, q.created_at,
           u.name AS author_name, s.code AS subject_code, s.name AS subject_name,
           (SELECT COUNT(*) FROM answers a WHERE a.question_id = q.id) AS answer_count
    FROM questions q
    JOIN users u ON u.id = q.user_id
    JOIN subjects s ON s.id = q.subject_id
    ORDER BY q.created_at DESC
    LIMIT 3
")->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<section class="hero-section">
  <div class="hero-aurora" aria-hidden="true"></div>
  <div class="container hero-grid">
    <div>
      <span class="hero-eyebrow">New Mansoura University &bull; Faculty of CS&amp;E</span>
      <h1 class="hero-title">
        Borrow a <span class="text-gradient">Senior&rsquo;s Brain</span> &amp; Master Your Courses.
      </h1>
      <p class="hero-subtitle">
        Stuck on Data Structures pointers, Logic Design K-Maps, or choosing between the AI and Software Engineering tracks? Connect directly with 3rd &amp; 4th-year NMU seniors who have already aced the path.
      </p>
      <div class="hero-cta">
        <a href="<?= e(url('seniors.php')) ?>" class="btn btn-primary">Find a Senior Mentor</a>
        <a href="<?= e(url('questions.php')) ?>" class="btn btn-secondary">Browse Q&amp;A Board</a>
        <?php if (!is_logged_in()): ?>
          <a href="<?= e(url('register.php')) ?>" class="btn btn-ghost">Create Free Account</a>
        <?php endif; ?>
      </div>
    </div>

    <div class="hero-visual">
      <div class="float-icon float-icon-1" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="#38bdf8" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
          <path d="M9.5 4A3.5 3.5 0 0 0 6 7.5c0 .4.07.78.2 1.13A3.5 3.5 0 0 0 4 11.8c0 1.4.82 2.6 2 3.16V17a3 3 0 0 0 3 3h2V4h-1.5Z"/>
          <path d="M14.5 4A3.5 3.5 0 0 1 18 7.5c0 .4-.07.78-.2 1.13A3.5 3.5 0 0 1 20 11.8c0 1.4-.82 2.6-2 3.16V17a3 3 0 0 1-3 3h-2V4h1.5Z"/>
        </svg>
      </div>
      <div class="float-icon float-icon-2" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="#ff6b4a" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
          <path d="M9 18h6M10 22h4M12 2a7 7 0 0 0-4 12.7c.6.5 1 1.2 1 2h6c0-.8.4-1.5 1-2A7 7 0 0 0 12 2Z"/>
        </svg>
      </div>

      <div class="hero-showcase-card">
        <div class="badge-row" style="margin-bottom: 0.75rem;">
          <span class="badge badge-code">CSE201</span>
          <span class="badge badge-verified">Verified Senior</span>
          <span class="badge badge-top-helper">Top Helper</span>
        </div>
        <h3>&ldquo;Why prefer std::vector over a Linked List?&rdquo;</h3>
        <p style="font-size: 0.92rem; margin-bottom: 1rem;">
          CPU cache locality makes contiguous arrays much faster in practice. Only pick linked lists for frequent O(1) middle splices.
        </p>
        <div class="senior-stats-row" style="margin-top: 0;">
          <span>&#9733; 5.0 Mentor Rating</span>
          <span>&#9650; 4 Helpful Votes</span>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="container">
  <div class="grid-4">
    <div class="glass-card stat-card">
      <span class="stat-value"><?= $stats['seniors'] ?></span>
      <span class="stat-label">Active Senior Mentors</span>
    </div>
    <div class="glass-card stat-card">
      <span class="stat-value"><?= $stats['questions'] ?></span>
      <span class="stat-label">Course Questions Asked</span>
    </div>
    <div class="glass-card stat-card">
      <span class="stat-value"><?= $stats['subjects'] ?></span>
      <span class="stat-label">CS&amp;E Subjects Covered</span>
    </div>
    <div class="glass-card stat-card">
      <span class="stat-value"><?= $stats['mentorships'] ?></span>
      <span class="stat-label">Completed Mentorships</span>
    </div>
  </div>

  <div class="section-block">
    <div class="section-heading">
      <div>
        <h2>Top Campus Mentors</h2>
        <p style="margin-bottom: 0;">3rd &amp; 4th-year NMU seniors ready to guide you through tough courses.</p>
      </div>
      <a href="<?= e(url('seniors.php')) ?>" class="btn btn-secondary btn-sm">View All Seniors &rarr;</a>
    </div>

    <div class="grid-3">
      <?php foreach ($featuredSeniors as $sen): ?>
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
            <?= e(mb_strimwidth((string)($sen['bio'] ?? ''), 0, 105, '...')) ?>
          </p>

          <div class="badge-row" style="margin-bottom: 0.85rem;">
            <?php foreach ($senSubjects as $subj): ?>
              <span class="badge badge-subject"><?= e($subj['code']) ?></span>
            <?php endforeach; ?>
          </div>

          <div class="senior-stats-row">
            <span><?= render_stars((float)$sen['avg_rating']) ?> (<?= (int)$sen['review_count'] ?>)</span>
            <span>&#9650; <?= (int)$sen['helpful_votes'] ?> votes</span>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="section-block">
    <div class="section-heading">
      <div>
        <h2>Recent Q&amp;A Highlights</h2>
        <p style="margin-bottom: 0;">Real questions from freshmen and sophomores answered by seniors.</p>
      </div>
      <a href="<?= e(url('questions.php')) ?>" class="btn btn-secondary btn-sm">Open Q&amp;A Board &rarr;</a>
    </div>

    <div class="grid-3">
      <?php foreach ($recentQuestions as $q): ?>
        <article class="glass-card hover-glow">
          <div class="badge-row" style="margin-bottom: 0.7rem;">
            <span class="badge badge-code"><?= e($q['subject_code']) ?></span>
            <span class="badge badge-status-<?= e($q['status']) ?>"><?= e(ucfirst($q['status'])) ?></span>
          </div>
          <h3 style="font-size: 1.05rem;">
            <a href="<?= e(url('question-detail.php?id=' . (int)$q['id'])) ?>"><?= e($q['title']) ?></a>
          </h3>
          <div class="senior-stats-row">
            <span>By <?= e($q['author_name']) ?></span>
            <span><?= (int)$q['answer_count'] ?> answers &bull; <?= e(time_ago((string)$q['created_at'])) ?></span>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
