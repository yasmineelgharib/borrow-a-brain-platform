<?php
/**
 * Admin Control Panel Handler
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$admin = require_role('admin');
require_csrf('admin.php');

$action = (string)($_POST['action'] ?? '');
$pdo    = get_pdo();

if ($action === 'toggle_verify') {
    $targetId = (int)($_POST['user_id'] ?? 0);
    $stmt = $pdo->prepare("UPDATE users SET is_verified = 1 - is_verified WHERE id = ? AND role = 'senior'");
    $stmt->execute([$targetId]);

    set_flash('success', 'Senior verification status updated.');
    redirect('admin.php#users');
}

if ($action === 'update_role') {
    $targetId = (int)($_POST['user_id'] ?? 0);
    $newRole  = (string)($_POST['role'] ?? '');

    if ($targetId === (int)$admin['id']) {
        set_flash('error', 'You cannot change your own admin role.');
        redirect('admin.php#users');
    }
    if (!in_array($newRole, ['junior', 'senior', 'admin'], true)) {
        set_flash('error', 'Invalid role selected.');
        redirect('admin.php#users');
    }

    $stmt = $pdo->prepare('UPDATE users SET role = ? WHERE id = ?');
    $stmt->execute([$newRole, $targetId]);

    set_flash('success', 'User role updated.');
    redirect('admin.php#users');
}

if ($action === 'delete_user') {
    $targetId = (int)($_POST['user_id'] ?? 0);
    if ($targetId === (int)$admin['id']) {
        set_flash('error', 'You cannot delete your own account.');
        redirect('admin.php#users');
    }

    $stmt = $pdo->prepare('DELETE FROM users WHERE id = ?');
    $stmt->execute([$targetId]);

    set_flash('success', 'User removed from the platform.');
    redirect('admin.php#users');
}

if ($action === 'add_subject') {
    $name     = trim((string)($_POST['name'] ?? ''));
    $code     = strtoupper(trim((string)($_POST['code'] ?? '')));
    $year     = (int)($_POST['academic_year'] ?? 1);
    $semester = (int)($_POST['semester'] ?? 1);

    if ($name === '' || $code === '' || $year < 1 || $year > 4 || !in_array($semester, [1, 2], true)) {
        set_flash('error', 'Please fill in valid subject name, code, year (1–4), and semester (1–2).');
        redirect('admin.php#subjects');
    }

    $dup = $pdo->prepare('SELECT id FROM subjects WHERE code = ? LIMIT 1');
    $dup->execute([$code]);
    if ($dup->fetch()) {
        set_flash('error', 'Subject code ' . $code . ' already exists.');
        redirect('admin.php#subjects');
    }

    $ins = $pdo->prepare(
        'INSERT INTO subjects (name, code, academic_year, semester) VALUES (?, ?, ?, ?)'
    );
    $ins->execute([$name, $code, $year, $semester]);

    set_flash('success', 'Subject ' . $code . ' added.');
    redirect('admin.php#subjects');
}

if ($action === 'update_subject') {
    $subjectId = (int)($_POST['subject_id'] ?? 0);
    $name      = trim((string)($_POST['name'] ?? ''));
    $code      = strtoupper(trim((string)($_POST['code'] ?? '')));
    $year      = (int)($_POST['academic_year'] ?? 1);
    $semester  = (int)($_POST['semester'] ?? 1);

    if ($subjectId <= 0 || $name === '' || $code === '' || $year < 1 || $year > 4 || !in_array($semester, [1, 2], true)) {
        set_flash('error', 'Invalid subject details.');
        redirect('admin.php#subjects');
    }

    $dup = $pdo->prepare('SELECT id FROM subjects WHERE code = ? AND id <> ? LIMIT 1');
    $dup->execute([$code, $subjectId]);
    if ($dup->fetch()) {
        set_flash('error', 'Another subject already uses code ' . $code . '.');
        redirect('admin.php#subjects');
    }

    $upd = $pdo->prepare(
        'UPDATE subjects SET name = ?, code = ?, academic_year = ?, semester = ? WHERE id = ?'
    );
    $upd->execute([$name, $code, $year, $semester, $subjectId]);

    set_flash('success', 'Subject updated.');
    redirect('admin.php#subjects');
}

if ($action === 'delete_subject') {
    $subjectId = (int)($_POST['subject_id'] ?? 0);
    $del = $pdo->prepare('DELETE FROM subjects WHERE id = ?');
    $del->execute([$subjectId]);

    set_flash('success', 'Subject deleted.');
    redirect('admin.php#subjects');
}

if ($action === 'delete_question') {
    $questionId = (int)($_POST['question_id'] ?? 0);
    $del = $pdo->prepare('DELETE FROM questions WHERE id = ?');
    $del->execute([$questionId]);

    set_flash('success', 'Question removed by moderator.');
    redirect('admin.php#moderation');
}

if ($action === 'delete_answer') {
    $answerId = (int)($_POST['answer_id'] ?? 0);
    $stmt = $pdo->prepare('SELECT question_id FROM answers WHERE id = ? LIMIT 1');
    $stmt->execute([$answerId]);
    $row = $stmt->fetch();

    if ($row) {
        $qId = (int)$row['question_id'];
        $pdo->prepare('DELETE FROM answers WHERE id = ?')->execute([$answerId]);
        $cnt = $pdo->prepare('SELECT COUNT(*) FROM answers WHERE question_id = ?');
        $cnt->execute([$qId]);
        if ((int)$cnt->fetchColumn() === 0) {
            $pdo->prepare("UPDATE questions SET status = 'open' WHERE id = ?")->execute([$qId]);
        }
    }

    set_flash('success', 'Answer removed by moderator.');
    redirect('admin.php#moderation');
}

if ($action === 'delete_review') {
    $reviewId = (int)($_POST['review_id'] ?? 0);
    $pdo->prepare('DELETE FROM reviews WHERE id = ?')->execute([$reviewId]);

    set_flash('success', 'Review removed by moderator.');
    redirect('admin.php#moderation');
}

set_flash('error', 'Unknown admin action.');
redirect('admin.php');
