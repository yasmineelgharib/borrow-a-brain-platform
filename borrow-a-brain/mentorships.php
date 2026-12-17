<?php
/**
 * Mentorship History & Workflow Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$user       = require_login();
$pdo        = get_pdo();
$uid        = (int)$user['id'];
$pageTitle  = 'Mentorships';
$activePage = 'mentorships';

$outStmt = $pdo->prepare("
    SELECT mr.*, u.name AS senior_name, u.avatar_path AS senior_avatar, u.academic_year AS senior_year,
           s.code AS subject_code, s.name AS subject_name,
           r.id AS review_id, r.rating AS review_rating, r.comment AS review_comment
    FROM mentorship_requests mr
    JOIN users u ON u.id = mr.senior_id
    JOIN subjects s ON s.id = mr.subject_id
    LEFT JOIN reviews r ON r.mentorship_request_id = mr.id
    WHERE mr.junior_id = ?
    ORDER BY mr.created_at DESC
");
$outStmt->execute([$uid]);
$outgoing = $outStmt->fetchAll();

$incStmt = $pdo->prepare("
    SELECT mr.*, u.name AS junior_name, u.avatar_path AS junior_avatar, u.academic_year AS junior_year,
           s.code AS subject_code, s.name AS subject_name,
           r.rating AS review_rating, r.comment AS review_comment
    FROM mentorship_requests mr
    JOIN users u ON u.id = mr.junior_id
    JOIN subjects s ON s.id = mr.subject_id
    LEFT JOIN reviews r ON r.mentorship_request_id = mr.id
    WHERE mr.senior_id = ?
    ORDER BY FIELD(mr.status, 'pending', 'accepted', 'completed', 'rejected'), mr.created_at DESC
");
$incStmt->execute([$uid]);
$incoming = $incStmt->fetchAll();

$isSenior = ($user['role'] === 'senior');

require __DIR__ . '/includes/header.php';
?>

<section class="container">
  <div class="page-header">
    <div>
      <h1>Mentorship History</h1>
      <p style="margin-bottom: 0;">Track active mentorship requests, mark sessions completed, and leave ratings.</p>
    </div>
    <a href="<?= e(url('seniors.php')) ?>" class="btn btn-primary btn-sm">Find a Senior Mentor</a>
  </div>

  <?php if ($isSenior): ?>
    <div class="tabs-nav" data-tabs>
      <button type="button" class="tab-btn active" data-tab="incoming-tab">Incoming Requests (<?= count($incoming) ?>)</button>
      <button type="button" class="tab-btn" data-tab="outgoing-tab">Requests I Sent (<?= count($outgoing) ?>)</button>
    </div>
  <?php endif; ?>

  <?php if ($isSenior): ?>
  <div id="incoming-tab" class="tab-panel active">
    <?php if (empty($incoming)): ?>
      <div class="empty-state">
        <h3>No Incoming Requests</h3>
        <p style="margin-bottom: 0;">Juniors can discover you in the Seniors directory and request your guidance.</p>
      </div>
    <?php else: ?>
      <div class="stack-md">
        <?php foreach ($incoming as $mr): ?>
          <article class="glass-card">
            <div class="card-header-flex" style="flex-wrap: wrap;">
              <div class="senior-meta" style="margin-bottom: 0;">
                <?= render_avatar(['id' => $mr['junior_id'], 'name' => $mr['junior_name'], 'avatar_path' => $mr['junior_avatar']], 'avatar-md') ?>
                <div>
                  <strong><?= e($mr['junior_name']) ?></strong>
                  <div style="font-size: 0.84rem; color: var(--text-secondary);">
                    <?= e(format_year((int)$mr['junior_year'])) ?> &bull;
                    <span class="badge badge-code"><?= e($mr['subject_code']) ?></span> <?= e($mr['subject_name']) ?>
                  </div>
                </div>
              </div>
              <span class="badge badge-status-<?= e($mr['status']) ?>"><?= e(ucfirst($mr['status'])) ?></span>
            </div>

            <p style="margin: 0.9rem 0; color: var(--text-primary);"><?= nl2br(e($mr['message'])) ?></p>

            <div class="card-header-flex" style="flex-wrap: wrap;">
              <small style="color: var(--text-muted);">Requested <?= e(time_ago((string)$mr['created_at'])) ?></small>
              <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                <?php if ($mr['status'] === 'pending'): ?>
                  <form action="<?= e(url('handlers/mentorship_handler.php')) ?>" method="POST" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="request_id" value="<?= (int)$mr['id'] ?>">
                    <input type="hidden" name="status" value="accepted">
                    <button type="submit" class="btn btn-success btn-sm">Accept</button>
                  </form>
                  <form action="<?= e(url('handlers/mentorship_handler.php')) ?>" method="POST" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="request_id" value="<?= (int)$mr['id'] ?>">
                    <input type="hidden" name="status" value="rejected">
                    <button type="submit" class="btn btn-danger btn-sm">Decline</button>
                  </form>
                <?php elseif ($mr['status'] === 'accepted'): ?>
                  <form action="<?= e(url('handlers/mentorship_handler.php')) ?>" method="POST" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="request_id" value="<?= (int)$mr['id'] ?>">
                    <input type="hidden" name="status" value="completed">
                    <button type="submit" class="btn btn-primary btn-sm">Mark Completed</button>
                  </form>
                <?php endif; ?>
              </div>
            </div>

            <?php if (!empty($mr['review_rating'])): ?>
              <div style="margin-top: 0.9rem; padding-top: 0.8rem; border-top: 1px solid var(--border-glass);">
                <small style="color: var(--amber); font-weight: 600;">Student Review:</small>
                <?= render_stars((float)$mr['review_rating']) ?>
                <p style="margin: 0.3rem 0 0; font-size: 0.9rem;"><?= e($mr['review_comment']) ?></p>
              </div>
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <div id="outgoing-tab" class="tab-panel <?= $isSenior ? '' : 'active' ?>">
    <?php if (empty($outgoing)): ?>
      <div class="empty-state">
        <h3>No Mentorship Requests Sent</h3>
        <p>Find a senior specializing in your course and send a mentorship request.</p>
        <a href="<?= e(url('seniors.php')) ?>" class="btn btn-primary btn-sm">Explore Seniors</a>
      </div>
    <?php else: ?>
      <div class="stack-md">
        <?php foreach ($outgoing as $mr): ?>
          <article class="glass-card">
            <div class="card-header-flex" style="flex-wrap: wrap;">
              <div class="senior-meta" style="margin-bottom: 0;">
                <?= render_avatar(['id' => $mr['senior_id'], 'name' => $mr['senior_name'], 'avatar_path' => $mr['senior_avatar']], 'avatar-md') ?>
                <div>
                  <a href="<?= e(url('senior-profile.php?id=' . (int)$mr['senior_id'])) ?>"><strong><?= e($mr['senior_name']) ?></strong></a>
                  <div style="font-size: 0.84rem; color: var(--text-secondary);">
                    <?= e(format_year((int)$mr['senior_year'])) ?> &bull;
                    <span class="badge badge-code"><?= e($mr['subject_code']) ?></span> <?= e($mr['subject_name']) ?>
                  </div>
                </div>
              </div>
              <span class="badge badge-status-<?= e($mr['status']) ?>"><?= e(ucfirst($mr['status'])) ?></span>
            </div>

            <p style="margin: 0.9rem 0; color: var(--text-primary);"><?= nl2br(e($mr['message'])) ?></p>

            <div class="card-header-flex" style="flex-wrap: wrap;">
              <small style="color: var(--text-muted);">Sent <?= e(time_ago((string)$mr['created_at'])) ?></small>
              <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                <?php if ($mr['status'] === 'accepted'): ?>
                  <form action="<?= e(url('handlers/mentorship_handler.php')) ?>" method="POST" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="request_id" value="<?= (int)$mr['id'] ?>">
                    <input type="hidden" name="status" value="completed">
                    <button type="submit" class="btn btn-success btn-sm">Mark Completed</button>
                  </form>
                <?php elseif ($mr['status'] === 'completed' && empty($mr['review_id'])): ?>
                  <button type="button" class="btn btn-primary btn-sm btn-leave-review"
                    data-request-id="<?= (int)$mr['id'] ?>"
                    data-senior-name="<?= e($mr['senior_name']) ?>"
                    data-subject="<?= e($mr['subject_code'] . ' — ' . $mr['subject_name']) ?>"
                  >Rate &amp; Review Senior</button>
                <?php endif; ?>
              </div>
            </div>

            <?php if (!empty($mr['review_id'])): ?>
              <div style="margin-top: 0.9rem; padding-top: 0.8rem; border-top: 1px solid var(--border-glass);">
                <small style="color: var(--emerald); font-weight: 600;">Your Review:</small>
                <?= render_stars((float)$mr['review_rating']) ?>
                <p style="margin: 0.3rem 0 0; font-size: 0.9rem;"><?= e($mr['review_comment']) ?></p>
              </div>
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<div id="review-modal" class="modal-overlay" role="dialog" aria-modal="true" aria-labelledby="review-modal-title">
  <div class="modal-box">
    <div class="modal-header">
      <h2 id="review-modal-title" style="margin-bottom: 0;">Rate Your Senior</h2>
      <button type="button" class="modal-close" data-modal-close>&times;</button>
    </div>
    <p id="rev-senior-label" style="font-size: 0.92rem; color: var(--electric-blue);"></p>

    <form action="<?= e(url('handlers/review_handler.php')) ?>" method="POST" data-validate="true" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="mentorship_request_id" id="rev-request-id" value="">

      <div class="form-group">
        <label>Your Rating (1 to 5 Stars)</label>
        <div class="star-rating-input">
          <input type="radio" id="star5" name="rating" value="5" checked><label for="star5" title="5 stars">&#9733;</label>
          <input type="radio" id="star4" name="rating" value="4"><label for="star4" title="4 stars">&#9733;</label>
          <input type="radio" id="star3" name="rating" value="3"><label for="star3" title="3 stars">&#9733;</label>
          <input type="radio" id="star2" name="rating" value="2"><label for="star2" title="2 stars">&#9733;</label>
          <input type="radio" id="star1" name="rating" value="1"><label for="star1" title="1 star">&#9733;</label>
        </div>
      </div>

      <div class="form-group">
        <label for="rev-comment">Review Comment</label>
        <textarea id="rev-comment" name="comment" class="form-control" placeholder="How did this senior help you understand the course?" required minlength="5"></textarea>
        <span class="form-error" aria-live="polite"></span>
      </div>

      <div style="display: flex; gap: 0.75rem; justify-content: flex-end;">
        <button type="button" class="btn btn-ghost" data-modal-close>Cancel</button>
        <button type="submit" class="btn btn-primary">Submit Review</button>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
