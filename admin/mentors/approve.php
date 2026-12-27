<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/functions.php';
require_once __DIR__ . '/../../config/auth.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    $_SESSION['alert'] = ['type' => 'danger', 'icon' => 'exclamation-circle', 'message' => 'The mentor approval request could not be verified.'];
    redirect(appUrl('admin/mentors/index.php'));
}

$mentorId = (int)($_POST['id'] ?? 0);
if ($mentorId > 0) {
    $stmt = $pdo->prepare("UPDATE users
                           SET mentor_status = 'approved', mentor_approved_at = NOW(), mentor_approved_by = ?
                           WHERE id = ? AND role = 'mentor' AND mentor_status <> 'approved'");
    $stmt->execute([getUserId(), $mentorId]);

    if ($stmt->rowCount() > 0) {
        createNotification(
            $pdo,
            $mentorId,
            'mentor_approved',
            'Mentor Account Approved',
            'Your mentor application was approved. You can now use all mentor features.',
            'mentor/dashboard.php',
            'circle-check'
        );
        $_SESSION['alert'] = ['type' => 'success', 'icon' => 'check-circle', 'message' => 'Mentor approved successfully.'];
    }
}

redirect(appUrl('admin/mentors/index.php'));
