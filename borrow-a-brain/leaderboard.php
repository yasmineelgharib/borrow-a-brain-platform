<?php
/**
 * Helpful Answers Leaderboard
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$pdo        = get_pdo();
$pageTitle  = 'Helpful Answers Leaderboard';
$activePage = 'leaderboard';

$rankedSeniors = $pdo->query("
    SELECT
        u.id, u.name, u.academic_year, u.avatar_path, u.is_verified,
        COALESCE(ans.total_votes, 0) AS helpful_votes,
        COALESCE(ans.accepted_count, 0) AS accepted_count,
        COALESCE(ans.answer_count, 0) AS answer_count,
        COALESCE(rev.avg_rating, 0) AS avg_rating,
        COALESCE(rev.review_count, 0) AS review_count
    FROM users u
    LEFT JOIN (
        SELECT user_id,
               SUM(helpful_votes) AS total_votes,
               SUM(CASE WHEN is_accepted = 1 THEN 1 ELSE 0 END) AS accepted_count,
               COUNT(*) AS answer_count
        FROM answers
        GROUP BY user_id
    ) ans ON ans.user_id = u.id
    LEFT JOIN (
        SELECT senior_id, ROUND(AVG(rating), 1) AS avg_rating, COUNT(*) AS review_count
        FROM reviews
        GROUP BY senior_id
    ) rev ON rev.senior_id = u.id
    WHERE u.role = 'senior'
    ORDER BY helpful_votes DESC, avg_rating DESC, accepted_count DESC, u.name ASC
")->fetchAll();

$topThree = array_slice($rankedSeniors, 0, 3);

require __DIR__ . '/includes/header.php';
?>

<section class="container">
  <div class="page-header">
    <div>
      <h1>Helpful Answers Leaderboard</h1>
      <p style="margin-bottom: 0;">Recognizing the NMU seniors with the most helpful solutions and top mentorship ratings.</p>
    </div>
    <a href="<?= e(url('questions.php')) ?>" class="btn btn-primary btn-sm">Answer a Question</a>
  </div>

  <?php if (!empty($topThree)): ?>
    <div class="grid-3" style="margin-bottom: 1.75rem;">
      <?php foreach ($topThree as $idx => $sen): ?>
        <?php $rank = $idx + 1; ?>
        <article class="glass-card hover-glow">
          <div class="card-header-flex" style="margin-bottom: 0.75rem;">
            <span class="badge <?= $rank === 1 ? 'badge-top-helper' : 'badge-verified' ?>">
              #<?= $rank ?> Campus Helper
            </span>
            <span style="font-family: var(--font-mono); color: var(--amber); font-weight: 600;">
              &#9650; <?= (int)$sen['helpful_votes'] ?> votes
            </span>
          </div>

          <div class="senior-meta">
            <?= render_avatar($sen, 'avatar-md') ?>
            <div>
              <h3 style="margin-bottom: 0.1rem; font-size: 1.08rem;">
                <a href="<?= e(url('senior-profile.php?id=' . (int)$sen['id'])) ?>"><?= e($sen['name']) ?></a>
              </h3>
              <small style="color: var(--text-secondary);"><?= e(format_year((int)$sen['academic_year'])) ?></small>
            </div>
          </div>

          <div class="senior-stats-row">
            <span><?= render_stars((float)$sen['avg_rating']) ?> (<?= (int)$sen['review_count'] ?>)</span>
            <span><?= (int)$sen['accepted_count'] ?> accepted</span>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div class="glass-card">
    <h2 style="margin-bottom: 1rem;">Full Senior Rankings</h2>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Rank</th>
            <th>Senior Mentor</th>
            <th>Badges</th>
            <th>Helpful Votes</th>
            <th>Accepted Solutions</th>
            <th>Avg Rating</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rankedSeniors as $idx => $sen): ?>
            <?php $isTop = is_top_helper_stats((int)$sen['helpful_votes'], (float)$sen['avg_rating'], (int)$sen['review_count']); ?>
            <tr>
              <td><strong>#<?= $idx + 1 ?></strong></td>
              <td>
                <div style="display: flex; align-items: center; gap: 0.65rem;">
                  <?= render_avatar($sen, 'avatar-sm') ?>
                  <div>
                    <a href="<?= e(url('senior-profile.php?id=' . (int)$sen['id'])) ?>"><strong><?= e($sen['name']) ?></strong></a>
                    <div style="font-size: 0.78rem; color: var(--text-muted);"><?= e(format_year((int)$sen['academic_year'])) ?></div>
                  </div>
                </div>
              </td>
              <td>
                <div class="badge-row">
                  <?php if ((int)$sen['is_verified'] === 1): ?>
                    <span class="badge badge-verified">Verified</span>
                  <?php endif; ?>
                  <?php if ($isTop): ?>
                    <span class="badge badge-top-helper">Top Helper</span>
                  <?php endif; ?>
                </div>
              </td>
              <td><strong><?= (int)$sen['helpful_votes'] ?></strong></td>
              <td><?= (int)$sen['accepted_count'] ?> / <?= (int)$sen['answer_count'] ?></td>
              <td>
                <?= render_stars((float)$sen['avg_rating']) ?>
                <small style="color: var(--text-secondary);">(<?= number_format((float)$sen['avg_rating'], 1) ?>)</small>
              </td>
              <td>
                <a href="<?= e(url('senior-profile.php?id=' . (int)$sen['id'])) ?>" class="btn btn-secondary btn-sm">Profile</a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
