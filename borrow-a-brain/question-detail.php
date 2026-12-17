<?php
/**
 * Question Detail Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$questionId = (int)($_GET['id'] ?? 0);
if ($questionId <= 0) {
    redirect('questions.php');
}

$pdo      = get_pdo();
$authUser = current_user();
$uid      = $authUser ? (int)$authUser['id'] : 0;

$qStmt = $pdo->prepare("
    SELECT q.*, u.name AS author_name, u.academic_year AS author_year, u.avatar_path AS author_avatar,
           s.code AS subject_code, s.name AS subject_name
    FROM questions q
    JOIN users u ON u.id = q.user_id
    JOIN subjects s ON s.id = q.subject_id
    WHERE q.id = ? LIMIT 1
");
$qStmt->execute([$questionId]);
$question = $qStmt->fetch();

if (!$question) {
    set_flash('error', 'Question not found.');
    redirect('questions.php');
}

$subjects = $pdo->query('SELECT id, code, name FROM subjects ORDER BY academic_year ASC, code ASC')->fetchAll();

$aStmt = $pdo->prepare("
    SELECT a.*, u.name AS senior_name, u.academic_year AS senior_year,
           u.avatar_path AS senior_avatar, u.is_verified AS senior_verified,
           EXISTS(SELECT 1 FROM answer_votes av WHERE av.answer_id = a.id AND av.user_id = ?) AS user_voted
    FROM answers a
    JOIN users u ON u.id = a.user_id
    WHERE a.question_id = ?
    ORDER BY a.is_accepted DESC, a.helpful_votes DESC, a.created_at ASC
");
$aStmt->execute([$uid, $questionId]);
$answers = $aStmt->fetchAll();

$isQuestionOwner = $authUser && ($uid === (int)$question['user_id'] || $authUser['role'] === 'admin');
$canAnswer       = $authUser && in_array($authUser['role'], ['senior', 'admin'], true);

$pageTitle  = $question['title'];
$activePage = 'questions';

require __DIR__ . '/includes/header.php';
?>

<section class="container">
  <div class="page-header">
    <a href="<?= e(url('questions.php')) ?>" class="btn btn-ghost btn-sm">&larr; Back to Q&amp;A Board</a>
  </div>

  <article class="glass-card" style="margin-bottom: 1.75rem;">
    <div class="card-header-flex" style="margin-bottom: 0.85rem; flex-wrap: wrap;">
      <div class="badge-row">
        <span class="badge badge-code"><?= e($question['subject_code']) ?></span>
        <span class="badge badge-subject"><?= e($question['subject_name']) ?></span>
        <span class="badge badge-status-<?= e($question['status']) ?>"><?= e(ucfirst($question['status'])) ?></span>
      </div>

      <?php if ($isQuestionOwner): ?>
        <div style="display: flex; gap: 0.5rem;">
          <button type="button" class="btn btn-secondary btn-sm" data-modal-open="edit-question-modal">Edit</button>
          <form action="<?= e(url('handlers/question_handler.php')) ?>" method="POST" class="inline-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="question_id" value="<?= $questionId ?>">
            <button type="submit" class="btn btn-danger btn-sm" data-confirm="Delete this question and all its answers?">Delete</button>
          </form>
        </div>
      <?php endif; ?>
    </div>

    <h1 style="font-size: clamp(1.5rem, 2.5vw, 2rem); margin-bottom: 0.9rem;"><?= e($question['title']) ?></h1>
    <p style="color: var(--text-primary); white-space: pre-line; margin-bottom: 1.2rem;"><?= e($question['body']) ?></p>

    <div class="senior-stats-row" style="margin-top: 0;">
      <div style="display: flex; align-items: center; gap: 0.55rem;">
        <?= render_avatar(['id' => $question['user_id'], 'name' => $question['author_name'], 'avatar_path' => $question['author_avatar']], 'avatar-sm') ?>
        <span>Asked by <strong><?= e($question['author_name']) ?></strong> (<?= e(format_year((int)$question['author_year'])) ?>)</span>
      </div>
      <span><?= e(time_ago((string)$question['created_at'])) ?></span>
    </div>
  </article>

  <div class="section-heading">
    <h2><?= count($answers) ?> Senior Answer<?= count($answers) === 1 ? '' : 's' ?></h2>
  </div>

  <?php if (empty($answers)): ?>
    <div class="empty-state" style="margin-bottom: 1.75rem;">
      <h3>Waiting for a Senior&rsquo;s Insight</h3>
      <p style="margin-bottom: 0;">No answers posted yet. Seniors can share an explanation below.</p>
    </div>
  <?php else: ?>
    <div class="stack-md" style="margin-bottom: 2rem;">
      <?php foreach ($answers as $ans): ?>
        <?php
          $isAnswerOwner = $authUser && ($uid === (int)$ans['user_id'] || $authUser['role'] === 'admin');
          $voted = ((int)$ans['user_voted']) === 1;
        ?>
        <article class="glass-card answer-card <?= ((int)$ans['is_accepted'] === 1) ? 'accepted' : '' ?>">
          <div class="vote-column">
            <button type="button" class="btn-vote <?= $voted ? 'voted' : '' ?>" data-answer-id="<?= (int)$ans['id'] ?>" title="Mark answer as helpful">
              <span>&#9650;</span>
              <span class="vote-count"><?= (int)$ans['helpful_votes'] ?></span>
            </button>
            <small style="font-size: 0.72rem; color: var(--text-muted);">Helpful</small>
          </div>

          <div>
            <div class="card-header-flex" style="margin-bottom: 0.7rem; flex-wrap: wrap;">
              <div style="display: flex; align-items: center; gap: 0.65rem;">
                <?= render_avatar(['id' => $ans['user_id'], 'name' => $ans['senior_name'], 'avatar_path' => $ans['senior_avatar']], 'avatar-sm') ?>
                <div>
                  <a href="<?= e(url('senior-profile.php?id=' . (int)$ans['user_id'])) ?>"><strong><?= e($ans['senior_name']) ?></strong></a>
                  <small style="color: var(--text-muted); margin-left: 0.35rem;"><?= e(time_ago((string)$ans['created_at'])) ?></small>
                </div>
                <?php if ((int)$ans['senior_verified'] === 1): ?>
                  <span class="badge badge-verified">&#10003; Verified</span>
                <?php endif; ?>
                <?php if ((int)$ans['is_accepted'] === 1): ?>
                  <span class="badge badge-accepted-answer">&#10003; Accepted Solution</span>
                <?php endif; ?>
              </div>

              <div style="display: flex; gap: 0.45rem; flex-wrap: wrap;">
                <?php if ($isQuestionOwner && (int)$ans['is_accepted'] !== 1): ?>
                  <form action="<?= e(url('handlers/answer_handler.php')) ?>" method="POST" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="accept">
                    <input type="hidden" name="answer_id" value="<?= (int)$ans['id'] ?>">
                    <input type="hidden" name="question_id" value="<?= $questionId ?>">
                    <button type="submit" class="btn btn-success btn-sm">Accept Solution</button>
                  </form>
                <?php endif; ?>

                <?php if ($isAnswerOwner): ?>
                  <button type="button" class="btn btn-ghost btn-sm btn-edit-answer" data-id="<?= (int)$ans['id'] ?>" data-body="<?= e($ans['body']) ?>">Edit</button>
                  <form action="<?= e(url('handlers/answer_handler.php')) ?>" method="POST" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="answer_id" value="<?= (int)$ans['id'] ?>">
                    <input type="hidden" name="question_id" value="<?= $questionId ?>">
                    <button type="submit" class="btn btn-danger btn-sm" data-confirm="Delete this answer?">Delete</button>
                  </form>
                <?php endif; ?>
              </div>
            </div>

            <p style="color: var(--text-primary); white-space: pre-line; margin-bottom: 0;"><?= e($ans['body']) ?></p>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if ($canAnswer): ?>
    <div class="glass-card">
      <h2>Post Your Senior Answer</h2>
      <form action="<?= e(url('handlers/answer_handler.php')) ?>" method="POST" data-validate="true" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <input type="hidden" name="question_id" value="<?= $questionId ?>">

        <div class="form-group">
          <label for="answer-body">Explanation / Solution</label>
          <textarea id="answer-body" name="body" class="form-control" placeholder="Write a clear, encouraging explanation for your fellow NMU student..." required minlength="5"></textarea>
          <span class="form-error" aria-live="polite"></span>
        </div>

        <button type="submit" class="btn btn-primary">Submit Answer</button>
      </form>
    </div>
  <?php elseif (!$authUser): ?>
    <div class="glass-card" style="text-align: center;">
      <p style="margin-bottom: 0.85rem;">Are you a 3rd or 4th-year NMU senior who knows the answer?</p>
      <a href="<?= e(url('login.php')) ?>" class="btn btn-secondary btn-sm">Sign In as Senior to Answer</a>
    </div>
  <?php endif; ?>
</section>

<?php if ($isQuestionOwner): ?>
<div id="edit-question-modal" class="modal-overlay" role="dialog" aria-modal="true">
  <div class="modal-box">
    <div class="modal-header">
      <h2 style="margin-bottom: 0;">Edit Question</h2>
      <button type="button" class="modal-close" data-modal-close>&times;</button>
    </div>
    <form action="<?= e(url('handlers/question_handler.php')) ?>" method="POST" data-validate="true" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="question_id" value="<?= $questionId ?>">

      <div class="form-group">
        <label for="edit-q-subject">Subject</label>
        <select id="edit-q-subject" name="subject_id" class="form-control" required>
          <?php foreach ($subjects as $sub): ?>
            <option value="<?= (int)$sub['id'] ?>" <?= ((int)$sub['id'] === (int)$question['subject_id']) ? 'selected' : '' ?>>
              <?= e($sub['code'] . ' — ' . $sub['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label for="edit-q-title">Title</label>
        <input type="text" id="edit-q-title" name="title" class="form-control" value="<?= e($question['title']) ?>" required minlength="5" maxlength="180">
        <span class="form-error" aria-live="polite"></span>
      </div>

      <div class="form-group">
        <label for="edit-q-body">Details</label>
        <textarea id="edit-q-body" name="body" class="form-control" required minlength="10"><?= e($question['body']) ?></textarea>
        <span class="form-error" aria-live="polite"></span>
      </div>

      <div style="display: flex; gap: 0.75rem; justify-content: flex-end;">
        <button type="button" class="btn btn-ghost" data-modal-close>Cancel</button>
        <button type="submit" class="btn btn-primary">Save Changes</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php if ($authUser): ?>
<div id="edit-answer-modal" class="modal-overlay" role="dialog" aria-modal="true">
  <div class="modal-box">
    <div class="modal-header">
      <h2 style="margin-bottom: 0;">Edit Your Answer</h2>
      <button type="button" class="modal-close" data-modal-close>&times;</button>
    </div>
    <form action="<?= e(url('handlers/answer_handler.php')) ?>" method="POST" data-validate="true" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="update">
      <input type="hidden" name="question_id" value="<?= $questionId ?>">
      <input type="hidden" name="answer_id" id="edit-ans-id" value="">

      <div class="form-group">
        <label for="edit-ans-body">Answer</label>
        <textarea id="edit-ans-body" name="body" class="form-control" required minlength="5"></textarea>
        <span class="form-error" aria-live="polite"></span>
      </div>

      <div style="display: flex; gap: 0.75rem; justify-content: flex-end;">
        <button type="button" class="btn btn-ghost" data-modal-close>Cancel</button>
        <button type="submit" class="btn btn-primary">Update Answer</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
