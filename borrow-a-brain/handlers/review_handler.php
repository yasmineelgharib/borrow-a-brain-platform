<?php
/**
 * Mentorship Review & Star Rating Handler
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$user = require_login();
require_csrf('mentorships.php');

$requestId = (int)($_POST['mentorship_request_id'] ?? 0);
$rating    = (int)($_POST['rating'] ?? 0);
$comment   = trim((string)($_POST['comment'] ?? ''));

if ($requestId <= 0 || $rating < 1 || $rating > 5 || mb_strlen($comment) < 5) {
    set_flash('error', 'Please choose a rating (1–5 stars) and write a helpful comment (5+ characters).');
    redirect('mentorships.php');
}

$pdo = get_pdo();

$stmt = $pdo->prepare('SELECT * FROM mentorship_requests WHERE id = ? LIMIT 1');
$stmt->execute([$requestId]);
$req = $stmt->fetch();

if (!$req) {
    set_flash('error', 'Mentorship record not found.');
    redirect('mentorships.php');
}

if ((int)$req['junior_id'] !== (int)$user['id']) {
    set_flash('error', 'Only the student who requested this mentorship can submit a review.');
    redirect('mentorships.php');
}

if ($req['status'] !== 'completed') {
    set_flash('error', 'You can only review a mentorship after it is marked completed.');
    redirect('mentorships.php');
}

$dup = $pdo->prepare('SELECT id FROM reviews WHERE mentorship_request_id = ? LIMIT 1');
$dup->execute([$requestId]);
if ($dup->fetch()) {
    set_flash('info', 'You have already reviewed this mentorship.');
    redirect('mentorships.php');
}

$ins = $pdo->prepare(
    'INSERT INTO reviews (mentorship_request_id, junior_id, senior_id, rating, comment)
     VALUES (?, ?, ?, ?, ?)'
);
$ins->execute([$requestId, (int)$user['id'], (int)$req['senior_id'], $rating, $comment]);

set_flash('success', 'Thank you for rating your senior! Your review is now visible on their profile.');
redirect('mentorships.php');
