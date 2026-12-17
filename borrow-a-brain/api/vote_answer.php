<?php
/**
 * Helpful Answer Upvote Toggle API (AJAX / fetch)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);
    exit;
}

$user = current_user();
if (!$user) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Please sign in to vote on helpful answers.']);
    exit;
}

if (!verify_csrf()) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Invalid CSRF token. Refresh the page and try again.']);
    exit;
}

$raw = file_get_contents('php://input');
$payload = json_decode($raw ?: '', true);
$answerId = (int)($payload['answer_id'] ?? $_POST['answer_id'] ?? 0);

if ($answerId <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid answer ID.']);
    exit;
}

$pdo = get_pdo();

$ansStmt = $pdo->prepare('SELECT id, user_id FROM answers WHERE id = ? LIMIT 1');
$ansStmt->execute([$answerId]);
$answer = $ansStmt->fetch();

if (!$answer) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'Answer not found.']);
    exit;
}

if ((int)$answer['user_id'] === (int)$user['id']) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'You cannot mark your own answer as helpful.']);
    exit;
}

$pdo->beginTransaction();
try {
    $check = $pdo->prepare('SELECT id FROM answer_votes WHERE answer_id = ? AND user_id = ? LIMIT 1');
    $check->execute([$answerId, (int)$user['id']]);
    $existingVote = $check->fetch();

    if ($existingVote) {
        $pdo->prepare('DELETE FROM answer_votes WHERE id = ?')->execute([(int)$existingVote['id']]);
        $voted = false;
    } else {
        $pdo->prepare('INSERT INTO answer_votes (answer_id, user_id) VALUES (?, ?)')->execute([$answerId, (int)$user['id']]);
        $voted = true;
    }

    $cntStmt = $pdo->prepare('SELECT COUNT(*) FROM answer_votes WHERE answer_id = ?');
    $cntStmt->execute([$answerId]);
    $totalVotes = (int)$cntStmt->fetchColumn();

    $pdo->prepare('UPDATE answers SET helpful_votes = ? WHERE id = ?')->execute([$totalVotes, $answerId]);
    $pdo->commit();

    echo json_encode([
        'ok'            => true,
        'voted'         => $voted,
        'helpful_votes' => $totalVotes,
    ]);
} catch (Throwable $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Could not update vote.']);
}
