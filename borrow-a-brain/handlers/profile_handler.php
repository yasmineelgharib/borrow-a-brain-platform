<?php
/**
 * User Profile, Avatar Upload & Password Update Handler
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$user = require_login();
require_csrf('profile.php');

$action = (string)($_POST['action'] ?? '');
$pdo    = get_pdo();

if ($action === 'update_profile') {
    $name = trim((string)($_POST['name'] ?? ''));
    $year = (int)($_POST['academic_year'] ?? (int)$user['academic_year']);
    $bio  = trim((string)($_POST['bio'] ?? ''));

    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        set_flash('error', 'Name must be between 2 and 100 characters.');
        redirect('profile.php');
    }

    if ($year < 1 || $year > 4) {
        $year = (int)$user['academic_year'];
    }

    if (mb_strlen($bio) > 1000) {
        set_flash('error', 'Bio cannot exceed 1000 characters.');
        redirect('profile.php');
    }

    $avatarPath = $user['avatar_path'];

    if (!empty($_POST['remove_avatar']) && $avatarPath) {
        $oldFile = APP_ROOT . '/' . $avatarPath;
        if (preg_match('#^uploads/avatars/[a-zA-Z0-9._-]+$#', $avatarPath) && is_file($oldFile)) {
            @unlink($oldFile);
        }
        $avatarPath = null;
    }

    if (!empty($_FILES['avatar']) && $_FILES['avatar']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['avatar'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            set_flash('error', 'Failed to upload profile picture.');
            redirect('profile.php');
        }
        if ($file['size'] > MAX_AVATAR_BYTES) {
            set_flash('error', 'Profile picture must be smaller than 2 MB.');
            redirect('profile.php');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($file['tmp_name']);
        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];
        if (!isset($allowed[$mime])) {
            set_flash('error', 'Only JPG, PNG, or WebP images are allowed.');
            redirect('profile.php');
        }

        if (!is_dir(UPLOAD_AVATAR_DIR)) {
            mkdir(UPLOAD_AVATAR_DIR, 0755, true);
        }

        $filename    = sprintf('avatar_%d_%s.%s', (int)$user['id'], bin2hex(random_bytes(8)), $allowed[$mime]);
        $destination = UPLOAD_AVATAR_DIR . '/' . $filename;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            set_flash('error', 'Could not save uploaded image.');
            redirect('profile.php');
        }

        if ($avatarPath && preg_match('#^uploads/avatars/[a-zA-Z0-9._-]+$#', $avatarPath)) {
            $oldFile = APP_ROOT . '/' . $avatarPath;
            if (is_file($oldFile)) {
                @unlink($oldFile);
            }
        }
        $avatarPath = 'uploads/avatars/' . $filename;
    }

    $upd = $pdo->prepare(
        'UPDATE users SET name = ?, academic_year = ?, bio = ?, avatar_path = ? WHERE id = ?'
    );
    $upd->execute([$name, $year, $bio !== '' ? $bio : null, $avatarPath, (int)$user['id']]);

    set_flash('success', 'Profile updated successfully.');
    redirect('profile.php');
}

if ($action === 'change_password') {
    $current = (string)($_POST['current_password'] ?? '');
    $newPass = (string)($_POST['new_password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    if (mb_strlen($newPass) < 8 || $newPass !== $confirm) {
        set_flash('error', 'New password must be at least 8 characters and match confirmation.');
        redirect('profile.php');
    }

    $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int)$user['id']]);
    $row = $stmt->fetch();

    if (!$row || !password_verify($current, $row['password_hash'])) {
        set_flash('error', 'Your current password is incorrect.');
        redirect('profile.php');
    }

    $upd = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
    $upd->execute([password_hash($newPass, PASSWORD_DEFAULT), (int)$user['id']]);

    set_flash('success', 'Password changed successfully.');
    redirect('profile.php');
}

set_flash('error', 'Invalid profile action.');
redirect('profile.php');
