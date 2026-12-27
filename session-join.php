<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/functions.php';
require_once __DIR__ . '/config/auth.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Invalid or expired join request.');
}

$sessionId = (int)($_POST['session_id'] ?? 0);
$userId = (int)getUserId();
$role = getUserRole();

if ($sessionId < 1 || !in_array($role, ['mentor', 'fresher'], true)) {
    http_response_code(403);
    exit('You cannot join this session.');
}

if ($role === 'mentor') {
    $stmt = $pdo->prepare("SELECT id, mentor_id, meeting_link, meeting_id, status
                           FROM sessions
                           WHERE id = ? AND mentor_id = ? LIMIT 1");
    $stmt->execute([$sessionId, $userId]);
    $session = $stmt->fetch();
    if (!$session) {
        http_response_code(403);
        exit('You do not own this session.');
    }

    $insert = $pdo->prepare("INSERT INTO session_attendance
                             (session_id, mentor_id, role, joined_at)
                             VALUES (?, ?, 'mentor', NOW())");
    $insert->execute([$sessionId, $userId]);
} else {
    $stmt = $pdo->prepare("SELECT s.id, s.mentor_id, s.meeting_link, s.meeting_id, s.status,
                                  b.id AS booking_id, b.status AS booking_status
                           FROM sessions s
                           LEFT JOIN bookings b ON b.session_id = s.id
                                              AND b.fresher_id = ?
                           WHERE s.id = ? LIMIT 1");
    $stmt->execute([$userId, $sessionId]);
    $session = $stmt->fetch();
    if (!$session || $session['booking_status'] !== 'approved') {
        http_response_code(403);
        exit('Only approved freshers can join this session.');
    }

    $insert = $pdo->prepare("INSERT INTO session_attendance
                             (session_id, fresher_id, role, joined_at)
                             VALUES (?, ?, 'fresher', NOW())");
    $insert->execute([$sessionId, $userId]);
}

$meetingId = trim((string)($session['meeting_id'] ?? ''));
$meetingLink = trim((string)($session['meeting_link'] ?? ''));
if ($meetingId === '' || $meetingLink === '') {
    $meetingId = 'skhub-' . bin2hex(random_bytes(16));
    $meetingLink = 'https://meet.jit.si/' . rawurlencode($meetingId);
    $update = $pdo->prepare('UPDATE sessions SET meeting_id = ?, meeting_link = ? WHERE id = ?');
    $update->execute([$meetingId, $meetingLink, $sessionId]);
}

if (!preg_match('/\Ahttps:\/\/meet\.jit\.si\/[^\s]+\z/', $meetingLink)) {
    http_response_code(400);
    exit('This session has an invalid meeting link.');
}

header('Location: ' . $meetingLink, true, 303);
exit;
