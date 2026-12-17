<?php
/**
 * Q&A Board Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pdo        = get_pdo();
$pageTitle  = 'Q&A Board';
$activePage = 'questions';
$authUser   = current_user();

$subjects = $pdo->query('SELECT id, code, name, academic_year FROM subjects ORDER BY academic_year ASC, code ASC')->fetchAll();

$questions = $pdo->query("
    SELECT q.id, q.title, q.body, q.status, q.created_at,
           u.name AS author_name, u.academic_year AS author_year,
           s.code AS subject_code, s.name AS subject_name,
           (SELECT COUNT(*) FROM answers a WHERE a.question_id = q.id) AS answer_count
    FROM questions q
    JOIN users u ON u.id = q.user_id
    JOIN subjects s ON s.id = q.subject_id
    ORDER BY q.created_at DESC
")->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<section class="container">
  <div class="page-header">
    <div>
      <h1>Campus Q&amp;A Board</h1>
      <p style="margin-bottom: 0;">Ask about courses, labs, or specializations and learn from verified senior solutions.</p>
    </div>
    <?php if ($authUser): ?>
      <button type="button" class="btn btn-primary" data-modal-open="ask-question-modal">+ Ask a Question</button>
    <?php else: ?>
      <a href="<?= e(url('login.php')) ?>" class="btn btn-primary">Sign In to Ask</a>
    <?php endif; ?>
  </div>

  <form id="question-filter-form" class="glass-card filter-bar" onsubmit="return false;">
    <div class="form-group" style="margin-bottom: 0;">
      <label for="question-q">Search Questions</label>
      <input type="search" id="question-q" class="form-control" placeholder="e.g., Linked List, K-Map, pointer...">
    </div>

    <div class="form-group" style="margin-bottom: 0;">
      <label for="question-subject">Subject</label>
      <select id="question-subject" class="form-control">
        <option value="0">All Subjects</option>
        <?php foreach ($subjects as $sub): ?>
          <option value="<?= (int)$sub['id'] ?>"><?= e($sub['code'] . ' — ' . $sub['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-group" style="margin-bottom: 0;">
      <label for="question-status">Status</label>
      <select id="question-status" class="form-control">
        <option value="all">All Statuses</option>
        <option value="open">Open</option>
        <option value="answered">Answered</option>
      </select>
    </div>

    <button type="button" id="question-reset-btn" class="btn btn-ghost">Reset</button>
  </form>

  <div id="questions-list" class="stack-md">
    <?php if (empty($questions)): ?>
      <div class="empty-state">
        <h3>No Questions Posted Yet</h3>
        <p>Be the first student to ask a question!</p>
      </div>
    <?php else: ?>
      <?php foreach ($questions as $q): ?>
        <article class="glass-card hover-glow">
          <div class="card-header-flex" style="margin-bottom: 0.6rem; flex-wrap: wrap;">
            <div class="badge-row">
              <span class="badge badge-code"><?= e($q['subject_code']) ?></span>
              <span class="badge badge-subject"><?= e($q['subject_name']) ?></span>
              <span class="badge badge-status-<?= e($q['status']) ?>"><?= e(ucfirst($q['status'])) ?></span>
            </div>
            <small style="color: var(--text-muted);"><?= e(time_ago((string)$q['created_at'])) ?></small>
          </div>

          <h3 style="font-size: 1.2rem;">
            <a href="<?= e(url('question-detail.php?id=' . (int)$q['id'])) ?>"><?= e($q['title']) ?></a>
          </h3>
          <p style="margin-bottom: 0.85rem;">
            <?= e(mb_strimwidth((string)$q['body'], 0, 165, '...')) ?>
          </p>

          <div class="senior-stats-row" style="margin-top: 0;">
            <span>Asked by <strong><?= e($q['author_name']) ?></strong> (<?= e(format_year((int)$q['author_year'])) ?>)</span>
            <span><?= (int)$q['answer_count'] ?> answers</span>
          </div>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</section>

<?php if ($authUser): ?>
<div id="ask-question-modal" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="ask-modal-title">
  <div class="modal-box">
    <div class="modal-header">
      <h2 id="ask-modal-title" style="margin-bottom: 0;">Ask a Course Question</h2>
      <button type="button" class="modal-close" data-modal-close aria-label="Close modal">&times;</button>
    </div>

    <form action="<?= e(url('handlers/question_handler.php')) ?>" method="POST" data-validate="true" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">

      <div class="form-group">
        <label for="ask-subject">Subject</label>
        <select id="ask-subject" name="subject_id" class="form-control" required>
          <?php foreach ($subjects as $sub): ?>
            <option value="<?= (int)$sub['id'] ?>"><?= e($sub['code'] . ' — ' . $sub['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label for="ask-title">Question Title</label>
        <input type="text" id="ask-title" name="title" class="form-control" placeholder="Be specific about your topic or bug..." required minlength="5" maxlength="180">
        <span class="form-error" aria-live="polite"></span>
      </div>

      <div class="form-group">
        <label for="ask-body">Details</label>
        <textarea id="ask-body" name="body" class="form-control" placeholder="Explain what you already tried or which part confuses you..." required minlength="10"></textarea>
        <span class="form-error" aria-live="polite"></span>
      </div>

      <div style="display: flex; gap: 0.75rem; justify-content: flex-end;">
        <button type="button" class="btn btn-ghost" data-modal-close>Cancel</button>
        <button type="submit" class="btn btn-primary">Post Question</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
