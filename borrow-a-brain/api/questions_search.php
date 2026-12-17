<?php
/**
 * Live Q&A Search & Filter JSON API
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

$q         = trim((string)($_GET['q'] ?? ''));
$subjectId = (int)($_GET['subject_id'] ?? 0);
$status    = (string)($_GET['status'] ?? 'all');

$pdo = get_pdo();

$where  = ['1=1'];
$params = [];

if ($q !== '') {
    $where[]  = '(q.title LIKE ? OR q.body LIKE ?)';
    $like     = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
}

if ($subjectId > 0) {
    $where[]  = 'q.subject_id = ?';
    $params[] = $subjectId;
}

if (in_array($status, ['open', 'answered'], true)) {
    $where[]  = 'q.status = ?';
    $params[] = $status;
}

$sql = "
    SELECT
        q.id, q.title, q.body, q.status, q.created_at,
        u.id AS author_id, u.name AS author_name, u.academic_year AS author_year,
        s.code AS subject_code, s.name AS subject_name,
        (SELECT COUNT(*) FROM answers a WHERE a.question_id = q.id) AS answer_count
    FROM questions q
    JOIN users u ON u.id = q.user_id
    JOIN subjects s ON s.id = q.subject_id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY q.created_at DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$questions = [];
foreach ($rows as $row) {
    $excerpt = mb_strlen((string)$row['body']) > 150
        ? mb_substr((string)$row['body'], 0, 150) . '...'
        : (string)$row['body'];

    $questions[] = [
        'id'           => (int)$row['id'],
        'title'        => (string)$row['title'],
        'excerpt'      => $excerpt,
        'status'       => (string)$row['status'],
        'time_ago'     => time_ago((string)$row['created_at']),
        'author_name'  => (string)$row['author_name'],
        'author_year'  => format_year((int)$row['author_year']),
        'subject_code' => (string)$row['subject_code'],
        'subject_name' => (string)$row['subject_name'],
        'answer_count' => (int)$row['answer_count'],
    ];
}

echo json_encode(['ok' => true, 'questions' => $questions], JSON_UNESCAPED_UNICODE);
