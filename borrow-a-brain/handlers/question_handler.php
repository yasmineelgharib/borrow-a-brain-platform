<?php
/**
 * Questions CRUD Handler
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$user = require_login();
require_csrf('questions.php');

$action = (string)($_POST['action'] ?? '');
$pdo    = get_pdo();

if ($action === 'create') {
    $subjectId = (int)($_POST['subject_id'] ?? 0);
    $title     = trim((string)($_POST['title'] ?? ''));
    $body      = trim((string)($_POST['body'] ?? ''));

    if ($subjectId <= 0 || mb_strlen($title) < 5 || mb_strlen($title) > 180 || mb_strlen($body) < 10) {
        set_flash('error', 'Please select a subject, write a clear title (5+ chars), and describe your question (10+ chars).');
        redirect('questions.php');
    }

    $subCheck = $pdo->prepare('SELECT id FROM subjects WHERE id = ? LIMIT 1');
    $subCheck->execute([$subjectId]);
    if (!$subCheck->fetch()) {
        set_flash('error', 'Selected subject was not found.');
        redirect('questions.php');
    }

    $ins = $pdo->prepare(
        'INSERT INTO questions (user_id, subject_id, title, body, status) VALUES (?, ?, ?, ?, ?)'
    );
    $ins->execute([(int)$user['id'], $subjectId, $title, $body, 'open']);
    $newId = (int)$pdo->lastInsertId();

    set_flash('success', 'Your question is now live on the Q&A board!');
    redirect('question-detail.php?id=' . $newId);
}

if ($action === 'update') {
    $questionId = (int)($_POST['question_id'] ?? 0);
    $subjectId  = (int)($_POST['subject_id'] ?? 0);
    $title      = trim((string)($_POST['title'] ?? ''));
    $body       = trim((string)($_POST['body'] ?? ''));

    $qStmt = $pdo->prepare('SELECT id, user_id FROM questions WHERE id = ? LIMIT 1');
    $qStmt->execute([$questionId]);
    $question = $qStmt->fetch();

    if (!$question) {
        set_flash('error', 'Question not found.');
        redirect('questions.php');
    }

    if ((int)$question['user_id'] !== (int)$user['id'] && $user['role'] !== 'admin') {
        set_flash('error', 'You can only edit your own questions.');
        redirect('question-detail.php?id=' . $questionId);
    }

    if ($subjectId <= 0 || mb_strlen($title) < 5 || mb_strlen($title) > 180 || mb_strlen($body) < 10) {
        set_flash('error', 'Title must be 5–180 characters and description at least 10 characters.');
        redirect('question-detail.php?id=' . $questionId);
    }

    $upd = $pdo->prepare('UPDATE questions SET subject_id = ?, title = ?, body = ? WHERE id = ?');
    $upd->execute([$subjectId, $title, $body, $questionId]);

    set_flash('success', 'Question updated successfully.');
    redirect('question-detail.php?id=' . $questionId);
}

if ($action === 'delete') {
    $questionId = (int)($_POST['question_id'] ?? 0);

    $qStmt = $pdo->prepare('SELECT id, user_id FROM questions WHERE id = ? LIMIT 1');
    $qStmt->execute([$questionId]);
    $question = $qStmt->fetch();

    if (!$question) {
        set_flash('error', 'Question not found.');
        redirect('questions.php');
    }

    if ((int)$question['user_id'] !== (int)$user['id'] && $user['role'] !== 'admin') {
        set_flash('error', 'You do not have permission to delete this question.');
        redirect('question-detail.php?id=' . $questionId);
    }

    $del = $pdo->prepare('DELETE FROM questions WHERE id = ?');
    $del->execute([$questionId]);

    set_flash('success', 'Question deleted.');
    redirect('questions.php');
}

set_flash('error', 'Invalid question action.');
redirect('questions.php');
