<?php
/**
 * Role-Specific Dashboard
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$user       = require_login();
$pdo        = get_pdo();
$uid        = (int)$user['id'];
$role       = (string)$user['role'];
$pageTitle  = 'Dashboard';
$activePage = 'dashboard';

if ($role === 'junior') {
    $qStmt = $pdo->prepare("
        SELECT q.id, q.title, q.status, q.created_at, s.code AS subject_code,
               (SELECT COUNT(*) FROM answers a WHERE a.question_id = q.id) AS answer_count
        FROM questions q
        JOIN subjects s ON s.id = q.subject_id
        WHERE q.user_id = ?
        ORDER BY q.created_at DESC
        LIMIT 5
    ");
    $qStmt->execute([$uid]);
    $myQuestions = $qStmt->fetchAll();

    $mStmt = $pdo->prepare("
        SELECT mr.id, mr.status, mr.created_at, u.name AS senior_name, u.id AS senior_id, s.code AS subject_code
        FROM mentorship_requests mr
        JOIN users u ON u.id = mr.senior_id
        JOIN subjects s ON s.id = mr.subject_id
        WHERE mr.junior_id = ?
        ORDER BY mr.created_at DESC
        LIMIT 5
    ");
    $mStmt->execute([$uid]);
    $myRequests = $mStmt->fetchAll();

    $suggestedSeniors = $pdo->query("
        SELECT u.id, u.name, u.academic_year, u.avatar_path, u.is_verified,
               COALESCE(ROUND(AVG(r.rating), 1), 0) AS avg_rating,
               COALESCE((SELECT SUM(helpful_votes) FROM answers a WHERE a.user_id = u.id), 0) AS helpful_votes
        FROM users u
        LEFT JOIN reviews r ON r.senior_id = u.id
        WHERE u.role = 'senior'
        GROUP BY u.id
        ORDER BY u.is_verified DESC, helpful_votes DESC
        LIMIT 3
    ")->fetchAll();
} elseif ($role === 'senior') {
    $statStmt = $pdo->prepare("
        SELECT
            COALESCE((SELECT SUM(helpful_votes) FROM answers WHERE user_id = ?), 0) AS helpful_votes,
            COALESCE((SELECT COUNT(*) FROM answers WHERE user_id = ?), 0) AS answer_count,
            COALESCE((SELECT ROUND(AVG(rating), 1) FROM reviews WHERE senior_id = ?), 0) AS avg_rating,
            COALESCE((SELECT COUNT(*) FROM mentorship_requests WHERE senior_id = ? AND status = 'pending'), 0) AS pending_requests
    ");
    $statStmt->execute([$uid, $uid, $uid, $uid]);
    $seniorStats = $statStmt->fetch();

    $incStmt = $pdo->prepare("
        SELECT mr.id, mr.status, mr.message, mr.created_at, u.name AS junior_name, s.code AS subject_code
        FROM mentorship_requests mr
        JOIN users u ON u.id = mr.junior_id
        JOIN subjects s ON s.id = mr.subject_id
        WHERE mr.senior_id = ?
        ORDER BY FIELD(mr.status, 'pending', 'accepted', 'completed', 'rejected'), mr.created_at DESC
        LIMIT 5
    ");
    $incStmt->execute([$uid]);
    $incomingRequests = $incStmt->fetchAll();

    $ansStmt = $pdo->prepare("
        SELECT a.id, a.helpful_votes, a.is_accepted, a.created_at, q.id AS question_id, q.title AS question_title, s.code AS subject_code
        FROM answers a
        JOIN questions q ON q.id = a.question_id
        JOIN subjects s ON s.id = q.subject_id
        WHERE a.user_id = ?
        ORDER BY a.created_at DESC
        LIMIT 5
    ");
    $ansStmt->execute([$uid]);
    $myAnswers = $ansStmt->fetchAll();
} else {
    $adminStats = [
        'users'       => (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
        'questions'   => (int)$pdo->query('SELECT COUNT(*) FROM questions')->fetchColumn(),
        'answers'     => (int)$pdo->query('SELECT COUNT(*) FROM answers')->fetchColumn(),
        'mentorships' => (int)$pdo->query('SELECT COUNT(*) FROM mentorship_requests')->fetchColumn(),
    ];
}

require __DIR__ . '/includes/header.php';
?>

<section class="container">
  <div class="page-header">
    <div>
      <h1>Hello, <?= e($user['name']) ?></h1>
      <p style="margin-bottom: 0;">
        <?= e(ucfirst($role)) ?> Dashboard &bull; <?= e(format_year((int)$user['academic_year'])) ?>
      </p>
    </div>
    <div style="display: flex; gap: 0.65rem; flex-wrap: wrap;">
      <a href="<?= e(url('questions.php')) ?>" class="btn btn-primary btn-sm">
        <?= $role === 'senior' ? 'Answer Questions' : 'Ask a Question' ?>
      </a>
      <a href="<?= e(url('profile.php')) ?>" class="btn btn-secondary btn-sm">Edit Profile</a>
    </div>
  </div>

  <?php if ($role === 'junior'): ?>
    <div class="grid-2">
      <div class="glass-card">
        <div class="section-heading">
          <h2 style="margin-bottom: 0;">My Questions</h2>
          <a href="<?= e(url('questions.php')) ?>" class="btn btn-ghost btn-sm">All Q&amp;A</a>
        </div>
        <?php if (empty($myQuestions)): ?>
          <div class="empty-state">
            <h3>No Questions Yet</h3>
            <p>Need help with a course? Post your first question on the Q&amp;A board.</p>
            <a href="<?= e(url('questions.php')) ?>" class="btn btn-primary btn-sm">Ask Now</a>
          </div>
        <?php else: ?>
          <div class="stack-sm">
            <?php foreach ($myQuestions as $q): ?>
              <div style="padding: 0.85rem; border-radius: 12px; background: rgba(255,255,255,0.03); border: 1px solid var(--border-glass);">
                <div class="badge-row" style="margin-bottom: 0.35rem;">
                  <span class="badge badge-code"><?= e($q['subject_code']) ?></span>
                  <span class="badge badge-status-<?= e($q['status']) ?>"><?= e(ucfirst($q['status'])) ?></span>
                </div>
                <a href="<?= e(url('question-detail.php?id=' . (int)$q['id'])) ?>"><strong><?= e($q['title']) ?></strong></a>
                <div style="font-size: 0.82rem; color: var(--text-muted); margin-top: 0.25rem;">
                  <?= (int)$q['answer_count'] ?> answers &bull; <?= e(time_ago((string)$q['created_at'])) ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <div class="glass-card">
        <div class="section-heading">
          <h2 style="margin-bottom: 0;">My Mentorships</h2>
          <a href="<?= e(url('mentorships.php')) ?>" class="btn btn-ghost btn-sm">Manage All</a>
        </div>
        <?php if (empty($myRequests)): ?>
          <div class="empty-state">
            <h3>No Mentorship Requests</h3>
            <p>Browse senior profiles and request 1-on-1 guidance for any subject.</p>
            <a href="<?= e(url('seniors.php')) ?>" class="btn btn-secondary btn-sm">Browse Seniors</a>
          </div>
        <?php else: ?>
          <div class="stack-sm">
            <?php foreach ($myRequests as $mr): ?>
              <div style="padding: 0.85rem; border-radius: 12px; background: rgba(255,255,255,0.03); border: 1px solid var(--border-glass);">
                <div class="card-header-flex">
                  <div>
                    <a href="<?= e(url('senior-profile.php?id=' . (int)$mr['senior_id'])) ?>"><strong><?= e($mr['senior_name']) ?></strong></a>
                    <span class="badge badge-code" style="margin-left: 0.35rem;"><?= e($mr['subject_code']) ?></span>
                  </div>
                  <span class="badge badge-status-<?= e($mr['status']) ?>"><?= e(ucfirst($mr['status'])) ?></span>
                </div>
                <small style="color: var(--text-muted);"><?= e(time_ago((string)$mr['created_at'])) ?></small>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="section-block">
      <div class="section-heading">
        <h2>Suggested Senior Mentors</h2>
        <a href="<?= e(url('seniors.php')) ?>" class="btn btn-secondary btn-sm">Find More Seniors</a>
      </div>
      <div class="grid-3">
        <?php foreach ($suggestedSeniors as $sen): ?>
          <article class="glass-card hover-glow">
            <div class="senior-meta">
              <?= render_avatar($sen, 'avatar-md') ?>
              <div>
                <h3 style="margin-bottom: 0.1rem; font-size: 1.05rem;">
                  <a href="<?= e(url('senior-profile.php?id=' . (int)$sen['id'])) ?>"><?= e($sen['name']) ?></a>
                </h3>
                <small style="color: var(--text-secondary);"><?= e(format_year((int)$sen['academic_year'])) ?></small>
              </div>
            </div>
            <div class="senior-stats-row">
              <span><?= render_stars((float)$sen['avg_rating']) ?></span>
              <span>&#9650; <?= (int)$sen['helpful_votes'] ?> votes</span>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>

  <?php elseif ($role === 'senior'): ?>
    <div class="grid-4" style="margin-bottom: 1.75rem;">
      <div class="glass-card stat-card">
        <span class="stat-value"><?= (int)$seniorStats['pending_requests'] ?></span>
        <span class="stat-label">Pending Requests</span>
      </div>
      <div class="glass-card stat-card">
        <span class="stat-value"><?= (int)$seniorStats['answer_count'] ?></span>
        <span class="stat-label">Answers Posted</span>
      </div>
      <div class="glass-card stat-card">
        <span class="stat-value"><?= (int)$seniorStats['helpful_votes'] ?></span>
        <span class="stat-label">Helpful Votes</span>
      </div>
      <div class="glass-card stat-card">
        <span class="stat-value"><?= number_format((float)$seniorStats['avg_rating'], 1) ?> &#9733;</span>
        <span class="stat-label">Average Mentor Rating</span>
      </div>
    </div>

    <div class="grid-2">
      <div class="glass-card">
        <div class="section-heading">
          <h2 style="margin-bottom: 0;">Incoming Requests</h2>
          <a href="<?= e(url('mentorships.php')) ?>" class="btn btn-ghost btn-sm">Open Inbox</a>
        </div>
        <?php if (empty($incomingRequests)): ?>
          <div class="empty-state">
            <p style="margin-bottom: 0;">No mentorship requests yet. Add your subjects in <a href="<?= e(url('profile.php#expertise')) ?>">Profile &rarr; Expertise</a>!</p>
          </div>
        <?php else: ?>
          <div class="stack-sm">
            <?php foreach ($incomingRequests as $inc): ?>
              <div style="padding: 0.85rem; border-radius: 12px; background: rgba(255,255,255,0.03); border: 1px solid var(--border-glass);">
                <div class="card-header-flex">
                  <div>
                    <strong><?= e($inc['junior_name']) ?></strong>
                    <span class="badge badge-code" style="margin-left: 0.35rem;"><?= e($inc['subject_code']) ?></span>
                  </div>
                  <span class="badge badge-status-<?= e($inc['status']) ?>"><?= e(ucfirst($inc['status'])) ?></span>
                </div>
                <p style="margin: 0.4rem 0 0; font-size: 0.88rem;"><?= e(mb_strimwidth($inc['message'], 0, 100, '...')) ?></p>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <div class="glass-card">
        <div class="section-heading">
          <h2 style="margin-bottom: 0;">My Recent Answers</h2>
          <a href="<?= e(url('questions.php')) ?>" class="btn btn-ghost btn-sm">Browse Q&amp;A</a>
        </div>
        <?php if (empty($myAnswers)): ?>
          <div class="empty-state">
            <p style="margin-bottom: 0;">You haven&rsquo;t answered a question yet. Visit the Q&amp;A Board to help freshmen!</p>
          </div>
        <?php else: ?>
          <div class="stack-sm">
            <?php foreach ($myAnswers as $ans): ?>
              <div style="padding: 0.85rem; border-radius: 12px; background: rgba(255,255,255,0.03); border: 1px solid var(--border-glass);">
                <div class="badge-row" style="margin-bottom: 0.35rem;">
                  <span class="badge badge-code"><?= e($ans['subject_code']) ?></span>
                  <?php if ((int)$ans['is_accepted'] === 1): ?>
                    <span class="badge badge-accepted-answer">&#10003; Accepted</span>
                  <?php endif; ?>
                </div>
                <a href="<?= e(url('question-detail.php?id=' . (int)$ans['question_id'])) ?>"><strong><?= e($ans['question_title']) ?></strong></a>
                <div style="font-size: 0.82rem; color: var(--text-muted); margin-top: 0.25rem;">
                  &#9650; <?= (int)$ans['helpful_votes'] ?> helpful votes &bull; <?= e(time_ago((string)$ans['created_at'])) ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

  <?php else: ?>
    <div class="grid-4" style="margin-bottom: 1.5rem;">
      <div class="glass-card stat-card">
        <span class="stat-value"><?= $adminStats['users'] ?></span>
        <span class="stat-label">Total Users</span>
      </div>
      <div class="glass-card stat-card">
        <span class="stat-value"><?= $adminStats['questions'] ?></span>
        <span class="stat-label">Total Questions</span>
      </div>
      <div class="glass-card stat-card">
        <span class="stat-value"><?= $adminStats['answers'] ?></span>
        <span class="stat-label">Total Answers</span>
      </div>
      <div class="glass-card stat-card">
        <span class="stat-value"><?= $adminStats['mentorships'] ?></span>
        <span class="stat-label">Mentorship Requests</span>
      </div>
    </div>
    <div class="glass-card">
      <h2>Platform Administration</h2>
      <p>Manage NMU users, verify senior mentors, maintain CS&amp;E subjects, or moderate community content.</p>
      <a href="<?= e(url('admin.php')) ?>" class="btn btn-primary">Open Admin Panel &rarr;</a>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
