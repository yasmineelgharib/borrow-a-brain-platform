<?php
/**
 * Answers CRUD & Acceptance Handler
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$user = require_login();
require_csrf('questions.php');

$action     = (string)($_POST['action'] ?? '');
$questionId = (int)($_POST['question_id'] ?? 0);
$pdo        = get_pdo();

if ($action === 'create') {
    if (!in_array($user['role'], ['senior', 'admin'], true)) {
        set_flash('error', 'Only senior students (or admins) can post answers.');
        redirect('question-detail.php?id=' . $questionId);
    }

    $body = trim((string)($_POST['body'] ?? ''));
    if ($questionId <= 0 || mb_strlen($body) < 5) {
        set_flash('error', 'Please write a helpful answer (at least 5 characters).');
        redirect('question-detail.php?id=' . $questionId);
    }

    $qCheck = $pdo->prepare('SELECT id FROM questions WHERE id = ? LIMIT 1');
    $qCheck->execute([$questionId]);
    if (!$qCheck->fetch()) {
        set_flash('error', 'Question not found.');
        redirect('questions.php');
    }

    $pdo->beginTransaction();
    try {
        $ins = $pdo->prepare('INSERT INTO answers (question_id, user_id, body) VALUES (?, ?, ?)');
        $ins->execute([$questionId, (int)$user['id'], $body]);

        $updQ = $pdo->prepare("UPDATE questions SET status = 'answered' WHERE id = ? AND status = 'open'");
        $updQ->execute([$questionId]);

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        set_flash('error', 'Could not post your answer. Please try again.');
        redirect('question-detail.php?id=' . $questionId);
    }

    set_flash('success', 'Your answer has been posted!');
    redirect('question-detail.php?id=' . $questionId);
}

if ($action === 'update') {
    $answerId = (int)($_POST['answer_id'] ?? 0);
    $body     = trim((string)($_POST['body'] ?? ''));

    $stmt = $pdo->prepare('SELECT id, question_id, user_id FROM answers WHERE id = ? LIMIT 1');
    $stmt->execute([$answerId]);
    $answer = $stmt->fetch();

    if (!$answer) {
        set_flash('error', 'Answer not found.');
        redirect('questions.php');
    }

    $qId = (int)$answer['question_id'];
    if ((int)$answer['user_id'] !== (int)$user['id'] && $user['role'] !== 'admin') {
        set_flash('error', 'You can only edit your own answers.');
        redirect('question-detail.php?id=' . $qId);
    }

    if (mb_strlen($body) < 5) {
        set_flash('error', 'Answer cannot be shorter than 5 characters.');
        redirect('question-detail.php?id=' . $qId);
    }

    $upd = $pdo->prepare('UPDATE answers SET body = ? WHERE id = ?');
    $upd->execute([$body, $answerId]);

    set_flash('success', 'Answer updated.');
    redirect('question-detail.php?id=' . $qId);
}

if ($action === 'delete') {
    $answerId = (int)($_POST['answer_id'] ?? 0);

    $stmt = $pdo->prepare('SELECT id, question_id, user_id FROM answers WHERE id = ? LIMIT 1');
    $stmt->execute([$answerId]);
    $answer = $stmt->fetch();

    if (!$answer) {
        set_flash('error', 'Answer not found.');
        redirect('questions.php');
    }

    $qId = (int)$answer['question_id'];
    if ((int)$answer['user_id'] !== (int)$user['id'] && $user['role'] !== 'admin') {
        set_flash('error', 'You do not have permission to delete this answer.');
        redirect('question-detail.php?id=' . $qId);
    }

    $pdo->beginTransaction();
    try {
        $del = $pdo->prepare('DELETE FROM answers WHERE id = ?');
        $del->execute([$answerId]);

        $cnt = $pdo->prepare('SELECT COUNT(*) FROM answers WHERE question_id = ?');
        $cnt->execute([$qId]);
        if ((int)$cnt->fetchColumn() === 0) {
            $reopen = $pdo->prepare("UPDATE questions SET status = 'open' WHERE id = ?");
            $reopen->execute([$qId]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        set_flash('error', 'Could not delete answer.');
        redirect('question-detail.php?id=' . $qId);
    }

    set_flash('success', 'Answer deleted.');
    redirect('question-detail.php?id=' . $qId);
}

if ($action === 'accept') {
    $answerId = (int)($_POST['answer_id'] ?? 0);

    $stmt = $pdo->prepare(
        'SELECT a.id, a.question_id, q.user_id AS question_owner_id
         FROM answers a
         JOIN questions q ON q.id = a.question_id
         WHERE a.id = ? LIMIT 1'
    );
    $stmt->execute([$answerId]);
    $row = $stmt->fetch();

    if (!$row) {
        set_flash('error', 'Answer not found.');
        redirect('questions.php');
    }

    $qId = (int)$row['question_id'];
    if ((int)$row['question_owner_id'] !== (int)$user['id'] && $user['role'] !== 'admin') {
        set_flash('error', 'Only the student who asked this question can accept an answer.');
        redirect('question-detail.php?id=' . $qId);
    }

    $pdo->beginTransaction();
    try {
        $clear = $pdo->prepare('UPDATE answers SET is_accepted = 0 WHERE question_id = ?');
        $clear->execute([$qId]);

        $mark = $pdo->prepare('UPDATE answers SET is_accepted = 1 WHERE id = ?');
        $mark->execute([$answerId]);

        $updQ = $pdo->prepare("UPDATE questions SET status = 'answered' WHERE id = ?");
        $updQ->execute([$qId]);

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        set_flash('error', 'Could not accept answer.');
        redirect('question-detail.php?id=' . $qId);
    }

    set_flash('success', 'Marked as accepted solution!');
    redirect('question-detail.php?id=' . $qId);
}

set_flash('error', 'Invalid answer action.');
redirect('questions.php');
