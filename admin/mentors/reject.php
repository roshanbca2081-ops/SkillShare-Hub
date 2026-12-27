<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/functions.php';
require_once __DIR__ . '/../../config/auth.php';

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    $_SESSION['alert'] = ['type' => 'danger', 'icon' => 'exclamation-circle', 'message' => 'The mentor rejection request could not be verified.'];
    redirect(appUrl('admin/mentors/index.php'));
}

$mentorId = (int)($_POST['id'] ?? 0);
if ($mentorId > 0) {
    $stmt = $pdo->prepare("UPDATE users
                           SET mentor_status = 'rejected', mentor_approved_at = NULL, mentor_approved_by = ?
                           WHERE id = ? AND role = 'mentor' AND mentor_status <> 'rejected'");
    $stmt->execute([getUserId(), $mentorId]);

    if ($stmt->rowCount() > 0) {
        createNotification(
            $pdo,
            $mentorId,
            'mentor_rejected',
            'Mentor Application Rejected',
            'Your mentor application was not approved. Contact the administrator for details.',
            'mentor/pending.php',
            'circle-xmark'
        );
        $_SESSION['alert'] = ['type' => 'warning', 'icon' => 'times-circle', 'message' => 'Mentor application rejected.'];
    }
}

redirect(appUrl('admin/mentors/index.php'));
