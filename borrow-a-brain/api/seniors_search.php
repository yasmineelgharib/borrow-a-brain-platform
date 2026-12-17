<?php
/**
 * Live Seniors Search & Filter JSON API
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

$q         = trim((string)($_GET['q'] ?? ''));
$subjectId = (int)($_GET['subject_id'] ?? 0);
$minRating = (float)($_GET['min_rating'] ?? 0);

$pdo = get_pdo();

$where  = ["u.role = 'senior'"];
$params = [];

if ($q !== '') {
    $where[]  = '(u.name LIKE ? OR u.bio LIKE ? OR EXISTS (
        SELECT 1 FROM expertise ex2
        JOIN subjects s2 ON s2.id = ex2.subject_id
        WHERE ex2.user_id = u.id AND (s2.name LIKE ? OR s2.code LIKE ?)
    ))';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}

if ($subjectId > 0) {
    $where[]  = 'EXISTS (SELECT 1 FROM expertise ex3 WHERE ex3.user_id = u.id AND ex3.subject_id = ?)';
    $params[] = $subjectId;
}

$sql = "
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
    WHERE " . implode(' AND ', $where) . "
    HAVING avg_rating >= ?
    ORDER BY u.is_verified DESC, helpful_votes DESC, avg_rating DESC, u.name ASC
";

$params[] = $minRating;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$seniors = $stmt->fetchAll();

$subStmt = $pdo->prepare(
    'SELECT s.id, s.code, s.name, e.grade_or_level
     FROM expertise e
     JOIN subjects s ON s.id = e.subject_id
     WHERE e.user_id = ?
     ORDER BY s.academic_year ASC, s.code ASC'
);

$results = [];
foreach ($seniors as $s) {
    $subStmt->execute([(int)$s['id']]);
    $subjects = $subStmt->fetchAll();

    $avg     = (float)$s['avg_rating'];
    $revCnt  = (int)$s['review_count'];
    $votes   = (int)$s['helpful_votes'];
    $hasPic  = !empty($s['avatar_path'])
        && preg_match('#^uploads/avatars/[a-zA-Z0-9._-]+$#', (string)$s['avatar_path'])
        && is_file(APP_ROOT . '/' . $s['avatar_path']);

    $results[] = [
        'id'            => (int)$s['id'],
        'name'          => (string)$s['name'],
        'initials'      => initials((string)$s['name']),
        'palette'       => ((int)$s['id']) % 4,
        'academic_year' => (int)$s['academic_year'],
        'year_label'    => format_year((int)$s['academic_year']),
        'bio'           => (string)($s['bio'] ?? 'Ready to help NMU juniors succeed!'),
        'avatar_url'    => $hasPic ? url((string)$s['avatar_path']) : null,
        'is_verified'   => ((int)$s['is_verified']) === 1,
        'is_top_helper' => is_top_helper_stats($votes, $avg, $revCnt),
        'avg_rating'    => $avg,
        'review_count'  => $revCnt,
        'helpful_votes' => $votes,
        'subjects'      => $subjects,
    ];
}

echo json_encode(['ok' => true, 'seniors' => $results], JSON_UNESCAPED_UNICODE);
