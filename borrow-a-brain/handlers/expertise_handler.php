<?php
/**
 * Senior Subject Expertise CRUD Handler
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$user = require_role('senior', 'admin');
require_csrf('profile.php');

$action = (string)($_POST['action'] ?? '');
$pdo    = get_pdo();

if ($action === 'add') {
    $subjectId    = (int)($_POST['subject_id'] ?? 0);
    $gradeOrLevel = trim((string)($_POST['grade_or_level'] ?? ''));
    $note         = trim((string)($_POST['note'] ?? ''));

    if ($subjectId <= 0 || $gradeOrLevel === '' || mb_strlen($gradeOrLevel) > 60) {
        set_flash('error', 'Please choose a valid subject and enter your grade or proficiency level.');
        redirect('profile.php#expertise');
    }

    $subStmt = $pdo->prepare('SELECT id FROM subjects WHERE id = ? LIMIT 1');
    $subStmt->execute([$subjectId]);
    if (!$subStmt->fetch()) {
        set_flash('error', 'Selected subject does not exist.');
        redirect('profile.php#expertise');
    }

    $dupStmt = $pdo->prepare('SELECT id FROM expertise WHERE user_id = ? AND subject_id = ? LIMIT 1');
    $dupStmt->execute([(int)$user['id'], $subjectId]);
    if ($dupStmt->fetch()) {
        set_flash('error', 'You already listed this subject in your expertise.');
        redirect('profile.php#expertise');
    }

    $ins = $pdo->prepare(
        'INSERT INTO expertise (user_id, subject_id, grade_or_level, note) VALUES (?, ?, ?, ?)'
    );
    $ins->execute([
        (int)$user['id'],
        $subjectId,
        $gradeOrLevel,
        $note !== '' ? mb_substr($note, 0, 255) : null,
    ]);

    set_flash('success', 'Subject added to your mentoring expertise.');
    redirect('profile.php#expertise');
}

if ($action === 'update') {
    $expertiseId  = (int)($_POST['expertise_id'] ?? 0);
    $gradeOrLevel = trim((string)($_POST['grade_or_level'] ?? ''));
    $note         = trim((string)($_POST['note'] ?? ''));

    if ($expertiseId <= 0 || $gradeOrLevel === '' || mb_strlen($gradeOrLevel) > 60) {
        set_flash('error', 'Invalid expertise update details.');
        redirect('profile.php#expertise');
    }

    $upd = $pdo->prepare(
        'UPDATE expertise SET grade_or_level = ?, note = ? WHERE id = ? AND user_id = ?'
    );
    $upd->execute([
        $gradeOrLevel,
        $note !== '' ? mb_substr($note, 0, 255) : null,
        $expertiseId,
        (int)$user['id'],
    ]);

    set_flash('success', 'Subject expertise updated.');
    redirect('profile.php#expertise');
}

if ($action === 'delete') {
    $expertiseId = (int)($_POST['expertise_id'] ?? 0);

    $del = $pdo->prepare('DELETE FROM expertise WHERE id = ? AND user_id = ?');
    $del->execute([$expertiseId, (int)$user['id']]);

    set_flash('success', 'Subject removed from your expertise.');
    redirect('profile.php#expertise');
}

set_flash('error', 'Invalid expertise action.');
redirect('profile.php');
