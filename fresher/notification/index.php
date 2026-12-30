<?php
$page_title = 'Notifications';
require_once '../../config/database.php';
require_once '../../config/session.php';
require_once '../../config/functions.php';
require_once '../../config/auth.php';

requireFresher();

$user_id = getUserId();

// Get notifications
$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll();

// Mark all as read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_all'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) redirect('index.php');
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1, read_at = NOW() WHERE user_id = ?");
    $stmt->execute([$user_id]);
    redirect('index.php');
}

// Mark single as read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_read'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) redirect('index.php');
    $id = (int)$_POST['id'];
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1, read_at = NOW() WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $user_id]);
    redirect('index.php');
}

// Delete notification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_notification'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) redirect('index.php');
    $id = (int)$_POST['id'];
    $stmt = $pdo->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $user_id]);
    redirect('index.php');
}
?>
<?php include '../../includes/header.php'; ?>
<?php include '../../includes/navbar.php'; ?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-3 col-lg-2 d-md-block sidebar p-0">
            <?php include '../../includes/sidebar.php'; ?>
        </div>
        
        <div class="col-md-9 col-lg-10 ms-sm-auto px-md-4 py-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Notifications</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <?php if (!empty($notifications)): ?>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                            <button type="submit" name="mark_all" class="btn btn-sm btn-outline-primary me-2">
                                <i class="fas fa-check-double"></i> Mark All Read
                            </button>
                        </form>
                    <?php endif; ?>
                    <a href="../dashboard.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left"></i> Dashboard
                    </a>
                </div>
            </div>
            
            <?php if (!empty($notifications)): ?>
                <div class="notifications-list">
                    <?php foreach ($notifications as $notification): ?>
                    <?php
                    $notificationLink = trim((string)($notification['link'] ?? ''));
                    if ($notificationLink === '1' && ($notification['type'] ?? '') === 'message') {
                        $messageStmt = $pdo->prepare('SELECT sender_id FROM messages WHERE receiver_id = ? ORDER BY created_at DESC LIMIT 1');
                        $messageStmt->execute([$user_id]);
                        $messageSenderId = (int)$messageStmt->fetchColumn();
                        $notificationLink = $messageSenderId > 0
                            ? 'fresher/message/index.php?user_id=' . $messageSenderId
                            : '';
                    }
                    if (preg_match('~^(fresher|mentor|admin|public)/~', $notificationLink)) {
                        $notificationLink = appUrl($notificationLink);
                    } elseif (!preg_match('~^(https?://|/)~i', $notificationLink)) {
                        $notificationLink = '';
                    }
                    ?>
                    <div class="notification-item <?php echo $notification['is_read'] ? '' : 'unread'; ?> border-bottom py-3">
                        <div class="d-flex align-items-start">
                            <div class="notification-item-icon notification-item-icon-<?php echo $notification['type'] ?? 'info'; ?> me-3">
                                <i class="fas fa-<?php echo $notification['icon'] ?? 'bell'; ?>"></i>
                            </div>
                            <div class="notification-item-content flex-grow-1">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="notification-item-title"><?php echo htmlspecialchars($notification['title']); ?></h6>
                                        <p class="notification-item-message"><?php echo htmlspecialchars($notification['message']); ?></p>
                                        <small class="notification-item-time"><?php echo getTimeAgo($notification['created_at']); ?></small>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <?php if (!$notification['is_read']): ?>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                                                <input type="hidden" name="id" value="<?php echo (int)$notification['id']; ?>">
                                                <button type="submit" name="mark_read" class="btn btn-sm btn-outline-primary"><i class="fas fa-check"></i></button>
                                            </form>
                                        <?php endif; ?>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Delete this notification?')">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8'); ?>">
                                            <input type="hidden" name="id" value="<?php echo (int)$notification['id']; ?>">
                                            <button type="submit" name="delete_notification" class="btn btn-sm btn-outline-danger"><i class="fas fa-times"></i></button>
                                        </form>
                                    </div>
                                </div>
                                <?php if ($notificationLink !== ''): ?>
                                    <a href="<?php echo htmlspecialchars($notificationLink, ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-sm btn-primary mt-2">
                                        View Details
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-bell fa-3x text-muted mb-3"></i>
                    <h5>No notifications</h5>
                    <p class="text-muted">You're all caught up!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../../includes/footer.php'; ?>