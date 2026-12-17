<?php
/**
 * Mentorship Requests Workflow Handler
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$user = require_login();
require_csrf('mentorships.php');

$action = (string)($_POST['action'] ?? '');
$pdo    = get_pdo();

if ($action === 'create') {
    $seniorId  = (int)($_POST['senior_id'] ?? 0);
    $subjectId = (int)($_POST['subject_id'] ?? 0);
    $message   = trim((string)($_POST['message'] ?? ''));

    if ($seniorId <= 0 || $subjectId <= 0 || mb_strlen($message) < 8) {
        set_flash('error', 'Please select a subject and write a brief message (8+ characters) explaining what you need help with.');
        redirect($seniorId > 0 ? 'senior-profile.php?id=' . $seniorId : 'seniors.php');
    }

    if ($seniorId === (int)$user['id']) {
        set_flash('error', 'You cannot send a mentorship request to yourself.');
        redirect('seniors.php');
    }

    $senStmt = $pdo->prepare("SELECT id, name FROM users WHERE id = ? AND role = 'senior' LIMIT 1");
    $senStmt->execute([$seniorId]);
    $senior = $senStmt->fetch();
    if (!$senior) {
        set_flash('error', 'Selected mentor was not found.');
        redirect('seniors.php');
    }

    $subStmt = $pdo->prepare('SELECT id FROM subjects WHERE id = ? LIMIT 1');
    $subStmt->execute([$subjectId]);
    if (!$subStmt->fetch()) {
        set_flash('error', 'Selected subject does not exist.');
        redirect('senior-profile.php?id=' . $seniorId);
    }

    $dupStmt = $pdo->prepare(
        "SELECT id FROM mentorship_requests
         WHERE junior_id = ? AND senior_id = ? AND subject_id = ? AND status IN ('pending', 'accepted')
         LIMIT 1"
    );
    $dupStmt->execute([(int)$user['id'], $seniorId, $subjectId]);
    if ($dupStmt->fetch()) {
        set_flash('info', 'You already have an active mentorship request with this senior for that subject.');
        redirect('mentorships.php');
    }

    $ins = $pdo->prepare(
        "INSERT INTO mentorship_requests (junior_id, senior_id, subject_id, message, status)
         VALUES (?, ?, ?, ?, 'pending')"
    );
    $ins->execute([(int)$user['id'], $seniorId, $subjectId, $message]);

    set_flash('success', 'Mentorship request sent to ' . $senior['name'] . '!');
    redirect('mentorships.php');
}

if ($action === 'update_status') {
    $requestId = (int)($_POST['request_id'] ?? 0);
    $newStatus = (string)($_POST['status'] ?? '');

    if (!in_array($newStatus, ['accepted', 'rejected', 'completed'], true)) {
        set_flash('error', 'Invalid status transition.');
        redirect('mentorships.php');
    }

    $stmt = $pdo->prepare('SELECT * FROM mentorship_requests WHERE id = ? LIMIT 1');
    $stmt->execute([$requestId]);
    $req = $stmt->fetch();

    if (!$req) {
        set_flash('error', 'Mentorship request not found.');
        redirect('mentorships.php');
    }

    $uid      = (int)$user['id'];
    $isJunior = ((int)$req['junior_id'] === $uid);
    $isSenior = ((int)$req['senior_id'] === $uid);

    if (!$isJunior && !$isSenior && $user['role'] !== 'admin') {
        set_flash('error', 'You are not authorized to modify this mentorship request.');
        redirect('mentorships.php');
    }

    if (in_array($newStatus, ['accepted', 'rejected'], true)) {
        if (!$isSenior && $user['role'] !== 'admin') {
            set_flash('error', 'Only the requested senior can accept or decline.');
            redirect('mentorships.php');
        }
        if ($req['status'] !== 'pending') {
            set_flash('error', 'Only pending requests can be accepted or declined.');
            redirect('mentorships.php');
        }
    }

    if ($newStatus === 'completed' && $req['status'] !== 'accepted') {
        set_flash('error', 'Only accepted mentorships can be marked as completed.');
        redirect('mentorships.php');
    }

    $upd = $pdo->prepare('UPDATE mentorship_requests SET status = ? WHERE id = ?');
    $upd->execute([$newStatus, $requestId]);

    set_flash('success', 'Mentorship request marked as ' . $newStatus . '.');
    redirect('mentorships.php');
}

set_flash('error', 'Invalid mentorship action.');
redirect('mentorships.php');
